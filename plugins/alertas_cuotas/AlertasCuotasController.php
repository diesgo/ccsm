<?php

require_once ROOT_PATH . '/core/Controller.php';
require_once ROOT_PATH . '/core/Permissions.php';
foreach (['AlertasCuotas.php', 'index.php'] as $archivo) {
    if (!is_file(__DIR__ . '/' . $archivo)) {
        error_log('Plugin de alertas de cuotas incompleto: falta ' . $archivo . '.');
        http_response_code(503);
        exit('El plugin de alertas de cuotas está incompleto. Contacta con el administrador.');
    }
}
require_once __DIR__ . '/AlertasCuotas.php';

class AlertasCuotasController extends Controller
{
    protected function viewPath($view)
    {
        return __DIR__ . '/index.php';
    }

    private function autorizado(bool $editar): bool
    {
        $cuotas = $editar
            ? Permissions::allows('edit_cuotas')
            : (Permissions::allows('ver_cuotas') || Permissions::allows('edit_cuotas'));
        if (!$cuotas || !Permissions::allows('ver_socios')) {
            http_response_code(403);
            echo 'Se necesitan permisos de cuotas y de consulta de socios.';
            return false;
        }
        return true;
    }

    public function index(array $datos = []): void
    {
        if (!$this->autorizado(false)) {
            return;
        }
        $_SESSION['alertas_cuotas_csrf'] = $_SESSION['alertas_cuotas_csrf'] ?? bin2hex(random_bytes(24));
        try {
            $db = Database::getConnection();
            $datos += [
                'socios' => AlertasCuotas::socios($db),
                'registros' => AlertasCuotas::registros($db),
            ];
        } catch (PDOException $e) {
            error_log('Error al consultar alertas de cuotas (SQLSTATE ' . $e->getCode() . ').');
            http_response_code(503);
            $datos['error'] = 'No se pudieron cargar las cuotas. Comprueba que se haya aplicado la migración del plugin.';
        }
        $datos += [
            'titulo' => 'Alertas de cuotas - GreenPower',
            'puedeEditar' => Permissions::allows('edit_cuotas'),
            'mensaje' => $_SESSION['alertas_cuotas_mensaje'] ?? null,
        ];
        unset($_SESSION['alertas_cuotas_mensaje']);
        $this->render('alertas_cuotas/index', $datos);
    }

    public function guardar(): void
    {
        $this->procesar(false);
    }

    public function pagar(): void
    {
        $this->procesar(true);
    }

    public function corregir(): void
    {
        $this->procesar(false, true);
    }

    private function procesar(bool $pago, bool $correccion = false): void
    {
        if (!$this->autorizado(true)) {
            return;
        }
        if (!is_string($_POST['csrf'] ?? null) || !isset($_SESSION['alertas_cuotas_csrf'])
            || !hash_equals($_SESSION['alertas_cuotas_csrf'], $_POST['csrf'])) {
            http_response_code(403);
            $this->index(['error' => 'La solicitud ha caducado. Recarga la página y vuelve a intentarlo.']);
            return;
        }
        try {
            $db = Database::getConnection();
            if ($correccion) {
                AlertasCuotas::corregir($db, $_POST['id'] ?? null, $_POST['socio_id'] ?? null,
                    $_POST['vencimiento'] ?? null, $_POST['importe'] ?? null, $_POST['pagado_el'] ?? null);
            } elseif ($pago) {
                AlertasCuotas::registrarPago($db, $_POST['id'] ?? null, $_POST['pagado_el'] ?? null);
            } else {
                AlertasCuotas::registrar($db, $_POST['socio_id'] ?? null, $_POST['vencimiento'] ?? null, $_POST['importe'] ?? null);
            }
            $_SESSION['alertas_cuotas_mensaje'] = 'El registro se ha guardado. No se han modificado los saldos ni la caja.';
            header('Location: ' . rtrim(URL_ROOT, '/') . '/alertas-cuotas');
        } catch (InvalidArgumentException $e) {
            http_response_code(400);
            $this->index([
                'error' => $e->getMessage(), 'formData' => $_POST,
                'campoError' => $e instanceof ErrorAlertaCuota ? $e->campo : null,
                'esCorreccion' => $correccion,
            ]);
        } catch (PDOException | RuntimeException $e) {
            error_log('Error al guardar una alerta de cuota (SQLSTATE ' . $e->getCode() . ').');
            http_response_code(503);
            $this->index(['error' => 'No se ha guardado el registro. Comprueba la migración y el registro del servidor.', 'formData' => $_POST, 'esCorreccion' => $correccion]);
        }
    }
}
