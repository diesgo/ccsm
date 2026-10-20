<section class="login-card" aria-labelledby="login-title">
    <h1 id="login-title">Iniciar sesión</h1>
    <?php if (!empty($error)): ?>
        <div class="login-error" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <form action="<?php echo htmlspecialchars(rtrim(URL_ROOT, '/') . '/login', ENT_QUOTES, 'UTF-8'); ?>" method="POST">
        <label for="username">Usuario</label>
        <input type="text" name="username" id="username" autocomplete="username" required autofocus>
        <label for="password">Contraseña</label>
        <input type="password" name="password" id="password" autocomplete="current-password" required>
        <button type="submit">Entrar</button>
    </form>
</section>
