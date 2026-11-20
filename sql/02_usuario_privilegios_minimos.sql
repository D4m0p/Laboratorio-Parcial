-- =====================================================================
-- Usuario de la aplicación con PRIVILEGIOS MÍNIMOS (no se usa root)
-- La aplicación solo necesita leer e insertar datos:
--   usuarios -> SELECT, INSERT (registro y login)
--   accesos  -> INSERT, SELECT (bitácora)
-- No tiene UPDATE, DELETE, DROP, CREATE, ALTER ni GRANT.
-- Ejecutar con un administrador:  sudo mysql < sql/02_usuario_privilegios_minimos.sql
-- =====================================================================

CREATE USER IF NOT EXISTS 'app_2fa'@'localhost' IDENTIFIED BY 'Parcial2FA#2026';

GRANT SELECT, INSERT ON parcial_2fa.usuarios TO 'app_2fa'@'localhost';
GRANT SELECT, INSERT ON parcial_2fa.accesos  TO 'app_2fa'@'localhost';

FLUSH PRIVILEGES;

-- Comando que permite ver los privilegios concedidos:
SHOW GRANTS FOR 'app_2fa'@'localhost';
