<?php
require_once dirname(__DIR__) . '/core/Instalador.php';

$instalador = new Instalador(dirname(__DIR__));
$requisitos = $instalador->requisitos();
$bloqueado = $instalador->bloqueado();
$error = null;
$instalado = false;
$url = '';
$formulario = [];
$esc = static function ($valor) { return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8'); };

if (!$bloqueado && !in_array(false, $requisitos, true)) {
    if (session_status() === PHP_SESSION_NONE) {
        session_save_path(dirname(__DIR__) . '/sessions_temp');
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        session_start();
    }
    if (!isset($_SESSION['instalacion_csrf'])) {
        $_SESSION['instalacion_csrf'] = bin2hex(random_bytes(24));
    }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        foreach ($_POST as $campo => $valor) {
            if (is_string($valor) && strpos($campo, 'clave') !== 0) {
                $formulario[$campo] = $valor;
            }
        }
        try {
            if (!is_string($_POST['csrf'] ?? null)
                || !hash_equals($_SESSION['instalacion_csrf'], $_POST['csrf'])) {
                throw new InvalidArgumentException('La solicitud ha caducado. Vuelve a enviar el formulario.');
            }
            $url = $instalador->instalar($_POST);
            unset($_SESSION['instalacion_csrf']);
            $instalado = true;
        } catch (InvalidArgumentException $e) {
            http_response_code(400);
            $error = $e->getMessage();
        } catch (PDOException $e) {
            error_log('Fallo SQL durante instalación CCSM (SQLSTATE ' . $e->getCode() . ').');
            http_response_code(503);
            $error = 'No se pudo completar la instalación. Revisa conexión, permisos y el estado de la base antes de reintentar: MariaDB no revierte automáticamente la creación de tablas.';
        } catch (RuntimeException $e) {
            error_log('Fallo de instalación CCSM: ' . $e->getMessage());
            http_response_code(503);
            $error = $e->getMessage();
        }
    }
} elseif ($bloqueado && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    http_response_code(403);
}

$ruta = dirname($_SERVER['SCRIPT_NAME'] ?? '/install.php');
$urlDetectada = $ruta === '/' || $ruta === '.' ? '' : preg_replace('~/public$~', '', $ruta);
$faltan = count(array_filter($requisitos, static function ($cumple) { return !$cumple; }));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instalación de GreenPower CCSM</title>
    <style><?php readfile(__DIR__ . '/css/instalador.css'); ?></style>
</head>
<body>
<div class="setup-shell">
    <aside class="intro" aria-label="GreenPower CCSM">
        <div class="brand"><span class="brand-mark" aria-hidden="true">G<span>↗</span></span> GreenPower <span class="brand-tag">CCSM</span></div>
        <div class="intro-copy">
            <p class="eyebrow">TU CLUB. TU ESPACIO.</p>
            <h1>Todo empieza<br>por una buena<br><span>raíz.</span></h1>
            <p>De una instalación vacía a tu centro de operaciones. Sin datos de prueba. Sin rodeos.</p>
        </div>
        <div class="growth-art" aria-hidden="true"><div class="orbit orbit-one"></div><div class="orbit orbit-two"></div><div class="seed">↗</div><span class="art-label">PREPARAR · CONECTAR · CRECER</span></div>
        <p class="intro-footer"><span class="status-dot"></span> Instalación en tu propio servidor</p>
    </aside>
    <main class="workspace">
    <header class="workspace-header"><span class="eyebrow">PUESTA EN MARCHA</span><span class="edition">GreenPower CCSM</span></header>
    <?php if ($instalado): ?>
        <section class="outcome" aria-labelledby="success-title">
            <span class="outcome-icon" aria-hidden="true">✓</span>
            <p class="eyebrow">LISTO PARA EMPEZAR</p>
            <h2 id="success-title">Tu espacio ya tiene raíz.</h2>
            <p>Instalación completada. La base está preparada y tu cuenta de Administrador Maestro ya está creada.</p>
            <ul class="completion-list"><li>Configuración de producción guardada</li><li>Sin datos de negocio de prueba</li><li>Demo deshabilitada y reinstalación bloqueada</li></ul>
            <div class="notice"><strong>Un último detalle de seguridad</strong><p>Retira <code>install.php</code> y <code>public/install.php</code> del servidor. Conserva la configuración y el candado de instalación.</p></div>
            <a class="button" href="<?php echo $esc($url . '/login'); ?>">Iniciar sesión <span aria-hidden="true">↗</span></a>
        </section>
    <?php elseif ($bloqueado): ?>
        <section class="outcome" aria-labelledby="locked-title">
        <span class="outcome-icon" aria-hidden="true">✓</span>
        <p class="eyebrow">LO QUE ESTÁ BIEN, SE CUIDA</p>
        <h2 id="locked-title">Este espacio ya está preparado.</h2>
        <h3>Instalación protegida</h3>
        <p>Ya existe una configuración o un candado de instalación. No se modificará la aplicación ni la base de datos.</p>
        <div class="notice">Para una instalación nueva usa una copia independiente y una base vacía. No borres la configuración ni los candados de una instalación en uso.</div>
        </section>
    <?php else: ?>
        <?php if ($error !== null): ?><div class="error" role="alert" tabindex="-1"><strong>No se ha completado la instalación.</strong><p><?php echo $esc($error); ?></p><p>Por seguridad, vuelve a introducir las contraseñas antes de reintentar.</p></div><?php endif; ?>
        <?php if (!in_array(false, $requisitos, true)): ?>
            <ol class="steps" aria-label="Pasos de instalación">
                <li aria-current="step"><span>01</span> Entorno</li><li><span>02</span> Conexión</li><li><span>03</span> Tu cuenta</li><li><span>04</span> Despegue</li>
            </ol>
            <form method="POST" id="setup-form">
                <input type="hidden" name="csrf" value="<?php echo $esc($_SESSION['instalacion_csrf']); ?>">
        <?php endif; ?>
                <section data-step="0" aria-labelledby="environment-title">
                    <p class="eyebrow">01 / EL TERRENO</p>
                    <h2 id="environment-title" tabindex="-1">Antes de plantar, comprobamos.</h2>
                    <p class="section-lead">Una comprobación real del servidor. Así empezamos con buen pie.</p>
                    <div class="environment-summary <?php echo $faltan ? 'needs-attention' : ''; ?>"><span class="check-symbol" aria-hidden="true"><?php echo $faltan ? '!' : '✓'; ?></span><div><strong><?php echo $faltan ? 'Hay ' . $faltan . ' requisitos pendientes' : 'Tu servidor tiene lo necesario'; ?></strong><p><?php echo $faltan ? 'Resuelve los puntos marcados y recarga esta página.' : count($requisitos) . ' de ' . count($requisitos) . ' comprobaciones superadas'; ?></p></div></div>
                    <details class="requirements" <?php echo $faltan ? 'open' : ''; ?>><summary>Ver comprobaciones del entorno</summary>
                        <ul><?php foreach ($requisitos as $nombre => $cumple): ?>
                            <li><span><?php echo $esc($nombre); ?></span><strong class="<?php echo $cumple ? 'passed' : 'missing'; ?>"><?php echo $cumple ? 'OK' : 'Falta'; ?></strong></li>
                        <?php endforeach; ?></ul>
                    </details>
                    <div class="notice"><strong>Empezamos de cero, sin borrar nada.</strong><p>Necesitas una base vacía. El asistente no elimina tablas existentes. La conexión y el estado de la base se comprueban al instalar.</p></div>
                </section>
        <?php if (!in_array(false, $requisitos, true)): ?>
                <section data-step="1" aria-labelledby="database-title">
                <p class="eyebrow">02 / LA CONEXIÓN</p>
                <h2 id="database-title" tabindex="-1">Un lugar para tus datos.</h2>
                <p class="section-lead">Estos datos te los proporciona tu hosting. No son las credenciales de acceso a CCSM.</p>
                <fieldset><legend>Base de datos</legend><div class="field-grid">
                    <?php foreach (['host' => ['Host', '127.0.0.1'], 'puerto' => ['Puerto', '3306'], 'base' => ['Nombre de base vacía', ''], 'usuario_db' => ['Usuario de base de datos', '']] as $campo => [$etiqueta, $defecto]): ?>
                        <label><?php echo $etiqueta; ?><input name="<?php echo $campo; ?>" value="<?php echo $esc($formulario[$campo] ?? $defecto); ?>" required></label>
                    <?php endforeach; ?>
                    </div>
                    <label>Contraseña de base de datos<input type="password" name="clave_db" autocomplete="new-password" spellcheck="false"></label>
                </fieldset>
                <fieldset><legend>Dirección de la aplicación</legend>
                    <label>URL pública o ruta (vacía para la raíz)<input name="url" value="<?php echo $esc($formulario['url'] ?? $urlDetectada); ?>" placeholder="https://www.dominio.es/ccsm"></label>
                    <p class="field-help">La dirección que abrirás en el navegador, nunca la ruta FTP. Por ejemplo: https://club.ejemplo.es o /club.</p>
                </fieldset>
                </section>
                <section data-step="2" aria-labelledby="account-title">
                <p class="eyebrow">03 / QUIEN LLEVA EL TIMÓN</p>
                <h2 id="account-title" tabindex="-1">Tu primera cuenta. Tu control.</h2>
                <p class="section-lead">Será el Administrador Maestro. Guarda bien sus credenciales: no hay una contraseña universal ni recuperación por email.</p>
                <fieldset><legend>Administrador Maestro</legend><div class="field-grid">
                    <?php foreach (['nombre' => ['Nombre', 'text', 40], 'email' => ['Email', 'email', 100], 'usuario_admin' => ['Usuario', 'text', 40]] as $campo => [$etiqueta, $tipo, $limite]): ?>
                        <label><?php echo $etiqueta; ?><input type="<?php echo $tipo; ?>" name="<?php echo $campo; ?>" maxlength="<?php echo $limite; ?>" value="<?php echo $esc($formulario[$campo] ?? ''); ?>" required></label>
                    <?php endforeach; ?>
                    </div>
                    <label>Contraseña (12-72 bytes)<input type="password" name="clave_admin" autocomplete="new-password" required></label>
                    <label>Repetir contraseña<input type="password" name="clave_confirmacion" autocomplete="new-password" required></label>
                    <p class="field-help">Usa una contraseña larga y única. Los caracteres acentuados pueden ocupar más de un byte.</p>
                    <label class="check-label password-toggle" hidden><input type="checkbox" id="show-passwords"> Mostrar contraseñas de esta cuenta</label>
                </fieldset>
                </section>
                <section data-step="3" aria-labelledby="review-title">
                <p class="eyebrow">04 / TODO EN SU SITIO</p>
                <h2 id="review-title" tabindex="-1">Revisamos. Y arrancamos.</h2>
                <p class="section-lead">Vamos a crear las tablas, tu cuenta y la configuración de producción. Sin socios, productos ni operaciones de ejemplo.</p>
                <dl id="setup-review" class="review" hidden>
                    <div><dt>Base de datos</dt><dd data-review="database"></dd></div>
                    <div><dt>Dirección</dt><dd data-review="url"></dd></div>
                    <div><dt>Administrador</dt><dd data-review="admin"></dd></div>
                    <div><dt>Contraseñas</dt><dd>No se muestran ni se guardan en el navegador</dd></div>
                </dl>
                <div class="notice"><strong>Solo para una instalación nueva.</strong><p>Si el proceso falla al crear tablas, MariaDB puede conservarlas. Revisa el estado de la base antes de volver a intentarlo.</p></div>
                <label class="check-label confirmation"><input type="checkbox" name="confirmar" value="1" required> Confirmo que esta es una instalación nueva en una base vacía.</label>
                </section>
                <div class="form-actions"><button type="button" id="previous-step" class="button secondary" hidden>← Atrás</button><span id="step-caption" class="field-help" aria-live="polite"></span><button type="button" id="next-step" class="button" hidden>Continuar <span aria-hidden="true">→</span></button><button type="submit" id="install-button" class="button">Instalar CCSM <span aria-hidden="true">↗</span></button></div>
                <p id="install-status" class="field-help" role="status"></p>
            </form>
        <?php endif; ?>
    <?php endif; ?>
    <footer class="workspace-footer">Tú pones el club. Nosotros, el punto de partida.</footer>
    </main>
</div>
<script><?php readfile(__DIR__ . '/js/instalador.js'); ?></script>
</body>
</html>
