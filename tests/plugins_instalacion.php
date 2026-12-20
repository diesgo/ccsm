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
    foreach (['tickets', 'facturas', 'informes'] as $plugin) {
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
    foreach (['alertas_cuotas' => 'AlertasCuotas', 'control_inventario' => 'ControlInventario'] as $plugin => $modelo) {
        comprobarPlugin(in_array($plugin, InstaladorPlugins::nombres(), true), 'Falta el plugin ' . $plugin);
        $ruta = $raiz . '/' . $plugin . '.zip';
        $archivo = new ZipArchive();
        comprobarPlugin($archivo->open($ruta, ZipArchive::CREATE) === true, 'No se pudo preparar el paquete.');
        foreach (['.htaccess', $modelo . 'Controller.php', $modelo . '.php', 'index.php', 'migracion.sql'] as $nombre) {
            comprobarPlugin($archivo->addFile(dirname(__DIR__) . '/plugins/' . $plugin . '/' . $nombre, 'plugins/' . $plugin . '/' . $nombre), 'No se pudo añadir un archivo.');
        }
        $archivo->close();
        InstaladorPlugins::instalar($raiz, $plugin, $ruta, FirmaPaquetes::firmar($ruta, $claves['privada']), $claves['publica']);
        comprobarPlugin(is_file($raiz . '/plugins/' . $plugin . '/migracion.sql'), 'No se instaló la migración.');
        $incompleto = $raiz . '/' . $plugin . '-incompleto.zip';
        $archivo = new ZipArchive();
        comprobarPlugin($archivo->open($incompleto, ZipArchive::CREATE) === true, 'No se pudo preparar el paquete incompleto.');
        $archivo->addFile(dirname(__DIR__) . '/plugins/' . $plugin . '/.htaccess', 'plugins/' . $plugin . '/.htaccess');
        $archivo->addFile(dirname(__DIR__) . '/plugins/' . $plugin . '/' . $modelo . 'Controller.php', 'plugins/' . $plugin . '/' . $modelo . 'Controller.php');
        $archivo->close();
        try {
            InstaladorPlugins::instalar($raiz, $plugin, $incompleto, FirmaPaquetes::firmar($incompleto, $claves['privada']), $claves['publica']);
            throw new RuntimeException('Se aceptó un plugin incompleto.');
        } catch (RuntimeException $error) {
            comprobarPlugin(strpos($error->getMessage(), 'plugin está incompleto') !== false, 'Error inesperado para plugin incompleto: ' . $error->getMessage());
            comprobarPlugin(is_file($raiz . '/plugins/' . $plugin . '/migracion.sql'), 'El paquete incompleto modificó el plugin.');
        }
    }
    comprobarPlugin(in_array('auditoria', InstaladorPlugins::nombres(), true), 'Falta el plugin de auditoría.');
    $rutaAuditoria = $raiz . '/auditoria.zip';
    $archivo = new ZipArchive();
    comprobarPlugin($archivo->open($rutaAuditoria, ZipArchive::CREATE) === true, 'No se pudo preparar auditoría.');
    foreach (['.htaccess', 'AuditoriaController.php', 'index.php', 'migracion.sql'] as $nombre) {
        comprobarPlugin($archivo->addFile(dirname(__DIR__) . '/plugins/auditoria/' . $nombre, 'plugins/auditoria/' . $nombre), 'No se pudo añadir auditoría.');
    }
    $archivo->close();
    InstaladorPlugins::instalar($raiz, 'auditoria', $rutaAuditoria,
        FirmaPaquetes::firmar($rutaAuditoria, $claves['privada']), $claves['publica']);
    comprobarPlugin(is_file($raiz . '/plugins/auditoria/migracion.sql'), 'No se instaló auditoría.');
    $incompleto = $raiz . '/auditoria-incompleta.zip';
    $archivo = new ZipArchive();
    comprobarPlugin($archivo->open($incompleto, ZipArchive::CREATE) === true, 'No se pudo preparar auditoría incompleta.');
    foreach (['.htaccess', 'AuditoriaController.php'] as $nombre) {
        $archivo->addFile(dirname(__DIR__) . '/plugins/auditoria/' . $nombre, 'plugins/auditoria/' . $nombre);
    }
    $archivo->close();
    try {
        InstaladorPlugins::instalar($raiz, 'auditoria', $incompleto,
            FirmaPaquetes::firmar($incompleto, $claves['privada']), $claves['publica']);
        throw new RuntimeException('Se aceptó un plugin de auditoría incompleto.');
    } catch (RuntimeException $error) {
        comprobarPlugin(strpos($error->getMessage(), 'plugin está incompleto') !== false, 'Error inesperado en auditoría incompleta: ' . $error->getMessage());
    }
    comprobarPlugin(in_array('copias_seguridad', InstaladorPlugins::nombres(), true), 'Falta el plugin de copias de seguridad.');
    $rutaCopias = $raiz . '/copias-seguridad.zip';
    $archivo = new ZipArchive();
    comprobarPlugin($archivo->open($rutaCopias, ZipArchive::CREATE) === true, 'No se pudo preparar copias.');
    foreach (['.htaccess', 'CopiasSeguridadController.php', 'CopiasSeguridad.php', 'index.php'] as $nombre) {
        comprobarPlugin($archivo->addFile(dirname(__DIR__) . '/plugins/copias_seguridad/' . $nombre,
            'plugins/copias_seguridad/' . $nombre), 'No se pudo añadir copias.');
    }
    $archivo->close();
    InstaladorPlugins::instalar($raiz, 'copias_seguridad', $rutaCopias,
        FirmaPaquetes::firmar($rutaCopias, $claves['privada']), $claves['publica']);
    comprobarPlugin(is_file($raiz . '/plugins/copias_seguridad/CopiasSeguridad.php'), 'No se instaló el plugin de copias.');
    $incompleto = $raiz . '/copias-incompleto.zip';
    $archivo = new ZipArchive();
    comprobarPlugin($archivo->open($incompleto, ZipArchive::CREATE) === true, 'No se pudo preparar copias incompletas.');
    foreach (['.htaccess', 'CopiasSeguridadController.php'] as $nombre) {
        $archivo->addFile(dirname(__DIR__) . '/plugins/copias_seguridad/' . $nombre,
            'plugins/copias_seguridad/' . $nombre);
    }
    $archivo->close();
    try {
        InstaladorPlugins::instalar($raiz, 'copias_seguridad', $incompleto,
            FirmaPaquetes::firmar($incompleto, $claves['privada']), $claves['publica']);
        throw new RuntimeException('Se aceptó el plugin de copias incompleto.');
    } catch (RuntimeException $error) {
        comprobarPlugin(strpos($error->getMessage(), 'copias de seguridad está incompleto') !== false,
            'Error inesperado en copias incompletas: ' . $error->getMessage());
        comprobarPlugin(is_file($raiz . '/plugins/copias_seguridad/CopiasSeguridad.php'),
            'El paquete incompleto modificó el plugin.');
    }
    comprobarPlugin(in_array('compras', InstaladorPlugins::nombres(), true), 'Falta el plugin de compras.');
    $compras = $raiz . '/compras.zip';
    $archivo = new ZipArchive();
    comprobarPlugin($archivo->open($compras, ZipArchive::CREATE) === true, 'No se pudo preparar el paquete de compras.');
    $archivosCompras = [
        '.htaccess', 'CompraController.php', 'ProveedorController.php', 'Compra.php', 'Proveedor.php',
        'vistas/compras/index.php', 'vistas/compras/crear.php',
        'vistas/proveedores/index.php', 'vistas/proveedores/edit.php',
    ];
    foreach ($archivosCompras as $nombre) {
        comprobarPlugin($archivo->addFile(dirname(__DIR__) . '/plugins/compras/' . $nombre, 'plugins/compras/' . $nombre),
            'No se pudo añadir un archivo de compras.');
    }
    $archivo->close();
    $firmaCompras = FirmaPaquetes::firmar($compras, $claves['privada']);
    InstaladorPlugins::instalar($raiz, 'compras', $compras, $firmaCompras, $claves['publica']);
    comprobarPlugin(is_file($raiz . '/plugins/compras/ProveedorController.php'), 'No se instaló compras y proveedores.');
    $incompleto = $raiz . '/compras-incompleto.zip';
    $archivo = new ZipArchive();
    comprobarPlugin($archivo->open($incompleto, ZipArchive::CREATE) === true, 'No se pudo preparar el paquete incompleto.');
    foreach (['.htaccess', 'CompraController.php'] as $nombre) {
        $archivo->addFile(dirname(__DIR__) . '/plugins/compras/' . $nombre, 'plugins/compras/' . $nombre);
    }
    $archivo->close();
    try {
        InstaladorPlugins::instalar($raiz, 'compras', $incompleto, FirmaPaquetes::firmar($incompleto, $claves['privada']), $claves['publica']);
        throw new RuntimeException('Se aceptó un paquete de compras incompleto.');
    } catch (RuntimeException $error) {
        comprobarPlugin(strpos($error->getMessage(), 'paquete de compras está incompleto') !== false, 'Error inesperado para compras incompleto.');
        comprobarPlugin(is_file($raiz . '/plugins/compras/ProveedorController.php'), 'El paquete incompleto modificó el plugin.');
    }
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
