<?php
require __DIR__ . '/../plugins/compras/Compra.php';

$fila = ['producto_id' => '1', 'pcm' => '0.33', 'unidades' => '1.25', 'iva' => '21', 'pvp_nuevo' => ''];
$lineas = Compra::validarLineas([$fila]);
if ($lineas[0]['subtotal'] != 0.41 || $lineas[0]['total'] != 0.50 || $lineas[0]['pvp_nuevo'] !== null) {
    throw new RuntimeException('Redondeo incorrecto o se cambia el PVP sin indicarlo.');
}
$casos = [
    [], null, ['texto'], [$fila, $fila],
    [array_replace($fila, ['producto_id' => []])],
    [array_replace($fila, ['pcm' => '-1'])],
    [array_replace($fila, ['pcm' => 'NaN'])],
    [array_replace($fila, ['pcm' => '0'])],
    [array_replace($fila, ['pcm' => '1.001'])],
    [array_replace($fila, ['unidades' => '1e3'])],
    [array_replace($fila, ['unidades' => '0'])],
    [array_replace($fila, ['iva' => '99'])],
    [array_replace($fila, ['pvp_nuevo' => []])],
    [array_replace($fila, ['pcm' => '9999999.99', 'unidades' => '9999999.99'])],
];
foreach ($casos as $caso) {
    $rechazado = false;
    try {
        Compra::validarLineas($caso);
    } catch (InvalidArgumentException $e) {
        $rechazado = true;
    }
    if (!$rechazado) {
        throw new RuntimeException('Se aceptaron datos de compra inválidos.');
    }
}
echo "OK: redondeos, PVP opcional y " . count($casos) . " casos inválidos rechazados.\n";
