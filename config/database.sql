-- =====================================================================
-- ALESSIA_NIC — Esquema de Base de Datos
-- Motor: MySQL 8.x / MariaDB 10.x
-- Charset: utf8mb4 (soporte completo de acentos y símbolos)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS alessia_nic
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE alessia_nic;

-- ---------------------------------------------------------------------
-- Tabla: usuarios_admin
-- Usuarios con acceso al panel /admin (Ledger)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios_admin (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    nombre_completo VARCHAR(120) NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    ultimo_acceso DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Tabla: categorias
-- Categorías del catálogo de ropa
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categorias (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Tabla: productos
-- Catálogo de productos con datos de costo/venta para el Ledger
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS productos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    categoria_id INT UNSIGNED NULL,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT NULL,
    precio_venta DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    costo_compra DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    stock INT NOT NULL DEFAULT 0,
    imagen_url VARCHAR(255) NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_productos_categoria
        FOREIGN KEY (categoria_id) REFERENCES categorias(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Índices de apoyo para consultas frecuentes del dashboard
-- ---------------------------------------------------------------------
CREATE INDEX idx_productos_categoria ON productos (categoria_id);
CREATE INDEX idx_productos_activo ON productos (activo);

-- ---------------------------------------------------------------------
-- Categorías semilla (opcional, no bloqueante)
-- ---------------------------------------------------------------------
INSERT INTO categorias (nombre) VALUES
    ('Vestidos'),
    ('Blusas'),
    ('Pantalones'),
    ('Accesorios')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre);

-- NOTA DE SEGURIDAD:
-- El usuario administrador inicial NO se inserta aquí con un hash fijo.
-- Ejecuta una sola vez el script /config/crear_admin.php (incluido en este
-- proyecto) para crear el primer usuario con password_hash() real de PHP.
-- Después de usarlo, elimínalo o restringe su acceso.
