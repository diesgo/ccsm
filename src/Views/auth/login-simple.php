<section class="login-card" aria-labelledby="login-title">
    <h1 id="login-title"><?php echo Idioma::escapar('iniciar'); ?></h1>
    <?php if (!empty($error)): ?>
        <div class="login-error" role="alert" tabindex="-1" autofocus lang="<?php echo !empty($errorTraducido) ? Idioma::actual() : 'es'; ?>"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <form action="<?php echo htmlspecialchars(rtrim(URL_ROOT, '/') . '/login', ENT_QUOTES, 'UTF-8'); ?>" method="POST">
        <p><?php echo Idioma::escapar('obligatorios'); ?></p>
        <label for="username"><?php echo Idioma::escapar('usuario'); ?></label>
        <input type="text" name="username" id="username" autocomplete="username" required>
        <label for="password"><?php echo Idioma::escapar('contrasena'); ?></label>
        <input type="password" name="password" id="password" autocomplete="current-password" required>
        <button type="submit"><?php echo Idioma::escapar('entrar'); ?></button>
    </form>
</section>
