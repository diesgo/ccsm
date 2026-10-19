-- Permisos por cuenta: cada permiso puede heredar el perfil, concederse o denegarse.
-- Ejecutar una vez sobre una instalación existente antes de desplegar el código.
CREATE TABLE `user_permission_overrides` (
  `user_id` int(9) unsigned NOT NULL,
  `permission_key` varchar(64) NOT NULL,
  `allowed` tinyint(1) NOT NULL,
  PRIMARY KEY (`user_id`, `permission_key`),
  CONSTRAINT `fk_user_permission_overrides_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
