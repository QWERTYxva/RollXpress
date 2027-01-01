-- Límite de intentos y recuperación de contraseña de los clientes
CREATE TABLE IF NOT EXISTS `intentos` (
  `clave` char(64) NOT NULL, -- huella del correo o de la dirección IP: no se guardan a la vista
  `cantidad` int NOT NULL,
  `expira` datetime NOT NULL,
  PRIMARY KEY (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

CREATE TABLE IF NOT EXISTS `recuperaciones` (
  `usuario_id` int NOT NULL, -- un enlace por cliente: pedir otro anula el anterior
  `token_hash` char(64) NOT NULL,
  `expira` datetime NOT NULL,
  PRIMARY KEY (`usuario_id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  CONSTRAINT `fk_recuperaciones_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;
