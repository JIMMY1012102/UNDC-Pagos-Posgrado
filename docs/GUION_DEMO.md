# Guion de demostración (5 minutos)

La demo de revisión se realiza en el servidor de la universidad (pre-producción), con catálogo oficial validado por OTI/Tesorería. **No mostrar datos DEMO allí.** El dueño despliega con Dokploy; detalles por confirmar con OTI. `DemoSeeder` solo está permitido en local, con datos ficticios, y nunca escribe en `tm_*`.

| Min | Paso | Pantalla | Qué decir |
|---|---|---|---|
| 0:00 | Portada | `/` | «Es la ventanilla en línea de Posgrado: el estudiante encuentra su trámite sin ir a la oficina.» |
| 0:40 | Catálogo | `/tienda/catalogo` | «Los conceptos y sus importes salen de SISPAGOS; el navegador nunca define el precio. Estos datos provienen del catálogo oficial validado.» |
| 1:20 | Carrito | `/tienda/carrito` | «Se puede armar el carrito sin cuenta; al identificarse, el carrito se vincula al comprador una sola vez.» |
| 2:00 | Registro / acceso | `/tienda/registro`, `/tienda/login` | «Cuenta propia con contraseña segura y límite de intentos. Google queda desactivado hasta que OTI lo apruebe.» |
| 2:40 | Pedido pendiente | `/tienda/mis-pedidos` | «Al confirmar se genera un pedido con código, importes calculados en el servidor y vencimiento de 24 horas. Queda pendiente de pago.» |
| 3:30 | Asistente | Asistente de la tienda | «El asistente orienta sobre trámites y requisitos; no toma decisiones de pago.» |
| 4:10 | Estado de validación | Resumen de resultados comprobados | «La CI valida los casos cubiertos; esto no acredita un flujo de cobro real.» |
| 4:40 | Cierre | — | «El pago con tarjeta y Yape usa Culqi; Tesorería aún debe validar sus procesos institucionales.» |

## Qué NO mostrar ni decir

- No realizar cobros reales durante la demo. Si se muestra el formulario, usar únicamente el entorno y las llaves de prueba autorizadas de Culqi.
- No mostrar registros o conceptos DEMO en el servidor de pre-producción.
- No usar datos personales reales ni cuentas institucionales en la demo.
- No abrir `.env`, credenciales ni consola administrativa del servidor.
- No ejecutar migraciones ni seeders contra la base compartida durante la demo.

## Asistente

Abrir OTIA (botón de la mascota) y pulsar las preguntas sugeridas. Las respuestas las genera el proveedor configurado a partir del catálogo; el texto exacto puede variar.

| Pregunta de ejemplo | Qué debe responder |
|---|---|
| «¿Cuánto cuesta la inscripción al proyecto de tesis?» | El concepto del catálogo, su código y el importe publicado; invitar a agregarlo al carrito. |
| «¿Qué pagos necesito para matricularme en la maestría?» | Los conceptos de la categoría Matrícula y pensiones de maestría con sus importes; aclarar que el pago no reemplaza el trámite académico. |
| «¿Cómo obtengo mi constancia de pago?» | Que la constancia aparece cuando el servidor confirma el cargo con Culqi y se consulta desde Mis pedidos. |

Si el asistente no responde (sin clave del proveedor configurada), muestra un mensaje amable de servicio no disponible: decirlo y continuar con la demo.
