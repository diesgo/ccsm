<?php

require_once __DIR__ . '/../core/FirmaPaquetes.php';

function comprobarFirma($condicion, $mensaje)
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

$archivo = tempnam(sys_get_temp_dir(), 'ccsm_firma_');
if ($archivo === false) {
    throw new RuntimeException('No se pudo crear el paquete de prueba.');
}
try {
    file_put_contents($archivo, 'contenido de prueba');
    $claves = FirmaPaquetes::generarClaves();
    $otrasClaves = FirmaPaquetes::generarClaves();
    $firma = FirmaPaquetes::firmar($archivo, $claves['privada']);
    comprobarFirma(FirmaPaquetes::verificar($archivo, $firma, $claves['publica']), 'La firma válida no se reconoce.');
    comprobarFirma(!FirmaPaquetes::verificar($archivo, $firma, $otrasClaves['publica']), 'Se aceptó una clave incorrecta.');
    file_put_contents($archivo, 'contenido alterado');
    comprobarFirma(!FirmaPaquetes::verificar($archivo, $firma, $claves['publica']), 'Se aceptó un paquete alterado.');
    $rechazo = false;
    try {
        FirmaPaquetes::verificar($archivo, 'firma inválida', $claves['publica']);
    } catch (InvalidArgumentException $e) {
        $rechazo = true;
    }
    comprobarFirma($rechazo, 'Se aceptó una firma malformada.');
    file_put_contents($archivo, '');
    $rechazo = false;
    try {
        FirmaPaquetes::firmar($archivo, $claves['privada']);
    } catch (RuntimeException $e) {
        $rechazo = true;
    }
    comprobarFirma($rechazo, 'Se firmó un paquete vacío.');
    echo "OK: firma válida, clave incorrecta, alteración y entradas inválidas.\n";
} finally {
    unlink($archivo);
}
