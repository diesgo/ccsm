<?php
$esc = static function ($valor): string {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
};
$mostrar = static function ($valor): string {
    if ($valor === null) {
        return 'Sin valor';
    }
    if (is_array($valor)) {
        return json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
    return (string) $valor;
};
?>
<div class="mx-auto" style="max-width: 1200px;">
    <h1 class="h2 fw-bold">Auditoría de actividad</h1>
    <p>Historial de operaciones registradas desde la activación. Las fechas están en UTC.</p>
    <?php if (!$activa): ?>
        <p>La auditoría no está activada. Consulta la guía de mantenimiento antes de activarla.</p>
    <?php elseif (!empty($error)): ?>
        <div class="alert alert-danger" role="alert"><?php echo $esc($error); ?></div>
    <?php elseif (!$eventos): ?>
        <p>No hay eventos registrados.</p>
    <?php else: ?>
        <div class="table-responsive" tabindex="0" role="region" aria-label="Historial de auditoría">
            <table class="table table-striped">
                <caption>Eventos de auditoría, ordenados del más reciente al más antiguo.</caption>
                <thead><tr>
                    <th scope="col">Fecha y hora UTC</th>
                    <th scope="col">Usuario</th>
                    <th scope="col">Acción</th>
                    <th scope="col">Registro</th>
                    <th scope="col">Cambios</th>
                </tr></thead>
                <tbody>
                <?php foreach ($eventos as $evento): ?>
                    <tr>
                        <td><?php echo $esc($evento['fecha_utc']); ?></td>
                        <td>#<?php echo $esc($evento['usuario_id']); ?></td>
                        <td><?php echo $esc($evento['accion']); ?></td>
                        <td><?php echo $esc($evento['entidad']); ?><?php if ($evento['registro_id'] !== null): ?> #<?php echo $esc($evento['registro_id']); ?><?php endif; ?></td>
                        <td>
                            <?php if (!$evento['detalle']): ?>Sin cambios detallados
                            <?php else: ?><ul class="mb-0">
                                <?php foreach ($evento['detalle'] as $campo => $cambio): ?>
                                    <li><?php echo $esc($campo); ?>:
                                        <?php if (!empty($cambio['protegido'])): ?>valor protegido
                                        <?php else: ?><?php echo $esc($mostrar($cambio['antes'] ?? null)); ?> → <?php echo $esc($mostrar($cambio['despues'] ?? null)); ?><?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="d-flex flex-wrap gap-3 align-items-center">
            <?php if ($pagina > 1): ?><a href="<?php echo $esc(rtrim(URL_ROOT, '/') . '/auditoria?pagina=' . ($pagina - 1) . '#contenido'); ?>">Página anterior</a><?php endif; ?>
            <span>Página <?php echo $esc($pagina); ?> de <?php echo $esc($paginas); ?></span>
            <?php if ($pagina < $paginas): ?><a href="<?php echo $esc(rtrim(URL_ROOT, '/') . '/auditoria?pagina=' . ($pagina + 1) . '#contenido'); ?>">Página siguiente</a><?php endif; ?>
        </div>
    <?php endif; ?>
</div>
