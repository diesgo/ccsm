CREATE TABLE IF NOT EXISTS plugin_control_inventario (
    producto_id INT(9) NOT NULL,
    umbral DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (producto_id),
    CONSTRAINT plugin_control_inventario_producto_fk FOREIGN KEY (producto_id) REFERENCES productos (id_producto)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
