# Glosario de nombres técnicos (propuesta)

**Para quién:** OTI, soporte y responsables que deban localizar datos o evaluar una futura normalización de nombres.  
**Qué responde:** qué significan los nombres actuales, qué nombre español se propone y qué términos deben conservarse por compatibilidad.

> Esta es una propuesta para revisión del dueño; no renombra código, tablas, columnas ni JSON. Se basa en las migraciones, el diccionario de columnas y las descripciones técnicas disponibles. `❓` identifica un nombre cuyo uso exacto debe confirmarse antes de aprobar una equivalencia.

## Reglas para proponer nombres

- El nombre expresa qué hace o guarda, según el contexto; no se traduce palabra por palabra.
- En identificadores PHP y nombres de archivo se propone español sin tildes ni eñes. Se conservan las convenciones del lenguaje y del framework (`class`, `function`, `Controller`, `Request`, `Cache`, entre otras).
- Los nombres históricos `tm_*` y sus columnas son de SISPAGOS: no se renombran ni modifican.
- Los valores de estado, códigos externos, monedas, rutas y llaves del JSON son contratos vigentes; las equivalencias de este documento no autorizan cambiarlos.
- Las tablas y columnas que ya están en español se conservan. `id`, `slug`, `created_at`, `updated_at` y los identificadores técnicos de integración no se traducen en esta propuesta.
- `tienda_categorias` también es una tabla propia, aunque se añadió después del grupo inicial de 23 tablas.

## Columnas por tabla

Las columnas de negocio listadas son el nombre físico actual y, entre paréntesis, el nombre previo cuando la migración lo renombró. La propuesta conserva el nombre físico español. Los campos técnicos que permanecen en inglés se muestran como “sin cambio” y se explican en la tabla de excepciones.

| Tabla | Columna actual | Nombre propuesto | Qué guarda |
|---|---|---|---|
| `tienda_configuracion_oficinas` | `legacy_office_id` | Sin cambio | ID de oficina del maestro SISPAGOS relacionado. |
| | `slug` | Sin cambio | Identificador legible usado en la URL o referencia de la oficina. |
| | `catalogo_habilitado` (`catalog_enabled`) | `catalogo_habilitado` | Indica si se habilitó el catálogo de esa oficina. |
| | `nombre_visible` (`display_name`) | `nombre_visible` | Nombre alternativo para mostrar en la tienda. |
| `tienda_conceptos_catalogo` | `legacy_concept_id` | Sin cambio | ID del concepto del maestro `tm_conceptos`. |
| | `legacy_office_id` | Sin cambio | ID de la oficina del maestro `tm_oficina`. |
| | `slug` | Sin cambio | Identificador legible de la publicación. |
| | `descripcion` (`description`) | `descripcion` | Descripción pública del concepto. |
| | `requisitos` (`requirements`) | `requisitos` | Requisitos informados para el concepto. |
| | `categoria_codigo` (`category`) | `categoria_codigo` | Código de clasificación del catálogo; no es la FK `categoria_id`. |
| | `categoria_id` | `categoria_id` | ID de la categoría de tienda asociada. |
| | `requiere_verificacion_elegibilidad` (`requires_eligibility_check`) | `requiere_verificacion_elegibilidad` | Indica si hace falta una validación de elegibilidad. |
| | `esta_publicado` (`is_published`) | `esta_publicado` | Indica si la publicación está visible según la consulta del catálogo. |
| `tienda_versiones_tarifas` | `concepto_catalogo_id` (`catalog_item_id`) | `concepto_catalogo_id` | ID de la publicación a la que corresponde la tarifa. |
| | `monto` (`amount`) | `monto` | Importe de la tarifa. |
| | `moneda` (`currency`) | `moneda` | Código de moneda de la tarifa. |
| | `vigente_desde` (`valid_from`) | `vigente_desde` | Inicio de vigencia. |
| | `vigente_hasta` (`valid_until`) | `vigente_hasta` | Fin de vigencia, si existe. |
| | `referencia_aprobacion` (`approval_reference`) | `referencia_aprobacion` | Referencia de aprobación asociada a la tarifa. |
| | `esta_aprobado` (`is_approved`) | `esta_aprobado` | Indica si la versión de tarifa se aprobó. |
| `tienda_perfiles_compradores` | `usuario_id` (`user_id`) | `usuario_id` | Cuenta web relacionada; no representa al personal de `tm_usuario`. |
| | `nombres` (`first_names`) | `nombres` | Nombres del comprador. |
| | `apellidos` (`last_names`) | `apellidos` | Apellidos del comprador. |
| | `tipo_documento` (`document_type`) | `tipo_documento` | Tipo de documento declarado. |
| | `numero_documento` (`document_number`) | `numero_documento` | Número de documento declarado. |
| | `telefono` (`phone`) | `telefono` | Teléfono de contacto. |
| | `correo_contacto` (`contact_email`) | `correo_contacto` | Correo de contacto del perfil. |
| | `direccion_linea_1` (`line_1`) | `direccion_linea_1` | Primera línea de dirección. |
| | `direccion_linea_2` (`line_2`) | `direccion_linea_2` | Segunda línea de dirección, si existe. |
| | `ciudad` (`city`) | `ciudad` | Ciudad declarada. |
| | `region` (`state`) | `region` | Región o estado declarado. |
| | `pais` (`country`) | `pais` | País declarado. |
| | `codigo_pais_telefono` (`phone_country_code`) | `codigo_pais_telefono` | Prefijo telefónico internacional. |
| `tienda_identidades_oauth` | `usuario_id` (`user_id`) | `usuario_id` | Cuenta web vinculada con la identidad externa. |
| | `proveedor` (`provider`) | `proveedor` | Identifica el proveedor de identidad. |
| | `provider_subject` | Sin cambio | Identificador de la cuenta asignado por el proveedor OAuth. |
| `tienda_beneficiarios` | `perfil_comprador_id` (`customer_profile_id`) | `perfil_comprador_id` | Perfil comprador al que pertenece el beneficiario. |
| | `nombres` (`first_names`) | `nombres` | Nombres del beneficiario. |
| | `apellidos` (`last_names`) | `apellidos` | Apellidos del beneficiario. |
| | `tipo_documento` (`document_type`) | `tipo_documento` | Tipo de documento declarado. |
| | `numero_documento` (`document_number`) | `numero_documento` | Número de documento declarado. |
| | `correo` (`email`) | `correo` | Correo del beneficiario, si se registró. |
| | `telefono` (`phone`) | `telefono` | Teléfono del beneficiario, si se registró. |
| `tienda_carritos` | `usuario_id` (`user_id`) | `usuario_id` | Propietario web vinculado, si el carrito no es anónimo. |
| | `token_hash` | Sin cambio | Hash de acceso del carrito anónimo; no es el token en texto claro. |
| | `moneda` (`currency`) | `moneda` | Código de moneda del carrito. |
| | `estado` (`status`) | `estado` | Estado almacenado del carrito; sus valores no se traducen. |
| | `vence_en` (`expires_at`) | `vence_en` | Fecha y hora de caducidad, si aplica. |
| | `usuario_activo_id` (`active_user_id`) | `usuario_activo_id` | Columna generada para identificar al usuario con carrito activo. |
| `tienda_detalles_carrito` | `carrito_id` (`cart_id`) | `carrito_id` | Carrito al que pertenece la línea. |
| | `concepto_catalogo_id` (`catalog_item_id`) | `concepto_catalogo_id` | Publicación seleccionada. |
| | `beneficiario_id` (`beneficiary_id`) | `beneficiario_id` | Beneficiario asociado, si existe. |
| | `cantidad` (`quantity`) | `cantidad` | Unidades seleccionadas. |
| `tienda_pedidos` | `codigo` (`code`) | `codigo` | Código público del pedido. |
| | `usuario_id` (`user_id`) | `usuario_id` | Cuenta web propietaria. |
| | `carrito_id` (`cart_id`) | `carrito_id` | Carrito de origen, si existe. |
| | `estado` (`status`) | `estado` | Estado del pedido; conservar los valores actuales. |
| | `moneda` (`currency`) | `moneda` | Código de moneda del pedido. |
| | `monto_total` (`total_amount`) | `monto_total` | Importe total registrado para el pedido. |
| | `comprador_nombres` (`buyer_first_names`) | `comprador_nombres` | Nombres guardados como instantánea del comprador. |
| | `comprador_apellidos` (`buyer_last_names`) | `comprador_apellidos` | Apellidos guardados como instantánea del comprador. |
| | `comprador_tipo_documento` (`buyer_document_type`) | `comprador_tipo_documento` | Tipo de documento en la instantánea. |
| | `comprador_numero_documento` (`buyer_document_number`) | `comprador_numero_documento` | Número de documento en la instantánea. |
| | `comprador_correo` (`buyer_email`) | `comprador_correo` | Correo en la instantánea. |
| | `comprador_telefono` (`buyer_phone`) | `comprador_telefono` | Teléfono en la instantánea, si existe. |
| | `vence_en` (`expires_at`) | `vence_en` | Caducidad del pedido, si aplica. |
| | `confirmado_en` (`confirmed_at`) | `confirmado_en` | Fecha y hora de confirmación, si existe. |
| | `pagado_en` (`paid_at`) | `pagado_en` | Fecha y hora registrada de pago, si existe. |
| | `cancelado_en` (`cancelled_at`) | `cancelado_en` | Fecha y hora de cancelación, si existe. |
| | `comprador_direccion_linea_1` (`buyer_address_line_1`) | `comprador_direccion_linea_1` | Primera línea de dirección de la instantánea. |
| | `comprador_direccion_linea_2` (`buyer_address_line_2`) | `comprador_direccion_linea_2` | Segunda línea de dirección, si existe. |
| | `comprador_direccion_ciudad` (`buyer_address_city`) | `comprador_direccion_ciudad` | Ciudad en la instantánea. |
| | `comprador_direccion_region` (`buyer_address_state`) | `comprador_direccion_region` | Región en la instantánea. |
| | `comprador_direccion_pais` (`buyer_address_country`) | `comprador_direccion_pais` | País en la instantánea. |
| | `comprador_codigo_pais_telefono` (`buyer_phone_country_code`) | `comprador_codigo_pais_telefono` | Prefijo telefónico internacional en la instantánea. |
| `tienda_detalles_pedido` | `pedido_id` (`order_id`) | `pedido_id` | Pedido al que pertenece la línea. |
| | `concepto_catalogo_id` (`catalog_item_id`) | `concepto_catalogo_id` | Publicación que originó la línea. |
| | `legacy_concept_id` | Sin cambio | ID del concepto histórico conservado en la instantánea. |
| | `legacy_office_id` | Sin cambio | ID de la oficina histórica conservado en la instantánea. |
| | `beneficiario_id` (`beneficiary_id`) | `beneficiario_id` | Beneficiario relacionado, si existe. |
| | `codigo_concepto` (`concept_code`) | `codigo_concepto` | Código del concepto guardado al crear la línea. |
| | `concepto_nombre` (`concept_name`) | `concepto_nombre` | Nombre del concepto guardado al crear la línea. |
| | `cantidad` (`quantity`) | `cantidad` | Unidades de la línea. |
| | `monto_unitario` (`unit_amount`) | `monto_unitario` | Importe de una unidad. |
| | `monto_total` (`total_amount`) | `monto_total` | Importe de la línea. |
| | `beneficiario_nombres` (`beneficiary_first_names`) | `beneficiario_nombres` | Nombres del beneficiario guardados en la línea. |
| | `beneficiario_apellidos` (`beneficiary_last_names`) | `beneficiario_apellidos` | Apellidos del beneficiario guardados en la línea. |
| | `beneficiario_tipo_documento` (`beneficiary_document_type`) | `beneficiario_tipo_documento` | Tipo de documento guardado en la línea. |
| | `beneficiario_numero_documento` (`beneficiary_document_number`) | `beneficiario_numero_documento` | Número de documento guardado en la línea. |
| `tienda_historial_estados_pedido` | `pedido_id` (`order_id`) | `pedido_id` | Pedido cuyo estado registra el evento. |
| | `usuario_actor_id` (`actor_user_id`) | `usuario_actor_id` | Cuenta web que realizó la acción, si se conoce. |
| | `estado_anterior` (`from_status`) | `estado_anterior` | Estado previo al cambio, si existe. |
| | `estado_nuevo` (`to_status`) | `estado_nuevo` | Estado resultante; conservar su valor literal. |
| | `motivo` (`reason`) | `motivo` | Motivo registrado, si existe. |
| | `contexto` (`context`) | `contexto` | Contexto JSON del evento, si existe. |
| | `ocurrido_en` (`occurred_at`) | `ocurrido_en` | Fecha y hora del evento. |
| `tienda_intentos_pago` | `pedido_id` (`order_id`) | `pedido_id` | Pedido para el que se inició el intento. |
| | `canal` (`channel`) | `canal` | Canal usado para el intento; los valores no se traducen. |
| | `proveedor` (`provider`) | `proveedor` | Proveedor de pago asociado; no implica que esté activo. |
| | `estado` (`status`) | `estado` | Estado del intento; conservar el valor del sistema. |
| | `referencia_sesion_proveedor` (`provider_session_reference`) | `referencia_sesion_proveedor` | Referencia de sesión devuelta por el proveedor. |
| | `idempotency_key` | Sin cambio | Clave técnica que evita iniciar dos veces la misma operación. |
| | `monto_solicitado` (`requested_amount`) | `monto_solicitado` | Importe solicitado al proveedor. |
| | `moneda` (`currency`) | `moneda` | Código de moneda solicitado. |
| | `iniciado_en` (`started_at`) | `iniciado_en` | Fecha y hora de inicio. |
| | `finalizado_en` (`finished_at`) | `finalizado_en` | Fecha y hora de finalización, si existe. |
| | `metadatos_no_sensibles` (`non_sensitive_metadata`) | `metadatos_no_sensibles` | Metadatos expresamente no sensibles del intento. |
| `tienda_transacciones_pago` | `pedido_id` (`order_id`) | `pedido_id` | Pedido relacionado con la transacción observada. |
| | `intento_pago_id` (`payment_attempt_id`) | `intento_pago_id` | Intento de pago relacionado, si existe. |
| | `proveedor` (`provider`) | `proveedor` | Proveedor al que pertenece la referencia externa. |
| | `referencia_transaccion_proveedor` (`provider_transaction_reference`) | `referencia_transaccion_proveedor` | Identificador de transacción entregado por el proveedor. |
| | `estado` (`status`) | `estado` | Estado verificado u observado; conservar sus valores. |
| | `monto` (`amount`) | `monto` | Importe informado para la transacción. |
| | `moneda` (`currency`) | `moneda` | Código de moneda informado. |
| | `fuente_verificacion` (`verification_source`) | `fuente_verificacion` | Origen de la verificación registrada. |
| | `observado_en` (`observed_at`) | `observado_en` | Fecha y hora en que se observó. |
| | `verificado_en` (`verified_at`) | `verificado_en` | Fecha y hora de verificación, si existe. |
| | `liquidado_en` (`settled_at`) | `liquidado_en` | Fecha y hora de liquidación, si existe. |
| | `evidence_digest` | Sin cambio | Resumen criptográfico de evidencia; no es la evidencia original. |
| `tienda_pagos_aplicados_pedidos` | `pedido_id` (`order_id`) | `pedido_id` | Pedido al que se aplica la transacción. |
| | `transaccion_pago_id` (`payment_transaction_id`) | `transaccion_pago_id` | Transacción asociada al pedido. |
| | `aplicado_en` (`claimed_at`) | `aplicado_en` | Fecha y hora de aplicación del pago al pedido. |
| `tienda_eventos_notificacion_pago` | `proveedor` (`provider`) | `proveedor` | Proveedor que originó el evento. |
| | `clave_evento` (`event_key`) | `clave_evento` | Identificador usado para reconocer el evento. |
| | `intento_pago_id` (`payment_attempt_id`) | `intento_pago_id` | Intento relacionado, si se identificó. |
| | `estado_procesamiento` (`processing_status`) | `estado_procesamiento` | Resultado/estado del procesamiento. |
| | `firma_valida` (`signature_valid`) | `firma_valida` | Resultado de la comprobación de firma, si aplica. |
| | `recibido_en` (`received_at`) | `recibido_en` | Fecha y hora de recepción. |
| | `procesado_en` (`processed_at`) | `procesado_en` | Fecha y hora de procesamiento, si existe. |
| | `motivo_fallo` (`failure_reason`) | `motivo_fallo` | Motivo de fallo registrado, si existe. |
| `tienda_incidencias_pago` | `pedido_id` (`order_id`) | `pedido_id` | Pedido relacionado, si se identificó. |
| | `transaccion_pago_id` (`payment_transaction_id`) | `transaccion_pago_id` | Transacción relacionada, si se identificó. |
| | `tipo` (`kind`) | `tipo` | Tipo de incidencia; conservar los valores existentes. |
| | `estado` (`status`) | `estado` | Estado de resolución; conservar los valores existentes. |
| | `descripcion` (`description`) | `descripcion` | Descripción de la incidencia. |
| | `resuelto_por_usuario_id` (`resolved_by`) | `resuelto_por_usuario_id` | Usuario que resolvió la incidencia, si consta. |
| | `resuelto_en` (`resolved_at`) | `resuelto_en` | Fecha y hora de resolución, si existe. |
| `tienda_reembolsos` | `transaccion_pago_id` (`payment_transaction_id`) | `transaccion_pago_id` | Transacción cuya devolución se registra. |
| | `referencia_reembolso_proveedor` (`provider_refund_reference`) | `referencia_reembolso_proveedor` | Referencia externa de devolución. |
| | `monto` (`amount`) | `monto` | Importe de la devolución. |
| | `moneda` (`currency`) | `moneda` | Código de moneda de la devolución. |
| | `estado` (`status`) | `estado` | Estado registrado de la devolución. |
| | `motivo` (`reason`) | `motivo` | Motivo registrado, si existe. |
| | `solicitado_por_usuario_id` (`requested_by`) | `solicitado_por_usuario_id` | Usuario que solicitó la devolución, si consta. |
| | `solicitado_en` (`requested_at`) | `solicitado_en` | Fecha y hora de solicitud. |
| | `completado_en` (`completed_at`) | `completado_en` | Fecha y hora de finalización, si existe. |
| `tienda_lotes_conciliacion` | `proveedor` (`provider`) | `proveedor` | Proveedor al que corresponde el lote, si aplica. |
| | `canal` (`channel`) | `canal` | Canal de origen del lote. |
| | `referencia_lote_externo` (`external_batch_reference`) | `referencia_lote_externo` | Identificador del lote en el sistema de origen. |
| | `estado` (`status`) | `estado` | Estado del lote; conservar sus valores. |
| | `periodo_desde` (`period_from`) | `periodo_desde` | Inicio del periodo informado. |
| | `periodo_hasta` (`period_until`) | `periodo_hasta` | Fin del periodo informado. |
| | `total_reportado` (`reported_total`) | `total_reportado` | Total indicado por la fuente. |
| | `moneda` (`currency`) | `moneda` | Código de moneda del lote. |
| | `conciliado_en` (`reconciled_at`) | `conciliado_en` | Fecha y hora de conciliación, si consta. |
| | `legacy_importer_id` | Sin cambio | Identificador de personal importador en `tm_usuario`. |
| `tienda_detalles_conciliacion` | `lote_conciliacion_id` (`reconciliation_batch_id`) | `lote_conciliacion_id` | Lote al que pertenece la fila. |
| | `numero_fila` (`row_number`) | `numero_fila` | Número de fila de origen. |
| | `transaccion_pago_id` (`payment_transaction_id`) | `transaccion_pago_id` | Transacción relacionada, si existe. |
| | `referencia_pago_externo` (`external_payment_reference`) | `referencia_pago_externo` | Referencia externa de pago. |
| | `codigo_deudor` (`debtor_code`) | `codigo_deudor` | Código de deudor del registro de origen. |
| | `codigo_concepto` (`concept_code`) | `codigo_concepto` | Código del concepto de origen. |
| | `referencia_cuota` (`installment_reference`) | `referencia_cuota` | Referencia de cuota informada. |
| | `monto_bruto` (`gross_amount`) | `monto_bruto` | Importe bruto informado. |
| | `monto_comision` (`fee_amount`) | `monto_comision` | Comisión informada, si existe. |
| | `monto_neto` (`net_amount`) | `monto_neto` | Importe neto informado. |
| | `moneda` (`currency`) | `moneda` | Código de moneda de la fila. |
| | `estado` (`status`) | `estado` | Estado asignado a la fila de conciliación. |
| | `operacion_bancaria_en` (`bank_operation_at`) | `operacion_bancaria_en` | Fecha/hora de operación bancaria si la fuente la proporciona. |
| | `conciliado_en` (`matched_at`) | `conciliado_en` | Fecha y hora en que se relacionó con un registro, si existe. |
| | `legacy_result_id` | Sin cambio | ID de resultado de `tm_resultado`, si se identificó. |
| | `legacy_recaudacion_id` | Sin cambio | ID de recaudación de `tm_recaudacion`, si se identificó. |
| `tienda_vinculos_sistemas_externos` | `codigo_sistema` (`system_code`) | `codigo_sistema` | Código del sistema externo. |
| | `entidad_externa` (`external_entity`) | `entidad_externa` | Tipo de entidad en el sistema externo. |
| | `clave_registro_externo` (`external_record_key`) | `clave_registro_externo` | Clave del registro externo. |
| | `pedido_id` (`order_id`) | `pedido_id` | Pedido vinculado, si existe. |
| | `transaccion_pago_id` (`payment_transaction_id`) | `transaccion_pago_id` | Transacción vinculada, si existe. |
| | `estado_sincronizacion` (`sync_status`) | `estado_sincronizacion` | Estado registrado de sincronización. |
| | `ultima_sincronizacion_en` (`last_synced_at`) | `ultima_sincronizacion_en` | Fecha y hora de última sincronización, si existe. |
| `tienda_validaciones_pago` | `pedido_id` (`order_id`) | `pedido_id` | Pedido evaluado. |
| | `transaccion_pago_id` (`payment_transaction_id`) | `transaccion_pago_id` | Transacción evaluada, si existe. |
| | `estado` (`status`) | `estado` | Resultado/estado de validación. |
| | `referencia_evidencia` (`evidence_reference`) | `referencia_evidencia` | Referencia de la evidencia revisada. |
| | `motivo_decision` (`decision_reason`) | `motivo_decision` | Motivo de la decisión registrada. |
| | `revisado_en` (`reviewed_at`) | `revisado_en` | Fecha y hora de revisión. |
| | `legacy_reviewer_id` | Sin cambio | Identificador del revisor en `tm_usuario`. |
| `tienda_constancias_validacion` | `validacion_pago_id` (`payment_validation_id`) | `validacion_pago_id` | Validación a la que corresponde la constancia. |
| | `pedido_id` (`order_id`) | `pedido_id` | Pedido relacionado. |
| | `codigo_constancia` (`certificate_code`) | `codigo_constancia` | Código identificador de constancia. |
| | `estado` (`status`) | `estado` | Estado de la constancia. |
| | `emitido_en` (`issued_at`) | `emitido_en` | Fecha y hora de emisión, si se emitió. |
| | `revocado_en` (`revoked_at`) | `revocado_en` | Fecha y hora de revocación, si se revocó. |
| | `motivo_revocacion` (`revocation_reason`) | `motivo_revocacion` | Motivo de revocación, si existe. |
| | `legacy_issuer_id` / `legacy_revoker_id` | Sin cambio | Identificadores de personal emisor/revocador en `tm_usuario`. |
| | `token_digest` ❓ | Sin cambio ❓ | El diccionario describe una preparación de token/QR; confirmar el nombre físico exacto del campo antes de aprobar. |
| `tienda_eventos_auditoria` | `usuario_comprador_actor_id` (`actor_buyer_user_id`) | `usuario_comprador_actor_id` | Cuenta web que realizó el evento, si el actor es comprador. |
| | `legacy_staff_id` | Sin cambio | Identificador de personal actor en `tm_usuario`, si aplica. |
| | `nombre_evento` (`event_name`) | `nombre_evento` | Nombre del evento auditado. |
| | `tipo_sujeto` (`subject_type`) | `tipo_sujeto` | Tipo de entidad afectada. |
| | `sujeto_id` (`subject_id`) | `sujeto_id` | Identificador de la entidad afectada. |
| | `correlacion_id` (`correlation_id`) | `correlacion_id` | Identificador técnico para relacionar operaciones. |
| | `contexto_seguro` (`safe_context`) | `contexto_seguro` | Contexto filtrado del evento; no debe contener secretos. |
| | `ocurrido_en` (`occurred_at`) | `ocurrido_en` | Fecha y hora del evento. |
| `tienda_categorias` | `legacy_office_id` | Sin cambio | Oficina propietaria de la categoría. |
| | `codigo` | `codigo` | Código de categoría. |
| | `nombre` | `nombre` | Nombre de categoría. |
| | `orden` | `orden` | Orden usado para presentar categorías. |

### Columnas técnicas y tablas de soporte

| Tabla/columna actual | Nombre propuesto | Qué guarda |
|---|---|---|
| Tablas `tienda_*`: `id` | Sin cambio | Identificador interno de la fila, donde la migración lo define. |
| Tablas con timestamps: `created_at`, `updated_at` | Sin cambio | Fechas técnicas de creación y actualización. No asumir que están en todas las tablas. |
| `idempotency_key` | Sin cambio | Clave técnica de idempotencia; no se traduce sin revisar integraciones. |
| `provider_subject` | Sin cambio | Identificador de usuario en el proveedor OAuth. |
| `token_hash`, `evidence_digest` y otros hashes/digests | Sin cambio | Resúmenes o hashes técnicos; nunca son el secreto original. |
| Columnas `legacy_*` | Sin cambio | Referencias a registros históricos de SISPAGOS; no son nombres traducibles de tablas `tm_*`. |
| `users.name`, `users.email`, `users.email_verified_at`, `users.password`, `users.remember_token`, `users.created_at`, `users.updated_at` | Sin cambio | Cuenta y autenticación web de compradores. No sustituye a `tm_usuario`. |
| `password_reset_tokens.email`, `token`, `created_at` | Sin cambio | Correo, token de recuperación y fecha de creación. |
| `sessions.id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity` | Sin cambio | Identificador, propietario opcional, metadatos y datos de sesión/última actividad. |
| `cache.key`, `value`, `expiration`; `cache_locks.key`, `owner`, `expiration` | Sin cambio | Claves y valores de caché, expiración y propietario de bloqueo. |
| `jobs.id`, `queue`, `payload`, `attempts`, `reserved_at`, `available_at`, `created_at` | Sin cambio | Trabajo en cola, contenido, intentos y tiempos de ejecución. |
| `job_batches.id`, `name`, `total_jobs`, `pending_jobs`, `failed_jobs`, `failed_job_ids`, `options`, `cancelled_at`, `created_at`, `finished_at` | Sin cambio | Lote de trabajos y contadores/fechas de su procesamiento. |
| `failed_jobs.id`, `uuid`, `connection`, `queue`, `payload`, `exception`, `failed_at` | Sin cambio | Trabajo fallido, origen, excepción y fecha del fallo. |
| `migrations.id`, `migration`, `batch` | Sin cambio | Registro de migraciones ejecutadas y su grupo. |
| `permissions`: `id`, `name`, `guard_name`, timestamps; `roles`: mismos campos | Sin cambio | Permisos/roles de Spatie. Confirmar configuración vigente antes de planificar cambios. |
| `model_has_permissions`: `permission_id`, `model_type`, `model_id`; `model_has_roles`: `role_id`, `model_type`, `model_id`; `role_has_permissions`: `permission_id`, `role_id` | Sin cambio | Relaciones polimórficas y asignaciones de permisos/roles de Spatie. |

Las tablas `tm_oficina`, `tm_rol`, `tm_usuario`, `tm_conceptos`, `tm_recaudacion` y `tm_resultado` son maestros históricos y de solo lectura para esta aplicación. Sus columnas no forman parte de una propuesta de renombrado.

## Clases, contratos y métodos por módulo

Los nombres propuestos son solo equivalencias para aprobación. Se mantienen `Controller`, `Request`, `__invoke`, `__construct` y términos propios de PHP/Laravel. Se listan los símbolos públicos identificables en las referencias del código consultadas; `❓` indica que hace falta validar el inventario exacto o el propósito antes de aprobar un renombre.

| Módulo | Nombre actual | Nombre propuesto | Qué hace |
|---|---|---|---|
| Catalogo | `CatalogController` | `ControladorCatalogo` | Recibe las consultas HTTP del catálogo. |
| | `CatalogController::offices()` | `listarOficinas()` | Devuelve oficinas con catálogo disponible. |
| | `CatalogController::__invoke()` | `__invoke()` | Atiende la consulta de publicaciones por oficina. |
| | `CatalogService` | `ServicioCatalogo` | Arma referencias y publicaciones del catálogo. |
| | `CatalogService::pricingStatus()` | `estadoDePrecios()` | Devuelve estado de precios y habilitación de pago. |
| | `CatalogService::referencesFor()` | `obtenerReferencias()` | Obtiene nombre e importe referencial para IDs. |
| | `CatalogService::offices()` | `listarOficinas()` | Lista oficinas disponibles, con caché. |
| | `CatalogService::forOffice()` | `listarParaOficina()` | Devuelve publicaciones de una oficina. |
| | `PricingPolicy::status()` | `estadoDePrecios()` | Determina el estado de precios y disponibilidad de cobro. |
| | `CatalogImages::urlFor()` | `urlParaNombre()` | Elige la URL de imagen según el nombre del concepto. |
| | `OrderQuoteService` / `OrderQuoter` | `CotizadorDePedidos` / `CotizadorDePedidosContrato` | Calcula importes de líneas con precios consultados por el servidor. |
| | `OrderQuoteService::line()` / `lines()` / `linesForItems()` | `cotizarLinea()` / `cotizarLineas()` / `cotizarItemsLeidos()` | Cotiza una línea, varios IDs o publicaciones ya leídas. |
| | `CatalogItemLookup` / `CatalogItemLookupService` | `ConsultaDisponibilidadItem` / `ServicioDisponibilidadItem` | Contrato y servicio para comprobar si un concepto está disponible. |
| | `CatalogItemLookup::isAvailable()` | `estaDisponible()` | Comprueba disponibilidad para un ID de publicación. |
| | `CatalogReferences` | `ReferenciasDelCatalogo` | Contrato para referencias y estado de precios. |
| | `PrepararCategoriasPosgrado` | Sin cambio | Nombre ya en español; prepara categorías del catálogo. |
| Sispagos | `PublishedCatalogQuery` | `ConsultaCatalogoPublicado` | Consulta en modo lectura publicaciones y maestros históricos. |
| | `PublishedCatalogQuery::offices()` / `forOffice()` | `listarOficinas()` / `listarParaOficina()` | Consulta oficinas y publicaciones por oficina. |
| | `PublishedCatalogQuery::referencesFor()` / `quoteItems()` | `obtenerReferencias()` / `obtenerItemsParaCotizar()` | Lee referencias para carrito y elementos para cotizar. |
| | `PosgradoOfficesQuery::ids()` | `obtenerIds()` ❓ | Obtiene IDs de oficinas cuyo nombre coincide con Posgrado/Postgrado; validar si la consulta sigue en uso. |
| Usuarios | `AccountController`, `BuyerProfileController`, `GoogleAuthController` | `ControladorCuenta`, `ControladorPerfilComprador`, `ControladorAutenticacionGoogle` | Controladores de cuenta, perfil y autenticación externa. |
| | `AccountService`, `BuyerProfileService`, `GoogleIdentityService` | `ServicioCuenta`, `ServicioPerfilComprador`, `ServicioIdentidadGoogle` | Servicios de cuenta, datos del perfil e identidad OAuth. |
| | Métodos públicos de los controladores/servicios anteriores | ❓ | Confirmar nombre y responsabilidad de cada método en el código antes de proponer renombres individuales. |
| Pedidos | `CartController`, `OrderController`, `PrepurchaseController` | `ControladorCarrito`, `ControladorPedidos`, `ControladorPrecompra` | Atienden operaciones HTTP de carrito, pedidos y precompra. |
| | `CartService`, `OrderService`, `ActiveCartQuery` | `ServicioCarrito`, `ServicioPedidos`, `ConsultaCarritoActivo` | Operaciones de carrito/pedido y consulta del carrito activo. |
| | Métodos públicos de controladores/servicios/consulta | ❓ | Verificar las firmas actuales antes de asignar equivalencias método por método. |
| Pagos | `PaymentGateway` | `PasarelaDePago` | Contrato de sesión, consulta servidor-servidor y notificaciones. |
| | `PaymentGateway::name()` / `createSession()` / `queryStatus()` / `parseNotification()` | `nombre()` / `crearSesion()` / `consultarEstado()` / `interpretarNotificacion()` | Identifica proveedor, crea sesión, consulta estado y analiza notificación. |
| | `EmbeddedCheckoutGateway::refreshSession()` / `parseRawNotification()` | `renovarSesion()` / `interpretarNotificacionCruda()` | Renueva formulario embebido o analiza el cuerpo crudo firmado. |
| | `OrderPaymentStatus` | `EstadoPagoPedido` | Contrato para bloqueos y pagos no resueltos de pedidos. |
| | `blockedOrderIds()` / `unresolvedOrderIds()` / `canModify()` / `hasUnresolvedPayment()` / `excludeOrdersWithUnresolvedPayments()` | `obtenerPedidosBloqueados()` / `obtenerPedidosNoResueltos()` / `puedeModificar()` / `tienePagoNoResuelto()` / `excluirPedidosConPagosNoResueltos()` | Consulta los bloqueos y pagos inciertos relevantes para los pedidos. |
| | `StartPaymentAttemptService::start()` | `iniciar()` | Registra o reutiliza un intento y solicita sesión al adaptador configurado. No implica cobro real activo. |
| | `VerifyPaymentService::verify()` | `verificar()` | Consulta el estado del proveedor y registra el resultado observado. |
| | Métodos públicos restantes en servicios/controladores de Pagos | ❓ | Revisar firmas completas antes de aprobar un inventario de renombres. |
| Tesoreria | `TreasuryPanelController`, `TreasuryOverviewQuery`, `TreasuryMetricsQuery`, `AuditLog` | `ControladorPanelTesoreria`, `ConsultaResumenTesoreria`, `ConsultaMetricasTesoreria`, `RegistroAuditoria` | Estructura de panel, consultas y registro interno. No se infieren endpoints disponibles. |
| | Métodos públicos de las clases anteriores | ❓ | Confirmar firmas y estado de uso; el módulo aún requiere validación institucional. |
| Seguridad | Clases y contratos del módulo | ❓ | La documentación describe roles/permisos y soporte Laravel, pero el inventario de símbolos requiere confirmación directa antes de proponer equivalencias. |
| Asistente | `AssistantController::__invoke()` / `faq()` | `__invoke()` / `listarPreguntasFrecuentes()` | Recibe mensajes o entrega preguntas frecuentes; `__invoke` es convención del framework. |
| | `AssistantProvider::generate()` | `generarRespuesta()` | Contrato para generar una respuesta a partir del mensaje. |
| | `AssistantService::reply()` | `responder()` | Delega la respuesta al proveedor configurado. |
| | `AssistantFaq::answer()` / `list()` | `responder()` / `listar()` | Busca una respuesta frecuente o lista las preguntas disponibles. |
| | Clases públicas restantes del agente PHP/Python | ❓ | Confirmar inventario y si pertenecen a la API PHP o al proceso Python independiente. |

**Alcance pendiente de validar antes de ejecutar renombres:** los símbolos marcados `❓` no deben tratarse como nombres aprobados ni como evidencia de una función pública existente. La existencia de una tabla o clase tampoco prueba que el proceso institucional correspondiente esté habilitado.

## Llaves del JSON de la API

Los nombres de la columna “actual” son el contrato publicado en la documentación de API. La propuesta da equivalentes para conversar con soporte, **no** para cambiar la respuesta. Los nombres se conservan mientras el frontend u otros consumidores dependan del contrato actual.

| Nombre actual | Nombre propuesto para documentación | Dónde se usa |
|---|---|---|
| `success` | `exito` | Respuestas de catálogo y carrito. |
| `data` | `datos` | Contenedor del resultado en catálogo y carrito. |
| `message` | `mensaje` | Texto de resultado de ambas APIs. |
| `errors` | `errores` | Detalle de validación de `office_id` en catálogo. |
| `id` | `identificador` | Publicación, oficina, carrito y línea del carrito. |
| `slug` | Sin cambio | Identificador legible de publicación. |
| `code` | `codigo` | Código de concepto en la respuesta de catálogo. |
| `name` | `nombre` | Nombre de concepto/oficina en catálogo. |
| `description` | `descripcion` | Descripción opcional de publicación. |
| `requirements` | `requisitos` | Requisitos opcionales de publicación. |
| `office_id` | `oficina_id` | Parámetro de `GET /api/v1/tienda/catalogo`; no se presupone que `7` sea Posgrado. |
| `office` | `oficina` | Objeto de oficina de una publicación. |
| `reference_amount` | `monto_referencial` | Precio oficial de referencia expuesto por catálogo. |
| `orderable` | `se_puede_pedir` | Indica si la publicación puede agregarse a precompra. |
| `orderable_reason` | `motivo_no_disponibilidad` ❓ | Razón de indisponibilidad, si existe; confirmar si el nombre propuesto expresa todos sus valores. |
| `requires_eligibility_check` | `requiere_verificacion_elegibilidad` | Indica validación académica pendiente o requerida. |
| `pricing_status` | `estado_de_precios` | Estado de política de precios. |
| `checkout_enabled` | `pago_en_linea_habilitado` | Indica si el checkout está habilitado; no confirma que la pasarela esté contratada. |
| `token` | Sin cambio | Credencial bearer de carrito anónimo; no registrar ni compartir. |
| `cart` | `carrito` | Objeto de carrito en la respuesta de creación. |
| `status` | `estado` | Estado del carrito; los valores como `active` no se traducen. |
| `currency` | `moneda` | Código monetario, por ejemplo `PEN`. |
| `items` | `lineas` | Líneas contenidas en el carrito. |
| `catalog_item_id` | `concepto_catalogo_id` | ID del concepto de catálogo de una línea. |
| `quantity` | `cantidad` | Unidades de una línea. |
| `items_count` | `cantidad_lineas` ❓ | El nombre aparece en el contrato de carrito; validar si cuenta líneas o unidades antes de aprobar. |
| `total_amount` | `monto_total` | Total expuesto; el contrato documentado puede devolver `null` antes de cotización definitiva. |

La documentación consultada para T110 describe las respuestas de catálogo y carrito. No se propone aquí traducir llaves de otros endpoints cuyas respuestas no están especificadas en esos contratos. Los estados (`active`, `pending`, etc.), códigos (`PEN`) y valores de `orderable_reason` permanecen literales.

## Palabras de PHP/Laravel que no se traducen

| Término | Significado práctico |
|---|---|
| `class` | Declara una clase: una estructura de código con datos y operaciones. |
| `interface` | Define operaciones que una clase debe ofrecer, sin describir por sí sola su implementación. |
| `function` | Declara una función; dentro de una clase normalmente se denomina método. |
| `return` | Devuelve un valor y termina la ejecución de esa función o método. |
| `namespace` | Agrupa nombres PHP y evita colisiones entre clases con el mismo nombre corto. |
| `Controller` | Convención para la clase que recibe una petición HTTP y prepara una respuesta. |
| `Request` | Objeto que representa datos de una petición HTTP entrante. |
| `JsonResponse` | Respuesta HTTP cuyo contenido está serializado como JSON. |
| `Route` | Definición del método HTTP, URL y acción que atenderá una petición. |
| `Cache` | Almacenamiento temporal de resultados para evitar repetir trabajo. |
| `Service` | Convención del proyecto para una clase que coordina una operación de aplicación. |
| `Query` | Consulta de lectura a una o más fuentes de datos. |
| `Contract` | Nombre habitual para una interfaz que define una capacidad o acuerdo entre módulos. |
| `Migration` | Cambio versionado del esquema de base de datos. |
| `Collection` | Contenedor Laravel para transformar y recorrer un conjunto de resultados. |
| `__construct` | Método especial ejecutado al crear un objeto; suele recibir sus dependencias. |
| `__invoke` | Método especial que permite llamar a un objeto como una función; Laravel puede usarlo como acción de controlador. |

## Para el soporte

### Encontrar un dato

| Pregunta | Dónde buscar |
|---|---|
| “¿Cuándo se registró el pago de un pedido?” | `tienda_pedidos.pagado_en` registra la fecha del pedido; revisar además `tienda_transacciones_pago.verificado_en` y `tienda_pagos_aplicados_pedidos.aplicado_en`. No usar una sola fecha como prueba de acreditación sin revisar el estado y la verificación. |
| “¿Qué concepto compró?” | `tienda_detalles_pedido.codigo_concepto` y `concepto_nombre` son la instantánea de la línea; `pedido_id` la relaciona con `tienda_pedidos`. |
| “¿Quién es el comprador?” | `tienda_pedidos.comprador_*` conserva la instantánea del pedido; `usuario_id` apunta a la cuenta web. |
| “¿Qué tarifa se usó?” | Revisar `tienda_detalles_pedido.monto_unitario` y `monto_total`; la tarifa publicada/versionada se documenta en `tienda_versiones_tarifas`. |
| “¿Qué ocurrió con el intento?” | Revisar `tienda_intentos_pago.estado`, referencias y tiempos; contrastar con `tienda_transacciones_pago`. No asumir que una redirección confirma el pago. |
| “¿Qué dato corresponde al usuario de Tesorería?” | Los IDs `legacy_*` apuntan a maestros `tm_*` (por ejemplo, `legacy_reviewer_id` a `tm_usuario`). Esos maestros no se renombraron. |
| “¿Dónde están los items de una precompra?” | `tienda_carritos` contiene la cabecera; `tienda_detalles_carrito` contiene las líneas asociadas por `carrito_id`. |

### Relacionar nombres antiguos con los actuales

1. Buscar el nombre antiguo indicado entre paréntesis en la tabla de columnas; la misma fila muestra la columna física española.
2. Para tablas, consultar [NOMBRES_TABLAS_ESPANOL.md](./NOMBRES_TABLAS_ESPANOL.md); la migración incremental cambia los nombres `store_*` por `tienda_*`.
3. Para columnas de negocio, consultar también [DICCIONARIO_COLUMNAS.md](./modelo-datos/DICCIONARIO_COLUMNAS.md), que documenta excepciones y nombres técnicos conservados.
4. No aplicar estas equivalencias a `tm_*`, valores almacenados, llaves JSON ni rutas: son contratos distintos y requieren una decisión explícita.

## Referencias consultadas

- `database/migrations/` y `docs/modelo-datos/DICCIONARIO_COLUMNAS.md`.
- `docs/NOMBRES_TABLAS_ESPANOL.md` y `docs/BASE_DE_DATOS.md`.
- `docs/API_CATALOGO.md`, `docs/API_CARRITO.md`, `docs/MAPA_PANTALLAS_API.md`.
- `app/Modules/*/` y rutas de los módulos para las clases, contratos y operaciones descritas.
