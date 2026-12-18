<?php

class PluginCompras
{
    public static function controlador(string $nombre): ?string
    {
        if (!in_array($nombre, ['Compra', 'Proveedor'], true)) {
            throw new InvalidArgumentException('Controlador de compras no válido.');
        }
        $root = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__);
        $plugin = $root . '/plugins/compras';
        if (is_dir($plugin)) {
            return $plugin . '/' . $nombre . 'Controller.php';
        }
        $anterior = $root . '/src/Controllers/' . $nombre . 'Controller.php';
        return is_file($anterior) ? $anterior : null;
    }

    public static function disponible(): bool
    {
        return self::controlador('Compra') !== null && self::controlador('Proveedor') !== null;
    }
}
