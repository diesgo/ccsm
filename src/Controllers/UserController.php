<?php
// /src/Controllers/UserController.php

// 1. Cargamos el controlador base de forma segura usando la constante absoluta
require_once ROOT_PATH . '/core/Controller.php';

// 2. Cargamos los modelos necesarios para interactuar con la base de datos
require_once ROOT_PATH . '/src/Models/User.php';
require_once ROOT_PATH . '/src/Models/Perfil.php';
require_once ROOT_PATH . '/core/Permissions.php';

class UserController extends Controller {

    private function renderCreate(array $data = [])
    {
        $this->render('users/create', array_merge([
            'titulo' => 'Añadir Empleado - GreenPower',
            'perfiles' => Perfil::all(),
            'permissionGroups' => Permissions::definitions(),
            'formData' => [],
            'permissionOverrides' => []
        ], $data));
    }

    private function renderEdit(array $usuario, ?string $error = null, ?array $permissionOverrides = null)
    {
        $protegida = (int) ($usuario['id_user'] ?? 0) === 1 || (int) ($usuario['perfil_id'] ?? 0) === 1;
        $this->render('users/edit', [
            'titulo' => 'Editar Empleado - GreenPower',
            'usuario' => $usuario,
            'perfiles' => Perfil::all(),
            'permissionGroups' => Permissions::definitions(),
            'permissionOverrides' => $protegida ? [] : ($permissionOverrides ?? User::permissionOverrides((int) $usuario['id_user'])),
            'protegida' => $protegida,
            'error' => $error
        ]);
    }

    /**
     * Listar todos los usuarios/empleados registrados en el sistema
     */
    public function index() {
        $this->render('users/index', [
            'titulo'   => 'Gestión de Personal - GreenPower',
            'usuarios' => User::all()
        ]);
    }

    /**
     * Mostrar el formulario de alta para un nuevo empleado
     */
    public function create() {
        $this->renderCreate();
    }

    /**
     * Procesar la inserción de un nuevo empleado (POST)
     */
    public function store() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = trim($_POST['username'] ?? '');
            $password = trim($_POST['password'] ?? '');
            $formData = [
                'nombre' => trim($_POST['nombre'] ?? ''),
                'apellidos' => trim($_POST['apellidos'] ?? ''),
                'email' => trim($_POST['email'] ?? ''),
                'username' => $username,
                'perfil_id' => intval($_POST['perfil_id'] ?? 0),
                'activo' => isset($_POST['activo'])
            ];

            try {
                $overrides = Permissions::normalizeOverrides($_POST['overrides'] ?? []);
            } catch (InvalidArgumentException $e) {
                $this->renderCreate(['error' => $e->getMessage(), 'formData' => $formData]);
                return;
            }

            // Verificar si el username ya está ocupado en el SQL
            if (User::findByUsername($username)) {
                $this->renderCreate([
                    'error' => "El nombre de usuario '{$username}' ya está registrado.",
                    'formData' => $formData,
                    'permissionOverrides' => $overrides
                ]);
                return;
            }

            $data = [
                'nombre'    => $formData['nombre'],
                'apellidos' => $formData['apellidos'],
                'email'     => $formData['email'],
                'username'  => $username,
                'password'  => password_hash($password, PASSWORD_BCRYPT), // Encriptación segura BCRYPT
                'perfil_id' => $formData['perfil_id'],
                'activo'    => $formData['activo'] ? 1 : 0
            ];

            if (User::save($data, $overrides)) {
                AnaliticaDemo::resultado(true);
                header('Location: ' . URL_ROOT . '/usuarios');
                exit;
            } else {
                AnaliticaDemo::resultado(false);
                $this->renderCreate([
                    'error' => Auditoria::activada()
                        ? 'No se pudo guardar la cuenta ni su auditoría. Consulta el registro del servidor.'
                        : 'No se pudo guardar la cuenta y sus permisos. Comprueba que la migración de permisos individuales esté aplicada.',
                    'formData' => $formData,
                    'permissionOverrides' => $overrides
                ]);
            }
        }
    }

    /**
     * Mostrar el formulario de edición de un empleado existente
     */
    public function edit() {
        $id = intval($_GET['id'] ?? 0);
        $usuario = User::find($id);

        if (!$usuario) {
            header('Location: ' . URL_ROOT . '/usuarios');
            exit;
        }

        $this->renderEdit($usuario);
    }

    /**
     * Procesar la actualización de los datos del empleado (POST)
     */
    public function update() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = intval($_POST['id_user'] ?? 0);
            $userOriginal = User::find($id);

            if (!$userOriginal) {
                AnaliticaDemo::resultado(false);
                header('Location: ' . URL_ROOT . '/usuarios');
                exit;
            }
            if ((int) $id === 1 || (int) ($userOriginal['perfil_id'] ?? 0) === 1) {
                http_response_code(403);
                $this->renderEdit($userOriginal, 'La cuenta de Administrador Maestro está protegida y no se puede modificar.');
                return;
            }

            $username = trim($_POST['username'] ?? '');
            try {
                $overrides = Permissions::normalizeOverrides($_POST['overrides'] ?? []);
            } catch (InvalidArgumentException $e) {
                $this->renderEdit($userOriginal, $e->getMessage());
                return;
            }
            
            // Validación de seguridad: el nuevo username no debe pertenecer a otro empleado diferente
            $userExistente = User::findByUsername($username);
            if ($userExistente && $userExistente['id_user'] != $id) {
                $this->renderEdit($userOriginal, "El nombre de usuario '{$username}' ya está siendo usado por otro empleado.", $overrides);
                return;
            }

            // Datos estructurados del formulario
            $data = [
                'nombre'    => trim($_POST['nombre'] ?? ''),
                'apellidos' => trim($_POST['apellidos'] ?? ''),
                'email'     => trim($_POST['email'] ?? ''),
                'username'  => $username,
                'perfil_id' => intval($_POST['perfil_id'] ?? 3),
                'activo'    => isset($_POST['activo']) ? 1 : 0
            ];

            // Lógica inteligente para la contraseña opcional
            $passwordNueva = trim($_POST['password'] ?? '');
            $updatePassword = false;

            if (!empty($passwordNueva)) {
                $data['password'] = password_hash($passwordNueva, PASSWORD_BCRYPT);
                $updatePassword = true;
            }

            // Guardar cambios invocando al modelo
            if (User::update($id, $data, $updatePassword, $overrides)) {
                AnaliticaDemo::resultado(true);
                header('Location: ' . URL_ROOT . '/usuarios');
                exit;
            } else {
                AnaliticaDemo::resultado(false);
                $error = Auditoria::activada()
                    ? 'No se pudieron guardar la cuenta ni su auditoría. Consulta el registro del servidor.'
                    : 'No se pudieron guardar la cuenta y sus permisos. Comprueba que la migración de permisos individuales esté aplicada.';
                $this->renderEdit($userOriginal, $error, $overrides);
            }
        }
    }
}
?>