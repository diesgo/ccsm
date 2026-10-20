<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión - CCSM</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1rem; background: #f5f7f6; color: #212529; font-family: system-ui, sans-serif; }
        .login-card { width: 100%; max-width: 380px; padding: 2rem; background: #fff; border: 1px solid #dee2e6; border-radius: .75rem; }
        h1 { margin: 0 0 1.5rem; font-size: 1.5rem; }
        label { display: block; margin: 1rem 0 .4rem; }
        input, button { width: 100%; padding: .75rem; font: inherit; border: 1px solid #adb5bd; border-radius: .35rem; }
        button { margin-top: 1.5rem; border-color: #1b4332; background: #1b4332; color: #fff; cursor: pointer; }
        input:focus-visible, button:focus-visible { outline: 3px solid #198754; outline-offset: 2px; }
        .login-error { padding: .75rem; background: #f8d7da; border-radius: .35rem; overflow-wrap: anywhere; }
    </style>
</head>
<body>
    <main class="login-card-container" style="width: 100%; max-width: 380px;">
        <?php echo $content; ?>
    </main>
</body>
</html>
