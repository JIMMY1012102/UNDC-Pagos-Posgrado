# Proceso del trámite de pago

Descripción del trámite de pago de Posgrado como proceso (enfoque de gestión de procesos ITIL / ISO 21001): actores, estados, controles y evidencia. Los estados provienen del código: `AttemptStatus` y `TransactionStatus` (`app/Modules/Pagos/Enums/`) y los valores de `tienda_pedidos.estado` usados por Pedidos y Pagos (el pedido no tiene Enum propio).

> **Estado:** no hay cobro real. `PAYME_ENABLED=false` y `UnavailablePaymentGateway` por defecto. El flujo de pago se prueba solo con el simulador de pruebas `tests/Fixtures/FakePaymentGateway.php`.

## 1. Flujo por carriles

```mermaid
flowchart LR
    subgraph EST[Estudiante]
        A[Explora el catálogo] --> B[Agrega conceptos al carrito]
        B --> C[Revisa y confirma el pedido]
        F[Paga en la pasarela]
        R[Vuelve a la tienda]
        K[Descarga la constancia]
    end
    subgraph SIS[Sistema UNDC]
        D[Pedido pendiente con código e importes del servidor]
        E[Intento de pago idempotente]
        H[Registra la notificación una sola vez]
        I[Verificación servidor-servidor]
        J[Pedido pagado]
        CN[Constancia automática]
        INC[Incidencia de pago]
    end
    subgraph PSP[Pasarela Pay-me]
        G[Procesa el cobro]
        N[Envía la notificación]
        Q[Responde la consulta de estado]
    end
    subgraph TES[Tesorería]
        T[Consulta pagos e incidencias]
    end
    C --> D --> E --> F --> G
    G --> N --> H --> I
    G --> R
    R -. no acredita el pago .-> I
    I <--> Q
    I -->|authorized / settled y monto coincide| J --> CN --> K
    I -->|monto distinto, cobro duplicado o tardío| INC
    J --> T
    INC --> T
```

## 2. Estados

### Pedido (`tienda_pedidos.estado`)

```mermaid
stateDiagram-v2
    [*] --> pending: confirmar carrito
    pending --> expired: vence a las 24 h (market:expire)
    pending --> cancelled: «Modificar pedido» sin intentos de pago
    pending --> paid: pago verificado aplicado
    note right of expired: pago iniciado después del vencimiento → incidencia late_payment
    expired --> paid: pago iniciado antes del vencimiento y verificado
    paid --> [*]
    cancelled --> [*]
```

### Intento de pago (`AttemptStatus`)

```mermaid
stateDiagram-v2
    [*] --> initiated: StartPaymentAttemptService
    initiated --> failed: la pasarela no crea la sesión
    initiated --> pending_verification: consulta servidor-servidor
    initiated --> uncertain: conciliación sin sesión o estado no reconocido
    pending_verification --> authorized: authorized / settled
    pending_verification --> declined
    pending_verification --> expired
    pending_verification --> cancelled
    pending_verification --> uncertain: reversed / invalid / uncertain
    initiated --> authorized: authorized / settled
    initiated --> declined
    initiated --> expired
    initiated --> cancelled
    uncertain --> authorized: nueva consulta
    uncertain --> declined
    uncertain --> expired
    uncertain --> cancelled
    authorized --> [*]
    declined --> [*]
    expired --> [*]
    cancelled --> [*]
    failed --> [*]
```

### Transacción del proveedor (`TransactionStatus`)

| Estado | Se puede aplicar al pedido | Terminal |
|---|---|---|
| `pending_verification` | No | No |
| `authorized` | Sí | No |
| `settled` | Sí | No |
| `declined` | No | Sí |
| `expired` | No | Sí |
| `cancelled` | No | Sí |
| `reversed` | No | Sí |
| `invalid` | No | Sí |
| `uncertain` | No | No |

Si el proveedor informa `authorized` o `settled` sin monto o moneda, se registra como `uncertain`. Tipos de incidencia (`IncidentKind`): `duplicate_charge`, `uncertain`, `mismatch`, `late_payment`.

## 3. Verificación servidor-servidor

```mermaid
sequenceDiagram
    autonumber
    actor E as Estudiante
    participant N as Navegador
    participant S as Sistema UNDC
    participant P as Pay-me
    E->>S: Iniciar pago del pedido
    S->>S: Bloquea el pedido y reutiliza el intento abierto (idempotente)
    S->>P: createSession
    P-->>S: Referencia de sesión
    S-->>N: Redirige a la pasarela
    N->>P: Paga
    P-->>N: Redirección de retorno
    N->>S: Vuelve a la tienda
    Note over N,S: El retorno del navegador NO acredita el pago
    P->>S: Notificación
    S->>S: Guarda el evento (digest único), si es duplicado responde duplicate
    alt firma inválida o sesión desconocida
        S-->>P: Rechazada, sin verificar
    else notificación válida
        S->>P: queryStatus(referencia)
        P-->>S: Estado, monto y moneda
        S->>S: Bloqueo por intento, un resultado tardío no retrocede un estado final
        alt authorized / settled y monto coincide
            S->>S: Pedido paid una sola vez y constancia disponible
        else monto distinto, duplicado o tardío
            S->>S: Abre incidencia, el pedido no cambia
        end
    end
    Note over S,P: Cada 10 min la conciliación consulta intentos antiguos initiated, pending_verification y uncertain
```

## 4. Controles

| Control | Dónde | Prueba automática que lo respalda |
|---|---|---|
| Cobro deshabilitado por defecto | `StartPaymentAttemptService`, `UnavailablePaymentGateway` | `StartPaymentAttemptTest::test_disabled_payments_are_rejected`, `test_container_defaults_to_unavailable_gateway`; `PaymentEndpointsTest::test_start_payment_disabled_returns_503` |
| Inicio idempotente | `StartPaymentAttemptService` (bloqueo del pedido) | `StartPaymentAttemptTest::test_second_call_reuses_attempt_without_calling_gateway`; `PaymentEndpointsTest::test_start_payment_returns_201_then_200` |
| Solo el propietario paga su pedido pendiente | `StartPaymentAttemptService` | `StartPaymentAttemptTest::test_other_users_order_is_not_found`, `test_expired_order_is_not_payable`; `PaymentEndpointsTest::test_guest_cannot_start_payment` |
| Datos del comprador completos | `StartPaymentAttemptService` | `StartPaymentAttemptTest::test_incomplete_snapshot_is_rejected`; `PaymentEndpointsTest::test_start_payment_incomplete_snapshot_returns_422` |
| Fallo de pasarela no deja intento abierto | `StartPaymentAttemptService` | `StartPaymentAttemptTest::test_gateway_failure_marks_attempt_failed` |
| La notificación no acredita; solo dispara la consulta | `PaymentNotificationController` | `PaymentEndpointsTest::test_payload_cannot_force_payment`, `test_valid_notification_triggers_server_verification` |
| Firma inválida rechazada | `PaymentNotificationController` | `PaymentEndpointsTest::test_invalid_signature_is_rejected_without_verification` |
| Notificación duplicada procesada una vez | `PaymentNotificationController` | `PaymentEndpointsTest::test_duplicate_event_is_processed_once` |
| Autoridad única de evidencia de verificación | `VerifyPaymentService` | `VerificationAuthorityTest::test_only_verify_service_writes_verification_evidence` |
| Pedido pagado una sola vez | `ApplyVerifiedPaymentService` | `VerifyPaymentTest::test_authorized_status_marks_order_paid_once` |
| Monto distinto abre incidencia | `ApplyVerifiedPaymentService` | `VerifyPaymentTest::test_amount_mismatch_opens_incident_and_order_stays_pending` |
| Rechazo o estado desconocido no paga | `VerifyPaymentService` | `VerifyPaymentTest::test_declined_status_does_not_pay`, `test_unknown_state_is_uncertain_without_verification_evidence`, `test_payable_without_amount_is_uncertain` |
| Concurrencia y resultados tardíos | `VerifyPaymentService` (bloqueo por intento) | `VerifyPaymentTest::test_concurrent_verification_returns_busy`, `test_late_response_does_not_regress_final_attempt`, `test_query_failure_changes_nothing` |
| Conciliación periódica | `ReconcilePaymentAttemptsService` | `ReconcilePaymentAttemptsTest` (5 pruebas, incluida `test_command_is_scheduled`) |
| Constancia solo del propietario y sin dirección/teléfono | `PaymentReceiptController` | `PaymentReceiptTest::test_owner_sees_receipt_of_paid_order`, `test_pending_order_has_no_receipt`, `test_other_user_cannot_see_receipt`, `test_receipt_does_not_show_address_or_phone` |

## 5. Estado actual

**Implementado y probado con el simulador de pruebas:** pedido pendiente con importes del servidor, inicio idempotente del intento, recepción de notificaciones con deduplicación y firma, verificación servidor-servidor, aplicación única del pago, incidencias, conciliación cada 10 minutos y constancia automática.

**Espera la integración Pay-me/Alignet:** adaptador real en `app/Integrations/Payme/`, checkout del frontend, página de retorno, HTTPS, credenciales y documentación oficial (ver [requisitos Pay-me/Alignet](PAYME_ALIGNET_REQUISITOS.md)). La consulta de Tesorería se muestra como etapa del proceso; su pantalla no forma parte de este documento. **No se realiza ningún cobro real.**
