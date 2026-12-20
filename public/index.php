<?php
// /public/index.php - LÍNEA 1 ABSOLUTA EN DESARROLLO LOCAL
define('CCSM_DISTRIBUTION', is_file(dirname(__DIR__) . '/config/distribution.php'));

// Algunos hostings envían install.php al router general aunque exista una
// regla específica en .htaccess. En ese caso, abrir el instalador desde aquí.
if (isset($_GET['url']) && trim((string) $_GET['url'], '/') === 'install.php') {
    require __DIR__ . '/install.php';
    exit;
}

if (!is_file(dirname(__DIR__) . '/config/config.php')) {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $publicEntry = '/public/index.php';
    $appPath = substr($scriptName, -strlen($publicEntry)) === $publicEntry
        ? substr($scriptName, 0, -strlen($publicEntry))
        : rtrim(dirname($scriptName), '/');
    header('Location: ' . $appPath . '/install.php', true, 302);
    exit;
}

// 🌟 APERTURA DE BÚFER OBLIGATORIA: Empaqueta el HTML para evitar pantallas en blanco en red
if (session_status() === PHP_SESSION_NONE) {
    ob_start(); 
}

// 1. Cargamos el motor de almacenamiento de sesiones privado (o tu bloque de sesiones actual)
$rutaSesionesPrivada = dirname(__DIR__) . '/sessions_temp';
if (!is_dir($rutaSesionesPrivada)) {
    mkdir($rutaSesionesPrivada, 0777, true);
}
session_save_path($rutaSesionesPrivada);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

// ====================================================================
// (AQUÍ DEBAJO SE QUEDA TU REQUERIMIENTO DEL ENRUTADOR Y EL MAPA DE RUTAS)
// ====================================================================

// 2. Cargar los cimientos globales del sistema (define APP_ENV, DB_*, URL_ROOT, ROOT_PATH)
require_once dirname(__DIR__) . '/config/config.php';

// 3. Reportar errores según el entorno: en local se muestran en pantalla; en producción se ocultan
//    al visitante y se registran en /logs/php_errors.log (el instalador fija APP_ENV='production')
if (defined('APP_ENV') && APP_ENV === 'production') {
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', ROOT_PATH . '/logs/php_errors.log');
} else {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
}
error_reporting(E_ALL);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/core/Idioma.php';
require_once dirname(__DIR__) . '/core/Demo.php';
require_once dirname(__DIR__) . '/core/AnaliticaDemo.php';
require_once dirname(__DIR__) . '/core/Router.php';
require_once dirname(__DIR__) . '/core/PluginTickets.php';
require_once dirname(__DIR__) . '/core/PluginFacturas.php';
require_once dirname(__DIR__) . '/core/PluginInformes.php';
require_once dirname(__DIR__) . '/core/PluginCompras.php';
require_once dirname(__DIR__) . '/core/PluginAlertas.php';
require_once dirname(__DIR__) . '/core/Auditoria.php';

$rutaAuditoria = strtolower(trim(trim((string) ($_GET['url'] ?? '')), '/'));
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
    && in_array($rutaAuditoria, ['compras/guardar', 'alertas-cuotas/guardar',
        'alertas-cuotas/pagar', 'alertas-cuotas/corregir', 'control-inventario/guardar'], true)) {
    try {
        Auditoria::comprobarPlugins(ROOT_PATH);
    } catch (RuntimeException $e) {
        error_log('Auditoría: ' . $e->getMessage());
        http_response_code(503);
        exit('La auditoría requiere actualizar los plugins instalados. Consulta el registro del servidor.');
    }
}

if (Demo::activa()) {
    try {
        Demo::validarSesion();
        Database::getConnection();
    } catch (RuntimeException $e) {
        error_log('Sesión demo no disponible: ' . $e->getMessage());
        $registroId = $_SESSION['demo']['registro_id'] ?? null;
        $csrfSalida = $_SESSION['demo_salida_csrf'] ?? null;
        $contactoContexto = array_intersect_key($_SESSION, array_flip(['contacto_csrf', 'contacto_ultimo_envio', 'idioma']));
        try {
            Demo::terminar();
        } catch (PDOException | RuntimeException $limpieza) {
            error_log('Error al limpiar demo: ' . $limpieza->getMessage());
            http_response_code(503);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'La demo no está disponible y no se pudo eliminar su entorno. Contacta con el administrador.']);
            exit;
        }
        $_SESSION = ['demo_error' => $e->getMessage()] + $contactoContexto;
        if ($registroId !== null) {
            $_SESSION['demo_salida_id'] = $registroId;
            if (is_string($csrfSalida)) {
                $_SESSION['demo_salida_csrf'] = $csrfSalida;
            }
        }
        session_regenerate_id(true);
        $urlDemo = trim($_GET['url'] ?? '', '/');
        $procesarSalida = ($registroId !== null && $urlDemo === 'demo/salir') || $urlDemo === 'contacto';
        if (!$procesarSalida && in_array($urlDemo, ['dispensario/socio', 'dispensario/recargar', 'dispensario/cobrar'], true)) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => $e->getMessage() . ' Vuelve a entrar en la demo.']);
        } elseif (!$procesarSalida) {
            header('Location: ' . URL_ROOT . ($registroId !== null ? '/demo/salir' : '/login'));
        }
        if (!$procesarSalida) {
            exit;
        }
    }
}

// 4. Instanciar el Enrutador Único
AnaliticaDemo::registrarPeticion($_GET['url'] ?? '', $_SERVER['REQUEST_METHOD']);
$router = new Router();

// 5. --- MAPA DE RUTAS REGISTRADAS DEL SISTEMA SANEADO ---

// Módulo de Inicio / Dashboard
$router->get('', 'HomeController@index');
$controladorAuditoria = ROOT_PATH . '/plugins/auditoria/AuditoriaController.php';
if (is_file($controladorAuditoria)) {
    $router->get('auditoria', static function () use ($controladorAuditoria) {
        require_once $controladorAuditoria;
        (new AuditoriaController())->index();
    });
}
$controladorCopias = ROOT_PATH . '/plugins/copias_seguridad/CopiasSeguridadController.php';
if (is_file($controladorCopias)) {
    foreach ([['get', 'copias-seguridad', 'index'],
        ['post', 'copias-seguridad/crear', 'crear'],
        ['get', 'copias-seguridad/descargar', 'descargar'],
        ['post', 'copias-seguridad/eliminar', 'eliminar']] as [$metodo, $ruta, $accion]) {
        $router->$metodo($ruta, static function () use ($controladorCopias, $accion) {
            require_once $controladorCopias;
            (new CopiasSeguridadController())->$accion();
        });
    }
}
$controladorAlertas = PluginAlertas::controlador('cuotas');
if ($controladorAlertas !== null) {
    foreach ([['get', 'alertas-cuotas', 'index'], ['post', 'alertas-cuotas/guardar', 'guardar'], ['post', 'alertas-cuotas/pagar', 'pagar'], ['post', 'alertas-cuotas/corregir', 'corregir']] as [$metodo, $ruta, $accion]) {
        $router->$metodo($ruta, static function () use ($controladorAlertas, $accion) {
            require_once $controladorAlertas;
            (new AlertasCuotasController())->$accion();
        });
    }
}
$controladorInventario = PluginAlertas::controlador('inventario');
if ($controladorInventario !== null) {
    foreach ([['get', 'control-inventario', 'index'], ['post', 'control-inventario/guardar', 'guardar']] as [$metodo, $ruta, $accion]) {
        $router->$metodo($ruta, static function () use ($controladorInventario, $accion) {
            require_once $controladorInventario;
            (new ControlInventarioController())->$accion();
        });
    }
}
$controladorInforme = PluginInformes::controlador();
if ($controladorInforme !== null) {
    $router->get('informes', static function () use ($controladorInforme) {
        require_once $controladorInforme;
        (new InformeController())->index();
    });
}
$router->get('informes/demo', 'InformeDemoController@demo');

// Módulo de Autenticación y Sesiones
$router->get('login', 'AuthController@showLogin');
$router->post('login', 'AuthController@login');
$router->get('inicio', 'SitioController@inicio');
$router->get('descargar', 'SitioController@descargas');
$router->get('demo', 'AuthController@showDemo');
$router->post('idioma', 'IdiomaController@cambiar');
$router->get('logout', 'AuthController@logout');
$router->post('demo/entrar', 'AuthController@demo');
$router->get('demo/imagen', 'DemoController@imagen');
$router->get('demo/salir', 'DemoController@salir');
$router->post('demo/salir', 'DemoController@finalizar');
$router->post('demo/actividad', 'DemoController@actividad');
$router->get('contacto', 'ContactoController@index');
$router->post('contacto', 'ContactoController@enviar');
$router->get('contacto/bandeja', 'ContactoController@bandeja');
$router->post('contacto/leido', 'ContactoController@leido');

// Módulo de Socios
$router->get('socios', 'SocioController@index');
$router->get('socios/nuevo', 'SocioController@create');
$router->post('socios/guardar', 'SocioController@store');
$router->get('socios/editar', 'SocioController@edit');
$router->post('socios/actualizar', 'SocioController@update');

// Módulo de Productos
$router->get('productos', 'ProductoController@index');
$router->get('productos/nuevo', 'ProductoController@create');
$router->post('productos/guardar', 'ProductoController@store');
$router->get('productos/editar', 'ProductoController@edit');
$router->post('productos/actualizar', 'ProductoController@update');

// 🌟 REPARACIÓN ATÓMICA DE PERSONAL: Unificamos la sintaxis con '@' y mapeamos con tu UserController
// Módulo de Personal - ACEPTA TANTO USUARIOS COMO PERSONAL
$router->get('usuarios', 'UserController@index');
$router->get('personal', 'UserController@index'); // 🌟 ALIAS NUEVO: Levanta el listado si piden /personal

$router->get('usuarios/nuevo', 'UserController@create');
$router->get('personal/nuevo', 'UserController@create'); // 🌟 ALIAS NUEVO

$router->post('usuarios/guardar', 'UserController@store');
$router->post('personal/guardar', 'UserController@store'); // 🌟 ALIAS NUEVO

$router->get('usuarios/editar', 'UserController@edit');
$router->get('personal/editar', 'UserController@edit');

$router->post('usuarios/actualizar', 'UserController@update');
$router->post('personal/actualizar', 'UserController@update');

// Módulo de Roles y Permisos - COMPATIBLE CON AMBAS URLS
$router->get('perfiles', 'PerfilController@index');
$router->get('roles', 'PerfilController@index'); // 🌟 ALIAS DE RESCATE: Si piden /roles, abre el listado

$router->get('perfiles/editar', 'PerfilController@edit');
$router->get('roles/editar', 'PerfilController@edit'); // 🌟 ALIAS DE RESCATE: Si piden /roles/editar, abre la edición

$router->post('perfiles/actualizar', 'PerfilController@update');
$router->post('roles/actualizar', 'PerfilController@update'); // 🌟 ALIAS DE RESCATE

$router->post('perfiles/guardar', 'PerfilController@store');
$router->post('roles/guardar', 'PerfilController@store');

// Módulo del Dispensario TPV
$router->get('dispensario', 'DispensarioController@index');
$router->get('dispensario/socio', 'DispensarioController@obtenerSocio');
$router->post('dispensario/recargar', 'DispensarioController@recargarSaldo');
$router->post('dispensario/cobrar', 'DispensarioController@cobrar');
$router->get('dispensario/anular', 'DispensarioController@anularVenta');
$controladorFactura = PluginFacturas::controlador();
if ($controladorFactura !== null) {
    $router->get('dispensario/factura', static function () use ($controladorFactura) {
        require_once $controladorFactura;
        (new FacturaController())->generarA4();
    });
}
$controladorTicket = PluginTickets::controlador();
if ($controladorTicket !== null) {
    $router->get('dispensario/ticket', static function () use ($controladorTicket) {
        require_once $controladorTicket;
        (new TicketController())->imprimir();
    });
}

// Módulo de Categorías
$router->get('categorias', 'CategoriaController@index');
$router->post('categorias/guardar', 'CategoriaController@store');
$router->get('categorias/editar', 'CategoriaController@edit');
$router->post('categorias/actualizar', 'CategoriaController@update');

// Módulo de Variedades
$router->get('variedades', 'VariedadController@index');
$router->post('variedades/guardar', 'VariedadController@store');
$router->get('variedades/editar', 'VariedadController@edit');
$router->post('variedades/actualizar', 'VariedadController@update');

// Módulo opcional de compras y proveedores
if (PluginCompras::disponible()) {
    $rutasCompras = [
        ['get', 'proveedores', 'Proveedor', 'index'],
        ['post', 'proveedores/guardar', 'Proveedor', 'store'],
        ['get', 'proveedores/editar', 'Proveedor', 'edit'],
        ['post', 'proveedores/actualizar', 'Proveedor', 'update'],
        ['get', 'compras', 'Compra', 'index'],
        ['get', 'compras/crear', 'Compra', 'crear'],
        ['post', 'compras/guardar', 'Compra', 'guardar'],
    ];
    foreach ($rutasCompras as [$metodo, $ruta, $nombre, $accion]) {
        $controlador = PluginCompras::controlador($nombre);
        $router->$metodo($ruta, static function () use ($controlador, $nombre, $accion) {
            if (!is_file($controlador)) {
                error_log('Plugin de compras incompleto: falta ' . $nombre . 'Controller.php.');
                http_response_code(503);
                exit('El plugin de compras está incompleto. Contacta con el administrador.');
            }
            require_once $controlador;
            $clase = $nombre . 'Controller';
            (new $clase())->$accion();
        });
    }
}

// Módulo Administrativo de Cuotas (CRUD) - EXCLUSIVO SUPERVISIÓN
$router->get('cuotas', 'CuotaController@index');
$router->get('cuotas/nuevo', 'CuotaController@create');
$router->post('cuotas/guardar', 'CuotaController@store');
$router->get('cuotas/editar', 'CuotaController@edit');
$router->post('cuotas/actualizar', 'CuotaController@update');


// Administración de comportamiento de caja
$router->get('configuracion', 'ConfiguracionController@index');
$router->post('configuracion/guardar', 'ConfiguracionController@guardar');
$router->post('configuracion/instalar-plugin', 'ConfiguracionController@instalarPlugin');

// 🌟 CAPTURA ESTÁNDAR PARA ENTORNO LOCAL
$url = $_GET['url'] ?? '';
$url = trim($url, '/');

// Despachamos directamente a los controladores de mostrador
$router->dispatch($url);
// 7. Liberar el búfer de salida y enviar el HTML al navegador
ob_end_flush();
?>