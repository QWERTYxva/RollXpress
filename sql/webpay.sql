-- Cada intento de pago con Webpay. El pedido se crea solo cuando el pago se aprueba.
CREATE TABLE IF NOT EXISTS `pagos_webpay` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `orden_compra` varchar(26) NOT NULL,
  `token` varchar(64) NOT NULL,
  `monto` int NOT NULL,
  `detalles` longtext NOT NULL,
  `carrito_ids` text NOT NULL,
  `direccion_entrega` varchar(255) NOT NULL,
  `estado` varchar(20) NOT NULL DEFAULT 'iniciado',
  `pedido_id` int DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  UNIQUE KEY `orden_compra` (`orden_compra`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `fk_pagos_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;
