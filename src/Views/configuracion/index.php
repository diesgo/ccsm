<?php 
// /src/Views/configuracion/index.php
$cfg = $opciones_sistema ?? [];
$ticketActivo = intval($cfg['imprimir_ticket_termico'] ?? 1) === 1;
$ticketDisponible = $ticketDisponible ?? false;
$facturaDisponible = $facturaDisponible ?? false;
$pdfActivo    = intval($cfg['generar_factura_pdf'] ?? 1) === 1;
$margenBeneficio = is_numeric($cfg['margen_beneficio'] ?? null) ? $cfg['margen_beneficio'] : '30';
$puedeEditar = $puedeEditar ?? false;
$pluginsDistribucion = $pluginsDistribucion ?? false;
?>

<div class="card shadow-sm border-0 rounded-3">
    <div class="card-header bg-white py-3 border-bottom">
        <h1 class="h5 fw-bold text-dark mb-0 d-flex align-items-center gap-2">
            <i class="bi bi-gear-widg-set text-success"></i> Opciones del Sistema y Módulos de Caja
        </h1>
    </div>

    <?php if ($pluginsDistribucion && $puedeEditar): ?>
    <section class="card shadow-sm border-0 rounded-3 mt-4" aria-labelledby="plugins-titulo">
        <div class="card-body p-4">
            <h2 id="plugins-titulo" class="h5 fw-bold">Instalar o actualizar plugins</h2>
            <p>Solo se aceptan paquetes firmados por GreenPower. Haz una copia de seguridad antes de actualizar.</p>
            <p class="text-muted">Requiere PHP con zip y sodium y permisos de escritura en plugins. El catálogo necesita acceso HTTPS saliente y solo ofrece paquetes ya publicados.</p>
            <p>Alertas de cuotas y control de inventario requieren además aplicar manualmente su migración de base de datos; consulta la guía de mantenimiento.</p>
            <?php if ($mensajePlugins !== null): ?>
                <div class="alert <?php echo $mensajePlugins['ok'] ? 'alert-success' : 'alert-danger'; ?>" role="<?php echo $mensajePlugins['ok'] ? 'status' : 'alert'; ?>"<?php if (!$mensajePlugins['ok']): ?> id="error-plugin" tabindex="-1"<?php endif; ?>><?php echo htmlspecialchars($mensajePlugins['texto'], ENT_QUOTES, 'UTF-8'); ?></div>
                <?php if (!$mensajePlugins['ok']): ?><script>document.getElementById('error-plugin').focus();</script><?php endif; ?>
            <?php endif; ?>
            <form action="<?php echo URL_ROOT; ?>/configuracion/instalar-plugin" method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['plugins_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
                <div class="mb-3">
                    <label class="form-label" for="plugin">Plugin</label>
                    <select class="form-select" id="plugin" name="plugin" required>
                        <option value="tickets">Tickets</option>
                        <option value="facturas">Facturas</option>
                        <option value="informes">Informes</option>
                        <option value="compras">Compras y proveedores</option>
                        <option value="alertas_cuotas">Alertas de cuotas</option>
                        <option value="control_inventario">Control de inventario</option>
                        <option value="auditoria">Auditoría de actividad</option>
                        <option value="copias_seguridad">Copias de seguridad</option>
                    </select>
                </div>
                <p class="small text-muted">El plugin de copias requiere PHP zip con cifrado AES-256 y una carpeta privada escribible fuera del directorio público.</p>
                <p class="mb-2">Para instalar desde el catálogo oficial:</p>
                <button type="submit" class="btn btn-success mb-4" name="origen" value="catalogo" formnovalidate>Instalar desde el catálogo</button>
                <p class="mb-2" id="archivos-plugin-ayuda">Para subir archivos, selecciona el ZIP y su archivo de firma <code>.sig</code>; ambos son obligatorios:</p>
                <div class="mb-3">
                    <label class="form-label" for="paquete-plugin">Paquete ZIP</label>
                    <input class="form-control" type="file" id="paquete-plugin" name="paquete" accept=".zip" aria-describedby="archivos-plugin-ayuda" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="firma-plugin">Firma del paquete</label>
                    <input class="form-control" type="file" id="firma-plugin" name="firma" accept=".sig" aria-describedby="archivos-plugin-ayuda" required>
                </div>
                <button type="submit" class="btn btn-outline-success" name="origen" value="archivo">Instalar archivos seleccionados</button>
            </form>
        </div>
    </section>
    <?php endif; ?>
    
    <div class="card-body p-4">
        <?php if (!$puedeEditar): ?>
            <div class="alert alert-info" role="status">Tienes acceso de consulta; para guardar cambios necesitas el permiso de modificación.</div>
        <?php endif; ?>
        <form action="<?php echo URL_ROOT; ?>/configuracion/guardar" method="POST" autocomplete="off">
            <?php if ($ticketDisponible || $facturaDisponible): ?>
            <h2 class="h6 fw-bold text-secondary text-uppercase border-bottom pb-2 mb-4">
                <i class="bi bi-printer me-1"></i> Preferencias de Facturación y Salidas de Impresión
            </h2>
            
            <div class="row g-4 mb-4">
                <?php if ($ticketDisponible): ?>
                <div class="col-12 col-md-6">
                    <div class="border rounded-3 p-4 bg-light shadow-sm h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <i class="bi bi-receipt text-success display-6"></i>
                                <span class="fw-bold text-dark h5 mb-0">Impresión de Ticket Térmico</span>
                            </div>
                            <small class="text-muted d-block lh-base">
                                Genera una simulación en ventana emergente con el formato estrecho estándar de **80mm** apto para impresoras térmicas de tickets. Ideal para el dependiente y control rápido del socio.
                            </small>
                        </div>
                        
                        <div class="form-check form-switch pt-3 border-top mt-3 mb-0">
                            <input class="form-check-input" type="checkbox" name="imprimir_ticket_termico" id="imprimir_ticket_termico" value="1" <?php echo $ticketActivo ? 'checked' : ''; ?> <?php echo !$puedeEditar ? 'disabled' : ''; ?>>
                            <label class="form-check-label small fw-bold text-success" for="imprimir_ticket_termico">Módulo de Ticket Activado</label>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Módulo 2: Factura Folio A4 -->
                <?php if ($facturaDisponible): ?>
                <div class="col-12 col-md-6">
                    <div class="border rounded-3 p-4 bg-light shadow-sm h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <i class="bi bi-file-earmark-pdf text-primary display-6"></i>
                                <span class="fw-bold text-dark h5 mb-0">Factura Simplificada en PDF (A4)</span>
                            </div>
                            <small class="text-muted d-block lh-base">
                                Genera un documento PDF formal y estructurado en tamaño **Folio A4** utilizando la librería local. Incluye cabeceras, desglose contable y un entorno óptimo para reportes y auditoría del club.
                            </small>
                        </div>
                        
                        <div class="form-check form-switch pt-3 border-top mt-3 mb-0">
                            <input class="form-check-input" type="checkbox" name="generar_factura_pdf" id="generar_factura_pdf" value="1" <?php echo $pdfActivo ? 'checked' : ''; ?> <?php echo !$puedeEditar ? 'disabled' : ''; ?>>
                            <label class="form-check-label small fw-bold text-primary" for="generar_factura_pdf">Módulo de Factura A4 Activado</label>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <h3 class="h6 fw-bold text-secondary text-uppercase border-bottom pb-2 mb-4">
                <i class="bi bi-percent me-1"></i> Precios de Productos
            </h3>

            <div class="row g-4 mb-4">
                <div class="col-12 col-md-6">
                    <div class="border rounded-3 p-4 bg-light shadow-sm h-100">
                        <label for="margen_beneficio" class="fw-bold text-dark h5 mb-2 d-block">Porcentaje de beneficio</label>
                        <small class="text-muted d-block lh-base mb-3">
                            Se aplica sobre el precio de compra para calcular el <strong>precio orientativo</strong> en la ficha del producto
                            (precio de compra + porcentaje). Es solo una referencia: el PVP se sigue fijando a mano.
                        </small>
                        <div class="input-group" style="max-width: 220px;">
                            <input type="number" step="0.01" min="0" max="1000" name="margen_beneficio" id="margen_beneficio"
                                class="form-control fw-bold font-monospace" value="<?php echo htmlspecialchars($margenBeneficio, ENT_QUOTES, 'UTF-8'); ?>" required <?php echo !$puedeEditar ? 'readonly' : ''; ?>>
                            <span class="input-group-text bg-white fw-bold">%</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-top d-flex gap-2">
                <a href="<?php echo URL_ROOT; ?>/" class="btn btn-light border fw-bold px-4">Cancelar</a>
                <?php if ($puedeEditar): ?>
                    <button type="submit" class="btn btn-success text-white fw-bold px-4 shadow-sm">
                        <i class="bi bi-check-circle-fill me-1"></i> Guardar Configuración
                    </button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>
