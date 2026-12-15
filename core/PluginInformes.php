<?php

class PluginInformes
{
    public static function controlador(): ?string
    {
        $root = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__);
        $plugin = $root . '/plugins/informes/InformeController.php';
        if (is_file($plugin)) {
            return $plugin;
        }

        $anterior = $root . '/src/Controllers/InformeController.php';
        return is_file($anterior) ? $anterior : null;
    }

    public static function disponible(): bool
    {
        return self::controlador() !== null;
    }
}
