<?php

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/database.php';
define('CCSM_AUDITORIA_ACTIVA', true);
require __DIR__ . '/../src/Models/Socio.php';
require __DIR__ . '/../src/Models/Producto.php';
require __DIR__ . '/../src/Models/Cuota.php';
require __DIR__ . '/../src/Models/User.php';
require __DIR__ . '/../src/Models/Venta.php';
require __DIR__ . '/../plugins/compras/Compra.php';
require __DIR__ . '/../plugins/alertas_cuotas/AlertasCuotas.php';
require __DIR__ . '/../plugins/control_inventario/ControlInventario.php';

function verificarIntegracionAuditoria(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

$db = Database::conectarServidor();
$base = 'ccsm_auditoria_integracion_' . bin2hex(random_bytes(6));
$creada = false;
try {
    $db->exec("CREATE DATABASE `$base` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    $creada = true;
    $db->exec("USE `$base`");
    $esquema = file_get_contents(__DIR__ . '/../schema_produccion.sql');
    if ($esquema === false) {
        throw new RuntimeException('Falta el esquema de prueba.');
    }
    $db->exec($esquema);
    foreach (['auditoria', 'alertas_cuotas', 'control_inventario'] as $plugin) {
        $sql = file_get_contents(__DIR__ . '/../plugins/' . $plugin . '/migracion.sql');
        if ($sql === false) {
            throw new RuntimeException('Falta una migración de prueba.');
        }
        $db->exec($sql);
    }
    $db->exec("INSERT INTO users (id_user, nombre, apellidos, email, username, password, perfil_id, activo)
        VALUES (1, 'Admin', 'Prueba', 'admin@example.invalid', 'admin_prueba', 'hash', 1, 1)");
    $database = new ReflectionClass(Database::class);
    foreach (['instance' => $db, 'baseActual' => DB_NAME] as $propiedad => $valor) {
        $prop = $database->getProperty($propiedad);
        $prop->setAccessible(true);
        $prop->setValue(null, $valor);
    }
    $_SESSION = ['user_id' => 1, 'perfil_id' => 1];

    verificarIntegracionAuditoria(Cuota::save('Prueba auditoría', 12.50, 1), 'No se pudo crear la cuota.');
    $cuota = (int) $db->query("SELECT id_cuota FROM cuotas WHERE nombre_cuota = 'Prueba auditoría'")->fetchColumn();
    verificarIntegracionAuditoria(Cuota::update($cuota, 'Prueba auditoría', 14.00, 1), 'No se pudo actualizar la cuota.');
    verificarIntegracionAuditoria(Socio::save([
        'nombre' => 'NOMBRE_RESERVADO', 'apellidos' => 'APELLIDO_RESERVADO', 'birth' => '1990-01-02',
        'genero_id' => 1, 'pais_id' => 1, 'cuota_id' => $cuota, 'saldo' => 100, 'consumo' => 7,
    ]), 'No se pudo crear el socio.');
    $socio = (int) $db->query("SELECT id_socio FROM socios WHERE nombre = 'NOMBRE_RESERVADO'")->fetchColumn();
    $categoria = (int) $db->query('SELECT id_categoria FROM categorias WHERE servicio_id = 1 LIMIT 1')->fetchColumn();
    if ($categoria === 0) {
        $db->exec("INSERT INTO categorias (categoria, servicio_id) VALUES ('Categoría de prueba', 1)");
        $categoria = (int) $db->lastInsertId();
    }
    $impuesto = (int) $db->query('SELECT id_impuesto FROM impuestos LIMIT 1')->fetchColumn();
    verificarIntegracionAuditoria($categoria > 0 && $impuesto > 0, 'Faltan datos base de categorías o impuestos.');
    verificarIntegracionAuditoria(Producto::save('Producto de prueba', $categoria, null, 2, $impuesto, 10, 1, '', 1),
        'No se pudo crear el producto.');
    $producto = (int) $db->query("SELECT id_producto FROM productos WHERE producto = 'Producto de prueba'")->fetchColumn();
    verificarIntegracionAuditoria(Producto::update($producto, 'Producto de prueba', $categoria, null, 3, $impuesto, 10, 1, '', 1),
        'No se pudo actualizar el producto.');
    $datosUsuario = [
        'nombre' => 'NOMBRE_USUARIO_RESERVADO', 'apellidos' => 'Ejemplo', 'email' => 'usuario@example.invalid',
        'username' => 'test_auditoria', 'password' => password_hash('CLAVE_RESERVADA', PASSWORD_DEFAULT),
        'perfil_id' => 2, 'activo' => 1,
    ];
    $hashReservado = $datosUsuario['password'];
    verificarIntegracionAuditoria(User::save($datosUsuario, ['ver_socios' => 1]), 'No se pudo crear el usuario.');
    $usuario = (int) $db->query("SELECT id_user FROM users WHERE username = 'test_auditoria'")->fetchColumn();
    unset($datosUsuario['password']);
    $datosUsuario['activo'] = 0;
    verificarIntegracionAuditoria(User::update($usuario, $datosUsuario, false, ['ver_socios' => 0]), 'No se pudo actualizar el usuario.');
    AlertasCuotas::registrar($db, (string) $socio, '2030-01-01', '15.00');
    $vencimiento = (int) $db->query('SELECT id FROM plugin_alertas_cuotas WHERE socio_id = ' . $socio)->fetchColumn();
    AlertasCuotas::corregir($db, $vencimiento, $socio, '2030-01-02', '16.00', '');
    ControlInventario::guardar($db, (string) $producto, '2');
    verificarIntegracionAuditoria(Venta::procesar($socio, $producto, 1, 3) === true, 'No se pudo registrar la venta.');

    $proveedor = (int) $db->query('SELECT id_proveedor FROM proveedores LIMIT 1')->fetchColumn();
    if ($proveedor === 0) {
        $db->exec("INSERT INTO proveedores (proveedor) VALUES ('Proveedor de prueba')");
        $proveedor = (int) $db->lastInsertId();
    }
    Compra::registrar($proveedor, [[
        'producto_id' => (string) $producto, 'pcm' => '1.00', 'unidades' => '1',
        'iva' => '0', 'pvp_nuevo' => '',
    ]]);
    $registros = $db->query('SELECT entidad, cambios FROM plugin_auditoria_eventos')->fetchAll(PDO::FETCH_ASSOC);
    $entidades = array_unique(array_column($registros, 'entidad'));
    foreach (['socios', 'cuotas', 'productos', 'usuarios', 'compras', 'vencimientos', 'umbrales'] as $entidad) {
        verificarIntegracionAuditoria(in_array($entidad, $entidades, true), 'Falta auditoría de ' . $entidad . '.');
    }
    $texto = json_encode($registros, JSON_THROW_ON_ERROR);
    foreach (['NOMBRE_RESERVADO', 'APELLIDO_RESERVADO', '1990-01-02', 'NOMBRE_USUARIO_RESERVADO',
        'usuario@example.invalid', 'test_auditoria', 'CLAVE_RESERVADA', $hashReservado] as $protegido) {
        verificarIntegracionAuditoria(strpos($texto, $protegido) === false, 'Se ha registrado un valor protegido.');
    }
    $antes = $db->query('SELECT dispensario FROM productos WHERE id_producto = ' . $producto)->fetchColumn();
    $saldo = $db->query('SELECT saldo FROM socios WHERE id_socio = ' . $socio)->fetchColumn();
    $compras = (int) $db->query('SELECT COUNT(*) FROM compras')->fetchColumn();
    $ventas = (int) $db->query('SELECT COUNT(*) FROM ventas')->fetchColumn();
    $db->exec("CREATE TRIGGER fallo_auditoria_prueba BEFORE INSERT ON plugin_auditoria_eventos
        FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Fallo de prueba'");
    verificarIntegracionAuditoria(Venta::procesar($socio, $producto, 1, 3) !== true,
        'Se aceptó una venta después del fallo del registro.');
    verificarIntegracionAuditoria((int) $db->query('SELECT COUNT(*) FROM ventas')->fetchColumn() === $ventas
        && $db->query('SELECT saldo FROM socios WHERE id_socio = ' . $socio)->fetchColumn() === $saldo
        && $db->query('SELECT dispensario FROM productos WHERE id_producto = ' . $producto)->fetchColumn() === $antes,
        'La venta no se revirtió tras el fallo del registro.');
    $db->exec('DROP TRIGGER fallo_auditoria_prueba');
    $db->exec('DROP TABLE plugin_auditoria_eventos');
    verificarIntegracionAuditoria(!Producto::update($producto, 'Producto de prueba', $categoria, null, 3, $impuesto, 2, 1, '', 1),
        'Se modificó el producto sin auditoría.');
    verificarIntegracionAuditoria($db->query('SELECT dispensario FROM productos WHERE id_producto = ' . $producto)->fetchColumn() === $antes,
        'El fallo de auditoría alteró las existencias.');
    verificarIntegracionAuditoria(Venta::procesar($socio, $producto, 1, 3) !== true,
        'Se aceptó una venta sin auditoría.');
    verificarIntegracionAuditoria($db->query('SELECT saldo FROM socios WHERE id_socio = ' . $socio)->fetchColumn() === $saldo
        && $db->query('SELECT dispensario FROM productos WHERE id_producto = ' . $producto)->fetchColumn() === $antes,
        'La venta sin auditoría alteró el saldo o las existencias.');
    $falloCompra = false;
    try {
        Compra::registrar($proveedor, [[
            'producto_id' => (string) $producto, 'pcm' => '1.00', 'unidades' => '1',
            'iva' => '0', 'pvp_nuevo' => '',
        ]]);
    } catch (RuntimeException $error) {
        $falloCompra = true;
    }
    verificarIntegracionAuditoria($falloCompra && (int) $db->query('SELECT COUNT(*) FROM compras')->fetchColumn() === $compras,
        'Se aceptó una compra sin auditoría.');
    echo "OK: operaciones integradas y protección de datos de auditoría.\n";
} finally {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    if ($creada) {
        $db->exec("DROP DATABASE `$base`");
    }
}
