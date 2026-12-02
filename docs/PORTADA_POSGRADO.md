# Portada de Posgrado

La portada actual se renderiza desde `resources/views/paginas/inicio.blade.php`. Incluye un carrusel de cinco diapositivas, búsqueda y tarjetas destacadas que cargan el catálogo publicado. La ilustración del hero se construye con HTML, SVG y CSS; no usa la fotografía panorámica/WebP descrita en versiones anteriores.

La página también enlaza al catálogo independiente `/tienda/catalogo`, registro, carrito y pedidos. Que la portada muestre esos pasos no significa que el cobro esté habilitado.

El carrusel avanza cada siete segundos y dispone de flechas, selección directa, pausa y gesto táctil. Se pausa con foco, hover o movimiento reducido. Con JavaScript deshabilitado queda visible la primera diapositiva.

Las suites frontend declaran 22 casos en `tests/frontend/market-pages.cjs` y 6 en `tests/frontend/orders.cjs`. La automatización de navegador está en `tests/browser/storefront.mjs`; los resultados deben consultarse en CI y no se deducen de este documento.
