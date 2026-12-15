<?php
$iconoSeleccionado = $iconoSeleccionado ?? '';
$iconosDispensario = Categoria::iconosDispensario();
$gruposIconos = [
    'dispensario' => $iconosDispensario,
    'cat_generales' => array_diff_key(Categoria::iconosDisponibles(), $iconosDispensario)
];
?>
<fieldset class="mb-3"<?php echo ($errorCampo ?? null) === 'icono' ? ' aria-describedby="error-categoria"' : ''; ?>>
    <legend class="form-label small fw-bold text-secondary"><?php echo Idioma::escapar('cat_icono'); ?></legend>
    <?php foreach ($gruposIconos as $nombreGrupo => $iconos): ?>
    <div class="small fw-bold text-secondary mb-2"><?php echo Idioma::escapar($nombreGrupo); ?></div>
    <div class="d-flex flex-wrap gap-2 mb-3">
        <?php foreach ($iconos as $clase => $etiqueta): ?>
            <?php $idIcono = 'categoria-icono-' . ($clase ?: 'ninguno'); ?>
            <input type="radio" class="btn-check" name="icono" id="<?php echo $idIcono; ?>"
                value="<?php echo $clase; ?>" <?php echo $iconoSeleccionado === $clase ? 'checked' : ''; ?> <?php echo ($errorCampo ?? null) === 'icono' ? 'aria-invalid="true" aria-describedby="error-categoria"' : ''; ?>>
            <label class="btn btn-outline-secondary d-flex flex-column align-items-center justify-content-center gap-1 p-2"
                style="width: 92px; min-height: 72px;" for="<?php echo $idIcono; ?>">
                <i class="bi <?php echo $clase ?: 'bi-slash-circle'; ?> fs-4" aria-hidden="true"></i>
                <span class="small"><?php echo Idioma::escapar('icon_' . str_replace('-', '_', $clase ?: 'ninguno')); ?></span>
            </label>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
    <div class="form-text"><?php echo Idioma::escapar('cat_icono_ayuda'); ?></div>
</fieldset>
