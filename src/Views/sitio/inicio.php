<?php $recursosSitio = htmlspecialchars(rtrim(URL_ROOT, '/') . '/css/sitio', ENT_QUOTES, 'UTF-8'); ?>
<div class="sitio-inicio">
    <section class="sitio-hero" aria-labelledby="sitio-titulo">
        <div class="sitio-hero__texto">
            <p class="sitio-eyebrow"><i class="bi bi-stars" aria-hidden="true"></i> <?php echo Idioma::escapar('web_hero_etiqueta'); ?></p>
            <h1 id="sitio-titulo"><?php echo Idioma::escapar('web_hero_titulo'); ?></h1>
            <p class="sitio-hero__intro"><?php echo Idioma::escapar('web_hero_intro'); ?></p>
            <div class="sitio-acciones">
                <?php if (Demo::habilitada()): ?>
                    <a class="sitio-btn sitio-btn--claro" href="<?php echo URL_ROOT; ?>/demo"><?php echo Idioma::escapar('web_hero_boton'); ?> <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                <?php endif; ?>
                <a class="sitio-btn sitio-btn--borde" href="#funciones"><?php echo Idioma::escapar('web_ver_funciones'); ?> <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
            </div>
            <?php if (Demo::habilitada()): ?>
                <p class="sitio-hero__nota"><i class="bi bi-check-circle" aria-hidden="true"></i> <?php echo Idioma::escapar('web_demo_nota'); ?></p>
            <?php endif; ?>
        </div>
        <figure class="sitio-preview">
            <div class="sitio-preview__barra" aria-hidden="true"><span></span><span></span><span></span><b>GreenPower CCSM</b></div>
            <a href="<?php echo $recursosSitio; ?>/administracion-demo.webp" aria-label="<?php echo Idioma::escapar('web_admin_ampliar'); ?>">
                <img src="<?php echo $recursosSitio; ?>/administracion-demo.webp" alt="<?php echo Idioma::escapar('web_admin_alt'); ?>" width="1008" height="750">
            </a>
            <figcaption><?php echo Idioma::escapar('web_captura_nota'); ?></figcaption>
        </figure>
    </section>

    <section id="funciones" class="sitio-seccion" aria-labelledby="sitio-funciones" tabindex="-1">
        <p class="sitio-kicker"><?php echo Idioma::escapar('web_funciones_etiqueta'); ?></p>
        <h2 id="sitio-funciones"><?php echo Idioma::escapar('web_funciones_titulo'); ?></h2>
        <p class="sitio-seccion__intro"><?php echo Idioma::escapar('web_funciones_intro'); ?></p>
        <div class="sitio-funciones">
            <?php foreach ([
                ['bi-people', 'web_socios_titulo', 'web_socios_texto'],
                ['bi-basket', 'web_mostrador_titulo', 'web_mostrador_texto'],
                ['bi-box-seam', 'web_stock_titulo', 'web_stock_texto'],
                ['bi-bar-chart-line', 'web_informes_titulo', 'web_informes_texto'],
            ] as [$icono, $tituloFuncion, $textoFuncion]): ?>
                <article class="sitio-funcion">
                    <span class="sitio-funcion__icono"><i class="bi <?php echo $icono; ?>" aria-hidden="true"></i></span>
                    <h3><?php echo Idioma::escapar($tituloFuncion); ?></h3>
                    <p><?php echo Idioma::escapar($textoFuncion); ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="sitio-mostrador" aria-labelledby="sitio-mostrador-titulo">
        <div class="sitio-mostrador__texto">
            <p class="sitio-kicker"><?php echo Idioma::escapar('web_mostrador_etiqueta'); ?></p>
            <h2 id="sitio-mostrador-titulo"><?php echo Idioma::escapar('web_mostrador_hero'); ?></h2>
            <p><?php echo Idioma::escapar('web_mostrador_intro'); ?></p>
            <ul>
                <li><?php echo Idioma::escapar('web_mostrador_paso1'); ?></li>
                <li><?php echo Idioma::escapar('web_mostrador_paso2'); ?></li>
                <li><?php echo Idioma::escapar('web_mostrador_paso3'); ?></li>
            </ul>
        </div>
        <figure class="sitio-captura">
            <a href="<?php echo $recursosSitio; ?>/dispensario-demo.webp" aria-label="<?php echo Idioma::escapar('web_tpv_ampliar'); ?>">
                <img src="<?php echo $recursosSitio; ?>/dispensario-demo.webp" alt="<?php echo Idioma::escapar('web_tpv_alt'); ?>" width="1008" height="630" loading="lazy">
            </a>
            <figcaption><?php echo Idioma::escapar('web_captura_nota'); ?></figcaption>
        </figure>
    </section>

    <section class="sitio-control" aria-labelledby="sitio-control-titulo">
        <div>
            <p class="sitio-kicker"><?php echo Idioma::escapar('web_control_etiqueta'); ?></p>
            <h2 id="sitio-control-titulo"><?php echo Idioma::escapar('web_control_titulo'); ?></h2>
            <p><?php echo Idioma::escapar('web_control_texto'); ?></p>
        </div>
        <div class="sitio-control__idiomas">
            <i class="bi bi-translate" aria-hidden="true"></i>
            <h3><?php echo Idioma::escapar('web_control_idiomas'); ?></h3>
            <p><?php echo Idioma::escapar('web_control_idiomas_texto'); ?></p>
            <a href="<?php echo URL_ROOT; ?>/descargar"><?php echo Idioma::escapar('web_ver_idiomas'); ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </section>

    <?php if (Demo::habilitada()): ?>
        <section class="sitio-final" aria-labelledby="sitio-final-titulo">
            <p class="sitio-eyebrow"><?php echo Idioma::escapar('web_final_etiqueta'); ?></p>
            <h2 id="sitio-final-titulo"><?php echo Idioma::escapar('web_final_titulo'); ?></h2>
            <p><?php echo Idioma::escapar('web_final_texto'); ?></p>
            <a class="sitio-btn sitio-btn--claro" href="<?php echo URL_ROOT; ?>/demo"><?php echo Idioma::escapar('web_hero_boton'); ?> <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
        </section>
    <?php endif; ?>
</div>
