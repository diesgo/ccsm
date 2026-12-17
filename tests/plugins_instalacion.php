<?php

require_once __DIR__ . '/../core/InstaladorPlugins.php';

function comprobarPlugin(bool $valor, string $mensaje): void
{
    if (!$valor) {
        throw new RuntimeException($mensaje);
    }
}

function borrarPrueba(string $ruta): void
{
    if (is_dir($ruta)) {
        foreach (new FilesystemIterator($ruta) as $entrada) {
            borrarPrueba($entrada->getPathname());
        }
        if (!rmdir($ruta)) {
            throw new RuntimeException('No se pudo limpiar la prueba.');
        }
    } elseif (!unlink($ruta)) {
        throw new RuntimeException('No se pudo limpiar un archivo de prueba.');
    }
}

$raiz = sys_get_temp_dir() . '/ccsm_plugins_test_' . bin2hex(random_bytes(12));
if (!mkdir($raiz, 0700)) {
    throw new RuntimeException('No se pudo crear el entorno de prueba.');
}
try {
    $paquetes = dirname(__DIR__) . '/public/descargas/plugins/';
    foreach (InstaladorPlugins::nombres() as $plugin) {
        $zip = $paquetes . 'GreenPower-CCSM-plugin-' . $plugin . '.zip';
        $firma = file_get_contents($zip . '.sig');
        comprobarPlugin($firma !== false, 'Falta la firma de ' . $plugin);
        InstaladorPlugins::instalar($raiz, $plugin, $zip, $firma);
        comprobarPlugin(is_dir($raiz . '/plugins/' . $plugin), 'No se instaló ' . $plugin);
        InstaladorPlugins::instalar($raiz, $plugin, $zip, $firma);
        comprobarPlugin(count(glob($raiz . '/plugins/.respaldo-' . $plugin . '-*')) === 1, 'No se conservó el respaldo.');
    }

    $ticket = $paquetes . 'GreenPower-CCSM-plugin-tickets.zip';
    $alterado = $raiz . '/alterado.zip';
    comprobarPlugin(copy($ticket, $alterado), 'No se pudo copiar el paquete de prueba.');
    comprobarPlugin(file_put_contents($alterado, 'alterado', FILE_APPEND) !== false, 'No se pudo alterar el paquete.');
    try {
        InstaladorPlugins::instalar($raiz, 'tickets', $alterado, file_get_contents($ticket . '.sig'));
        throw new RuntimeException('Se aceptó un paquete alterado.');
    } catch (RuntimeException $error) {
        comprobarPlugin(strpos($error->getMessage(), 'firma del paquete no es válida') !== false, 'Error inesperado para un paquete alterado.');
        comprobarPlugin(is_file($raiz . '/plugins/tickets/TicketController.php'), 'El paquete alterado modificó la instalación.');
    }
    try {
        InstaladorPlugins::instalar($raiz, 'tickets', $ticket, file_get_contents($ticket . '.sig') . 'x');
        throw new RuntimeException('Se aceptó una firma incorrecta.');
    } catch (InvalidArgumentException $error) {
        comprobarPlugin(is_file($raiz . '/plugins/tickets/TicketController.php'), 'La firma inválida alteró la instalación.');
    }
    try {
        InstaladorPlugins::instalar($raiz, 'informes', $ticket, file_get_contents($ticket . '.sig'));
        throw new RuntimeException('Se aceptó un plugin distinto al seleccionado.');
    } catch (RuntimeException $error) {
        comprobarPlugin(strpos($error->getMessage(), 'ruta no permitida') !== false, 'Error inesperado para un plugin distinto.');
    }

    $claves = FirmaPaquetes::generarClaves();
    $malicioso = $raiz . '/malicioso.zip';
    $archivo = new ZipArchive();
    comprobarPlugin($archivo->open($malicioso, ZipArchive::CREATE) === true, 'No se pudo preparar el ZIP de prueba.');
    $archivo->addFromString('plugins/tickets/../../fuera.php', 'incorrecto');
    $archivo->close();
    $firmaMaliciosa = FirmaPaquetes::firmar($malicioso, $claves['privada']);
    try {
        InstaladorPlugins::instalar($raiz, 'tickets', $malicioso, $firmaMaliciosa, $claves['publica']);
        throw new RuntimeException('Se aceptó una ruta insegura.');
    } catch (RuntimeException $error) {
        comprobarPlugin(strpos($error->getMessage(), 'ruta no permitida') !== false, 'Error inesperado para una ruta insegura.');
        comprobarPlugin(!file_exists($raiz . '/fuera.php'), 'La extracción salió del plugin.');
    }
    sodium_memzero($claves['privada']);
    echo "OK: plugins firmados, actualizaciones, firmas inválidas y rutas inseguras.\n";
} finally {
    borrarPrueba($raiz);
}
