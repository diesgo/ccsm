CREATE TABLE IF NOT EXISTS plugin_auditoria_eventos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    fecha_utc DATETIME NOT NULL,
    usuario_id INT UNSIGNED NOT NULL,
    accion VARCHAR(32) NOT NULL,
    entidad VARCHAR(32) NOT NULL,
    registro_id BIGINT UNSIGNED DEFAULT NULL,
    cambios LONGTEXT NOT NULL,
    PRIMARY KEY (id),
    KEY plugin_auditoria_fecha (fecha_utc, id),
    KEY plugin_auditoria_registro (entidad, registro_id, id),
    KEY plugin_auditoria_usuario (usuario_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
