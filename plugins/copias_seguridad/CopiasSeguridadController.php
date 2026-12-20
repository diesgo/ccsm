<?php

require_once ROOT_PATH . '/core/Controller.php';
require_once __DIR__ . '/CopiasSeguridad.php';

class CopiasSeguridadController extends Controller
{
    protected function viewPath($view)
    {
        return __DIR__ . '/index.php';
    }

    public function index(): void
    {
        if (!$this->autorizado()) {
            return;
        }
        $_SESSION['copias_csrf'] = $_SESSION['copias_csrf'] ?? bin2hex(random_bytes(32));
        $mensaje = $_SESSION['copias_mensaje'] ?? null;
        unset($_SESSION['copias_mensaje']);
        try {
            $archivos = CopiasSeguridad::listar();
            $error = null;
        } catch (RuntimeException $exception) {
            error_log('Copias de seguridad: ' . $exception->getMessage());
            $archivos = [];
            $error = 'El almacenamiento privado no está disponible. Consulta el registro del servidor.';
        }
        $this->render('copias_seguridad/index', [
            'titulo' => 'Copias de seguridad - GreenPower',
            'archivos' => $archivos,
            'mensaje' => $mensaje,
            'error' => $error,
        ]);
    }

    public function crear(): void
    {
        if (!$this->autorizado() || !$this->csrfValido()) {
            return;
        }
        $contrasena = is_string($_POST['contrasena'] ?? null) ? $_POST['contrasena'] : '';
        $confirmacion = is_string($_POST['confirmacion'] ?? null) ? $_POST['confirmacion'] : '';
        unset($_POST['contrasena'], $_POST['confirmacion']);
        $campoError = null;
        try {
            if (($_POST['operaciones_detenidas'] ?? '') !== '1') {
                $campoError = 'operaciones_detenidas';
                throw new InvalidArgumentException('Confirma que has detenido las operaciones antes de continuar.');
            }
            try {
                CopiasSeguridad::validarContrasena($contrasena);
            } catch (InvalidArgumentException $exception) {
                $campoError = 'contrasena';
                throw $exception;
            }
            if ($contrasena !== $confirmacion) {
                $campoError = 'confirmacion';
                throw new InvalidArgumentException('Las contraseñas no coinciden.');
            }
            $nombre = CopiasSeguridad::crear(Database::getConnection(), ROOT_PATH, $contrasena);
            $_SESSION['copias_mensaje'] = ['ok' => true, 'texto' => 'Copia cifrada creada correctamente: ' . $nombre];
        } catch (InvalidArgumentException $exception) {
            $_SESSION['copias_mensaje'] = [
                'ok' => false, 'texto' => $exception->getMessage(), 'campo' => $campoError,
            ];
        } catch (Throwable $exception) {
            error_log('No se pudo crear una copia de seguridad: ' . $exception->getMessage());
            $_SESSION['copias_mensaje'] = [
                'ok' => false,
                'texto' => 'No se pudo crear la copia. Revisa espacio, permisos y compatibilidad del servidor; consulta el registro.',
            ];
        } finally {
            if ($contrasena !== '' && function_exists('sodium_memzero')) {
                sodium_memzero($contrasena);
            }
            if ($confirmacion !== '' && function_exists('sodium_memzero')) {
                sodium_memzero($confirmacion);
            }
        }
        header('Location: ' . rtrim(URL_ROOT, '/') . '/copias-seguridad#contenido');
    }

    public function descargar(): void
    {
        if (!$this->autorizado()) {
            return;
        }
        try {
            $nombre = is_string($_GET['archivo'] ?? null) ? $_GET['archivo'] : '';
            $ruta = CopiasSeguridad::rutaArchivo($nombre);
            $archivo = fopen($ruta, 'rb');
            $tamano = filesize($ruta);
            if ($archivo === false || $tamano === false) {
                if (is_resource($archivo)) {
                    fclose($archivo);
                }
                throw new RuntimeException('No se pudo abrir la copia solicitada.');
            }
            while (ob_get_level() > 0) {
                if (!ob_end_clean()) {
                    fclose($archivo);
                    throw new RuntimeException('No se pudo preparar la descarga de la copia.');
                }
            }
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
            header('Content-Type: application/zip');
            header('Content-Length: ' . (string) $tamano);
            header('Content-Disposition: attachment; filename="' . $nombre . '"');
            header('Cache-Control: private, no-store, max-age=0');
            header('X-Content-Type-Options: nosniff');
            $transmitido = fpassthru($archivo);
            fclose($archivo);
            if ($transmitido !== $tamano) {
                error_log('La descarga de una copia de seguridad quedó incompleta.');
            }
        } catch (InvalidArgumentException $exception) {
            http_response_code(400);
            echo 'El nombre de la copia no es válido.';
        } catch (RuntimeException $exception) {
            error_log('No se pudo descargar una copia: ' . $exception->getMessage());
            http_response_code(404);
            echo 'La copia solicitada no está disponible.';
        }
    }

    public function eliminar(): void
    {
        if (!$this->autorizado() || !$this->csrfValido()) {
            return;
        }
        try {
            if (($_POST['confirmar_eliminacion'] ?? '') !== 'ELIMINAR') {
                throw new InvalidArgumentException('Escribe ELIMINAR para confirmar la eliminación.');
            }
            $nombre = is_string($_POST['archivo'] ?? null) ? $_POST['archivo'] : '';
            CopiasSeguridad::eliminar($nombre);
            $_SESSION['copias_mensaje'] = ['ok' => true, 'texto' => 'La copia seleccionada se ha eliminado.'];
        } catch (InvalidArgumentException $exception) {
            $_SESSION['copias_mensaje'] = ['ok' => false, 'texto' => $exception->getMessage()];
        } catch (RuntimeException $exception) {
            error_log('No se pudo eliminar una copia de seguridad: ' . $exception->getMessage());
            $_SESSION['copias_mensaje'] = ['ok' => false, 'texto' => 'No se pudo eliminar la copia seleccionada.'];
        }
        header('Location: ' . rtrim(URL_ROOT, '/') . '/copias-seguridad#contenido');
    }

    private function autorizado(): bool
    {
        if (!(defined('CCSM_DISTRIBUTION') && CCSM_DISTRIBUTION)) {
            http_response_code(404);
            echo 'Página no disponible.';
            return false;
        }
        if (!isset($_SESSION['user_id']) || (int) ($_SESSION['perfil_id'] ?? 0) !== 1) {
            http_response_code(403);
            echo 'Solo el Administrador Maestro puede gestionar las copias.';
            return false;
        }
        return true;
    }

    private function csrfValido(): bool
    {
        if (!is_string($_POST['csrf'] ?? null) || !is_string($_SESSION['copias_csrf'] ?? null)
            || !hash_equals($_SESSION['copias_csrf'], $_POST['csrf'])) {
            http_response_code(403);
            echo 'La solicitud no es válida. Recarga la página.';
            return false;
        }
        return true;
    }
}
