-- Aplicar una vez antes de desplegar las compras con varios artículos.
-- Las compras anteriores se conservan como líneas sin albarán agrupado.
CREATE TABLE `compras_albaranes` (
  `id_albaran` int(9) NOT NULL AUTO_INCREMENT,
  `proveedor_id` int(9) NOT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_albaran`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `compras`
  ADD COLUMN `albaran_id` int(9) DEFAULT NULL,
  MODIFY COLUMN `unidades` decimal(12,2) NOT NULL,
  ADD CONSTRAINT `fk_compras_albaran` FOREIGN KEY (`albaran_id`)
    REFERENCES `compras_albaranes` (`id_albaran`);
