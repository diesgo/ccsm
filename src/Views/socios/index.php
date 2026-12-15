<?php
// /src/Views/socios/index.php
// Inicialización de seguridad para el array de socios
$socios = $socios ?? [];
$busqueda = $busqueda ?? '';
?>
<div lang="<?php echo Idioma::actual(); ?>">
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold text-dark mb-1"><i class="fas fa-users text-success me-2"></i><?php echo Idioma::escapar('soc_titulo'); ?></h2>
        <p class="text-muted mb-0"><?php echo Idioma::escapar('soc_descripcion'); ?></p>
    </div>
    <?php if (intval($_SESSION['perfil_id'] ?? 0) === 1 || intval($_SESSION['permisos']['crear_socios'] ?? 0) === 1): ?>
    <a href="<?php echo URL_ROOT; ?>/socios/nuevo" class="btn btn-success fw-bold shadow-sm">
        <i class="fas fa-user-plus me-1"></i> <?php echo Idioma::escapar('soc_nuevo'); ?>
    </a>
    <?php endif; ?>
</div>

<form method="GET" action="<?php echo URL_ROOT; ?>/socios" class="d-flex align-items-center gap-2 mb-3" role="search">
    <div class="input-group input-group-sm" style="max-width: 420px;">
        <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
        <label for="buscar-socios" class="visually-hidden"><?php echo Idioma::escapar('soc_buscar'); ?></label>
        <input type="search" id="buscar-socios" name="q" class="form-control" placeholder="<?php echo Idioma::escapar('soc_buscar_ejemplo'); ?>" value="<?php echo htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8'); ?>" autofocus>
        <button type="submit" class="btn btn-success fw-bold"><?php echo Idioma::escapar('buscar'); ?></button>
    </div>
    <?php if ($busqueda !== ''): ?>
        <a href="<?php echo URL_ROOT; ?>/socios" class="btn btn-sm btn-light border"><?php echo Idioma::escapar('inv_quitar_filtro'); ?></a>
    <?php endif; ?>
    <span class="small text-muted ms-2"><?php echo count($socios); ?> <?php echo Idioma::escapar('soc_cantidad'); ?></span>
</form>

<div class="card shadow-sm border-0 rounded-3 overflow-hidden">
    <div class="card-body p-0 bg-white">
        <div class="table-responsive" tabindex="0" role="region" aria-label="<?php echo Idioma::escapar('soc_lista'); ?>">
            <table class="table table-hover align-middle mb-0" style="min-width: 1000px; table-layout: fixed;">
                <thead class="table-light border-bottom text-secondary small text-uppercase fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">
                    <tr>
                        <!-- 🌟 DISTRIBUCIÓN HORIZONTAL RIGUROSA SIN MONTAR TEXTOS -->
                        <th class="px-4 py-3" style="width: 75px;">ID</th>
                        <th class="py-3" style="width: 240px;"><?php echo Idioma::escapar('soc_miembro'); ?></th>
                        <th class="py-3" style="width: 140px;"><?php echo Idioma::escapar('soc_identificacion'); ?></th>
                        <th class="py-3" style="width: 150px;"><?php echo Idioma::escapar('soc_nacionalidad'); ?></th>
                        <!-- Nueva columna contable integrada -->
                        <th class="py-3" style="width: 170px;"><?php echo Idioma::escapar('soc_cuota_regimen'); ?></th>
                        <th class="py-3 text-center" style="width: 120px;"><?php echo Idioma::escapar('soc_consumo_mensual'); ?></th>
                        <th class="py-3 text-end" style="width: 120px;"><?php echo Idioma::escapar('soc_saldo_disponible'); ?></th>
                        <th class="py-3 text-center" style="width: 90px;"><?php echo Idioma::escapar('inv_estado'); ?></th>
                        <th class="px-4 py-3 text-center" style="width: 130px;"><?php echo Idioma::escapar('inv_acciones'); ?></th>
                    </tr>
                </thead>
                <tbody class="border-top-0">
                    <?php if (empty($socios)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="fas fa-folder-open display-6 mb-3 d-block text-secondary opacity-50"></i>
                                <?php echo Idioma::escapar($busqueda !== '' ? 'soc_sin_resultados' : 'soc_vacio'); ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($socios as $socio): 
                            $esExento = (intval($socio['exento'] ?? 0) === 1);
                        ?>
                            <tr class="border-bottom border-light">
                                <td class="px-4 fw-bold text-muted font-monospace">#<?php echo $socio['id_socio']; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="rounded-circle bg-light border d-flex align-items-center justify-content-center fw-bold me-3 shadow-sm" style="width: 42px; height: 42px; min-width: 42px; overflow: hidden;">
                                            <?php if (!empty($socio['imagen_perfil'])): ?>
                                                <img src="<?php echo htmlspecialchars(Demo::urlImagen('socios', $socio['imagen_perfil']), ENT_QUOTES, 'UTF-8'); ?>"
                                                    alt="<?php echo htmlspecialchars($socio['nombre'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                    class="img-fluid"
                                                    style="object-fit: cover; width: 100%; height: 100%;"
                                                    onerror="this.onerror=null; this.parentNode.innerHTML='<div class=\'w-100 h-100 bg-success text-white d-flex align-items-center justify-content-center fw-bold\'><?php echo strtoupper(substr($socio['nombre'] ?? 'S', 0, 1)); ?></div>';">
                                            <?php else: ?>
                                                <div class="w-100 h-100 bg-success text-white d-flex align-items-center justify-content-center fw-bold">
                                                    <?php echo strtoupper(substr($socio['nombre'] ?? 'S', 0, 1)); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-truncate" style="max-width: 170px;">
                                            <span class="fw-bold text-dark d-block mb-0 text-truncate">
                                                <?php echo htmlspecialchars(($socio['nombre'] ?? '') . ' ' . ($socio['apellidos'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                            <small class="text-muted font-monospace text-xs">
                                                <?php echo $socio['signo'] ?? '•'; ?> <?php echo isset($socio['genero']) ? htmlspecialchars($socio['genero'], ENT_QUOTES, 'UTF-8') : Idioma::escapar('soc_sin_especificar'); ?>
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <code class="text-dark fw-semibold font-monospace"><?php echo htmlspecialchars(!empty($socio['card_id']) ? $socio['card_id'] : 'S/D', ENT_QUOTES, 'UTF-8'); ?></code>
                                </td>
                                <td>
                                    <div class="text-truncate">
                                        <span class="me-1"><?php echo $socio['bandera'] ?? '🏳️'; ?></span>
                                        <span class="small text-muted text-truncate"><?php echo isset($socio['pais']) ? htmlspecialchars($socio['pais'], ENT_QUOTES, 'UTF-8') : Idioma::escapar('soc_desconocido'); ?></span>
                                    </div>
                                </td>
                                
                                <!-- 🌟 COLUMNA DE CUOTA Y EXENCIÓN CON ACABADO PREMIUM -->
                                <td>
                                    <?php if ($esExento): ?>
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded px-2 py-1 fw-bold mb-0.5 d-inline-block" style="font-size: 10px;">
                                            👑 <?php echo Idioma::escapar('soc_exento'); ?>
                                        </span>
                                    <?php else: ?>
                                        <div class="text-truncate">
                                            <span class="fw-semibold text-secondary small d-block text-truncate">
                                                <?php echo isset($socio['nombre_cuota']) ? htmlspecialchars($socio['nombre_cuota'], ENT_QUOTES, 'UTF-8') : Idioma::escapar('soc_mensual'); ?>
                                            </span>
                                            <small class="text-success fw-bold font-monospace" style="font-size: 11px;">
                                                <?php echo number_format($socio['cuota_importe'] ?? 10.00, 2, ',', '.'); ?> €
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td class="text-center font-monospace small">
                                    <?php echo number_format($socio['consumo'] ?? 0, 2, ',', '.'); ?> g
                                </td>
                                <td class="text-end fw-bold font-monospace <?php echo ($socio['saldo'] ?? 0) > 0 ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo number_format($socio['saldo'] ?? 0, 2, ',', '.'); ?> €
                                </td>
                                <td class="text-center">
                                    <?php if (intval($socio['activo'] ?? 0) === 1): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1 small"><?php echo Idioma::escapar('soc_activo'); ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5 py-1 small"><?php echo Idioma::escapar('soc_baja'); ?></span>
                                    <?php endif; ?>
                                </td>
                                
                                <!-- UNIFICACIÓN DE ACCESO CON CANDADO INTELIGENTE -->
                                <td class="px-3 text-center text-nowrap">
                                    <a href="<?php echo URL_ROOT; ?>/socios/editar?id=<?php echo $socio['id_socio']; ?>"
                                       class="btn btn-sm btn-outline-primary d-inline-flex text-nowrap align-items-center justify-content-center gap-1 fw-bold shadow-sm py-1 px-2"
                                       title="<?php echo Idioma::escapar('soc_ver_expediente'); ?>">
                                        <i class="fas fa-id-card"></i> <?php echo Idioma::escapar('soc_gestionar'); ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        </div>
    </div>
</div>
