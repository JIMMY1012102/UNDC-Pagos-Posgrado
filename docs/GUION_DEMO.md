# Guion de demostración (5 minutos)

Demo con **datos ficticios**. Preparación local (no en Oracle ni en bases institucionales): `php artisan db:seed` en entorno `local` ejecuta `DemoSeeder`, que es idempotente. Crea el comprador `comprador.demo@example.test` y publica hasta dos conceptos `DEMO-*` si ya existen en la base de desarrollo. Nunca escribe en `tm_*`.

| Min | Paso | Pantalla | Qué decir |
|---|---|---|---|
| 0:00 | Portada | `/` | «Es la ventanilla en línea de Posgrado: el estudiante encuentra su trámite sin ir a la oficina.» |
| 0:40 | Catálogo | `/tienda/catalogo` | «Los conceptos y sus importes salen de SISPAGOS; el navegador nunca define el precio. Estos son ficticios, marcados DEMO.» |
| 1:20 | Carrito | `/tienda/carrito` | «Se puede armar el carrito sin cuenta; al identificarse, el carrito se vincula al comprador una sola vez.» |
| 2:00 | Registro / acceso | `/tienda/registro`, `/tienda/login` | «Cuenta propia con contraseña segura y límite de intentos. Google queda desactivado hasta que OTI lo apruebe.» |
| 2:40 | Pedido pendiente | `/tienda/mis-pedidos` | «Al confirmar se genera un pedido con código, importes calculados en el servidor y vencimiento de 24 horas. Queda pendiente de pago.» |
| 3:30 | Asistente | Asistente de la tienda | «El asistente orienta sobre trámites y requisitos; no toma decisiones de pago.» |
| 4:10 | Pruebas verdes | Terminal: `php artisan test` | «Cientos de pruebas automáticas cubren precios, propietarios, pedidos y la verificación de pagos con un simulador.» |
| 4:40 | Cierre | — | «El siguiente paso es integrar Pay-me con HTTPS y los datos oficiales de Tesorería.» |

## Qué NO mostrar ni decir

- No mostrar ni prometer **pagos reales**: `PAYME_ENABLED=false`; no hay pasarela conectada.
- No presentar los conceptos DEMO como tarifas oficiales.
- No usar datos personales reales ni cuentas institucionales en la demo.
- No abrir `.env`, credenciales ni la consola del servidor Oracle.
- No ejecutar migraciones ni seeders contra la base compartida durante la demo.
