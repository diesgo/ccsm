<?php
require_once ROOT_PATH . '/core/Permissions.php';

$content = $content ?? '';
$titulo = $titulo ?? 'GreenPower CCSM';
$esVistaTpv = ($layout ?? '') === 'tpv';
$permisosActuales = Permissions::current();
$puedeAdministrar = Permissions::hasAdministrationAccess($permisosActuales);
$puedeUsarDispensario = Permissions::allows('ver_dispensario', $permisosActuales);
$urlInicio = isset($_SESSION['user_id'])
    ? ($puedeAdministrar ? rtrim(URL_ROOT, '/') . '/' : rtrim(URL_ROOT, '/') . '/dispensario')
    : rtrim(URL_ROOT, '/') . ((defined('CCSM_DISTRIBUTION') && CCSM_DISTRIBUTION) ? '/login' : '/inicio');
$idiomaActual = Idioma::actual();
$esLogin = ($view ?? '') === 'auth/login';
$vistaTraducida = $esLogin || in_array($view ?? '', [
    'dispensario/index', 'socios/index', 'socios/create', 'socios/edit',
    'productos/index', 'productos/create', 'productos/edit',
    'categorias/index', 'categorias/edit', 'variedades/index', 'variedades/edit',
    'sitio/inicio', 'sitio/descargas', 'auth/demo',
], true);
?>
<!DOCTYPE html>
<html lang="<?php echo $vistaTraducida ? $idiomaActual : 'es'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $esLogin ? Idioma::escapar('iniciar') . ' - GreenPower' : htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="<?php echo URL_ROOT; ?>/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo URL_ROOT; ?>/css/bootstrap-icons.css">
    <?php if (($view ?? '') === 'sitio/inicio'): ?>
        <link rel="stylesheet" href="<?php echo URL_ROOT; ?>/css/sitio/inicio.css">
    <?php endif; ?>
    <?php if (($view ?? '') === 'sitio/descargas'): ?>
        <link rel="stylesheet" href="<?php echo URL_ROOT; ?>/css/sitio/descargas.css">
    <?php endif; ?>
    <?php if ($esVistaTpv): ?>
        <link rel="stylesheet" href="<?php echo URL_ROOT; ?>/css/dispensario-tpv.css?v=<?php echo filemtime(ROOT_PATH . '/public/css/dispensario-tpv.css'); ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --club-green: #1b4332;
            --club-gold: #ffc107;
        }

        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            background: #f5f7f6;
        }

        .app-navbar,
        .tpv-navbar {
            background: var(--club-green);
            border-bottom: 3px solid var(--club-gold);
        }

        .app-navbar .nav-link {
            border-radius: .5rem;
            color: rgba(255, 255, 255, .8);
            font-weight: 600;
            padding: .65rem .9rem;
        }

        .app-navbar .nav-link:hover,
        .app-navbar .nav-link[aria-current="page"] {
            background: rgba(255, 255, 255, .12);
            color: #fff;
        }

        .app-navbar .nav-link:focus-visible {
            outline: 3px solid var(--club-gold);
            outline-offset: 2px;
            box-shadow: none;
        }

        .site-action:focus-visible {
            outline: 3px solid #14532d;
            outline-offset: 3px;
            box-shadow: none;
        }

        .app-content {
            flex: 1;
        }

        .tpv-body {
            height: 100vh;
            min-height: 100vh;
            overflow: hidden;
        }

        .tpv-navbar {
            min-height: 58px;
        }

        .tpv-main {
            flex: 1;
            min-height: 0;
            overflow: auto;
        }

        .tpv-main .alert {
            margin-bottom: .5rem;
        }

        .language-picker {
            position: relative;
            flex: 0 0 auto;
            z-index: 20;
            font-size: .875rem;
        }

        .language-picker__summary {
            display: flex;
            min-height: 38px;
            align-items: center;
            gap: .5rem;
            padding: .375rem .75rem;
            border: 1px solid rgba(255, 255, 255, .6);
            border-radius: .5rem;
            color: #fff;
            font-weight: 600;
            cursor: pointer;
            list-style: none;
        }

        .language-picker__summary::-webkit-details-marker { display: none; }
        .language-picker__flag { width: 1.35rem; height: .9rem; flex: none; border-radius: 2px; box-shadow: 0 0 0 1px rgba(0, 0, 0, .18); }
        .language-picker__summary:hover,
        .language-picker[open] .language-picker__summary { background: rgba(255, 255, 255, .14); }
        .language-picker__summary:focus-visible { outline: 3px solid var(--club-gold); outline-offset: 2px; }
        .language-picker[open] .language-picker__chevron { transform: rotate(180deg); }

        .language-picker__menu {
            position: absolute;
            top: calc(100% + .5rem);
            right: 0;
            display: grid;
            width: min(19rem, calc(100vw - 2rem));
            gap: .5rem;
            padding: .875rem;
            border: 1px solid #ced4da;
            border-radius: .75rem;
            background: #fff;
            color: #212529;
            box-shadow: 0 .5rem 1.25rem rgba(0, 0, 0, .2);
        }

        .language-picker__menu label { margin: 0; font-weight: 600; }
        .language-picker__actions { display: flex; gap: .5rem; }
        .language-picker__actions select { min-width: 0; flex: 1; padding: .4rem .5rem; border: 1px solid #767676; border-radius: .35rem; background: #fff; color: #212529; }
        .language-picker__actions button { padding: .4rem .75rem; border: 1px solid var(--club-green); border-radius: .35rem; background: var(--club-green); color: #fff; font: inherit; font-weight: 600; cursor: pointer; }
        .language-picker__actions select:focus-visible,
        .language-picker__actions button:focus-visible { outline: 3px solid #198754; outline-offset: 2px; }
        .language-picker__error { color: #b02a37; font-weight: 600; }

        @media (max-width: 991.98px) {
            .tpv-body {
                height: auto;
                min-height: 100vh;
                overflow: auto;
            }

            .tpv-main {
                overflow: visible;
            }
        }
    </style>
</head>
<body class="<?php echo $esVistaTpv ? 'tpv-body' : ''; ?>">
    <a class="visually-hidden-focusable" lang="<?php echo $idiomaActual; ?>" href="#contenido"><?php echo Idioma::escapar('saltar'); ?></a>

    <?php if ($esVistaTpv): ?>
        <header lang="<?php echo $idiomaActual; ?>" class="tpv-navbar d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 px-lg-4 py-2 text-white">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-white mb-0 text-nowrap" href="<?php echo htmlspecialchars(rtrim(URL_ROOT, '/') . '/dispensario', ENT_QUOTES, 'UTF-8'); ?>">
                <i class="fas fa-cannabis text-warning" aria-hidden="true"></i>
                <span class="d-none d-sm-inline">GreenPower ·</span> <?php echo Idioma::escapar('dispensario'); ?>
            </a>
            <div class="d-flex align-items-center gap-2">
                <?php if ($puedeAdministrar): ?>
                    <a class="btn btn-sm btn-outline-light fw-semibold" href="<?php echo htmlspecialchars(rtrim(URL_ROOT, '/') . '/', ENT_QUOTES, 'UTF-8'); ?>">
                        <i class="bi bi-grid-1x2 me-1" aria-hidden="true"></i> <?php echo Idioma::escapar('administracion'); ?>
                    </a>
                <?php endif; ?>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span class="d-none d-md-inline small text-white-50"><bdi dir="auto"><?php echo htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?></bdi></span>
                    <a class="btn btn-sm btn-outline-warning fw-semibold" href="<?php echo URL_ROOT; ?>/logout">
                        <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i> <?php echo Idioma::escapar('salir'); ?>
                    </a>
                <?php endif; ?>
            </div>
            <?php include ROOT_PATH . '/src/Views/layout/idioma.php'; ?>
        </header>
    <?php else: ?>
        <nav lang="<?php echo $idiomaActual; ?>" class="navbar navbar-expand app-navbar navbar-dark shadow-sm">
            <div class="container-fluid px-3 px-lg-4 flex-wrap gap-2">
                <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="<?php echo htmlspecialchars($urlInicio, ENT_QUOTES, 'UTF-8'); ?>">
                    <i class="fas fa-cannabis text-warning" aria-hidden="true"></i> GreenPower
                </a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="d-flex align-items-center flex-wrap gap-1 gap-md-2">
                        <?php if ($puedeUsarDispensario): ?>
                            <a class="nav-link <?php echo $esVistaTpv ? 'active' : ''; ?>" href="<?php echo URL_ROOT; ?>/dispensario" <?php echo $esVistaTpv ? 'aria-current="page"' : ''; ?>>
                                <i class="fas fa-cash-register me-1" aria-hidden="true"></i> <?php echo Idioma::escapar('dispensario'); ?>
                            </a>
                        <?php endif; ?>
                        <?php if ($puedeAdministrar): ?>
                            <a class="nav-link" href="<?php echo htmlspecialchars(rtrim(URL_ROOT, '/') . '/', ENT_QUOTES, 'UTF-8'); ?>">
                                <i class="bi bi-grid-1x2 me-1" aria-hidden="true"></i> <?php echo Idioma::escapar('administracion'); ?>
                            </a>
                        <?php endif; ?>
                        <span class="d-none d-lg-inline small text-white-50 ms-2"><bdi dir="auto"><?php echo htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?></bdi></span>
                        <a class="btn btn-sm btn-outline-warning fw-semibold ms-1" href="<?php echo URL_ROOT; ?>/logout">
                            <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i> <?php echo Idioma::escapar('salir'); ?>
                        </a>
                    </div>
                <?php else: ?>
                    <?php if (!(defined('CCSM_DISTRIBUTION') && CCSM_DISTRIBUTION)): ?>
                        <div class="d-flex flex-wrap align-items-center gap-1">
                            <a class="nav-link" href="<?php echo URL_ROOT; ?>/inicio"><?php echo Idioma::escapar('web_inicio'); ?></a>
                            <a class="nav-link" href="<?php echo URL_ROOT; ?>/descargar"><?php echo Idioma::escapar('web_idiomas'); ?></a>
                            <?php if (Demo::habilitada()): ?>
                                <a class="nav-link" href="<?php echo URL_ROOT; ?>/demo"><?php echo Idioma::escapar('web_probar'); ?></a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <a class="btn btn-sm btn-outline-light fw-semibold" href="<?php echo URL_ROOT; ?>/login">
                        <i class="bi bi-person me-1" aria-hidden="true"></i> <?php echo Idioma::escapar('iniciar'); ?>
                    </a>
                <?php endif; ?>
                <?php include ROOT_PATH . '/src/Views/layout/idioma.php'; ?>
            </div>
        </nav>
    <?php endif; ?>

    <main id="contenido" tabindex="-1" class="<?php echo $esVistaTpv ? 'tpv-main p-2 p-lg-3' : 'app-content container py-4'; ?>">
        <?php if (Demo::activa()): ?>
            <div lang="<?php echo $idiomaActual; ?>" class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 small" role="status">
                <span><strong><?php echo Idioma::escapar('demo_modo'); ?></strong> — <?php echo Idioma::escapar('demo_borrado'); ?></span>
                <a href="<?php echo URL_ROOT; ?>/logout" class="btn btn-sm btn-outline-dark"><?php echo Idioma::escapar('demo_salir'); ?></a>
            </div>
        <?php endif; ?>
        <?php echo $content; ?>
        <?php if (Demo::activa() && !empty($_SESSION['demo']['registro_id'])): ?>
            <?php
            if (!isset($_SESSION['demo_actividad_csrf'])) {
                $_SESSION['demo_actividad_csrf'] = bin2hex(random_bytes(24));
                $_SESSION['demo_actividad_tiempo'] = time();
            }
            ?>
            <p id="demo-actividad" class="small text-muted d-none" role="status" data-url="<?php echo URL_ROOT; ?>/demo/actividad" data-csrf="<?php echo htmlspecialchars($_SESSION['demo_actividad_csrf'], ENT_QUOTES, 'UTF-8'); ?>"></p>
            <script src="<?php echo URL_ROOT; ?>/js/demo-actividad.js"></script>
        <?php endif; ?>
    </main>

    <?php if (!$esVistaTpv): ?>
        <footer class="bg-dark text-secondary py-3 text-center border-top border-secondary">
            <small>&copy; <?php echo date('Y'); ?> GreenPower CCSM - 100% Local.</small>
            <?php if (!(defined('CCSM_DISTRIBUTION') && CCSM_DISTRIBUTION)): ?>
                <a lang="<?php echo $idiomaActual; ?>" href="<?php echo URL_ROOT; ?>/contacto" class="text-light d-block small mt-1"><?php echo Idioma::escapar('contacto_hablar'); ?></a>
            <?php endif; ?>
        </footer>
    <?php endif; ?>

    <script src="<?php echo URL_ROOT; ?>/js/bootstrap.bundle.min.js"></script>
</body>
</html>
