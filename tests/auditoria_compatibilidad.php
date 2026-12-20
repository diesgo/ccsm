<?php

define('CCSM_AUDITORIA_ACTIVA', true);
require __DIR__ . '/../core/Auditoria.php';

$raiz = sys_get_temp_dir() . '/ccsm_auditoria_compat_' . bin2hex(random_bytes(6));
$plugins = $raiz . '/plugins';
$compras = $plugins . '/compras';
if (!mkdir($raiz, 0700) || !mkdir($plugins, 0700) || !mkdir($compras, 0700)) {
    throw new RuntimeException('No se pudo preparar la prueba.');
}
try {
    file_put_contents($compras . '/CompraController.php', '<?php');
    file_put_contents($compras . '/Compra.php', '<?php class Compra {}');
    $rechazado = false;
    try {
        Auditoria::comprobarPlugins($raiz);
    } catch (RuntimeException $error) {
        $rechazado = true;
    }
    if (!$rechazado) {
        throw new RuntimeException('Se ha aceptado un plugin antiguo sin auditoría.');
    }
    echo "OK: versiones anteriores rechazadas al activar auditoría.\n";
} finally {
    unlink($compras . '/Compra.php');
    unlink($compras . '/CompraController.php');
    rmdir($compras);
    rmdir($plugins);
    rmdir($raiz);
}
