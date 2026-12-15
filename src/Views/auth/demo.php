<div class="mx-auto" style="max-width: 760px;">
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4 p-md-5">
            <h1 class="h2 fw-bold mb-3"><?php echo Idioma::escapar('demo_titulo'); ?></h1>
            <p class="text-muted"><?php echo Idioma::escapar('demo_descripcion'); ?></p>
            <?php if (!empty($error)): ?>
                <div id="demo-error" class="alert alert-danger" role="alert" lang="es"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <form action="<?php echo URL_ROOT; ?>/demo/entrar" method="POST">
                <p><?php echo Idioma::escapar('obligatorios'); ?></p>
                <?php if (!isset($_SESSION['demo_entrada_csrf'])) { $_SESSION['demo_entrada_csrf'] = bin2hex(random_bytes(24)); } ?>
                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['demo_entrada_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
                <div class="row g-3 mb-3">
                    <div class="col-12 col-sm-6">
                        <label for="demo-nombre" class="form-label"><?php echo Idioma::escapar('demo_nombre'); ?></label>
                        <input type="text" id="demo-nombre" name="demo_nombre" class="form-control" maxlength="100" autocomplete="name" value="<?php echo htmlspecialchars($demoNombre ?? '', ENT_QUOTES, 'UTF-8'); ?>"<?php echo in_array('nombre', $camposInvalidos ?? [], true) ? ' aria-invalid="true" aria-describedby="demo-error"' : ''; ?> required>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="demo-email" class="form-label"><?php echo Idioma::escapar('demo_email'); ?></label>
                        <input type="email" id="demo-email" name="demo_email" class="form-control" maxlength="254" autocomplete="email" value="<?php echo htmlspecialchars($demoEmail ?? '', ENT_QUOTES, 'UTF-8'); ?>"<?php echo in_array('email', $camposInvalidos ?? [], true) ? ' aria-invalid="true" aria-describedby="demo-error"' : ''; ?> required>
                    </div>
                </div>
                <div class="rounded-3 p-3 mb-3" style="background: #f1f7f3;">
                    <h2 class="h6 fw-semibold"><?php echo Idioma::escapar('demo_privacidad_titulo'); ?></h2>
                    <p class="small mb-2"><?php echo Idioma::escapar('demo_privacidad_pruebas'); ?></p>
                    <p class="small mb-2"><?php echo Idioma::escapar('demo_privacidad_analisis'); ?></p>
                    <p class="small mb-0"><?php echo Idioma::escapar('demo_privacidad_mensajes'); ?></p>
                </div>
                <div class="form-check mb-3">
                    <input type="checkbox" id="demo-aviso" name="demo_aviso" value="1" class="form-check-input"<?php echo !empty($demoAviso) ? ' checked' : ''; ?><?php echo in_array('aviso', $camposInvalidos ?? [], true) ? ' aria-invalid="true" aria-describedby="demo-error"' : ''; ?> required>
                    <label for="demo-aviso" class="form-check-label"><?php echo Idioma::escapar('demo_aviso'); ?></label>
                </div>
                <button type="submit" class="btn btn-success w-100 py-2 fw-semibold"><?php echo Idioma::escapar('demo_entrar'); ?></button>
                <p class="small text-muted text-center mt-2 mb-0"><?php echo Idioma::escapar('demo_sin_clave'); ?></p>
            </form>
        </div>
    </div>
</div>
