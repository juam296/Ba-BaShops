CREATE DATABASE IF NOT EXISTS `babashops`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `babashops`;

-- 1. ROLES
CREATE TABLE IF NOT EXISTS `roles` (
  `id_rol` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre_rol` VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT IGNORE INTO `roles` (`id_rol`, `nombre_rol`) VALUES
(1, 'cliente'),
(2, 'tienda'),
(3, 'proveedor'),
(4, 'admin');

-- 2. USUARIOS
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(100) NOT NULL,
  `documento` VARCHAR(30) NULL UNIQUE,
  `correo` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `id_rol` INT NOT NULL DEFAULT 1,
  `nombre_negocio` VARCHAR(120) NULL,
  `nit` VARCHAR(40) NULL,
  `estado_aprobacion` ENUM('pendiente', 'aprobado', 'rechazado') NOT NULL DEFAULT 'aprobado',
  `estado` ENUM('activo', 'bloqueado') NOT NULL DEFAULT 'activo',
  `telefono` VARCHAR(25) NULL,
  `direccion` VARCHAR(200) NULL,
  `fecha_registro` DATE DEFAULT (CURRENT_DATE),
  CONSTRAINT `fk_usuarios_rol` FOREIGN KEY (`id_rol`) REFERENCES `roles`(`id_rol`)
) ENGINE=InnoDB;

-- 3. CATEGORIAS
CREATE TABLE IF NOT EXISTS `categorias` (
  `id_categoria` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT IGNORE INTO `categorias` (`id_categoria`, `nombre`) VALUES
(1, 'Hombre'),
(2, 'Mujer'),
(3, 'Niños'),
(4, 'Sacos'),
(5, 'Pantalones');

-- 4. PRENDAS (catalogo d proveedor)
CREATE TABLE IF NOT EXISTS `prendas` (
  `id_prenda` INT AUTO_INCREMENT PRIMARY KEY,
  `id_proveedor` INT NOT NULL,
  `id_categoria` INT NULL,
  `titulo` VARCHAR(140) NOT NULL,
  `descripcion` TEXT NULL,
  `talla` VARCHAR(15) NOT NULL DEFAULT 'M',
  `color` VARCHAR(40) NOT NULL DEFAULT 'Negro',
  `precio_mayorista` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `lote_minimo` INT NOT NULL DEFAULT 1,
  `stock_mayorista` INT NOT NULL DEFAULT 0,
  `imagen_url` VARCHAR(255) NULL,
  `estado` ENUM('borrador', 'publicado', 'suspendido') NOT NULL DEFAULT 'publicado',
  `creado_en` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_prendas_proveedor` FOREIGN KEY (`id_proveedor`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_prendas_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categorias`(`id_categoria`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 5. INVENTARIO DE TIENDA (catalogo B2C con precio PVP)
CREATE TABLE IF NOT EXISTS `inventario_tienda` (
  `id_item` INT AUTO_INCREMENT PRIMARY KEY,
  `id_tienda` INT NOT NULL,
  `id_prenda` INT NOT NULL,
  `precio_pvp` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `stock_tienda` INT NOT NULL DEFAULT 0,
  `visible` TINYINT(1) NOT NULL DEFAULT 1,
  `actualizado_en` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_tienda_prenda` (`id_tienda`, `id_prenda`),
  CONSTRAINT `fk_inv_tienda` FOREIGN KEY (`id_tienda`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_inv_prenda` FOREIGN KEY (`id_prenda`) REFERENCES `prendas`(`id_prenda`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. PEDIDOS B2B (Tienda -> Proveedor)
CREATE TABLE IF NOT EXISTS `pedidos_b2b` (
  `id_pedido_b2b` INT AUTO_INCREMENT PRIMARY KEY,
  `id_tienda` INT NOT NULL,
  `id_proveedor` INT NOT NULL,
  `total` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `estado` ENUM('pendiente', 'en_preparacion', 'despachado', 'recibido') NOT NULL DEFAULT 'pendiente',
  `guia_envio` VARCHAR(80) NULL,
  `fecha` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_b2b_tienda` FOREIGN KEY (`id_tienda`) REFERENCES `usuarios`(`id`),
  CONSTRAINT `fk_b2b_proveedor` FOREIGN KEY (`id_proveedor`) REFERENCES `usuarios`(`id`)
) ENGINE=InnoDB;

-- 7. DETALLE B2B
CREATE TABLE IF NOT EXISTS `detalle_b2b` (
  `id_detalle` INT AUTO_INCREMENT PRIMARY KEY,
  `id_pedido_b2b` INT NOT NULL,
  `id_prenda` INT NOT NULL,
  `cantidad` INT NOT NULL,
  `precio_unitario` DECIMAL(12,2) NOT NULL,
  CONSTRAINT `fk_det_b2b_pedido` FOREIGN KEY (`id_pedido_b2b`) REFERENCES `pedidos_b2b`(`id_pedido_b2b`) ON DELETE CASCADE,
  CONSTRAINT `fk_det_b2b_prenda` FOREIGN KEY (`id_prenda`) REFERENCES `prendas`(`id_prenda`)
) ENGINE=InnoDB;

-- 8. PEDIDOS B2C Y DETALLE B2C (Cliente -> Tienda)
CREATE TABLE IF NOT EXISTS `pedidos_b2c` (
  `id_pedido_b2c` INT AUTO_INCREMENT PRIMARY KEY,
  `numero_orden` VARCHAR(40) NOT NULL UNIQUE,
  `id_cliente` INT NOT NULL,
  `id_tienda` INT NOT NULL,
  `direccion_envio` VARCHAR(220) NOT NULL,
  `metodo_pago` VARCHAR(50) NOT NULL DEFAULT 'simulado',
  `total` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `estado` ENUM('pendiente', 'en_camino', 'entregado') NOT NULL DEFAULT 'pendiente',
  `fecha` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_b2c_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `usuarios`(`id`),
  CONSTRAINT `fk_b2c_tienda` FOREIGN KEY (`id_tienda`) REFERENCES `usuarios`(`id`)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `detalle_b2c` (
  `id_detalle` INT AUTO_INCREMENT PRIMARY KEY,
  `id_pedido_b2c` INT NOT NULL,
  `id_item` INT NOT NULL,
  `cantidad` INT NOT NULL,
  `precio_unitario` DECIMAL(12,2) NOT NULL,
  CONSTRAINT `fk_det_b2c_pedido` FOREIGN KEY (`id_pedido_b2c`) REFERENCES `pedidos_b2c`(`id_pedido_b2c`) ON DELETE CASCADE,
  CONSTRAINT `fk_det_b2c_item` FOREIGN KEY (`id_item`) REFERENCES `inventario_tienda`(`id_item`)
) ENGINE=InnoDB;

-- pruebas 
-- contraseña: 123456

INSERT IGNORE INTO `usuarios`
(`id`, `nombre`, `documento`, `correo`, `password`, `id_rol`, `nombre_negocio`, `nit`, `estado_aprobacion`, `estado`, `telefono`, `direccion`)
VALUES
(1, 'Admin Ba&Ba', '100000001', 'admin@babashops.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 4, 'Ba&BaShops Central', NULL, 'aprobado', 'activo', '3000000001', 'Duitama, Boyacá'),
(2, 'Textiles Boyacá', '100000002', 'proveedor@babashops.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, 'Textiles Boyacá S.A.S.', '900111222-3', 'aprobado', 'activo', '3000000002', 'Zona Industrial, Duitama'),
(3, 'Tienda Estilo Urbano', '100000003', 'tienda@babashops.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'Estilo Urbano', '900333444-5', 'aprobado', 'activo', '3000000003', 'Centro, Duitama'),
(4, 'Cliente Demo', '100000004', 'cliente@babashops.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, NULL, NULL, 'aprobado', 'activo', '3000000004', 'Barrio Centro, Duitama');

INSERT IGNORE INTO `prendas`
(`id_prenda`, `id_proveedor`, `id_categoria`, `titulo`, `descripcion`, `talla`, `color`, `precio_mayorista`, `lote_minimo`, `stock_mayorista`, `imagen_url`, `estado`)
VALUES
(1, 2, 4, 'Saco Hoodie Oversize', 'Sudadera algodón perchado alta densidad', 'L', 'Negro', 38000.00, 5, 40, 'assets/img/hoodie-negro.jpg', 'publicado'),
(2, 2, 5, 'Pantalón Jogger Cargo', 'Tela drill flexible con bolsillos laterales', 'M', 'Verde Oliva', 45000.00, 4, 30, 'assets/img/cargo-verde.jpg', 'publicado');

INSERT IGNORE INTO `inventario_tienda`
(`id_item`, `id_tienda`, `id_prenda`, `precio_pvp`, `stock_tienda`, `visible`)
VALUES
(1, 3, 1, 65000.00, 15, 1),
(2, 3, 2, 78000.00, 12, 1);