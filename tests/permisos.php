<?php
require __DIR__ . '/../core/Permissions.php';

function verificarPermiso(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

$permisos = Permissions::resolve(2, [
    'ver_socios' => 1,
    'edit_socios' => 0,
], [
    'ver_socios' => 0,
    'ver_dispensario' => 1,
    'anular_ventas' => 1,
]);
verificarPermiso($permisos['ver_socios'] === 0, 'La denegación individual no reemplaza el permiso heredado.');
verificarPermiso($permisos['ver_dispensario'] === 1 && $permisos['anular_ventas'] === 1, 'No se aplicaron permisos individuales concedidos.');
verificarPermiso($permisos['edit_socios'] === 0, 'Se perdió un permiso heredado del perfil.');

$normalizados = Permissions::normalizeOverrides([
    'ver_socios' => 'allow',
    'edit_socios' => 'deny',
    'ver_dispensario' => 'inherit',
]);
verificarPermiso($normalizados === ['ver_socios' => 1, 'edit_socios' => 0], 'La normalización de excepciones es incorrecta.');

$rechazaClaveDesconocida = false;
try {
    Permissions::normalizeOverrides(['permiso_inexistente' => 'allow']);
} catch (InvalidArgumentException $e) {
    $rechazaClaveDesconocida = true;
}
verificarPermiso($rechazaClaveDesconocida, 'Se aceptó un permiso desconocido.');

$_SESSION['perfil_id'] = 2;
$grupos = Permissions::administrationGroups(['edit_bandeja_contacto' => 1]);
verificarPermiso(isset($grupos['Control']), 'No se muestra Control a quien solo puede gestionar mensajes.');
verificarPermiso(count($grupos['Control']) === 1 && $grupos['Control'][0]['url'] === '/contacto/bandeja', 'Se mostraron accesos administrativos no autorizados.');

$maestro = Permissions::resolve(1, []);
$permisosMaestroCompletos = count(array_filter($maestro, static function ($valor) {
    return $valor === 1;
}));
verificarPermiso($permisosMaestroCompletos === count(Permissions::keys()), 'El Administrador Maestro no conserva todos los permisos.');

echo "OK: resolución, excepciones, validación, navegación y Administrador Maestro.\n";
