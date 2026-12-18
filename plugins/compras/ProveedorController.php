<?php
// /src/Controllers/ProveedorController.php

require_once ROOT_PATH . '/core/Controller.php';
foreach (['Proveedor.php', 'vistas/proveedores/index.php', 'vistas/proveedores/edit.php'] as $archivo) {
    if (!is_file(__DIR__ . '/' . $archivo)) {
        error_log('Plugin de compras incompleto: falta ' . $archivo . '.');
        http_response_code(503);
        exit('El plugin de compras está incompleto. Contacta con el administrador.');
    }
}
require_once __DIR__ . '/Proveedor.php';

class ProveedorController extends Controller {

    protected function viewPath($view) {
        return __DIR__ . '/vistas/' . $view . '.php';
    }

    // Listar todos los proveedores
    public function index() {
        $this->render('proveedores/index', [
            'titulo'      => 'Gestión de Proveedores - GreenPower',
            'proveedores' => Proveedor::all()
        ]);
    }

    // Procesar inserción por POST
    public function store() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nombre = trim($_POST['proveedor'] ?? '');
            $descripcion = trim($_POST['descripcion_proveedor'] ?? '');

            if (!empty($nombre)) {
                AnaliticaDemo::resultado(Proveedor::save($nombre, $descripcion));
            } else {
                AnaliticaDemo::resultado(false);
            }

            header('Location: ' . URL_ROOT . '/proveedores');
            exit;
        }
    }

    // Mostrar formulario de edición
    public function edit() {
        $id = intval($_GET['id'] ?? 0);
        $proveedor = Proveedor::find($id);

        if (!$proveedor) {
            header('Location: ' . URL_ROOT . '/proveedores');
            exit;
        }

        $this->render('proveedores/edit', [
            'titulo'    => 'Modificar Proveedor - GreenPower',
            'proveedor' => $proveedor
        ]);
    }

    // Procesar modificaciones por POST
    public function update() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = intval($_POST['id_proveedor'] ?? 0);
            $nombre = trim($_POST['proveedor'] ?? '');
            $descripcion = trim($_POST['descripcion_proveedor'] ?? '');

            if (!empty($nombre)) {
                AnaliticaDemo::resultado(Proveedor::update($id, $nombre, $descripcion));
            } else {
                AnaliticaDemo::resultado(false);
            }

            header('Location: ' . URL_ROOT . '/proveedores');
            exit;
        }
    }
}
?>