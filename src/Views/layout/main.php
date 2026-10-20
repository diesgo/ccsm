<?php
require_once ROOT_PATH . '/core/Permissions.php';

$content = $content ?? '';
$titulo = $titulo ?? 'GreenPower CCSM';
$esVistaTpv = ($layout ?? '') === 'tpv';
$permisosActuales = Permissions::current();
$puedeAdministrar = Permissions::hasAdministrationAccess($permisosActuales);
$puedeUsarDispensario = Permissions::allows('ver_dispensario', $permisosActuales);
$urlInicio = $puedeAdministrar ? rtrim(URL_ROOT, '/') . '/' : rtrim(URL_ROOT, '/') . '/dispensario';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="<?php echo URL_ROOT; ?>/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo URL_ROOT; ?>/css/bootstrap-icons.css">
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

    <?php if ($esVistaTpv): ?>
        <header class="tpv-navbar d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 px-lg-4 py-2 text-white">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-white mb-0 text-nowrap" href="<?php echo htmlspecialchars(rtrim(URL_ROOT, '/') . '/dispensario', ENT_QUOTES, 'UTF-8'); ?>">
                <i class="fas fa-cannabis text-warning" aria-hidden="true"></i>
                <span class="d-none d-sm-inline">GreenPower ·</span> Dispensario
            </a>
            <div class="d-flex align-items-center gap-2">
                <?php if ($puedeAdministrar): ?>
                    <a class="btn btn-sm btn-outline-light fw-semibold" href="<?php echo htmlspecialchars(rtrim(URL_ROOT, '/') . '/', ENT_QUOTES, 'UTF-8'); ?>">
                        <i class="bi bi-grid-1x2 me-1" aria-hidden="true"></i> Administración
                    </a>
                <?php endif; ?>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span class="d-none d-md-inline small text-white-50"><?php echo htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                    <a class="btn btn-sm btn-outline-warning fw-semibold" href="<?php echo URL_ROOT; ?>/logout">
                        <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i> Salir
                    </a>
                <?php endif; ?>
            </div>
        </header>
    <?php else: ?>
        <nav class="navbar navbar-expand app-navbar navbar-dark shadow-sm">
            <div class="container-fluid px-3 px-lg-4">
                <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="<?php echo htmlspecialchars($urlInicio, ENT_QUOTES, 'UTF-8'); ?>">
                    <i class="fas fa-cannabis text-warning" aria-hidden="true"></i> GreenPower
                </a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="d-flex align-items-center flex-wrap gap-1 gap-md-2">
                        <?php if ($puedeUsarDispensario): ?>
                            <a class="nav-link <?php echo $esVistaTpv ? 'active' : ''; ?>" href="<?php echo URL_ROOT; ?>/dispensario" <?php echo $esVistaTpv ? 'aria-current="page"' : ''; ?>>
                                <i class="fas fa-cash-register me-1" aria-hidden="true"></i> Dispensario
                            </a>
                        <?php endif; ?>
                        <?php if ($puedeAdministrar): ?>
                            <a class="nav-link" href="<?php echo htmlspecialchars(rtrim(URL_ROOT, '/') . '/', ENT_QUOTES, 'UTF-8'); ?>">
                                <i class="bi bi-grid-1x2 me-1" aria-hidden="true"></i> Administración
                            </a>
                        <?php endif; ?>
                        <span class="d-none d-lg-inline small text-white-50 ms-2"><?php echo htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                        <a class="btn btn-sm btn-outline-warning fw-semibold ms-1" href="<?php echo URL_ROOT; ?>/logout">
                            <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i> Salir
                        </a>
                    </div>
                <?php else: ?>
                    <a class="btn btn-sm btn-outline-light fw-semibold" href="<?php echo URL_ROOT; ?>/login">
                        <i class="bi bi-person me-1" aria-hidden="true"></i> Iniciar sesión
                    </a>
                <?php endif; ?>
            </div>
        </nav>
    <?php endif; ?>

    <main class="<?php echo $esVistaTpv ? 'tpv-main p-2 p-lg-3' : 'app-content container py-4'; ?>">
        <?php if (Demo::activa()): ?>
            <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 small" role="status">
                <span><strong>Modo demo</strong> — Los datos de prueba se eliminan al salir o caducar.</span>
                <a href="<?php echo URL_ROOT; ?>/logout" class="btn btn-sm btn-outline-dark">Salir de la demo</a>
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
                <a href="<?php echo URL_ROOT; ?>/contacto" class="text-light d-block small mt-1">¿Hablamos?</a>
            <?php endif; ?>
        </footer>
    <?php endif; ?>

    <script src="<?php echo URL_ROOT; ?>/js/bootstrap.bundle.min.js"></script>
</body>
</html>
