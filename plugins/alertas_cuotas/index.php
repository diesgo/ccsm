<?php
$esc = static function ($valor): string {
    return htmlspecialchars(is_scalar($valor) ? (string) $valor : '', ENT_QUOTES, 'UTF-8');
};
$formData = $formData ?? [];
$campoError = $campoError ?? null;
$esCorreccion = $esCorreccion ?? false;
$nuevo = $esCorreccion ? [] : $formData;
$hoy = date('Y-m-d');
?>
<div class="mx-auto" style="max-width: 1100px;">
    <h1 class="h2 fw-bold">Alertas de cuotas</h1>
    <p>Registro manual informativo. Se avisa 15 días antes del vencimiento. No realiza cobros ni modifica saldos o caja.</p>
    <?php if (!empty($error)): ?><div class="alert alert-danger" role="alert" id="error-cuotas" tabindex="-1"><?php echo $esc($error); ?></div><script>document.getElementById('error-cuotas').focus();</script><?php endif; ?>
    <?php if (!empty($mensaje)): ?><div class="alert alert-success" role="status"><?php echo $esc($mensaje); ?></div><?php endif; ?>
    <?php if (isset($socios, $registros)): ?>
        <?php if ($puedeEditar): ?>
            <section class="card mb-4">
                <div class="card-body">
                    <h2 class="h4">Registrar vencimiento</h2>
                    <p>Todos los campos son obligatorios.</p>
                    <form method="post" action="<?php echo $esc(rtrim(URL_ROOT, '/') . '/alertas-cuotas/guardar'); ?>" class="row g-3">
                        <input type="hidden" name="csrf" value="<?php echo $esc($_SESSION['alertas_cuotas_csrf']); ?>">
                        <div class="col-md-5">
                            <label for="cuota-socio" class="form-label">Socio</label>
                            <select class="form-select" id="cuota-socio" name="socio_id" required<?php if (!$esCorreccion && $campoError === 'socio_id'): ?> aria-invalid="true" aria-describedby="error-cuotas"<?php endif; ?>>
                                <option value="">Selecciona un socio</option>
                                <?php foreach ($socios as $socio): ?>
                                    <option value="<?php echo $esc($socio['id_socio']); ?>" <?php echo $esc($nuevo['socio_id'] ?? '') === (string) $socio['id_socio'] ? 'selected' : ''; ?>><?php echo $esc(trim($socio['nombre'] . ' ' . $socio['apellidos'])); ?> (<?php echo $esc($socio['id_socio']); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="cuota-vencimiento" class="form-label">Vencimiento</label>
                            <input class="form-control" id="cuota-vencimiento" name="vencimiento" type="date" required value="<?php echo $esc($nuevo['vencimiento'] ?? ''); ?>"<?php if (!$esCorreccion && $campoError === 'vencimiento'): ?> aria-invalid="true" aria-describedby="error-cuotas"<?php endif; ?>>
                        </div>
                        <div class="col-md-2">
                            <label for="cuota-importe" class="form-label">Importe (€)</label>
                            <input class="form-control" id="cuota-importe" name="importe" type="number" min="0" max="99999999.99" step="0.01" required value="<?php echo $esc($nuevo['importe'] ?? ''); ?>"<?php if (!$esCorreccion && $campoError === 'importe'): ?> aria-invalid="true" aria-describedby="error-cuotas"<?php endif; ?>>
                        </div>
                        <div class="col-md-2 d-flex align-items-end"><button class="btn btn-success" type="submit">Guardar</button></div>
                    </form>
                </div>
            </section>
        <?php endif; ?>
        <section>
            <h2 class="h4">Vencimientos y pagos</h2>
            <?php if (!$registros): ?><p>Aún no hay registros.</p><?php else: ?>
                <div class="table-responsive position-relative" tabindex="0" role="region" aria-label="Vencimientos y pagos">
                    <table class="table table-striped align-middle">
                        <thead><tr><th scope="col">Socio</th><th scope="col">Vencimiento</th><th scope="col">Importe</th><th scope="col">Estado</th><th scope="col">Pago</th></tr></thead>
                        <tbody>
                        <?php foreach ($registros as $registro): ?>
                            <tr>
                                <td><?php echo $esc(trim($registro['nombre'] . ' ' . $registro['apellidos'])); ?> (<?php echo $esc($registro['socio_id']); ?>)</td>
                                <td><?php echo $esc($registro['vencimiento']); ?></td>
                                <td><?php echo $esc(number_format((float) $registro['importe'], 2, ',', '.')); ?> €</td>
                                <td><?php echo $esc(AlertasCuotas::estado($registro, $hoy)); ?></td>
                                <td>
                                    <?php if ($registro['pagado_el'] !== null): ?>
                                        <?php echo $esc($registro['pagado_el']); ?>
                                    <?php elseif ($puedeEditar): ?>
                                        <form method="post" action="<?php echo $esc(rtrim(URL_ROOT, '/') . '/alertas-cuotas/pagar'); ?>" class="d-flex flex-wrap gap-2">
                                            <input type="hidden" name="csrf" value="<?php echo $esc($_SESSION['alertas_cuotas_csrf']); ?>">
                                            <input type="hidden" name="id" value="<?php echo $esc($registro['id']); ?>">
                                            <label class="visually-hidden" for="pago-<?php echo $esc($registro['id']); ?>">Fecha de pago obligatoria de <?php echo $esc(trim($registro['nombre'] . ' ' . $registro['apellidos'])); ?>, vencimiento <?php echo $esc($registro['vencimiento']); ?></label>
                                            <?php $errorPago = !$esCorreccion && $campoError === 'pagado_el' && $esc($formData['id'] ?? '') === (string) $registro['id']; ?>
                                            <input class="form-control" id="pago-<?php echo $esc($registro['id']); ?>" name="pagado_el" type="date" max="<?php echo $esc($hoy); ?>" value="<?php echo $esc($errorPago ? ($formData['pagado_el'] ?? '') : $hoy); ?>" required<?php if ($errorPago): ?> aria-invalid="true" aria-describedby="error-cuotas"<?php endif; ?>>
                                            <button class="btn btn-outline-success" type="submit">Registrar pago <span class="visually-hidden">de <?php echo $esc(trim($registro['nombre'] . ' ' . $registro['apellidos'])); ?>, vencimiento <?php echo $esc($registro['vencimiento']); ?></span></button>
                                        </form>
                                    <?php else: ?>—<?php endif; ?>
                                    <?php if ($puedeEditar): ?>
                                        <?php
                                        $esRegistro = $esCorreccion && $esc($formData['id'] ?? '') === (string) $registro['id'];
                                        $datos = $esRegistro ? $formData : $registro;
                                        $socioActivo = in_array((string) $registro['socio_id'], array_map('strval', array_column($socios, 'id_socio')), true);
                                        $idRegistro = $esc($registro['id']);
                                        ?>
                                        <details class="mt-2"<?php echo $esRegistro ? ' open' : ''; ?>>
                                            <summary>Corregir registro <span class="visually-hidden">de <?php echo $esc(trim($registro['nombre'] . ' ' . $registro['apellidos'])); ?>, vencimiento <?php echo $esc($registro['vencimiento']); ?></span></summary>
                                            <form method="post" action="<?php echo $esc(rtrim(URL_ROOT, '/') . '/alertas-cuotas/corregir'); ?>" class="mt-2">
                                                <input type="hidden" name="csrf" value="<?php echo $esc($_SESSION['alertas_cuotas_csrf']); ?>">
                                                <input type="hidden" name="id" value="<?php echo $idRegistro; ?>">
                                                <p>Socio, vencimiento e importe son obligatorios. Deja vacía la fecha de pago para marcarla pendiente.</p>
                                                <label class="form-label" for="corregir-socio-<?php echo $idRegistro; ?>">Socio</label>
                                                <select class="form-select mb-2" id="corregir-socio-<?php echo $idRegistro; ?>" name="socio_id" required<?php if ($esRegistro && $campoError === 'socio_id'): ?> aria-invalid="true" aria-describedby="error-cuotas"<?php endif; ?>>
                                                    <?php if (!$socioActivo): ?>
                                                        <option value="<?php echo $esc($registro['socio_id']); ?>"<?php echo $esc($datos['socio_id'] ?? '') === (string) $registro['socio_id'] ? ' selected' : ''; ?>><?php echo $esc(trim($registro['nombre'] . ' ' . $registro['apellidos'])); ?> (<?php echo $esc($registro['socio_id']); ?>, inactivo)</option>
                                                    <?php endif; ?>
                                                    <?php foreach ($socios as $socio): ?>
                                                        <option value="<?php echo $esc($socio['id_socio']); ?>"<?php echo $esc($datos['socio_id'] ?? '') === (string) $socio['id_socio'] ? ' selected' : ''; ?>><?php echo $esc(trim($socio['nombre'] . ' ' . $socio['apellidos'])); ?> (<?php echo $esc($socio['id_socio']); ?>)</option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <label class="form-label" for="corregir-vencimiento-<?php echo $idRegistro; ?>">Vencimiento</label>
                                                <input class="form-control mb-2" id="corregir-vencimiento-<?php echo $idRegistro; ?>" name="vencimiento" type="date" required value="<?php echo $esc($datos['vencimiento'] ?? ''); ?>"<?php if ($esRegistro && $campoError === 'vencimiento'): ?> aria-invalid="true" aria-describedby="error-cuotas"<?php endif; ?>>
                                                <label class="form-label" for="corregir-importe-<?php echo $idRegistro; ?>">Importe (€)</label>
                                                <input class="form-control mb-2" id="corregir-importe-<?php echo $idRegistro; ?>" name="importe" type="number" min="0" max="99999999.99" step="0.01" required value="<?php echo $esc($datos['importe'] ?? ''); ?>"<?php if ($esRegistro && $campoError === 'importe'): ?> aria-invalid="true" aria-describedby="error-cuotas"<?php endif; ?>>
                                                <label class="form-label" for="corregir-pago-<?php echo $idRegistro; ?>">Fecha de pago (opcional)</label>
                                                <input class="form-control mb-2" id="corregir-pago-<?php echo $idRegistro; ?>" name="pagado_el" type="date" max="<?php echo $esc($hoy); ?>" value="<?php echo $esc($datos['pagado_el'] ?? ''); ?>"<?php if ($esRegistro && $campoError === 'pagado_el'): ?> aria-invalid="true" aria-describedby="error-cuotas"<?php endif; ?>>
                                                <button class="btn btn-outline-success" type="submit">Guardar corrección <span class="visually-hidden">de <?php echo $esc(trim($registro['nombre'] . ' ' . $registro['apellidos'])); ?>, vencimiento <?php echo $esc($registro['vencimiento']); ?></span></button>
                                            </form>
                                        </details>
                                    <?php endif; ?>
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
