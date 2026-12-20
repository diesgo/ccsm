<?php
$esc = static function ($valor): string {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
};
?>
<div class="mx-auto" style="max-width: 1000px;">
    <h1 class="h2 fw-bold">Copias de seguridad</h1>
    <p>Las copias contienen la base de datos, la configuración privada y los archivos subidos.</p>
    <div class="alert alert-warning" role="note">
        <h2 class="h5">Antes de crear una copia</h2>
        <p>Detén todas las operaciones del club y asegúrate de que nadie esté usando la aplicación. La copia incluye datos personales y credenciales de conexión.</p>
        <p class="mb-0">El archivo ZIP cifra el contenido con AES-256. El nombre y la lista de archivos internos no se cifran. La contraseña no se guarda; si la pierdes, la copia no podrá recuperarse. Descarga una segunda copia y conserva la contraseña fuera del servidor.</p>
    </div>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger" role="alert"><?php echo $esc($error); ?></div>
    <?php endif; ?>
    <?php if (is_array($mensaje ?? null)): ?>
        <div class="alert <?php echo !empty($mensaje['ok']) ? 'alert-success' : 'alert-danger'; ?>"
             role="<?php echo !empty($mensaje['ok']) ? 'status' : 'alert'; ?>">
            <?php echo $esc($mensaje['texto'] ?? ''); ?>
        </div>
    <?php endif; ?>
    <section class="card shadow-sm mb-4" aria-labelledby="crear-copia-titulo">
        <div class="card-body">
            <h2 id="crear-copia-titulo" class="h4">Crear y cifrar una copia</h2>
            <p>Todos los campos son obligatorios.</p>
            <form action="<?php echo $esc(rtrim(URL_ROOT, '/') . '/copias-seguridad/crear'); ?>" method="post">
                <input type="hidden" name="csrf" value="<?php echo $esc($_SESSION['copias_csrf']); ?>">
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="operaciones-detenidas"
                           name="operaciones_detenidas" value="1" required
                           <?php echo (($mensaje['campo'] ?? '') === 'operaciones_detenidas') ? 'aria-invalid="true" aria-describedby="error-operaciones-detenidas"' : ''; ?>>
                    <label class="form-check-label" for="operaciones-detenidas">
                        He detenido las operaciones y confirmado que no hay usuarios realizando cambios.
                    </label>
                    <?php if (($mensaje['campo'] ?? '') === 'operaciones_detenidas'): ?>
                        <div id="error-operaciones-detenidas" class="invalid-feedback d-block"><?php echo $esc($mensaje['texto']); ?></div>
                    <?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="contrasena-copia">Contraseña de cifrado</label>
                    <input class="form-control" type="password" id="contrasena-copia" name="contrasena"
                           minlength="16" maxlength="255" autocomplete="new-password" required
                           aria-describedby="contrasena-copia-ayuda<?php echo (($mensaje['campo'] ?? '') === 'contrasena') ? ' error-contrasena-copia' : ''; ?>"
                           <?php echo (($mensaje['campo'] ?? '') === 'contrasena') ? 'aria-invalid="true"' : ''; ?>>
                    <div id="contrasena-copia-ayuda" class="form-text">Usa una contraseña aleatoria de entre 16 y 255 caracteres. No se guarda en el servidor.</div>
                    <?php if (($mensaje['campo'] ?? '') === 'contrasena'): ?>
                        <div id="error-contrasena-copia" class="invalid-feedback d-block"><?php echo $esc($mensaje['texto']); ?></div>
                    <?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="confirmacion-copia">Repite la contraseña</label>
                    <input class="form-control" type="password" id="confirmacion-copia" name="confirmacion"
                           minlength="16" maxlength="255" autocomplete="new-password" required
                           aria-describedby="confirmacion-copia-ayuda<?php echo (($mensaje['campo'] ?? '') === 'confirmacion') ? ' error-confirmacion-copia' : ''; ?>"
                           <?php echo (($mensaje['campo'] ?? '') === 'confirmacion') ? 'aria-invalid="true"' : ''; ?>>
                    <div id="confirmacion-copia-ayuda" class="form-text">Debe coincidir con la contraseña y tener entre 16 y 255 caracteres.</div>
                    <?php if (($mensaje['campo'] ?? '') === 'confirmacion'): ?>
                        <div id="error-confirmacion-copia" class="invalid-feedback d-block"><?php echo $esc($mensaje['texto']); ?></div>
                    <?php endif; ?>
                </div>
                <button class="btn btn-success" type="submit">Crear copia cifrada</button>
            </form>
        </div>
    </section>
    <section aria-labelledby="copias-guardadas-titulo">
        <h2 id="copias-guardadas-titulo" class="h4">Copias guardadas en el servidor</h2>
        <?php if (!$archivos): ?>
            <p>No hay copias guardadas.</p>
        <?php else: ?>
            <div class="table-responsive" tabindex="0">
                <table class="table table-striped">
                    <caption>Copias ordenadas de la más reciente a la más antigua.</caption>
                    <thead><tr><th scope="col">Fecha de creación</th><th scope="col">Identificador</th><th scope="col">Tamaño</th><th scope="col">Acciones</th></tr></thead>
                    <tbody>
                    <?php foreach ($archivos as $archivo): ?>
                        <?php $identificador = substr($archivo['nombre'], -20, 8); ?>
                        <tr>
                            <td><?php echo $esc($archivo['fecha']); ?></td>
                            <td><?php echo $esc($identificador); ?></td>
                            <td><?php echo $esc(number_format($archivo['bytes'] / 1048576, 2)); ?> MB</td>
                            <td>
                                <div class="d-flex flex-wrap gap-2">
                                    <a class="btn btn-sm btn-outline-success"
                                       href="<?php echo $esc(rtrim(URL_ROOT, '/') . '/copias-seguridad/descargar?archivo=' . rawurlencode($archivo['nombre'])); ?>">
                                        Descargar copia cifrada del <?php echo $esc($archivo['fecha']); ?>, identificador <?php echo $esc($identificador); ?>
                                    </a>
                                    <form action="<?php echo $esc(rtrim(URL_ROOT, '/') . '/copias-seguridad/eliminar'); ?>" method="post">
                                        <input type="hidden" name="csrf" value="<?php echo $esc($_SESSION['copias_csrf']); ?>">
                                        <input type="hidden" name="archivo" value="<?php echo $esc($archivo['nombre']); ?>">
                                        <label class="form-label small" for="confirmar-eliminacion-<?php echo $esc($archivo['nombre']); ?>">
                                            Escribe ELIMINAR para confirmar la copia del <?php echo $esc($archivo['fecha']); ?>, identificador <?php echo $esc($identificador); ?>
                                        </label>
                                        <input class="form-control form-control-sm" id="confirmar-eliminacion-<?php echo $esc($archivo['nombre']); ?>"
                                               type="text" name="confirmar_eliminacion" pattern="ELIMINAR" required
                                               autocomplete="off">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">
                                            Eliminar copia del <?php echo $esc($archivo['fecha']); ?>, identificador <?php echo $esc($identificador); ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
