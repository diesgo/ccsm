"""Verify that logout remains available if audit storage fails."""

import contextlib
import http.cookiejar
import pathlib
import socket
import subprocess
import time
import urllib.error
import urllib.request

ROOT = pathlib.Path(__file__).resolve().parents[1]


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


with contextlib.closing(socket.socket()) as sock:
    sock.bind(("127.0.0.1", 0))
    port = sock.getsockname()[1]
server = subprocess.Popen(
    ["php", "-S", f"127.0.0.1:{port}", str(ROOT / "tests/auditoria_http_router.php")],
    cwd=ROOT, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
)
try:
    cookies = http.cookiejar.CookieJar()
    opener = urllib.request.build_opener(NoRedirect, urllib.request.HTTPCookieProcessor(cookies))
    url = f"http://127.0.0.1:{port}"
    for attempt in range(50):
        try:
            response = opener.open(url + "/preparar", timeout=1)
            break
        except urllib.error.HTTPError as error:
            response = error
            break
        except urllib.error.URLError:
            if server.poll() is not None or attempt == 49:
                raise
            time.sleep(0.1)
    assert response.code == 200 and cookies
    try:
        response = opener.open(url + "/salida-prueba", timeout=5)
    except urllib.error.HTTPError as error:
        response = error
    assert response.code == 302, response.code
    assert not list(cookies), "La cookie de sesión no se eliminó"
    assert response.headers["Location"] == "/login?auditoria_error=1"
    with opener.open(url + response.headers["Location"], timeout=5) as page:
        body = page.read().decode("utf-8")
        assert page.status == 200
        assert "Se ha cerrado la sesión, pero no se pudo registrar la salida" in body
    print("OK: cierre de sesión y aviso ante fallo de auditoría.")
finally:
    server.terminate()
    server.wait(timeout=10)
