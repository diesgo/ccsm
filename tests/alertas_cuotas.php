<?php

require_once __DIR__ . '/../plugins/alertas_cuotas/AlertasCuotas.php';

foreach ([
    ['2026-01-01', null, 'Vencida'],
    ['2026-01-02', null, 'Próxima a vencer'],
    ['2026-01-17', null, 'Próxima a vencer'],
    ['2026-01-18', null, 'Pendiente'],
    ['2026-01-01', '2026-01-02', 'Pagada'],
] as [$vencimiento, $pagado, $esperado]) {
    if (AlertasCuotas::estado(['vencimiento' => $vencimiento, 'pagado_el' => $pagado], '2026-01-02') !== $esperado) {
        throw new RuntimeException('Estado de cuota incorrecto.');
    }
}
foreach (['2026-02-30', '2026-2-01', '0000-01-01', '0999-12-31', '', null] as $fecha) {
    try {
        AlertasCuotas::fecha($fecha);
        throw new RuntimeException('Se ha aceptado una fecha inválida.');
    } catch (InvalidArgumentException $e) {
    }
}
foreach (['-1', '1.234', '1e2', '123456789', '', null] as $importe) {
    try {
        AlertasCuotas::importe($importe);
        throw new RuntimeException('Se ha aceptado un importe inválido.');
    } catch (InvalidArgumentException $e) {
    }
}
if (AlertasCuotas::importe('12,50') !== '12.50') {
    throw new RuntimeException('No se ha normalizado el importe.');
}
echo "OK: estados y validación de alertas de cuotas.\n";
