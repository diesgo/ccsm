<?php

require __DIR__ . '/../config/config.php';
require ROOT_PATH . '/config/database.php';

$prueba = sys_get_temp_dir() . '/ccsm_backup_test_' . bin2hex(random_bytes(8));
$raizPrueba = $prueba . '/app';
$privado = $prueba . '/private';
mkdir($raizPrueba . '/config', 0700, true);
mkdir($raizPrueba . '/public/uploads/socios', 0700, true);
mkdir($privado, 0700, true);
define('CCSM_BACKUP_DIR', $privado);
require ROOT_PATH . '/plugins/copias_seguridad/CopiasSeguridad.php';

function comprobarCopia(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

$servidor = Database::conectarServidor();
$base = 'ccsm_backup_test_' . bin2hex(random_bytes(6));
$creada = false;
try {
    $servidor->exec("CREATE DATABASE `$base` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    $creada = true;
    $servidor->exec("USE `$base`");
    $servidor->exec('CREATE TABLE datos (
        id INT UNSIGNED NOT NULL PRIMARY KEY,
        texto TEXT NOT NULL,
        binario BLOB NULL,
        importe DECIMAL(10,2) NOT NULL,
        fecha DATE NULL
    ) ENGINE=InnoDB');
    $contenidoBinario = "\0\x01\xff datos";
    $insertar = $servidor->prepare('INSERT INTO datos VALUES (1, ?, ?, 12.50, NULL)');
    $insertar->execute(["Línea de prueba O'Brien\nsegunda línea", $contenidoBinario]);
    file_put_contents($raizPrueba . '/config/config.php', "<?php define('SECRETO_DE_PRUEBA', 'no mostrar');\n");
    file_put_contents($raizPrueba . '/public/uploads/socios/documento.txt', 'archivo de prueba');
    file_put_contents($raizPrueba . '/VERSION.json', '{"application":"prueba"}');

    $password = 'Frase-larga-de-prueba-123456';
    try {
        CopiasSeguridad::crear($servidor, $raizPrueba, 'corta');
        throw new RuntimeException('Se aceptó una contraseña demasiado corta.');
    } catch (InvalidArgumentException $exception) {
        comprobarCopia(str_contains($exception->getMessage(), '16 y 255'), 'Error incorrecto para contraseña corta.');
    }
    $nombre = CopiasSeguridad::crear($servidor, $raizPrueba, $password);
    $ruta = CopiasSeguridad::rutaArchivo($nombre);
    $bytes = file_get_contents($ruta);
    comprobarCopia(is_string($bytes) && strpos($bytes, "no mostrar") === false
        && strpos($bytes, "Línea de prueba") === false, 'El ZIP dejó datos privados sin cifrar.');
    $zip = new ZipArchive();
    comprobarCopia($zip->open($ruta) === true, 'La copia no es un ZIP válido.');
    comprobarCopia($zip->setPassword('incorrecta') && $zip->getFromName('database.sql') === false,
        'La copia permitió descifrar datos con una contraseña incorrecta.');
    comprobarCopia($zip->setPassword($password), 'No se pudo establecer la contraseña de prueba.');
    $sql = $zip->getFromName('database.sql');
    comprobarCopia(is_string($sql) && strpos($sql, "INSERT INTO `datos`") !== false
        && strpos($sql, bin2hex($contenidoBinario)) !== false, 'No se incluyó el volcado SQL cifrado.');
    comprobarCopia($zip->getFromName('config/config.php') !== false
        && $zip->getFromName('public/uploads/socios/documento.txt') === 'archivo de prueba'
        && $zip->getFromName('VERSION.json') === '{"application":"prueba"}',
        'Faltan archivos de configuración, subidas o versión.');
    $zip->close();

    $restaurar = Database::conectarServidor();
    $baseRestaurada = $base . '_restore';
    $restaurar->exec("CREATE DATABASE `$baseRestaurada` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    $restaurar->exec("USE `$baseRestaurada`");
    $restaurar->exec($sql);
    $fila = $restaurar->query('SELECT texto, binario, importe, fecha FROM datos WHERE id = 1')->fetch(PDO::FETCH_ASSOC);
    comprobarCopia($fila['texto'] === "Línea de prueba O'Brien\nsegunda línea"
        && $fila['binario'] === $contenidoBinario && $fila['importe'] === '12.50' && $fila['fecha'] === null,
        'El SQL no restauró fielmente los datos de prueba.');
    $restaurar->exec("DROP DATABASE `$baseRestaurada`");

    $fuera = $prueba . '/fuera';
    mkdir($fuera, 0700);
    file_put_contents($fuera . '/secreto.txt', 'no incluir');
    rename($raizPrueba . '/config', $raizPrueba . '/config-original');
    symlink($fuera, $raizPrueba . '/config');
    try {
        CopiasSeguridad::crear($servidor, $raizPrueba, $password);
        throw new RuntimeException('Se siguió un enlace simbólico de configuración.');
    } catch (RuntimeException $exception) {
        comprobarCopia(str_contains($exception->getMessage(), 'carpeta necesaria'),
            'No se rechazó un enlace simbólico de configuración.');
    } finally {
        unlink($raizPrueba . '/config');
        rename($raizPrueba . '/config-original', $raizPrueba . '/config');
    }

    $lista = CopiasSeguridad::listar();
    comprobarCopia(count($lista) === 1 && $lista[0]['nombre'] === $nombre
        && preg_match('/^[0-9]{2}\/[0-9]{2}\/[0-9]{4} [0-9]{2}:[0-9]{2} UTC$/', $lista[0]['fecha']) === 1,
        'La lista privada no presenta la copia y su fecha correctamente.');
    try {
        CopiasSeguridad::rutaArchivo('../' . $nombre);
        throw new RuntimeException('Se aceptó una ruta de copia manipulada.');
    } catch (InvalidArgumentException $exception) {
        comprobarCopia(true, 'Validación de rutas.');
    }

    $servidor->exec('CREATE VIEW vista_incompatible AS SELECT id FROM datos');
    try {
        CopiasSeguridad::crear($servidor, $raizPrueba, $password);
        throw new RuntimeException('Se aceptó una base con vistas no respaldadas.');
    } catch (RuntimeException $exception) {
        comprobarCopia(str_contains($exception->getMessage(), 'exportación técnica completa'),
            'No se indicó que las vistas requieren una exportación completa.');
    }
    $servidor->exec('DROP VIEW vista_incompatible');
    $servidor->exec('CREATE TABLE datos_legacy (id INT) ENGINE=MyISAM');
    try {
        CopiasSeguridad::crear($servidor, $raizPrueba, $password);
        throw new RuntimeException('Se aceptó una tabla no transaccional.');
    } catch (RuntimeException $exception) {
        comprobarCopia(str_contains($exception->getMessage(), 'InnoDB'),
            'No se indicó que las tablas no transaccionales no se pueden copiar.');
    }
    $servidor->exec('DROP TABLE datos_legacy');
    CopiasSeguridad::eliminar($nombre);
    comprobarCopia(CopiasSeguridad::listar() === [], 'No se eliminó la copia seleccionada.');
    $_SERVER['DOCUMENT_ROOT'] = $privado;
    try {
        CopiasSeguridad::listar();
        throw new RuntimeException('Se aceptó almacenamiento dentro del document root.');
    } catch (RuntimeException $exception) {
        comprobarCopia(str_contains($exception->getMessage(), 'directorio público'),
            'No se bloqueó el almacenamiento dentro del document root.');
    } finally {
        unset($_SERVER['DOCUMENT_ROOT']);
    }
    echo "OK: cifrado AES-256, volcado restaurable, archivos incluidos y rutas privadas.\n";
} finally {
    if ($creada) {
        $servidor->exec("DROP DATABASE IF EXISTS `$base`");
        $servidor->exec("DROP DATABASE IF EXISTS `{$base}_restore`");
    }
    if (is_dir($prueba)) {
        $iterador = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($prueba, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterador as $entrada) {
            $entrada->isDir() ? rmdir($entrada->getPathname()) : unlink($entrada->getPathname());
        }
        rmdir($prueba);
    }
}
