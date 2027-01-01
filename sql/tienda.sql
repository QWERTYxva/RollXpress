-- Abrir y cerrar la tienda, comunas de entrega, agotados e indicaciones. Se ejecuta una sola vez.
CREATE TABLE `tienda` (
  `id` tinyint NOT NULL DEFAULT 1,
  `forzar` varchar(10) NOT NULL DEFAULT '', -- '' = según el horario, 'abierta' o 'cerrada'
  `hasta` datetime DEFAULT NULL,            -- hora de Chile en que se vuelve al horario; NULL = sin fecha
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;
INSERT INTO `tienda` (`id`) VALUES (1);

CREATE TABLE `comunas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(60) NOT NULL,
  `costo_envio` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;
INSERT INTO `comunas` (`nombre`) VALUES ('La Cisterna');

ALTER TABLE `productos` ADD `disponible` tinyint(1) NOT NULL DEFAULT 1;
ALTER TABLE `ingredientes` ADD `disponible` tinyint(1) NOT NULL DEFAULT 1;
ALTER TABLE `usuarios` ADD `comuna_id` int DEFAULT NULL,
  ADD CONSTRAINT `fk_usuarios_comuna` FOREIGN KEY (`comuna_id`) REFERENCES `comunas` (`id`) ON DELETE SET NULL;
ALTER TABLE `pagos_webpay` MODIFY `direccion_entrega` varchar(320) NOT NULL,
  ADD `costo_envio` int NOT NULL DEFAULT 0, ADD `notas` varchar(300) NOT NULL DEFAULT '';
ALTER TABLE `pedidos` MODIFY `direccion_entrega` varchar(320) NOT NULL,
  ADD `costo_envio` int NOT NULL DEFAULT 0, ADD `notas` varchar(300) NOT NULL DEFAULT '';
