-- ============================================================
-- Base de datos: Estudio de Uñas - Sistema de Administración
-- Motor: MySQL / MariaDB (compatible con XAMPP)
-- ============================================================

CREATE DATABASE IF NOT EXISTS unas_studio
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE unas_studio;

-- ------------------------------------------------------------
-- Tabla: usuarios (acceso al sistema)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre_usuario VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  nombre_completo VARCHAR(100) NOT NULL,
  rol ENUM('administrador') NOT NULL DEFAULT 'administrador',
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Usuario por defecto -> usuario: admin / contraseña: admin123
-- (cambiar la contraseña después del primer ingreso)
INSERT INTO usuarios (nombre_usuario, password_hash, nombre_completo, rol)
VALUES ('admin', '$2y$10$Uk0/ZIrHuz2Nu18YicQeEuKdIFliIpHCDvs.NAqai2UNWuflGeT9i', 'Administrador', 'administrador')
ON DUPLICATE KEY UPDATE nombre_usuario = nombre_usuario;
-- Nota: el hash de arriba corresponde a "admin123" generado con password_hash() de PHP.

-- ------------------------------------------------------------
-- Tabla: trabajadoras (las 3 manicuristas, con color identificador)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS trabajadoras (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  color_hex VARCHAR(7) NOT NULL DEFAULT '#C9A24B',
  activa TINYINT(1) NOT NULL DEFAULT 1,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO trabajadoras (nombre, color_hex) VALUES
  ('Trabajadora 1', '#C9A24B'),
  ('Trabajadora 2', '#7A1F3D'),
  ('Trabajadora 3', '#45636B');

-- ------------------------------------------------------------
-- Tabla: ventas (servicios prestados, con reparto automático)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ventas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fecha DATE NOT NULL,
  trabajadora_id INT NOT NULL,
  servicio VARCHAR(120) NOT NULL,
  precio_total DECIMAL(10,2) NOT NULL,
  porcentaje_negocio DECIMAL(5,2) NOT NULL DEFAULT 30.00,
  comision_negocio DECIMAL(10,2) NOT NULL,
  comision_trabajadora DECIMAL(10,2) NOT NULL,
  observaciones VARCHAR(255) NULL,
  usuario_id INT NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (trabajadora_id) REFERENCES trabajadoras(id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla: egresos (compras diarias de insumos)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS egresos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fecha DATE NOT NULL,
  descripcion VARCHAR(150) NOT NULL,
  valor DECIMAL(10,2) NOT NULL,
  observaciones VARCHAR(255) NULL,
  usuario_id INT NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla: costos_fijos (gastos mensuales: arriendo, luz, etc.)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS costos_fijos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  mes TINYINT NOT NULL,
  anio SMALLINT NOT NULL,
  concepto VARCHAR(120) NOT NULL,
  valor DECIMAL(10,2) NOT NULL,
  observaciones VARCHAR(255) NULL,
  usuario_id INT NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;
