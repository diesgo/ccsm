<?php

require_once ROOT_PATH . '/core/Controller.php';
require_once ROOT_PATH . '/core/PluginInformes.php';

class InformeDemoController extends Controller
{
    public function demo()
    {
        if (Demo::activa() || intval($_SESSION['perfil_id'] ?? 0) !== 1) {
            http_response_code(403);
            $this->render('informes/demo', [
                'titulo' => 'Seguimiento demo - GreenPower',
                'error' => 'El registro real de visitantes solo está disponible para administradores fuera del modo demo.'
            ]);
            return;
        }
        try {
            $entrada = $_GET['pagina'] ?? 1;
            if (!is_string($entrada) && !is_int($entrada)) {
                throw new InvalidArgumentException('Los filtros del informe no son válidos.');
            }
            $pagina = filter_var(trim((string) $entrada), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($pagina === false) {
                throw new InvalidArgumentException('Los identificadores y la página deben ser números válidos.');
            }
            $registro = RegistroDemo::informe($pagina);
        } catch (InvalidArgumentException $e) {
            http_response_code(400);
            $this->render('informes/demo', ['titulo' => 'Seguimiento demo - GreenPower', 'error' => $e->getMessage()]);
            return;
        } catch (PDOException $e) {
            error_log('Error al consultar registro demo: ' . $e->getMessage());
            http_response_code(503);
            $this->render('informes/demo', [
                'titulo' => 'Seguimiento demo - GreenPower',
                'error' => 'No se pudo consultar el registro de demos. Revisa la migración y el registro del servidor.'
            ]);
            return;
        }
        $this->render('informes/demo', ['titulo' => 'Seguimiento demo - GreenPower', 'registro' => $registro]);
    }
}
