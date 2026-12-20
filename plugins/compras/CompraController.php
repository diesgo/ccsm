<?php
require_once ROOT_PATH . '/core/Controller.php';
require_once ROOT_PATH . '/core/Permissions.php';
foreach (['Compra.php', 'vistas/compras/index.php', 'vistas/compras/crear.php'] as $archivo) {
    if (!is_file(__DIR__ . '/' . $archivo)) {
        error_log('Plugin de compras incompleto: falta ' . $archivo . '.');
        http_response_code(503);
        exit('El plugin de compras está incompleto. Contacta con el administrador.');
    }
}
require_once __DIR__ . '/Compra.php';
require_once ROOT_PATH . '/src/Models/Configuracion.php';

class CompraController extends Controller
{
    protected function viewPath($view)
    {
        return __DIR__ . '/vistas/' . $view . '.php';
    }

    public function index()
    {
        try {
            $this->render('compras/index', [
                'titulo' => 'Histórico de Compras - GreenPower',
                'compras' => Compra::historial(),
                'puedeCrear' => Permissions::allows('crear_compras'),
            ]);
        } catch (PDOException $e) {
            error_log('Error al consultar compras (SQLSTATE ' . $e->getCode() . ').');
            http_response_code(503);
            $this->render('compras/index', [
                'titulo' => 'Histórico de Compras - GreenPower',
                'error' => 'No se pudieron cargar las compras. Comprueba la migración de compras multilínea y el registro del servidor.',
            ]);
        }
    }

    public function crear(array $datos = [])
    {
        try {
            $_SESSION['compras_csrf'] = $_SESSION['compras_csrf'] ?? bin2hex(random_bytes(24));
            $proveedores = Database::getConnection()->query(
                'SELECT id_proveedor, proveedor FROM proveedores ORDER BY proveedor'
            )->fetchAll(PDO::FETCH_ASSOC);
            $this->render('compras/crear', $datos + [
                'titulo' => 'Registrar Compra - GreenPower',
                'proveedores' => $proveedores,
                'productos' => Compra::productos(),
                'margen' => Configuracion::margenBeneficio(),
            ]);
        } catch (PDOException $e) {
            error_log('Error al cargar el catálogo de compras (SQLSTATE ' . $e->getCode() . ').');
            http_response_code(503);
            $this->render('compras/crear', [
                'titulo' => 'Registrar Compra - GreenPower',
                'error' => 'No se pudo cargar el catálogo de compras. Revisa las migraciones y el registro del servidor.',
                'catalogoNoDisponible' => true,
            ]);
        }
    }

    public function guardar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo 'Método no permitido.';
            return;
        }
        try {
            if (!is_string($_POST['csrf'] ?? null) || !isset($_SESSION['compras_csrf'])
                || !hash_equals($_SESSION['compras_csrf'], $_POST['csrf'])) {
                http_response_code(403);
                throw new InvalidArgumentException('La solicitud ha caducado. Revisa la compra y vuelve a enviarla.');
            }
            $cantidadLineas = filter_var($_POST['cantidad_lineas'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!is_array($_POST['lineas'] ?? null) || $cantidadLineas !== count($_POST['lineas'])) {
                throw new InvalidArgumentException('No se han recibido todos los artículos. Revisa la compra antes de volver a enviarla.');
            }
            Compra::registrar($_POST['proveedor_id'] ?? null, $_POST['lineas'] ?? null);
            AnaliticaDemo::resultado(true);
            header('Location: ' . URL_ROOT . '/compras');
        } catch (InvalidArgumentException $e) {
            AnaliticaDemo::resultado(false);
            if (http_response_code() < 400) {
                http_response_code(400);
            }
            $this->crear(['error' => $e->getMessage(), 'formData' => $_POST]);
        } catch (PDOException | RuntimeException $e) {
            AnaliticaDemo::resultado(false);
            error_log('Error al registrar la compra (SQLSTATE ' . $e->getCode() . ').');
            http_response_code(503);
            $this->crear([
                'error' => 'No se ha guardado la compra. Revisa la migración de compras multilínea y el registro del servidor antes de reintentar.',
                'formData' => $_POST,
            ]);
        }
    }
}
