<?php
$esc = static function ($valor): string {
    return htmlspecialchars(is_scalar($valor) ? (string) $valor : '', ENT_QUOTES, 'UTF-8');
};
$formData = $formData ?? [];
?>
<div class="mx-auto" style="max-width: 1100px;">
    <h1 class="h2 fw-bold">Control de inventario</h1>
    <p>Configura el mínimo por producto. Se avisa cuando las existencias son iguales o inferiores al umbral. Esta pantalla no modifica el stock.</p>
    <?php if (!empty($error)): ?><div class="alert alert-danger" role="alert" id="error-inventario" tabindex="-1"><?php echo $esc($error); ?></div><script>document.getElementById('error-inventario').focus();</script><?php endif; ?>
    <?php if (!empty($mensaje)): ?><div class="alert alert-success" role="status"><?php echo $esc($mensaje); ?></div><?php endif; ?>
    <?php if (isset($productos)): ?>
        <?php $alertas = array_filter($productos, ['ControlInventario', 'necesitaAtencion']); ?>
        <section>
            <h2 class="h4">Alertas de existencias</h2>
            <?php if (!$alertas): ?><p>No hay alertas con los umbrales configurados.</p><?php else: ?>
                <ul>
                    <?php foreach ($alertas as $producto): ?>
                        <li><?php echo $esc($producto['producto']); ?>: <?php echo $esc($producto['dispensario']); ?> / <?php echo $esc($producto['umbral']); ?> <?php echo (int) $producto['servicio_id'] === 1 ? 'g' : 'ud'; ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
        <section>
            <h2 class="h4">Umbrales por producto</h2>
            <p>Deja el umbral vacío para desactivar su alerta. Los productos no visibles no generan alertas.</p>
            <?php if (!$productos): ?><p>No hay productos.</p><?php else: ?>
                <div class="table-responsive position-relative" tabindex="0" role="region" aria-label="Umbrales por producto">
                    <table class="table table-striped align-middle">
                        <thead><tr><th scope="col">Producto</th><th scope="col">Existencias</th><th scope="col">Estado</th><th scope="col">Umbral</th></tr></thead>
                        <tbody>
                        <?php foreach ($productos as $producto): ?>
                            <?php
                            $id = (string) $producto['id_producto'];
                            $unidad = (int) $producto['servicio_id'] === 1 ? 'g' : ((int) $producto['servicio_id'] === 2 ? 'ud' : '');
                            $esProducto = $esc($formData['producto_id'] ?? '') === $id;
                            $valor = $esProducto ? ($formData['umbral'] ?? '') : ($producto['umbral'] ?? '');
                            ?>
                            <tr>
                                <td><?php echo $esc($producto['producto']); ?></td>
                                <td><?php echo $esc($producto['dispensario']); ?> <?php echo $esc($unidad); ?></td>
                                <td><?php echo (int) $producto['visible'] !== 1 ? 'No visible' : ($producto['umbral'] === null ? 'Sin umbral' : (ControlInventario::necesitaAtencion($producto) ? 'Stock bajo' : 'Disponible')); ?></td>
                                <td>
                                    <?php if ($puedeEditar && $unidad !== ''): ?>
                                        <form method="post" action="<?php echo $esc(rtrim(URL_ROOT, '/') . '/control-inventario/guardar'); ?>" class="d-flex flex-wrap gap-2">
                                            <input type="hidden" name="csrf" value="<?php echo $esc($_SESSION['control_inventario_csrf']); ?>">
                                            <input type="hidden" name="producto_id" value="<?php echo $esc($id); ?>">
                                            <label class="visually-hidden" for="umbral-<?php echo $esc($id); ?>">Umbral de <?php echo $esc($producto['producto']); ?> (<?php echo $esc($unidad); ?>)</label>
                                            <input class="form-control" id="umbral-<?php echo $esc($id); ?>" name="umbral" type="number" min="0" max="99999999.99" step="<?php echo $unidad === 'ud' ? '1' : '0.01'; ?>" value="<?php echo $esc($valor); ?>"<?php if (!empty($errorUmbral) && $esProducto): ?> aria-invalid="true" aria-describedby="error-inventario"<?php endif; ?>>
                                            <button class="btn btn-outline-success" type="submit">Guardar <span class="visually-hidden">umbral de <?php echo $esc($producto['producto']); ?></span></button>
                                        </form>
                                    <?php else: ?><?php echo $producto['umbral'] === null ? 'Sin umbral' : $esc($producto['umbral']) . ' ' . $esc($unidad); ?><?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>
