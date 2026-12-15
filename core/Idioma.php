<?php

class Idioma
{
    public const OPCIONES = [
        'es' => 'Español',
        'en' => 'English',
        'ca' => 'Català',
        'de' => 'Deutsch',
        'nl' => 'Nederlands',
    ];

    private static ?array $opcionesInstaladas = null;

    public static function opciones(): array
    {
        if (self::$opcionesInstaladas === null) {
            $directorio = __DIR__ . '/idiomas/';
            if (!is_file($directorio . 'es.php')) {
                throw new LogicException('Falta el catálogo obligatorio de español.');
            }
            self::$opcionesInstaladas = ['es' => self::OPCIONES['es']];
            foreach (self::OPCIONES as $codigo => $nombre) {
                if ($codigo !== 'es' && is_file($directorio . $codigo . '.php')) {
                    self::$opcionesInstaladas[$codigo] = $nombre;
                }
            }
        }
        return self::$opcionesInstaladas;
    }

    public static function actual(): string
    {
        $idioma = $_SESSION['idioma'] ?? 'es';
        return is_string($idioma) && isset(self::opciones()[$idioma]) ? $idioma : 'es';
    }

    public static function texto(string $clave): string
    {
        static $mensajes = null;
        if ($mensajes === null) {
            $mensajes = require __DIR__ . '/traducciones.php';
        }
        $idioma = self::actual();
        if (!isset($mensajes[$clave][$idioma])) {
            throw new LogicException('Falta la traducción: ' . $clave . ' (' . $idioma . ')');
        }
        return $mensajes[$clave][$idioma];
    }

    public static function escapar(string $clave): string
    {
        return htmlspecialchars(self::texto($clave), ENT_QUOTES, 'UTF-8');
    }

    public static function errorSubida(int $codigo): string
    {
        $claves = [
            UPLOAD_ERR_INI_SIZE => 'err_subida_ini',
            UPLOAD_ERR_FORM_SIZE => 'err_subida_form',
            UPLOAD_ERR_PARTIAL => 'err_subida_parcial',
            UPLOAD_ERR_NO_TMP_DIR => 'err_subida_temporal',
            UPLOAD_ERR_CANT_WRITE => 'err_subida_escritura',
            UPLOAD_ERR_EXTENSION => 'err_subida_extension',
        ];
        return isset($claves[$codigo])
            ? self::texto($claves[$codigo])
            : sprintf(self::texto('err_subida_codigo'), $codigo);
    }

    public static function numero(float $valor, int $decimales = 2): string
    {
        return self::actual() === 'en'
            ? number_format($valor, $decimales, '.', ',')
            : number_format($valor, $decimales, ',', '.');
    }

    public static function fechaHora(string $fecha): string
    {
        $instante = strtotime($fecha);
        if ($instante === false) {
            throw new InvalidArgumentException('Fecha no válida para su presentación.');
        }
        $formato = match (self::actual()) {
            'de' => 'd.m.Y H:i:s',
            'nl' => 'd-m-Y H:i:s',
            default => 'd/m/Y H:i:s',
        };
        return date($formato, $instante);
    }

    public static function token(): string
    {
        if (!isset($_SESSION['idioma_csrf']) || !is_string($_SESSION['idioma_csrf'])) {
            $_SESSION['idioma_csrf'] = bin2hex(random_bytes(24));
        }
        return $_SESSION['idioma_csrf'];
    }

    public static function retorno($valor): string
    {
        $base = rtrim((string) parse_url(URL_ROOT, PHP_URL_PATH), '/');
        $alternativa = ($base ?: '') . '/login';
        if (!is_string($valor) || $valor === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $valor)) {
            return $alternativa;
        }
        $partes = parse_url($valor);
        $ruta = is_array($partes) ? ($partes['path'] ?? '') : '';
        $rutaDecodificada = rawurldecode($ruta);
        if (!is_array($partes) || isset($partes['scheme'])
            || isset($partes['host']) || isset($partes['user']) || isset($partes['fragment'])
            || !str_starts_with($rutaDecodificada, '/') || str_starts_with($rutaDecodificada, '//')
            || preg_match('/[\x00-\x20\x7f\\\\]/', $rutaDecodificada)
            || ($base !== '' && $rutaDecodificada !== $base && !str_starts_with($rutaDecodificada, $base . '/'))) {
            return $alternativa;
        }
        return $valor;
    }
}
