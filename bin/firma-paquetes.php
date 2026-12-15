<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/core/FirmaPaquetes.php';

function leerArchivoFirma(string $ruta): string
{
    if (is_link($ruta) || !is_file($ruta) || !is_readable($ruta) || filesize($ruta) > 1024) {
        throw new RuntimeException('No se puede leer el archivo de clave o firma.');
    }
    $contenido = file_get_contents($ruta);
    if ($contenido === false) {
        throw new RuntimeException('No se puede leer el archivo de clave o firma.');
    }
    return $contenido;
}

function crearArchivoFirma(string $ruta, string $contenido, int $permisos): void
{
    $anterior = umask(0077);
    try {
        $archivo = @fopen($ruta, 'x');
    } finally {
        umask($anterior);
    }
    if ($archivo === false) {
        throw new RuntimeException('No se pudo crear el archivo; comprueba que no exista y que la carpeta sea escribible.');
    }
    try {
        if (!chmod($ruta, $permisos) || fwrite($archivo, $contenido . "\n") !== strlen($contenido) + 1) {
            throw new RuntimeException('No se pudo guardar el archivo de forma completa y segura.');
        }
    } catch (Throwable $e) {
        fclose($archivo);
        unlink($ruta);
        throw $e;
    }
    fclose($archivo);
}

try {
    $accion = $argv[1] ?? '';
    if (!extension_loaded('sodium')) {
        throw new RuntimeException('La herramienta necesita la extensión PHP sodium.');
    }
    if ($accion === 'generar' && $argc === 4) {
        $carpetaPrivada = realpath(dirname($argv[2]));
        $raiz = realpath(dirname(__DIR__));
        if ($carpetaPrivada === false || $raiz === false || $carpetaPrivada === $raiz
            || strpos($carpetaPrivada, $raiz . DIRECTORY_SEPARATOR) === 0) {
            throw new InvalidArgumentException('La clave privada debe guardarse fuera del directorio de la aplicación.');
        }
        $permisosCarpeta = fileperms($carpetaPrivada);
        if ($permisosCarpeta === false || ($permisosCarpeta & 0077) !== 0) {
            throw new InvalidArgumentException('La carpeta de la clave privada no debe permitir acceso a otros usuarios.');
        }
        if (file_exists($argv[2]) || is_link($argv[2]) || file_exists($argv[3]) || is_link($argv[3])) {
            throw new RuntimeException('Una de las claves ya existe; no se sobrescribirá.');
        }
        $claves = FirmaPaquetes::generarClaves();
        try {
            crearArchivoFirma($argv[2], $claves['privada'], 0600);
            try {
                crearArchivoFirma($argv[3], $claves['publica'], 0644);
            } catch (Throwable $e) {
                unlink($argv[2]);
                throw $e;
            }
        } finally {
            sodium_memzero($claves['privada']);
        }
        echo "Claves creadas. Guarda una copia segura de la clave privada.\n";
    } elseif ($accion === 'firmar' && $argc === 5) {
        $clave = leerArchivoFirma($argv[3]);
        try {
            $firma = FirmaPaquetes::firmar($argv[2], $clave);
        } finally {
            sodium_memzero($clave);
        }
        crearArchivoFirma($argv[4], $firma, 0644);
        echo "Firma creada.\n";
    } elseif ($accion === 'verificar' && $argc === 5) {
        if (!FirmaPaquetes::verificar($argv[2], leerArchivoFirma($argv[3]), leerArchivoFirma($argv[4]))) {
            throw new RuntimeException('La firma no corresponde al paquete o a la clave pública.');
        }
        echo "Firma válida.\n";
    } else {
        throw new InvalidArgumentException(
            "Uso: php bin/firma-paquetes.php generar CLAVE_PRIVADA CLAVE_PUBLICA\n"
            . "     php bin/firma-paquetes.php firmar PAQUETE CLAVE_PRIVADA FIRMA\n"
            . "     php bin/firma-paquetes.php verificar PAQUETE FIRMA CLAVE_PUBLICA"
        );
    }
} catch (InvalidArgumentException | RuntimeException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
