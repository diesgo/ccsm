<?php
require_once ROOT_PATH . '/core/Controller.php';
require_once ROOT_PATH . '/src/Models/Socio.php';
require_once ROOT_PATH . '/src/Models/Producto.php';
require_once ROOT_PATH . '/src/Models/Venta.php';
require_once ROOT_PATH . '/core/Permissions.php';

class HomeController extends Controller
{
    public function index()
    {
        $permissions = Permissions::current();
        $esAdministrador = (int) ($_SESSION['perfil_id'] ?? 0) === 1;
        $gruposAdministracion = Permissions::administrationGroups($permissions);

        if (!$esAdministrador && !$gruposAdministracion) {
            if (Permissions::allows('ver_dispensario', $permissions)) {
                header('Location: ' . URL_ROOT . '/dispensario');
                exit;
            }
            http_response_code(403);
            echo 'La cuenta no tiene acceso a la administración ni al dispensario.';
            return;
        }

        $datos = [
            'titulo' => 'Administración - GreenPower',
            'gruposAdministracion' => $gruposAdministracion,
            'mostrarResumen' => $esAdministrador,
        ];
        if (!$esAdministrador) {
            $this->render('home/index', $datos);
            return;
        }

        $this->render('home/index', $datos + [
            'mensaje' => 'Accesos de administración del club y resumen financiero.',
            'numSocios' => Socio::countActivos(),
            'numStock' => Producto::countInventario(),
            'capitalMonederos' => Venta::totalMonederos(),
            'cajaDiaria' => Venta::facturacionHoy(),
            'datosGrafico' => Venta::balanceMensualHistorico(),
            'ventas_categorias' => Venta::obtenerVentasPorCategoria()
        ]);
    }
}
