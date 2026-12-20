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
import shutil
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
                ["php", "-d", "opcache.enable=0", "-d", "opcache.enable_cli=0",
                 "-S", f"127.0.0.1:{port}", str(router)],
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


def request_bytes(client, base, path, data=None):
    body = urllib.parse.urlencode(data).encode() if data is not None else None
    try:
        response = client.open(base + path, body, timeout=30)
    except urllib.error.HTTPError as error:
        response = error
    with response:
        return response.status, response.read(), response.url


def request(client, base, path, data=None):
    status, body, url = request_bytes(client, base, path, data)
    return status, body.decode(), url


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
            for path in ("/compras", "/compras/crear", "/proveedores"):
                assert get(path)[0] == 404, path
            assert f'href="{prefix}/compras"' not in get("/")[1]
            assert f'href="{prefix}/proveedores"' not in get("/")[1]
            assert get("/compras/guardar", {})[0] == 404
            purchases_pack = builder.build_purchases_plugin(app.parent / "compras.zip", 1780272000)
            with zipfile.ZipFile(purchases_pack) as purchases_archive:
                for name in purchases_archive.namelist():
                    if name.startswith("plugins/compras/") and not name.endswith("/"):
                        destination = app / name
                        destination.parent.mkdir(parents=True, exist_ok=True)
                        destination.write_bytes(purchases_archive.read(name))
            assert f'href="{prefix}/compras"' in get("/")[1]
            assert f'href="{prefix}/proveedores"' in get("/")[1]
            assert get("/proveedores")[0] == 200
            for path, expected in (("/compras/crear", "Registrar"), ("/dispensario", "socios"),
                                   ("/usuarios/nuevo", "Heredar")):
                status, markup, _ = get(path)
                assert status == 200 and expected.lower() in markup.lower(), path
                assert "Uso de la demo y sugerencias" not in markup
            missing_model = app / "plugins/compras/Compra.php"
            model_contents = missing_model.read_bytes()
            missing_model.unlink()
            status, error, _ = get("/compras")
            assert status == 503 and "plugin de compras está incompleto" in error
            missing_model.write_bytes(model_contents)
            assert get("/compras")[0] == 200
            local_php(f"""$db = Database::conectarServidor(); $db->exec("USE `{database}`");
                $db->exec("INSERT INTO cuotas (id_cuota, nombre_cuota, importe) VALUES (1, 'Prueba', 0)");
                $db->exec("INSERT INTO categorias (id_categoria, categoria) VALUES (1, 'Prueba')");
                $db->exec("INSERT INTO productos (id_producto, producto, categoria_id, pvp)
                    VALUES (1, 'Producto ficticio', 1, 5)");
                $db->exec("INSERT INTO proveedores (id_proveedor, proveedor) VALUES (1, 'Proveedor ficticio')");
                $db->exec("INSERT INTO socios (id_socio, nombre, apellidos, cuota_id, saldo)
                    VALUES (1, 'Socio', 'Ficticio', 1, 10)");
                $db->exec("INSERT INTO ventas (id_venta, socio_id, producto_id, cantidad, total)
                    VALUES (1, 1, 1, 1, 5)");
                $db->exec("UPDATE configuracion_sistema SET valor = '0' WHERE clave = 'imprimir_ticket_termico'");
                $db->exec("UPDATE configuracion_sistema SET valor = '0' WHERE clave = 'generar_factura_pdf'");
                $db->exec("INSERT INTO users (nombre, email, username, password, perfil_id, activo)
                    SELECT 'Operador', 'operador@example.invalid', 'operador', password, 2, 1 FROM users
                    WHERE username = 'admin-instalado'");""")
            for plugin, route in (("alertas_cuotas", "alertas-cuotas"), ("control_inventario", "control-inventario")):
                assert get("/" + route)[0] == 404
                assert f'href="{prefix}/{route}"' not in get("/")[1]
                pack = builder.build_alert_plugin(app.parent / (plugin + ".zip"), 1780272000, plugin)
                with zipfile.ZipFile(pack) as archive:
                    for name in archive.namelist():
                        if name.startswith(f"plugins/{plugin}/") and not name.endswith("/"):
                            destination = app / name
                            destination.parent.mkdir(parents=True, exist_ok=True)
                            destination.write_bytes(archive.read(name))
                assert f'href="{prefix}/{route}"' in get("/")[1]
                status, markup, _ = get("/" + route)
                assert status == 503 and "migración" in markup
                local_php(f"""$db = Database::conectarServidor(); $db->exec("USE `{database}`");
                    $db->exec(file_get_contents('plugins/{plugin}/migracion.sql'));""")
                assert get("/" + route)[0] == 200
            status, form, _ = get("/alertas-cuotas")
            token_cuotas = re.search(r'name="csrf" value="([^"]+)"', form)[1]
            cuota = {"csrf": token_cuotas, "socio_id": "1", "vencimiento": "2099-01-17", "importe": "12.50"}
            assert get("/alertas-cuotas/guardar", cuota | {"csrf": "incorrecto"})[0] == 403
            status, markup, _ = get("/alertas-cuotas/guardar", cuota)
            assert status == 200 and "Socio Ficticio" in markup and "12,50" in markup
            status, markup, _ = get("/alertas-cuotas/pagar", {"csrf": token_cuotas, "id": "1", "pagado_el": "2020-01-01"})
            assert status == 200 and "Pagada" in markup
            status, markup, _ = get("/alertas-cuotas/corregir", cuota | {"id": "1", "importe": "15.00", "pagado_el": ""})
            assert status == 200 and "Pendiente" in markup and "15,00" in markup
            status, form, _ = get("/control-inventario")
            token_inventario = re.search(r'name="csrf" value="([^"]+)"', form)[1]
            threshold = {"csrf": token_inventario, "producto_id": "1", "umbral": "3"}
            assert get("/control-inventario/guardar", threshold | {"csrf": "incorrecto"})[0] == 403
            status, markup, _ = get("/control-inventario/guardar", threshold)
            assert status == 200 and "Producto ficticio" in markup and "Stock bajo" in markup
            for plugin, route, table in (("alertas_cuotas", "alertas-cuotas", "plugin_alertas_cuotas"),
                                         ("control_inventario", "control-inventario", "plugin_control_inventario")):
                plugin_dir = app / "plugins" / plugin
                held = app.parent / (plugin + "-retirado")
                plugin_dir.rename(held)
                assert get("/" + route)[0] == 404
                assert f'href="{prefix}/{route}"' not in get("/")[1]
                assert local_php(f"""$db = Database::conectarServidor(); $db->exec("USE `{database}`");
                    echo $db->query("SELECT COUNT(*) FROM {table}")->fetchColumn();""") == "1"
                held.rename(plugin_dir)
                assert get("/" + route)[0] == 200
            status, form, _ = get("/compras/crear")
            token_compra = re.search(r'name="csrf" value="([^"]+)"', form)[1]
            purchase = {
                "csrf": token_compra, "proveedor_id": "1", "cantidad_lineas": "1",
                "lineas[0][producto_id]": "1", "lineas[0][pcm]": "2",
                "lineas[0][unidades]": "3", "lineas[0][iva]": "21",
                "lineas[0][pvp_nuevo]": "",
            }
            status, history, url = get("/compras/guardar", purchase)
            assert status == 200 and url.endswith("/compras") and "Proveedor ficticio" in history
            plugin_dir = app / "plugins/compras"
            held_plugin = app.parent / "compras-retirado"
            plugin_dir.rename(held_plugin)
            assert get("/compras")[0] == 404 and get("/proveedores")[0] == 404
            assert local_php(f"""$db = Database::conectarServidor(); $db->exec("USE `{database}`");
                echo $db->query("SELECT COUNT(*) FROM compras WHERE proveedor_id = 1")->fetchColumn();""") == "1"
            assert float(local_php(f"""$db = Database::conectarServidor(); $db->exec("USE `{database}`");
                echo $db->query("SELECT dispensario FROM productos WHERE id_producto = 1")->fetchColumn();""")) == 3
            legacy_purchase = app / "src/Controllers/CompraController.php"
            legacy_supplier = app / "src/Controllers/ProveedorController.php"
            legacy_purchase.write_text("<?php class CompraController { public function index() { echo 'Compra anterior'; } }")
            legacy_supplier.write_text("<?php class ProveedorController { public function index() { echo 'Proveedor anterior'; } }")
            assert "Compra anterior" in get("/compras")[1]
            assert "Proveedor anterior" in get("/proveedores")[1]
            legacy_purchase.unlink()
            legacy_supplier.unlink()
            held_plugin.rename(plugin_dir)
            audit_pack = builder.build_audit_plugin(app.parent / "auditoria.zip", 1780272000)
            with zipfile.ZipFile(audit_pack) as archive:
                for name in archive.namelist():
                    if name.startswith("plugins/auditoria/") and not name.endswith("/"):
                        destination = app / name
                        destination.parent.mkdir(parents=True, exist_ok=True)
                        destination.write_bytes(archive.read(name))
            status, markup, _ = get("/auditoria")
            assert status == 200 and "no está activada" in markup
            config = app / "config/config.php"
            original_config = config.read_text()
            config.write_text(original_config + "\ndefine('CCSM_AUDITORIA_ACTIVA', true);\n")
            status, markup, _ = get("/auditoria")
            assert status == 503 and "No se pudo cargar la auditoría" in markup, (status, markup[markup.find('<main'):markup.find('<main') + 700])
            local_php(f"""$db = Database::conectarServidor(); $db->exec("USE `{database}`");
                $db->exec(file_get_contents('plugins/auditoria/migracion.sql'));""")
            assert get("/auditoria")[0] == 200
            get("/logout")
            status, markup, _ = get("/login", {"username": "admin-instalado", "password": password})
            assert status == 200 and "Administración" in markup
            status, markup, _ = get("/cuotas/actualizar", {"id_cuota": "1", "nombre_cuota": "Prueba", "importe": "5", "activo": "1"})
            assert status == 200 and "Prueba" in markup
            status, markup, _ = get("/auditoria")
            assert status == 200 and "entrada" in markup and "salida" in markup and "cuotas" in markup
            limited_audit = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
            assert request(limited_audit, base, prefix + "/login", {"username": "operador", "password": password})[0] == 200
            assert request(limited_audit, base, prefix + "/auditoria")[0] == 403
            local_php(f"""$db = Database::conectarServidor(); $db->exec("USE `{database}`");
                $stmt = $db->prepare("INSERT INTO plugin_auditoria_eventos
                    (fecha_utc, usuario_id, accion, entidad, cambios) VALUES (UTC_TIMESTAMP(), 1, 'entrada', 'sesion', '{{}}')");
                for ($i = 0; $i < 50; $i++) $stmt->execute();""")
            status, markup, _ = get("/auditoria")
            assert status == 200 and "Página 1 de 2" in markup and f"{prefix}/auditoria?pagina=2#contenido" in markup
            status, markup, _ = get("/auditoria?pagina=2")
            assert status == 200 and "Página 2 de 2" in markup and "cuotas" in markup
            assert get("/auditoria?pagina=invalida")[0] == 400
            model = app / "plugins/compras/Compra.php"
            compatible = model.read_text()
            model.write_text("<?php class Compra {}")
            assert get("/compras/guardar", purchase)[0] == 503
            assert get("/")[0] == 200
            model.write_text(compatible)
            local_php(f"""$db = Database::conectarServidor(); $db->exec("USE `{database}`");
                $db->exec("CREATE TRIGGER fallo_auditoria_http BEFORE INSERT ON plugin_auditoria_eventos
                    FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Fallo de prueba'");""")
            status, error, _ = get("/cuotas/actualizar", {"id_cuota": "1", "nombre_cuota": "Prueba", "importe": "9", "activo": "1"})
            assert status == 503 and "No se ha actualizado la cuota" in error
            assert local_php(f"""$db = Database::conectarServidor(); $db->exec("USE `{database}`");
                echo $db->query("SELECT importe FROM cuotas WHERE id_cuota = 1")->fetchColumn();""") == "5.00"
            status, markup, url = get("/logout")
            assert status == 200 and "auditoria_error=1" in url and "no se pudo registrar la salida" in markup
            assert get("/login", {"username": "admin-instalado", "password": password})[0] == 503
            local_php(f"""$db = Database::conectarServidor(); $db->exec("USE `{database}`");
                $db->exec("DROP TRIGGER fallo_auditoria_http");""")
            assert get("/login", {"username": "admin-instalado", "password": password})[0] == 200
            config.write_text(original_config)
            with tempfile.TemporaryDirectory(prefix="ccsm_backup_http_") as private_storage:
                config.write_text(original_config + "\ndefine('CCSM_BACKUP_DIR', "
                               + json.dumps(private_storage) + ");\n")
                pack = builder.build_backup_plugin(app.parent / "copias-seguridad.zip", 1780272000)
                with zipfile.ZipFile(pack) as archive:
                    for name in archive.namelist():
                        if name.startswith("plugins/copias_seguridad/") and not name.endswith("/"):
                            destination = app / name
                            destination.parent.mkdir(parents=True, exist_ok=True)
                            destination.write_bytes(archive.read(name))
                assert f'href="{prefix}/copias-seguridad"' in get("/")[1]
                assert '<option value="copias_seguridad">Copias de seguridad</option>' in get("/configuracion")[1]
                status, form, _ = get("/copias-seguridad")
                assert status == 200 and "AES-256" in form and "Detén todas las operaciones" in form
                token_copias = re.search(r'name="csrf" value="([^"]+)"', form)[1]
                assert get("/copias-seguridad/crear", {
                    "csrf": "incorrecto", "contrasena": "Clave-larga-prueba-123456",
                    "confirmacion": "Clave-larga-prueba-123456", "operaciones_detenidas": "1",
                })[0] == 403
                status, form, _ = get("/copias-seguridad/crear", {
                    "csrf": token_copias, "contrasena": "Clave-larga-prueba-123456",
                    "confirmacion": "Clave-larga-prueba-123456",
                })
                assert status == 200 and "Confirma que has detenido las operaciones" in form
                assert not list(pathlib.Path(private_storage).glob("ccsm-backup-*.zip"))
                status, form, _ = get("/copias-seguridad/crear", {
                    "csrf": token_copias, "contrasena": "Clave-larga-prueba-123456",
                    "confirmacion": "Clave-larga-prueba-123456", "operaciones_detenidas": "1",
                })
                assert status == 200 and "Copia cifrada creada correctamente" in form
                nombre_copia = re.search(r'(ccsm-backup-[0-9-]+-[a-f0-9]{16}\.zip)', form)[1]
                status, archivo_copia, _ = request_bytes(
                    client, base, prefix + "/copias-seguridad/descargar?archivo=" + urllib.parse.quote(nombre_copia)
                )
                assert status == 200 and archivo_copia.startswith(b"PK") and b"admin-instalado" not in archivo_copia
                copia_local = pathlib.Path(private_storage) / "descargada.zip"
                copia_local.write_bytes(archivo_copia)
                assert get("/copias-seguridad/descargar?archivo=../" + nombre_copia)[0] == 400
                visitante_copias = urllib.request.build_opener(
                    urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar())
                )
                assert request(visitante_copias, base, prefix + "/login",
                               {"username": "operador", "password": password})[0] == 200
                assert request(visitante_copias, base, prefix + "/copias-seguridad")[0] == 403
                assert get("/copias-seguridad/eliminar", {
                    "csrf": "incorrecto", "archivo": nombre_copia, "confirmar_eliminacion": "ELIMINAR",
                })[0] == 403
                status, form, _ = get("/copias-seguridad/eliminar", {
                    "csrf": token_copias, "archivo": nombre_copia, "confirmar_eliminacion": "no",
                })
                assert status == 200 and "Escribe ELIMINAR para confirmar" in form
                assert pathlib.Path(private_storage, nombre_copia).is_file()
                status, form, _ = get("/copias-seguridad/eliminar", {
                    "csrf": token_copias, "archivo": nombre_copia, "confirmar_eliminacion": "ELIMINAR",
                })
                assert status == 200 and "se ha eliminado" in form
                assert not list(pathlib.Path(private_storage).glob("ccsm-backup-*.zip"))
                config.write_text(original_config)
            assert "Proveedor ficticio" in get("/compras")[1]
            assert get("/dispensario/ticket?id=1")[0] == 404
            assert "/dispensario/ticket?id=" not in get("/dispensario")[1]
            assert 'name="imprimir_ticket_termico"' not in get("/configuracion")[1]
            assert get("/dispensario/factura?id=1")[0] == 404
            assert get("/informes")[0] == 404
            assert f'href="{prefix}/informes"' not in get("/")[1]
            assert "/dispensario/factura?id=" not in get("/dispensario")[1]
            assert 'name="generar_factura_pdf"' not in get("/configuracion")[1]
            assert get("/configuracion/guardar", {"generar_factura_pdf": "1", "margen_beneficio": "30"})[0] == 200
            assert local_php(f"""$db = Database::conectarServidor(); $db->exec("USE `{database}`");
                echo $db->query("SELECT valor FROM configuracion_sistema WHERE clave = 'imprimir_ticket_termico'")->fetchColumn();""") == "0"
            assert local_php(f"""$db = Database::conectarServidor(); $db->exec("USE `{database}`");
                echo $db->query("SELECT valor FROM configuracion_sistema WHERE clave = 'generar_factura_pdf'")->fetchColumn();""") == "0"
            pack = builder.build_ticket_plugin(app.parent / "tickets.zip", 1780272000)
            with zipfile.ZipFile(pack) as plugin_archive:
                for name in ("plugins/tickets/TicketController.php", "plugins/tickets/.htaccess"):
                    destination = app / name
                    destination.parent.mkdir(parents=True, exist_ok=True)
                    destination.write_bytes(plugin_archive.read(name))
            assert 'name="imprimir_ticket_termico"' in get("/configuracion")[1]
            assert "/dispensario/ticket?id=" not in get("/dispensario")[1]
            assert get("/configuracion/guardar", {"imprimir_ticket_termico": "1",
                                                   "generar_factura_pdf": "1", "margen_beneficio": "30"})[0] == 200
            assert "/dispensario/ticket?id=1" in get("/dispensario")[1]
            status, ticket, _ = get("/dispensario/ticket?id=1")
            assert status == 200 and "Socio Ficticio" in ticket and "Producto ficticio" in ticket and "window.print()" in ticket
            restricted = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
            assert request(restricted, base, prefix + "/login", {"username": "operador", "password": password})[0] == 200
            assert request(restricted, base, prefix + "/dispensario/ticket?id=1")[0] == 403
            plugin = app / "plugins/tickets/TicketController.php"
            ticket_code = plugin.read_bytes()
            plugin.unlink()
            assert get("/dispensario/ticket?id=1")[0] == 404
            legacy = app / "src/Controllers/TicketController.php"
            legacy.write_bytes(ticket_code)
            assert get("/dispensario/ticket?id=1")[0] == 200
            legacy.unlink()
            assert get("/dispensario/ticket?id=1")[0] == 404
            assert local_php(f"""$db = Database::conectarServidor(); $db->exec("USE `{database}`");
                echo $db->query("SELECT COUNT(*) FROM ventas WHERE id_venta = 1")->fetchColumn();""") == "1"
            invoice_pack = builder.build_invoice_plugin(app.parent / "facturas.zip", 1780272000)
            with zipfile.ZipFile(invoice_pack) as invoice_archive:
                for name in invoice_archive.namelist():
                    if name.startswith("plugins/facturas/") and not name.endswith("/"):
                        destination = app / name
                        destination.parent.mkdir(parents=True, exist_ok=True)
                        destination.write_bytes(invoice_archive.read(name))
            assert 'name="generar_factura_pdf"' in get("/configuracion")[1]
            assert "/dispensario/factura?id=" not in get("/dispensario")[1]
            assert get("/configuracion/guardar", {"generar_factura_pdf": "1", "margen_beneficio": "30"})[0] == 200
            assert "/dispensario/factura?id=1" in get("/dispensario")[1]
            with client.open(base + prefix + "/dispensario/factura?id=1") as response:
                assert response.status == 200 and response.read().startswith(b"%PDF-")
            assert request(restricted, base, prefix + "/dispensario/factura?id=1")[0] == 403
            library = app / "plugins/facturas/fpdf/fpdf.php"
            library_code = library.read_bytes()
            library.unlink()
            status, error, _ = get("/dispensario/factura?id=1")
            assert status == 503 and "plugin de facturas está incompleto" in error
            library.write_bytes(library_code)
            invoice = app / "plugins/facturas/FacturaController.php"
            invoice.unlink()
            assert get("/dispensario/factura?id=1")[0] == 404
            legacy_invoice = app / "src/Controllers/FacturaController.php"
            legacy_code = (ROOT / "plugins/facturas/FacturaController.php").read_bytes()
            legacy_code = legacy_code.replace(b"__DIR__ . '/fpdf/fpdf.php'",
                                              b"ROOT_PATH . '/core/fpdf/fpdf.php'")
            legacy_invoice.write_bytes(legacy_code)
            shutil.copytree(app / "plugins/facturas/fpdf", app / "core/fpdf")
            with client.open(base + prefix + "/dispensario/factura?id=1") as response:
                assert response.status == 200 and response.read().startswith(b"%PDF-")
            legacy_invoice.unlink()
            assert get("/dispensario/factura?id=1")[0] == 404
            reports_pack = builder.build_reports_plugin(app.parent / "informes.zip", 1780272000)
            with zipfile.ZipFile(reports_pack) as reports_archive:
                for name in reports_archive.namelist():
                    if name.startswith("plugins/informes/") and not name.endswith("/"):
                        destination = app / name
                        destination.parent.mkdir(parents=True, exist_ok=True)
                        destination.write_bytes(reports_archive.read(name))
            assert f'href="{prefix}/informes"' in get("/")[1]
            for kind in ("ventas", "compras", "productos", "socios"):
                status, markup, _ = get("/informes?tipo=" + kind)
                assert status == 200 and "Informes" in markup and "Fatal error" not in markup
                assert ("Proveedor ficticio" if kind == "compras" else "Producto ficticio" if kind != "socios" else "Socio Ficticio") in markup
            plugin_dir.rename(held_plugin)
            assert "Proveedor ficticio" in get("/informes?tipo=compras")[1]
            assert get("/compras")[0] == 404
            held_plugin.rename(plugin_dir)
            assert "Producto ficticio" in get("/informes?tipo=ventas")[1]
            assert get("/informes?desde=2026-02-30")[0] == 400
            assert "No hay operaciones" in get("/informes?tipo=ventas&desde=2000-01-01&hasta=2000-01-01")[1]
            assert request(restricted, base, prefix + "/informes")[0] == 403
            model = app / "plugins/informes/Informe.php"
            model_code = model.read_bytes()
            model.unlink()
            status, error, _ = get("/informes")
            assert status == 503 and "plugin de informes está incompleto" in error
            model.write_bytes(model_code)
            report_controller = app / "plugins/informes/InformeController.php"
            report_controller.unlink()
            assert get("/informes")[0] == 404
            assert f'href="{prefix}/informes"' not in get("/")[1]
            legacy_report = app / "src/Controllers/InformeController.php"
            legacy_report.write_text("<?php class InformeController { public function index() { echo 'Informe legado'; } }")
            assert "Informe legado" in get("/informes")[1]
            assert f'href="{prefix}/informes"' in get("/")[1]
            legacy_report.unlink()
            assert get("/informes")[0] == 404
            assert local_php(f"""$db = Database::conectarServidor(); $db->exec("USE `{database}`");
                echo $db->query("SELECT COUNT(*) FROM ventas WHERE id_venta = 1")->fetchColumn();""") == "1"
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
