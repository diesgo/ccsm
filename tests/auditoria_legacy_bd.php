<?php

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/database.php';

function verificarLegacyAuditoria(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

$raiz = sys_get_temp_dir() . '/ccsm_auditoria_legacy_' . bin2hex(random_bytes(6));
$plugins = ['compras' => 'Compra.php', 'alertas_cuotas' => 'AlertasCuotas.php', 'control_inventario' => 'ControlInventario.php'];
$db = Database::conectarServidor();
$base = 'ccsm_auditoria_legacy_' . bin2hex(random_bytes(6));
$creada = false;
try {
    if (!mkdir($raiz, 0700) || !mkdir($raiz . '/plugins', 0700)) {
        throw new RuntimeException('No se pudo preparar la instalación antigua.');
    }
    foreach ($plugins as $plugin => $modelo) {
        if (!mkdir($raiz . '/plugins/' . $plugin, 0700)
            || !copy(__DIR__ . '/../plugins/' . $plugin . '/' . $modelo, $raiz . '/plugins/' . $plugin . '/' . $modelo)) {
            throw new RuntimeException('No se pudo preparar el plugin de prueba.');
        }
        require $raiz . '/plugins/' . $plugin . '/' . $modelo;
    }
    verificarLegacyAuditoria(!class_exists('Auditoria', false), 'La prueba no representa una base antigua.');
    $db->exec("CREATE DATABASE `$base` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    $creada = true;
    $db->exec("USE `$base`");
    $db->exec(file_get_contents(__DIR__ . '/../schema_produccion.sql'));
    foreach (['alertas_cuotas', 'control_inventario'] as $plugin) {
        $db->exec(file_get_contents(__DIR__ . '/../plugins/' . $plugin . '/migracion.sql'));
    }
    $ref = new ReflectionClass(Database::class);
    foreach (['instance' => $db, 'baseActual' => DB_NAME] as $propiedad => $valor) {
        $prop = $ref->getProperty($propiedad);
        $prop->setAccessible(true);
        $prop->setValue(null, $valor);
    }
    $_SESSION = [];
    $db->exec("INSERT INTO cuotas (id_cuota, nombre_cuota, importe, activo) VALUES (1, 'Cuota de prueba', 1, 1)");
    $db->exec("INSERT INTO socios (nombre, apellidos, activo) VALUES ('Socio', 'Prueba', 1)");
    $socio = (int) $db->lastInsertId();
    $db->exec("INSERT INTO categorias (categoria, servicio_id) VALUES ('Prueba', 1)");
    $categoria = (int) $db->lastInsertId();
    $db->exec("INSERT INTO productos (producto, categoria_id, pvp, dispensario, visible) VALUES ('Prueba', $categoria, 3, 10, 1)");
    $producto = (int) $db->lastInsertId();
    $db->exec("INSERT INTO proveedores (proveedor) VALUES ('Prueba')");
    $proveedor = (int) $db->lastInsertId();

    AlertasCuotas::registrar($db, $socio, '2030-01-01', '12.00');
    $vencimiento = (int) $db->lastInsertId();
    AlertasCuotas::corregir($db, $vencimiento, $socio, '2030-01-02', '13.00', '');
    ControlInventario::guardar($db, (string) $producto, '2');
    Compra::registrar($proveedor, [[
        'producto_id' => (string) $producto, 'pcm' => '1.00', 'unidades' => '1',
        'iva' => '0', 'pvp_nuevo' => '',
    ]]);
    verificarLegacyAuditoria((int) $db->query('SELECT COUNT(*) FROM compras')->fetchColumn() === 1,
        'Los plugins nuevos no funcionan en una base anterior sin auditoría.');
    echo "OK: plugins actualizados compatibles con la base anterior sin auditoría.\n";
} finally {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    if ($creada) {
        $db->exec("DROP DATABASE `$base`");
    }
    foreach ($plugins as $plugin => $modelo) {
        if (is_file($raiz . '/plugins/' . $plugin . '/' . $modelo)) {
            unlink($raiz . '/plugins/' . $plugin . '/' . $modelo);
        }
        if (is_dir($raiz . '/plugins/' . $plugin)) {
            rmdir($raiz . '/plugins/' . $plugin);
        }
    }
    if (is_dir($raiz . '/plugins')) {
        rmdir($raiz . '/plugins');
    }
    if (is_dir($raiz)) {
        rmdir($raiz);
    }
}
