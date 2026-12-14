# Glosario de nombres técnicos (propuesta)

**Para quién:** OTI, soporte y responsables que deban localizar datos o evaluar una futura normalización de nombres.  
**Qué responde:** qué significan los nombres actuales, qué nombre español se propone y qué términos deben conservarse por compatibilidad.

> Esta es una propuesta para revisión del dueño; no renombra código, tablas, columnas ni JSON. Se basa en las migraciones y en el código actual. Las equivalencias describen los nombres para el soporte, pero no autorizan cambiar contratos ni estructuras.

## Reglas para proponer nombres

- El nombre expresa qué hace o guarda, según el contexto; no se traduce palabra por palabra.
- En identificadores PHP y nombres de archivo se propone español sin tildes ni eñes. Se conservan las convenciones del lenguaje y del framework (`class`, `function`, `Controller`, `Request`, `Cache`, entre otras).
- Los nombres históricos `tm_*` y sus columnas son de SISPAGOS: no se renombran ni modifican.
- Los valores de estado, códigos externos, monedas, rutas y llaves del JSON son contratos vigentes; las equivalencias de este documento no autorizan cambiarlos.
- `Sin cambio` se reserva para nombres ya escritos en español, `tm_*`, `id`, `slug` y contratos externos que deban conservarse (por ejemplo, estados, códigos de proveedor y rutas). Para los demás nombres se propone una equivalencia en español, aunque el código conserve su identificador actual.
- `tienda_categorias` también es una tabla propia, aunque se añadió después del grupo inicial de 23 tablas.

## Columnas por tabla

Las columnas de negocio listadas son el nombre físico actual y, entre paréntesis, el nombre previo cuando la migración lo renombró. La propuesta en español es orientativa; las columnas, incluidas las convenciones de Laravel, conservan sus nombres físicos hasta que el dueño apruebe cualquier cambio.

| Tabla | Columna actual | Nombre propuesto | Qué guarda |
|---|---|---|---|
| `tienda_configuracion_oficinas` | `legacy_office_id` | `identificador_oficina_historica` | ID de oficina del maestro SISPAGOS relacionado. |
| | `slug` | Sin cambio | Identificador legible usado en la URL o referencia de la oficina. |
| | `catalogo_habilitado` (`catalog_enabled`) | `catalogo_habilitado` | Indica si se habilitó el catálogo de esa oficina. |
| | `nombre_visible` (`display_name`) | `nombre_visible` | Nombre alternativo para mostrar en la tienda. |
| `tienda_conceptos_catalogo` | `legacy_concept_id` | `identificador_concepto_historico` | ID del concepto del maestro `tm_conceptos`. |
| | `legacy_office_id` | `identificador_oficina_historica` | ID de la oficina del maestro `tm_oficina`. |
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
| | `provider_subject` | `identificador_de_cuenta_del_proveedor` | Identificador de la cuenta asignado por el proveedor OAuth. |
| `tienda_beneficiarios` | `perfil_comprador_id` (`customer_profile_id`) | `perfil_comprador_id` | Perfil comprador al que pertenece el beneficiario. |
| | `nombres` (`first_names`) | `nombres` | Nombres del beneficiario. |
| | `apellidos` (`last_names`) | `apellidos` | Apellidos del beneficiario. |
| | `tipo_documento` (`document_type`) | `tipo_documento` | Tipo de documento declarado. |
| | `numero_documento` (`document_number`) | `numero_documento` | Número de documento declarado. |
| | `correo` (`email`) | `correo` | Correo del beneficiario, si se registró. |
| | `telefono` (`phone`) | `telefono` | Teléfono del beneficiario, si se registró. |
| `tienda_carritos` | `usuario_id` (`user_id`) | `usuario_id` | Propietario web vinculado, si el carrito no es anónimo. |
| | `token_hash` | `huella_del_token_del_carrito` | Hash de acceso del carrito anónimo; no es el token en texto claro. |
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
| | `legacy_concept_id` | `identificador_concepto_historico` | ID del concepto histórico conservado en la instantánea. |
| | `legacy_office_id` | `identificador_oficina_historica` | ID de la oficina histórica conservado en la instantánea. |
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
| | `idempotency_key` | `clave_para_evitar_intentos_duplicados` | Clave técnica que evita iniciar dos veces la misma operación. |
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
| | `evidence_digest` | `huella_criptografica_de_evidencia` | Resumen criptográfico de evidencia; no es la evidencia original. |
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
| | `legacy_importer_id` | `identificador_del_importador_historico` | Identificador de personal importador en `tm_usuario`. |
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
| | `legacy_result_id` | `identificador_de_resultado_historico` | ID de resultado de `tm_resultado`, si se identificó. |
| | `legacy_recaudacion_id` | `identificador_de_recaudacion_historica` | ID de recaudación de `tm_recaudacion`, si se identificó. |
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
| | `legacy_reviewer_id` | `identificador_del_revisor_historico` | Identificador del revisor en `tm_usuario`. |
| `tienda_constancias_validacion` | `validacion_pago_id` (`payment_validation_id`) | `validacion_pago_id` | Validación a la que corresponde la constancia. |
| | `pedido_id` (`order_id`) | `pedido_id` | Pedido relacionado. |
| | `codigo_constancia` (`certificate_code`) | `codigo_constancia` | Código identificador de constancia. |
| | `estado` (`status`) | `estado` | Estado de la constancia. |
| | `emitido_en` (`issued_at`) | `emitido_en` | Fecha y hora de emisión, si se emitió. |
| | `revocado_en` (`revoked_at`) | `revocado_en` | Fecha y hora de revocación, si se revocó. |
| | `motivo_revocacion` (`revocation_reason`) | `motivo_revocacion` | Motivo de revocación, si existe. |
| | `legacy_issuer_id` / `legacy_revoker_id` | `identificador_del_emisor_historico` / `identificador_del_revocador_historico` | Identificadores de personal emisor/revocador en `tm_usuario`. |
| | `verification_token_hash` | `huella_del_token_de_verificacion` | Columna única de hash de 64 caracteres prevista para el token de verificación de la constancia; no almacena el token en texto claro. |
| `tienda_eventos_auditoria` | `usuario_comprador_actor_id` (`actor_buyer_user_id`) | `usuario_comprador_actor_id` | Cuenta web que realizó el evento, si el actor es comprador. |
| | `legacy_staff_id` | `identificador_del_personal_historico` | Identificador de personal actor en `tm_usuario`, si aplica. |
| | `nombre_evento` (`event_name`) | `nombre_evento` | Nombre del evento auditado. |
| | `tipo_sujeto` (`subject_type`) | `tipo_sujeto` | Tipo de entidad afectada. |
| | `sujeto_id` (`subject_id`) | `sujeto_id` | Identificador de la entidad afectada. |
| | `correlacion_id` (`correlation_id`) | `correlacion_id` | Identificador técnico para relacionar operaciones. |
| | `contexto_seguro` (`safe_context`) | `contexto_seguro` | Contexto filtrado del evento; no debe contener secretos. |
| | `ocurrido_en` (`occurred_at`) | `ocurrido_en` | Fecha y hora del evento. |
| `tienda_categorias` | `legacy_office_id` | `identificador_oficina_historica` | Oficina propietaria de la categoría. |
| | `codigo` | `codigo` | Código de categoría. |
| | `nombre` | `nombre` | Nombre de categoría. |
| | `orden` | `orden` | Orden usado para presentar categorías. |

### Columnas técnicas y tablas de soporte

| Tabla/columna actual | Nombre propuesto | Qué guarda |
|---|---|---|
| Tablas `tienda_*`: `id` | Sin cambio | Identificador interno de la fila, donde la migración lo define. |
| Tablas `tienda_*`: `created_at`, `updated_at` | `creado_en`, `actualizado_en` | Fechas técnicas de creación y actualización; no asumir que están en todas las tablas. |
| `idempotency_key` | `clave_para_evitar_intentos_duplicados` | Clave técnica que impide repetir una operación de pago. |
| `provider_subject` | `identificador_de_cuenta_del_proveedor` | Identificador de la cuenta asignado por el proveedor OAuth. |
| `token_hash`, `verification_token_hash` | `huella_del_token_del_carrito`, `huella_del_token_de_verificacion` | Huellas de los tokens del carrito y de verificación; no contienen el token original. |
| `evidence_digest` y otros campos `*_digest` | `huella_criptografica_de_evidencia` o `huella_criptografica_del_archivo` según su uso | Resumen criptográfico, no el contenido original. |
| Columnas `legacy_*_id` | `identificador_<entidad>_historico` | Referencias a filas de maestros históricos como `tm_usuario`, `tm_oficina` o `tm_resultado`; las tablas `tm_*` no se renombran. |
| `users.name`, `email`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at` | `nombre`, `correo`, `correo_verificado_en`, `clave_cifrada`, `token_de_sesion_recordada`, `creado_en`, `actualizado_en` | Nombre, acceso y fechas de la cuenta web compradora; no sustituye a `tm_usuario`. |
| `password_reset_tokens.email`, `token`, `created_at` | `correo`, `token_de_recuperacion`, `creado_en` | Correo asociado, token de recuperación y fecha de creación. |
| `sessions.id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity` | `id` (sin cambio), `usuario_id`, `direccion_ip`, `agente_de_usuario`, `datos_de_sesion`, `ultima_actividad` | Identificador, propietario opcional, metadatos y datos de la sesión. |
| `cache.key`, `value`, `expiration`; `cache_locks.key`, `owner`, `expiration` | `clave`, `valor`, `vencimiento`; `clave`, `propietario`, `vencimiento` | Claves, valores, expiración y propietario del bloqueo de caché. |
| `jobs.id`, `queue`, `payload`, `attempts`, `reserved_at`, `available_at`, `created_at` | `id` (sin cambio), `cola`, `contenido_del_trabajo`, `intentos`, `reservado_en`, `disponible_en`, `creado_en` | Trabajo en cola, su contenido, reintentos y fechas de ejecución. |
| `job_batches.id`, `name`, `total_jobs`, `pending_jobs`, `failed_jobs`, `failed_job_ids`, `options`, `cancelled_at`, `created_at`, `finished_at` | `id` (sin cambio), `nombre_del_lote`, `cantidad_total_de_trabajos`, `trabajos_pendientes`, `trabajos_fallidos`, `ids_de_trabajos_fallidos`, `opciones`, `cancelado_en`, `creado_en`, `finalizado_en` | Lote de trabajos y contadores/fechas de su procesamiento. |
| `failed_jobs.id`, `uuid`, `connection`, `queue`, `payload`, `exception`, `failed_at` | `id` (sin cambio), `identificador_universal`, `conexion`, `cola`, `contenido_del_trabajo`, `error_de_ejecucion`, `fallido_en` | Trabajo fallido, origen, excepción y fecha del fallo. |
| `migrations.id`, `migration`, `batch` | `id` (sin cambio), `nombre_de_migracion`, `lote_de_ejecucion` | Registro de migraciones ejecutadas y su grupo. |
| `permissions`: `id`, `name`, `guard_name`, `created_at`, `updated_at`; `roles`: mismos campos | `id` (sin cambio), `nombre`, `nombre_del_guardia`, `creado_en`, `actualizado_en` | Permisos y roles de Spatie. |
| `model_has_permissions`: `permission_id`, `model_type`, `model_id`; `model_has_roles`: `role_id`, `model_type`, `model_id`; `role_has_permissions`: `permission_id`, `role_id` | `permiso_id`, `tipo_de_modelo`, `modelo_id`; `rol_id`, `tipo_de_modelo`, `modelo_id`; `permiso_id`, `rol_id` | Relaciones de permisos/roles con modelos y asignaciones entre roles y permisos. |

Las tablas `tm_oficina`, `tm_rol`, `tm_usuario`, `tm_conceptos`, `tm_recaudacion` y `tm_resultado` son maestros históricos y de solo lectura para esta aplicación. Sus columnas no forman parte de una propuesta de renombrado.

## Clases, contratos y métodos por módulo

Los nombres propuestos son equivalencias para aprobación, no renombres. Se incluyen las clases declaradas y los métodos públicos propios de los siete módulos solicitados, además del catálogo ya documentado. Los métodos especiales `__construct` y `__invoke` se conservan por convención de PHP/Laravel. Los métodos heredados del framework no son parte del inventario del proyecto.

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
| Sispagos | `PublishedCatalogQuery` | `ConsultaDePublicacionesDelCatalogo` | Lee oficinas, publicaciones y referencias del catálogo usando los maestros históricos en modo de solo lectura. |
| | `PublishedCatalogQuery::offices()` | `listarOficinasConCatalogo` | Obtiene las oficinas que tienen publicaciones disponibles. |
| | `PublishedCatalogQuery::forOffice()` | `listarPublicacionesDeUnaOficina` | Obtiene las publicaciones de una oficina, con el límite indicado. |
| | `PublishedCatalogQuery::referencesFor()` | `buscarReferenciasDePublicaciones` | Obtiene nombre e importe referencial para los identificadores solicitados. |
| | `PublishedCatalogQuery::quoteItems()` | `buscarPublicacionesParaCotizar` | Obtiene los datos de las publicaciones que se usarán para cotizar. |
| | `PosgradoOfficesQuery` | `ConsultaDeOficinasDePosgrado` | Consulta los identificadores de oficinas cuyo nombre corresponde a Posgrado/Postgrado. |
| | `PosgradoOfficesQuery::ids()` | `obtenerIdentificadoresDeOficinasDePosgrado` | Devuelve la colección de identificadores de esas oficinas. |
| Usuarios | `AccountController` | `ControladorDeCuenta` | Atiende formularios de registro, inicio de sesión y perfil web. |
| | `AccountController::registerForm()` | `mostrarFormularioDeRegistro` | Presenta el formulario de creación de cuenta. |
| | `AccountController::register()` | `registrarCuentaCompradora` | Valida y registra la cuenta compradora. |
| | `AccountController::login()` | `iniciarSesionCompradora` | Autentica a la cuenta y determina si puede continuar con la precompra. |
| | `AccountController::profileForm()` | `mostrarFormularioDePerfil` | Presenta el formulario de datos del perfil. |
| | `AccountController::saveProfile()` | `guardarPerfilComprador` | Valida y guarda los datos enviados del perfil. |
| | `BuyerProfileController` | `ControladorDePerfilComprador` | Expone la consulta y actualización del perfil mediante la API. |
| | `BuyerProfileController::show()` | `mostrarPerfilComprador` | Devuelve los datos del perfil asociado a la cuenta autenticada. |
| | `BuyerProfileController::state()` | `consultarEstadoDelPerfil` | Indica si el perfil está completo y listo para la operación. |
| | `BuyerProfileController::update()` | `actualizarPerfilComprador` | Valida y guarda los cambios del perfil. |
| | `GoogleAuthController` | `ControladorDeAccesoConGoogle` | Atiende la redirección, retorno y cierre de sesión de Google OAuth. |
| | `GoogleAuthController::redirect()` | `redirigirAlInicioDeSesionConGoogle` | Inicia la redirección al proveedor de identidad. |
| | `GoogleAuthController::callback()` | `completarAccesoConGoogle` | Resuelve la identidad devuelta por Google e inicia la sesión local. |
| | `GoogleAuthController::logout()` | `cerrarSesionCompradora` | Cierra la sesión web de la cuenta actual. |
| | `AccountService` | `ServicioDeCuentaCompradora` | Coordina el registro de la cuenta y la creación inicial de su perfil. |
| | `AccountService::__construct()` | `__construct()` | Recibe el servicio que administra el perfil comprador. |
| | `AccountService::register()` | `crearCuentaCompradora` | Crea una cuenta web y su perfil comprador relacionado. |
| | `BuyerProfileService` | `ServicioDePerfilComprador` | Consulta, valida y guarda el perfil de la cuenta compradora. |
| | `BuyerProfileService::find()` | `buscarPerfilPorCuenta` | Busca el perfil relacionado con el identificador de cuenta. |
| | `BuyerProfileService::isComplete()` | `comprobarSiElPerfilEstaCompleto` | Comprueba si están completos los datos obligatorios del perfil. |
| | `BuyerProfileService::isCheckoutReady()` | `comprobarSiElPerfilPermiteLaPrecompra` | Comprueba si el perfil contiene los datos requeridos para continuar. |
| | `BuyerProfileService::save()` | `guardarDatosDelPerfil` | Normaliza y guarda los datos recibidos para el perfil. |
| | `GoogleIdentityService` | `ServicioDeIdentidadDeGoogle` | Vincula una identidad devuelta por Google con una cuenta web. |
| | `GoogleIdentityService::resolve()` | `validarYResolverCuentaDeGoogle` | Comprueba la identidad verificada y devuelve la cuenta vinculada o registra una nueva; no acredita identidad académica. |
| | `BuyerProfileRules` | `ReglasDeValidacionDelPerfil` | Centraliza normalización, reglas y mensajes de validación del perfil. |
| | `BuyerProfileRules::normalize()` | `normalizarDatosDelPerfil` | Recorta campos, normaliza mayúsculas y limpia el número telefónico. |
| | `BuyerProfileRules::isIsoCountry()` | `comprobarCodigoDePaisIso` | Comprueba si el código corresponde a un país ISO admitido. |
| | `BuyerProfileRules::messages()` | `obtenerMensajesDeValidacion` | Devuelve mensajes personalizados para algunos campos. |
| | `BuyerProfileRules::rulesWith()` | `combinarReglasDeValidacionDelPerfil` | Combina las reglas del perfil con reglas adicionales del punto de entrada. |
| | `BuyerProfileRules::rules()` | `obtenerReglasDeValidacionDelPerfil` | Construye las reglas según el tipo de documento y los campos recibidos. |
| Pedidos | `CartController` | `ControladorDeCarrito` | Atiende las operaciones HTTP disponibles para el carrito. |
| | `CartController::create()` | `crearCarrito` | Crea un carrito y devuelve su acceso inicial. |
| | `CartController::show()` | `mostrarCarrito` | Devuelve el carrito asociado a la solicitud. |
| | `CartController::add()` | `agregarConceptoAlCarrito` | Añade o actualiza una línea del carrito. |
| | `CartController::remove()` | `quitarLineaDelCarrito` | Quita del carrito la línea indicada. |
| | `OrderController` | `ControladorDePedidos` | Atiende la cotización, creación, consulta y modificación de pedidos. |
| | `OrderController::quote()` | `cotizarCarritoParaPedido` | Devuelve la cotización del carrito indicado. |
| | `OrderController::store()` | `crearPedidoDesdeCarrito` | Crea un pedido a partir del carrito validado. |
| | `OrderController::modify()` | `modificarPedidoPendiente` | Modifica un pedido mediante el código público recibido. |
| | `OrderController::index()` | `listarPedidosDeLaCuenta` | Lista los pedidos de la cuenta autenticada. |
| | `OrderController::show()` | `mostrarPedidoPorCodigo` | Consulta el pedido solicitado por su código público. |
| | `PrepurchaseController` | `ControladorDePrecompra` | Atiende la vinculación de carrito y el resumen previo a comprar. |
| | `PrepurchaseController::claim()` | `vincularCarritoConLaCuenta` | Asocia a la cuenta el carrito temporal recibido. |
| | `PrepurchaseController::summary()` | `resumirDatosDePrecompra` | Devuelve el estado del perfil, carrito y política de precios. |
| | `ActiveCartQuery::make()` | `construirConsultaDeCarritoActivo` | Construye una consulta que excluye carritos vencidos o inactivos. |
| | `CartService` | `ServicioDeCarrito` | Crea y administra carritos, sus líneas, acceso y vencimiento. |
| | `CartService::__construct()` | `__construct()` | Recibe los contratos para comprobar publicaciones y obtener referencias. |
| | `CartService::create()` | `crearCarrito` | Crea un carrito y devuelve sus datos de acceso. |
| | `CartService::find()` | `buscarCarritoPorAccesoOCuenta` | Busca un carrito usando su token o el identificador de cuenta. |
| | `CartService::claim()` | `vincularCarritoConLaCuenta` | Vincula un carrito anónimo con la cuenta del comprador. |
| | `CartService::expireDue()` | `caducarCarritosVencidos` | Marca como vencidos los carritos cuyo plazo terminó. |
| | `CartService::forBuyer()` | `buscarCarritoActivoDelComprador` | Busca el carrito activo de la cuenta indicada. |
| | `CartService::add()` | `agregarConceptoAlCarrito` | Valida y añade una publicación, cantidad y cuenta opcional. |
| | `CartService::remove()` | `quitarLineaDelCarrito` | Elimina la línea identificada del carrito autorizado. |
| | `OrderService` | `ServicioDePedidos` | Cotiza, crea, consulta, modifica y vence pedidos. |
| | `OrderService::__construct()` | `__construct()` | Recibe los servicios y contratos para cotizar, validar y registrar operaciones. |
| | `OrderService::quote()` | `cotizarCarritoParaPedido` | Calcula importes del carrito desde referencias y tarifas consultadas. |
| | `OrderService::money()` | `formatearCentavosComoImporte` | Convierte centavos a una cadena de importe con dos decimales. |
| | `OrderService::create()` | `crearPedidoDesdeCarrito` | Crea un pedido con las líneas y datos del comprador actuales. |
| | `OrderService::modify()` | `prepararCarritoParaModificarPedido` | Crea un carrito nuevo con las líneas del pedido pendiente y marca el pedido original como cancelado. |
| | `OrderService::show()` | `consultarPedidoPorCodigo` | Devuelve un pedido de la cuenta junto con sus líneas e historial. |
| | `OrderService::listing()` | `listarPedidosDeLaCuenta` | Devuelve una página de pedidos de la cuenta indicada. |
| | `OrderService::expireDue()` | `caducarPedidosVencidos` | Marca los pedidos que vencieron y pueden caducar según su estado de pago. |
| | `CatalogItemUnavailable` | `ConceptoDeCatalogoNoDisponible` | Excepción usada cuando una publicación no se puede agregar al carrito. |
| | `CatalogItemUnavailable::__construct()` | `__construct()` | Construye la excepción de publicación no disponible. |
| | `QuantityLimitExceeded` | `LimiteDeCantidadSuperado` | Excepción usada cuando la cantidad pedida excede el límite permitido. |
| | `QuantityLimitExceeded::__construct()` | `__construct()` | Construye la excepción del límite de cantidad. |
| Pagos | `PaymentGateway` | `ContratoDeProveedorDePago` | Define las operaciones comunes de los adaptadores de pago. |
| | `PaymentGateway::name()` | `identificarProveedorDePago` | Devuelve el nombre técnico del proveedor configurado. |
| | `PaymentGateway::createSession()` | `crearSesionDePago` | Solicita al proveedor una sesión para iniciar el pago. |
| | `PaymentGateway::queryStatus()` | `consultarEstadoDelPagoConProveedor` | Consulta el estado del pago al proveedor, no a la redirección del navegador. |
| | `PaymentGateway::parseNotification()` | `interpretarNotificacionDelProveedor` | Convierte el contenido recibido en una referencia de notificación reconocible. |
| | `EmbeddedCheckoutGateway` | `ContratoDePagoIntegradoEnLaPagina` | Extiende el contrato del proveedor con operaciones de checkout embebido. |
| | `EmbeddedCheckoutGateway::refreshSession()` | `renovarSesionDePago` | Actualiza los datos de checkout de una sesión existente. |
| | `EmbeddedCheckoutGateway::parseRawNotification()` | `interpretarNotificacionSinProcesar` | Interpreta el cuerpo original y cabeceras de una notificación. |
| | `OrderPaymentStatus` | `ContratoDeEstadoDePagoDelPedido` | Define comprobaciones de bloqueos y pagos sin resolver que afectan pedidos. |
| | `OrderPaymentStatus::blockedOrderIds()` | `buscarIdentificadoresDePedidosBloqueados` | Obtiene los identificadores de pedidos que no pueden modificarse por pago. |
| | `OrderPaymentStatus::unresolvedOrderIds()` | `buscarIdentificadoresDePedidosConPagoSinResolver` | Obtiene los pedidos cuyo resultado de pago sigue sin resolverse. |
| | `OrderPaymentStatus::canModify()` | `comprobarSiElPedidoPuedeModificarse` | Indica si el estado de pago permite modificar el pedido. |
| | `OrderPaymentStatus::hasUnresolvedPayment()` | `comprobarSiElPedidoTienePagoSinResolver` | Indica si el pedido tiene un pago pendiente de confirmación. |
| | `OrderPaymentStatus::excludeOrdersWithUnresolvedPayments()` | `excluirPedidosConPagosSinResolver` | Filtra pedidos cuyo pago todavía no tiene resultado final. |
| | `PaymentSession` | `SesionDePago` | Agrupa la referencia del proveedor y los datos para presentar el checkout. |
| | `PaymentSession::__construct()` | `__construct()` | Recibe la referencia de sesión y los datos de checkout. |
| | `PaymentSessionRequest` | `SolicitudDeSesionDePago` | Agrupa los datos enviados al adaptador para solicitar una sesión. |
| | `PaymentSessionRequest::__construct()` | `__construct()` | Inicializa los datos de la solicitud de sesión de pago. |
| | `ProviderStatusResult` | `ResultadoDeConsultaDePago` | Representa el estado e información devueltos por el proveedor. |
| | `ProviderStatusResult::__construct()` | `__construct()` | Inicializa el resultado de estado del proveedor. |
| | `NotificationReference` | `ReferenciaDeNotificacionDePago` | Representa los identificadores extraídos de una notificación. |
| | `NotificationReference::__construct()` | `__construct()` | Inicializa los datos identificados en la notificación. |
| | `AttemptStatus` | `EstadoDelIntentoDePago` | Enumera los estados internos de un intento de pago. |
| | `AttemptStatus::isTerminal()` | `comprobarSiElIntentoTieneEstadoFinal` | Indica si el estado del intento es uno de los terminales conocidos. |
| | `AttemptStatus::terminalValues()` | `listarEstadosFinalesDelIntento` | Devuelve los valores de estado terminal definidos. |
| | `TransactionStatus` | `EstadoDeLaTransaccionDePago` | Enumera los estados internos de una transacción observada. |
| | `TransactionStatus::isPayable()` | `comprobarSiLaTransaccionPuedeAplicarse` | Indica si el estado permite aplicar el pago al pedido. |
| | `TransactionStatus::isTerminal()` | `comprobarSiLaTransaccionTieneEstadoFinal` | Indica si el estado de la transacción es terminal. |
| | `TransactionStatus::terminalValues()` | `listarEstadosFinalesDeLaTransaccion` | Devuelve los valores de estado terminal definidos. |
| | `IncidentKind` | `TipoDeIncidenciaDePago` | Enumera los tipos de incidencias de pago reconocidos. |
| | `PaymentGatewayUnavailable` | `ProveedorDePagoNoDisponible` | Excepción para señalar que el adaptador de pago no está disponible. |
| | `PaymentNotAllowed` | `PagoNoPermitido` | Excepción para una operación de pago no autorizada por su estado. |
| | `PaymentNotAllowed::__construct()` | `__construct()` | Recibe el motivo por el que la operación de pago no está permitida. |
| | `PaymentsDisabled` | `PagosDeshabilitados` | Excepción que informa que el inicio de pagos está deshabilitado. |
| Pagos | `PaymentAttemptController` | `ControladorDeIntentosDePago` | Atiende la solicitud HTTP de inicio de intento de pago. |
| | `PaymentAttemptController::store()` | `iniciarIntentoDePagoDesdeSolicitud` | Solicita iniciar un intento para el pedido indicado. |
| | `PaymentNotificationController` | `ControladorDeNotificacionesDePago` | Recibe una notificación del adaptador de pago. |
| | `PaymentNotificationController::store()` | `procesarNotificacionDePago` | Procesa la notificación recibida y relaciona su referencia con el intento. |
| | `PaymentReceiptController` | `ControladorDeConstanciaDePago` | Presenta la constancia de un pedido que tiene un pago aplicado. |
| | `PaymentReceiptController::show()` | `mostrarConstanciaDePagoAplicado` | Comprueba que el pedido esté pagado y tenga una aplicación registrada antes de mostrar la constancia. |
| | `ApplyVerifiedPaymentService` | `ServicioDeAplicacionDePagoVerificado` | Aplica una transacción previamente verificada al pedido o registra una incidencia. |
| | `ApplyVerifiedPaymentService::__construct()` | `__construct()` | Recibe el servicio de registro de auditoría. |
| | `ApplyVerifiedPaymentService::apply()` | `aplicarTransaccionVerificadaAlPedido` | Comprueba transacción, pedido, importe y moneda antes de aplicar el pago. |
| | `ApplyVerifiedPaymentService::toCents()` | `convertirImporteDecimalACentavos` | Convierte un importe decimal a una cantidad entera de centavos. |
| | `OrderPaymentGuard` | `ProteccionDePedidosAntePagos` | Implementa las comprobaciones de modificación y pagos no resueltos. |
| | `OrderPaymentGuard::blockedOrderIds()` | `buscarIdentificadoresDePedidosBloqueados` | Busca pedidos con transacciones o pagos aplicados que impiden cambios. |
| | `OrderPaymentGuard::unresolvedOrderIds()` | `buscarIdentificadoresDePedidosConPagoSinResolver` | Busca pedidos con intentos o transacciones que aún no son terminales. |
| | `OrderPaymentGuard::canModify()` | `comprobarSiElPedidoPuedeModificarse` | Comprueba que no haya bloqueos ni pagos sin resolver para el pedido. |
| | `OrderPaymentGuard::hasUnresolvedPayment()` | `comprobarSiElPedidoTienePagoSinResolver` | Comprueba si el pedido conserva un resultado de pago incierto. |
| | `OrderPaymentGuard::excludeOrdersWithUnresolvedPayments()` | `excluirPedidosConPagosSinResolver` | Excluye de una consulta los pedidos con pagos no resueltos. |
| | `PaymeFlexGateway` | `AdaptadorDePagoPaymeFlex` | Implementa las llamadas y conversiones previstas para Pay-me Flex; su existencia no significa que el cobro esté habilitado. |
| | `PaymeFlexGateway::name()` | `identificarProveedorPaymeFlex` | Devuelve el identificador técnico del proveedor. |
| | `PaymeFlexGateway::createSession()` | `solicitarSesionDePagoPaymeFlex` | Envía la solicitud de creación de checkout al proveedor. |
| | `PaymeFlexGateway::refreshSession()` | `renovarSesionDePagoPaymeFlex` | Solicita al proveedor actualizar una sesión de checkout. |
| | `PaymeFlexGateway::queryStatus()` | `consultarEstadoDePagoPaymeFlex` | Consulta el estado de la sesión en el proveedor. |
| | `PaymeFlexGateway::parseNotification()` | `interpretarNotificacionPaymeFlex` | Valida y convierte los datos recibidos a una referencia interna. |
| | `PaymeFlexGateway::parseRawNotification()` | `interpretarNotificacionSinProcesarPaymeFlex` | Procesa el cuerpo y las cabeceras originales de la notificación. |
| | `UnavailablePaymentGateway` | `AdaptadorDePagoNoDisponible` | Implementa el contrato con respuestas de proveedor no disponible. |
| | `UnavailablePaymentGateway::name()` | `identificarProveedorNoDisponible` | Devuelve el identificador del adaptador deshabilitado. |
| | `UnavailablePaymentGateway::createSession()` | `rechazarCreacionDeSesionDePago` | Lanza una excepción porque no hay proveedor configurado para crear una sesión. |
| | `UnavailablePaymentGateway::queryStatus()` | `rechazarConsultaDeEstadoDePago` | Lanza una excepción porque no hay proveedor configurado para consultar el pago. |
| | `UnavailablePaymentGateway::parseNotification()` | `indicarQueNoHayNotificacionInterpretable` | Devuelve `null` porque este adaptador no interpreta notificaciones. |
| | `StartPaymentAttemptService` | `ServicioDeInicioDeIntentoDePago` | Registra un intento y solicita la sesión al adaptador configurado. |
| | `StartPaymentAttemptService::__construct()` | `__construct()` | Recibe el contrato del proveedor de pago configurado. |
| | `StartPaymentAttemptService::start()` | `iniciarIntentoDePago` | Crea o reutiliza un intento y prepara los datos de checkout. |
| | `VerifyPaymentService` | `ServicioDeVerificacionDePago` | Consulta y registra el resultado del proveedor con controles de concurrencia. |
| | `VerifyPaymentService::__construct()` | `__construct()` | Recibe el adaptador de pago y los servicios de aplicación necesarios. |
| | `VerifyPaymentService::verify()` | `verificarIntentoDePagoConProveedor` | Consulta al proveedor y registra el estado observado del intento. |
| | `ReconcilePaymentAttemptsService` | `ServicioDeRevisionDeIntentosDePago` | Ejecuta la revisión de intentos pendientes mediante el servicio verificador. |
| | `ReconcilePaymentAttemptsService::__construct()` | `__construct()` | Recibe el servicio que verifica cada intento. |
| | `ReconcilePaymentAttemptsService::run()` | `revisarIntentosDePagoPendientes` | Consulta intentos antiguos iniciados, pendientes o inciertos y cuenta los resultados de la verificación. |
| Tesoreria | `TreasuryPanelController` | `ControladorDelPanelDeTesoreria` | Compone la respuesta del panel a partir de consultas internas. |
| | `TreasuryPanelController::__invoke()` | `__invoke()` | Obtiene el resumen y las métricas para presentar el panel existente. |
| | `TreasuryOverviewQuery` | `ConsultaDeResumenDeTesoreria` | Consulta pedidos y pagos aplicados para el resumen interno. |
| | `TreasuryOverviewQuery::orders()` | `listarPedidosPorEstado` | Obtiene pedidos que corresponden al estado solicitado. |
| | `TreasuryOverviewQuery::creditedPayments()` | `listarPagosAplicados` | Consulta pagos registrados como aplicados. |
| | `TreasuryMetricsQuery` | `ConsultaDeMetricasDeTesoreria` | Calcula métricas de pedidos, conceptos y actividad por fecha. |
| | `TreasuryMetricsQuery::summary()` | `resumirMetricasDeTesoreria` | Devuelve el resumen de métricas para la vista del panel. |
| | `AuditLog` | `RegistroDeAuditoria` | Registra eventos con sujeto, actor y contexto permitido. |
| | `AuditLog::record()` | `registrarEventoDeAuditoria` | Guarda el evento de auditoría con su actor y contexto. |
| | `AuditLog::recordOnce()` | `registrarEventoDeAuditoriaUnaVez` | Registra el evento evitando duplicarlo para el mismo sujeto y tipo. |
| Seguridad | No hay clases, interfaces, enums ni métodos propios en `app/Modules/Seguridad/` | Sin símbolos propios que proponer | El módulo solo contiene `routes.php`, con un comentario; no registra rutas ni declara código ejecutable. |
| Asistente | `AssistantController` | `ControladorDelAsistente` | Atiende el endpoint de mensajes y la consulta de preguntas frecuentes. |
| | `AssistantController::__invoke()` | `__invoke()` | Valida la solicitud y devuelve la respuesta del servicio conversacional. |
| | `AssistantController::faq()` | `listarPreguntasFrecuentes` | Devuelve las preguntas frecuentes disponibles para el endpoint. |
| | `AssistantThrottle` | `LimitadorDeFrecuenciaDelAsistente` | Aplica el límite de solicitudes y las reglas de frecuencia al asistente. |
| | `AssistantThrottle::__construct()` | `__construct()` | Recibe el servicio que carga las preguntas frecuentes. |
| | `AssistantThrottle::handle()` | `limitarFrecuenciaDeMensajes` | Comprueba el límite y continúa o rechaza la solicitud HTTP. |
| | `AssistantProvider` | `ContratoDeProveedorDelAsistente` | Define cómo generar una respuesta para un mensaje. |
| | `AssistantProvider::generate()` | `generarRespuestaDelAsistente` | Contrato para generar una respuesta a partir del mensaje recibido. |
| | `AssistantUnavailable` | `AsistenteNoDisponible` | Excepción que representa una indisponibilidad del proveedor conversacional. |
| | `AssistantService` | `ServicioDeConversacionDelAsistente` | Coordina la respuesta a través del proveedor configurado. |
| | `AssistantService::__construct()` | `__construct()` | Recibe el contrato del proveedor conversacional. |
| | `AssistantService::reply()` | `responderConsultaDelUsuario` | Envía el mensaje al proveedor y devuelve la respuesta. |
| | `AgentAssistantProvider` | `AdaptadorLaravelDelAgenteAsistente` | Conecta Laravel con el agente FastAPI y conserva el proveedor anterior como respaldo. |
| | `AgentAssistantProvider::__construct()` | `__construct()` | Recibe el proveedor Gemini heredado para compatibilidad. |
| | `AgentAssistantProvider::generate()` | `generarRespuestaConElAgente` | Genera la respuesta usando el agente configurado o la compatibilidad anterior. |
| | `GeminiAssistantProvider` | `ProveedorGeminiDelAsistente` | Genera respuestas con Gemini y sus modelos de respaldo configurados. |
| | `GeminiAssistantProvider::__construct()` | `__construct()` | Inicializa la configuración del proveedor Gemini. |
| | `GeminiAssistantProvider::generate()` | `generarRespuestaConGemini` | Solicita una respuesta a Gemini con el mensaje recibido. |
| | `AssistantFaq` | `PreguntasFrecuentesDelAsistente` | Lee y prepara las preguntas y respuestas frecuentes desde el archivo de guía. |
| | `AssistantFaq::__construct()` | `__construct()` | Recibe opcionalmente la ubicación del archivo de preguntas frecuentes. |
| | `AssistantFaq::list()` | `listarPreguntasFrecuentes` | Devuelve las preguntas disponibles sin sus respuestas completas. |
| | `AssistantFaq::answer()` | `buscarRespuestaFrecuentePorIdentificador` | Devuelve la respuesta correspondiente al identificador recibido, si existe. |
| | `AssistantGuideContext` | `ContextoDeGuiaDelAsistente` | Carga el texto de la guía de uso que orienta las respuestas. |
| | `AssistantGuideContext::__construct()` | `__construct()` | Recibe opcionalmente la ruta del archivo de guía. |
| | `AssistantGuideContext::build()` | `construirContextoDeLaGuia` | Devuelve el contenido de guía preparado para el asistente. |
| | `AssistantCatalogContext` | `ContextoDeCatalogoDelAsistente` | Obtiene información de catálogo para el contexto conversacional. |
| | `AssistantCatalogContext::__construct()` | `__construct()` | Recibe el servicio de consultas del catálogo. |
| | `AssistantCatalogContext::build()` | `construirContextoDelCatalogo` | Construye el texto contextual con los datos del catálogo consultado. |
| | `AssistantInstructions` | `InstruccionesDelAsistente` | Agrupa instrucciones estáticas del asistente; no declara métodos públicos. |
| | `MessageRequest` (Python) | `SolicitudDeMensaje` | Modelo de entrada FastAPI; contiene un mensaje de 1 a 4000 caracteres. |
| | `MessageResponse` (Python) | `RespuestaDeMensaje` | Modelo de salida FastAPI; contiene el texto de respuesta. |
| | `verify_internal_token()` (Python) | `validarTokenInterno` | Comprueba el token Bearer interno y rechaza solicitudes no autorizadas. |
| | `health()` (Python) | `comprobarDisponibilidadDelAgente` | Devuelve el estado de salud del proceso FastAPI. |
| | `messages()` (Python) | `responderMensajeConElAgente` | Ejecuta la respuesta del agente para la solicitud autenticada. |
| | `AssistantAgent` (Python) | `AgenteConversacional` | Coordina el proveedor de lenguaje y las herramientas MCP de lectura. |
| | `AssistantAgent::__init__()` | `__init__()` | Carga proveedor, modelos y límite de rondas desde el entorno. |
| | `AssistantAgent::reply()` | `responderMensaje` | Consulta las herramientas disponibles y solicita la respuesta al modelo configurado. |
| | `_ModelUnavailable` (Python) | `ModeloSinRespuestaUtilizable` | Excepción interna cuando un modelo no produce una respuesta aprovechable. |
| | `OpenAICompatibleProvider` (Python) | `ProveedorCompatibleConOpenAI` | Consulta un servidor de modelos compatible y ejecuta herramientas MCP permitidas. |
| | `OpenAICompatibleProvider::__init__()` | `__init__()` | Carga URL, modelos, límites, transporte y configuración TLS. |
| | `OpenAICompatibleProvider::is_configured()` | `comprobarConfiguracionDelProveedor` | Comprueba que haya URL base y al menos un modelo configurado. |
| | `OpenAICompatibleProvider::generate()` | `generarRespuestaConProveedorCompatible` | Solicita respuesta y atiende llamadas a herramientas de lectura. |
| | `_ModelError` (Python) | `ErrorDeRespuestaDelModelo` | Excepción interna que conserva el estado HTTP devuelto por el servidor de modelos. |
| | `_ModelError::__init__()` | `__init__()` | Construye el error con el estado HTTP de la respuesta. |
| | `listar_oficinas_catalogo()` (MCP) | `listarOficinasDelCatalogo` | Herramienta MCP que consulta las oficinas con catálogo público. |
| | `consultar_catalogo_oficina()` (MCP) | `consultarPublicacionesDeUnaOficina` | Herramienta MCP de lectura que consulta publicaciones por oficina, sin crear pedidos ni pagos. |

El inventario de Asistente corresponde a las clases y funciones de ejecución PHP/Python; `Agent/tests/` contiene clases y métodos de prueba, no operaciones de la aplicación para el soporte. Seguridad no declara clases ni métodos propios. Tesorería tiene clases de consulta y panel, pero su documentación indica que no se deben inferir endpoints administrativos habilitados.

Que una clase o método esté documentado no significa que exista una ruta pública, que Tesorería tenga habilitación institucional ni que haya cobros reales activos.

## Llaves del JSON de la API

Los nombres de la columna “actual” son el contrato publicado en la documentación de API. La propuesta da equivalentes para conversar con soporte, **no** para cambiar la respuesta. Los nombres se conservan mientras el frontend u otros consumidores dependan del contrato actual.

| Nombre actual | Nombre propuesto para documentación | Dónde se usa |
|---|---|---|
| `success` | `exito` | Respuestas de catálogo y carrito. |
| `data` | `datos` | Contenedor del resultado en catálogo y carrito. |
| `message` | `mensaje` | Texto de resultado de ambas APIs. |
| `errors` | `errores` | Detalle de validación de `office_id` en catálogo. |
| `id` | Sin cambio | Identificador de publicación, oficina, carrito o línea. |
| `slug` | Sin cambio | Identificador legible de publicación. |
| `code` | `codigo` | Código de concepto en la respuesta de catálogo. |
| `name` | `nombre` | Nombre de concepto/oficina en catálogo. |
| `description` | `descripcion` | Descripción opcional de publicación. |
| `requirements` | `requisitos` | Requisitos opcionales de publicación. |
| `office_id` | `oficina_id` | Parámetro de `GET /api/v1/tienda/catalogo`; no se presupone que `7` sea Posgrado. |
| `office` | `oficina` | Objeto de oficina de una publicación. |
| `reference_amount` | `monto_referencial` | Precio oficial de referencia expuesto por catálogo. |
| `orderable` | `se_puede_pedir` | Indica si la publicación puede agregarse a precompra. |
| `orderable_reason` | `motivo_por_el_que_no_se_puede_pedir` | Explica por qué el concepto no se puede añadir a un pedido; actualmente contiene `eligibility_required`, `invalid_or_ambiguous_price` o `null` cuando sí se puede pedir. |
| `requires_eligibility_check` | `requiere_verificacion_elegibilidad` | Indica validación académica pendiente o requerida. |
| `pricing_status` | `estado_de_precios` | Estado de política de precios. |
| `checkout_enabled` | `pago_en_linea_habilitado` | Indica si el checkout está habilitado; no confirma que la pasarela esté contratada. |
| `token` | `credencial_temporal_del_carrito` | Credencial bearer para acceder al carrito anónimo; no registrar ni compartir. |
| `cart` | `carrito` | Objeto de carrito en la respuesta de creación. |
| `status` | `estado` | Estado del carrito; los valores como `active` no se traducen. |
| `currency` | `moneda` | Código monetario, por ejemplo `PEN`. |
| `items` | `lineas` | Líneas contenidas en el carrito. |
| `catalog_item_id` | `concepto_catalogo_id` | ID del concepto de catálogo de una línea. |
| `quantity` | `cantidad` | Unidades de una línea. |
| `items_count` | `cantidad_total_de_unidades` | Suma las unidades indicadas en todas las líneas del carrito; no cuenta las líneas distintas. |
| `total_amount` | `monto_total` | Total expuesto; el contrato documentado puede devolver `null` antes de cotización definitiva. |

La documentación consultada para T110 describe las respuestas de catálogo y carrito. No se propone aquí traducir llaves de otros endpoints cuyas respuestas no están especificadas en esos contratos. Los estados (`active`, `pending`, etc.), códigos (`PEN`), rutas y valores de `orderable_reason` permanecen literales; la propuesta solo documenta qué significan.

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

### Relacionar nombres actuales con los propuestos

1. Buscar el identificador de columna actual en la tabla; entre paréntesis puede figurar su nombre anterior y la tercera columna indica la propuesta en español.
2. Para tablas, consultar [NOMBRES_TABLAS_ESPANOL.md](./NOMBRES_TABLAS_ESPANOL.md); la migración incremental cambia los nombres `store_*` por `tienda_*`.
3. Para columnas de negocio, consultar también [DICCIONARIO_COLUMNAS.md](./modelo-datos/DICCIONARIO_COLUMNAS.md), que documenta el significado y las excepciones.
4. Para clases y métodos, buscar el nombre actual en la tabla de módulos; la fila relacionada muestra la propuesta y su responsabilidad.
5. Las propuestas no autorizan cambios en tablas `tm_*`, valores almacenados, llaves JSON ni rutas; cualquier ajuste de esos contratos requiere una decisión explícita.

## Referencias consultadas

- `database/migrations/` y `docs/modelo-datos/DICCIONARIO_COLUMNAS.md`.
- `docs/NOMBRES_TABLAS_ESPANOL.md` y `docs/BASE_DE_DATOS.md`.
- `docs/API_CATALOGO.md`, `docs/API_CARRITO.md`, `docs/MAPA_PANTALLAS_API.md`.
- `app/Modules/*/` y rutas de los módulos para las clases, contratos y operaciones descritas.
