<?php

require_once dirname(__DIR__, 2) . '/core/Auditoria.php';

class IdiomaController
{
    public function cambiar(): void
    {
        if (!is_string($_POST['idioma_csrf'] ?? null) || !is_string($_SESSION['idioma_csrf'] ?? null)
            || !hash_equals($_SESSION['idioma_csrf'], $_POST['idioma_csrf'])) {
            http_response_code(403);
            echo 'La solicitud de cambio de idioma no es válida.';
            return;
        }
        $idioma = $_POST['idioma'] ?? null;
        if (!is_string($idioma) || !isset(Idioma::opciones()[$idioma])) {
            http_response_code(400);
            echo 'El idioma seleccionado no es válido.';
            return;
        }

        $retorno = Idioma::retorno($_POST['retorno'] ?? null);
        if (isset($_SESSION['user_id']) && !Demo::activa()) {
            try {
                $db = Database::getConnection();
                $idUsuario = (int) $_SESSION['user_id'];
                Auditoria::cambio($db, 'usuarios', $idUsuario, static function () use ($db, $idioma, $idUsuario): bool {
                    $consulta = $db->prepare('UPDATE users SET idioma = :idioma WHERE id_user = :id');
                    $consulta->execute(['idioma' => $idioma, 'id' => $idUsuario]);
                    if ($consulta->rowCount() === 0) {
                        $comprobar = $db->prepare('SELECT id_user FROM users WHERE id_user = :id');
                        $comprobar->execute(['id' => $idUsuario]);
                        if (!$comprobar->fetchColumn()) {
                            throw new RuntimeException('La cuenta no existe.');
                        }
                    }
                    return true;
                });
            } catch (PDOException | RuntimeException $error) {
                error_log('No se pudo guardar el idioma (' . $error->getCode() . ').');
                $_SESSION['idioma_error'] = true;
                header('Location: ' . $retorno . '#selector-idioma', true, 303);
                return;
            }
        }
        $_SESSION['idioma'] = $idioma;
        header('Location: ' . $retorno . '#selector-idioma', true, 303);
    }
}
