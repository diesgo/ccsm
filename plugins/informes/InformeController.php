<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . '/core/Controller.php';
require_once ROOT_PATH . '/core/Permissions.php';
if (!is_file(__DIR__ . '/Informe.php') || !is_file(__DIR__ . '/index.php')) {
    error_log('Plugin de informes incompleto: faltan archivos.');
    http_response_code(503);
    exit('El plugin de informes está incompleto. Contacta con el administrador.');
}
require_once __DIR__ . '/Informe.php';

class InformeController extends Controller
{
    protected function viewPath($view)
    {
        return $view === 'informes/index' ? __DIR__ . '/index.php' : parent::viewPath($view);
    }

    public function index()
    {
        if (!Permissions::allows('ver_informes')) {
            http_response_code(403);
            echo 'Acceso restringido a informes.';
            return;
        }
        try {
            $filtros = Informe::filtros($_GET);
        } catch (InvalidArgumentException $e) {
            http_response_code(400);
            $this->render('informes/index', [
                'titulo' => 'Informes - GreenPower', 'error' => $e->getMessage(),
                'filtros' => Informe::filtros([])
            ]);
            return;
        }
        try {
            $informe = Informe::obtener($filtros);
            $opciones = Informe::opciones();
        } catch (PDOException $e) {
            error_log('Error al consultar informes: ' . $e->getMessage());
            http_response_code(503);
            $this->render('informes/index', [
                'titulo' => 'Informes - GreenPower', 'filtros' => $filtros,
                'error' => 'No se pudo cargar el informe. Revisa el registro de errores del servidor.'
            ]);
            return;
        }
        $this->render('informes/index', [
            'titulo' => 'Informes - GreenPower', 'filtros' => $filtros,
            'informe' => $informe, 'opciones' => $opciones
        ]);
    }
}
