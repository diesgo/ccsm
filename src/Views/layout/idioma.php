<?php
$idiomaActual = Idioma::actual();
$nombreIdiomaActual = Idioma::OPCIONES[$idiomaActual];
$banderasIdioma = [
    'es' => '🇪🇸',
    'en' => '🇬🇧',
    'de' => '🇩🇪',
    'nl' => '🇳🇱',
];
$retornoIdioma = Idioma::retorno($_SERVER['REQUEST_URI'] ?? null);
$errorIdioma = !empty($_SESSION['idioma_error']);
unset($_SESSION['idioma_error']);
?>
<details class="language-picker" lang="<?php echo $idiomaActual; ?>" <?php echo $errorIdioma ? 'open' : ''; ?>>
    <summary class="language-picker__summary" aria-label="<?php echo htmlspecialchars(Idioma::texto('idioma') . ': ' . $nombreIdiomaActual, ENT_QUOTES, 'UTF-8'); ?>">
        <i class="bi bi-globe2" aria-hidden="true"></i>
        <?php if ($idiomaActual === 'ca'): ?>
            <svg class="language-picker__flag" aria-hidden="true" focusable="false" viewBox="0 0 30 20">
                <rect width="30" height="20" fill="#FCDD09"/>
                <path d="M0 2.22h30v2.22H0zm0 4.44h30v2.22H0zm0 4.45h30v2.22H0zm0 4.44h30v2.23H0" fill="#DA121A"/>
            </svg>
        <?php else: ?>
            <span aria-hidden="true"><?php echo $banderasIdioma[$idiomaActual]; ?></span>
        <?php endif; ?>
        <span><?php echo htmlspecialchars($nombreIdiomaActual, ENT_QUOTES, 'UTF-8'); ?></span>
        <i class="bi bi-chevron-down language-picker__chevron" aria-hidden="true"></i>
    </summary>
    <form action="<?php echo htmlspecialchars(rtrim(URL_ROOT, '/') . '/idioma', ENT_QUOTES, 'UTF-8'); ?>" method="post" class="language-picker__menu">
        <input type="hidden" name="idioma_csrf" value="<?php echo htmlspecialchars(Idioma::token(), ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="retorno" value="<?php echo htmlspecialchars($retornoIdioma, ENT_QUOTES, 'UTF-8'); ?>">
        <label for="selector-idioma"><?php echo Idioma::escapar('idioma'); ?></label>
        <span id="idioma-recarga" class="visually-hidden"><?php echo Idioma::escapar('recarga'); ?> <?php echo Idioma::escapar('alcance'); ?></span>
        <div class="language-picker__actions">
            <select id="selector-idioma" name="idioma" aria-describedby="idioma-recarga">
                <?php foreach (Idioma::opciones() as $codigo => $nombreIdioma): ?>
                    <option value="<?php echo $codigo; ?>" lang="<?php echo $codigo; ?>" <?php echo $codigo === $idiomaActual ? 'selected' : ''; ?>><?php echo htmlspecialchars($nombreIdioma, ENT_QUOTES, 'UTF-8'); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit"><?php echo Idioma::escapar('aplicar'); ?></button>
        </div>
        <?php if ($errorIdioma): ?>
            <span id="idioma-error" class="language-picker__error" role="alert" tabindex="-1"><?php echo Idioma::escapar('idioma_error'); ?></span>
            <script>document.getElementById('idioma-error').focus();</script>
        <?php endif; ?>
    </form>
</details>
