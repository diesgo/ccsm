<?php

require_once __DIR__ . '/../core/Idioma.php';
define('URL_ROOT', 'https://example.invalid/club');

$_SESSION['idioma'] = 'es';
if (Idioma::texto('idioma') !== 'Idioma') {
    throw new RuntimeException('La primera traducción no corresponde a la clave solicitada.');
}
foreach (Idioma::OPCIONES as $codigo => $nombre) {
    $_SESSION['idioma'] = $codigo;
    foreach (array_keys(require __DIR__ . '/../core/traducciones.php') as $clave) {
        if (trim(Idioma::texto($clave)) === '') {
            throw new RuntimeException("Falta {$clave} en {$codigo}");
        }
    }
}
$_SESSION['idioma'] = '../fr';
if (Idioma::actual() !== 'es') {
    throw new RuntimeException('El idioma no admitido debe usar español.');
}
foreach (['//example.com', '/\\example.com', '/%2fexample.com', 'https://example.com/club', 'javascript:/club', '/otro'] as $url) {
    if (Idioma::retorno($url) !== '/club/login') {
        throw new RuntimeException('Retorno externo o fuera de la aplicación aceptado: ' . $url);
    }
}
if (Idioma::retorno('/club/socios/editar?id=42') !== '/club/socios/editar?id=42') {
    throw new RuntimeException('Se perdió la página de retorno.');
}
define('ROOT_PATH', dirname(__DIR__));
define('DEMO_ENABLED', true);
require_once ROOT_PATH . '/core/Demo.php';
require_once ROOT_PATH . '/core/Controller.php';
require_once ROOT_PATH . '/src/Models/Categoria.php';
$_SERVER['REQUEST_URI'] = '/club/login';
foreach (Idioma::OPCIONES as $codigo => $nombre) {
    $_SESSION['idioma'] = $codigo;
    ob_start();
    (new Controller())->render('auth/login');
    $html = ob_get_clean();
    if (!str_contains($html, '<html lang="' . $codigo . '">')
        || !str_contains($html, 'name="idioma_csrf"')
        || !str_contains($html, '<details class="language-picker"')
        || !str_contains($html, '<summary class="language-picker__summary"')
        || !str_contains($html, htmlspecialchars(Idioma::OPCIONES[$codigo], ENT_QUOTES, 'UTF-8'))
        || ($codigo === 'ca'
            ? !str_contains($html, '<svg class="language-picker__flag" aria-hidden="true"')
                || !str_contains($html, 'fill="#DA121A"')
            : !str_contains($html, ['es' => '🇪🇸', 'en' => '🇬🇧', 'de' => '🇩🇪', 'nl' => '🇳🇱'][$codigo]))) {
        throw new RuntimeException('No se muestra el acceso público en ' . $codigo);
    }
    if (str_contains($html, 'name="demo_nombre"') || str_contains($html, '/descargas/idiomas/GreenPower-CCSM-')) {
        throw new RuntimeException('La entrada mezcla los formularios o las descargas en ' . $codigo);
    }
    ob_start();
    (new Controller())->render('sitio/inicio');
    $html = ob_get_clean();
    foreach (['web_hero_titulo', 'web_hero_intro', 'web_funciones_titulo', 'web_socios_texto',
              'web_mostrador_hero', 'web_control_texto', 'web_captura_nota'] as $clave) {
        if (!str_contains($html, Idioma::escapar($clave))) {
            throw new RuntimeException('Falta información de la portada: ' . $clave . ' en ' . $codigo);
        }
    }
    ob_start();
    (new Controller())->render('sitio/descargas', ['titulo' => Idioma::texto('web_descargas')]);
    $html = ob_get_clean();
    if (!str_contains($html, '/css/sitio/descargas.css')) {
        throw new RuntimeException('Falta el estilo de descargas en ' . $codigo);
    }
    foreach (['en', 'ca', 'de', 'nl'] as $idiomaDescargable) {
        $rutaDescarga = '/descargas/idiomas/GreenPower-CCSM-' . $idiomaDescargable . '.zip';
        if (!str_contains($html, $rutaDescarga . '"')
            || !str_contains($html, $rutaDescarga . '.sha256"')) {
            throw new RuntimeException('Falta el paquete descargable ' . $idiomaDescargable . ' en ' . $codigo);
        }
    }
    foreach (['tickets', 'facturas', 'informes', 'compras', 'alertas_cuotas',
        'control_inventario', 'auditoria', 'copias_seguridad'] as $pluginDescargable) {
        $rutaDescarga = '/descargas/plugins/GreenPower-CCSM-plugin-' . $pluginDescargable . '.zip';
        if (!str_contains($html, $rutaDescarga . '"')
            || !str_contains($html, $rutaDescarga . '.sha256"')
            || !str_contains($html, $rutaDescarga . '.sig"')
            || !str_contains($html, Idioma::escapar('web_plugin_' . $pluginDescargable))) {
            throw new RuntimeException('Falta el plugin descargable ' . $pluginDescargable . ' en ' . $codigo);
        }
    }
    if (substr_count($html, Idioma::escapar('web_plugin_migracion')) !== 3) {
        throw new RuntimeException('Falta el aviso de migración de los plugins en ' . $codigo);
    }
    ob_start();
    (new Controller())->render('auth/demo', ['titulo' => Idioma::texto('demo_titulo')]);
    $html = ob_get_clean();
    if (!str_contains($html, htmlspecialchars(Idioma::texto('demo_privacidad_analisis'), ENT_QUOTES, 'UTF-8'))
        || !str_contains($html, 'name="demo_nombre"')
        || str_contains($html, 'name="username"')) {
        throw new RuntimeException('La demo no tiene su propio formulario en ' . $codigo);
    }
    $_SESSION['idioma_error'] = true;
    ob_start();
    require ROOT_PATH . '/src/Views/layout/idioma.php';
    $selector = ob_get_clean();
    if (!preg_match('/<details[^>]*\bopen\b/', $selector)
        || !str_contains($selector, 'role="alert" tabindex="-1"')
        || !str_contains($selector, 'document.getElementById(\'idioma-error\').focus()')) {
        throw new RuntimeException('El error del selector de idioma no se muestra en ' . $codigo);
    }
}
foreach (Idioma::OPCIONES as $codigo => $nombre) {
    $_SESSION['idioma'] = $codigo;
    $categorias = [['id_categoria' => 1, 'categoria' => '<Categoría>']];
    $categoriaFiltro = 1;
    $productos = [];
    ob_start();
    require ROOT_PATH . '/src/Views/productos/index.php';
    $html = ob_get_clean();
    if (!str_contains($html, '<div lang="' . $codigo . '">')
        || !str_contains($html, Idioma::escapar('inv_titulo'))
        || !str_contains($html, Idioma::escapar('inv_vacio_categoria'))
        || !str_contains($html, '&lt;Categoría&gt;')) {
        throw new RuntimeException('No se muestra el inventario filtrado en ' . $codigo);
    }

    $categoriaFiltro = 0;
    $productos = [[
        'id_producto' => 1, 'producto' => '<Producto>', 'imagen_producto' => 'default.png',
        'categoria' => '', 'dispensario' => 0, 'servicio_id' => 1,
        'pvp' => 2, 'visible' => 0,
    ]];
    ob_start();
    require ROOT_PATH . '/src/Views/productos/index.php';
    $html = ob_get_clean();
    if (!str_contains($html, Idioma::escapar('inv_agotado'))
        || !str_contains($html, Idioma::escapar('inv_oculto'))
        || !str_contains($html, '&lt;Producto&gt;')
        || str_contains($html, '<Producto>')) {
        throw new RuntimeException('No se muestran los datos del inventario de forma segura en ' . $codigo);
    }

    $categorias = [['id_categoria' => 1, 'categoria' => 'Granel', 'servicio_id' => 1]];
    $variedades = [];
    $impuestos = [];
    $producto = ['id_producto' => 1, 'producto' => '<Producto>', 'categoria_id' => 1,
        'imagen_producto' => 'default.png', 'visible' => 1];
    foreach (['create', 'edit'] as $formulario) {
        ob_start();
        require ROOT_PATH . '/src/Views/productos/' . $formulario . '.php';
        $html = ob_get_clean();
        if (!str_contains($html, Idioma::escapar('inv_nombre'))
            || !str_contains($html, Idioma::escapar('inv_precio_compra'))
            || !str_contains($html, '<div lang="' . $codigo . '">')) {
            throw new RuntimeException('Falta la traducción del formulario de producto en ' . $codigo);
        }
        if ($formulario === 'edit' && (!str_contains($html, Idioma::escapar('inv_precio_gramo'))
            || !str_contains($html, json_encode(Idioma::texto('inv_precio_unidad'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE))
            || !str_contains($html, '&lt;Producto&gt;'))) {
            throw new RuntimeException('No se muestran las etiquetas dinámicas de producto en ' . $codigo);
        }
    }
    $socios = [];
    $busqueda = 'prueba';
    $generos = $paises = $cuotas = [];
    foreach (['index', 'create'] as $pagina) {
        ob_start();
        require ROOT_PATH . '/src/Views/socios/' . $pagina . '.php';
        $html = ob_get_clean();
        $clave = $pagina === 'index' ? 'soc_sin_resultados' : 'soc_inscripcion';
        if (!str_contains($html, Idioma::escapar($clave))
            || !str_contains($html, '<div lang="' . $codigo . '">')) {
            throw new RuntimeException('Falta la traducción de socios en ' . $codigo);
        }
    }
    $categorias = [['id_categoria' => 1, 'categoria' => '<Categoría>', 'activo' => 1, 'servicio_id' => 2]];
    $categoria = $categorias[0];
    $formulario = ['categoria' => '<Categoría>', 'activo' => 1, 'servicio_id' => 2, 'icono' => ''];
    $error = Idioma::texto('cat_error_nombre');
    $errorCampo = 'categoria';
    $_SESSION['perfil_id'] = 1;
    foreach (['index', 'edit'] as $pagina) {
        ob_start();
        require ROOT_PATH . '/src/Views/categorias/' . $pagina . '.php';
        $html = ob_get_clean();
        if (!str_contains($html, '<div lang="' . $codigo . '">')
            || !str_contains($html, Idioma::escapar('cat_nombre'))
            || !str_contains($html, 'aria-invalid="true" aria-describedby="error-categoria"')
            || !str_contains($html, '&lt;Categoría&gt;')
            || substr_count($html, '<div') !== substr_count($html, '</div>')) {
            throw new RuntimeException('Falla la categoría accesible en ' . $codigo);
        }
        foreach (array_keys(Categoria::iconosDisponibles()) as $icono) {
            if (!str_contains($html, Idioma::escapar('icon_' . str_replace('-', '_', $icono ?: 'ninguno')))) {
                throw new RuntimeException('Falta el nombre de icono ' . $icono . ' en ' . $codigo);
            }
        }
    }
    $errorCampo = 'icono';
    ob_start();
    require ROOT_PATH . '/src/Views/categorias/index.php';
    $html = ob_get_clean();
    if (!str_contains($html, '<fieldset class="mb-3" aria-describedby="error-categoria"')) {
        throw new RuntimeException('El error del icono no está asociado en ' . $codigo);
    }
    unset($error, $errorCampo, $formulario);
    $variedades = [['id_variedad' => 1, 'variedad' => '<Variedad>', 'descripcion_variedad' => null]];
    $variedad = $variedades[0];
    foreach (['index', 'edit'] as $pagina) {
        ob_start();
        require ROOT_PATH . '/src/Views/variedades/' . $pagina . '.php';
        $html = ob_get_clean();
        if (!str_contains($html, Idioma::escapar('var_clasificacion'))
            || !str_contains($html, '&lt;Variedad&gt;')
            || !str_contains($html, '<div lang="' . $codigo . '">')
            || substr_count($html, '<div') !== substr_count($html, '</div>')) {
            throw new RuntimeException('Falta la traducción de variedades en ' . $codigo);
        }
    }
    $_SESSION['perfil_id'] = 0;
    $_SESSION['permisos'] = [];
    foreach (['categorias', 'variedades'] as $seccion) {
        ob_start();
        require ROOT_PATH . '/src/Views/' . $seccion . '/index.php';
        $html = ob_get_clean();
        if (substr_count($html, '<div') !== substr_count($html, '</div>')) {
            throw new RuntimeException('Estructura incorrecta sin permiso de creación en ' . $seccion);
        }
    }
    if (Idioma::errorSubida(UPLOAD_ERR_PARTIAL) !== Idioma::texto('err_subida_parcial')
        || !str_contains(Idioma::errorSubida(999), '999')) {
        throw new RuntimeException('Error de subida sin traducción en ' . $codigo);
    }
    $socio = ['id_socio' => 1, 'nombre' => 'Socio', 'apellidos' => 'Ejemplo', 'idFront' => null, 'idBack' => null];
    $_SESSION['perfil_id'] = 1;
    ob_start();
    require ROOT_PATH . '/src/Views/socios/edit.php';
    $html = ob_get_clean();
    foreach (['for="idFront"', 'for="idBack"', 'aria-label="' . Idioma::escapar('soc_cambiar_anverso') . '"', 'aria-label="' . Idioma::escapar('soc_cambiar_reverso') . '"', 'id="cambiar-foto-perfil"'] as $control) {
        if (!str_contains($html, $control)) {
            throw new RuntimeException('Falta un control accesible del expediente en ' . $codigo . ': ' . $control);
        }
    }

    $puedeVerHistorial = false;
    $puedeCrearSocios = false;
    $puedeImprimirTicket = false;
    $puedeImprimirFactura = false;
    $puedeAnularVentas = false;
    $socios = [];
    $categorias = [];
    $productos = [['id_producto' => 3, 'producto' => '<Artículo>', 'categoria_id' => 1,
        'dispensario' => 5, 'visible' => 1, 'pvp' => 2, 'servicio_id' => 1, 'imagen_producto' => 'default.png']];
    ob_start();
    require ROOT_PATH . '/src/Views/dispensario/index.php';
    $html = ob_get_clean();
    if (!preg_match('/<button\b[^>]*\bbtn-agregar\b[^>]*data-id="3"/s', $html)
        || !str_contains($html, 'btn-ampliar-imagen')
        || !str_contains($html, 'for="buscar-socio"')
        || !str_contains($html, 'for="buscar-producto"')
        || !str_contains($html, '&lt;Artículo&gt;')
        || !str_contains($html, Idioma::escapar('tpv_seleccionar'))
        || !preg_match('/window\.TPV_TEXTOS = (.*);/', $html, $coincidencias)) {
        throw new RuntimeException('Los controles del TPV no son accesibles o seguros en ' . $codigo);
    }
    $textos = json_decode($coincidencias[1], true, 512, JSON_THROW_ON_ERROR);
    preg_match_all('/textosTpv\.([a-z0-9_]+)/', file_get_contents(ROOT_PATH . '/public/js/dispensario-tpv.js'), $clavesJs);
    foreach (array_unique($clavesJs[1]) as $claveJs) {
        if (($textos[$claveJs] ?? null) !== Idioma::texto($claveJs)) {
            throw new RuntimeException('Falta el texto dinámico ' . $claveJs . ' en ' . $codigo);
        }
    }
}
echo "OK: traducciones, idiomas admitidos y redirecciones seguras.\n";
