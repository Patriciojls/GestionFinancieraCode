-- Ejecutar UNA sola vez en bases de datos que ya existen (phpMyAdmin > pestaña SQL).
-- Agrega la columna "nombre" a la tabla DEUDA para poder identificar cada deuda.
-- Si creas la base desde cero con databasegfi.sql, NO hace falta ejecutarlo.
USE gfi_db;
ALTER TABLE DEUDA ADD COLUMN nombre VARCHAR(100) NOT NULL DEFAULT '' AFTER id_usuario;
