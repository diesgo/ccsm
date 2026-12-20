<?php

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../plugins/alertas_cuotas/AlertasCuotas.php';
require __DIR__ . '/../plugins/control_inventario/ControlInventario.php';

function comprobarAlertas(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

$db = Database::conectarServidor();
$base = 'ccsm_plugin_test_' . bin2hex(random_bytes(8));
$creada = false;
try {
    $db->exec("CREATE DATABASE `$base` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    $creada = true;
    $db->exec("USE `$base`");
    $db->exec('CREATE TABLE socios (id_socio INT(9) NOT NULL PRIMARY KEY, nombre VARCHAR(40), apellidos VARCHAR(40), activo TINYINT NOT NULL) ENGINE=InnoDB');
    $db->exec('CREATE TABLE categorias (id_categoria INT(9) NOT NULL PRIMARY KEY, servicio_id INT NOT NULL) ENGINE=InnoDB');
    $db->exec('CREATE TABLE productos (id_producto INT(9) NOT NULL PRIMARY KEY, producto VARCHAR(40), categoria_id INT(9), dispensario FLOAT, visible TINYINT NOT NULL) ENGINE=InnoDB');
    $db->exec("INSERT INTO socios VALUES (1, 'Ana', 'Ejemplo', 1), (2, 'Inactiva', 'Ejemplo', 0)");
    $db->exec('INSERT INTO categorias VALUES (1, 1), (2, 2)');
    $db->exec("INSERT INTO productos VALUES (1, 'Ejemplo peso', 1, 3.5, 1), (2, 'Ejemplo unidades', 2, 4, 1), (3, 'Oculto', 2, 0, 0)");
    foreach (['alertas_cuotas', 'control_inventario'] as $plugin) {
        $sql = file_get_contents(__DIR__ . '/../plugins/' . $plugin . '/migracion.sql');
        if ($sql === false) {
            throw new RuntimeException('Falta la migración del plugin ' . $plugin);
        }
        $db->exec($sql);
        $db->exec($sql);
    }
    AlertasCuotas::registrar($db, '1', '2026-01-17', '12,50');
    $registros = AlertasCuotas::registros($db);
    comprobarAlertas(count($registros) === 1 && $registros[0]['importe'] === '12.50', 'No se guardó correctamente la cuota.');
    $id = $registros[0]['id'];
    AlertasCuotas::registrarPago($db, $id, '2026-01-01');
    comprobarAlertas(AlertasCuotas::registros($db)[0]['pagado_el'] === '2026-01-01', 'No se guardó la fecha de pago.');
    AlertasCuotas::corregir($db, $id, '1', '2026-01-20', '14.25', '');
    $corregida = AlertasCuotas::registros($db)[0];
    comprobarAlertas($corregida['importe'] === '14.25' && $corregida['pagado_el'] === null && $corregida['vencimiento'] === '2026-01-20', 'No se corrigió el registro.');
    AlertasCuotas::registrarPago($db, $id, '2026-01-01');
    foreach ([
        static function () use ($db, $id): void { AlertasCuotas::registrarPago($db, $id, '2026-01-02'); },
        static function () use ($db): void { AlertasCuotas::registrar($db, '2', '2026-01-17', '10'); },
        static function () use ($db, $id): void { AlertasCuotas::corregir($db, $id, '2', '2026-01-20', '15', ''); },
    ] as $operacion) {
        try {
            $operacion();
            throw new RuntimeException('Se ha aceptado una operación de cuota inválida.');
        } catch (InvalidArgumentException $e) {
        }
    }
    comprobarAlertas(AlertasCuotas::registros($db)[0]['importe'] === '14.25' && !$db->inTransaction(), 'Una corrección inválida alteró la cuota o dejó una transacción abierta.');
    ControlInventario::guardar($db, '1', '3,50');
    ControlInventario::guardar($db, '2', '3');
    ControlInventario::guardar($db, '3', '2');
    $productos = ControlInventario::productos($db);
    $alertas = array_values(array_filter($productos, ['ControlInventario', 'necesitaAtencion']));
    comprobarAlertas(count($alertas) === 1 && (int) $alertas[0]['id_producto'] === 1, 'Las alertas no respetan límites o visibilidad.');
    try {
        ControlInventario::guardar($db, '2', '2.5');
        throw new RuntimeException('Se ha aceptado un umbral fraccionario para unidades.');
    } catch (InvalidArgumentException $e) {
    }
    comprobarAlertas(!$db->inTransaction(), 'La validación dejó una transacción abierta.');
    ControlInventario::guardar($db, '1', '');
    comprobarAlertas((int) $db->query('SELECT COUNT(*) FROM plugin_control_inventario WHERE producto_id = 1')->fetchColumn() === 0, 'No se desactivó el umbral.');
    comprobarAlertas((float) $db->query('SELECT dispensario FROM productos WHERE id_producto = 1')->fetchColumn() === 3.5, 'Se alteraron las existencias.');
    echo "OK: migraciones aisladas, registro de cuotas, pagos y umbrales de inventario.\n";
} finally {
    if ($creada) {
        $db->exec("DROP DATABASE `$base`");
    }
}
