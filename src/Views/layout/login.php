<!DOCTYPE html>
<html lang="<?php echo Idioma::actual(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo Idioma::escapar('iniciar'); ?> - CCSM</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1rem; background: #f5f7f6; color: #212529; font-family: system-ui, sans-serif; }
        .login-card { width: 100%; max-width: 380px; padding: 2rem; background: #fff; border: 1px solid #dee2e6; border-radius: .75rem; }
        h1 { margin: 0 0 1.5rem; font-size: 1.5rem; }
        label { display: block; margin: 1rem 0 .4rem; }
        input, button, select { width: 100%; padding: .75rem; font: inherit; border: 1px solid #767676; border-radius: .35rem; }
        button { margin-top: 1.5rem; border-color: #1b4332; background: #1b4332; color: #fff; cursor: pointer; }
        input:focus-visible, button:focus-visible, select:focus-visible { outline: 3px solid #198754; outline-offset: 2px; }
        .login-error { padding: .75rem; background: #f8d7da; border-radius: .35rem; overflow-wrap: anywhere; }
        .language-picker { position: relative; display: flex; justify-content: flex-end; margin-bottom: .75rem; }
        .language-picker__summary { display: flex; min-height: 38px; align-items: center; gap: .5rem; padding: .375rem .75rem; border: 1px solid #1b4332; border-radius: .5rem; background: #fff; color: #1b4332; font-size: .875rem; font-weight: 600; cursor: pointer; list-style: none; }
        .language-picker__summary::-webkit-details-marker { display: none; }
        .language-picker__flag { width: 1.35rem; height: .9rem; flex: none; border-radius: 2px; box-shadow: 0 0 0 1px rgba(0, 0, 0, .18); }
        .language-picker__summary:hover, .language-picker[open] .language-picker__summary { background: #edf3f0; }
        .language-picker__summary:focus-visible { outline: 3px solid #198754; outline-offset: 2px; }
        .language-picker[open] .language-picker__chevron { transform: rotate(180deg); }
        .language-picker__menu { position: absolute; top: calc(100% + .5rem); right: 0; z-index: 2; display: grid; width: min(19rem, calc(100vw - 2rem)); gap: .5rem; padding: .875rem; border: 1px solid #ced4da; border-radius: .75rem; background: #fff; color: #212529; box-shadow: 0 .5rem 1.25rem rgba(0, 0, 0, .2); }
        .language-picker__menu label { margin: 0; font-weight: 600; }
        .language-picker__actions { display: flex; gap: .5rem; }
        .language-picker__actions select { width: auto; min-width: 0; flex: 1; padding: .4rem .5rem; border: 1px solid #767676; border-radius: .35rem; background: #fff; color: #212529; font: inherit; }
        .language-picker__actions button { width: auto; margin: 0; padding: .4rem .75rem; border: 1px solid #1b4332; border-radius: .35rem; background: #1b4332; color: #fff; font: inherit; font-weight: 600; cursor: pointer; }
        .language-picker__actions select:focus-visible, .language-picker__actions button:focus-visible { outline: 3px solid #198754; outline-offset: 2px; }
        .language-picker__error { color: #b02a37; font-weight: 600; }
        .visually-hidden { position: absolute !important; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
        .saltar { position: absolute; left: -10000px; }
        .saltar:focus { left: 1rem; top: 1rem; z-index: 1; background: #fff; padding: .5rem; }
    </style>
</head>
<body>
    <a class="saltar" href="#contenido"><?php echo Idioma::escapar('saltar'); ?></a>
    <main id="contenido" tabindex="-1" class="login-card-container" style="width: 100%; max-width: 380px;">
        <?php include ROOT_PATH . '/src/Views/layout/idioma.php'; ?>
        <?php echo $content; ?>
    </main>
</body>
</html>
