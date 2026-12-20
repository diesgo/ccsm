<?php

require_once __DIR__ . '/FirmaPaquetes.php';

class InstaladorPlugins
{
    public const CLAVE_PUBLICA = 'uxbaYHS0R5PQ8fasX24lOjIKiJcr/+mMG3CcDezeKDo=';
    private const URL_CATALOGO = 'https://ccsm.dbold.es/descargas/plugins/';
    private const MAX_ARCHIVO = 8388608;
    private const MAX_CONTENIDO = 16777216;
    private const CONTROLADORES = [
        'tickets' => 'TicketController.php',
        'facturas' => 'FacturaController.php',
        'informes' => 'InformeController.php',
        'compras' => 'CompraController.php',
        'alertas_cuotas' => 'AlertasCuotasController.php',
        'control_inventario' => 'ControlInventarioController.php',
        'auditoria' => 'AuditoriaController.php',
        'copias_seguridad' => 'CopiasSeguridadController.php',
    ];

    public static function nombres(): array
    {
        return array_keys(self::CONTROLADORES);
    }

    public static function descargar(string $plugin): array
    {
        self::validarNombre($plugin);
        $nombre = 'GreenPower-CCSM-plugin-' . $plugin . '.zip';
        $contexto = stream_context_create(['http' => [
            'timeout' => 20, 'follow_location' => 0, 'ignore_errors' => true,
        ]]);
        $descargar = static function (string $url, int $limite) use ($contexto): string {
            $stream = fopen($url, 'rb', false, $contexto);
            if ($stream === false) {
                throw new RuntimeException('No se pudo conectar al catálogo oficial.');
            }
            try {
                $meta = stream_get_meta_data($stream);
                $cabecera = $meta['wrapper_data'][0] ?? '';
                if (!preg_match('/^HTTP\/\S+ 200(?: |$)/', $cabecera)) {
                    throw new RuntimeException('El catálogo no ofreció el archivo solicitado.');
                }
                $contenido = stream_get_contents($stream, $limite + 1);
                if ($contenido === false || strlen($contenido) === 0 || strlen($contenido) > $limite) {
                    throw new RuntimeException('El archivo del catálogo está vacío o supera el límite.');
                }
                return $contenido;
            } finally {
                fclose($stream);
            }
        };
        $contenido = $descargar(self::URL_CATALOGO . $nombre, self::MAX_ARCHIVO);
        $firma = $descargar(self::URL_CATALOGO . $nombre . '.sig', 1024);
        $temporal = tempnam(sys_get_temp_dir(), 'ccsm_plugin_');
        if ($temporal === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal.');
        }
        if (file_put_contents($temporal, $contenido, LOCK_EX) !== strlen($contenido)) {
            if (!unlink($temporal)) {
                error_log('No se pudo eliminar el archivo temporal de plugin.');
            }
            throw new RuntimeException('No se pudo guardar la descarga temporal.');
        }
        return [$temporal, $firma];
    }

    public static function instalar(string $raiz, string $plugin, string $archivo, string $firma, string $clave = self::CLAVE_PUBLICA): void
    {
        self::validarNombre($plugin);
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('La instalación de plugins requiere la extensión PHP zip.');
        }
        if (filesize($archivo) === false || filesize($archivo) > self::MAX_ARCHIVO) {
            throw new RuntimeException('El paquete supera el tamaño permitido.');
        }
        if (!FirmaPaquetes::verificar($archivo, $firma, $clave)) {
            throw new RuntimeException('La firma del paquete no es válida.');
        }

        $zip = new ZipArchive();
        if ($zip->open($archivo, ZipArchive::CHECKCONS) !== true) {
            throw new RuntimeException('El ZIP no es válido.');
        }
        try {
            $archivos = [];
            $total = 0;
            $prefijo = 'plugins/' . $plugin . '/';
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $info = $zip->statIndex($i);
                if ($info === false) {
                    throw new RuntimeException('No se pudo leer el índice del paquete.');
                }
                $nombre = $info['name'];
                if (isset($archivos[$nombre])) {
                    throw new RuntimeException('El paquete contiene rutas duplicadas.');
                }
                $archivos[$nombre] = $info;
                if (in_array($nombre, ['LEEME.txt', 'MANIFEST.sha256', 'plugins/', $prefijo], true)) {
                    continue;
                }
                if (strpos($nombre, $prefijo) !== 0
                    || !preg_match('~^[A-Za-z0-9_.-]+(?:/[A-Za-z0-9_.-]+)*/?$~D', substr($nombre, strlen($prefijo)))) {
                    throw new RuntimeException('El paquete contiene una ruta no permitida.');
                }
                foreach (explode('/', rtrim(substr($nombre, strlen($prefijo)), '/')) as $parte) {
                    if ($parte === '.' || $parte === '..' || (strpos($parte, '.') === 0 && $parte !== '.htaccess')) {
                        throw new RuntimeException('El paquete contiene una ruta no permitida.');
                    }
                }
                $sistema = 0;
                $atributos = 0;
                if (!$zip->getExternalAttributesIndex($i, $sistema, $atributos)
                    || ($sistema === ZipArchive::OPSYS_UNIX && (($atributos >> 16) & 0170000) === 0120000)) {
                    throw new RuntimeException('El paquete contiene un enlace no permitido.');
                }
                $total += $info['size'];
                if ($info['size'] > self::MAX_ARCHIVO || $total > self::MAX_CONTENIDO || count($archivos) > 200) {
                    throw new RuntimeException('El contenido del paquete supera el límite.');
                }
            }
            foreach ([$prefijo . self::CONTROLADORES[$plugin], $prefijo . '.htaccess'] as $requerido) {
                if (!isset($archivos[$requerido])) {
                    throw new RuntimeException('El paquete del plugin está incompleto.');
                }
            }
            if ($plugin === 'facturas' && (!isset($archivos[$prefijo . 'fpdf/fpdf.php']) || !isset($archivos[$prefijo . 'fpdf/font/helvetica.json']))) {
                throw new RuntimeException('El paquete de facturas está incompleto.');
            }
            if ($plugin === 'informes' && (!isset($archivos[$prefijo . 'Informe.php']) || !isset($archivos[$prefijo . 'index.php']))) {
                throw new RuntimeException('El paquete de informes está incompleto.');
            }
            if ($plugin === 'compras') {
                foreach (['Compra.php', 'Proveedor.php', 'ProveedorController.php',
                    'vistas/compras/index.php', 'vistas/compras/crear.php',
                    'vistas/proveedores/index.php', 'vistas/proveedores/edit.php'] as $archivo) {
                    if (!isset($archivos[$prefijo . $archivo])) {
                        throw new RuntimeException('El paquete de compras está incompleto.');
                    }
                }
            }
            if (in_array($plugin, ['alertas_cuotas', 'control_inventario'], true)) {
                $modelo = $plugin === 'alertas_cuotas' ? 'AlertasCuotas.php' : 'ControlInventario.php';
                foreach ([$modelo, 'index.php', 'migracion.sql'] as $archivo) {
                    if (!isset($archivos[$prefijo . $archivo])) {
                        throw new RuntimeException('El paquete del plugin está incompleto.');
                    }
                }
            }
            if ($plugin === 'auditoria') {
                foreach (['index.php', 'migracion.sql'] as $archivo) {
                    if (!isset($archivos[$prefijo . $archivo])) {
                        throw new RuntimeException('El paquete del plugin está incompleto.');
                    }
                }
            }
            if ($plugin === 'copias_seguridad') {
                foreach (['CopiasSeguridad.php', 'index.php'] as $archivo) {
                    if (!isset($archivos[$prefijo . $archivo])) {
                        throw new RuntimeException('El paquete de copias de seguridad está incompleto.');
                    }
                }
            }
            self::publicar($raiz, $plugin, $zip, $archivos, $prefijo);
        } finally {
            $zip->close();
        }
    }

    private static function validarNombre(string $plugin): void
    {
        if (!isset(self::CONTROLADORES[$plugin])) {
            throw new InvalidArgumentException('El plugin seleccionado no es compatible.');
        }
    }

    private static function publicar(string $raiz, string $plugin, ZipArchive $zip, array $archivos, string $prefijo): void
    {
        $base = $raiz . '/plugins';
        if (is_link($base) || (!is_dir($base) && !mkdir($base, 0755)) || !is_writable($base)) {
            throw new RuntimeException('La carpeta de plugins no está disponible o no permite escritura.');
        }
        $lock = fopen($base . '/.instalacion.lock', 'c');
        if ($lock === false || !flock($lock, LOCK_EX)) {
            if ($lock !== false) {
                fclose($lock);
            }
            throw new RuntimeException('No se pudo bloquear la instalación de plugins.');
        }
        $temporal = $base . '/.preparar-' . bin2hex(random_bytes(12));
        $destino = $base . '/' . $plugin;
        $respaldo = null;
        try {
            if (is_link($destino) || (file_exists($destino) && !is_dir($destino))) {
                throw new RuntimeException('La ruta del plugin existente no es un directorio válido.');
            }
            if (!mkdir($temporal, 0755)) {
                throw new RuntimeException('No se pudo preparar el plugin.');
            }
            foreach ($archivos as $nombre => $info) {
                if (strpos($nombre, $prefijo) !== 0 || $nombre === $prefijo) {
                    continue;
                }
                $relativa = substr($nombre, strlen($prefijo));
                $ruta = $temporal . '/' . rtrim($relativa, '/');
                $directorio = substr($relativa, -1) === '/' ? $ruta : dirname($ruta);
                if (!is_dir($directorio) && !mkdir($directorio, 0755, true) && !is_dir($directorio)) {
                    throw new RuntimeException('No se pudo crear una carpeta del plugin.');
                }
                if (substr($relativa, -1) !== '/') {
                    $contenido = $zip->getFromName($nombre);
                    if ($contenido === false || strlen($contenido) !== $info['size']
                        || file_put_contents($ruta, $contenido, LOCK_EX) !== strlen($contenido)) {
                        throw new RuntimeException('No se pudo preparar un archivo del plugin.');
                    }
                }
            }
            if (is_dir($destino)) {
                $respaldo = $base . '/.respaldo-' . $plugin . '-' . bin2hex(random_bytes(12));
                if (!rename($destino, $respaldo)) {
                    throw new RuntimeException('No se pudo respaldar el plugin instalado.');
                }
            }
            if (!rename($temporal, $destino)) {
                if ($respaldo !== null && !rename($respaldo, $destino)) {
                    throw new RuntimeException('No se pudo instalar ni restaurar el plugin. Conserva el respaldo en ' . basename($respaldo) . '.');
                }
                throw new RuntimeException('No se pudo instalar el plugin; se conservó la versión anterior.');
            }
            if (function_exists('opcache_is_script_cached') && function_exists('opcache_invalidate')) {
                foreach ($archivos as $nombre => $info) {
                    if (strpos($nombre, $prefijo) === 0 && substr($nombre, -4) === '.php') {
                        $ruta = $destino . '/' . substr($nombre, strlen($prefijo));
                        if (opcache_is_script_cached($ruta) && !opcache_invalidate($ruta, true)) {
                            error_log('No se pudo invalidar la caché del plugin: ' . $nombre);
                        }
                    }
                }
            }
        } finally {
            if (is_dir($temporal)) {
                self::eliminarTemporal($temporal);
            }
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private static function eliminarTemporal(string $directorio): void
    {
        $iterador = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directorio, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterador as $entrada) {
            $correcto = $entrada->isDir() ? rmdir($entrada->getPathname()) : unlink($entrada->getPathname());
            if (!$correcto) {
                error_log('No se pudo limpiar un archivo temporal de instalación de plugins.');
            }
        }
        if (!rmdir($directorio)) {
            error_log('No se pudo limpiar el directorio temporal de instalación de plugins.');
        }
    }
}
