"""Install the packaged edition in isolated MariaDB databases and exercise HTTP.

Use --preview to keep a temporary uninstalled package available for browser tests.
Only a randomly named temporary directory and database are removed on exit.
"""

import argparse
import contextlib
import http.cookiejar
import importlib.util
import json
import pathlib
import re
import socket
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request
import uuid
import zipfile

ROOT = pathlib.Path(__file__).resolve().parents[1]
spec = importlib.util.spec_from_file_location("empaquetar", ROOT / "bin/empaquetar.py")
builder = importlib.util.module_from_spec(spec)
spec.loader.exec_module(builder)

ROUTER = r"""<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$prefix = '/club';
$root = __DIR__ . '/app';
if ($path === $prefix || strpos($path, $prefix . '/') === 0) {
    $route = ltrim(substr($path, strlen($prefix)), '/');
    $_SERVER['SCRIPT_NAME'] = '/club/index.php';
} else {
    $route = ltrim($path, '/');
    $_SERVER['SCRIPT_NAME'] = '/index.php';
}
if ($route === 'install.php' || $route === 'public/install.php') {
    $_SERVER['SCRIPT_NAME'] = (strpos($path, '/club/') === 0 ? '/club/' : '/') . $route;
    require $root . '/public/install.php';
} elseif (preg_match('~^(public/)?(css|js|uploads)/[a-zA-Z0-9/_.-]+$~D', $route)
    && strpos($route, '..') === false) {
    $asset = $root . '/public/' . preg_replace('~^public/~', '', $route);
    if (!is_file($asset)) { http_response_code(404); exit; }
    $types = ['css' => 'text/css', 'js' => 'application/javascript', 'png' => 'image/png',
        'woff' => 'font/woff', 'woff2' => 'font/woff2'];
    header('Content-Type: ' . ($types[pathinfo($asset, PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
    readfile($asset);
} else {
    $_GET['url'] = $route;
    require $root . '/public/index.php';
}
"""


def local_php(code):
    return subprocess.check_output(
        ["php", "-r", "require 'config/config.php'; require 'config/database.php';" + code],
        cwd=ROOT, text=True,
    )


@contextlib.contextmanager
def fixture(archive_path=None):
    with tempfile.TemporaryDirectory(prefix="ccsm_package_http_") as temporary:
        directory = pathlib.Path(temporary)
        archive = pathlib.Path(archive_path) if archive_path else builder.build(directory / "app.zip", 1780272000)
        app = directory / "app"
        with zipfile.ZipFile(archive) as package:
            package.extractall(app)
        for file in app.rglob("*.php"):
            subprocess.run(["php", "-l", str(file)], check=True, capture_output=True)
        router = directory / "router.php"
        router.write_text(ROUTER)
        with socket.socket() as reservation:
            reservation.bind(("127.0.0.1", 0))
            port = reservation.getsockname()[1]
        with tempfile.TemporaryFile(mode="w+") as log:
            server = subprocess.Popen(
                ["php", "-S", f"127.0.0.1:{port}", str(router)],
                cwd=directory, stdout=log, stderr=log,
            )
            base = f"http://127.0.0.1:{port}"
            try:
                for _ in range(80):
                    if server.poll() is not None:
                        raise RuntimeError("Temporary server exited")
                    try:
                        urllib.request.urlopen(base + "/install.php", timeout=1).close()
                        break
                    except urllib.error.URLError:
                        time.sleep(0.1)
                else:
                    raise RuntimeError("Temporary server did not become ready")
                yield base, app
            except Exception:
                log.seek(0)
                print(log.read()[-5000:])
                raise
            finally:
                server.terminate()
                server.wait(timeout=10)


def request(client, base, path, data=None):
    body = urllib.parse.urlencode(data).encode() if data is not None else None
    try:
        response = client.open(base + path, body, timeout=30)
    except urllib.error.HTTPError as error:
        response = error
    with response:
        return response.status, response.read().decode(), response.url


def run(prefix, archive_path=None):
    database = "ccsm_package_test_" + uuid.uuid4().hex[:18]
    credentials = json.loads(local_php("""
        echo json_encode(['host' => DB_HOST, 'puerto' => defined('DB_PORT') ? DB_PORT : 3306,
            'usuario_db' => DB_USER, 'clave_db' => DB_PASS]);
    """))
    original = hashlib_config()
    try:
        with fixture(archive_path) as (base, app):
            client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
            get = lambda path, data=None: request(client, base, prefix + path, data)
            status, markup, url = get("/")
            assert status == 200 and url.endswith(prefix + "/install.php")
            assert "Tu servidor tiene lo necesario" in markup
            assert markup.count('data-step="') == 4
            token = re.search(r'name="csrf" value="([^"]+)"', markup)[1]
            password = "  Clave-larga-segura-123  "
            values = dict(credentials, base=database, url=prefix,
                          nombre="Admin limpio", email="admin@example.invalid",
                          usuario_admin="admin-instalado", clave_admin=password,
                          clave_confirmacion=password, confirmar="1", csrf=token)
            status, markup, _ = get("/install.php", values | {"csrf": "incorrecto"})
            assert status == 400 and "solicitud ha caducado" in markup
            assert password not in markup
            assert not (app / "config/config.php").exists()
            local_php(f"""$db = Database::conectarServidor();
                $db->exec("CREATE DATABASE `{database}`");
                $db->exec("CREATE TABLE `{database}`.sentinela (id INT)");
                $db->exec("INSERT INTO `{database}`.sentinela VALUES (12)");""")
            status, markup, _ = get("/install.php", values)
            assert status == 503 and "base contiene tablas" in markup
            assert not (app / "config/config.php").exists()
            assert local_php(f'echo Database::conectarServidor()->query("SELECT id FROM `{database}`.sentinela")->fetchColumn();') == "12"
            local_php(f'Database::conectarServidor()->exec("DROP TABLE `{database}`.sentinela");')
            status, markup, _ = get("/install.php", values)
            assert status == 200 and "Instalación completada" in markup
            assert f'href="{prefix}/login"' in markup
            assert (app / "config/installed.lock").exists()
            state = json.loads(local_php(f"""
                $db = Database::conectarServidor(); $db->exec("USE `{database}`");
                echo json_encode([
                    'admin' => $db->query('SELECT username, perfil_id FROM users')->fetchAll(),
                    'business' => array_map(static function ($table) use ($db) {{
                        return (int) $db->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
                    }}, ['socios','productos','compras','compras_albaranes','ventas','demo_usos'])
                ]);
            """))
            assert len(state["admin"]) == 1 and state["admin"][0]["username"] == "admin-instalado"
            assert int(state["admin"][0]["perfil_id"]) == 1
            assert state["business"] == [0] * 6
            status, markup, url = get("/")
            assert status == 200 and url.endswith(prefix + "/login")
            assert "<h1" in markup and "Entrar" in markup
            assert "demo/entrar" not in markup and "contacto" not in markup and "<script" not in markup
            language_token = re.search(r'name="idioma_csrf" value="([^"]+)"', markup)[1]
            assert re.findall(r'<option value="([^"]+)" lang=', markup) == ["es"]
            assert get("/idioma", {"idioma_csrf": "incorrecto", "idioma": "en"})[0] == 403
            assert get("/idioma", {"idioma_csrf": language_token, "idioma": "xx"})[0] == 400
            assert get("/idioma", {"idioma_csrf": language_token, "idioma": "en"})[0] == 400
            for language, word in (("en", "Sign in"), ("ca", "Inicia la sessió"),
                                   ("de", "Anmelden"), ("nl", "Inloggen")):
                pack = builder.build_language_pack(
                    language, app.parent / f"language-{language}.zip", 1780272000
                )
                catalog_path = f"core/idiomas/{language}.php"
                with zipfile.ZipFile(pack) as language_archive:
                    catalog = language_archive.read(catalog_path)
                destination = app / catalog_path
                destination.parent.mkdir(parents=True, exist_ok=True)
                destination.write_bytes(catalog)
                status, markup, _ = get("/login")
                assert status == 200 and f'<option value="{language}" lang="{language}"' in markup
                status, markup, _ = get("/idioma", {"idioma_csrf": language_token, "idioma": language,
                                                    "retorno": prefix + "/login"})
                assert status == 200 and f'<html lang="{language}">' in markup and word in markup
            status, markup, url = get("/idioma", {"idioma_csrf": language_token, "idioma": "en",
                                                  "retorno": "//external.invalid/"})
            assert status == 200 and "/login" in url and "Sign in" in markup
            assert "Incorrect username or password." in get("/login", {"username": "admin", "password": "admin123"})[1]
            assert get("/compras/crear")[2].endswith(prefix + "/login")
            get("/idioma", {"idioma_csrf": language_token, "idioma": "es", "retorno": prefix + "/login"})
            assert "incorrectos" in get("/login", {"username": "admin", "password": "admin123"})[1]
            for path in ("/inicio", "/descargar", "/demo", "/demo/entrar", "/demo/actividad", "/contacto", "/contacto/bandeja", "/informes/demo"):
                assert get(path)[0] == 404
                assert get(path, {})[0] == 404
            status, markup, url = get("/login", {"username": "admin-instalado", "password": password})
            assert status == 200 and url.endswith(prefix + "/")
            assert "Administración" in markup and "contacto/bandeja" not in markup
            language_token = re.search(r'name="idioma_csrf" value="([^"]+)"', markup)[1]
            local_php(f"""$db = Database::conectarServidor(); $db->exec("USE `{database}`");
                $db->exec("ALTER TABLE users DROP COLUMN idioma");""")
            status, markup, _ = get("/idioma", {"idioma_csrf": language_token, "idioma": "de", "retorno": prefix + "/"})
            assert status == 200 and "No se pudo guardar el idioma" in markup
            local_php(f"""$db = Database::conectarServidor(); $db->exec("USE `{database}`");
                $db->exec(file_get_contents('migracion_idioma_usuario.sql'));""")
            status, markup, _ = get("/idioma", {"idioma_csrf": language_token, "idioma": "de", "retorno": prefix + "/"})
            assert status == 200 and 'lang="de"' in markup and "Verwaltung" in markup
            other_client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
            status, other_markup, _ = request(other_client, base, prefix + "/login",
                                               {"username": "admin-instalado", "password": password})
            assert status == 200 and 'lang="de"' in other_markup and "Verwaltung" in other_markup
            (app / "core/idiomas/de.php").unlink()
            fallback_client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
            status, fallback_markup, _ = request(fallback_client, base, prefix + "/login",
                                                 {"username": "admin-instalado", "password": password})
            assert status == 200 and 'lang="es"' in fallback_markup and "Administración" in fallback_markup
            local_php(f"""$db = Database::conectarServidor(); $db->exec("USE `{database}`");
                $db->exec("INSERT INTO users (nombre, email, username, password, perfil_id, activo)
                    SELECT 'Otro', 'otro@example.invalid', 'admin-otro', password, 1, 1 FROM users
                    WHERE username = 'admin-instalado'");""")
            third_client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
            status, third_markup, _ = request(third_client, base, prefix + "/login",
                                               {"username": "admin-otro", "password": password})
            assert status == 200 and 'lang="es"' in third_markup and "Administración" in third_markup
            status, markup, _ = get("/idioma", {"idioma_csrf": language_token, "idioma": "es", "retorno": prefix + "/"})
            assert status == 200 and "Administración" in markup
            for path, expected in (("/compras/crear", "Registrar"), ("/dispensario", "socios"),
                                   ("/informes", "Informes"), ("/usuarios/nuevo", "Heredar")):
                status, markup, _ = get(path)
                assert status == 200 and expected.lower() in markup.lower(), path
                assert "Uso de la demo y sugerencias" not in markup
            for path in ("/css/bootstrap.min.css", "/js/compras.js", "/uploads/socios/default.png"):
                response = client.open(base + prefix + path)
                assert response.status == 200
                response.close()
            assert "Instalación protegida" in get("/install.php")[1]
            assert get("/install.php", values)[0] == 403
            status, markup, url = get("/logout")
            assert status == 200 and url.endswith(prefix + "/login") and "Entrar" in markup
            assert hashlib_config() == original
            print(f"OK: ZIP instalado en {prefix or '/'}, CSRF, base no vacía, datos limpios, login, permisos, rutas y candados.")
    finally:
        local_php(f'Database::conectarServidor()->exec("DROP DATABASE IF EXISTS `{database}`");')


def hashlib_config():
    import hashlib
    return hashlib.sha256((ROOT / "config/config.php").read_bytes()).hexdigest()


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--preview", action="store_true")
    parser.add_argument("--archive", type=pathlib.Path)
    args = parser.parse_args()
    if args.preview:
        with fixture(args.archive) as (url, _):
            print(url + "/install.php", flush=True)
            try:
                while True:
                    time.sleep(1)
            except KeyboardInterrupt:
                pass
    else:
        run("", args.archive)
        run("/club", args.archive)
