<?php

$raiz = sys_get_temp_dir() . '/ccsm_informe_menu_' . bin2hex(random_bytes(12));
if (!mkdir($raiz, 0700) || !mkdir($raiz . '/plugins', 0700) || !mkdir($raiz . '/plugins/informes', 0700)) {
    throw new RuntimeException('No se pudo preparar el entorno aislado.');
}
define('ROOT_PATH', $raiz);
define('URL_ROOT', '');
require __DIR__ . '/../core/Permissions.php';

class Demo
{
    public static $activa = false;
    public static function activa() { return self::$activa; }
}

try {
    $_SESSION = ['perfil_id' => 1];
    $rutas = array_column(Permissions::administrationGroups([])['Control'], 'url');
    if (in_array('/informes', $rutas, true) || !in_array('/informes/demo', $rutas, true)) {
        throw new RuntimeException('El seguimiento de la demo no está accesible sin el plugin.');
    }
    $error = 'Prueba';
    ob_start();
    include __DIR__ . '/../src/Views/informes/demo.php';
    $html = ob_get_clean();
    if (strpos($html, 'Volver al panel') === false || strpos($html, 'Volver a informes') !== false) {
        throw new RuntimeException('El enlace de vuelta apunta a informes ausentes.');
    }
    if (file_put_contents($raiz . '/plugins/informes/InformeController.php', '<?php') === false) {
        throw new RuntimeException('No se pudo simular el plugin.');
    }
    $rutas = array_column(Permissions::administrationGroups([])['Control'], 'url');
    if (!in_array('/informes', $rutas, true) || in_array('/informes/demo', $rutas, true)) {
        throw new RuntimeException('El menú no conserva la navegación con el plugin instalado.');
    }
    ob_start();
    include __DIR__ . '/../src/Views/informes/demo.php';
    $html = ob_get_clean();
    if (strpos($html, 'Volver a informes') === false) {
        throw new RuntimeException('No se puede volver al plugin desde el seguimiento de la demo.');
    }
    Demo::$activa = true;
    unlink($raiz . '/plugins/informes/InformeController.php');
    $rutas = array_column(Permissions::administrationGroups([])['Control'], 'url');
    if (in_array('/informes/demo', $rutas, true)) {
        throw new RuntimeException('La sesión demo puede ver el seguimiento real.');
    }
} finally {
    $controlador = $raiz . '/plugins/informes/InformeController.php';
    if (is_file($controlador)) {
        unlink($controlador);
    }
    rmdir($raiz . '/plugins/informes');
    rmdir($raiz . '/plugins');
    rmdir($raiz);
}
echo "OK: navegación de la demo con y sin el plugin de informes.\n";
