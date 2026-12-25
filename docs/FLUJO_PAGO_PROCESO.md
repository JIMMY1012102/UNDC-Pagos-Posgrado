# Proceso del trámite de pago

Descripción del trámite de pago de Posgrado como proceso (enfoque de gestión de procesos ITIL / ISO 21001): actores, estados, controles y evidencia. Los estados provienen del código: `EstadoIntentoPago` y `EstadoCobroPasarela` (`app/Modules/Pagos/Enums/`) y los valores de `tienda_pedidos.estado` usados por Pedidos y Pagos (el pedido no tiene Enum propio).

> **Estado:** Culqi está integrada para pagos con tarjeta y Yape. Por defecto permanece deshabilitada hasta configurar `CULQI_ENABLED=true` y las llaves requeridas; cuando está apagada se usa `PasarelaApagada`. No se ofrecen efectivo, otras billeteras ni Cuotéalo.

## 1. Flujo por carriles

```mermaid
flowchart LR
    subgraph EST[Estudiante]
        A[Explora el catálogo] --> B[Agrega conceptos al carrito]
        B --> C[Revisa y confirma el pedido]
        F[Paga con tarjeta o Yape]
        R[Vuelve a la tienda]
        K[Descarga la constancia]
    end
    subgraph SIS[Sistema UNDC]
        D[Pedido pendiente con código e importes del servidor]
        E[Intento de pago idempotente]
        H[Recibe el token del formulario]
        I[Servidor crea y confirma el cargo con Culqi]
        J[Pedido pagado]
        CN[Constancia automática]
        INC[Incidencia de pago]
    end
    subgraph PSP[Culqi]
        G[Formulario seguro de tarjeta o Yape]
        N[Entrega el token al navegador]
        Q[Confirma el cargo al servidor]
    end
    subgraph TES[Tesorería]
        T[Consulta pagos e incidencias]
    end
    C --> D --> E --> F --> G --> N --> H --> I
    I <--> Q
    G --> R
    R -. no acredita el pago .-> I
    I -->|cargo confirmado y monto coincide| J --> CN --> K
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

### Intento de pago (`EstadoIntentoPago`)

```mermaid
stateDiagram-v2
    [*] --> initiated: PrepararFormularioPago
    initiated --> failed: no se puede preparar el checkout
    initiated --> pending_verification: consulta servidor-servidor
    initiated --> uncertain: conciliación sin sesión o estado no reconocido
    pending_verification --> authorized: authorized / settled
    pending_verification --> declined
    pending_verification --> expired
    pending_verification --> cancelled
    pending_verification --> uncertain: reversed / invalid / uncertain
    initiated --> authorized: cargo confirmado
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

### Transacción del proveedor (`EstadoCobroPasarela`)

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

Si la respuesta del proveedor no permite confirmar el resultado, el intento queda `uncertain`. Tipos de incidencia (`TipoIncidenciaPago`): `duplicate_charge`, `uncertain`, `mismatch`, `late_payment`.

## 3. Verificación servidor-servidor

```mermaid
sequenceDiagram
    autonumber
    actor E as Estudiante
    participant N as Navegador
    participant S as Sistema UNDC
    participant P as Culqi
    E->>S: Iniciar pago del pedido
    S->>S: Bloquea el pedido y reutiliza el intento abierto (idempotente)
    S-->>N: Llave pública, monto y URL de cargo
    N->>P: Abre el formulario de Culqi
    P-->>N: Token de tarjeta o Yape
    N->>S: Envía token y datos de autenticación 3DS si corresponde
    S->>P: Crea el cargo con llave privada
    alt Culqi solicita 3DS
        P-->>S: Requiere autenticación
        S-->>N: Solicita completar la verificación del banco
        N->>P: Completa el desafío 3DS
        P-->>N: Resultado de autenticación
        N->>S: Reenvía autenticación al servidor
        S->>P: Confirma el cargo
    end
    P-->>S: Resultado del cargo
    S->>S: Verifica monto y resultado antes de aplicar el pago
    alt cargo confirmado y monto coincide
        S->>S: Pedido paid una sola vez y constancia disponible
    else resultado incierto o monto distinto
        S->>S: Conserva el intento para revisión o abre incidencia
    end
    Note over N,S: Volver a la tienda no acredita el pago
```

## 4. Controles

| Control | Dónde | Prueba automática que lo respalda |
|---|---|---|
| Culqi deshabilitada por defecto si faltan el interruptor o las llaves | `config/payments.php`, `AppServiceProvider`, `PasarelaApagada` | `CulqiGatewayTest`; `PaymentEndpointsTest::test_start_payment_disabled_returns_503` |
| Los datos de la tarjeta se tokenizan en Culqi; el servidor crea el cargo | `ConexionApiCulqi`, `CrearCargoEnCulqi` | `CulqiGatewayTest`; `tests/frontend/culqi.cjs` |
| Inicio idempotente | `PrepararFormularioPago` (bloqueo del pedido) | `StartPaymentAttemptTest::test_second_call_reuses_attempt_without_calling_gateway`; `PaymentEndpointsTest::test_start_payment_returns_201_then_200` |
| Solo el propietario paga su pedido pendiente | `PrepararFormularioPago` | `StartPaymentAttemptTest::test_other_users_order_is_not_found`, `test_expired_order_is_not_payable`; `PaymentEndpointsTest::test_guest_cannot_start_payment` |
| Datos del comprador completos | `PrepararFormularioPago` | `StartPaymentAttemptTest::test_incomplete_snapshot_is_rejected`; `PaymentEndpointsTest::test_start_payment_incomplete_snapshot_returns_422` |
| Fallo de pasarela no deja intento abierto | `PrepararFormularioPago` | `StartPaymentAttemptTest::test_gateway_failure_marks_attempt_failed` |
| Un aviso HTTP no acredita un pago | `RecibirAvisosPasarelaController` (no acredita); Culqi se confirma mediante el cargo iniciado por el servidor | `PaymentEndpointsTest::test_payload_cannot_force_payment`; `CulqiGatewayTest` |
| Idempotencia de notificaciones del contrato genérico | `RecibirAvisosPasarelaController` | `PaymentEndpointsTest::test_duplicate_event_is_processed_once` (flujo de prueba) |
| Autoridad única de evidencia de verificación | `ConsultarCobroEnPasarela` | `VerificationAuthorityTest::test_only_verify_service_writes_verification_evidence` |
| Pedido pagado una sola vez | `MarcarPedidoPagado` | `VerifyPaymentTest::test_authorized_status_marks_order_paid_once` |
| Monto distinto abre incidencia | `MarcarPedidoPagado` | `VerifyPaymentTest::test_amount_mismatch_opens_incident_and_order_stays_pending` |
| Rechazo o estado desconocido no paga | `ConsultarCobroEnPasarela` | `VerifyPaymentTest::test_declined_status_does_not_pay`, `test_unknown_state_is_uncertain_without_verification_evidence`, `test_payable_without_amount_is_uncertain` |
| Tarjeta rechazada por Culqi (`card_error` 402, o `operacion_denegada` solo con HTTP 4xx) avisa rechazo con mensaje genérico y deja reintentar; cualquier otro tipo, 5xx o corte bloquea el reintento | `CrearCargoEnCulqi` | `CulqiGatewayTest::test_card_error_returns_402_and_attempt_stays_open`, `test_operacion_denegada_400_is_a_decline_and_attempt_stays_open`, `test_invalid_request_error_400_stays_provider_error`, `test_operacion_denegada_with_500_stays_unknown_and_blocks_retry` |
| Concurrencia y resultados tardíos | `ConsultarCobroEnPasarela` (bloqueo por intento) | `VerifyPaymentTest::test_concurrent_verification_returns_busy`, `test_late_response_does_not_regress_final_attempt`, `test_query_failure_changes_nothing` |
| Conciliación periódica | `ReconsultarPagosSinResolver` | `ReconcilePaymentAttemptsTest` (5 pruebas, incluida `test_command_is_scheduled`) |
| Constancia solo del propietario y sin dirección/teléfono | `VerConstanciaPagoController` | `PaymentReceiptTest::test_owner_sees_receipt_of_paid_order`, `test_pending_order_has_no_receipt`, `test_other_user_cannot_see_receipt`, `test_receipt_does_not_show_address_or_phone` |

## 5. Estado actual

**Implementado para tarjeta y Yape con Culqi:** inicio idempotente, formulario de Culqi, tokenización fuera del servidor de UNDC, creación del cargo desde el servidor, verificación 3DS cuando el banco la solicita y aplicación única tras confirmar el cargo. La habilitación depende de `CULQI_ENABLED=true` y las llaves de Culqi. No se ofrecen efectivo, otras billeteras ni Cuotéalo. La consulta de Tesorería se muestra como etapa del proceso; su pantalla no forma parte de este documento.
