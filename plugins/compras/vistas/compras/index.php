<?php
$compras = $compras ?? [];
$esc = static function ($valor) { return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8'); };
$proveedoresUnicos = [];
foreach ($compras as $compra) {
    $proveedoresUnicos[$compra['proveedor_id']] = $compra['proveedor'];
}
asort($proveedoresUnicos);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <h1 class="h4 mb-0">Compras del club</h1>
    <?php if (!empty($puedeCrear)): ?>
        <a href="<?php echo URL_ROOT; ?>/compras/crear" class="btn btn-success"><i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Registrar compra</a>
    <?php endif; ?>
</div>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger" role="alert"><?php echo $esc($error); ?></div>
<?php else: ?>
<div class="card card-body mb-3">
    <div class="row g-3">
        <div class="col-12 col-md-3">
            <label class="form-label small" for="buscar-albaran-articulo">Artículo</label>
            <input type="search" id="buscar-albaran-articulo" class="form-control" placeholder="Buscar artículo">
        </div>
        <div class="col-12 col-md-3">
            <label class="form-label small" for="filtrar-albaran-proveedor">Proveedor</label>
            <select id="filtrar-albaran-proveedor" class="form-select">
                <option value="todos">Todos los proveedores</option>
                <?php foreach ($proveedoresUnicos as $id => $nombre): ?>
                    <option value="<?php echo (int) $id; ?>"><?php echo $esc($nombre); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small" for="filtro-fecha-desde">Desde</label>
            <input type="date" id="filtro-fecha-desde" class="form-control">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small" for="filtro-fecha-hasta">Hasta</label>
            <input type="date" id="filtro-fecha-hasta" class="form-control">
        </div>
        <div class="col-12 col-md-2 d-flex align-items-end">
            <button type="button" id="btn-limpiar-filtros" class="btn btn-outline-secondary w-100">Limpiar</button>
        </div>
    </div>
</div>
<p class="small text-muted">Cada compra agrupa sus artículos y su total. Los registros anteriores se conservan individualmente. Los filtros muestran la compra completa cuando coincide alguno de sus artículos.</p>
<?php if (!$compras): ?>
    <div class="card card-body text-muted">Todavía no hay compras registradas.</div>
<?php endif; ?>
<?php foreach ($compras as $compra): ?>
    <?php
    $nombres = implode(' ', array_column($compra['lineas'], 'producto'));
    $fechaIso = date('Y-m-d', strtotime($compra['fecha']));
    ?>
    <details class="card mb-3 compra-agrupada" data-producto="<?php echo $esc(strtolower($nombres)); ?>" data-proveedor="<?php echo (int) $compra['proveedor_id']; ?>" data-fecha="<?php echo $fechaIso; ?>">
        <summary class="card-header bg-white p-3">
            <strong><?php echo $esc($compra['proveedor']); ?></strong>
            <span class="small text-muted ms-2"><?php echo date('d/m/Y H:i:s', strtotime($compra['fecha'])); ?></span>
            <div class="d-flex flex-wrap justify-content-between gap-2 mt-2">
                <span class="small">
                    <?php echo $compra['id_albaran'] === null ? 'Registro anterior' : 'Compra #' . (int) $compra['id_albaran']; ?>
                    · <?php echo count($compra['lineas']); ?> artículo(s) · <?php echo $esc(implode(', ', array_column($compra['lineas'], 'producto'))); ?>
                </span>
                <strong class="text-success"><?php echo number_format($compra['total'] / 100, 2, ',', '.'); ?> €</strong>
            </div>
        </summary>
        <div class="table-responsive">
            <table class="table align-middle mb-0 small">
                <thead class="table-light">
                    <tr><th>Artículo</th><th class="text-end">Precio de compra</th><th class="text-end">Cantidad</th><th class="text-end">IVA</th><th class="text-end">Subtotal</th><th class="text-end">Total</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($compra['lineas'] as $linea): ?>
                        <tr>
                            <td><?php echo $esc($linea['producto']); ?></td>
                            <td class="text-end"><?php echo number_format($linea['pcm'], 2, ',', '.'); ?> €</td>
                            <td class="text-end"><?php echo number_format($linea['unidades'], 2, ',', '.'); ?> <?php echo (int) $linea['servicio_id'] === 1 ? 'g' : 'ud'; ?></td>
                            <td class="text-end"><?php echo (int) $linea['iva']; ?>%</td>
                            <td class="text-end"><?php echo number_format($linea['subtotal'], 2, ',', '.'); ?> €</td>
                            <td class="text-end fw-semibold"><?php echo number_format($linea['total'], 2, ',', '.'); ?> €</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </details>
<?php endforeach; ?>
<div id="fila-vacia-filtros" class="alert alert-info d-none" role="status">Ninguna compra coincide con los filtros.</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const articulo = document.getElementById('buscar-albaran-articulo');
    const proveedor = document.getElementById('filtrar-albaran-proveedor');
    const desde = document.getElementById('filtro-fecha-desde');
    const hasta = document.getElementById('filtro-fecha-hasta');
    const compras = [...document.querySelectorAll('.compra-agrupada')];
    function filtrar() {
        let visibles = 0;
        compras.forEach(compra => {
            const coincide = compra.dataset.producto.includes(articulo.value.trim().toLowerCase())
                && (proveedor.value === 'todos' || compra.dataset.proveedor === proveedor.value)
                && (!desde.value || compra.dataset.fecha >= desde.value)
                && (!hasta.value || compra.dataset.fecha <= hasta.value);
            compra.classList.toggle('d-none', !coincide);
            if (coincide) visibles++;
        });
        document.getElementById('fila-vacia-filtros').classList.toggle('d-none', visibles > 0 || compras.length === 0);
    }
    [articulo, proveedor, desde, hasta].forEach(input => input.addEventListener('input', filtrar));
    document.getElementById('btn-limpiar-filtros').addEventListener('click', () => {
        articulo.value = desde.value = hasta.value = '';
        proveedor.value = 'todos';
        filtrar();
    });
});
</script>
<?php endif; ?>
