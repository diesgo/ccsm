<div class="mx-auto" style="max-width: 500px;">
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4 p-md-5">
            <h1 class="h2 fw-bold mb-3"><?php echo Idioma::escapar('iniciar'); ?></h1>
            <p class="text-muted"><?php echo Idioma::escapar('cuenta_descripcion'); ?></p>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" role="alert" lang="<?php echo !empty($errorTraducido) ? Idioma::actual() : 'es'; ?>">
                    <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>
            <form action="<?php echo URL_ROOT; ?>/login" method="POST">
                <p><?php echo Idioma::escapar('obligatorios'); ?></p>
                <div class="mb-3">
                    <label for="username" class="form-label"><?php echo Idioma::escapar('usuario'); ?></label>
                    <input type="text" name="username" id="username" class="form-control" placeholder="<?php echo Idioma::escapar('usuario_ejemplo'); ?>" autocomplete="username" required>
                </div>
                <div class="mb-4">
                    <label for="password" class="form-label"><?php echo Idioma::escapar('contrasena'); ?></label>
                    <input type="password" name="password" id="password" class="form-control" autocomplete="current-password" required>
                </div>
                <button type="submit" name="submit" class="btn btn-success w-100 py-2 fw-semibold"><?php echo Idioma::escapar('entrar_espacio'); ?></button>
            </form>
        </div>
    </div>
    <?php if (isset($_SESSION['demo_salida_id'])): ?>
        <a href="<?php echo URL_ROOT; ?>/demo/salir" class="btn btn-outline-secondary mt-4"><?php echo Idioma::escapar('demo_finalizar'); ?></a>
    <?php endif; ?>
</div>
