<?php

require_once ROOT_PATH . '/core/Controller.php';
require_once ROOT_PATH . '/core/Permissions.php';
foreach (['ControlInventario.php', 'index.php'] as $archivo) {
    if (!is_file(__DIR__ . '/' . $archivo)) {
        error_log('Plugin de control de inventario incompleto: falta ' . $archivo . '.');
        http_response_code(503);
        exit('El plugin de control de inventario está incompleto. Contacta con el administrador.');
    }
}
require_once __DIR__ . '/ControlInventario.php';

class ControlInventarioController extends Controller
{
    protected function viewPath($view)
    {
        return __DIR__ . '/index.php';
    }

    private function autorizado(bool $editar): bool
    {
        $permitido = $editar
            ? Permissions::allows('edit_productos')
            : (Permissions::allows('ver_productos') || Permissions::allows('edit_productos'));
        if (!$permitido) {
            http_response_code(403);
            echo 'Se necesitan permisos de productos.';
            return false;
        }
        return true;
    }

    public function index(array $datos = []): void
    {
        if (!$this->autorizado(false)) {
            return;
        }
        $_SESSION['control_inventario_csrf'] = $_SESSION['control_inventario_csrf'] ?? bin2hex(random_bytes(24));
        try {
            $datos['productos'] = ControlInventario::productos(Database::getConnection());
        } catch (PDOException $e) {
            error_log('Error al consultar control de inventario (SQLSTATE ' . $e->getCode() . ').');
            http_response_code(503);
            $datos['error'] = 'No se pudo cargar el inventario. Comprueba que se haya aplicado la migración del plugin.';
        }
        $datos += [
            'titulo' => 'Control de inventario - GreenPower',
            'puedeEditar' => Permissions::allows('edit_productos'),
            'mensaje' => $_SESSION['control_inventario_mensaje'] ?? null,
        ];
        unset($_SESSION['control_inventario_mensaje']);
        $this->render('control_inventario/index', $datos);
    }

    public function guardar(): void
    {
        if (!$this->autorizado(true)) {
            return;
        }
        if (!is_string($_POST['csrf'] ?? null) || !isset($_SESSION['control_inventario_csrf'])
            || !hash_equals($_SESSION['control_inventario_csrf'], $_POST['csrf'])) {
            http_response_code(403);
            $this->index(['error' => 'La solicitud ha caducado. Recarga la página y vuelve a intentarlo.']);
            return;
        }
        try {
            ControlInventario::guardar(Database::getConnection(), $_POST['producto_id'] ?? null, $_POST['umbral'] ?? null);
            $_SESSION['control_inventario_mensaje'] = 'El umbral se ha guardado sin modificar las existencias.';
            header('Location: ' . rtrim(URL_ROOT, '/') . '/control-inventario');
        } catch (InvalidArgumentException $e) {
            http_response_code(400);
            $this->index(['error' => $e->getMessage(), 'formData' => $_POST, 'errorUmbral' => $e instanceof ErrorControlInventario]);
        } catch (PDOException | RuntimeException $e) {
            error_log('Error al guardar un umbral de inventario (SQLSTATE ' . $e->getCode() . ').');
            http_response_code(503);
            $this->index(['error' => 'No se ha guardado el umbral. Comprueba la migración y el registro del servidor.', 'formData' => $_POST]);
        }
    }
}
