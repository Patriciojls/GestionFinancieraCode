-- Ejecutar UNA sola vez en bases de datos que ya existen (phpMyAdmin > pestaña SQL).
-- 1) Agrega la columna "metodo_pago" a SUSCRIPCION.
-- 2) Crea los planes Básico y Premium si el catálogo MEMBRESIA está vacío.
-- Si creas la base desde cero con databasegfi.sql, NO hace falta ejecutarlo.
SET NAMES utf8mb4;
USE gfi_db;
ALTER TABLE SUSCRIPCION ADD COLUMN metodo_pago VARCHAR(30) NOT NULL DEFAULT 'Tarjeta' AFTER estado_pago;
INSERT INTO MEMBRESIA (nombre_plan, precio_mensual, duracion_meses, caracteristicas)
SELECT 'Básico', 99.00, 1, 'Control de ingresos, egresos, deudas y metas.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM MEMBRESIA);
INSERT INTO MEMBRESIA (nombre_plan, precio_mensual, duracion_meses, caracteristicas)
SELECT 'Premium', 249.00, 1, 'Todo el plan Básico más reportes y soporte prioritario.' FROM DUAL WHERE (SELECT COUNT(*) FROM MEMBRESIA) = 1;
