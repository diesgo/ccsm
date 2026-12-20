CREATE TABLE IF NOT EXISTS plugin_alertas_cuotas (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    socio_id INT(9) NOT NULL,
    vencimiento DATE NOT NULL,
    importe DECIMAL(10,2) NOT NULL,
    pagado_el DATE DEFAULT NULL,
    PRIMARY KEY (id),
    KEY plugin_alertas_cuotas_socio (socio_id),
    KEY plugin_alertas_cuotas_vencimiento (pagado_el, vencimiento),
    CONSTRAINT plugin_alertas_cuotas_socio_fk FOREIGN KEY (socio_id) REFERENCES socios (id_socio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
