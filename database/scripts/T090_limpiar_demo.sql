BEGIN;

-- SELECT de comprobación ANTES
SELECT '--- ANTES ---' AS etapa;
SELECT 'Conceptos catalogo con slug pago-demo-oti:' AS info;
SELECT COUNT(*) AS total_registros FROM tienda_conceptos_catalogo WHERE slug = 'pago-demo-oti';
SELECT * FROM tienda_conceptos_catalogo WHERE slug = 'pago-demo-oti';
SELECT 'Configuracion oficina con slug posgrado-demo-oti:' AS info;
SELECT COUNT(*) AS total_registros FROM tienda_configuracion_oficinas WHERE slug = 'posgrado-demo-oti';
SELECT * FROM tienda_configuracion_oficinas WHERE slug = 'posgrado-demo-oti';

-- Operaciones idempotentes dentro de la transacción
DELETE FROM tienda_conceptos_catalogo WHERE slug = 'pago-demo-oti';

UPDATE tienda_configuracion_oficinas SET slug = 'posgrado' WHERE slug = 'posgrado-demo-oti';

-- SELECT de comprobación DESPUÉS
SELECT '--- DESPUÉS ---' AS etapa;
SELECT 'Conceptos catalogo con slug pago-demo-oti:' AS info;
SELECT COUNT(*) AS total_registros FROM tienda_conceptos_catalogo WHERE slug = 'pago-demo-oti';
SELECT 'Configuracion oficina con slug posgrado:' AS info;
SELECT COUNT(*) AS total_registros FROM tienda_configuracion_oficinas WHERE slug = 'posgrado';
SELECT * FROM tienda_configuracion_oficinas WHERE slug = 'posgrado';

COMMIT;