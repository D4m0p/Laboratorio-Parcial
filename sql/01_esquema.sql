-- =====================================================================
-- Parcial Práctico 2FA - Esquema de la base de datos
-- Ejecutar con un usuario administrador (solo para la instalación):
--   sudo mysql < sql/01_esquema.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS parcial_2fa
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE parcial_2fa;

-- Tabla 1: usuarios registrados
CREATE TABLE IF NOT EXISTS usuarios (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre        VARCHAR(80)  NOT NULL,
  apellido      VARCHAR(80)  NOT NULL,
  usuario       VARCHAR(30)  NOT NULL,
  correo        VARCHAR(120) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  secreto_2fa   VARCHAR(64)  NOT NULL,
  creado_en     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_usuarios_usuario UNIQUE (usuario),
  CONSTRAINT uq_usuarios_correo  UNIQUE (correo)
) ENGINE=InnoDB;

-- Tabla 2: bitácora de accesos (registro, login, verificación 2FA, salida)
CREATE TABLE IF NOT EXISTS accesos (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  evento     ENUM('REGISTRO','LOGIN_OK','LOGIN_FALLIDO','2FA_OK','2FA_FALLIDO','SALIDA') NOT NULL,
  ip         VARCHAR(45)  NOT NULL,
  fecha      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_accesos_usuario FOREIGN KEY (usuario_id)
    REFERENCES usuarios(id) ON DELETE CASCADE,
  INDEX idx_accesos_usuario (usuario_id)
) ENGINE=InnoDB;
