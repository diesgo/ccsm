<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../plugins/compras/Compra.php';

function verificarCompra($condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

Demo::iniciar();
try {
    $db = Database::getConnection();
    $productos = Compra::productos();
    $unidad = current(array_filter($productos, static function ($p) { return (int) $p['servicio_id'] === 2; }));
    $gramos = current(array_filter($productos, static function ($p) { return (int) $p['servicio_id'] === 1; }));
    verificarCompra($unidad && $gramos, 'El catálogo demo necesita artículos por unidades y gramos.');
    $proveedor = (int) $db->query('SELECT id_proveedor FROM proveedores LIMIT 1')->fetchColumn();
    $fila = ['producto_id' => (string) $unidad['id_producto'], 'pcm' => '2.50', 'unidades' => '3', 'iva' => '21', 'pvp_nuevo' => ''];
    // Simular una instalación anterior y comprobar la migración con datos existentes.
    $insert = $db->prepare('INSERT INTO compras (proveedor_id, producto_id, pcm, unidades, iva, subtotal, total) VALUES (?, ?, 1, 2, 0, 2, 2)');
    $insert->execute([$proveedor, $unidad['id_producto']]);
    $db->exec('ALTER TABLE compras DROP FOREIGN KEY fk_compras_albaran, DROP COLUMN albaran_id, MODIFY unidades int(9) NOT NULL');
    $db->exec('DROP TABLE compras_albaranes');
    $db->exec(file_get_contents(__DIR__ . '/../migracion_compras_multilinea.sql'));
    verificarCompra((int) $db->query('SELECT COUNT(*) FROM compras WHERE albaran_id IS NULL')->fetchColumn() === 1, 'La migración alteró las compras anteriores.');
    $id = Compra::registrar($proveedor, [
        $fila,
        ['producto_id' => (string) $gramos['id_producto'], 'pcm' => '0.33', 'unidades' => '1.25', 'iva' => '10', 'pvp_nuevo' => '4.20'],
    ]);
    $consulta = $db->prepare('SELECT * FROM compras WHERE albaran_id = ? ORDER BY id_compra');
    $consulta->execute([$id]);
    $guardadas = $consulta->fetchAll();
    verificarCompra(count($guardadas) === 2 && (float) $guardadas[1]['unidades'] === 1.25, 'No se guardan todas las líneas o se truncan los gramos.');
    verificarCompra((float) $guardadas[0]['total'] === 9.08 && (float) $guardadas[1]['total'] === 0.45, 'Totales por línea incorrectos.');
    $estado = $db->query('SELECT id_producto, dispensario, precio_compra, pvp FROM productos')->fetchAll(PDO::FETCH_UNIQUE);
    verificarCompra(abs((float) $estado[$unidad['id_producto']]['dispensario'] - (float) $unidad['dispensario'] - 3) < 0.0001, 'El stock por unidades no se incrementa correctamente.');
    verificarCompra(abs((float) $estado[$gramos['id_producto']]['dispensario'] - (float) $gramos['dispensario'] - 1.25) < 0.0001, 'El stock por gramos no se incrementa correctamente.');
    verificarCompra((float) $estado[$unidad['id_producto']]['pvp'] === (float) $unidad['pvp'] && (float) $estado[$gramos['id_producto']]['pvp'] === 4.2, 'El PVP no se conserva o no se aplica el cambio explícito.');
    verificarCompra((float) $estado[$unidad['id_producto']]['precio_compra'] === 2.5, 'El precio de compra actual no se actualiza.');
    $movimientos = $db->query('SELECT * FROM movimientos_stock ORDER BY id_movimiento')->fetchAll();
    verificarCompra(count($movimientos) === 2 && (float) $movimientos[1]['unidades'] === 1.25, 'Faltan movimientos de stock de la compra.');
    $historial = Compra::historial();
    verificarCompra(count($historial) === 2 && count($historial[0]['lineas']) === 2 && $historial[0]['total'] === 953, 'El historial no agrupa artículos o suma mal el total.');

    $antes = [
        $db->query('SELECT * FROM compras')->fetchAll(),
        $db->query('SELECT * FROM compras_albaranes')->fetchAll(),
        $db->query('SELECT * FROM productos')->fetchAll(),
        $db->query('SELECT * FROM movimientos_stock')->fetchAll(),
    ];
    foreach ([
        [$fila, array_replace($fila, ['producto_id' => '999999'])],
        [array_replace($fila, ['unidades' => '1.25'])],
    ] as $invalidas) {
        $rechazado = false;
        try {
            Compra::registrar($proveedor, $invalidas);
        } catch (InvalidArgumentException $e) {
            $rechazado = true;
        }
        verificarCompra($rechazado, 'Se aceptó una compra inválida.');
    }
    // Forzar un fallo SQL en la segunda línea: también debe deshacer la primera.
    $db->exec('CREATE TRIGGER fallo_compra_prueba BEFORE INSERT ON movimientos_stock FOR EACH ROW
        BEGIN IF NEW.unidades = 7 THEN SIGNAL SQLSTATE \'45000\' SET MESSAGE_TEXT = \'Fallo de prueba\'; END IF; END');
    $fallo = false;
    try {
        Compra::registrar($proveedor, [$fila, [
            'producto_id' => (string) $gramos['id_producto'], 'pcm' => '1', 'unidades' => '7', 'iva' => '0', 'pvp_nuevo' => '10',
        ]]);
    } catch (PDOException $e) {
        $fallo = true;
    }
    verificarCompra($fallo && !$db->inTransaction(), 'El fallo SQL no revierte la transacción.');
    $despues = [
        $db->query('SELECT * FROM compras')->fetchAll(),
        $db->query('SELECT * FROM compras_albaranes')->fetchAll(),
        $db->query('SELECT * FROM productos')->fetchAll(),
        $db->query('SELECT * FROM movimientos_stock')->fetchAll(),
    ];
    verificarCompra($antes === $despues, 'Se guardaron cambios parciales después de un error.');
    echo "OK: migración, compra agrupada, gramos, totales, precios, auditoría y rollback completo.\n";
} finally {
    Demo::terminar();
}
