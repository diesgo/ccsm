"""Exercise purchase forms and persistence in a private demo database."""

import http.cookiejar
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


RAIZ = pathlib.Path(__file__).resolve().parents[1]
with socket.socket() as reserva:
    reserva.bind(("127.0.0.1", 0))
    puerto = reserva.getsockname()[1]
BASE = f"http://127.0.0.1:{puerto}"
cookies = http.cookiejar.CookieJar()
cliente = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cookies))


def pedir(ruta, datos=None, navegador=cliente):
    cuerpo = urllib.parse.urlencode(datos).encode() if datos is not None else None
    try:
        respuesta = navegador.open(BASE + ruta, cuerpo, timeout=30)
    except urllib.error.HTTPError as error:
        respuesta = error
    with respuesta:
        return respuesta.status, respuesta.read().decode(), respuesta.url


def php(codigo):
    return subprocess.check_output(
        ["php", "-r", """
        session_save_path('sessions_temp');
        session_id($argv[1]);
        session_start();
        require 'config/config.php';
        require 'config/database.php';
        """ + codigo, sid], cwd=RAIZ, text=True,
    )


def estado():
    return json.loads(php("""
        if (!Demo::activa()) throw new RuntimeException('Falta demo de prueba.');
        $db = Database::getConnection();
        echo json_encode([
            'productos' => $db->query('SELECT id_producto, dispensario, precio_compra, pvp FROM productos ORDER BY id_producto')->fetchAll(),
            'compras' => $db->query('SELECT * FROM compras ORDER BY id_compra')->fetchAll(),
            'albaranes' => $db->query('SELECT * FROM compras_albaranes ORDER BY id_albaran')->fetchAll(),
            'movimientos' => $db->query('SELECT * FROM movimientos_stock ORDER BY id_movimiento')->fetchAll()
        ]);
    """))


demo = False
with tempfile.TemporaryFile(mode="w+") as log:
    servidor = subprocess.Popen(
        ["php", "-S", f"127.0.0.1:{puerto}", str(RAIZ / "tests/http_router.php")],
        cwd=RAIZ, stdout=log, stderr=log,
    )
    try:
        for intento in range(50):
            if servidor.poll() is not None:
                raise RuntimeError("El servidor de prueba no pudo arrancar.")
            try:
                assert pedir("/login")[0] == 200
                break
            except urllib.error.URLError:
                time.sleep(0.1)
        else:
            raise RuntimeError("El servidor de prueba no responde.")
        anonimo = urllib.request.build_opener()
        assert pedir("/compras/crear", navegador=anonimo)[2].endswith("/login")
        assert pedir("/compras/guardar", {}, anonimo)[2].endswith("/login")
        sid = next(cookie.value for cookie in cookies if cookie.name == "PHPSESSID")
        php("Demo::iniciar();")
        demo = True
        codigo, html, _ = pedir("/compras/crear")
        assert codigo == 200 and "Estado actual:" in html
        csrf = re.search(r'name="csrf" value="([^"]+)"', html)[1]
        productos = json.loads(re.search(r"window.COMPRA_PRODUCTOS = (.+);", html)[1])
        unidad = next(p for p in productos if int(p["servicio_id"]) == 2)
        gramos = next(p for p in productos if int(p["servicio_id"]) == 1)
        proveedor = json.loads(php("""
            echo json_encode(Database::getConnection()->query('SELECT id_proveedor FROM proveedores LIMIT 1')->fetchColumn());
        """))
        antes = estado()
        datos = {"csrf": csrf, "proveedor_id": proveedor, "cantidad_lineas": "2", "subtotal": "0", "total": "0"}
        for indice, (producto, cantidad) in enumerate([(unidad, "2"), (gramos, "1.25")]):
            datos.update({
                f"lineas[{indice}][producto_id]": producto["id_producto"],
                f"lineas[{indice}][pcm]": "2.50",
                f"lineas[{indice}][unidades]": cantidad,
                f"lineas[{indice}][iva]": "21",
                f"lineas[{indice}][pvp_nuevo]": "",
            })
        codigo, html, _ = pedir("/compras/guardar", datos | {"csrf": "incorrecto"})
        assert codigo == 403 and "solicitud ha caducado" in html
        assert estado() == antes
        codigo, html, _ = pedir("/compras/guardar", datos | {"proveedor_id": "999999"})
        assert codigo == 400 and "proveedor seleccionado ya no existe" in html
        conservadas = json.loads(re.search(r"window.COMPRA_LINEAS = (.+);", html)[1])
        assert len(conservadas) == 2 and conservadas[1]["unidades"] == "1.25"
        assert estado() == antes
        codigo, html, _ = pedir("/compras/guardar", datos | {"cantidad_lineas": "3"})
        assert codigo == 400 and "No se han recibido todos los artículos" in html
        assert estado() == antes
        codigo, html, url = pedir("/compras/guardar", datos)
        assert codigo == 200 and url.endswith("/compras")
        assert html.count('class="card mb-3 compra-agrupada"') == 1
        assert "9,84 €" in html and "2 artículo(s)" in html
        despues = estado()
        assert len(despues["albaranes"]) == 1 and len(despues["compras"]) == 2
        assert len(despues["movimientos"]) == 2
        assert {float(c["total"]) for c in despues["compras"]} == {6.05, 3.79}
        for producto in [unidad, gramos]:
            actual = next(p for p in despues["productos"] if p["id_producto"] == producto["id_producto"])
            assert float(actual["pvp"]) == float(producto["pvp"])
        # An account with view-only purchasing access may read history, not create.
        php("""
            $db = Database::getConnection();
            $db->exec("INSERT INTO users (nombre, email, username, password, perfil_id, activo)
                VALUES ('Consulta', 'consulta@example.invalid', 'consulta', 'no-login', 2, 1)");
            $id = (int) $db->lastInsertId();
            $stmt = $db->prepare("INSERT INTO user_permission_overrides (user_id, permission_key, allowed)
                VALUES (?, 'ver_compras', 1)");
            $stmt->execute([$id]);
            $_SESSION['user_id'] = $id;
            $_SESSION['perfil_id'] = 2;
        """)
        codigo, html, _ = pedir("/compras")
        assert codigo == 200 and "Registrar compra" not in html
        assert pedir("/compras/crear")[0] == 403
        assert pedir("/compras/guardar", datos)[0] == 403
        assert estado() == despues
        print("OK: HTTP, autenticación, permisos, CSRF, formularios tras errores y persistencia multilínea.")
    except Exception:
        log.seek(0)
        print(log.read()[-6000:])
        raise
    finally:
        try:
            if demo:
                php("Demo::terminar();")
        finally:
            servidor.terminate()
            servidor.wait(timeout=10)
