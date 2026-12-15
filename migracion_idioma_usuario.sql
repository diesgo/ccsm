-- Ejecutar una vez en la base de datos de una instalación existente antes del despliegue.
-- Las instalaciones nuevas usan schema_produccion.sql y no necesitan esta migración.
-- Cada cuenta existente empieza en español hasta que cambie su preferencia.
ALTER TABLE users ADD COLUMN idioma VARCHAR(5) NOT NULL DEFAULT 'es';
