# Flujo de acceso y registro único — tienda UNDC

## Referencia funcional y alcance

El prototipo observado en SanMarket permite autenticar con una cuenta Google personal o institucional y **solicitar los datos personales solamente la primera vez**. Esta decisión se adopta como comportamiento objetivo de la tienda UNDC. No equivale a autorización institucional de precios, condiciones de pago ni acceso de funcionarios.

### Recorrido objetivo

1. El visitante navega el catálogo de Posgrado sin cuenta e incorpora conceptos al carrito anónimo.
2. Al continuar sin sesión, el comprador puede iniciar sesión o crear una cuenta local; Google se ofrece solo tras configurar credenciales oficiales de OTI.
3. Después del callback, la sesión consulta `GET /api/v1/acceso/estado`.
4. Si `profile_complete=false`, la interfaz muestra una sola vez el formulario con nombres, apellidos, tipo/número de documento y contacto; guarda mediante `PUT /api/v1/acceso/perfil`.
5. Si `profile_complete=true`, **no vuelve a pedir el registro** y continúa al carrito. El usuario puede editar sus datos cuando lo desee, sin crear otra ficha.
6. El registro de datos no certifica identidad real ni condición académica; la validación del beneficiario, importe y requisitos siguen pendientes.
7. El catálogo, las cuentas y los pedidos pendientes están implementados; el cobro y la validación académica siguen pendientes de aprobación institucional.

## Contrato de backend implementado

- `GET /api/v1/acceso/estado` requiere sesión autenticada, devuelve `authenticated=true`, `profile_complete`, `next_step` (`complete_profile` o `tienda`) y `profile` del usuario autenticado.
- `PUT /api/v1/acceso/perfil` crea o actualiza una única fila para `user_id` en `tienda_perfiles_compradores`.
- Se considera completo al contar con nombres, apellidos, tipo y número documental no vacíos. Correo de contacto y teléfono se almacenan cuando se suministran, pero no se usan como barrera porque no se definió obligatoriedad con Posgrado.
- El callback Google redirige al perfil si faltan datos o al carrito si el perfil ya está completo. Las vistas de registro, login y perfil están implementadas.
- El frontend debe consumir el estado JSON y decidir qué pantalla mostrar, evitando depender únicamente del parámetro URL.

## Límite de implementación

El frontend ya vincula el carrito anónimo a la cuenta mediante un token de un solo uso; las vistas de registro y perfil también están implementadas. Esto no habilita el pago real ni la emisión de comprobantes. La validación académica y la conciliación con Tesorería siguen pendientes.

## Seguridad

No se aceptan `user_id` ni roles/privilegios desde JSON. Spatie conserva denegación por defecto para roles administrativos. Google OAuth no permite autovinculación por correo ni habilita perfiles de personal de Tesorería. Las credenciales oficiales siguen ausentes, `GOOGLE_LOGIN_ENABLED=false`, y ningún cambio fue desplegado en entornos institucionales.

## Verificación

`tests/Feature/Modules/BuyerOnboardingFlowTest.php` cubre primer registro, persistencia en nueva sesión, registros incompletos, usuarios separados y acceso anónimo.
