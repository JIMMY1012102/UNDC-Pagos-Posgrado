# Controles de seguridad de la información

Matriz de controles alineada a ISO/IEC 27001:2022 (Anexo A). Solo describe lo que el código hace hoy; lo que falta figura como **pendiente**. Pruebas en `tests/Feature/` (se indica `Archivo::método`).

Referencias del Anexo A usadas: A.5.15 control de acceso, A.5.17 información de autenticación, A.5.34 privacidad y datos personales, A.8.3 restricción de acceso a la información, A.8.5 autenticación segura, A.8.9 gestión de la configuración, A.8.12 prevención de fuga de datos, A.8.15 registro, A.8.24 criptografía, A.8.25–A.8.28 desarrollo seguro, A.8.31 separación de entornos.

## Matriz

| Control (ISO 27001) | Dónde se implementa | Prueba que lo respalda | Estado |
|---|---|---|---|
| Autenticación de compradores (A.8.5) | Módulo `Usuarios`: login con contraseña `hashed` y oculta en `App\Models\User`; rutas protegidas por `auth` | `OrderFlowTest::test_guest_cannot_query_or_create_orders`, `BuyerProfileApiTest::test_guest_cannot_read_or_write_buyer_profile`, `PaymentEndpointsTest::test_guest_cannot_start_payment` | Implementado |
| Límite de intentos de acceso (A.8.5) | `throttle` en rutas de módulos (14 usos en `app/Modules/*/routes.php`) | `LoginRateLimitTest::test_limit_keeps_login_page_available_and_never_flashes_password` | Implementado |
| Roles y permisos con Spatie, denegado por defecto (A.5.15) | `spatie/laravel-permission`, `HasRoles` en `User`, `config/permission.php`; sin roles sembrados | `SpatieAuthorizationTest::test_new_buyer_has_no_roles_or_permissions_by_default`, `test_roles_and_permissions_require_explicit_assignment` | Implementado (base) |
| Autorización por rol en rutas de personal (A.5.15) | Ninguna ruta usa `role:`/`permission:`; no hay pantallas de Tesorería | — | Pendiente |
| Google OAuth seguro (A.5.17) | `Usuarios`, Socialite; `GOOGLE_LOGIN_ENABLED=false` | `GoogleOAuthTest::test_google_login_is_disabled_by_default`, `test_existing_email_cannot_be_silently_linked_to_new_google_subject`, `test_unverified_provider_email_is_refused` | Implementado, deshabilitado |
| Aislamiento por propietario (A.8.3) | `Pedidos`, `Carrito`, `Pagos` filtran por usuario | `OrderFlowTest::test_ownership_is_enforced_for_cart_detail_and_history`, `PrepurchaseFlowTest::test_one_buyers_cart_not_exposed_to_another_buyer`, `PaymentReceiptTest::test_other_user_cannot_see_receipt` | Implementado |
| Token de carrito anónimo guardado como hash (A.8.24) | Módulo de carrito | `CartApiTest::test_cart_creation_returns_one_time_token_and_stores_only_hash` | Implementado |
| Precios solo en servidor (A.8.26) | `Catalogo` (`PricingPolicy`, adaptador Sispagos); `Pedidos` recalcula en la transacción | `OrderFlowTest::test_quote_and_order_use_approved_price_not_browser_or_legacy_amount`, `test_ambiguous_tariffs_and_invalid_catalog_prices_are_blocked` | Implementado |
| Idempotencia de pedidos y pagos (A.8.26) | `Pedidos` (un pedido por carrito); `StartPaymentAttemptService`; notificaciones con digest único | `OrderFlowTest::test_retry_returns_same_order_and_preserves_snapshot`, `test_database_rejects_duplicate_order_for_same_cart`, `StartPaymentAttemptTest::test_second_call_reuses_attempt_without_calling_gateway`, `PaymentEndpointsTest::test_duplicate_event_is_processed_once` | Implementado |
| Verificación servidor-servidor (A.8.26) | `VerifyPaymentService` (única autoridad de `verified_at`), `ApplyVerifiedPaymentService` | `VerificationAuthorityTest::test_only_verify_service_writes_verification_evidence`, `OrderFlowTest::test_authorized_status_without_server_verification_does_not_mark_order_paid` | Implementado (con simulador) |
| La redirección o la notificación no acreditan el pago (A.8.26) | `PaymentNotificationController` solo dispara la consulta; no existe endpoint que marque `paid` | `PaymentEndpointsTest::test_payload_cannot_force_payment`, `test_invalid_signature_is_rejected_without_verification` | Implementado |
| Incidencias ante montos distintos, duplicados o tardíos (A.8.26) | `ApplyVerifiedPaymentService` → `tienda_incidencias_pago` | `OrderFlowTest::test_amount_mismatch_and_late_payment_create_incidents_without_marking_paid`, `test_second_verified_charge_is_recorded_as_duplicate_incident` | Implementado |
| Cobro deshabilitado por defecto (A.8.31) | `PAYME_ENABLED=false`, `UnavailablePaymentGateway` | `StartPaymentAttemptTest::test_disabled_payments_are_rejected`, `test_container_defaults_to_unavailable_gateway` | Implementado |
| Manejo de secretos (A.8.12, A.5.17) | `.gitignore` excluye `.env`, `.env.backup`, `.env.production`; solo se versiona `.env.example` | Revisión de `.gitignore` (sin prueba automática) | Implementado |
| Datos personales (A.5.34) | Constancia sin dirección ni teléfono; perfil validado y normalizado; documentos indican `identity_verified=false` | `PaymentReceiptTest::test_receipt_does_not_show_address_or_phone`, `BuyerProfileApiTest::test_authenticated_user_can_save_only_their_profile` | Implementado |
| No registrar datos personales en logs (A.5.34, A.8.15) | Regla documentada; los módulos no usan `Log::` | — | Implementado por diseño; sin prueba |
| SISPAGOS solo lectura (A.8.3, A.8.31) | Módulo `Sispagos`: solo consultas (`PublishedCatalogQuery`, `PosgradoOfficesQuery`); `Pedidos` consulta vía `Catalogo` | `SevenModuleBoundariesTest::test_pedidos_asks_catalogo_instead_of_querying_the_legacy_tables_directly`, `SpanishColumnNamesTest::test_business_columns_are_renamed_without_touching_public_legacy_tables`, `PaymentsSchemaTest::test_reconciliation_can_reference_legacy_bank_result_without_changing_it` | Implementado |
| Trazabilidad de pedidos y pagos (A.8.15) | `tienda_historial_estados_pedido`, `tienda_eventos_notificacion_pago` (digest SHA-256 del cuerpo), `tienda_pagos_aplicados_pedidos` | `OrderFlowTest::test_verified_payment_is_applied_once_and_paid_transition_is_recorded`, `test_expiry_is_recorded_once_and_never_marks_paid` | Implementado |
| Auditoría de acciones de personal (A.8.15) | — | — | Pendiente |
| Cabeceras de seguridad: `nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy` (A.8.26) | `app/Http/Middleware/SecurityHeaders.php`, global en `bootstrap/app.php` | `SecurityHeadersTest::test_home_has_security_headers_and_no_hsts_over_http`, `test_catalog_page_has_security_headers`, `test_api_response_has_security_headers` | Implementado |
| Content Security Policy (A.8.26) | `SecurityHeaders` en modo `Content-Security-Policy-Report-Only` | `SecurityHeadersTest` (todas las rutas probadas) | Implementado en observación; pasar a bloqueo tras validar vistas |
| HSTS solo bajo HTTPS (A.8.24) | `SecurityHeaders` (`$request->isSecure()`); en preproducción, `https://market.undc.edu.pe` devuelve `Strict-Transport-Security` con `includeSubDomains` | `SecurityHeadersTest::test_hsts_is_sent_only_over_https` | Implementado y activo en preproducción; confirmar en producción |
| Configuración segura: `APP_DEBUG=false`, cookie `secure` por entorno (A.8.9) | `.env.example`, `config/session.php` (`SESSION_SECURE_COOKIE`) | `SecurityHeadersTest::test_session_cookie_security_follows_the_environment` | Implementado; `SESSION_SECURE_COOKIE=true` al activar HTTPS |
| Cifrado en tránsito, HTTPS (A.8.24) | Preproducción en `https://market.undc.edu.pe`, con certificado válido; cookies de sesión y XSRF con `secure` y `samesite=lax`, y la cookie de sesión también con `httponly` | Comprobación operativa en preproducción (06/12/2026) | Implementado en preproducción; confirmar en producción |
| Asistente OTIA: límite de uso y herramientas de solo lectura (A.8.26) | `AppServiceProvider` limita el endpoint a 20 mensajes por minuto y 100 por día por IP; `routes.php` aplica el limitador; `mcp_server.py` expone solo consultas GET del catálogo | Límites: `SeguridadLimitesT072Test::test_asistente_tiene_tope_diario_y_sigue_el_limite_por_minuto`; endpoint: `tests/Feature/Modules/AssistantTest.php`; herramientas de solo lectura: `app/Modules/Asistente/Agent/tests/test_agent.py::McpServerContractTests::test_server_exposes_only_read_only_catalog_tools` | Implementado |

## Brechas conocidas y plan

| Brecha | Riesgo | Plan |
|---|---|---|
| Demo en HTTP, sin TLS (resuelta en preproducción) | Credenciales y sesión expuestas en tránsito; Pay-me y Google exigen HTTPS | Resuelta en preproducción con certificado válido y HTTPS; confirmar lo mismo en producción ([checklist](CHECKLIST_DESPLIEGUE.md)) |
| Sin autorización por rol en rutas de personal | No hay segregación de funciones para Tesorería | Definir roles con OTI/Tesorería; Gate/Policy + middleware Spatie |
| Sin auditoría de acciones de personal | Falta evidencia de quién consultó o concilió | Registro de auditoría al crear pantallas internas |
| Adaptador Pay-me inexistente | Flujo probado solo con simulador | Integración tras recibir documentación ([requisitos](PAYME_ALIGNET_REQUISITOS.md)) |
| Regla «no registrar datos personales» sin prueba | Regresión silenciosa | Añadir prueba que revise logs en flujos de perfil y pago |
| Datos DEMO en el catálogo | Información no oficial | En preproducción, el concepto DEMO está oculto (`esta_publicado=0`) y se retirará; la oficina usa el slug `posgrado` |
| Credencial de publicación heredada del entorno personal anterior | Acceso residual de despliegue | Verificar con OTI que no se reutilice; retirar secretos de CI que ya no correspondan |
| Política de `EXTORNADO` y de intentos abandonados | Decisiones de conciliación sin dueño | Definir con Tesorería antes de habilitar cobro |
