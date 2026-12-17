<?php

require_once ROOT_PATH . '/core/Controller.php';

class SitioController extends Controller
{
    public function inicio()
    {
        $this->render('sitio/inicio', ['titulo' => Idioma::texto('web_inicio') . ' - GreenPower CCSM']);
    }

    public function descargas()
    {
        $this->render('sitio/descargas', [
            'titulo' => Idioma::texto('web_descargas') . ' - GreenPower'
        ]);
    }
}
