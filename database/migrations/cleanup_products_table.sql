-- ================================================
-- SCRIPT DE LIMPIEZA DE TABLA PRODUCTS
-- ================================================
-- Ejecutar SOLO después de verificar que la migración
-- a la tabla inventory funcionó correctamente
-- ================================================

-- PASO 1: Verificar que todos los productos tienen registro en inventory
SELECT 'Verificación de datos' as paso;
SELECT 
    COUNT(DISTINCT p.idProducto) as total_productos,
    COUNT(DISTINCT i.product_id) as productos_en_inventory,
    COUNT(DISTINCT p.idProducto) - COUNT(DISTINCT i.product_id) as diferencia
FROM products p
LEFT JOIN inventory i ON p.idProducto = i.product_id;

-- Si diferencia = 0, continuar con PASO 2
-- Si diferencia > 0, NO CONTINUAR, hay productos sin inventory

-- ================================================
-- PASO 2: Eliminar columnas obsoletas de products
-- ================================================

-- IMPORTANTE: Hacer backup antes de ejecutar
-- mysqldump -u usuario -p nombre_db products > products_backup.sql

-- Eliminar columnas relacionadas con stock
ALTER TABLE products 
DROP COLUMN IF EXISTS current_stock,
DROP COLUMN IF EXISTS stockPaquete,
DROP COLUMN IF EXISTS stockUnid,
DROP COLUMN IF EXISTS stockTotal;

-- ================================================
-- PASO 3: Verificar estructura final
-- ================================================
DESCRIBE products;

-- La tabla products debe quedar solo con:
-- - idProducto
-- - codProduct
-- - nombre
-- - descripcion
-- - presentacion
-- - precioUnitario
-- - precioMayorista
-- - urlImage
-- - created_at
-- - updated_at

-- ================================================
-- ROLLBACK en caso de problemas
-- ================================================
-- Si algo sale mal, restaurar desde backup:
-- mysql -u usuario -p nombre_db < products_backup.sql
