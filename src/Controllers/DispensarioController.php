<?php
// /src/Controllers/DispensarioController.php

require_once ROOT_PATH . '/core/Controller.php';
require_once ROOT_PATH . '/src/Models/Socio.php';
require_once ROOT_PATH . '/src/Models/Producto.php';
require_once ROOT_PATH . '/src/Models/Venta.php';
require_once ROOT_PATH . '/src/Models/Categoria.php'; // <-- REQUERIMOS EL MODELO
require_once ROOT_PATH . '/core/Permissions.php';
require_once ROOT_PATH . '/core/PluginTickets.php';
require_once ROOT_PATH . '/core/PluginFacturas.php';


class DispensarioController extends Controller
{
    /**
     * Muestra la Terminal TPV del Dispensario con todas las dependencias
     */
    public function index()
    {
        // Aseguramos la carga explícita de los modelos relacionales necesarios
        require_once ROOT_PATH . '/src/Models/Socio.php';
        require_once ROOT_PATH . '/src/Models/Producto.php';
        require_once ROOT_PATH . '/src/Models/Categoria.php';
        require_once ROOT_PATH . '/src/Models/Venta.php';

        $permisos = Permissions::current();
        $puedeVerHistorial = Permissions::allows('ver_historial_dispensario', $permisos);
        $ventasHoy = [];
        if ($puedeVerHistorial) {
            $ventasHoy = Venta::obtenerVentasDelDia();
        }

        $this->render('dispensario/index', [
            'titulo'       => Idioma::texto('dispensario') . ' - GreenPower',
            'layout'       => 'tpv',
            'socios'       => Socio::all(),
            'productos'    => Producto::all(),
            'categorias'   => Categoria::all(),
            'ventasDelDia' => $ventasHoy,
            'puedeCrearSocios' => Permissions::allows('crear_socios', $permisos),
            'puedeVerHistorial' => $puedeVerHistorial,
            'puedeImprimirTicket' => PluginTickets::disponible() && Permissions::allows('imprimir_ticket_dispensario', $permisos),
            'puedeImprimirFactura' => PluginFacturas::disponible() && Permissions::allows('imprimir_factura_dispensario', $permisos),
            'puedeAnularVentas' => Permissions::allows('anular_ventas', $permisos),
        ]);
    }

    /**
     * Procesa el cobro del carrito mediante AJAX / POST de forma síncrona pura
     */
    public function cobrar()
    {
        // Limpiamos cualquier búfer o espacio en blanco residual previo para dejar el canal limpio
        if (ob_get_length()) ob_clean();

        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $idSocio    = intval($_POST['id_socio'] ?? 0);
            $idProducto = intval($_POST['id_producto'] ?? 0);
            $cantidad   = floatval($_POST['cantidad'] ?? 0);
            $total      = floatval($_POST['total'] ?? 0);

            if ($idSocio <= 0 || $idProducto <= 0 || $cantidad <= 0 || $total <= 0) {
                AnaliticaDemo::resultado(false);
                echo json_encode(['success' => false, 'message' => Idioma::texto('err_tpv_parametros')]);
                exit;
            }

            // Invocamos al modelo transaccional sanitizado
            $resultado = Venta::procesar($idSocio, $idProducto, $cantidad, $total);
            AnaliticaDemo::resultado($resultado === true);

            if ($resultado === true) {
                echo json_encode(['success' => true, 'message' => Idioma::texto('tpv_linea_guardada')]);
            } else {
                // CORRECCIÓN MÁGICA: Si es un texto de error de MariaDB, lo envolvemos en un JSON válido
                echo json_encode(['success' => false, 'message' => Idioma::texto('err_tpv_conflicto') . ': ' . self::traducirErrorVenta($resultado)]);
            }
            exit;
        }

        echo json_encode(['success' => false, 'message' => Idioma::texto('err_tpv_metodo')]);
        exit;
    }

    public function obtenerSocio()
    {
        if (ob_get_length()) ob_clean();
        header('Content-Type: application/json; charset=utf-8');

        $id = intval($_GET['id'] ?? 0);
        $socio = Socio::find($id);

        if ($socio) {
            $socio['imagen_perfil_url'] = $socio['imagen_perfil'] ? Demo::urlImagen('socios', $socio['imagen_perfil']) : null;
            $socio['idFront_url'] = $socio['idFront'] ? Demo::urlImagen('socios', $socio['idFront']) : null;
            $socio['idBack_url'] = $socio['idBack'] ? Demo::urlImagen('socios', $socio['idBack']) : null;
            // SINALIZACIÓN: Invocamos al nuevo método sin candados de fecha
            $historialSocio = Permissions::allows('ver_historial_dispensario')
                ? Venta::obtenerHistorialCompletoSocio($id)
                : [];

            echo json_encode([
                'success' => true,
                'socio' => $socio,
                'historial' => $historialSocio
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => Idioma::texto('err_tpv_socio')]);
        }
        exit;
    }

    /**
     * Procesa la recarga de saldo respondiendo con JSON para mantener al socio fijo en el mostrador
     */
    public function recargarSaldo()
    {
        // Purgamos cualquier residuo previo del búfer para garantizar un JSON impecable
        if (ob_get_length()) ob_clean();
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $idSocio = intval($_POST['id_socio'] ?? 0);
            $importe = floatval($_POST['monto'] ?? 0);

            if ($idSocio > 0 && $importe > 0) {
                try {
                    $db = Database::getConnection();

                    $socioActualizado = false;
                    Auditoria::cambio($db, 'socios', $idSocio, static function () use ($db, $importe, $idSocio, &$socioActualizado): bool {
                        $stmt = $db->prepare("UPDATE socios SET saldo = saldo + :importe WHERE id_socio = :id");
                        $stmt->execute(['importe' => $importe, 'id' => $idSocio]);
                        $stmtSaldo = $db->prepare("SELECT saldo FROM socios WHERE id_socio = :id LIMIT 1");
                        $stmtSaldo->execute(['id' => $idSocio]);
                        $socioActualizado = $stmtSaldo->fetch(PDO::FETCH_ASSOC);
                        return true;
                    });

                    $nuevoSaldo = floatval($socioActualizado['saldo'] ?? 0);
                    AnaliticaDemo::resultado($socioActualizado !== false);

                    // 3. Respondemos con éxito enviando las variables directas hacia el fetch de JS
                    echo json_encode([
                        'success'     => true,
                        'nuevo_saldo' => $nuevoSaldo
                    ]);
                    exit;
                } catch (PDOException | RuntimeException $e) {
                    AnaliticaDemo::resultado(false);
                    error_log('No se pudo recargar el saldo (código ' . $e->getCode() . ').');
                    echo json_encode(['success' => false, 'message' => Idioma::texto('err_tpv_sql')]);
                    exit;
                }
            }
            AnaliticaDemo::resultado(false);
            echo json_encode(['success' => false, 'message' => Idioma::texto('err_tpv_entrada')]);
            exit;
        }
    }

    /**
     * Procesa la anulación del ticket de venta - BLINDADO DINÁMICAMENTE POR ROLES
     */
    public function anularVenta()
    {
        if (!Permissions::allows('anular_ventas')) {
            http_response_code(403);
            echo htmlspecialchars(Idioma::texto('err_tpv_permiso'), ENT_QUOTES, 'UTF-8');
            exit;
        }

        $idVenta = intval($_GET['id'] ?? 0);

        if ($idVenta > 0) {
            // El método puede variar según la implementación del modelo Venta.
            // Se invoca dinámicamente para evitar referencias a métodos inexistentes.
            $metodo = null;
            foreach (['anular', 'cancelar', 'anularVenta'] as $candidato) {
                if (method_exists(Venta::class, $candidato)) {
                    $metodo = $candidato;
                    break;
                }
            }

            $resultado = $metodo
                ? call_user_func([Venta::class, $metodo], $idVenta)
                : Idioma::texto('err_tpv_anular_metodo');
            AnaliticaDemo::resultado($resultado === true);

            if ($resultado === true) {
                header('Location: ' . URL_ROOT . '/dispensario');
                exit;
            } else {
                die(htmlspecialchars(Idioma::texto('err_tpv_reembolso') . ': ' . self::traducirErrorVenta($resultado), ENT_QUOTES, 'UTF-8'));
            }
        }

        header('Location: ' . URL_ROOT . '/dispensario');
        exit;
    }

    private static function traducirErrorVenta(string $mensaje): string
    {
        $exactos = [
            'Existencias insuficientes de este artículo en el mostrador.' => 'err_venta_stock',
            'El socio no dispone de saldo suficiente en el monedero prepago.' => 'err_venta_saldo',
            'El ticket de venta solicitado no existe en la caja de hoy.' => 'err_venta_ticket',
        ];
        if (isset($exactos[$mensaje])) {
            return Idioma::texto($exactos[$mensaje]);
        }
        foreach (['Fallo crítico en MariaDB: ' => 'err_venta_mariadb', 'Error de base de datos en la reversión: ' => 'err_venta_reversion'] as $prefijo => $clave) {
            if (str_starts_with($mensaje, $prefijo)) {
                return Idioma::texto($clave) . ': ' . substr($mensaje, strlen($prefijo));
            }
        }
        return $mensaje;
    }
}
?>
