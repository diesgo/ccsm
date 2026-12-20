<?php

require_once __DIR__ . '/../plugins/control_inventario/ControlInventario.php';

foreach ([
    [['visible' => 1, 'dispensario' => 3, 'umbral' => 3], true],
    [['visible' => 1, 'dispensario' => 4, 'umbral' => 3], false],
    [['visible' => 1, 'dispensario' => 0, 'umbral' => null], false],
    [['visible' => 0, 'dispensario' => 0, 'umbral' => 3], false],
] as [$producto, $esperado]) {
    if (ControlInventario::necesitaAtencion($producto) !== $esperado) {
        throw new RuntimeException('Estado de inventario incorrecto.');
    }
}
foreach ([['1.5', 2], ['-1', 1], ['1.234', 1], ['1e2', 1], ['2', 0]] as [$valor, $servicio]) {
    try {
        ControlInventario::umbral($valor, $servicio);
        throw new RuntimeException('Se ha aceptado un umbral inválido.');
    } catch (InvalidArgumentException $e) {
    }
}
if (ControlInventario::umbral('1,25', 1) !== '1.25' || ControlInventario::umbral('3.00', 2) !== '3.00') {
    throw new RuntimeException('No se han aceptado umbrales válidos.');
}
echo "OK: estados y validación de control de inventario.\n";
