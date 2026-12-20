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

        $pluginsDistribucion = defined('CCSM_DISTRIBUTION') && CCSM_DISTRIBUTION;
        if ($pluginsDistribucion && Permissions::allows('edit_configuracion')) {
            $_SESSION['plugins_csrf'] = $_SESSION['plugins_csrf'] ?? bin2hex(random_bytes(24));
        }
        $mensajePlugins = $_SESSION['plugins_mensaje'] ?? null;
        unset($_SESSION['plugins_mensaje']);
        $this->render('configuracion/index', [
            'titulo' => 'Opciones del Sistema - GreenPower',
            'opciones_sistema' => Configuracion::all(),
            'ticketDisponible' => PluginTickets::disponible(),
            'facturaDisponible' => PluginFacturas::disponible(),
            'puedeEditar' => Permissions::allows('edit_configuracion'),
            'pluginsDistribucion' => $pluginsDistribucion,
            'mensajePlugins' => $mensajePlugins,
        ]);
    }

    public function instalarPlugin() {
        if (!(defined('CCSM_DISTRIBUTION') && CCSM_DISTRIBUTION)) {
            http_response_code(404);
            echo 'Página no disponible.';
            return;
        }
        if (!Permissions::allows('edit_configuracion')) {
            http_response_code(403);
            echo 'No tienes permiso para instalar plugins.';
            return;
        }
        if (!is_string($_POST['csrf'] ?? null) || !is_string($_SESSION['plugins_csrf'] ?? null)
            || !hash_equals($_SESSION['plugins_csrf'], $_POST['csrf'])) {
            http_response_code(403);
            echo 'La solicitud de instalación no es válida. Recarga la página.';
            return;
        }
        require_once ROOT_PATH . '/core/InstaladorPlugins.php';
        $temporal = null;
        try {
            $plugin = $_POST['plugin'] ?? '';
            if (!is_string($plugin) || !in_array($plugin, InstaladorPlugins::nombres(), true)) {
                throw new InvalidArgumentException('Selecciona un plugin compatible.');
            }
            if (($_POST['origen'] ?? '') === 'catalogo') {
                [$temporal, $firma] = InstaladorPlugins::descargar($plugin);
                $archivo = $temporal;
            } elseif (($_POST['origen'] ?? '') === 'archivo') {
                $zip = $_FILES['paquete'] ?? [];
                $archivoFirma = $_FILES['firma'] ?? [];
                if (($zip['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
                    || ($archivoFirma['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
                    || !is_uploaded_file($zip['tmp_name'] ?? '')
                    || !is_uploaded_file($archivoFirma['tmp_name'] ?? '')
                    || ($archivoFirma['size'] ?? 0) < 1 || ($archivoFirma['size'] ?? 0) > 1024) {
                    throw new InvalidArgumentException('Sube el ZIP y su archivo de firma; comprueba los límites de subida del servidor.');
                }
                $archivo = $zip['tmp_name'];
                $firma = file_get_contents($archivoFirma['tmp_name']);
                if ($firma === false) {
                    throw new RuntimeException('No se pudo leer la firma subida.');
                }
            } else {
                throw new InvalidArgumentException('Selecciona un origen válido.');
            }
            InstaladorPlugins::instalar(ROOT_PATH, $plugin, $archivo, $firma);
            $texto = 'Plugin instalado o actualizado correctamente.';
            if (in_array($plugin, ['alertas_cuotas', 'control_inventario'], true)) {
                $texto = 'Archivos del plugin instalados. Antes de usarlo, aplica su migración de base de datos como se indica en la guía de mantenimiento.';
            } elseif ($plugin === 'auditoria') {
                $texto = 'Archivos del plugin instalados. Antes de activarlo, aplica su migración y sigue la guía de mantenimiento.';
            }
            $_SESSION['plugins_mensaje'] = ['ok' => true, 'texto' => $texto];
        } catch (InvalidArgumentException | RuntimeException $error) {
            error_log('Instalación de plugin: ' . $error->getMessage());
            $_SESSION['plugins_mensaje'] = ['ok' => false, 'texto' => $error->getMessage()];
        } finally {
            if ($temporal !== null && is_file($temporal) && !unlink($temporal)) {
                error_log('No se pudo eliminar la descarga temporal del plugin.');
            }
        }
        header('Location: ' . URL_ROOT . '/configuracion');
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