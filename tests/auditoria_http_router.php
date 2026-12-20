<?php

define('ROOT_PATH', dirname(__DIR__));
define('URL_ROOT', '');
define('DB_NAME', 'base_de_prueba');
define('CCSM_DISTRIBUTION', true);
define('CCSM_AUDITORIA_ACTIVA', true);

class Database
{
    public static function conectarServidor(): PDO
    {
        throw new PDOException('Fallo de prueba.');
    }
}

class Demo
{
    public static function activa(): bool
    {
        return false;
    }

    public static function terminar(): void
    {
    }
}

session_start();
require ROOT_PATH . '/src/Controllers/AuthController.php';
$ruta = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (str_starts_with($ruta, '/css/') || str_starts_with($ruta, '/js/')) {
    return false;
}
if ($ruta === '/vista-prueba' || $ruta === '/auditoria') {
    $_SESSION['user_id'] = 1;
    $_SESSION['perfil_id'] = 1;
    $_SESSION['idioma'] = 'es';
    $_SESSION['permisos'] = [];
    $vista = new class extends Controller {
        protected function viewPath($view)
        {
            return ROOT_PATH . '/plugins/auditoria/index.php';
        }
    };
    $vista->render('auditoria/index', [
        'titulo' => 'Auditoría de actividad - GreenPower', 'activa' => true,
        'pagina' => ($_GET['pagina'] ?? '') === '2' ? 2 : 1, 'paginas' => 2,
        'eventos' => [[
            'fecha_utc' => '2026-01-01 12:00:00', 'usuario_id' => 1,
            'accion' => 'modificacion', 'entidad' => 'cuotas', 'registro_id' => 1,
            'detalle' => ['importe' => ['antes' => '10.00', 'despues' => '15.00']],
        ]],
    ]);
} elseif ($ruta === '/preparar') {
    $_SESSION['user_id'] = 1;
    $_SESSION['perfil_id'] = 1;
    echo 'Preparado';
} elseif ($ruta === '/salida-prueba') {
    (new AuthController())->logout();
} elseif ($ruta === '/login') {
    (new AuthController())->showLogin();
} else {
    http_response_code(404);
}
