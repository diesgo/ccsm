<?php $c = $categoria ?? []; $errorCampo = $errorCampo ?? null; ?>
<div lang="<?php echo Idioma::actual(); ?>">
<div class="mb-4">
    <a href="<?php echo URL_ROOT; ?>/categorias" class="btn btn-outline-secondary btn-sm fw-bold">
        <i class="fas fa-arrow-left me-1"></i> <?php echo Idioma::escapar('soc_volver'); ?>
    </a>
</div>

<div class="card shadow-sm border-0 rounded-3">
    <div class="card-header bg-white py-3 border-bottom">
        <h2 class="h5 fw-bold text-dark mb-0"><i class="fas fa-edit text-warning me-2"></i><?php echo Idioma::escapar('cat_modificar'); ?> #<?php echo $c['id_categoria']; ?></h2>
    </div>
    <div class="card-body p-4">
        <?php if (!empty($error)): ?>
            <div id="error-categoria" class="alert alert-danger" role="alert" tabindex="-1"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <form action="<?php echo URL_ROOT; ?>/categorias/actualizar" method="POST" autocomplete="off">
            <input type="hidden" name="id_categoria" value="<?php echo $c['id_categoria']; ?>">
            <p class="small text-muted"><?php echo Idioma::escapar('campos_obligatorios'); ?></p>

            <div class="row g-3 mb-3">
                <div class="col-12 col-md-6">
                    <label for="categoria" class="form-label small fw-bold text-secondary"><?php echo Idioma::escapar('cat_nombre'); ?> <span aria-hidden="true">*</span></label>
                    <input type="text" name="categoria" id="categoria" class="form-control fw-bold" value="<?php echo htmlspecialchars($c['categoria'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" <?php echo $errorCampo === 'categoria' ? 'aria-invalid="true" aria-describedby="error-categoria"' : ''; ?> required>
                </div>
                <div class="col-12">
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" name="activo" id="activo" value="1" <?php echo ($c['activo'] ?? 0) == 1 ? 'checked' : ''; ?>>
                        <label class="form-check-label small fw-bold text-dark" for="activo"><?php echo Idioma::escapar('cat_activa'); ?></label>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 mb-3">
                <label for="servicio_id" class="form-label small fw-bold text-secondary"><?php echo Idioma::escapar('cat_despacho'); ?> <span aria-hidden="true">*</span></label>
                <select name="servicio_id" id="servicio_id" class="form-select fw-bold" aria-describedby="ayuda-servicio" required>
                    <option value="2" <?php echo (intval($c['servicio_id'] ?? 2) === 2) ? 'selected' : ''; ?>><?php echo Idioma::escapar('cat_unidades'); ?></option>
                    <option value="1" <?php echo (intval($c['servicio_id'] ?? 2) === 1) ? 'selected' : ''; ?>><?php echo Idioma::escapar('cat_granel'); ?></option>
                </select>
                <div id="ayuda-servicio" class="form-text text-muted small mt-1"><?php echo Idioma::escapar('cat_despacho_ayuda'); ?></div>
            </div>
            <?php
            $iconoSeleccionado = $c['icono'] ?? '';
            include __DIR__ . '/selector-icono.php';
            ?>
            <div class="pt-3 border-top d-flex gap-2">
                <a href="<?php echo URL_ROOT; ?>/categorias" class="btn btn-light border fw-bold px-4"><?php echo Idioma::escapar('cancelar'); ?></a>
                <button type="submit" class="btn btn-warning text-dark fw-bold px-4 shadow-sm">
                    <i class="fas fa-sync-alt me-1"></i> <?php echo Idioma::escapar('cat_actualizar'); ?>
                </button>
            </div>
        </form>
    </div>
</div>
</div>
<?php if (!empty($error)): ?><script>document.getElementById('error-categoria').focus();</script><?php endif; ?>