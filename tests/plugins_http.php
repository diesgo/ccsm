<?php

if (PHP_SAPI === 'cli-server') {
    define('ROOT_PATH', getenv('CCSM_PLUGIN_TEST_ROOT'));
    define('URL_ROOT', '');
    define('CCSM_DISTRIBUTION', ($_GET['edicion'] ?? '') !== 'oficial');
    $_SESSION = [
        'perfil_id' => 2,
        'permisos' => ['edit_configuracion' => ($_GET['usuario'] ?? '') === 'editor' ? 1 : 0],
        'plugins_csrf' => 'token-de-prueba',
    ];
    require ROOT_PATH . '/src/Controllers/ConfiguracionController.php';
    (new ConfiguracionController())->instalarPlugin();
    return;
}

function eliminarFixture(string $ruta): void
{
    if (is_dir($ruta)) {
        foreach (new FilesystemIterator($ruta) as $entrada) {
            eliminarFixture($entrada->getPathname());
        }
        if (!rmdir($ruta)) {
            throw new RuntimeException('No se pudo limpiar el directorio de prueba.');
        }
    } elseif (!unlink($ruta)) {
        throw new RuntimeException('No se pudo limpiar un archivo de prueba.');
    }
}

function enviarPlugin(string $url, string $csrf): int
{
    $limite = 'ccsm' . bin2hex(random_bytes(12));
    $zip = __DIR__ . '/../public/descargas/plugins/GreenPower-CCSM-plugin-tickets.zip';
    $campos = ['csrf' => $csrf, 'origen' => 'archivo', 'plugin' => 'tickets'];
    $cuerpo = '';
    foreach ($campos as $nombre => $valor) {
        $cuerpo .= "--$limite\r\nContent-Disposition: form-data; name=\"$nombre\"\r\n\r\n$valor\r\n";
    }
    foreach (['paquete' => $zip, 'firma' => $zip . '.sig'] as $nombre => $archivo) {
        $contenido = file_get_contents($archivo);
        if ($contenido === false) {
            throw new RuntimeException('Falta el paquete de prueba.');
        }
        $cuerpo .= "--$limite\r\nContent-Disposition: form-data; name=\"$nombre\"; filename=\"archivo\"\r\n"
            . "Content-Type: application/octet-stream\r\n\r\n" . $contenido . "\r\n";
    }
    $cuerpo .= "--$limite--\r\n";
    $contexto = stream_context_create(['http' => [
        'method' => 'POST', 'header' => "Content-Type: multipart/form-data; boundary=$limite\r\n",
        'content' => $cuerpo, 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 10,
    ]]);
    $respuesta = file_get_contents($url, false, $contexto);
    if ($respuesta === false || !preg_match('/^HTTP\/\S+ (\d+)/', $http_response_header[0] ?? '', $coincidencias)) {
        throw new RuntimeException('No se pudo consultar el servidor de prueba.');
    }
    if ((int) $coincidencias[1] === 200) {
        throw new RuntimeException('Respuesta inesperada: ' . substr($respuesta, 0, 1000));
    }
    return (int) $coincidencias[1];
}

function comprobarVistaPlugins(): void
{
    if (!defined('URL_ROOT')) {
        define('URL_ROOT', '');
    }
    $_SESSION['plugins_csrf'] = 'token-de-prueba';
    $pluginsDistribucion = true;
    $puedeEditar = true;
    $mensajePlugins = ['ok' => false, 'texto' => 'No se pudo instalar.'];
    ob_start();
    require __DIR__ . '/../src/Views/configuracion/index.php';
    $html = ob_get_clean();
    foreach ([
        '/role="alert"[^>]*id="error-plugin"[^>]*tabindex="-1"/',
        '/getElementById\\(\\x27error-plugin\\x27\\)\\.focus\\(\\)/',
        '/name="origen" value="catalogo" formnovalidate/',
        '/id="paquete-plugin"[^>]*aria-describedby="archivos-plugin-ayuda" required/',
        '/id="firma-plugin"[^>]*aria-describedby="archivos-plugin-ayuda" required/',
    ] as $patron) {
        if (!preg_match($patron, $html)) {
            throw new RuntimeException('Falta una indicación accesible en el formulario de plugins.');
        }
    }
    $mensajePlugins = ['ok' => true, 'texto' => 'Instalado.'];
    ob_start();
    require __DIR__ . '/../src/Views/configuracion/index.php';
    $html = ob_get_clean();
    if (strpos($html, 'role="status"') === false || strpos($html, 'id="error-plugin"') !== false) {
        throw new RuntimeException('El mensaje de éxito se presentó como un error.');
    }
}

comprobarVistaPlugins();

$raiz = sys_get_temp_dir() . '/ccsm_plugins_http_' . bin2hex(random_bytes(12));
if (!mkdir($raiz, 0700)) {
    throw new RuntimeException('No se pudo crear el entorno de prueba.');
}
$servidor = null;
try {
    foreach (['core', 'src', 'src/Controllers', 'src/Models'] as $carpeta) {
        if (!mkdir($raiz . '/' . $carpeta, 0700)) {
            throw new RuntimeException('No se pudo preparar el entorno.');
        }
    }
    foreach (['core/Controller.php', 'core/Idioma.php', 'core/Permissions.php', 'core/PluginTickets.php',
              'core/PluginFacturas.php', 'core/PluginInformes.php', 'core/PluginCompras.php', 'core/PluginAlertas.php', 'core/FirmaPaquetes.php',
              'core/InstaladorPlugins.php', 'src/Controllers/ConfiguracionController.php',
              'src/Models/Configuracion.php'] as $archivo) {
        if (!copy(dirname(__DIR__) . '/' . $archivo, $raiz . '/' . $archivo)) {
            throw new RuntimeException('No se pudo copiar el código de prueba.');
        }
    }
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    if ($socket === false) {
        throw new RuntimeException('No se pudo reservar un puerto de prueba.');
    }
    $direccion = stream_socket_get_name($socket, false);
    fclose($socket);
    $entorno = array_merge(getenv(), ['CCSM_PLUGIN_TEST_ROOT' => $raiz]);
    $comando = [PHP_BINARY, '-d', 'extension_dir=' . ini_get('extension_dir'),
        '-d', 'extension=zip', '-d', 'extension=sodium', '-S', $direccion, __FILE__];
    $servidor = proc_open($comando, [0 => ['pipe', 'r'], 1 => ['file', $raiz . '/servidor.log', 'a'],
        2 => ['file', $raiz . '/servidor.log', 'a']], $tuberias, $raiz, $entorno);
    if (!is_resource($servidor)) {
        throw new RuntimeException('No se pudo iniciar el servidor de prueba.');
    }
    fclose($tuberias[0]);
    $listo = false;
    for ($i = 0; $i < 50; $i++) {
        $conexion = @stream_socket_client('tcp://' . $direccion, $errno, $error, 0.1);
        if ($conexion !== false) {
            fclose($conexion);
            $listo = true;
            break;
        }
        usleep(100000);
    }
    if (!$listo) {
        throw new RuntimeException('El servidor de prueba no arrancó: ' . file_get_contents($raiz . '/servidor.log'));
    }
    $url = 'http://' . $direccion . '/';
    foreach ([
        ['?usuario=consulta', 'token-de-prueba', 403],
        ['?usuario=editor', 'incorrecto', 403],
        ['?usuario=editor&edicion=oficial', 'token-de-prueba', 404],
        ['?usuario=editor', 'token-de-prueba', 302],
    ] as [$parametros, $token, $esperado]) {
        $estado = enviarPlugin($url . $parametros, $token);
        if ($estado !== $esperado) {
            throw new RuntimeException('Estado HTTP inesperado: ' . $estado . ', se esperaba ' . $esperado);
        }
    }
    if (!is_file($raiz . '/plugins/tickets/TicketController.php')) {
        throw new RuntimeException('La subida no instaló el plugin.');
    }
    echo "OK: permisos, CSRF, edición y subida HTTP firmada.\n";
} finally {
    if (is_resource($servidor)) {
        proc_terminate($servidor);
        proc_close($servidor);
    }
    eliminarFixture($raiz);
}
