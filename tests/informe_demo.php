<?php

define('ROOT_PATH', dirname(__DIR__));

class Demo
{
    public static $activa = false;
    public static function activa() { return self::$activa; }
}

class RegistroDemo
{
    public static function informe($pagina) { return ['pagina' => $pagina]; }
}

require ROOT_PATH . '/src/Controllers/InformeDemoController.php';

class InformeDemoPrueba extends InformeDemoController
{
    public $datos;
    public function render($vista, $datos = []) { $this->datos = $datos; }
}

$_SESSION = ['perfil_id' => 1];
foreach ([1, ' 2 ', "1\0"] as $pagina) {
    $_GET = ['pagina' => $pagina];
    http_response_code(200);
    $controller = new InformeDemoPrueba();
    $controller->demo();
    if (http_response_code() !== 200 || $controller->datos['registro']['pagina'] !== (int) $pagina) {
        throw new RuntimeException('No se pudo consultar la página de la demo.');
    }
}
foreach ([0, -1, [], "1\0x", 'abc'] as $pagina) {
    $_GET = ['pagina' => $pagina];
    http_response_code(200);
    $controller = new InformeDemoPrueba();
    $controller->demo();
    if (http_response_code() !== 400 || isset($controller->datos['registro'])) {
        throw new RuntimeException('Se aceptó una página inválida.');
    }
}
$_GET = [];
foreach ([['perfil_id' => 2], ['perfil_id' => 1]] as $index => $sesion) {
    $_SESSION = $sesion;
    Demo::$activa = $index === 1;
    http_response_code(200);
    $controller = new InformeDemoPrueba();
    $controller->demo();
    if (http_response_code() !== 403 || isset($controller->datos['registro'])) {
        throw new RuntimeException('Se permitió acceso no autorizado a la demo.');
    }
}
echo "OK: seguimiento demo independiente, paginación y permisos.\n";
