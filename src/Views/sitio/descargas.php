<?php
$idiomasDescarga = ['en' => 'English', 'ca' => 'Català', 'de' => 'Deutsch', 'nl' => 'Nederlands'];
$iconosPlugin = ['tickets' => 'receipt', 'facturas' => 'file-earmark-text', 'informes' => 'bar-chart-line', 'compras' => 'basket', 'alertas_cuotas' => 'calendar-event', 'control_inventario' => 'clipboard-check', 'auditoria' => 'shield-check', 'copias_seguridad' => 'archive'];
?>
<div class="descargas">
    <header class="descargas-hero">
        <div class="descargas-hero__contenido">
            <p class="descargas-hero__marca"><i class="bi bi-stars" aria-hidden="true"></i> GreenPower CCSM</p>
            <h1><?php echo Idioma::escapar('web_descargas'); ?></h1>
            <p class="descargas-hero__intro"><?php echo Idioma::escapar('web_descargas_intro'); ?></p>
        </div>
        <div class="descargas-hero__ilustracion" aria-hidden="true">
            <span class="descargas-hero__orbita descargas-hero__orbita--uno"></span>
            <span class="descargas-hero__orbita descargas-hero__orbita--dos"></span>
            <span class="descargas-hero__icono"><i class="bi bi-box-seam"></i></span>
            <span class="descargas-hero__detalle descargas-hero__detalle--idioma"><i class="bi bi-translate"></i></span>
            <span class="descargas-hero__detalle descargas-hero__detalle--plugin"><i class="bi bi-puzzle"></i></span>
        </div>
    </header>

    <section class="descargas-seccion" aria-labelledby="descargas-idiomas">
        <div class="descargas-seccion__cabecera">
            <span class="descargas-seccion__icono" aria-hidden="true"><i class="bi bi-translate"></i></span>
            <div>
                <h2 id="descargas-idiomas"><?php echo Idioma::escapar('web_idiomas_disponibles'); ?></h2>
                <p><?php echo Idioma::escapar('web_idiomas_intro'); ?></p>
            </div>
        </div>
        <ul class="descargas-grid">
            <?php foreach ($idiomasDescarga as $codigoDescarga => $nombreDescarga): ?>
                <?php $archivoDescarga = 'GreenPower-CCSM-' . $codigoDescarga . '.zip'; ?>
                <li class="descargas-tarjeta">
                    <div class="descargas-tarjeta__cabecera">
                        <span class="descargas-tarjeta__codigo" aria-hidden="true"><?php echo strtoupper($codigoDescarga); ?></span>
                        <h3 lang="<?php echo $codigoDescarga; ?>"><?php echo htmlspecialchars($nombreDescarga, ENT_QUOTES, 'UTF-8'); ?></h3>
                    </div>
                    <div class="descargas-tarjeta__acciones">
                        <a class="descargas-boton" href="<?php echo htmlspecialchars(rtrim(URL_ROOT, '/') . '/descargas/idiomas/' . $archivoDescarga, ENT_QUOTES, 'UTF-8'); ?>" download><i class="bi bi-download" aria-hidden="true"></i> <?php echo Idioma::escapar('web_descargar'); ?> — <span lang="<?php echo $codigoDescarga; ?>"><?php echo htmlspecialchars($nombreDescarga, ENT_QUOTES, 'UTF-8'); ?></span> (ZIP)</a>
                        <a class="descargas-enlace" href="<?php echo htmlspecialchars(rtrim(URL_ROOT, '/') . '/descargas/idiomas/' . $archivoDescarga . '.sha256', ENT_QUOTES, 'UTF-8'); ?>" download><?php echo Idioma::escapar('web_verificar'); ?> — <span lang="<?php echo $codigoDescarga; ?>"><?php echo htmlspecialchars($nombreDescarga, ENT_QUOTES, 'UTF-8'); ?></span></a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="descargas-seccion" aria-labelledby="descargas-plugins">
        <div class="descargas-seccion__cabecera">
            <span class="descargas-seccion__icono descargas-seccion__icono--dorado" aria-hidden="true"><i class="bi bi-puzzle"></i></span>
            <div>
                <h2 id="descargas-plugins"><?php echo Idioma::escapar('web_plugins'); ?></h2>
                <p><?php echo Idioma::escapar('web_plugins_intro'); ?></p>
            </div>
        </div>
        <ul class="descargas-grid">
            <?php foreach (['tickets' => 'web_plugin_tickets', 'facturas' => 'web_plugin_facturas', 'informes' => 'web_plugin_informes', 'compras' => 'web_plugin_compras', 'alertas_cuotas' => 'web_plugin_alertas_cuotas', 'control_inventario' => 'web_plugin_control_inventario', 'auditoria' => 'web_plugin_auditoria', 'copias_seguridad' => 'web_plugin_copias_seguridad'] as $codigoPlugin => $nombrePlugin): ?>
                <?php $archivoPlugin = 'GreenPower-CCSM-plugin-' . $codigoPlugin . '.zip'; ?>
                <li class="descargas-tarjeta descargas-tarjeta--plugin">
                    <div class="descargas-tarjeta__cabecera">
                        <span class="descargas-tarjeta__icono" aria-hidden="true"><i class="bi bi-<?php echo $iconosPlugin[$codigoPlugin]; ?>"></i></span>
                        <h3><?php echo Idioma::escapar($nombrePlugin); ?></h3>
                    </div>
                    <?php if (in_array($codigoPlugin, ['alertas_cuotas', 'control_inventario', 'auditoria'], true)): ?>
                        <p class="small text-secondary"><?php echo Idioma::escapar('web_plugin_migracion'); ?></p>
                    <?php elseif ($codigoPlugin === 'copias_seguridad'): ?>
                        <p class="small text-secondary"><?php echo Idioma::escapar('web_plugin_copias_seguridad_desc'); ?></p>
                    <?php endif; ?>
                    <div class="descargas-tarjeta__acciones">
                        <a class="descargas-boton" href="<?php echo htmlspecialchars(rtrim(URL_ROOT, '/') . '/descargas/plugins/' . $archivoPlugin, ENT_QUOTES, 'UTF-8'); ?>" download><i class="bi bi-download" aria-hidden="true"></i> <?php echo Idioma::escapar('web_descargar'); ?> — <?php echo Idioma::escapar($nombrePlugin); ?> (ZIP)</a>
                        <a class="descargas-enlace" href="<?php echo htmlspecialchars(rtrim(URL_ROOT, '/') . '/descargas/plugins/' . $archivoPlugin . '.sha256', ENT_QUOTES, 'UTF-8'); ?>" download><?php echo Idioma::escapar('web_verificar'); ?> — <?php echo Idioma::escapar($nombrePlugin); ?></a>
                        <a class="descargas-enlace" href="<?php echo htmlspecialchars(rtrim(URL_ROOT, '/') . '/descargas/plugins/' . $archivoPlugin . '.sig', ENT_QUOTES, 'UTF-8'); ?>" download><?php echo Idioma::escapar('web_firma'); ?> — <?php echo Idioma::escapar($nombrePlugin); ?></a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
