<?php

require_once ROOT_PATH . '/core/Controller.php';
require_once ROOT_PATH . '/core/Auditoria.php';

class AuditoriaController extends Controller
{
    protected function viewPath($view)
    {
        return __DIR__ . '/index.php';
    }

    public function index(): void
    {
        if (!isset($_SESSION['user_id']) || (int) ($_SESSION['perfil_id'] ?? 0) !== 1) {
            http_response_code(403);
            echo 'Solo el administrador puede consultar la auditoría.';
            return;
        }
        $datos = [
            'titulo' => 'Auditoría de actividad - GreenPower',
            'activa' => Auditoria::activada(),
        ];
        if ($datos['activa']) {
            $pagina = isset($_GET['pagina'])
                ? filter_var($_GET['pagina'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
                : 1;
            if ($pagina === false) {
                http_response_code(400);
                echo 'La página solicitada no es válida.';
                return;
            }
            try {
                $db = Database::getConnection();
                $total = (int) $db->query('SELECT COUNT(*) FROM plugin_auditoria_eventos')->fetchColumn();
                $paginas = max(1, (int) ceil($total / 50));
                $pagina = min($pagina, $paginas);
                $offset = ($pagina - 1) * 50;
                $stmt = $db->prepare(
                    'SELECT id, fecha_utc, usuario_id, accion, entidad, registro_id, cambios
                     FROM plugin_auditoria_eventos ORDER BY id DESC LIMIT 50 OFFSET :offset'
                );
                $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                $stmt->execute();
                $eventos = $stmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($eventos as &$evento) {
                    $evento['detalle'] = json_decode($evento['cambios'], true, 512, JSON_THROW_ON_ERROR);
                    if (!is_array($evento['detalle'])) {
                        throw new UnexpectedValueException('El detalle de un evento de auditoría no es válido.');
                    }
                }
                unset($evento);
                $datos += ['eventos' => $eventos, 'pagina' => $pagina, 'paginas' => $paginas];
            } catch (PDOException | JsonException | UnexpectedValueException $e) {
                error_log('No se pudo consultar la auditoría (código ' . $e->getCode() . ').');
                http_response_code(503);
                $datos['error'] = 'No se pudo cargar la auditoría. Comprueba la migración y el registro del servidor.';
            }
        }
        $this->render('auditoria/index', $datos);
    }
}
