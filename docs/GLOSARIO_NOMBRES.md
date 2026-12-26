# Glosario de nombres técnicos (propuesta)

**Para quién:** OTI, soporte y responsables que deban localizar datos o evaluar una futura normalización de nombres.  
**Qué responde:** qué significan los nombres actuales, qué nombre español se propone y qué términos deben conservarse por compatibilidad.

> Los nombres de clases y funciones ya se aplicaron (ver las tablas «nombre anterior y nombre actual»). Lo demás es una propuesta para revisión del dueño; no renombra tablas, columnas ni JSON. Se basa en las migraciones y en el código actual. Las equivalencias describen los nombres para el soporte, pero no autorizan cambiar contratos ni estructuras.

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

## Clases: nombre anterior y nombre actual

Cambio aplicado en la T175. En el código se dice «concepto», como en las tablas de SISPAGOS; en pantalla es un «trámite».

| Ubicación | Nombre anterior | Nombre actual | Qué hace |
|---|---|---|---|
| Http/Middleware | `SecurityHeaders` | `AgregarCabecerasSeguridad` | Agrega a cada respuesta las cabeceras que protegen la página en el navegador. |
| Asistente/Contracts | `AssistantProvider` | `GeneradorRespuestasIA` | Contrato: lo que debe saber hacer cualquier conexión con la IA del asistente. |
| Asistente/Exceptions | `AssistantUnavailable` | `AsistenteNoDisponible` | Error: la IA del asistente no está configurada o no responde. |
| Asistente/Http/Controllers | `AssistantController` | `ChatAsistenteController` | Recibe los mensajes del chat de OTIA y muestra su menú de preguntas. |
| Asistente/Http/Middleware | `AssistantThrottle` | `LimitarMensajesAsistente` | Limita cuántos mensajes se pueden enviar al asistente por minuto y por día. |
| Asistente/Services | `AgentAssistantProvider` | `PedirRespuestaAgenteOtia` | Pide la respuesta al agente OTIA; si el agente no está configurado, la pide a Gemini. |
| Asistente/Services | `AssistantCatalogContext` | `ResumirCatalogoParaIA` | Resume el catálogo publicado en texto corto para dárselo a la IA. |
| Asistente/Services | `AssistantFaq` | `PreguntasFrecuentesAsistente` | Preguntas y respuestas tomadas de la guía de usuario; no usa IA. |
| Asistente/Services | `AssistantGuideContext` | `LeerGuiaDeUsoParaIA` | Lee la guía de uso de la página para dársela a la IA. |
| Asistente/Services | `AssistantInstructions` | `InstruccionesParaIA` | Reglas que la IA debe seguir al responder. |
| Asistente/Services | `AssistantMenu` | `MenuPreguntasAsistente` | Menú de preguntas guiadas del chat; no usa IA. |
| Asistente/Services | `AssistantService` | `ResponderMensajeAsistente` | Devuelve la respuesta a un mensaje del chat. |
| Asistente/Services | `GeminiAssistantProvider` | `PedirRespuestaGemini` | Pide la respuesta a Gemini, con el catálogo y la guía como contexto. |
| Catalogo/Contracts | `CatalogItemLookup` | `DisponibilidadConcepto` | Contrato: permite a otros módulos preguntar si un concepto se puede pedir. |
| Catalogo/Contracts | `CatalogReferences` | `NombresYPreciosCatalogo` | Contrato: entrega nombres y precios de conceptos, y si el cobro en línea está encendido. |
| Catalogo/Contracts | `OrderQuoter` | `PreciosOficiales` | Contrato: calcula precios de conceptos con importes oficiales del servidor. |
| Catalogo/Http/Controllers | `CatalogController` | `VerCatalogoController` | Entrega en JSON las oficinas y los conceptos publicados. |
| Catalogo/Http/Controllers | `StoreEntryController` | `PortadaTiendaController` | Muestra la portada de la tienda o redirige al ingreso o al catálogo. |
| Catalogo/Services | `CatalogImages` | `BuscarFotoConcepto` | Elige la foto que corresponde al nombre de un concepto. |
| Catalogo/Services | `CatalogItemLookupService` | `VerificarConceptoDisponible` | Dice si un concepto se puede pedir: debe estar publicado y tener precio válido. |
| Catalogo/Services | `CatalogService` | `ListarCatalogoPorOficina` | Lista las oficinas y los conceptos de cada una, con su precio y su foto. |
| Catalogo/Services | `OrderQuoteService` | `CalcularPrecioOficialConcepto` | Calcula el precio de cada concepto con importes del servidor. El total del pedido lo suma Pedidos. |
| Catalogo/Services | `PricingPolicy` | `EstadoCobroEnLinea` | Dice si el cobro en línea está encendido. No calcula precios. |
| Pagos/Contracts | `OrderPaymentStatus` | `PagosDelPedido` | Contrato: permite a otros módulos saber si un pedido tiene pagos en juego. |
| Pagos/Contracts | `PaymentGateway` | `PasarelaPago` | Contrato: lo que debe saber hacer cualquier pasarela de pago. |
| Pagos/Data | `NotificationReference` | `DatosAvisoPasarela` | Datos resumidos de un aviso enviado por la pasarela. |
| Pagos/Data | `PaymentSession` | `FormularioPagoListo` | Datos del formulario de pago listo para abrir en el navegador. |
| Pagos/Data | `PaymentSessionRequest` | `DatosParaPrepararFormulario` | Datos del pedido y del comprador que se necesitan para preparar el formulario de pago. |
| Pagos/Data | `ProviderStatusResult` | `RespuestaCobroPasarela` | Respuesta oficial de la pasarela sobre cómo quedó un cobro. |
| Pagos/Enums | `AttemptStatus` | `EstadoIntentoPago` | Estados de un intento de pago. |
| Pagos/Enums | `IncidentKind` | `TipoIncidenciaPago` | Tipos de problema de pago que revisa Tesorería. |
| Pagos/Enums | `TransactionStatus` | `EstadoCobroPasarela` | Estados de un cobro según la pasarela. |
| Pagos/Exceptions | `PaymentGatewayUnavailable` | `PasarelaNoDisponible` | Error: no se pudo hablar con la pasarela de pago. |
| Pagos/Exceptions | `PaymentNotAllowed` | `PedidoNoSePuedePagar` | Error: explica por qué un pedido no se puede pagar ahora. |
| Pagos/Exceptions | `PaymentsDisabled` | `CobroEnLineaApagado` | Error: alguien intentó pagar con el cobro en línea apagado. |
| Pagos/Http/Controllers | `CulqiChargeController` | `CrearCargoEnCulqiController` | Recibe el token de Culqi que envía el navegador y pide crear el cargo. |
| Pagos/Http/Controllers | `PaymentAttemptController` | `PrepararFormularioPagoController` | Atiende el botón «Pagar» y entrega el formulario. Todavía no cobra. |
| Pagos/Http/Controllers | `PaymentNotificationController` | `RecibirAvisosPasarelaController` | Recibe los avisos de la pasarela. Los de Culqi se ignoran porque no vienen firmados. |
| Pagos/Http/Controllers | `PaymentReceiptController` | `VerConstanciaPagoController` | Muestra al comprador la constancia de su pedido pagado. |
| Pagos/Services | `ApplyVerifiedPaymentService` | `MarcarPedidoPagado` | Marca el pedido como pagado si todo cuadra; si no, abre una incidencia para Tesorería. |
| Pagos/Services | `CulqiChargeService` | `CrearCargoEnCulqi` | Crea el cargo en Culqi con el monto de la base de datos. Aquí sí se cobra. |
| Pagos/Services | `CulqiGateway` | `ConexionApiCulqi` | Conexión con Culqi: arma los datos del formulario, crea cargos y consulta cobros. |
| Pagos/Services | `OrderPaymentGuard` | `BuscarPagosDelPedido` | Busca si un pedido tiene pagos en juego, para no modificarlo ni vencerlo. |
| Pagos/Services | `ProcessPaymentNotificationService` | `RegistrarAvisoYConfirmarPago` | Registra una sola vez el aviso de la pasarela y manda a confirmar el pago. |
| Pagos/Services | `ReconcilePaymentAttemptsService` | `ReconsultarPagosSinResolver` | Vuelve a consultar cada cierto tiempo los pagos que quedaron sin resolver. |
| Pagos/Services | `StartPaymentAttemptService` | `PrepararFormularioPago` | Revisa el pedido, anota el intento y prepara el formulario de pago. No cobra. |
| Pagos/Services | `UnavailablePaymentGateway` | `PasarelaApagada` | Reemplaza a la pasarela real mientras el cobro en línea está apagado. |
| Pagos/Services | `VerifyPaymentService` | `ConsultarCobroEnPasarela` | Pregunta a la pasarela si se cobró, lo anota y, si está aprobado, manda a marcar el pedido. |
| Pedidos/Exceptions | `CatalogItemUnavailable` | `ConceptoNoDisponible` | Error: el concepto no se puede agregar al carrito. |
| Pedidos/Exceptions | `QuantityLimitExceeded` | `LimiteCantidadSuperado` | Error: se superó la cantidad permitida de un mismo concepto. |
| Pedidos/Http/Controllers | `CartController` | `AgregarYQuitarDelCarritoController` | Crea y muestra el carrito, y agrega o quita conceptos. |
| Pedidos/Http/Controllers | `OrderController` | `CrearYModificarPedidosController` | Cotiza, crea, modifica y muestra los pedidos del comprador. |
| Pedidos/Http/Controllers | `PrepurchaseController` | `ResumenAntesDePagarController` | Une el carrito a la cuenta y muestra el resumen antes de pagar. |
| Pedidos/Queries | `ActiveCartQuery` | `BuscarCarritoActivo` | Consulta base para encontrar carritos activos que no han vencido. |
| Pedidos/Services | `CartService` | `AgregarYQuitarDelCarrito` | Crea el carrito, agrega y quita conceptos, lo une a la cuenta y vence los caducados. |
| Pedidos/Services | `OrderService` | `CrearYModificarPedidos` | Cotiza, crea, modifica y lista pedidos, y vence los caducados. |
| Sispagos/Queries | `PosgradoOfficesQuery` | `BuscarOficinasPosgrado` | Busca en SISPAGOS los ID de las oficinas de posgrado. Solo lee. |
| Sispagos/Queries | `PublishedCatalogQuery` | `LeerConceptosPublicados` | Lee los conceptos publicados y sus datos de SISPAGOS. Solo lee. |
| Tesoreria/Http/Controllers | `TreasuryPanelController` | `PanelTesoreriaController` | Muestra el panel de Tesorería. |
| Tesoreria/Queries | `TreasuryMetricsQuery` | `CalcularTotalesTesoreria` | Calcula los conteos y sumas del panel de Tesorería, sin datos personales. |
| Tesoreria/Queries | `TreasuryOverviewQuery` | `ListarPedidosYPagosTesoreria` | Lista pedidos y pagos acreditados para Tesorería, sin datos personales. |
| Usuarios/Http/Controllers | `AccountController` | `RegistroIngresoYPerfilController` | Páginas para registrarse, ingresar con contraseña y completar el perfil. |
| Usuarios/Http/Controllers | `BuyerProfileController` | `PerfilCompradorApiController` | Entrega y guarda en JSON el perfil del comprador. |
| Usuarios/Http/Controllers | `EmailVerificationController` | `VerificarCorreoController` | Muestra el aviso, confirma el correo y reenvía el enlace. |
| Usuarios/Http/Controllers | `GoogleAuthController` | `EntrarConGoogleController` | Permite entrar con Google. También cierra la sesión de cualquier cuenta. |
| Usuarios/Http/Controllers | `PasswordResetController` | `RecuperarContrasenaController` | Atiende «Olvidé mi contraseña»: envía el enlace y guarda la contraseña nueva. |
| Usuarios/Http/Middleware | `AccountMailEnabled` | `PermitirSoloSiCorreoActivo` | Deja pasar solo si los correos de cuentas están encendidos; si no, responde 404. |
| Usuarios/Http/Middleware | `RequireVerifiedEmailForOrders` | `ExigirCorreoVerificadoParaPedir` | Pide el correo verificado antes de crear o modificar pedidos. |
| Usuarios/Services | `AccountService` | `CrearCuentaComprador` | Crea el usuario y su perfil de comprador. |
| Usuarios/Services | `BuyerProfileService` | `GuardarPerfilComprador` | Guarda y lee el perfil, y dice si está completo o listo para pagar. |
| Usuarios/Services | `GoogleIdentityService` | `BuscarOCrearCuentaGoogle` | Busca la cuenta que corresponde a Google o la crea si es nueva. |
| Usuarios/Validation | `BuyerProfileRules` | `ReglasPerfilComprador` | Limpia y valida los datos del perfil del comprador. |
| Support | `AuditLog` | `RegistrarAuditoria` | Anota las acciones importantes (pedido creado, pago acreditado) sin datos personales. |
| Support | `LegacyTreasurySchema` | `ComprobarTablasSispagos` | Avisa si falta alguna tabla o columna de SISPAGOS que la tienda necesita. Solo lee. |

## Funciones: nombre anterior y nombre actual

Cambio aplicado en la T182.

| Clase | Función anterior | Función actual |
|---|---|---|
| `AgregarCabecerasSeguridad` | `contentSecurityPolicy` | `armarPoliticaContenido` |
| `User` | `isGoogleAccount` | `esCuentaGoogle` |
| `GeneradorRespuestasIA` | `generate` | `generarRespuesta` |
| `ChatAsistenteController` | `faq` | `mostrarMenuPreguntas` |
| `LimitarMensajesAsistente` | `dailyLimitReached` | `alcanzoLimiteDiario` |
| `PedirRespuestaAgenteOtia` | `generate` | `generarRespuesta` |
| `ResumirCatalogoParaIA` | `build` | `resumirCatalogo` |
| `PreguntasFrecuentesAsistente` | `list` | `listarPreguntas` |
| `PreguntasFrecuentesAsistente` | `answer` | `buscarRespuesta` |
| `PreguntasFrecuentesAsistente` | `items` | `cargarPreguntas` |
| `PreguntasFrecuentesAsistente` | `parse` | `extraerPreguntasDeGuia` |
| `PreguntasFrecuentesAsistente` | `plain` | `quitarMarkdown` |
| `LeerGuiaDeUsoParaIA` | `build` | `leerGuia` |
| `MenuPreguntasAsistente` | `node` | `buscarOpcionDelMenu` |
| `MenuPreguntasAsistente` | `root` | `listarTemasPrincipales` |
| `MenuPreguntasAsistente` | `answer` | `buscarRespuesta` |
| `MenuPreguntasAsistente` | `validate` | `validarMenu` |
| `MenuPreguntasAsistente` | `tree` | `cargarMenu` |
| `MenuPreguntasAsistente` | `normalize` | `armarMenu` |
| `MenuPreguntasAsistente` | `flat` | `armarMenuConPreguntasFrecuentes` |
| `MenuPreguntasAsistente` | `refs` | `armarListaDeOpciones` |
| `ResponderMensajeAsistente` | `reply` | `responderMensaje` |
| `PedirRespuestaGemini` | `generate` | `generarRespuesta` |
| `DisponibilidadConcepto` | `isAvailable` | `sePuedePedir` |
| `NombresYPreciosCatalogo` | `referencesFor` | `buscarNombresYPrecios` |
| `NombresYPreciosCatalogo` | `pricingStatus` | `consultarSiCobroEnLineaEstaActivo` |
| `PreciosOficiales` | `line` | `calcularPrecioDeConcepto` |
| `PreciosOficiales` | `lines` | `calcularPreciosPorIds` |
| `PreciosOficiales` | `linesForItems` | `calcularPreciosDePublicaciones` |
| `VerCatalogoController` | `offices` | `listarOficinas` |
| `BuscarFotoConcepto` | `urlFor` | `buscarUrlFoto` |
| `VerificarConceptoDisponible` | `isAvailable` | `sePuedePedir` |
| `ListarCatalogoPorOficina` | `pricingStatus` | `consultarSiCobroEnLineaEstaActivo` |
| `ListarCatalogoPorOficina` | `referencesFor` | `buscarNombresYPrecios` |
| `ListarCatalogoPorOficina` | `offices` | `listarOficinas` |
| `ListarCatalogoPorOficina` | `forOffice` | `listarConceptosDeOficina` |
| `CalcularPrecioOficialConcepto` | `line` | `calcularPrecioDeConcepto` |
| `CalcularPrecioOficialConcepto` | `lines` | `calcularPreciosPorIds` |
| `CalcularPrecioOficialConcepto` | `linesForItems` | `calcularPreciosDePublicaciones` |
| `CalcularPrecioOficialConcepto` | `resolve` | `elegirPrecioVigente` |
| `EstadoCobroEnLinea` | `status` | `consultarSiCobroEnLineaEstaActivo` |
| `PagosDelPedido` | `blockedOrderIds` | `listarPedidosConAlgunPago` |
| `PagosDelPedido` | `unresolvedOrderIds` | `listarPedidosConPagoSinResolver` |
| `PagosDelPedido` | `canModify` | `sePuedeModificar` |
| `PagosDelPedido` | `hasUnresolvedPayment` | `tienePagoSinResolver` |
| `PagosDelPedido` | `excludeOrdersWithUnresolvedPayments` | `excluirPedidosConPagoSinResolver` |
| `PasarelaPago` | `name` | `nombrePasarela` |
| `PasarelaPago` | `createSession` | `armarFormulario` |
| `PasarelaPago` | `queryStatus` | `consultarCobro` |
| `PasarelaPago` | `parseNotification` | `leerAviso` |
| `EstadoIntentoPago` | `isTerminal` | `esEstadoFinal` |
| `EstadoIntentoPago` | `terminalValues` | `listarEstadosFinales` |
| `EstadoCobroPasarela` | `isPayable` | `estaCobrado` |
| `EstadoCobroPasarela` | `isTerminal` | `esEstadoFinal` |
| `EstadoCobroPasarela` | `terminalValues` | `listarEstadosFinales` |
| `CrearCargoEnCulqiController` | `store` | `crearCargo` |
| `PrepararFormularioPagoController` | `store` | `prepararFormulario` |
| `RecibirAvisosPasarelaController` | `store` | `recibirAviso` |
| `RecibirAvisosPasarelaController` | `httpStatus` | `elegirCodigoHttp` |
| `VerConstanciaPagoController` | `show` | `mostrarConstancia` |
| `MarcarPedidoPagado` | `apply` | `marcarPedidoPagado` |
| `MarcarPedidoPagado` | `recordIncident` | `abrirIncidencia` |
| `MarcarPedidoPagado` | `toCents` | `convertirACentimos` |
| `CrearCargoEnCulqi` | `charge` | `crearCargo` |
| `CrearCargoEnCulqi` | `payload` | `armarDatosDelCargo` |
| `CrearCargoEnCulqi` | `storeCharge` | `guardarIdDelCargo` |
| `CrearCargoEnCulqi` | `markUnknown` | `marcarResultadoDesconocido` |
| `CrearCargoEnCulqi` | `fail` | `armarRespuestaError` |
| `ConexionApiCulqi` | `name` | `nombrePasarela` |
| `ConexionApiCulqi` | `createSession` | `armarFormulario` |
| `ConexionApiCulqi` | `queryStatus` | `consultarCobro` |
| `ConexionApiCulqi` | `parseNotification` | `leerAviso` |
| `ConexionApiCulqi` | `createCharge` | `crearCargo` |
| `ConexionApiCulqi` | `http` | `prepararConexionConCulqi` |
| `ConexionApiCulqi` | `base` | `leerDireccionApiCulqi` |
| `ConexionApiCulqi` | `send` | `enviarPeticionACulqi` |
| `BuscarPagosDelPedido` | `blockedOrderIds` | `listarPedidosConAlgunPago` |
| `BuscarPagosDelPedido` | `unresolvedOrderIds` | `listarPedidosConPagoSinResolver` |
| `BuscarPagosDelPedido` | `canModify` | `sePuedeModificar` |
| `BuscarPagosDelPedido` | `hasUnresolvedPayment` | `tienePagoSinResolver` |
| `BuscarPagosDelPedido` | `excludeOrdersWithUnresolvedPayments` | `excluirPedidosConPagoSinResolver` |
| `RegistrarAvisoYConfirmarPago` | `process` | `registrarAvisoYConfirmarPago` |
| `RegistrarAvisoYConfirmarPago` | `findAttempt` | `buscarIntentoDePago` |
| `RegistrarAvisoYConfirmarPago` | `register` | `registrarAvisoUnaVez` |
| `RegistrarAvisoYConfirmarPago` | `isUnfinished` | `avisoQuedoSinTerminar` |
| `RegistrarAvisoYConfirmarPago` | `finish` | `anotarResultadoAviso` |
| `RegistrarAvisoYConfirmarPago` | `event` | `buscarAviso` |
| `RegistrarAvisoYConfirmarPago` | `rememberTransaction` | `guardarNumeroTransaccion` |
| `ReconsultarPagosSinResolver` | `run` | `reconsultarPagos` |
| `PrepararFormularioPago` | `start` | `prepararFormulario` |
| `PrepararFormularioPago` | `sessionRequest` | `reunirDatosDelPedido` |
| `PasarelaApagada` | `name` | `nombrePasarela` |
| `PasarelaApagada` | `createSession` | `armarFormulario` |
| `PasarelaApagada` | `queryStatus` | `consultarCobro` |
| `PasarelaApagada` | `parseNotification` | `leerAviso` |
| `ConsultarCobroEnPasarela` | `verify` | `consultarCobroYActualizarPago` |
| `ConsultarCobroEnPasarela` | `verifyWithLock` | `consultarCobroConCandado` |
| `AgregarYQuitarDelCarritoController` | `create` | `crearCarrito` |
| `AgregarYQuitarDelCarritoController` | `show` | `verCarrito` |
| `AgregarYQuitarDelCarritoController` | `add` | `agregarConcepto` |
| `AgregarYQuitarDelCarritoController` | `remove` | `quitarConcepto` |
| `AgregarYQuitarDelCarritoController` | `requiresToken` | `faltaTokenDelCarrito` |
| `AgregarYQuitarDelCarritoController` | `token` | `leerTokenDelCarrito` |
| `AgregarYQuitarDelCarritoController` | `invalidToken` | `responderTokenInvalido` |
| `AgregarYQuitarDelCarritoController` | `notFound` | `responderCarritoNoDisponible` |
| `CrearYModificarPedidosController` | `quote` | `cotizarCarrito` |
| `CrearYModificarPedidosController` | `store` | `crearPedido` |
| `CrearYModificarPedidosController` | `modify` | `modificarPedido` |
| `CrearYModificarPedidosController` | `index` | `listarPedidos` |
| `CrearYModificarPedidosController` | `show` | `verPedido` |
| `ResumenAntesDePagarController` | `claim` | `vincularCarritoACuenta` |
| `ResumenAntesDePagarController` | `summary` | `mostrarResumenAntesDePagar` |
| `BuscarCarritoActivo` | `make` | `consultarCarritosActivos` |
| `AgregarYQuitarDelCarrito` | `create` | `crearCarrito` |
| `AgregarYQuitarDelCarrito` | `find` | `buscarCarrito` |
| `AgregarYQuitarDelCarrito` | `claim` | `vincularCarritoACuenta` |
| `AgregarYQuitarDelCarrito` | `expireDue` | `vencerCarritosCaducados` |
| `AgregarYQuitarDelCarrito` | `forBuyer` | `buscarCarritoDelComprador` |
| `AgregarYQuitarDelCarrito` | `add` | `agregarConcepto` |
| `AgregarYQuitarDelCarrito` | `remove` | `quitarConcepto` |
| `AgregarYQuitarDelCarrito` | `activeCart` | `buscarCarritoActivo` |
| `AgregarYQuitarDelCarrito` | `snapshot` | `armarDatosDelCarrito` |
| `CrearYModificarPedidos` | `quote` | `cotizarCarrito` |
| `CrearYModificarPedidos` | `money` | `convertirCentimosATexto` |
| `CrearYModificarPedidos` | `create` | `crearPedido` |
| `CrearYModificarPedidos` | `modify` | `modificarPedido` |
| `CrearYModificarPedidos` | `show` | `verPedido` |
| `CrearYModificarPedidos` | `present` | `armarDatosDelPedido` |
| `CrearYModificarPedidos` | `orderLines` | `buscarDetallesDePedidos` |
| `CrearYModificarPedidos` | `presentLine` | `armarDatosDelDetalle` |
| `CrearYModificarPedidos` | `listing` | `listarPedidos` |
| `CrearYModificarPedidos` | `expireDue` | `vencerPedidosCaducados` |
| `BuscarOficinasPosgrado` | `ids` | `listarIdsDeOficinas` |
| `LeerConceptosPublicados` | `offices` | `listarOficinas` |
| `LeerConceptosPublicados` | `forOffice` | `listarConceptosDeOficina` |
| `LeerConceptosPublicados` | `referencesFor` | `buscarNombresYPrecios` |
| `LeerConceptosPublicados` | `quoteItems` | `buscarConceptosParaCotizar` |
| `LeerConceptosPublicados` | `availablePublications` | `consultaPublicacionesDisponibles` |
| `CalcularTotalesTesoreria` | `summary` | `calcularTotalesDePedidos` |
| `CalcularTotalesTesoreria` | `topConcepts` | `listarConceptosMasPedidos` |
| `CalcularTotalesTesoreria` | `byDay` | `contarPedidosPorDia` |
| `ListarPedidosYPagosTesoreria` | `orders` | `listarPedidosPorEstado` |
| `ListarPedidosYPagosTesoreria` | `creditedPayments` | `listarPagosAcreditados` |
| `RegistroIngresoYPerfilController` | `registerForm` | `mostrarRegistro` |
| `RegistroIngresoYPerfilController` | `register` | `registrarComprador` |
| `RegistroIngresoYPerfilController` | `login` | `iniciarSesion` |
| `RegistroIngresoYPerfilController` | `profileForm` | `mostrarPerfil` |
| `RegistroIngresoYPerfilController` | `saveProfile` | `guardarPerfil` |
| `PerfilCompradorApiController` | `show` | `verPerfil` |
| `PerfilCompradorApiController` | `state` | `consultarSiPerfilEstaCompleto` |
| `PerfilCompradorApiController` | `update` | `guardarPerfil` |
| `VerificarCorreoController` | `notice` | `mostrarAvisoVerificarCorreo` |
| `VerificarCorreoController` | `verify` | `confirmarCorreo` |
| `VerificarCorreoController` | `resend` | `reenviarEnlaceDeVerificacion` |
| `EntrarConGoogleController` | `redirect` | `irAGoogle` |
| `EntrarConGoogleController` | `callback` | `recibirRespuestaDeGoogle` |
| `EntrarConGoogleController` | `logout` | `cerrarSesion` |
| `EntrarConGoogleController` | `enabled` | `estaActivoIngresoConGoogle` |
| `RecuperarContrasenaController` | `requestForm` | `mostrarOlvideContrasena` |
| `RecuperarContrasenaController` | `sendLink` | `enviarEnlaceDeRecuperacion` |
| `RecuperarContrasenaController` | `resetForm` | `mostrarCambioContrasena` |
| `RecuperarContrasenaController` | `reset` | `cambiarContrasena` |
| `CrearCuentaComprador` | `register` | `crearCuenta` |
| `GuardarPerfilComprador` | `find` | `buscarPerfil` |
| `GuardarPerfilComprador` | `isComplete` | `tienePerfilCompleto` |
| `GuardarPerfilComprador` | `isCheckoutReady` | `tieneDatosParaPagar` |
| `GuardarPerfilComprador` | `save` | `guardarPerfil` |
| `GuardarPerfilComprador` | `present` | `armarDatosDelPerfil` |
| `BuscarOCrearCuentaGoogle` | `resolve` | `buscarOCrearCuenta` |
| `ReglasPerfilComprador` | `normalize` | `limpiarDatosDelPerfil` |
| `ReglasPerfilComprador` | `isIsoCountry` | `esPaisValido` |
| `ReglasPerfilComprador` | `messages` | `mensajesDeError` |
| `ReglasPerfilComprador` | `rulesWith` | `reglasConCamposExtra` |
| `ReglasPerfilComprador` | `rules` | `reglasDelPerfil` |
| `RegistrarAuditoria` | `record` | `anotarEvento` |
| `RegistrarAuditoria` | `recordOnce` | `anotarEventoUnaVez` |
| `ComprobarTablasSispagos` | `missing` | `listarTablasYColumnasFaltantes` |

## Funciones de JavaScript: nombre anterior y nombre actual

T186. Se conservan en inglés las utilidades técnicas cortas (`api`, `toast`, `esc`, `parse`, `format`, `node`).

### `public/js/undc-culqi.js`

| Anterior | Actual |
|---|---|
| `payWithCulqi` | `abrirFormularioCulqi` |
| `loadAsset` | `cargarArchivoDeCulqi` |
| `message` | `mostrarMensajeDePago` |
| `retry` | `permitirReintentarPago` |
| `refresh` | `terminarYConsultarPedido` |
| `charge` | `enviarCobroAlServidor` |
| `handle3DSMessage` | `recibirRespuestaDelBanco` |

### `public/js/undc-orders.js`

| Anterior | Actual |
|---|---|
| `money` | `formatearSoles` |
| `date` | `formatearFecha` |
| `limaDate` | `formatearFechaDeLima` |
| `paidDetail` | `mostrarPedidoPagado` |
| `pendingIcon` | `crearIconoDelPedido` |
| `purchaseSteps` | `crearPasosDeCompra` |
| `pendingDetail` | `mostrarPedidoPorPagar` |
| `refreshAfterPayment` | `esperarConfirmacionDelPago` |
| `pay` | `iniciarPagoDelPedido` |
| `detail` | `abrirDetalleDelPedido` |
| `renderOrders` | `mostrarTablaDePedidos` |
| `list` | `cargarMisPedidos` |
| `reorder` | `volverAPedirLoMismo` |
| `showList` | `volverALaListaDePedidos` |

### `public/js/undc-tienda.js`

| Anterior | Actual |
|---|---|
| `applyTheme` | `aplicarTema` |
| `localized` | `obtenerTextoEnEspanol` |
| `categoryById` | `buscarCategoria` |
| `categoryForItem` | `obtenerCategoriaDelTramite` |
| `catalogCardDescription` | `obtenerDescripcionCorta` |
| `displayName` | `quitarMayusculasDelNombre` |
| `rebuildCatalogCategories` | `armarCategoriasDelCatalogo` |
| `conceptDescription` | `obtenerDescripcionCompleta` |
| `cartGlyph` | `obtenerIconoDelCarrito` |
| `catalogReferencePrice` | `formatearPrecioDelTramite` |
| `categoryArtSrc` | `obtenerImagenDeCategoria` |
| `renderConceptCard` | `crearTarjetaDeTramite` |
| `normalizeCatalogSearch` | `quitarTildesYMayusculas` |
| `matchesCatalogSearch` | `coincideConLaBusqueda` |
| `searchCatalog` | `buscarEnElCatalogo` |
| `renderHomeFeaturedCard` | `crearTarjetaDestacada` |
| `renderTusneCatalog` | `mostrarCatalogo` |
| `openConceptDetail` | `abrirDetalleDelTramite` |
| `screen` | `cambiarDePantalla` |
| `updateCategoryNavigation` | `mostrarBotonesDeCategoria` |
| `scrollCatalogBelowHeader` | `bajarHastaLasCategorias` |
| `selectCatalogCategory` | `elegirCategoria` |
| `setMainView` | `cambiarVistaPrincipal` |
| `badge` | `actualizarNumeroDelCarrito` |
| `referenceCents` | `calcularCentimosDeLaFila` |
| `formatCents` | `formatearCentimos` |
| `referenceEstimate` | `calcularTotalDelCarrito` |
| `setAmount` | `animarCambioDeMonto` |
| `renderStoreCart` | `mostrarCarritoLateral` |
| `renderCart` | `mostrarCarrito` |
| `appendRow` | `agregarFilaAlCarrito` |
| `catalogMessage` | `mostrarMensajeDelCatalogo` |
| `loadCatalog` | `cargarCatalogo` |
| `loadOffices` | `cargarOficinas` |
| `loadHeaderSuggestionsCatalog` | `cargarTramitesParaSugerencias` |
| `ensureCart` | `obtenerOCrearCarrito` |
| `loadAnonymousCart` | `cargarCarritoSinCuenta` |
| `setCatalogCartDrawer` | `abrirOCerrarCarritoLateral` |
| `initializeCatalogCartDrawer` | `prepararCarritoLateral` |
| `flyCatalogItem` | `animarTramiteHaciaElCarrito` |
| `addItem` | `agregarTramiteAlCarrito` |
| `removeItem` | `quitarTramiteDelCarrito` |
| `cartHasConcepts` | `tieneTramitesElCarrito` |
| `updateCartAction` | `actualizarBotonContinuar` |
| `authState` | `revisarSesionYPerfil` |
| `purchase` | `empezarCompra` |
| `continuePurchase` | `continuarCompra` |
| `showPaymentPreview` | `mostrarRevisionDelPedido` |
| `refreshReview` | `actualizarResumenDeCompra` |
| `restore` | `recuperarCarritoAlEntrar` |
| `createSuggestBox` | `crearCajaDeSugerencias` |
| `scheduleSearchPosition` | `reubicarSugerencias` |
| `closeSearchSuggestions` | `cerrarSugerencias` |
| `renderSearchSuggestions` | `mostrarSugerencias` |
| `setHeaderSearchOpen` | `abrirOCerrarBuscador` |
| `catalogSuggestions` | `buscarSugerencias` |
| `rank` | `calcularParecidoConLaBusqueda` |
| `closeHeaderMenu` | `cerrarMenu` |
| `preference` | `leerPreferencia` |
| `savePreference` | `guardarPreferencia` |
| `setAccessibilitySize` | `cambiarTamanoDeLetra` |
| `setAccessibilityTheme` | `cambiarTemaDeColores` |
| `closeAccessibility` | `cerrarPanelDeAccesibilidad` |
| `updateSpeechRate` | `cambiarVelocidadDeLectura` |
| `setReadingState` | `mostrarEstadoDeLectura` |
| `speechStatus` | `mostrarMensajeDeLectura` |
| `stopReading` | `detenerLectura` |
| `populateVoices` | `cargarVocesDisponibles` |
| `readText` | `leerTextoEnVozAlta` |
| `speakNext` | `leerSiguienteParte` |

### `public/js/undc-portada.js`

| Anterior | Actual |
|---|---|
| `updateHeader` | `marcarCabeceraAlBajar` |
| `closeMenu` | `cerrarMenu` |
| `scrollFeatured` | `desplazarTramitesDestacados` |
| `normalizeKey` | `convertirEnClaveSinTildes` |
| `categoryFor` | `obtenerCategoriaDelTramite` |
| `figureForCategory` | `obtenerImagenDeCategoria` |
| `setCatalogueStatus` | `mostrarMensajeDelCatalogo` |
| `announce` | `anunciarMensaje` |
| `paintCartCount` | `actualizarNumeroDelCarrito` |
| `loadCatalogue` | `cargarTramitesDestacados` |
| `createCard` | `crearTarjetaDeTramite` |
| `readCart` | `cargarCarritoActual` |
| `ensureCart` | `obtenerOCrearCarrito` |
| `bumpCartCount` | `animarNumeroDelCarrito` |
| `flyToCart` | `animarTramiteHaciaElCarrito` |
| `paint` | `mostrarDiapositivaActual` |
| `schedule` | `programarSiguienteDiapositiva` |
| `goTo` | `irADiapositiva` |

### `public/js/undc-assistant.js`

| Anterior | Actual |
|---|---|
| `siteThemeIsLight` | `tieneTemaClaroLaPagina` |
| `paintTheme` | `aplicarTemaDeOtia` |
| `syncLauncherWithCopy` | `evitarQueOtiaTapeTexto` |
| `scheduleSync` | `programarRevisionDePosicion` |
| `announce` | `anunciarEstadoDeVoz` |
| `cleanForSpeech` | `limpiarTextoParaLeer` |
| `stopSpeaking` | `detenerVoz` |
| `speakText` | `leerRespuestaEnVozAlta` |
| `toggleSpeak` | `leerOCallarRespuesta` |
| `setListening` | `mostrarSiEstaEscuchando` |
| `setOpen` | `abrirOCerrarOtia` |
| `addMessage` | `agregarMensajeAlChat` |
| `addTyping` | `mostrarQueEstaEscribiendo` |
| `closeAssistant` | `cerrarOtia` |
| `loadNode` | `cargarTemaDelMenu` |
| `rootNode` | `crearInicioDelMenu` |
| `optionsOf` | `obtenerOpcionesDelTema` |
| `menuButton` | `crearBotonDelMenu` |
| `topicIcon` | `obtenerIconoDelTema` |
| `renderMenu` | `mostrarMenuDePreguntas` |
| `go` | `irATema` |
| `show` | `mostrarTema` |
| `pick` | `elegirOpcionDelMenu` |
| `showWelcomeFaq` | `mostrarPreguntasDeBienvenida` |
| `addMenuGroup` | `agregarMenuAlChat` |
| `sendMessage` | `enviarPreguntaAOtia` |

### `public/js/undc-login-pinguino.js`

| Anterior | Actual |
|---|---|
| `show` | `cambiarCaraDelPinguino` |
| `isPasswordActive` | `estaEscribiendoContrasena` |
| `resetBlink` | `reiniciarParpadeo` |

### `public/js/undc-register.js`

| Anterior | Actual |
|---|---|
| `updatePasswordStrength` | `mostrarFortalezaDeContrasena` |
| `updateFieldError` | `mostrarErrorDelCampo` |
| `validateStep` | `validarPasoDelRegistro` |
| `updateScrollGradient` | `mostrarSiHayMasCampos` |
| `showStep` | `mostrarPasoDelRegistro` |

## Variables del backend: nombre anterior y nombre actual

Regla (T187): lo que es del negocio va en español y dice qué guarda; lo técnico y corto queda en inglés
(`$request`, `$response`, `$query`, `$token`, `$url`, `$next`, `$validator`, `$e`, `$i`).
Un objeto que Laravel entrega listo para usar lleva el nombre de su clase: `$this->marcarPedidoPagado` es la clase `MarcarPedidoPagado`.
No cambiaron las llaves del JSON, los estados guardados (`pending`, `paid`) ni las columnas.

### `app/Modules/Pedidos/Services/AgregarYQuitarDelCarrito.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$userId` | `$idUsuario` | todo el archivo |
| `$cart` | `$carrito` | todo el archivo |
| `$lines` | `$filasCarrito` | todo el archivo |
| `$line` | `$filaCarrito` | todo el archivo |
| `$catalogId` | `$idConcepto` | todo el archivo |
| `$quantity` | `$cantidad` | todo el archivo |
| `$lineId` | `$idFilaCarrito` | todo el archivo |
| `$valid` | `$sePuedePedir` | todo el archivo |
| `$now` | `$ahora` | todo el archivo |
| `$lock` | `$bloquear` | todo el archivo |
| `$id` | `$idCarrito` | todo el archivo |
| `$item` | `$filaLeida` | todo el archivo |
| `$references` | `$nombresYPrecios` | todo el archivo |
| `$cart` | `$carritoSinCuenta` | `vincularCarritoACuenta()` |
| `$existing` | `$carritoDeLaCuenta` | `vincularCarritoACuenta()` |
| `$target` | `$filaMismoConcepto` | `vincularCarritoACuenta()` |
| `$quantity` | `$cantidadSumada` | `vincularCarritoACuenta()` |
| `$this->catalog` | `$this->disponibilidadConcepto` | propiedad |
| `$this->references` | `$this->nombresYPreciosCatalogo` | propiedad |

### `app/Modules/Pedidos/Services/CrearYModificarPedidos.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$userId` | `$idUsuario` | todo el archivo |
| `$cartId` | `$idCarrito` | todo el archivo |
| `$cart` | `$carrito` | todo el archivo |
| `$order` | `$pedido` | todo el archivo |
| `$code` | `$codigoPedido` | todo el archivo |
| `$now` | `$ahora` | todo el archivo |
| `$cents` | `$centimos` | todo el archivo |
| `$line` | `$filaPedido` | todo el archivo |
| `$lines` | `$filasPedido` | todo el archivo |
| `$event` | `$cambioDeEstado` | todo el archivo |
| `$lines` | `$filasCarrito` | `cotizarCarrito()` |
| `$line` | `$filaCarrito` | `cotizarCarrito()` |
| `$items` | `$conceptosCotizados` | `cotizarCarrito()` |
| `$item` | `$conceptoCotizado` | `cotizarCarrito()` |
| `$total` | `$totalCentimos` | `cotizarCarrito()` |
| `$existing` | `$pedidoYaCreado` | `crearPedido()` |
| `$checkoutEnabled` | `$cobroEnLineaActivo` | `crearPedido()` |
| `$quote` | `$cotizacion` | `crearPedido()` |
| `$profile` | `$perfil` | `crearPedido()` |
| `$email` | `$correo` | `crearPedido()` |
| `$id` | `$idPedido` | `crearPedido()` |
| `$line` | `$conceptoCotizado` | `crearPedido()` |
| `$cartToken` | `$tokenCarrito` | `modificarPedido()` |
| `$source` | `$pedidoEncontrado` | `modificarPedido()` |
| `$context` | `$contexto` | `modificarPedido()` |
| `$action` | `$accion` | `modificarPedido()` |
| `$active` | `$tieneOtraSeleccion` | `modificarPedido()` |
| `$items` | `$conceptosDelPedido` | `armarDatosDelPedido()` |
| `$history` | `$historial` | `armarDatosDelPedido()` |
| `$canModify` | `$sePuedeModificar` | `armarDatosDelPedido()` |
| `$hasUnresolvedPayment` | `$tienePagoSinResolver` | `armarDatosDelPedido()` |
| `$isPastExpiry` | `$estaVencido` | `armarDatosDelPedido()` |
| `$status` | `$estadoVisible` | `armarDatosDelPedido()` |
| `$orderIds` | `$idsPedidos` | `buscarDetallesDePedidos()` |
| `$published` | `$consultaConceptoPublicado` | `buscarDetallesDePedidos()` |
| `$match` | `$condicion` | `buscarDetallesDePedidos()` |
| `$page` | `$pagina` | `listarPedidos()` |
| `$orders` | `$pedidos` | `listarPedidos()` |
| `$hasMore` | `$hayMasPedidos` | `listarPedidos()` |
| `$ids` | `$idsPedidos` | `listarPedidos()` |
| `$lines` | `$filasPorPedido` | `listarPedidos()` |
| `$group` | `$filasDelPedido` | `listarPedidos()` |
| `$history` | `$historialPorPedido` | `listarPedidos()` |
| `$blocked` | `$idsConAlgunPago` | `listarPedidos()` |
| `$expiredPendingIds` | `$idsPendientesVencidos` | `listarPedidos()` |
| `$unresolved` | `$idsConPagoSinResolver` | `listarPedidos()` |
| `$count` | `$totalVencidos` | `vencerPedidosCaducados()` |
| `$changed` | `$vencidosEnEstaVuelta` | `vencerPedidosCaducados()` |
| `$ids` | `$idsPedidos` | `vencerPedidosCaducados()` |
| `$id` | `$idPedido` | `vencerPedidosCaducados()` |
| `$this->prices` | `$this->preciosOficiales` | propiedad |
| `$this->profiles` | `$this->guardarPerfilComprador` | propiedad |
| `$this->payments` | `$this->pagosDelPedido` | propiedad |
| `$this->carts` | `$this->agregarYQuitarDelCarrito` | propiedad |
| `$this->catalog` | `$this->nombresYPreciosCatalogo` | propiedad |
| `$this->audit` | `$this->registrarAuditoria` | propiedad |

### `app/Modules/Pedidos/Http/Controllers/AgregarYQuitarDelCarritoController.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$service` | `$agregarYQuitarDelCarrito` | todo el archivo |
| `$result` | `$carritoCreado` | todo el archivo |
| `$cart` | `$carrito` | todo el archivo |
| `$quantityLimit` | `$superoLaCantidad` | todo el archivo |
| `$line` | `$idFilaCarrito` | todo el archivo |

### `app/Modules/Pedidos/Http/Controllers/CrearYModificarPedidosController.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$orders` | `$crearYModificarPedidos` | todo el archivo |
| `$data` | `$datosValidados` | todo el archivo |
| `$quote` | `$cotizacion` | todo el archivo |
| `$line` | `$conceptoCotizado` | todo el archivo |
| `$code` | `$codigoPedido` | todo el archivo |

### `app/Modules/Pedidos/Http/Controllers/ResumenAntesDePagarController.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$carts` | `$agregarYQuitarDelCarrito` | todo el archivo |
| `$cart` | `$carrito` | todo el archivo |
| `$profiles` | `$guardarPerfilComprador` | todo el archivo |
| `$catalog` | `$nombresYPreciosCatalogo` | todo el archivo |
| `$userId` | `$idUsuario` | todo el archivo |
| `$complete` | `$perfilCompleto` | todo el archivo |

### `app/Modules/Pagos/Services/PrepararFormularioPago.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$gateway` | `$pasarelaPago` | todo el archivo |
| `$userId` | `$idUsuario` | todo el archivo |
| `$orderCode` | `$codigoPedido` | todo el archivo |
| `$created` | `$intentoPreparado` | todo el archivo |
| `$order` | `$pedido` | todo el archivo |
| `$value` | `$datoObligatorio` | todo el archivo |
| `$existing` | `$intentoAbierto` | todo el archivo |
| `$metadata` | `$metadatos` | todo el archivo |
| `$culqiNoCharge` | `$sinCobroEnCulqi` | todo el archivo |
| `$n` | `$numeroDeIntento` | todo el archivo |
| `$idempotencyKey` | `$claveDelIntento` | todo el archivo |
| `$now` | `$ahora` | todo el archivo |
| `$attemptId` | `$idIntentoPago` | todo el archivo |
| `$session` | `$formularioListo` | todo el archivo |
| `$this->gateway` | `$this->pasarelaPago` | propiedad |
| `->sessionReference` | `->referenciaPago` | dato del objeto |
| `->currency` | `->moneda` | dato del objeto |
| `->buyer` | `->comprador` | dato del objeto |
| `->checkoutData` | `->datosFormulario` | dato del objeto |

### `app/Modules/Pagos/Services/CrearCargoEnCulqi.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$gateway` | `$conexionApiCulqi` | todo el archivo |
| `$verifier` | `$consultarCobroEnPasarela` | todo el archivo |
| `$userId` | `$idUsuario` | todo el archivo |
| `$orderCode` | `$codigoPedido` | todo el archivo |
| `$input` | `$datosDelNavegador` | todo el archivo |
| `$attemptId` | `$idIntentoPago` | todo el archivo |
| `$outcome` | `$resultadoCargo` | todo el archivo |
| `$attempt` | `$intentoPago` | todo el archivo |
| `$order` | `$pedido` | todo el archivo |
| `$reference` | `$referenciaPago` | todo el archivo |
| `$metadata` | `$metadatos` | todo el archivo |
| `$payload` | `$datosDelCargo` | todo el archivo |
| `$response` | `$respuestaCulqi` | todo el archivo |
| `$status` | `$codigoHttp` | todo el archivo |
| `$body` | `$cuerpoRespuesta` | todo el archivo |
| `$chargeId` | `$idCargo` | todo el archivo |
| `$message` | `$mensaje` | todo el archivo |
| `$antifraud` | `$datosAntifraude` | todo el archivo |
| `$v` | `$valor` | todo el archivo |
| `$threeDs` | `$datos3ds` | todo el archivo |
| `$orderId` | `$idPedido` | todo el archivo |
| `$reason` | `$motivo` | todo el archivo |
| `$this->gateway` | `$this->conexionApiCulqi` | propiedad |
| `$this->verifier` | `$this->consultarCobroEnPasarela` | propiedad |

### `app/Modules/Pagos/Services/ConsultarCobroEnPasarela.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$gateway` | `$pasarelaPago` | todo el archivo |
| `$apply` | `$marcarPedidoPagado` | todo el archivo |
| `$attemptId` | `$idIntentoPago` | todo el archivo |
| `$source` | `$origenConsulta` | todo el archivo |
| `$lock` | `$candado` | todo el archivo |
| `$attempt` | `$intentoPago` | todo el archivo |
| `$r` | `$respuestaPasarela` | todo el archivo |
| `$status` | `$estadoCobro` | todo el archivo |
| `$attemptStatus` | `$estadoIntento` | todo el archivo |
| `$attemptUpdate` | `$cambiosDelIntento` | todo el archivo |
| `$currentAttempt` | `$intentoActual` | todo el archivo |
| `$transactionId` | `$idTransaccion` | todo el archivo |
| `$transaction` | `$transaccion` | todo el archivo |
| `$cents` | `$centimos` | todo el archivo |
| `$values` | `$datosTransaccion` | todo el archivo |
| `$res` | `$resultadoAcreditacion` | todo el archivo |
| `$this->gateway` | `$this->pasarelaPago` | propiedad |
| `$this->apply` | `$this->marcarPedidoPagado` | propiedad |
| `->status` | `->estadoCobro` | dato del objeto |
| `->transactionReference` | `->referenciaTransaccion` | dato del objeto |
| `->amountCents` | `->montoCentimos` | dato del objeto |
| `->currency` | `->moneda` | dato del objeto |
| `->responseDigest` | `->huellaRespuesta` | dato del objeto |

### `app/Modules/Pagos/Services/ConexionApiCulqi.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$request` | `$datosDelPago` | todo el archivo |
| `$buyer` | `$comprador` | todo el archivo |
| `$sessionReference` | `$referenciaPago` | todo el archivo |
| `$response` | `$respuestaCulqi` | todo el archivo |
| `$body` | `$cuerpoRespuesta` | todo el archivo |
| `$refunded` | `$montoDevuelto` | todo el archivo |
| `$hasRefund` | `$tieneDevolucion` | todo el archivo |
| `$outcome` | `$resultadoCulqi` | todo el archivo |
| `$outcomeType` | `$tipoResultado` | todo el archivo |
| `$outcomeCode` | `$codigoResultado` | todo el archivo |
| `$approved` | `$aprobado` | todo el archivo |
| `$denied` | `$rechazado` | todo el archivo |
| `$status` | `$estadoCobro` | todo el archivo |
| `$amount` | `$monto` | todo el archivo |
| `$currency` | `$moneda` | todo el archivo |
| `$timeout` | `$segundosDeEspera` | todo el archivo |
| `$call` | `$enviarPeticion` | todo el archivo |
| `$payload` | `$datosDelAviso` | todo el archivo |
| `$headers` | `$cabeceras` | todo el archivo |
| `$payload` | `$datosDelCargo` | `crearCargo()` |
| `->orderCode` | `->codigoPedido` | dato del objeto |
| `->attemptKey` | `->claveDelIntento` | dato del objeto |
| `->amountCents` | `->montoCentimos` | dato del objeto |
| `->currency` | `->moneda` | dato del objeto |
| `->buyer` | `->comprador` | dato del objeto |

### `app/Modules/Pagos/Contracts/PasarelaPago.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$request` | `$datosDelPago` | todo el archivo |
| `$sessionReference` | `$referenciaPago` | todo el archivo |
| `$payload` | `$datosDelAviso` | todo el archivo |
| `$headers` | `$cabeceras` | todo el archivo |

### `app/Modules/Pagos/Services/PasarelaApagada.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$request` | `$datosDelPago` | todo el archivo |
| `$sessionReference` | `$referenciaPago` | todo el archivo |
| `$payload` | `$datosDelAviso` | todo el archivo |
| `$headers` | `$cabeceras` | todo el archivo |

### `app/Modules/Pagos/Contracts/PagosDelPedido.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$ids` | `$idsPedidos` | todo el archivo |
| `$orderId` | `$idPedido` | todo el archivo |
| `$orders` | `$pedidos` | todo el archivo |

### `app/Modules/Pagos/Services/BuscarPagosDelPedido.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$ids` | `$idsPedidos` | todo el archivo |
| `$orderId` | `$idPedido` | todo el archivo |
| `$orders` | `$pedidos` | todo el archivo |
| `$blocked` | `$idsConAlgunPago` | todo el archivo |
| `$table` | `$tabla` | todo el archivo |
| `$unresolved` | `$idsConPagoSinResolver` | todo el archivo |

### `app/Modules/Pagos/Services/MarcarPedidoPagado.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$audit` | `$registrarAuditoria` | todo el archivo |
| `$transactionId` | `$idTransaccion` | todo el archivo |
| `$transaction` | `$transaccion` | todo el archivo |
| `$order` | `$pedido` | todo el archivo |
| `$status` | `$estadoCobro` | todo el archivo |
| `$hasServerVerification` | `$cobroVerificado` | todo el archivo |
| `$existing` | `$pagoYaAplicado` | todo el archivo |
| `$paymentStartedAt` | `$pagoIniciadoEn` | todo el archivo |
| `$startedAfterExpiry` | `$empezoDespuesDeVencer` | todo el archivo |
| `$now` | `$ahora` | todo el archivo |
| `$orderId` | `$idPedido` | todo el archivo |
| `$kind` | `$tipoIncidencia` | todo el archivo |
| `$description` | `$descripcion` | todo el archivo |
| `$exists` | `$yaEstaAbierta` | todo el archivo |
| `$amount` | `$monto` | todo el archivo |
| `$matches` | `$coincidencias` | todo el archivo |
| `$parts` | `$partes` | todo el archivo |
| `$units` | `$soles` | todo el archivo |
| `$fraction` | `$decimales` | todo el archivo |
| `$cents` | `$centimos` | todo el archivo |
| `$this->audit` | `$this->registrarAuditoria` | propiedad |

### `app/Modules/Pagos/Services/RegistrarAvisoYConfirmarPago.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$verifier` | `$consultarCobroEnPasarela` | todo el archivo |
| `$provider` | `$nombrePasarela` | todo el archivo |
| `$ref` | `$aviso` | todo el archivo |
| `$rawBody` | `$cuerpoOriginal` | todo el archivo |
| `$retriesUnfinished` | `$reintentaSinTerminar` | todo el archivo |
| `$attemptId` | `$idIntentoPago` | todo el archivo |
| `$result` | `$resultado` | todo el archivo |
| `$unfinished` | `$resultadosSinTerminar` | todo el archivo |
| `$state` | `$estadoAviso` | todo el archivo |
| `$sessionReference` | `$referenciaPago` | todo el archivo |
| `$id` | `$idIntentoPago` | todo el archivo |
| `$now` | `$ahora` | todo el archivo |
| `$eventKey` | `$claveAviso` | todo el archivo |
| `$reason` | `$motivo` | todo el archivo |
| `$transactionReference` | `$referenciaTransaccion` | todo el archivo |
| `$attempt` | `$intentoPago` | todo el archivo |
| `$metadata` | `$metadatos` | todo el archivo |
| `$this->verifier` | `$this->consultarCobroEnPasarela` | propiedad |
| `->eventKey` | `->claveAviso` | dato del objeto |
| `->sessionReference` | `->referenciaPago` | dato del objeto |
| `->signatureValid` | `->firmaValida` | dato del objeto |
| `->transactionReference` | `->referenciaTransaccion` | dato del objeto |

### `app/Modules/Pagos/Services/ReconsultarPagosSinResolver.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$verifier` | `$consultarCobroEnPasarela` | todo el archivo |
| `$counts` | `$conteo` | todo el archivo |
| `$limit` | `$fechaLimite` | todo el archivo |
| `$attempts` | `$intentosPago` | todo el archivo |
| `$attempt` | `$intentoPago` | todo el archivo |
| `$res` | `$resultadoConsulta` | todo el archivo |
| `$this->verifier` | `$this->consultarCobroEnPasarela` | propiedad |

### `app/Modules/Pagos/Enums/EstadoCobroPasarela.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$status` | `$estado` | todo el archivo |

### `app/Modules/Pagos/Enums/EstadoIntentoPago.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$status` | `$estado` | todo el archivo |

### `app/Modules/Pagos/Data/DatosAvisoPasarela.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$eventKey` | `$claveAviso` | todo el archivo |
| `$sessionReference` | `$referenciaPago` | todo el archivo |
| `$signatureValid` | `$firmaValida` | todo el archivo |
| `$transactionReference` | `$referenciaTransaccion` | todo el archivo |
| `$orderCode` | `$codigoPedido` | todo el archivo |
| `$attemptKey` | `$claveDelIntento` | todo el archivo |
| `$amountCents` | `$montoCentimos` | todo el archivo |
| `$currency` | `$moneda` | todo el archivo |
| `$buyer` | `$comprador` | todo el archivo |
| `$rawProviderState` | `$estadoOriginalPasarela` | todo el archivo |
| `$responseDigest` | `$huellaRespuesta` | todo el archivo |
| `$checkoutData` | `$datosFormulario` | todo el archivo |

### `app/Modules/Pagos/Data/DatosParaPrepararFormulario.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$eventKey` | `$claveAviso` | todo el archivo |
| `$sessionReference` | `$referenciaPago` | todo el archivo |
| `$signatureValid` | `$firmaValida` | todo el archivo |
| `$transactionReference` | `$referenciaTransaccion` | todo el archivo |
| `$orderCode` | `$codigoPedido` | todo el archivo |
| `$attemptKey` | `$claveDelIntento` | todo el archivo |
| `$amountCents` | `$montoCentimos` | todo el archivo |
| `$currency` | `$moneda` | todo el archivo |
| `$buyer` | `$comprador` | todo el archivo |
| `$rawProviderState` | `$estadoOriginalPasarela` | todo el archivo |
| `$responseDigest` | `$huellaRespuesta` | todo el archivo |
| `$checkoutData` | `$datosFormulario` | todo el archivo |

### `app/Modules/Pagos/Data/FormularioPagoListo.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$eventKey` | `$claveAviso` | todo el archivo |
| `$sessionReference` | `$referenciaPago` | todo el archivo |
| `$signatureValid` | `$firmaValida` | todo el archivo |
| `$transactionReference` | `$referenciaTransaccion` | todo el archivo |
| `$orderCode` | `$codigoPedido` | todo el archivo |
| `$attemptKey` | `$claveDelIntento` | todo el archivo |
| `$amountCents` | `$montoCentimos` | todo el archivo |
| `$currency` | `$moneda` | todo el archivo |
| `$buyer` | `$comprador` | todo el archivo |
| `$rawProviderState` | `$estadoOriginalPasarela` | todo el archivo |
| `$responseDigest` | `$huellaRespuesta` | todo el archivo |
| `$checkoutData` | `$datosFormulario` | todo el archivo |

### `app/Modules/Pagos/Data/RespuestaCobroPasarela.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$eventKey` | `$claveAviso` | todo el archivo |
| `$sessionReference` | `$referenciaPago` | todo el archivo |
| `$signatureValid` | `$firmaValida` | todo el archivo |
| `$transactionReference` | `$referenciaTransaccion` | todo el archivo |
| `$orderCode` | `$codigoPedido` | todo el archivo |
| `$attemptKey` | `$claveDelIntento` | todo el archivo |
| `$amountCents` | `$montoCentimos` | todo el archivo |
| `$currency` | `$moneda` | todo el archivo |
| `$buyer` | `$comprador` | todo el archivo |
| `$rawProviderState` | `$estadoOriginalPasarela` | todo el archivo |
| `$responseDigest` | `$huellaRespuesta` | todo el archivo |
| `$checkoutData` | `$datosFormulario` | todo el archivo |
| `$status` | `$estadoCobro` | todo el archivo |

### `app/Modules/Pagos/Exceptions/PedidoNoSePuedePagar.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$reason` | `$motivo` | todo el archivo |

### `app/Modules/Pagos/Http/Controllers/CrearCargoEnCulqiController.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$code` | `$codigoPedido` | todo el archivo |
| `$service` | `$crearCargoEnCulqi` | todo el archivo |
| `$data` | `$datosValidados` | todo el archivo |
| `$result` | `$resultadoCargo` | todo el archivo |

### `app/Modules/Pagos/Http/Controllers/PrepararFormularioPagoController.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$code` | `$codigoPedido` | todo el archivo |
| `$service` | `$prepararFormularioPago` | todo el archivo |
| `$result` | `$intentoPreparado` | todo el archivo |
| `$status` | `$codigoHttp` | todo el archivo |
| `->reason` | `->motivo` | dato del objeto |

### `app/Modules/Pagos/Http/Controllers/RecibirAvisosPasarelaController.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$provider` | `$nombrePasarela` | todo el archivo |
| `$gateway` | `$pasarelaPago` | todo el archivo |
| `$notifications` | `$registrarAvisoYConfirmarPago` | todo el archivo |
| `$rawBody` | `$cuerpoOriginal` | todo el archivo |
| `$ref` | `$aviso` | todo el archivo |
| `$status` | `$estadoAviso` | todo el archivo |
| `->signatureValid` | `->firmaValida` | dato del objeto |

### `app/Modules/Pagos/Http/Controllers/VerConstanciaPagoController.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$code` | `$codigoPedido` | todo el archivo |
| `$audit` | `$registrarAuditoria` | todo el archivo |
| `$order` | `$pedido` | todo el archivo |
| `$applied` | `$pagoAplicado` | todo el archivo |
| `$transaction` | `$transaccion` | todo el archivo |
| `$lines` | `$filasPedido` | todo el archivo |

### `app/Modules/Tesoreria/Queries/CalcularTotalesTesoreria.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$byStatus` | `$totalesPorEstado` | todo el archivo |
| `$n` | `$total` | todo el archivo |
| `$row` | `$concepto` | todo el archivo |
| `$from` | `$desde` | todo el archivo |
| `$counts` | `$totalesPorDia` | todo el archivo |
| `$days` | `$pedidosPorDia` | todo el archivo |
| `$day` | `$dia` | todo el archivo |

### `app/Modules/Tesoreria/Queries/ListarPedidosYPagosTesoreria.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$status` | `$estado` | todo el archivo |

### `app/Modules/Tesoreria/Http/Controllers/PanelTesoreriaController.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$query` | `$listarPedidosYPagosTesoreria` | todo el archivo |
| `$metrics` | `$calcularTotalesTesoreria` | todo el archivo |

### `app/Modules/Catalogo/Services/VerificarConceptoDisponible.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$prices` | `$calcularPrecioOficialConcepto` | todo el archivo |
| `$catalogItemId` | `$idConcepto` | todo el archivo |
| `$this->prices` | `$this->calcularPrecioOficialConcepto` | propiedad |

### `app/Modules/Catalogo/Contracts/DisponibilidadConcepto.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$catalogItemId` | `$idConcepto` | todo el archivo |

### `app/Modules/Catalogo/Contracts/PreciosOficiales.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$id` | `$idConcepto` | todo el archivo |
| `$ids` | `$idsConceptos` | todo el archivo |
| `$quantity` | `$cantidad` | todo el archivo |
| `$items` | `$conceptos` | todo el archivo |

### `app/Modules/Catalogo/Contracts/NombresYPreciosCatalogo.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$ids` | `$idsConceptos` | todo el archivo |

### `app/Modules/Catalogo/Services/CalcularPrecioOficialConcepto.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$catalog` | `$leerConceptosPublicados` | todo el archivo |
| `$id` | `$idConcepto` | todo el archivo |
| `$ids` | `$idsConceptos` | todo el archivo |
| `$quantity` | `$cantidad` | todo el archivo |
| `$items` | `$conceptos` | todo el archivo |
| `$item` | `$concepto` | todo el archivo |
| `$versions` | `$tarifasPorConcepto` | todo el archivo |
| `$result` | `$precios` | todo el archivo |
| `$prices` | `$tarifasVigentes` | todo el archivo |
| `$amount` | `$monto` | todo el archivo |
| `$whole` | `$soles` | todo el archivo |
| `$fraction` | `$decimales` | todo el archivo |
| `$cents` | `$centimos` | todo el archivo |
| `$this->catalog` | `$this->leerConceptosPublicados` | propiedad |

### `app/Modules/Catalogo/Services/ListarCatalogoPorOficina.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$catalog` | `$leerConceptosPublicados` | todo el archivo |
| `$prices` | `$calcularPrecioOficialConcepto` | todo el archivo |
| `$ids` | `$idsConceptos` | todo el archivo |
| `$items` | `$conceptos` | todo el archivo |
| `$item` | `$concepto` | todo el archivo |
| `$quotes` | `$precios` | todo el archivo |
| `$quote` | `$precio` | todo el archivo |
| `$offices` | `$oficinas` | todo el archivo |
| `$office` | `$oficina` | todo el archivo |
| `$officeId` | `$idOficina` | todo el archivo |
| `$status` | `$estadoCobroEnLinea` | todo el archivo |
| `$this->catalog` | `$this->leerConceptosPublicados` | propiedad |
| `$this->prices` | `$this->calcularPrecioOficialConcepto` | propiedad |

### `app/Modules/Catalogo/Services/BuscarFotoConcepto.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$name` | `$nombreConcepto` | todo el archivo |
| `$normalized` | `$nombreSinTildes` | todo el archivo |
| `$pattern` | `$patron` | todo el archivo |
| `$file` | `$archivoFoto` | todo el archivo |

### `app/Modules/Catalogo/Services/PrepararCategoriasPosgrado.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$oficinas` | `$idsOficinas` | todo el archivo |
| `$oficinaId` | `$idOficina` | todo el archivo |
| `$categoriaId` | `$idCategoria` | todo el archivo |
| `$this->oficinas` | `$this->buscarOficinasPosgrado` | propiedad |

### `app/Modules/Catalogo/Http/Controllers/VerCatalogoController.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$service` | `$listarCatalogoPorOficina` | todo el archivo |
| `$office` | `$idOficina` | todo el archivo |

### `app/Modules/Sispagos/Queries/LeerConceptosPublicados.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$legacyOfficeId` | `$idOficina` | todo el archivo |
| `$limit` | `$limite` | todo el archivo |
| `$ids` | `$idsConceptos` | todo el archivo |
| `$fila` | `$concepto` | todo el archivo |

### `app/Modules/Usuarios/Services/GuardarPerfilComprador.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$userId` | `$idUsuario` | todo el archivo |
| `$profile` | `$perfil` | todo el archivo |
| `$key` | `$campo` | todo el archivo |
| `$input` | `$datosPerfil` | todo el archivo |
| `$columns` | `$columnasPorCampo` | todo el archivo |
| `$inputKey` | `$campo` | todo el archivo |
| `$column` | `$columna` | todo el archivo |
| `$data` | `$datosPorColumna` | todo el archivo |

### `app/Modules/Usuarios/Services/CrearCuentaComprador.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$profiles` | `$guardarPerfilComprador` | todo el archivo |
| `$data` | `$datosRegistro` | todo el archivo |
| `$user` | `$usuario` | todo el archivo |
| `$this->profiles` | `$this->guardarPerfilComprador` | propiedad |

### `app/Modules/Usuarios/Services/BuscarOCrearCuentaGoogle.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$google` | `$cuentaGoogle` | todo el archivo |
| `$subject` | `$idGoogle` | todo el archivo |
| `$email` | `$correo` | todo el archivo |
| `$verified` | `$correoVerificado` | todo el archivo |
| `$identity` | `$identidadGuardada` | todo el archivo |
| `$user` | `$usuario` | todo el archivo |

### `app/Modules/Usuarios/Validation/ReglasPerfilComprador.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$input` | `$datosPerfil` | todo el archivo |
| `$field` | `$campo` | todo el archivo |
| `$countryCode` | `$codigoPaisTelefono` | todo el archivo |
| `$code` | `$codigoPais` | todo el archivo |
| `$extra` | `$reglasExtra` | todo el archivo |
| `$format` | `$formatoDocumento` | todo el archivo |

### `app/Modules/Usuarios/Http/Middleware/ExigirCorreoVerificadoParaPedir.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$user` | `$usuario` | todo el archivo |

### `app/Modules/Usuarios/Http/Controllers/PerfilCompradorApiController.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$service` | `$guardarPerfilComprador` | todo el archivo |
| `$complete` | `$perfilCompleto` | todo el archivo |
| `$input` | `$datosPerfil` | todo el archivo |

### `app/Modules/Usuarios/Http/Controllers/RegistroIngresoYPerfilController.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$accounts` | `$crearCuentaComprador` | todo el archivo |
| `$data` | `$datosValidados` | todo el archivo |
| `$user` | `$usuario` | todo el archivo |
| `$profiles` | `$guardarPerfilComprador` | todo el archivo |
| `$profile` | `$perfil` | todo el archivo |
| `$value` | `$dato` | todo el archivo |
| `$firstTime` | `$esPrimeraVez` | todo el archivo |

### `app/Modules/Usuarios/Http/Controllers/RecuperarContrasenaController.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$data` | `$datosValidados` | todo el archivo |
| `$email` | `$correo` | todo el archivo |
| `$user` | `$usuario` | todo el archivo |
| `$audit` | `$registrarAuditoria` | todo el archivo |
| `$status` | `$resultadoCambio` | todo el archivo |
| `$password` | `$contrasenaNueva` | todo el archivo |

### `app/Modules/Usuarios/Http/Controllers/EntrarConGoogleController.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$service` | `$buscarOCrearCuentaGoogle` | todo el archivo |
| `$profiles` | `$guardarPerfilComprador` | todo el archivo |
| `$google` | `$cuentaGoogle` | todo el archivo |
| `$user` | `$usuario` | todo el archivo |
| `$destination` | `$paginaSiguiente` | todo el archivo |

### `app/Modules/Usuarios/routes.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$reset` | `$recuperarContrasena` | todo el archivo |
| `$verify` | `$verificarCorreo` | todo el archivo |

### `app/Modules/Asistente/Services/ResumirCatalogoParaIA.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$catalog` | `$listarCatalogoPorOficina` | todo el archivo |
| `$lines` | `$renglones` | todo el archivo |
| `$office` | `$oficina` | todo el archivo |
| `$item` | `$concepto` | todo el archivo |
| `$text` | `$resumen` | todo el archivo |
| `$this->catalog` | `$this->listarCatalogoPorOficina` | propiedad |

### `app/Modules/Asistente/Contracts/GeneradorRespuestasIA.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$message` | `$mensaje` | todo el archivo |

### `app/Modules/Asistente/Services/ResponderMensajeAsistente.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$provider` | `$generadorRespuestasIA` | todo el archivo |
| `$message` | `$mensaje` | todo el archivo |
| `$this->provider` | `$this->generadorRespuestasIA` | propiedad |

### `app/Modules/Asistente/Services/PreguntasFrecuentesAsistente.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$path` | `$rutaGuia` | todo el archivo |
| `$item` | `$preguntaFrecuente` | todo el archivo |
| `$id` | `$idPregunta` | todo el archivo |
| `$key` | `$claveCache` | todo el archivo |
| `$markdown` | `$textoGuia` | todo el archivo |
| `$items` | `$preguntas` | todo el archivo |
| `$parts` | `$partesGuia` | todo el archivo |
| `$question` | `$pregunta` | todo el archivo |
| `$answer` | `$respuesta` | todo el archivo |
| `$text` | `$texto` | todo el archivo |
| `$this->path` | `$this->rutaGuia` | propiedad |

### `app/Modules/Asistente/Services/LeerGuiaDeUsoParaIA.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$path` | `$rutaGuia` | todo el archivo |
| `$text` | `$textoGuia` | todo el archivo |
| `$this->path` | `$this->rutaGuia` | propiedad |

### `app/Modules/Asistente/Services/PedirRespuestaGemini.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$message` | `$mensaje` | todo el archivo |
| `$primaryModel` | `$modeloPrincipal` | todo el archivo |
| `$configuredFallbacks` | `$modelosDeRespaldo` | todo el archivo |
| `$models` | `$modelos` | todo el archivo |
| `$model` | `$modelo` | todo el archivo |
| `$catalog` | `$resumenCatalogo` | todo el archivo |
| `$system` | `$instrucciones` | todo el archivo |
| `$guide` | `$textoGuia` | todo el archivo |
| `$answer` | `$respuestaIA` | todo el archivo |
| `$this->context` | `$this->resumirCatalogoParaIA` | propiedad |
| `$this->guide` | `$this->leerGuiaDeUsoParaIA` | propiedad |

### `app/Modules/Asistente/Services/PedirRespuestaAgenteOtia.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$legacyProvider` | `$pedirRespuestaGemini` | todo el archivo |
| `$message` | `$mensaje` | todo el archivo |
| `$answer` | `$respuestaIA` | todo el archivo |
| `$this->legacyProvider` | `$this->pedirRespuestaGemini` | propiedad |

### `app/Modules/Asistente/Services/MenuPreguntasAsistente.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$faq` | `$preguntasFrecuentesAsistente` | todo el archivo |
| `$path` | `$rutaMenu` | todo el archivo |
| `$tree` | `$menu` | todo el archivo |
| `$id` | `$idNodo` | todo el archivo |
| `$ids` | `$idsNodos` | todo el archivo |
| `$node` | `$nodo` | todo el archivo |
| `$nodes` | `$nodos` | todo el archivo |
| `$data` | `$datosMenu` | todo el archivo |
| `$errors` | `$errores` | todo el archivo |
| `$position` | `$posicion` | todo el archivo |
| `$label` | `$etiqueta` | todo el archivo |
| `$answer` | `$respuesta` | todo el archivo |
| `$field` | `$campo` | todo el archivo |
| `$topics` | `$totalTemas` | todo el archivo |
| `$topic` | `$tema` | todo el archivo |
| `$parents` | `$padres` | todo el archivo |
| `$parent` | `$padre` | todo el archivo |
| `$levels` | `$niveles` | todo el archivo |
| `$level` | `$nivel` | todo el archivo |
| `$walk` | `$recorrerNodo` | todo el archivo |
| `$children` | `$hijos` | todo el archivo |
| `$child` | `$hijo` | todo el archivo |
| `$related` | `$relacionados` | todo el archivo |
| `$target` | `$relacionado` | todo el archivo |
| `$key` | `$claveCache` | todo el archivo |
| `$item` | `$preguntaFrecuente` | todo el archivo |
| `$refs` | `$opciones` | todo el archivo |
| `$path` | `$nodosAnteriores` | `validarMenu()` |
| `$parents` | `$nodosVisitados` | `validarMenu()` |
| `$this->faq` | `$this->preguntasFrecuentesAsistente` | propiedad |
| `$this->path` | `$this->rutaMenu` | propiedad |

### `app/Modules/Asistente/Http/Middleware/LimitarMensajesAsistente.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$menu` | `$menuPreguntasAsistente` | todo el archivo |
| `$limiter` | `$nombreLimite` | todo el archivo |
| `$who` | `$quienEscribe` | todo el archivo |
| `$max` | `$limiteDiario` | todo el archivo |
| `$this->menu` | `$this->menuPreguntasAsistente` | propiedad |

### `app/Modules/Asistente/Http/Controllers/ChatAsistenteController.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$assistant` | `$responderMensajeAsistente` | todo el archivo |
| `$menu` | `$menuPreguntasAsistente` | todo el archivo |
| `$data` | `$datosValidados` | todo el archivo |
| `$node` | `$nodo` | todo el archivo |
| `$answer` | `$respuestaIA` | todo el archivo |

### `app/Support/RegistrarAuditoria.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$event` | `$nombreEvento` | todo el archivo |
| `$subjectType` | `$tipoSujeto` | todo el archivo |
| `$subjectId` | `$idSujeto` | todo el archivo |
| `$actorUserId` | `$idUsuarioActor` | todo el archivo |
| `$context` | `$contexto` | todo el archivo |
| `$unsafe` | `$clavesNoPermitidas` | todo el archivo |
| `$exists` | `$yaEstaAnotado` | todo el archivo |

### `app/Support/ComprobarTablasSispagos.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$problems` | `$faltantes` | todo el archivo |
| `$table` | `$tabla` | todo el archivo |
| `$columns` | `$columnas` | todo el archivo |
| `$column` | `$columna` | todo el archivo |

### `app/Http/Middleware/AgregarCabecerasSeguridad.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$headers` | `$cabeceras` | todo el archivo |
| `$extra` | `$origenesCulqi` | todo el archivo |
| `$policy` | `$politica` | todo el archivo |
| `$part` | `$regla` | todo el archivo |
| `$directive` | `$directiva` | todo el archivo |
| `$value` | `$valor` | todo el archivo |
| `$sources` | `$origenes` | todo el archivo |

### `app/Providers/AppServiceProvider.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$email` | `$correo` | todo el archivo |
| `$limits` | `$limites` | todo el archivo |
| `$who` | `$quienEscribe` | todo el archivo |
| `$name` | `$nombreLimite` | todo el archivo |
| `$attempts` | `$intentosPorMinuto` | todo el archivo |

### `routes/web.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$module` | `$modulo` | todo el archivo |

### `routes/console.php`

| Antes | Ahora | Dónde |
|---|---|---|
| `$missing` | `$faltantes` | todo el archivo |
| `$problem` | `$faltante` | todo el archivo |
| `$reconciler` | `$reconsultarPagosSinResolver` | todo el archivo |
| `$counts` | `$conteo` | todo el archivo |

## Clases, contratos y métodos por módulo

> Esta sección conserva los nombres anteriores. Sus propuestas ya no valen: los nombres vigentes de clases y funciones son los de las dos tablas de arriba.

Los nombres propuestos son equivalencias para aprobación, no renombres. Se incluyen las clases declaradas y los métodos públicos propios de los siete módulos solicitados, además del catálogo ya documentado. Los métodos especiales `__construct` y `__invoke` se conservan por convención de PHP/Laravel. Los métodos heredados del framework no son parte del inventario del proyecto.

| Módulo | Nombre actual | Nombre propuesto | Qué hace |
|---|---|---|---|
| Catalogo | `CatalogController` | `ControladorCatalogo` | Recibe las consultas HTTP del catálogo. |
| | `CatalogController::offices()` | `responderOficinasDelCatalogo` | Responde la solicitud HTTP con las oficinas que tienen catálogo disponible. |
| | `CatalogController::__invoke()` | `__invoke()` | Atiende la consulta de publicaciones por oficina. |
| | `CatalogService` | `ServicioCatalogo` | Arma referencias y publicaciones del catálogo. |
| | `CatalogReferences::pricingStatus()` / `CatalogService::pricingStatus()` | `consultarEstadoDePrecios` | Contrato y servicio que devuelven el estado de precios y la habilitación del checkout. |
| | `CatalogReferences::referencesFor()` / `CatalogService::referencesFor()` | `obtenerReferenciasDelCatalogo` | Contrato y servicio que buscan nombre e importe referencial para los conceptos solicitados. |
| | `CatalogService::offices()` | `listarOficinasDisponibles` | Lista las oficinas publicadas, usando caché. |
| | `CatalogService::forOffice()` | `listarPublicacionesDeOficina` | Devuelve las publicaciones de la oficina indicada con su precio y disponibilidad. |
| | `PricingPolicy::status()` | `calcularEstadoDePrecios` | Determina el estado de precios y si el checkout está habilitado. |
| | `CatalogImages::urlFor()` | `obtenerUrlDeImagenPorNombre` | Elige la URL de imagen según el nombre del concepto. |
| | `OrderQuoteService` / `OrderQuoter` | `ServicioCotizadorDePedidos` / `CotizadorDePedidos` | Servicio y rol de cotizador que calculan importes con precios consultados por el servidor. |
| | `OrderQuoter::line()` / `OrderQuoteService::line()` | `cotizarLinea` | Cotiza una publicación y cantidad; devuelve vacío si no hay importe válido. |
| | `OrderQuoter::lines()` / `OrderQuoteService::lines()` | `cotizarLineas` | Cotiza varias publicaciones por sus identificadores. |
| | `OrderQuoter::linesForItems()` / `OrderQuoteService::linesForItems()` | `cotizarConceptosLeidos` | Cotiza publicaciones cuyos datos ya fueron consultados. |
| | `CatalogItemLookup` / `CatalogItemLookupService` | `ConsultaDeDisponibilidad` / `ServicioDeDisponibilidad` | Rol y servicio que comprueban si un concepto de catálogo está disponible para pedir. |
| | `CatalogItemLookup::isAvailable()` / `CatalogItemLookupService::isAvailable()` | `comprobarDisponibilidadDelConcepto` | Contrato y servicio que verifican si el concepto se puede cotizar y agregar. |
| | `CatalogReferences` | `ReferenciasDelCatalogo` | Contrato para referencias y estado de precios. |
| | `PrepararCategoriasPosgrado` | Sin cambio | Nombre ya en español; prepara categorías del catálogo. |
| Sispagos | `PublishedCatalogQuery` | `ConsultaDePublicacionesDelCatalogo` | Lee oficinas, publicaciones y referencias del catálogo usando los maestros históricos en modo de solo lectura. |
| | `PublishedCatalogQuery::offices()` | `listarOficinasConCatalogo` | Obtiene las oficinas que tienen publicaciones disponibles. |
| | `PublishedCatalogQuery::forOffice()` | `listarPublicacionesDeUnaOficina` | Obtiene las publicaciones de una oficina, con el límite indicado. |
| | `PublishedCatalogQuery::referencesFor()` | `buscarReferenciasDePublicaciones` | Obtiene nombre e importe referencial para los identificadores solicitados. |
| | `PublishedCatalogQuery::quoteItems()` | `buscarPublicacionesParaCotizar` | Obtiene los datos de las publicaciones que se usarán para cotizar. |
| | `PosgradoOfficesQuery` | `ConsultaDeOficinasDePosgrado` | Consulta los identificadores de oficinas cuyo nombre corresponde a Posgrado/Postgrado. |
| | `PosgradoOfficesQuery::ids()` | `listarIdsDeOficinasDePosgrado` | Devuelve los identificadores de las oficinas cuyo nombre corresponde a Posgrado/Postgrado. |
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
| | `BuyerProfileService::isCheckoutReady()` | `comprobarPerfilListoParaPrecompra` | Comprueba si el perfil contiene dirección y teléfono requeridos para continuar al checkout. |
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
| | `CartController::create()` | `responderCreacionDeCarrito` | Crea el carrito y responde con sus datos de acceso inicial. |
| | `CartController::show()` | `responderConsultaDeCarrito` | Valida el acceso y responde con el carrito asociado a la solicitud. |
| | `CartController::add()` | `responderAgregadoAlCarrito` | Valida la solicitud, agrega o actualiza una línea y responde con el carrito. |
| | `CartController::remove()` | `responderRetiroDeLinea` | Retira del carrito la línea indicada y responde con el estado resultante. |
| | `OrderController` | `ControladorDePedidos` | Atiende la cotización, creación, consulta y modificación de pedidos. |
| | `OrderController::quote()` | `responderCotizacionDeCarrito` | Valida el carrito y responde con sus importes cotizados. |
| | `OrderController::store()` | `responderCreacionDePedido` | Crea un pedido a partir del carrito validado y devuelve el resultado. |
| | `OrderController::modify()` | `responderModificacionDePedido` | Solicita reemplazar el pedido pendiente por un carrito editable. |
| | `OrderController::index()` | `responderListadoDePedidos` | Valida la paginación y responde con los pedidos de la cuenta. |
| | `OrderController::show()` | `responderConsultaDePedido` | Consulta y responde con el pedido de la cuenta identificado por su código. |
| | `PrepurchaseController` | `ControladorDePrecompra` | Atiende la vinculación de carrito y el resumen previo a comprar. |
| | `PrepurchaseController::claim()` | `recibirVinculacionDeCarrito` | Recibe la solicitud autenticada para vincular el carrito temporal a la cuenta. |
| | `PrepurchaseController::summary()` | `resumirDatosDePrecompra` | Devuelve el estado del perfil, carrito y política de precios. |
| | `ActiveCartQuery::make()` | `construirConsultaDeCarritoActivo` | Construye una consulta que excluye carritos vencidos o inactivos. |
| | `CartService` | `ServicioDeCarrito` | Crea y administra carritos, sus líneas, acceso y vencimiento. |
| | `CartService::__construct()` | `__construct()` | Recibe los contratos para comprobar publicaciones y obtener referencias. |
| | `CartService::create()` | `crearCarrito` | Crea un carrito y devuelve sus datos de acceso. |
| | `CartService::find()` | `buscarCarritoPorTokenOCuenta` | Busca el carrito activo mediante su token o el identificador de cuenta. |
| | `CartService::claim()` | `asociarCarritoAnonimoConCuenta` | Vincula el carrito anónimo a la cuenta o combina sus líneas con el carrito activo. |
| | `CartService::expireDue()` | `caducarCarritosVencidos` | Marca como vencidos los carritos cuyo plazo terminó. |
| | `CartService::forBuyer()` | `buscarCarritoActivoDeCuenta` | Busca el carrito activo de la cuenta indicada. |
| | `CartService::add()` | `agregarConceptoAlCarrito` | Valida y añade una publicación, cantidad y cuenta opcional. |
| | `CartService::remove()` | `quitarLineaDelCarrito` | Elimina la línea identificada del carrito autorizado. |
| | `OrderService` | `ServicioDePedidos` | Cotiza, crea, consulta, modifica y vence pedidos. |
| | `OrderService::__construct()` | `__construct()` | Recibe los servicios y contratos para cotizar, validar y registrar operaciones. |
| | `OrderService::quote()` | `cotizarCarritoParaPedido` | Calcula importes del carrito desde referencias y tarifas consultadas. |
| | `OrderService::money()` | `formatearCentavosComoImporte` | Convierte centavos a una cadena de importe con dos decimales. |
| | `OrderService::create()` | `crearPedidoDesdeCarrito` | Crea un pedido con las líneas y datos del comprador actuales. |
| | `OrderService::modify()` | `recrearCarritoDePedidoPendiente` | Crea un carrito editable con las líneas del pedido pendiente y cancela el pedido original. |
| | `OrderService::show()` | `consultarPedidoPorCodigo` | Devuelve un pedido de la cuenta junto con sus líneas e historial. |
| | `OrderService::listing()` | `listarPedidosDeLaCuenta` | Devuelve una página de pedidos de la cuenta indicada. |
| | `OrderService::expireDue()` | `caducarPedidosVencidos` | Marca los pedidos que vencieron y pueden caducar según su estado de pago. |
| | `CatalogItemUnavailable` | `ConceptoDeCatalogoNoDisponible` | Excepción usada cuando una publicación no se puede agregar al carrito. |
| | `CatalogItemUnavailable::__construct()` | `__construct()` | Construye la excepción de publicación no disponible. |
| | `QuantityLimitExceeded` | `LimiteDeCantidadSuperado` | Excepción usada cuando la cantidad pedida excede el límite permitido. |
| | `QuantityLimitExceeded::__construct()` | `__construct()` | Construye la excepción del límite de cantidad. |
| Pagos | `PaymentGateway` | `ProveedorDePago` | Define el rol de un proveedor capaz de crear sesiones, consultar pagos y procesar avisos. |
| | `PaymentGateway::name()` | `obtenerIdentificadorDelProveedor` | Devuelve el identificador técnico del proveedor configurado. |
| | `PaymentGateway::createSession()` | `crearSesionDePago` | Solicita al proveedor una sesión para iniciar el pago. |
| | `PaymentGateway::queryStatus()` | `consultarPagoEnProveedor` | Consulta el estado del pago al proveedor servidor-servidor, no a la redirección del navegador. |
| | `PaymentGateway::parseNotification()` | `extraerReferenciaDeAviso` | Intenta obtener de la notificación una referencia que pueda procesarse. |
| | `EmbeddedCheckoutGateway` | `ProveedorDePagoIntegrado` | Identifica el rol de proveedor que prepara datos para un checkout integrado en la página. |
| | `EmbeddedCheckoutGateway::refreshSession()` | `prepararDatosDeSesionDePago` | Actualiza los datos de checkout asociados a una sesión existente. |
| | `EmbeddedCheckoutGateway::parseRawNotification()` | `extraerReferenciaDelAvisoOriginal` | Lee el cuerpo original y las cabeceras para extraer y validar la referencia recibida. |
| | `OrderPaymentStatus` | `EstadoDePagoDelPedido` | Define consultas para saber si hay evidencia de pago que afecte al pedido. |
| | `OrderPaymentStatus::blockedOrderIds()` | `listarPedidosBloqueadosPorPago` | Obtiene pedidos con registros de pago que impiden modificarlos. |
| | `OrderPaymentStatus::unresolvedOrderIds()` | `listarPedidosQueRequierenRevision` | Obtiene pedidos con intentos o transacciones no finales, además de pedidos con pago aplicado que tampoco deben caducar. |
| | `OrderPaymentStatus::canModify()` | `permiteModificarPorPago` | Indica si no hay registros de pago que bloqueen la modificación. |
| | `OrderPaymentStatus::hasUnresolvedPayment()` | `requiereRevisionDePago` | Comprueba si la evidencia de pago mantiene el pedido fuera de la caducidad automática. |
| | `OrderPaymentStatus::excludeOrdersWithUnresolvedPayments()` | `excluirPedidosQueRequierenRevision` | Filtra pedidos con intentos o transacciones no finales, o con pago aplicado, para evitar su caducidad. |
| | `PaymentSession` | `SesionDePago` | Agrupa la referencia del proveedor y los datos para presentar el checkout. |
| | `PaymentSession::__construct()` | `__construct()` | Recibe la referencia de sesión y los datos de checkout. |
| | `PaymentSessionRequest` | `SolicitudDeSesionDePago` | Agrupa los datos enviados al adaptador para solicitar una sesión. |
| | `PaymentSessionRequest::__construct()` | `__construct()` | Inicializa los datos de la solicitud de sesión de pago. |
| | `ProviderStatusResult` | `ResultadoDeConsultaDePago` | Representa el estado e información devueltos por el proveedor. |
| | `ProviderStatusResult::__construct()` | `__construct()` | Inicializa el resultado de estado del proveedor. |
| | `NotificationReference` | `ReferenciaDeNotificacionDePago` | Representa los identificadores extraídos de una notificación. |
| | `NotificationReference::__construct()` | `__construct()` | Inicializa los datos identificados en la notificación. |
| | `AttemptStatus` | `EstadoDelIntentoDePago` | Enumera los estados internos de un intento de pago. |
| | `AttemptStatus::isTerminal()` | `esEstadoFinalDelIntento` | Indica si el estado del intento es uno de los terminales conocidos. |
| | `AttemptStatus::terminalValues()` | `listarEstadosFinalesDelIntento` | Devuelve los valores de estado terminal definidos. |
| | `TransactionStatus` | `EstadoDeLaTransaccionDePago` | Enumera los estados internos de una transacción observada. |
| | `TransactionStatus::isPayable()` | `permiteAplicarTransaccion` | Indica si el estado permite aplicar el pago al pedido. |
| | `TransactionStatus::isTerminal()` | `esEstadoFinalDeTransaccion` | Indica si el estado de la transacción es terminal. |
| | `TransactionStatus::terminalValues()` | `listarEstadosFinalesDeTransaccion` | Devuelve los valores de estado terminal definidos. |
| | `IncidentKind` | `TipoDeIncidenciaDePago` | Enumera los tipos de incidencias de pago reconocidos. |
| | `PaymentGatewayUnavailable` | `ProveedorDePagoNoDisponible` | Excepción para señalar que el adaptador de pago no está disponible. |
| | `PaymentNotAllowed` | `PagoNoPermitido` | Excepción para una operación de pago no autorizada por su estado. |
| | `PaymentNotAllowed::__construct()` | `__construct()` | Recibe el motivo por el que la operación de pago no está permitida. |
| | `PaymentsDisabled` | `PagosDeshabilitados` | Excepción que informa que el inicio de pagos está deshabilitado. |
| Pagos | `PaymentAttemptController` | `ControladorDeIntentosDePago` | Atiende la solicitud HTTP de inicio de intento de pago. |
| | `PaymentAttemptController::store()` | `solicitarInicioDePago` | Valida la solicitud e inicia el intento para el pedido indicado. |
| | `PaymentNotificationController` | `ControladorDeNotificacionesDePago` | Recibe una notificación del adaptador de pago. |
| | `PaymentNotificationController::store()` | `procesarNotificacionDePago` | Procesa la notificación recibida y relaciona su referencia con el intento. |
| | `PaymentReceiptController` | `ControladorDeConstanciaDePago` | Presenta la constancia de un pedido que tiene un pago aplicado. |
| | `PaymentReceiptController::show()` | `mostrarConstanciaDePago` | Comprueba que el pedido esté pagado y tenga una aplicación registrada antes de mostrar la constancia. |
| | `ApplyVerifiedPaymentService` | `AplicadorDePagoVerificado` | Aplica una transacción previamente verificada al pedido o registra una incidencia. |
| | `ApplyVerifiedPaymentService::__construct()` | `__construct()` | Recibe el servicio de registro de auditoría. |
| | `ApplyVerifiedPaymentService::apply()` | `aplicarTransaccionVerificada` | Comprueba la verificación, el pedido, el importe y la moneda antes de aplicar el pago o registrar una incidencia. |
| | `ApplyVerifiedPaymentService::toCents()` | `convertirImporteACentavos` | Convierte un importe decimal en texto a una cantidad entera de centavos. |
| | `OrderPaymentGuard` | `BloqueoDePedidosPorPago` | Implementa las comprobaciones que bloquean cambios o caducidad ante evidencia de pago. |
| | `OrderPaymentGuard::blockedOrderIds()` | `listarPedidosBloqueadosPorPago` | Busca pedidos con intentos, transacciones o pagos aplicados que impiden cambios. |
| | `OrderPaymentGuard::unresolvedOrderIds()` | `listarPedidosQueRequierenRevision` | Busca pedidos con intentos o transacciones no finales, además de pagos aplicados. |
| | `OrderPaymentGuard::canModify()` | `permiteModificarPorPago` | Comprueba que no haya registros de pago asociados al pedido. |
| | `OrderPaymentGuard::hasUnresolvedPayment()` | `requiereRevisionDePago` | Comprueba si hay intentos o transacciones no finales, o un pago aplicado que requiere revisión antes de caducar. |
| | `OrderPaymentGuard::excludeOrdersWithUnresolvedPayments()` | `excluirPedidosQueRequierenRevision` | Excluye pedidos con evidencia de pago que impide su caducidad. |
| | `CulqiGateway` | `AdaptadorDePagoCulqi` | Prepara los datos de checkout y consulta los cargos mediante el servidor de Culqi. |
| | `CulqiGateway::name()` | `obtenerIdentificadorDelProveedor` | Devuelve el identificador técnico `culqi`. |
| | `CulqiGateway::createSession()` | `prepararDatosDeCheckout` | Entrega al navegador la llave pública, el monto y la ruta para crear el cargo; no crea una sesión de pago en Culqi. |
| | `CulqiGateway::queryStatus()` | `consultarPagoEnProveedor` | Consulta el cargo a Culqi desde el servidor. |
| | `CulqiGateway::parseNotification()` | `ignorarAvisoNoVerificado` | No usa el aviso para confirmar el pago; la verificación se realiza desde el servidor. |
| | `UnavailablePaymentGateway` | `AdaptadorDePagoNoDisponible` | Implementa el contrato con respuestas de proveedor no disponible. |
| | `UnavailablePaymentGateway::name()` | `obtenerIdentificadorDelProveedor` | Devuelve el identificador técnico `unavailable`. |
| | `UnavailablePaymentGateway::createSession()` | `crearSesionDePago` | Lanza una excepción porque no hay proveedor configurado para crear una sesión. |
| | `UnavailablePaymentGateway::queryStatus()` | `consultarPagoEnProveedor` | Lanza una excepción porque no hay proveedor configurado para consultar el pago. |
| | `UnavailablePaymentGateway::parseNotification()` | `extraerReferenciaDeAviso` | Devuelve `null` porque este adaptador no procesa notificaciones. |
| | `StartPaymentAttemptService` | `IniciadorDeIntentosDePago` | Registra un intento y solicita la sesión al adaptador configurado. |
| | `StartPaymentAttemptService::__construct()` | `__construct()` | Recibe el contrato del proveedor de pago configurado. |
| | `StartPaymentAttemptService::start()` | `iniciarIntentoDePago` | Crea o reutiliza un intento y prepara los datos de checkout. |
| | `VerifyPaymentService` | `VerificadorDePagos` | Consulta al proveedor y registra el resultado con controles de concurrencia. |
| | `VerifyPaymentService::__construct()` | `__construct()` | Recibe el adaptador de pago y los servicios de aplicación necesarios. |
| | `VerifyPaymentService::verify()` | `verificarPagoEnProveedor` | Consulta al proveedor y registra el estado observado del intento. |
| | `ReconcilePaymentAttemptsService` | `RevisorDeIntentosPendientes` | Selecciona intentos antiguos y delega su verificación al servicio correspondiente. |
| | `ReconcilePaymentAttemptsService::__construct()` | `__construct()` | Recibe el servicio que verifica cada intento. |
| | `ReconcilePaymentAttemptsService::run()` | `verificarIntentosPendientes` | Reconsulta intentos antiguos iniciados, pendientes o inciertos y cuenta los resultados obtenidos. |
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
| | `AssistantController::faq()` | `responderPreguntasFrecuentes` | Responde la solicitud HTTP con las preguntas frecuentes disponibles. |
| | `AssistantThrottle` | `LimitadorDeFrecuenciaDelAsistente` | Aplica el límite de solicitudes y las reglas de frecuencia al asistente. |
| | `AssistantThrottle::__construct()` | `__construct()` | Recibe el servicio que carga las preguntas frecuentes. |
| | `AssistantThrottle::handle()` | `limitarFrecuenciaDeMensajes` | Comprueba el límite y continúa o rechaza la solicitud HTTP. |
| | `AssistantProvider` | `ProveedorDelAsistente` | Define el rol que genera una respuesta a partir del mensaje recibido. |
| | `AssistantProvider::generate()` | `generarRespuestaDelAsistente` | Define cómo generar una respuesta a partir del mensaje recibido. |
| | `AssistantUnavailable` | `AsistenteNoDisponible` | Excepción que representa una indisponibilidad del proveedor conversacional. |
| | `AssistantService` | `ServicioDeConversacionDelAsistente` | Coordina la respuesta a través del proveedor configurado. |
| | `AssistantService::__construct()` | `__construct()` | Recibe el contrato del proveedor conversacional. |
| | `AssistantService::reply()` | `responderConsultaDelUsuario` | Envía el mensaje al proveedor y devuelve la respuesta. |
| | `AgentAssistantProvider` | `AdaptadorLaravelDelAgenteAsistente` | Conecta Laravel con el agente FastAPI y conserva el proveedor anterior como respaldo. |
| | `AgentAssistantProvider::__construct()` | `__construct()` | Recibe el proveedor Gemini heredado para compatibilidad. |
| | `AgentAssistantProvider::generate()` | `generarRespuestaDelAsistente` | Genera la respuesta usando el agente configurado o el proveedor anterior como respaldo. |
| | `GeminiAssistantProvider` | `ProveedorGeminiDelAsistente` | Genera respuestas con Gemini y sus modelos de respaldo configurados. |
| | `GeminiAssistantProvider::__construct()` | `__construct()` | Inicializa la configuración del proveedor Gemini. |
| | `GeminiAssistantProvider::generate()` | `generarRespuestaDelAsistente` | Solicita a Gemini una respuesta para el mensaje recibido. |
| | `AssistantFaq` | `PreguntasFrecuentesDelAsistente` | Lee y prepara las preguntas y respuestas frecuentes desde el archivo de guía. |
| | `AssistantFaq::__construct()` | `__construct()` | Recibe opcionalmente la ubicación del archivo de preguntas frecuentes. |
| | `AssistantFaq::list()` | `listarPreguntasFrecuentes` | Devuelve las preguntas disponibles sin sus respuestas completas. |
| | `AssistantFaq::answer()` | `obtenerRespuestaFrecuente` | Devuelve la respuesta correspondiente al identificador recibido, si existe. |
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
| | `AssistantAgent::reply()` | `responderMensajeDelUsuario` | Consulta las herramientas disponibles y solicita al modelo una respuesta al mensaje. |
| | `_ModelUnavailable` (Python) | `ModeloSinRespuestaUtilizable` | Excepción interna cuando un modelo no produce una respuesta aprovechable. |
| | `OpenAICompatibleProvider` (Python) | `ProveedorCompatibleConOpenAI` | Consulta un servidor de modelos compatible y ejecuta herramientas MCP permitidas. |
| | `OpenAICompatibleProvider::__init__()` | `__init__()` | Carga URL, modelos, límites, transporte y configuración TLS. |
| | `OpenAICompatibleProvider::is_configured()` | `comprobarConfiguracionDelProveedor` | Comprueba que haya URL base y al menos un modelo configurado. |
| | `OpenAICompatibleProvider::generate()` | `generarRespuestaConProveedor` | Solicita respuesta al proveedor y atiende llamadas a herramientas de lectura. |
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

## Nombres ajustados en esta revisión

- `PaymentGateway` → `ProveedorDePago` y `OrderPaymentStatus` → `EstadoDePagoDelPedido`: nombran el rol de la interfaz, no “Contrato”.
- `queryStatus()` → `consultarPagoEnProveedor` y `blockedOrderIds()` → `listarPedidosBloqueadosPorPago`: dicen la operación y eliminan nombres extensos o vagos.
- Unifiqué los nombres de métodos compartidos entre interfaces e implementaciones; por ejemplo, `consultarPagoEnProveedor` y `permiteModificarPorPago`.
- Diferencié los manejadores HTTP, como `responderCreacionDeCarrito`, de la operación interna `crearCarrito`, para no repetir nombres entre controlador y servicio.
- `ReconcilePaymentAttemptsService::run()` → `verificarIntentosPendientes`: reconsulta intentos pendientes y registra resultados sin confiar en avisos no verificados.
