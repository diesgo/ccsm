<?php
// /src/Controllers/AuthController.php

// Cargamos el controlador base y el modelo de usuario subiendo niveles limpios
require_once dirname(dirname(__DIR__)) . '/core/Controller.php';
require_once dirname(__DIR__) . '/Models/User.php';
require_once dirname(dirname(__DIR__)) . '/core/Permissions.php';
require_once dirname(dirname(__DIR__)) . '/core/Auditoria.php';

class AuthController extends Controller
{

    /**
    * Muestra el formulario visual de inicio de sesión
    */
    public function showLogin()
    {
        // 🌟 CORRECCIÓN DE REBOTE: Si ya tiene sesión, lo mandamos a su pantalla correspondiente
        if (isset($_SESSION['user_id'])) {
            $this->redirectForPermissions(Permissions::current());
        }

        $this->render('auth/login', [
            'titulo' => 'Iniciar Sesión - GreenPower',
            'error' => $_SESSION['demo_error'] ?? (isset($_GET['auditoria_error'])
                ? 'Se ha cerrado la sesión, pero no se pudo registrar la salida. Consulta el registro del servidor.' : null)
        ]);
        unset($_SESSION['demo_error']);
    }

    public function showDemo()
    {
        if (!Demo::habilitada()) {
            http_response_code(404);
            echo 'La demo no está disponible.';
            return;
        }
        if (isset($_SESSION['user_id'])) {
            $this->showLogin();
            return;
        }
        $this->render('auth/demo', [
            'titulo' => Idioma::texto('demo_titulo') . ' - GreenPower'
        ]);
    }

    /**
    * Procesa el formulario de login cargando dinámicamente el perfil y los permisos RBAC reales
    */
    public function login()
    {
        if (isset($_SESSION['user_id'])) {
            $this->showLogin();
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            if (!(defined('CCSM_DISTRIBUTION') && CCSM_DISTRIBUTION)) {
                $password = trim($password);
            }

            // 🌟 CUENTA DE PRIMER INICIO: solo vale mientras no exista ningún usuario en la base de datos
            if (!(defined('CCSM_DISTRIBUTION') && CCSM_DISTRIBUTION)
                && $username === 'admin' && $password === 'admin123' && User::count() === 0) {
                if (!$this->registrarEntrada(1)) {
                    return;
                }
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_regenerate_id(true);
                }

                $_SESSION['user_id']   = 1;
                $_SESSION['username']  = 'admin';
                $_SESSION['nombre']    = 'ADMINISTRADOR SUPREMO';
                $_SESSION['perfil_id'] = 1;
                $_SESSION['permisos'] = Permissions::current();

                header('Location: ' . URL_ROOT . '/');
                exit;
            }

            // 🌟 VALIDACIÓN ORDINARIA POR BASE DE DATOS REAL
            $user = User::findByUsername($username);
            if ($user && password_verify($password, $user['password'])) {
                $perfilId = (int) $user['perfil_id'];
                try {
                    $permisos = Permissions::forUser(Database::getConnection(), (int) $user['id_user'], $perfilId);
                } catch (PDOException $e) {
                    error_log('No se pudieron cargar los permisos del usuario (SQLSTATE ' . $e->getCode() . ').');
                    http_response_code(503);
                    $this->render('auth/login', [
                        'titulo' => 'Iniciar Sesión - GreenPower',
                        'error' => 'No se pudieron cargar los permisos de la cuenta. Comprueba que la migración de permisos individuales esté aplicada.'
                    ]);
                    return;
                } catch (RuntimeException $e) {
                    error_log('No se pudieron resolver los permisos de la cuenta: ' . $e->getMessage());
                    http_response_code(503);
                    $this->render('auth/login', [
                        'titulo' => 'Iniciar Sesión - GreenPower',
                        'error' => 'No se pudieron cargar los permisos de la cuenta. Contacta con el administrador.'
                    ]);
                    return;
                }

                if (!$this->registrarEntrada((int) $user['id_user'])) {
                    return;
                }
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_regenerate_id(true);
                }

                $_SESSION['user_id']   = intval($user['id_user']);
                $_SESSION['username']  = $user['username'];
                $_SESSION['nombre']    = $user['nombre'];
                $_SESSION['perfil_id'] = $perfilId;
                $_SESSION['permisos'] = $permisos;
                $_SESSION['idioma'] = isset(Idioma::opciones()[$user['idioma'] ?? '']) ? $user['idioma'] : 'es';
                $this->redirectForPermissions($permisos);
            } else {
                $this->render('auth/login', [
                    'titulo' => 'Iniciar Sesión - GreenPower',
                    'error'  => Idioma::texto('error_credenciales'),
                    'errorTraducido' => true
                ]);
            }
        }
    }

    private function registrarEntrada(int $usuario): bool
    {
        if (!Auditoria::activada()) {
            return true;
        }
        try {
            Auditoria::registrar(Database::getConnection(), $usuario, 'entrada', 'sesion', null);
            return true;
        } catch (PDOException | RuntimeException $e) {
            error_log('No se pudo registrar el inicio de sesión (código ' . $e->getCode() . ').');
            http_response_code(503);
            $this->render('auth/login', [
                'titulo' => 'Iniciar Sesión - GreenPower',
                'error' => 'No se pudo registrar el acceso. Consulta el registro del servidor.'
            ]);
            return false;
        }
    }

    private function redirectForPermissions(array $permissions)
    {
        if (Permissions::hasAdministrationAccess($permissions)) {
            header('Location: ' . URL_ROOT . '/');
            exit;
        }
        if ((int) ($permissions['ver_dispensario'] ?? 0) === 1) {
            header('Location: ' . URL_ROOT . '/dispensario');
            exit;
        }

        http_response_code(403);
        $this->render('auth/login', [
            'titulo' => 'Iniciar Sesión - GreenPower',
            'error' => 'La cuenta no tiene acceso asignado a ninguna sección. Contacta con el administrador.'
        ]);
        exit;
    }

    /**
    * Cierra la sesión de forma limpia destruyendo cookies residuales
    */
    public function logout()
    {
        if (Demo::activa() || isset($_SESSION['demo_salida_id'])) {
            header('Location: ' . URL_ROOT . '/demo/salir');
            exit;
        }
        try {
            Demo::terminar();
        } catch (PDOException | RuntimeException $e) {
            error_log('Error al cerrar demo: ' . $e->getMessage());
            http_response_code(503);
            $this->render('auth/login', [
                'titulo' => 'Cerrar sesión - GreenPower',
                'error' => 'No se pudo eliminar el entorno demo. Contacta con el administrador o vuelve a intentar salir.'
            ]);
            return;
        }
        $falloAuditoria = false;
        if (Auditoria::activada() && isset($_SESSION['user_id'])) {
            try {
                $dbAuditoria = Database::conectarServidor();
                $dbAuditoria->exec('USE `' . str_replace('`', '``', DB_NAME) . '`');
                Auditoria::registrar($dbAuditoria, Auditoria::usuarioActual(), 'salida', 'sesion', null);
            } catch (PDOException | RuntimeException $e) {
                error_log('No se pudo registrar el cierre de sesión (código ' . $e->getCode() . ').');
                $falloAuditoria = true;
            }
        }
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
        session_destroy();
        header('Location: ' . URL_ROOT . '/login' . ($falloAuditoria ? '?auditoria_error=1' : ''));
        exit;
    }

    public function demo()
    {
        if (isset($_SESSION['user_id'])) {
            $this->showLogin();
            return;
        }
        if (isset($_SESSION['demo_salida_id'])) {
            header('Location: ' . URL_ROOT . '/demo/salir');
            return;
        }
        try {
            if (!is_string($_POST['csrf'] ?? null)
                || !isset($_SESSION['demo_entrada_csrf'])
                || !hash_equals($_SESSION['demo_entrada_csrf'], $_POST['csrf'])) {
                throw new InvalidArgumentException('La solicitud ha caducado. Vuelve a enviar el formulario de acceso a la demo.');
            }
            $visitante = RegistroDemo::validarVisitante($_POST);
        } catch (InvalidArgumentException $e) {
            http_response_code(400);
            $this->render('auth/demo', [
                'titulo' => Idioma::texto('demo_titulo') . ' - GreenPower', 'error' => $e->getMessage(),
                'demoNombre' => is_string($_POST['demo_nombre'] ?? null) ? $_POST['demo_nombre'] : '',
                'demoEmail' => is_string($_POST['demo_email'] ?? null) ? $_POST['demo_email'] : '',
                'demoAviso' => ($_POST['demo_aviso'] ?? '') === '1',
                'camposInvalidos' => $e instanceof ValidacionVisitanteException ? $e->campos : []
            ]);
            return;
        }
        try {
            Demo::iniciar($visitante);
            session_regenerate_id(true);
            header('Location: ' . URL_ROOT . '/');
            exit;
        } catch (PDOException | RuntimeException $e) {
            error_log('Error al iniciar demo: ' . $e->getMessage());
            http_response_code(503);
            $this->render('auth/demo', [
                'titulo' => Idioma::texto('demo_titulo') . ' - GreenPower',
                'error' => 'No se pudo preparar la demo aislada. Revisa los permisos de creación de bases de datos y el registro del servidor.',
                'demoNombre' => $visitante['nombre'],
                'demoEmail' => $visitante['email'],
                'demoAviso' => true
            ]);
        }
    }
}
?>
