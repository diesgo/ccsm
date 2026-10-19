<?php
$proveedores = $proveedores ?? [];
$productos = $productos ?? [];
$formData = $formData ?? [];
$esc = static function ($valor) {
    return htmlspecialchars(is_scalar($valor) ? (string) $valor : '', ENT_QUOTES, 'UTF-8');
};
$lineasIniciales = is_array($formData['lineas'] ?? null) ? array_values($formData['lineas']) : [[]];
$proveedorSeleccionado = is_scalar($formData['proveedor_id'] ?? null) ? (string) $formData['proveedor_id'] : '';
?>
<div class="mb-3">
    <a href="<?php echo URL_ROOT; ?>/compras" class="btn btn-outline-secondary btn-sm">Volver a compras</a>
</div>
<div class="card shadow-sm border-0">
    <div class="card-header bg-success text-white py-3">
        <h1 class="h5 mb-0">Registrar compra</h1>
    </div>
    <div class="card-body">
        <p class="text-muted">Selecciona el proveedor y añade los artículos recibidos. Toda la compra se confirma en una sola operación.</p>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" role="alert"><?php echo $esc($error); ?></div>
        <?php endif; ?>
        <?php if (empty($catalogoNoDisponible)): ?>
        <form action="<?php echo URL_ROOT; ?>/compras/guardar" method="POST" id="form-compra" autocomplete="off">
            <input type="hidden" name="csrf" value="<?php echo $esc($_SESSION['compras_csrf']); ?>">
            <input type="hidden" name="cantidad_lineas" id="cantidad-lineas" value="0">
            <div class="mb-4">
                <label for="proveedor_id" class="form-label fw-semibold">Proveedor de la compra *</label>
                <select name="proveedor_id" id="proveedor_id" class="form-select" required>
                    <option value="">Selecciona un proveedor</option>
                    <?php foreach ($proveedores as $proveedor): ?>
                        <option value="<?php echo (int) $proveedor['id_proveedor']; ?>" <?php echo $proveedorSeleccionado === (string) $proveedor['id_proveedor'] ? 'selected' : ''; ?>>
                            <?php echo $esc($proveedor['proveedor']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div id="lineas-compra" class="d-grid gap-3"></div>
            <button type="button" id="agregar-linea" class="btn btn-outline-success mt-3"><i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Añadir artículo</button>
            <div class="border-top pt-3 mt-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div aria-live="polite">
                    <div class="small text-muted">Subtotal: <span id="subtotal-compra">0,00 €</span> · IVA: <span id="iva-compra">0,00 €</span></div>
                    <strong>Total compra: <span id="total-compra">0,00 €</span></strong>
                </div>
                <button type="submit" class="btn btn-success">Confirmar compra completa</button>
            </div>
        </form>
        <noscript><div class="alert alert-warning mt-3">Activa JavaScript para añadir artículos y registrar una compra.</div></noscript>
        <template id="plantilla-linea">
            <section class="linea-compra card border bg-light">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h6 mb-0 titulo-linea"></h2>
                        <button type="button" class="btn btn-sm btn-outline-danger quitar-linea">Quitar artículo</button>
                    </div>
                    <label class="form-label fw-semibold" data-label="producto_id">Artículo *</label>
                    <select class="form-select mb-3" data-campo="producto_id" required>
                        <option value="">Selecciona un artículo</option>
                        <?php foreach ($productos as $producto): ?>
                            <option value="<?php echo (int) $producto['id_producto']; ?>"><?php echo $esc($producto['producto']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="estado-producto alert alert-secondary small d-none" aria-live="polite">
                        <strong>Estado actual:</strong>
                        stock <span data-estado="stock"></span> · precio de compra <span data-estado="precio"></span> · PVP <span data-estado="pvp"></span>
                        <div>Stock previsto tras la entrada: <span data-estado="previsto"></span></div>
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold" data-label="pcm">Precio de compra (€/ud) *</label>
                            <input type="number" class="form-control" data-campo="pcm" step="0.01" min="0.01" max="9999999.99" required>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold" data-label="unidades">Cantidad (ud) *</label>
                            <input type="number" class="form-control" data-campo="unidades" step="1" min="1" max="9999999.99" required>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold" data-label="iva">IVA *</label>
                            <select class="form-select" data-campo="iva" required>
                                <option value="21">21%</option>
                                <option value="10">10%</option>
                                <option value="4">4%</option>
                                <option value="0">0%</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold" data-label="pvp_nuevo">Nuevo PVP (opcional)</label>
                            <input type="number" class="form-control" data-campo="pvp_nuevo" step="0.01" min="0" max="9999999.99" placeholder="Conservar PVP actual">
                        </div>
                    </div>
                    <div class="mt-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <label class="small" data-label="margen">Margen orientativo (%)</label>
                            <input type="number" class="form-control form-control-sm" style="width: 90px;" data-campo="margen" min="0" max="1000" step="0.01" value="<?php echo $esc($margen ?? 30); ?>">
                            <button type="button" class="btn btn-sm btn-outline-primary sugerir-pvp">Usar PVP sugerido</button>
                        </div>
                        <strong class="small">Total línea (IVA incluido): <span class="total-linea">0,00 €</span></strong>
                    </div>
                </div>
            </section>
        </template>
        <script>
            window.COMPRA_PRODUCTOS = <?php echo json_encode($productos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR); ?>;
            window.COMPRA_LINEAS = <?php echo json_encode($lineasIniciales, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR); ?>;
        </script>
        <script src="<?php echo URL_ROOT; ?>/js/compras.js?v=<?php echo filemtime(ROOT_PATH . '/public/js/compras.js'); ?>"></script>
        <?php endif; ?>
    </div>
</div>
