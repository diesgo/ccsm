<?php

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../core/Demo.php';
define('CCSM_DISTRIBUTION', true);

class Database
{
    public static PDO $db;

    public static function getConnection(): PDO
    {
        return self::$db;
    }
}

require ROOT_PATH . '/plugins/alertas_cuotas/AlertasCuotasController.php';
require ROOT_PATH . '/plugins/control_inventario/ControlInventarioController.php';

function verificarControlador(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

function ejecutarControlador(callable $accion): array
{
    http_response_code(200);
    ob_start();
    $accion();
    return [http_response_code(), ob_get_clean()];
}

$puerto = defined('DB_PORT') && DB_PORT ? DB_PORT : 3306;
$servidor = new PDO('mysql:host=' . DB_HOST . ';port=' . $puerto . ';charset=' . DB_CHARSET, DB_USER, DB_PASS, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
$base = 'ccsm_plugin_http_' . bin2hex(random_bytes(8));
$creada = false;
try {
    $servidor->exec("CREATE DATABASE `$base` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    $creada = true;
    $servidor->exec("USE `$base`");
    Database::$db = $servidor;
    $servidor->exec('CREATE TABLE socios (id_socio INT(9) NOT NULL PRIMARY KEY, nombre VARCHAR(40), apellidos VARCHAR(40), activo TINYINT NOT NULL) ENGINE=InnoDB');
    $servidor->exec('CREATE TABLE categorias (id_categoria INT(9) NOT NULL PRIMARY KEY, servicio_id INT NOT NULL) ENGINE=InnoDB');
    $servidor->exec('CREATE TABLE productos (id_producto INT(9) NOT NULL PRIMARY KEY, producto VARCHAR(40), categoria_id INT(9), dispensario FLOAT, visible TINYINT NOT NULL) ENGINE=InnoDB');
    $servidor->exec("INSERT INTO socios VALUES (1, 'Ana', 'Ejemplo', 1)");
    $servidor->exec('INSERT INTO categorias VALUES (1, 2)');
    $servidor->exec("INSERT INTO productos VALUES (1, 'Producto prueba', 1, 2, 1)");
    foreach (['alertas_cuotas', 'control_inventario'] as $plugin) {
        $sql = file_get_contents(ROOT_PATH . '/plugins/' . $plugin . '/migracion.sql');
        if ($sql === false) {
            throw new RuntimeException('Falta la migración de ' . $plugin);
        }
        $servidor->exec($sql);
    }
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REQUEST_URI'] = '/';
    $_SESSION = ['user_id' => 1, 'perfil_id' => 2, 'idioma' => 'es', 'permisos' => [],
        'alertas_cuotas_csrf' => 'token', 'control_inventario_csrf' => 'token'];
    $cuotas = new AlertasCuotasController();
    $inventario = new ControlInventarioController();
    [$estado] = ejecutarControlador(static function () use ($cuotas): void { $cuotas->index(); });
    verificarControlador($estado === 403, 'Se permitió consultar cuotas sin permisos.');
    $_SESSION['permisos'] = ['ver_cuotas' => 1, 'ver_socios' => 1, 'ver_productos' => 1];
    [$estado] = ejecutarControlador(static function () use ($cuotas): void { $cuotas->guardar(); });
    verificarControlador($estado === 403, 'Se permitió modificar cuotas con permisos de consulta.');
    [$estado] = ejecutarControlador(static function () use ($inventario): void { $inventario->guardar(); });
    verificarControlador($estado === 403, 'Se permitió modificar inventario con permisos de consulta.');
    $_SESSION['permisos']['edit_cuotas'] = 1;
    $_SESSION['permisos']['edit_productos'] = 1;
    $_POST = ['csrf' => 'incorrecto', 'socio_id' => '1', 'vencimiento' => '2026-01-17', 'importe' => '12'];
    [$estado] = ejecutarControlador(static function () use ($cuotas): void { $cuotas->guardar(); });
    verificarControlador($estado === 403 && (int) $servidor->query('SELECT COUNT(*) FROM plugin_alertas_cuotas')->fetchColumn() === 0, 'Se aceptó un CSRF inválido.');
    $_POST['csrf'] = 'token';
    $_POST['importe'] = '-1';
    [$estado, $html] = ejecutarControlador(static function () use ($cuotas): void { $cuotas->guardar(); });
    verificarControlador($estado === 400 && str_contains($html, 'aria-invalid="true" aria-describedby="error-cuotas"'), 'Falta el error accesible del importe.');
    $_POST['importe'] = '12.50';
    [$estado] = ejecutarControlador(static function () use ($cuotas): void { $cuotas->guardar(); });
    verificarControlador($estado === 302 && (int) $servidor->query('SELECT COUNT(*) FROM plugin_alertas_cuotas')->fetchColumn() === 1, 'No se guardó la cuota válida.');
    $_POST = ['csrf' => 'token', 'id' => '1', 'pagado_el' => date('Y-m-d', strtotime('+1 day'))];
    [$estado, $html] = ejecutarControlador(static function () use ($cuotas): void { $cuotas->pagar(); });
    verificarControlador($estado === 400 && str_contains($html, 'id="pago-1"') && str_contains($html, 'aria-invalid="true" aria-describedby="error-cuotas"'), 'Falta el error accesible de la fecha de pago.');
    $_POST['pagado_el'] = date('Y-m-d');
    [$estado] = ejecutarControlador(static function () use ($cuotas): void { $cuotas->pagar(); });
    verificarControlador($estado === 302 && $servidor->query('SELECT pagado_el FROM plugin_alertas_cuotas')->fetchColumn() === date('Y-m-d'), 'No se guardó el pago válido.');
    $_POST = ['csrf' => 'token', 'id' => '1', 'socio_id' => '1', 'vencimiento' => '2026-01-18', 'importe' => '-1', 'pagado_el' => ''];
    [$estado, $html] = ejecutarControlador(static function () use ($cuotas): void { $cuotas->corregir(); });
    verificarControlador($estado === 400 && preg_match('/id="corregir-importe-1"[^>]+aria-invalid="true" aria-describedby="error-cuotas"/', $html) === 1, 'Falta el error accesible de la corrección.');
    $_POST['importe'] = '15';
    [$estado] = ejecutarControlador(static function () use ($cuotas): void { $cuotas->corregir(); });
    verificarControlador($estado === 302 && $servidor->query('SELECT pagado_el FROM plugin_alertas_cuotas')->fetchColumn() === null, 'No se corrigió el pago.');
    $_POST = ['csrf' => 'token', 'producto_id' => '1', 'umbral' => '1.5'];
    [$estado, $html] = ejecutarControlador(static function () use ($inventario): void { $inventario->guardar(); });
    verificarControlador($estado === 400 && str_contains($html, 'aria-invalid="true" aria-describedby="error-inventario"'), 'Falta el error accesible del umbral.');
    $_POST['umbral'] = '2';
    [$estado] = ejecutarControlador(static function () use ($inventario): void { $inventario->guardar(); });
    verificarControlador($estado === 302 && (int) $servidor->query('SELECT umbral FROM plugin_control_inventario')->fetchColumn() === 2, 'No se guardó el umbral válido.');
    echo "OK: permisos, CSRF, validación accesible y operaciones de ambos controladores.\n";
} finally {
    if ($creada) {
        $servidor->exec("DROP DATABASE `$base`");
    }
}
