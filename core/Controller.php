<?php
// /core/Controller.php
require_once __DIR__ . '/Idioma.php';

class Controller {
    protected function viewPath($view) {
        return ROOT_PATH . '/src/Views/' . $view . '.php';
    }

    public function render($view, $data = []) {
        if (!empty($data['error']) && class_exists('AnaliticaDemo')) {
            AnaliticaDemo::resultado(false);
        }
        // 1. Extraer los datos primero para que estén disponibles en el hilo de ejecución
        extract($data);

        if (defined('CCSM_DISTRIBUTION') && CCSM_DISTRIBUTION && $view === 'auth/login') {
            ob_start();
            include ROOT_PATH . '/src/Views/auth/login-simple.php';
            $content = ob_get_clean();
            include ROOT_PATH . '/src/Views/layout/login.php';
            return;
        }

        $viewFile = $this->viewPath($view);

        if (!file_exists($viewFile)) {
            die("La vista src/Views/{$view}.php no existe.");
        }

        // 2. Iniciar el almacenamiento en memoria intermedia
        ob_start();
        include $viewFile; // Aquí se ejecuta la vista y lee las variables extraídas arriba
        $content = ob_get_clean(); // Guardamos el HTML resultante en $content

        // 3. Incluir el Layout Maestro (que leerá $content, $titulo, etc.)
        include ROOT_PATH . '/src/Views/layout/main.php';
    }
}
?>