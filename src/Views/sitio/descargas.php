<?php $idiomasDescarga = ['en' => 'English', 'ca' => 'Català', 'de' => 'Deutsch', 'nl' => 'Nederlands']; ?>
<div class="mx-auto" style="max-width: 900px;">
    <h1 class="display-6 fw-bold mb-3"><?php echo Idioma::escapar('web_idiomas'); ?></h1>
    <p class="fs-5 text-secondary mb-4"><?php echo Idioma::escapar('web_descargas_intro'); ?></p>
    <section class="card border-0 shadow-sm rounded-4" aria-labelledby="descargas-idiomas">
        <div class="card-body p-4 p-md-5">
            <h2 id="descargas-idiomas" class="h4 fw-bold"><?php echo Idioma::escapar('web_idiomas_disponibles'); ?></h2>
            <p class="text-muted"><?php echo Idioma::escapar('web_idiomas_intro'); ?></p>
            <ul class="list-unstyled mb-0">
                <?php foreach ($idiomasDescarga as $codigoDescarga => $nombreDescarga): ?>
                    <?php $archivoDescarga = 'GreenPower-CCSM-' . $codigoDescarga . '.zip'; ?>
                    <li class="d-flex flex-wrap align-items-center gap-2 py-2 border-bottom">
                        <span lang="<?php echo $codigoDescarga; ?>" class="fw-semibold"><?php echo htmlspecialchars($nombreDescarga, ENT_QUOTES, 'UTF-8'); ?></span>
                        <a href="<?php echo htmlspecialchars(rtrim(URL_ROOT, '/') . '/descargas/idiomas/' . $archivoDescarga, ENT_QUOTES, 'UTF-8'); ?>" download><?php echo Idioma::escapar('web_descargar'); ?> — <span lang="<?php echo $codigoDescarga; ?>"><?php echo htmlspecialchars($nombreDescarga, ENT_QUOTES, 'UTF-8'); ?></span> (ZIP)</a>
                        <a href="<?php echo htmlspecialchars(rtrim(URL_ROOT, '/') . '/descargas/idiomas/' . $archivoDescarga . '.sha256', ENT_QUOTES, 'UTF-8'); ?>" download><?php echo Idioma::escapar('web_verificar'); ?> — <span lang="<?php echo $codigoDescarga; ?>"><?php echo htmlspecialchars($nombreDescarga, ENT_QUOTES, 'UTF-8'); ?></span></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>
</div>
