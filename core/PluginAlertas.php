<?php

class PluginAlertas
{
    public static function controlador(string $plugin): ?string
    {
        $archivos = [
            'cuotas' => 'plugins/alertas_cuotas/AlertasCuotasController.php',
            'inventario' => 'plugins/control_inventario/ControlInventarioController.php',
        ];
        if (!isset($archivos[$plugin])) {
            throw new InvalidArgumentException('Plugin no válido.');
        }
        $root = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__);
        $ruta = $root . '/' . $archivos[$plugin];
        return is_file($ruta) ? $ruta : null;
    }
}
