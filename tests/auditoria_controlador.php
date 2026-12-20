<?php

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../core/Demo.php';
define('CCSM_DISTRIBUTION', true);
define('CCSM_AUDITORIA_ACTIVA', true);

class Database
{
    public static PDO $db;

    public static function getConnection(): PDO
    {
        return self::$db;
    }
}

require ROOT_PATH . '/plugins/auditoria/AuditoriaController.php';

function verificarVistaAuditoria(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

function vistaAuditoria(): array
{
    http_response_code(200);
    ob_start();
    (new AuditoriaController())->index();
    return [http_response_code(), ob_get_clean()];
}

$puerto = defined('DB_PORT') && DB_PORT ? DB_PORT : 3306;
$db = new PDO('mysql:host=' . DB_HOST . ';port=' . $puerto . ';charset=' . DB_CHARSET, DB_USER, DB_PASS, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
$base = 'ccsm_auditoria_vista_' . bin2hex(random_bytes(6));
$creada = false;
try {
    $db->exec("CREATE DATABASE `$base` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    $creada = true;
    $db->exec("USE `$base`");
    Database::$db = $db;
    $db->exec(file_get_contents(ROOT_PATH . '/plugins/auditoria/migracion.sql'));
    $stmt = $db->prepare(
        'INSERT INTO plugin_auditoria_eventos (fecha_utc, usuario_id, accion, entidad, registro_id, cambios)
         VALUES (UTC_TIMESTAMP(), 1, ?, ?, 1, ?)'
    );
    $stmt->execute(['modificacion', 'productos', json_encode(['producto' => ['antes' => 'viejo', 'despues' => '<script>alert(1)</script>']], JSON_THROW_ON_ERROR)]);
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/auditoria';
    $_SESSION = ['user_id' => 2, 'perfil_id' => 2, 'idioma' => 'es', 'permisos' => ['ver_configuracion' => 1]];
    [$estado, $html] = vistaAuditoria();
    verificarVistaAuditoria($estado === 403 && !str_contains($html, 'script'), 'Se permitió consultar el historial a otro perfil.');
    $_SESSION['perfil_id'] = 1;
    [$estado, $html] = vistaAuditoria();
    verificarVistaAuditoria($estado === 200 && str_contains($html, '&lt;script&gt;')
        && !str_contains($html, '<script>alert(1)</script>') && str_contains($html, 'Auditoría de actividad'),
        'No se presentó el historial de forma segura al administrador.');
    for ($i = 0; $i < 50; $i++) {
        $stmt->execute(['entrada', 'sesion', '{}']);
    }
    [$estado, $html] = vistaAuditoria();
    verificarVistaAuditoria($estado === 200 && str_contains($html, 'Página 1 de 2')
        && str_contains($html, '/auditoria?pagina=2#contenido') && !str_contains($html, '&lt;script&gt;'),
        'La primera página no limita correctamente los resultados.');
    $_GET['pagina'] = '2';
    [$estado, $html] = vistaAuditoria();
    verificarVistaAuditoria($estado === 200 && str_contains($html, 'Página 2 de 2')
        && str_contains($html, '&lt;script&gt;'), 'No se puede consultar el historial anterior.');
    $_GET['pagina'] = 'no-valida';
    [$estado] = vistaAuditoria();
    verificarVistaAuditoria($estado === 400, 'Se aceptó una página no válida.');
    unset($_GET['pagina']);
    $db->exec('DROP TABLE plugin_auditoria_eventos');
    [$estado, $html] = vistaAuditoria();
    verificarVistaAuditoria($estado === 503 && str_contains($html, 'No se pudo cargar la auditoría'),
        'No se mostró el fallo de la tabla de auditoría.');
    echo "OK: acceso restringido, salida escapada y fallo explícito de auditoría.\n";
} finally {
    if ($creada) {
        $db->exec("DROP DATABASE `$base`");
    }
}
