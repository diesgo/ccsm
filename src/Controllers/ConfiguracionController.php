<?php
// /src/Controllers/ConfiguracionController.php

require_once ROOT_PATH . '/core/Controller.php';
require_once ROOT_PATH . '/core/Permissions.php';
require_once ROOT_PATH . '/core/PluginTickets.php';
require_once ROOT_PATH . '/core/PluginFacturas.php';
require_once ROOT_PATH . '/src/Models/Configuracion.php';

class ConfiguracionController extends Controller {
    
    public function index() {
        if (!Permissions::allows('ver_configuracion') && !Permissions::allows('edit_configuracion')) {
            http_response_code(403);
            echo 'No tienes permiso para consultar la configuración.';
            exit;
        }

        $this->render('configuracion/index', [
            'titulo' => 'Opciones del Sistema - GreenPower',
            'opciones_sistema' => Configuracion::all(),
            'ticketDisponible' => PluginTickets::disponible(),
            'facturaDisponible' => PluginFacturas::disponible(),
            'puedeEditar' => Permissions::allows('edit_configuracion')
        ]);
    }

    public function guardar() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Permissions::allows('edit_configuracion')) {
                http_response_code(403);
                echo 'No tienes permiso para modificar la configuración.';
                return;
            }

            $data = [];
            if (PluginFacturas::disponible()) {
                $data['generar_factura_pdf'] = isset($_POST['generar_factura_pdf']) ? '1' : '0';
            }
            if (PluginTickets::disponible()) {
                $data['imprimir_ticket_termico'] = isset($_POST['imprimir_ticket_termico']) ? '1' : '0';
            }

            $margen = str_replace(',', '.', trim((string) ($_POST['margen_beneficio'] ?? '')));
            if (is_numeric($margen) && $margen >= 0 && $margen <= 1000) {
                $data['margen_beneficio'] = (string) round((float) $margen, 2);
            }

            AnaliticaDemo::resultado(Configuracion::guardarMasivo($data));
            header('Location: ' . URL_ROOT . '/configuracion');
            exit;
        }
    }
}
?>