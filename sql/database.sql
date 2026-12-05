-- ============================================================
-- Base de datos: tecnostock_db
-- Caso 1: Sistema de inventario para TecnoStock
-- ============================================================

CREATE DATABASE IF NOT EXISTS tecnostock_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE tecnostock_db;

-- ------------------------------------------------------------
-- Tabla: usuarios
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    correo VARCHAR(120) NOT NULL UNIQUE,
    clave VARCHAR(255) NOT NULL,
    estado TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = Activo, 0 = Inactivo',
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla: categorias
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categorias (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL UNIQUE,
    descripcion VARCHAR(255) NULL,
    estado TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = Activa, 0 = Inactiva'
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla: productos
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS productos (
    id_producto INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(40) NOT NULL UNIQUE,
    nombre VARCHAR(120) NOT NULL,
    descripcion TEXT NULL,
    precio DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    stock_actual INT NOT NULL DEFAULT 0,
    stock_minimo INT NOT NULL DEFAULT 0,
    estado TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = Activo, 0 = Desactivado',
    id_categoria INT NOT NULL,
    CONSTRAINT fk_producto_categoria
        FOREIGN KEY (id_categoria) REFERENCES categorias(id_categoria)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT chk_precio_no_negativo CHECK (precio >= 0),
    CONSTRAINT chk_stock_actual_no_negativo CHECK (stock_actual >= 0),
    CONSTRAINT chk_stock_minimo_no_negativo CHECK (stock_minimo >= 0)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla: movimientos
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS movimientos (
    id_movimiento INT AUTO_INCREMENT PRIMARY KEY,
    fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tipo ENUM('entrada', 'salida') NOT NULL,
    cantidad INT NOT NULL,
    observacion VARCHAR(255) NULL,
    id_producto INT NOT NULL,
    id_usuario INT NOT NULL,
    CONSTRAINT fk_movimiento_producto
        FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_movimiento_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT chk_cantidad_positiva CHECK (cantidad > 0)
) ENGINE=InnoDB;

-- ============================================================
-- Datos iniciales de prueba (Seed)
-- ============================================================

-- Usuario administrador por defecto
-- Correo: admin@tecnostock.cl
-- Clave:  password
INSERT INTO usuarios (nombre, correo, clave, estado) VALUES
('Encargado TecnoStock', 'admin@tecnostock.cl', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1);

-- Categorías iniciales
INSERT INTO categorias (nombre, descripcion, estado) VALUES
('Cables y Adaptadores', 'Cables USB-C, HDMI, cargadores y adaptadores de video', 1),
('Audio y Audífonos', 'Audífonos inalámbricos, parlantes Bluetooth y micrófonos', 1),
('Periféricos', 'Teclados, mouse, soportes para laptop y webcams', 1),
('Almacenamiento', 'Pendrives, tarjetas microSD y discos externos', 1);

-- Productos iniciales (incluye productos con stock normal y stock bajo para pruebas)
INSERT INTO productos (codigo, nombre, descripcion, precio, stock_actual, stock_minimo, estado, id_categoria) VALUES
('TEC-001', 'Cable USB-C a USB-C 2m', 'Cable trenzado de carga rápida 100W', 8990.00, 25, 10, 1, 1),
('TEC-002', 'Adaptador HDMI a USB-C', 'Adaptador 4K 60Hz compatible con laptops y tablets', 14990.00, 4, 8, 1, 1),
('TEC-003', 'Audífonos Bluetooth TWS', 'Audífonos inalámbricos con estuche de carga', 24990.00, 15, 5, 1, 2),
('TEC-004', 'Mouse Ergonómico Inalámbrico', 'Mouse óptico silencioso 2.4GHz', 12990.00, 3, 6, 1, 3),
('TEC-005', 'Pendrive 64GB USB 3.2', 'Memoria flash metálica de alta velocidad', 9990.00, 30, 10, 1, 4),
('TEC-006', 'Cable Micro-USB 1m (Descontinuado)', 'Modelo antiguo reemplazado por USB-C', 3990.00, 0, 5, 0, 1);

-- Movimientos iniciales de ejemplo
INSERT INTO movimientos (fecha_hora, tipo, cantidad, observacion, id_producto, id_usuario) VALUES
(NOW(), 'entrada', 30, 'Stock inicial de apertura', 1, 1),
(NOW(), 'salida', 5, 'Venta en mostrador', 1, 1),
(NOW(), 'entrada', 10, 'Reposición proveedor', 2, 1),
(NOW(), 'salida', 6, 'Pedido corporativo', 2, 1);
