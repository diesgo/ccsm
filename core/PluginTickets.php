<?php

class PluginTickets
{
    public static function controlador(): ?string
    {
        $plugin = ROOT_PATH . '/plugins/tickets/TicketController.php';
        if (is_file($plugin)) {
            return $plugin;
        }

        $anterior = ROOT_PATH . '/src/Controllers/TicketController.php';
        return is_file($anterior) ? $anterior : null;
    }

    public static function disponible(): bool
    {
        return self::controlador() !== null;
    }
}
