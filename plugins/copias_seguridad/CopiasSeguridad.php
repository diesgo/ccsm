<?php

class CopiasSeguridad
{
    private const PATRON_ARCHIVO = '/^ccsm-backup-[0-9]{8}-[0-9]{6}-[a-f0-9]{16}\.zip$/D';

    public static function directorioPrivado(): string
    {
        $raiz = realpath(ROOT_PATH);
        if ($raiz === false) {
            throw new RuntimeException('No se pudo resolver la raíz de la aplicación.');
        }
        $predeterminado = dirname($raiz) . '/.ccsm-backups-' . substr(hash('sha256', $raiz), 0, 16);
        $directorio = defined('CCSM_BACKUP_DIR') ? CCSM_BACKUP_DIR : $predeterminado;
        if (!is_string($directorio) || $directorio === '' || $directorio[0] !== DIRECTORY_SEPARATOR) {
            throw new RuntimeException('CCSM_BACKUP_DIR debe ser una ruta absoluta.');
        }
        if (is_link($directorio)) {
            throw new RuntimeException('La carpeta de copias no puede ser un enlace simbólico.');
        }
        if (!is_dir($directorio) && !mkdir($directorio, 0700, true) && !is_dir($directorio)) {
            throw new RuntimeException('No se pudo crear la carpeta privada de copias.');
        }
        $real = realpath($directorio);
        if ($real === false || !is_dir($real) || !is_writable($real)) {
            throw new RuntimeException('La carpeta privada de copias no está disponible.');
        }
        $raizConSeparador = rtrim($raiz, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $realConSeparador = rtrim($real, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
        if ($real === $raiz || strpos($realConSeparador, $raizConSeparador) === 0
            || ($documentRoot !== false && ($real === $documentRoot
                || strpos($realConSeparador, rtrim($documentRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) === 0))) {
            throw new RuntimeException('Configura CCSM_BACKUP_DIR fuera de la raíz de la aplicación y del directorio público.');
        }
        if (!chmod($real, 0700)) {
            throw new RuntimeException('No se pudieron limitar los permisos de la carpeta de copias.');
        }
        return $real;
    }

    public static function listar(): array
    {
        $directorio = self::directorioPrivado();
        $archivos = [];
        foreach (new DirectoryIterator($directorio) as $entrada) {
            $nombre = $entrada->getFilename();
            if ($entrada->isDot() || !preg_match(self::PATRON_ARCHIVO, $nombre)
                || $entrada->isLink() || !$entrada->isFile()) {
                continue;
            }
            $archivos[] = [
                'nombre' => $nombre,
                'fecha' => gmdate('d/m/Y H:i', $entrada->getMTime()) . ' UTC',
                'bytes' => $entrada->getSize(),
            ];
        }
        usort($archivos, static function (array $a, array $b): int {
            return strcmp($b['nombre'], $a['nombre']);
        });
        return $archivos;
    }

    public static function crear(PDO $db, string $raiz, string $contrasena): string
    {
        if (!class_exists('ZipArchive') || !ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256)) {
            throw new RuntimeException('Este PHP necesita ZipArchive con cifrado AES-256 para crear copias.');
        }
        self::validarContrasena($contrasena);
        $raizReal = realpath($raiz);
        if ($raizReal === false || !is_dir($raizReal)) {
            throw new RuntimeException('La raíz indicada para la copia no es válida.');
        }

        $directorio = self::directorioPrivado();
        $rutaCandado = $directorio . '/.backup.lock';
        if (is_link($rutaCandado)) {
            throw new RuntimeException('El candado de copias no puede ser un enlace simbólico.');
        }
        $candado = fopen($rutaCandado, 'c');
        if ($candado === false) {
            throw new RuntimeException('No se pudo abrir el candado de copias.');
        }
        if (!chmod($directorio . '/.backup.lock', 0600)) {
            flock($candado, LOCK_UN);
            fclose($candado);
            throw new RuntimeException('No se pudieron limitar los permisos del candado de copias.');
        }
        if (!flock($candado, LOCK_EX | LOCK_NB)) {
            fclose($candado);
            throw new RuntimeException('Ya hay otra copia en curso.');
        }

        $sqlTemporal = tempnam($directorio, '.ccsm-sql-');
        $zipTemporal = $directorio . '/.ccsm-building-' . bin2hex(random_bytes(12)) . '.zip';
        $zip = null;
        $transaccion = false;
        $bufferLectura = null;
        try {
            if ($sqlTemporal === false || !chmod($sqlTemporal, 0600)) {
                throw new RuntimeException('No se pudo preparar el archivo SQL temporal.');
            }
            $salida = fopen($sqlTemporal, 'wb');
            if ($salida === false) {
                throw new RuntimeException('No se pudo abrir el archivo SQL temporal.');
            }
            try {
                $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
                $db->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');
                $transaccion = true;
                $bufferLectura = $db->getAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY);
                $db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
                self::exportarBase($db, $salida);
            } finally {
                if ($bufferLectura !== null) {
                    $db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $bufferLectura);
                }
                fclose($salida);
            }
            $db->commit();
            $transaccion = false;

            $zip = new ZipArchive();
            if ($zip->open($zipTemporal, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                $zip = null;
                throw new RuntimeException('No se pudo inicializar el archivo ZIP cifrado.');
            }
            if (!$zip->setPassword($contrasena)) {
                $zip->close();
                $zip = null;
                throw new RuntimeException('No se pudo inicializar el archivo ZIP cifrado.');
            }
            self::agregarArchivo($zip, $sqlTemporal, 'database.sql');
            self::agregarDirectorio($zip, $raizReal . '/config', $raizReal, 'config');
            self::agregarDirectorio($zip, $raizReal . '/public/uploads', $raizReal, 'public/uploads');
            $version = $raizReal . '/VERSION.json';
            if (is_link($version)) {
                throw new RuntimeException('VERSION.json no puede ser un enlace simbólico.');
            }
            if (is_file($version)) {
                self::agregarArchivo($zip, $version, 'VERSION.json');
            }
            $metadata = json_encode([
                'application' => 'GreenPower CCSM',
                'created_at_utc' => gmdate('c'),
                'format' => 1,
                'database' => 'MariaDB/MySQL SQL dump',
            ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            self::agregarContenido($zip, $metadata, 'backup.json');
            if (!$zip->close()) {
                $zip = null;
                throw new RuntimeException('No se pudo terminar el archivo ZIP cifrado.');
            }
            $zip = null;

            do {
                $nombre = 'ccsm-backup-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(8)) . '.zip';
                $destino = $directorio . '/' . $nombre;
            } while (file_exists($destino) || is_link($destino));
            if (!chmod($zipTemporal, 0600) || !rename($zipTemporal, $destino)) {
                throw new RuntimeException('No se pudo guardar la copia cifrada en su destino privado.');
            }
            return $nombre;
        } catch (Throwable $error) {
            if ($transaccion && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        } finally {
            if ($zip instanceof ZipArchive) {
                $zip->close();
            }
            if (is_string($sqlTemporal) && is_file($sqlTemporal) && !unlink($sqlTemporal)) {
                error_log('No se pudo eliminar el SQL temporal de una copia.');
            }
            if (is_file($zipTemporal) && !unlink($zipTemporal)) {
                error_log('No se pudo eliminar un ZIP temporal de copia.');
            }
            flock($candado, LOCK_UN);
            fclose($candado);
        }
    }

    public static function validarContrasena(string $contrasena): void
    {
        $longitud = preg_match_all('/./us', $contrasena);
        if ($longitud === false || $longitud < 16 || $longitud > 255) {
            throw new InvalidArgumentException('La contraseña debe tener entre 16 y 255 caracteres UTF-8.');
        }
    }

    public static function rutaArchivo(string $nombre): string
    {
        if (!preg_match(self::PATRON_ARCHIVO, $nombre)) {
            throw new InvalidArgumentException('El nombre de la copia no es válido.');
        }
        $directorio = self::directorioPrivado();
        $ruta = $directorio . '/' . $nombre;
        if (is_link($ruta) || !is_file($ruta) || realpath(dirname($ruta)) !== $directorio) {
            throw new RuntimeException('La copia solicitada no existe.');
        }
        return $ruta;
    }

    public static function eliminar(string $nombre): void
    {
        $ruta = self::rutaArchivo($nombre);
        if (!unlink($ruta)) {
            throw new RuntimeException('No se pudo eliminar la copia seleccionada.');
        }
    }

    private static function exportarBase(PDO $db, $salida): void
    {
        $consultaBase = $db->query('SELECT DATABASE()');
        $base = $consultaBase->fetchColumn();
        $consultaBase->closeCursor();
        if (!is_string($base) || $base === '') {
            throw new RuntimeException('La conexión no tiene una base seleccionada.');
        }
        $tablas = $db->prepare(
            'SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = :base AND TABLE_TYPE = \'BASE TABLE\' ORDER BY TABLE_NAME'
        );
        $tablas->execute(['base' => $base]);
        $lista = $tablas->fetchAll(PDO::FETCH_ASSOC);
        $tablas->closeCursor();
        if (!$lista) {
            throw new RuntimeException('La base de datos no contiene tablas para exportar.');
        }
        foreach ($lista as $tabla) {
            if (strtolower((string) $tabla['ENGINE']) !== 'innodb') {
                throw new RuntimeException('La copia requiere que todas las tablas usen InnoDB.');
            }
        }
        $totalObjetos = self::contarObjeto($db,
            'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = :base AND TABLE_TYPE = \'VIEW\'',
            $base);
        $totalRutinas = self::contarObjeto($db,
            'SELECT COUNT(*) FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = :base', $base,
            'SELECT COUNT(*) FROM mysql.proc WHERE db = :base');
        $totalEventos = self::contarObjeto($db,
            'SELECT COUNT(*) FROM information_schema.EVENTS WHERE EVENT_SCHEMA = :base', $base,
            'SELECT COUNT(*) FROM mysql.event WHERE db = :base');
        $totalDisparadores = self::contarObjeto($db,
            'SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = :base', $base);
        if ($totalObjetos !== 0 || $totalRutinas !== 0 || $totalEventos !== 0 || $totalDisparadores !== 0) {
            throw new RuntimeException('La base contiene vistas, disparadores, rutinas o eventos; solicita una exportación técnica completa.');
        }
        self::escribir($salida, "-- Copia GreenPower CCSM creada " . gmdate('c') . " UTC\n");
        self::escribir($salida, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n");
        foreach ($lista as $tabla) {
            $nombre = (string) $tabla['TABLE_NAME'];
            $identificador = self::identificador($nombre);
            $consultaCrear = $db->query('SHOW CREATE TABLE ' . $identificador);
            $crear = $consultaCrear->fetch(PDO::FETCH_ASSOC);
            $consultaCrear->closeCursor();
            if (!is_array($crear) || !isset($crear['Create Table'])) {
                throw new RuntimeException('No se pudo obtener la definición de una tabla.');
            }
            self::escribir($salida, "\n" . $crear['Create Table'] . ";\n");
            $columnasConsulta = $db->prepare(
                'SELECT COLUMN_NAME, DATA_TYPE FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = :base AND TABLE_NAME = :tabla ORDER BY ORDINAL_POSITION'
            );
            $columnasConsulta->execute(['base' => $base, 'tabla' => $nombre]);
            $columnas = $columnasConsulta->fetchAll(PDO::FETCH_ASSOC);
            $columnasConsulta->closeCursor();
            if (!$columnas) {
                throw new RuntimeException('No se pudieron obtener las columnas de una tabla.');
            }
            $columnasSql = implode(', ', array_map(
                static fn(array $columna): string => self::identificador((string) $columna['COLUMN_NAME']),
                $columnas
            ));
            $datos = $db->query('SELECT * FROM ' . $identificador);
            while (($fila = $datos->fetch(PDO::FETCH_NUM)) !== false) {
                $valores = [];
                foreach ($fila as $indice => $valor) {
                    if ($valor === null) {
                        $valores[] = 'NULL';
                    } elseif (in_array(strtolower((string) $columnas[$indice]['DATA_TYPE']),
                        ['binary', 'varbinary', 'tinyblob', 'blob', 'mediumblob', 'longblob'], true)) {
                        $valores[] = '0x' . bin2hex((string) $valor);
                    } else {
                        $literal = $db->quote((string) $valor);
                        if ($literal === false) {
                            throw new RuntimeException('No se pudo codificar un valor de la base.');
                        }
                        $valores[] = $literal;
                    }
                }
                self::escribir($salida, 'INSERT INTO ' . $identificador . ' (' . $columnasSql . ') VALUES ('
                    . implode(', ', $valores) . ");\n");
            }
            $datos->closeCursor();
        }
        self::escribir($salida, "\nSET FOREIGN_KEY_CHECKS=1;\n");
        if (!fflush($salida)) {
            throw new RuntimeException('No se pudo completar el archivo SQL.');
        }
    }

    private static function agregarDirectorio(ZipArchive $zip, string $directorio, string $raiz, string $prefijo): void
    {
        $directorioReal = realpath($directorio);
        $raizConSeparador = rtrim($raiz, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (is_link($directorio) || $directorioReal === false || !is_dir($directorioReal)
            || strpos(rtrim($directorioReal, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR, $raizConSeparador) !== 0) {
            throw new RuntimeException('Falta una carpeta necesaria para la copia: ' . $prefijo);
        }
        if (!$zip->addEmptyDir($prefijo)) {
            throw new RuntimeException('No se pudo añadir una carpeta a la copia.');
        }
        $iterador = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directorioReal, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($iterador as $entrada) {
            if ($entrada->isLink()) {
                throw new RuntimeException('No se copian enlaces simbólicos: ' . $prefijo);
            }
            $ruta = $entrada->getPathname();
            $relativa = str_replace(DIRECTORY_SEPARATOR, '/', substr($ruta, strlen($raiz) + 1));
            if ($entrada->isDir()) {
                self::validarNombreEntrada($relativa);
                if (!$zip->addEmptyDir($relativa)) {
                    throw new RuntimeException('No se pudo añadir una carpeta a la copia.');
                }
            } elseif ($entrada->isFile()) {
                self::agregarArchivo($zip, $ruta, $relativa);
            } else {
                throw new RuntimeException('La copia encontró un tipo de archivo no compatible.');
            }
        }
    }

    private static function agregarArchivo(ZipArchive $zip, string $ruta, string $nombre): void
    {
        self::validarNombreEntrada($nombre);
        if (is_link($ruta) || !is_file($ruta) || !$zip->addFile($ruta, $nombre)) {
            throw new RuntimeException('No se pudo añadir un archivo a la copia.');
        }
        self::cifrarEntrada($zip, $nombre);
    }

    private static function validarNombreEntrada(string $nombre): void
    {
        if ($nombre === '' || $nombre[0] === '/' || strpos($nombre, '\\') !== false
            || preg_match('/[\x00-\x1f\x7f:]/', $nombre)
            || array_intersect(['.', '..'], explode('/', $nombre))) {
            throw new RuntimeException('La copia contiene un nombre de archivo no seguro.');
        }
    }

    private static function agregarContenido(ZipArchive $zip, string $contenido, string $nombre): void
    {
        if (!$zip->addFromString($nombre, $contenido)) {
            throw new RuntimeException('No se pudo añadir los metadatos de la copia.');
        }
        self::cifrarEntrada($zip, $nombre);
    }

    private static function cifrarEntrada(ZipArchive $zip, string $nombre): void
    {
        if (!$zip->setEncryptionName($nombre, ZipArchive::EM_AES_256)) {
            throw new RuntimeException('No se pudo cifrar el contenido de la copia.');
        }
    }

    private static function identificador(string $nombre): string
    {
        return '`' . str_replace('`', '``', $nombre) . '`';
    }

    private static function contarObjeto(PDO $db, string $sql, string $base, ?string $respaldo = null): int
    {
        try {
            $consulta = $db->prepare($sql);
            $consulta->execute(['base' => $base]);
            $total = (int) $consulta->fetchColumn();
            $consulta->closeCursor();
            return $total;
        } catch (PDOException $error) {
            if ($respaldo === null) {
                throw $error;
            }
            try {
                $consulta = $db->prepare($respaldo);
                $consulta->execute(['base' => $base]);
                $total = (int) $consulta->fetchColumn();
                $consulta->closeCursor();
                return $total;
            } catch (PDOException $alternativa) {
                throw new RuntimeException('No se pudieron comprobar rutinas o eventos de la base.', 0, $alternativa);
            }
        }
    }

    private static function escribir($salida, string $contenido): void
    {
        $longitud = strlen($contenido);
        for ($escritos = 0; $escritos < $longitud;) {
            $resultado = fwrite($salida, substr($contenido, $escritos));
            if ($resultado === false || $resultado === 0) {
                throw new RuntimeException('No se pudo escribir el archivo SQL.');
            }
            $escritos += $resultado;
        }
    }
}
