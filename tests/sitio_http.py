"""Comprobar las rutas públicas sin crear cuentas ni sesiones demo."""

import http.cookiejar
import re
import sys
import urllib.error
import urllib.parse
import urllib.request


base = sys.argv[1].rstrip("/")
client = urllib.request.build_opener(
    urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar())
)


def request(path, values=None):
    body = urllib.parse.urlencode(values).encode() if values is not None else None
    try:
        response = client.open(base + path, body, timeout=15)
    except urllib.error.HTTPError as error:
        response = error
    with response:
        return response.status, response.read().decode("utf-8"), response.url


status, home, url = request("/")
assert status == 200 and url.endswith("/inicio")
assert "<title>Inicio - GreenPower CCSM</title>" in home
assert "Menos papeleo. Más club." in home and "Así se ve un día en el mostrador." in home
assert "Descarga el paquete" not in home
assert all(f'href="{path}"' in home for path in ("/demo", "/descargar", "/login", "#funciones"))
assert 'name="username"' not in home and 'name="demo_nombre"' not in home
for image in ("administracion-demo.webp", "dispensario-demo.webp"):
    assert f'/css/sitio/{image}' in home
    with client.open(base + f"/css/sitio/{image}", timeout=15) as response:
        contents = response.read()
        assert response.status == 200 and contents[:4] == b"RIFF" and contents[8:12] == b"WEBP"

status, login, _ = request("/login")
assert status == 200 and 'name="username"' in login
assert 'name="demo_nombre"' not in login and "GreenPower-CCSM-en.zip" not in login

status, downloads, _ = request("/descargar")
assert status == 200
assert "no incluyen la aplicación" in downloads
for language in ("en", "ca", "de", "nl"):
    assert f"GreenPower-CCSM-{language}.zip" in downloads
for plugin in ("tickets", "facturas", "informes", "compras", "alertas_cuotas",
               "control_inventario", "auditoria", "copias_seguridad"):
    path = f"/descargas/plugins/GreenPower-CCSM-plugin-{plugin}.zip"
    for suffix in ("", ".sha256", ".sig"):
        assert f'href="{path}{suffix}"' in downloads

status, demo, _ = request("/demo")
assert status == 200 and 'name="demo_nombre"' in demo and 'name="username"' not in demo
assert "No conservamos el contenido de tus pruebas" in demo
token = re.search(r'name="csrf" value="([^"]+)"', demo)[1]
status, error, _ = request("/demo/entrar", {
    "csrf": token, "demo_nombre": "Ejemplo <ficticio>", "demo_email": "incorrecto",
    "demo_aviso": "1",
})
assert status == 400 and "alert-danger" in error
assert "Ejemplo &lt;ficticio&gt;" in error and "incorrecto" in error
assert 'name="demo_nombre"' in error and 'name="username"' not in error
assert re.search(r'id="demo-email"[^>]*aria-invalid="true" aria-describedby="demo-error"', error)
assert re.search(r'id="demo-aviso"[^>]* checked', error)
assert not re.search(r'id="demo-nombre"[^>]*aria-invalid=', error)
status, error, _ = request("/demo/entrar", {
    "csrf": token, "demo_nombre": "Ejemplo", "demo_email": "ejemplo@example.com",
})
assert status == 400
assert re.search(r'id="demo-aviso"[^>]*aria-invalid="true" aria-describedby="demo-error"', error)
status, error, _ = request("/demo/entrar", {
    "csrf": "invalido", "demo_nombre": "Ejemplo", "demo_email": "ejemplo@example.com",
})
assert status == 400 and 'id="demo-error"' in error and 'aria-invalid=' not in error
print("OK: portada, acceso, descargas y validación de demo independientes.")
