"""Build the standalone edition from an explicit runtime allowlist (stdlib only)."""

import argparse
import datetime
import hashlib
import html
import json
import os
import pathlib
import re
import struct
import subprocess
import tempfile
import zipfile
import zlib


ROOT = pathlib.Path(__file__).resolve().parents[1]
LANGUAGE_PACKS = {
    "en": "English",
    "ca": "Català",
    "de": "Deutsch",
    "nl": "Nederlands",
}
FILES = (
    ".htaccess", "index.php", "install.php", "schema_produccion.sql",
    "config/database.php", "logs/.htaccess", "public/.htaccess",
    "public/index.php", "public/install.php",
    "public/css/bootstrap.min.css", "public/css/bootstrap-icons.css",
    "public/css/dispensario-tpv.css", "public/css/instalador.css",
    "public/css/fonts/bootstrap-icons.woff", "public/css/fonts/bootstrap-icons.woff2",
    "public/js/bootstrap.bundle.min.js", "public/js/chart.js",
    "public/js/compras.js", "public/js/dispensario-tpv.js", "public/js/instalador.js",
)
EXCLUDED = {
    "src/Controllers/ContactoController.php", "src/Controllers/DemoController.php",
    "src/Controllers/SitioController.php", "src/Controllers/InformeDemoController.php",
    "src/Models/Contacto.php", "src/Views/auth/demo-salir.php",
    "src/Views/auth/demo.php",
    "src/Views/informes/demo.php", "src/Views/auth/login.php",
}
DIRECTORIES = (
    "config/", "logs/", "sessions_temp/", "public/uploads/",
    "public/uploads/socios/", "public/uploads/productos/",
)
DENY = b"""<IfModule mod_authz_core.c>
Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
Order deny,allow
Deny from all
</IfModule>
"""


def read_source(relative):
    path = ROOT / relative
    if path.is_symlink() or not path.is_file():
        raise RuntimeError(f"Missing or unsafe source file: {relative}")
    return path.read_bytes()


def placeholder():
    def chunk(kind, data):
        return struct.pack("!I", len(data)) + kind + data + struct.pack(
            "!I", zlib.crc32(kind + data) & 0xFFFFFFFF
        )
    rows = bytearray()
    for y in range(160):
        rows.append(0)
        for x in range(160):
            circle = (x - 80) ** 2 + (y - 80) ** 2 < 42 ** 2
            rows.extend((125, 157, 115) if circle else (237, 243, 231))
    return b"\x89PNG\r\n\x1a\n" + chunk(
        b"IHDR", struct.pack("!2I5B", 160, 160, 8, 2, 0, 0, 0)
    ) + chunk(b"IDAT", zlib.compress(bytes(rows))) + chunk(b"IEND", b"")


def inline(text):
    escaped = html.escape(text)
    escaped = re.sub(r"`([^`]+)`", r"<code>\1</code>", escaped)
    escaped = re.sub(r"\*\*([^*]+)\*\*", r"<strong>\1</strong>", escaped)

    def link(match):
        label, target = match.groups()
        if not re.match(r"^(?:https?://|[A-Za-z0-9_./-]+$)", target):
            raise ValueError(f"Unsupported documentation link: {target}")
        if target.endswith(".md"):
            target = target[:-3] + ".html"
        return f'<a href="{target}">{label}</a>'

    return re.sub(r"\[([^\]]+)\]\(([^)]+)\)", link, escaped)


def render_document(markdown, name):
    """Render the limited Markdown syntax used by the bundled guides."""
    parts, paragraph, items, code = [], [], None, None

    def flush():
        nonlocal items
        if paragraph:
            parts.append("<p>" + inline(" ".join(paragraph)) + "</p>")
            paragraph.clear()
        if items:
            parts.append(f"</{items}>")
            items = None

    for line in markdown.splitlines():
        if line.startswith("```"):
            flush()
            if code is None:
                code = []
            else:
                parts.append("<pre><code>" + html.escape("\n".join(code)) + "</code></pre>")
                code = None
        elif code is not None:
            code.append(line)
        elif not line.strip():
            flush()
        elif re.match(r"^#{1,3} ", line):
            flush()
            heading, text = line.split(" ", 1)
            parts.append(f"<h{len(heading)}>{inline(text)}</h{len(heading)}>")
        elif re.match(r"^(?:- |\d+\. )", line):
            if paragraph:
                flush()
            kind = "ul" if line.startswith("- ") else "ol"
            if items != kind:
                flush()
                parts.append(f"<{kind}>")
                items = kind
            parts.append("<li>" + inline(re.sub(r"^(?:- |\d+\. )", "", line)) + "</li>")
        else:
            if items and not line.startswith("  "):
                flush()
            if items:
                parts[-1] = parts[-1][:-5] + " " + inline(line.strip()) + "</li>"
            else:
                paragraph.append(line)
    flush()
    if code is not None:
        raise ValueError(f"Unclosed code block in {name}")
    home = "../LEEME.html" if name.startswith("docs/") else "docs/MANUAL.html"
    return (f"""<!doctype html><html lang="es"><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{html.escape(name)} — GreenPower CCSM</title>
<style>body{{max-width:900px;margin:40px auto;padding:0 24px;color:#18382d;
font:16px/1.7 system-ui,sans-serif;background:#fafbf6}}h1,h2,h3{{line-height:1.25}}
h2{{border-top:1px solid #dce5db;padding-top:24px;margin-top:38px}}
a{{color:#255b43}}code{{font-size:.9em;background:#edf3e5;padding:2px 4px}}
pre{{overflow:auto;background:#edf3e5;padding:18px}}nav{{font-size:13px}}
@media print{{nav{{display:none}}body{{margin:0;max-width:none;background:white}}
pre{{white-space:pre-wrap}}h2,h3{{break-after:avoid}}}}</style>
<nav><a href="{home}">Documentación CCSM</a> · Puedes imprimir esta guía o guardarla como PDF.</nav>
<main>""" + "\n".join(parts) + "</main></html>\n").encode()


def payload(epoch):
    entries = {name: read_source(name) for name in FILES}
    optional_catalogs = {f"core/idiomas/{language}.php" for language in LANGUAGE_PACKS}
    for directory in ("core", "src"):
        for path in sorted((ROOT / directory).rglob("*")):
            name = path.relative_to(ROOT).as_posix()
            if name in EXCLUDED or name in optional_catalogs or name.startswith(("src/Views/contacto/", "src/Views/sitio/", "core/fpdf/makefont/")):
                continue
            if path.is_file():
                if path.suffix not in {".php", ".json", ".css"}:
                    raise RuntimeError(f"Unexpected runtime file: {name}")
                entries[name] = read_source(name)
    entries["src/Views/auth/login.php"] = read_source("src/Views/auth/login-simple.php")
    entries["config/distribution.php"] = b"<?php\n// Standalone application edition. Keep this marker.\n"
    for directory in ("config", "core", "src", "sessions_temp"):
        entries[directory + "/.htaccess"] = DENY
    entries["public/uploads/.htaccess"] = b"""Options -Indexes
<FilesMatch "(?i)\\.(php[0-9]*|phtml|phar|cgi|pl|py|sh)(\\.|$)">
""" + DENY + b"</FilesMatch>\n"
    image = placeholder()
    for category in ("socios", "productos"):
        entries[f"public/uploads/{category}/default.png"] = image
    for name in ("LEEME.md", "docs/INSTALACION.md", "docs/MANUAL.md",
                 "docs/MANTENIMIENTO.md", "docs/TERCEROS.md"):
        entries[name] = read_source("distribution/" + name)
        entries[name[:-3] + ".html"] = render_document(entries[name].decode(), name)
    digest = hashlib.sha256()
    for name, data in sorted(entries.items()):
        digest.update(name.encode() + b"\0" + data)
    commit = subprocess.check_output(
        ["git", "rev-parse", "HEAD"], cwd=ROOT, text=True
    ).strip()
    dirty = bool(subprocess.check_output(
        ["git", "status", "--porcelain", "--untracked-files=normal"], cwd=ROOT
    ))
    entries["VERSION.json"] = (json.dumps({
        "application": "GreenPower CCSM", "edition": "standalone",
        "base_commit": commit, "includes_uncommitted_changes": dirty,
        "payload_sha256": digest.hexdigest(),
        "built_at": datetime.datetime.fromtimestamp(epoch, datetime.timezone.utc).isoformat(),
    }, ensure_ascii=False, indent=2) + "\n").encode()
    entries["MANIFEST.sha256"] = "".join(
        f"{hashlib.sha256(data).hexdigest()}  {name}\n"
        for name, data in sorted(entries.items())
    ).encode()
    return entries


def write_archive(output, entries, epoch, directories=()):
    output = pathlib.Path(output).resolve()
    if output.suffix.lower() != ".zip":
        raise ValueError("The output must end in .zip")
    if output.is_relative_to(ROOT):
        raise ValueError("Write the distribution outside the source/hosting directory.")
    stamp = datetime.datetime.fromtimestamp(epoch, datetime.timezone.utc)
    if not 1980 <= stamp.year <= 2107:
        raise ValueError("ZIP timestamps require a year between 1980 and 2107")
    timestamp = stamp.timetuple()[:6]
    temporary = None
    try:
        output.parent.mkdir(parents=True, exist_ok=True)
        with tempfile.NamedTemporaryFile(dir=output.parent, suffix=".zip", delete=False) as file:
            temporary = pathlib.Path(file.name)
        with zipfile.ZipFile(temporary, "w", compression=zipfile.ZIP_DEFLATED, compresslevel=9) as archive:
            for name in sorted(set(directories) | set(entries)):
                info = zipfile.ZipInfo(name, timestamp)
                info.create_system = 3
                info.external_attr = (0o40755 if name.endswith("/") else 0o100644) << 16
                info.compress_type = zipfile.ZIP_DEFLATED
                archive.writestr(info, entries.get(name, b""))
        os.replace(temporary, output)
        os.chmod(output, 0o644)
    finally:
        if temporary and temporary.exists():
            temporary.unlink()
    checksum = hashlib.sha256(output.read_bytes()).hexdigest()
    checksum_path = output.with_suffix(".zip.sha256")
    checksum_path.write_text(
        f"{checksum}  {output.name}\n", encoding="utf-8"
    )
    os.chmod(checksum_path, 0o644)
    return output


def build(output, epoch):
    return write_archive(output, payload(epoch), epoch, DIRECTORIES)


def build_language_pack(language, output, epoch):
    if language not in LANGUAGE_PACKS:
        raise ValueError(f"Unsupported language pack: {language}")
    catalog = f"core/idiomas/{language}.php"
    readme = (
        f"GreenPower CCSM language pack: {LANGUAGE_PACKS[language]}\n\n"
        "Install:\n"
        "1. Back up the installed application.\n"
        "2. Extract this archive on your computer.\n"
        f"3. Upload {catalog} to the same path in the application using FTP/SFTP.\n"
        "4. Reload the application; the language will appear in the selector.\n\n"
        "Do not overwrite other application files. The language catalog is served\n"
        "from the protected core directory and must keep this exact path.\n"
    ).encode()
    entries = {
        catalog: read_source(catalog),
        "README.txt": readme,
    }
    entries["MANIFEST.sha256"] = "".join(
        f"{hashlib.sha256(data).hexdigest()}  {name}\n"
        for name, data in sorted(entries.items())
    ).encode()
    return write_archive(
        output, entries, epoch, ("core/", "core/idiomas/")
    )


def build_ticket_plugin(output, epoch):
    files = ("plugins/tickets/TicketController.php", "plugins/tickets/.htaccess")
    entries = {name: read_source(name) for name in files}
    entries["LEEME.txt"] = (
        "GreenPower CCSM: plugin de tickets\n\n"
        "Para la versión de CCSM que admite este plugin. Haz una copia de seguridad.\n"
        "Extrae el ZIP en tu ordenador y sube por FTP/SFTP la carpeta plugins/tickets\n"
        "con todos sus archivos, incluido .htaccess, a la raíz de la aplicación.\n"
        "No sustituye configuración, permisos, ventas ni datos de socios.\n"
        "La suma SHA-256 detecta cambios, pero no acredita la procedencia.\n"
    ).encode()
    entries["MANIFEST.sha256"] = "".join(
        f"{hashlib.sha256(data).hexdigest()}  {name}\n"
        for name, data in sorted(entries.items())
    ).encode()
    return write_archive(output, entries, epoch, ("plugins/", "plugins/tickets/"))


def build_invoice_plugin(output, epoch):
    files = [
        "plugins/facturas/FacturaController.php", "plugins/facturas/.htaccess",
        "plugins/facturas/fpdf/fpdf.php", "plugins/facturas/fpdf/fpdf.css",
    ]
    fonts = ROOT / "plugins/facturas/fpdf/font"
    files.extend(path.relative_to(ROOT).as_posix() for path in sorted(fonts.glob("*.json")))
    if "plugins/facturas/fpdf/font/helvetica.json" not in files:
        raise RuntimeError("Missing FPDF fonts")
    entries = {name: read_source(name) for name in files}
    entries["LEEME.txt"] = (
        "GreenPower CCSM: plugin de facturas\n\n"
        "Para la versión de CCSM que admite este plugin. Haz una copia de seguridad.\n"
        "Extrae el ZIP en tu ordenador y sube por FTP/SFTP la carpeta plugins/facturas\n"
        "con todos sus archivos, incluido .htaccess, a la raíz de la aplicación.\n"
        "Necesita PHP con la extensión mbstring. No modifica datos ni configuración.\n"
        "Incluye FPDF 1.9 de Olivier Plathey: https://www.fpdf.org/en/FAQ.php#q1\n"
        "La suma SHA-256 detecta cambios, pero no acredita la procedencia.\n"
    ).encode()
    entries["MANIFEST.sha256"] = "".join(
        f"{hashlib.sha256(data).hexdigest()}  {name}\n"
        for name, data in sorted(entries.items())
    ).encode()
    return write_archive(output, entries, epoch, (
        "plugins/", "plugins/facturas/", "plugins/facturas/fpdf/",
        "plugins/facturas/fpdf/font/",
    ))


def build_reports_plugin(output, epoch):
    files = (
        "plugins/informes/InformeController.php", "plugins/informes/Informe.php",
        "plugins/informes/index.php", "plugins/informes/.htaccess",
    )
    entries = {name: read_source(name) for name in files}
    entries["LEEME.txt"] = (
        "GreenPower CCSM: plugin de informes\n\n"
        "Para la versión de CCSM que admite este plugin. Haz una copia de seguridad.\n"
        "Extrae el ZIP en tu ordenador y sube por FTP/SFTP la carpeta plugins/informes\n"
        "con todos sus archivos, incluido .htaccess, a la raíz de la aplicación.\n"
        "No sustituye configuración, permisos, ventas, compras ni datos de socios.\n"
        "La suma SHA-256 detecta cambios, pero no acredita la procedencia.\n"
    ).encode()
    entries["MANIFEST.sha256"] = "".join(
        f"{hashlib.sha256(data).hexdigest()}  {name}\n"
        for name, data in sorted(entries.items())
    ).encode()
    return write_archive(output, entries, epoch, ("plugins/", "plugins/informes/"))


def build_purchases_plugin(output, epoch):
    files = (
        "plugins/compras/.htaccess", "plugins/compras/CompraController.php",
        "plugins/compras/ProveedorController.php", "plugins/compras/Compra.php",
        "plugins/compras/Proveedor.php", "plugins/compras/vistas/compras/index.php",
        "plugins/compras/vistas/compras/crear.php", "plugins/compras/vistas/proveedores/index.php",
        "plugins/compras/vistas/proveedores/edit.php",
    )
    entries = {name: read_source(name) for name in files}
    entries["LEEME.txt"] = (
        "GreenPower CCSM: plugin de compras y proveedores\n\n"
        "Para la versión de CCSM que admite este plugin. Haz una copia de seguridad.\n"
        "Extrae el ZIP en tu ordenador y sube por FTP/SFTP la carpeta plugins/compras\n"
        "con todos sus archivos, incluido .htaccess, a la raíz de la aplicación.\n"
        "No sustituye ni elimina datos de compras, proveedores o inventario.\n"
        "El catálogo publica el ZIP, su suma SHA-256 y su firma Ed25519. La suma\n"
        "detecta cambios, pero solo la firma acredita que el paquete es oficial.\n"
    ).encode()
    entries["MANIFEST.sha256"] = "".join(
        f"{hashlib.sha256(data).hexdigest()}  {name}\n"
        for name, data in sorted(entries.items())
    ).encode()
    return write_archive(output, entries, epoch, (
        "plugins/", "plugins/compras/", "plugins/compras/vistas/",
        "plugins/compras/vistas/compras/", "plugins/compras/vistas/proveedores/",
    ))


def build_alert_plugin(output, epoch, name):
    models = {
        "alertas_cuotas": "AlertasCuotas",
        "control_inventario": "ControlInventario",
    }
    model = models[name]
    directory = f"plugins/{name}/"
    files = (".htaccess", f"{model}Controller.php", f"{model}.php", "index.php", "migracion.sql")
    entries = {directory + file: read_source(directory + file) for file in files}
    entries["LEEME.txt"] = (
        f"GreenPower CCSM: plugin {name}\n\n"
        "Requiere una versión de CCSM compatible. Haz una copia de seguridad.\n"
        f"Sube la carpeta {directory} completa, incluido .htaccess.\n"
        "Aplica migracion.sql a la base de datos de CCSM antes de usar el plugin.\n"
        "Consulta la guía de mantenimiento; al retirar el plugin conserva sus datos.\n"
        "La suma SHA-256 detecta cambios, pero no acredita la procedencia.\n"
    ).encode()
    entries["MANIFEST.sha256"] = "".join(
        f"{hashlib.sha256(data).hexdigest()}  {path}\n"
        for path, data in sorted(entries.items())
    ).encode()
    return write_archive(output, entries, epoch, ("plugins/", directory))


def build_audit_plugin(output, epoch):
    directory = "plugins/auditoria/"
    files = (".htaccess", "AuditoriaController.php", "index.php", "migracion.sql")
    entries = {directory + file: read_source(directory + file) for file in files}
    entries["LEEME.txt"] = (
        "GreenPower CCSM: plugin de auditoría de actividad\n\n"
        "Requiere una base compatible y versiones compatibles de los plugins instalados.\n"
        "Haz una copia de seguridad antes de instalar o actualizar.\n"
        "Sube esta carpeta completa y aplica migracion.sql a la base de datos.\n"
        "Sigue la guía de mantenimiento de la base para activar la auditoría.\n"
        "La suma SHA-256 detecta cambios, pero no acredita la procedencia.\n"
    ).encode()
    entries["MANIFEST.sha256"] = "".join(
        f"{hashlib.sha256(data).hexdigest()}  {path}\n"
        for path, data in sorted(entries.items())
    ).encode()
    return write_archive(output, entries, epoch, ("plugins/", directory))


def build_backup_plugin(output, epoch):
    directory = "plugins/copias_seguridad/"
    files = (".htaccess", "CopiasSeguridadController.php", "CopiasSeguridad.php", "index.php")
    entries = {directory + file: read_source(directory + file) for file in files}
    entries["LEEME.txt"] = (
        "GreenPower CCSM: plugin de copias de seguridad\n\n"
        "Requiere una versión compatible, PHP ZipArchive con AES-256 y una carpeta\n"
        "privada con espacio y permisos de escritura fuera del directorio público.\n"
        "Haz una copia solo después de detener las operaciones de la aplicación.\n"
        "El ZIP contiene el volcado de la base de datos, config/, public/uploads/ y\n"
        "VERSION.json. El contenido se cifra; los nombres internos no. La contraseña\n"
        "no se almacena. No existe restauración desde la aplicación.\n"
    ).encode()
    entries["MANIFEST.sha256"] = "".join(
        f"{hashlib.sha256(data).hexdigest()}  {path}\n"
        for path, data in sorted(entries.items())
    ).encode()
    return write_archive(output, entries, epoch, ("plugins/", directory))


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--output", required=True, type=pathlib.Path)
    parser.add_argument("--epoch", type=int, default=int(os.environ.get(
        "SOURCE_DATE_EPOCH", datetime.datetime.now(datetime.timezone.utc).timestamp()
    )), help="Fixed build timestamp for reproducible ZIPs")
    args = parser.parse_args()
    print(build(args.output, args.epoch))
    for language in LANGUAGE_PACKS:
        output = args.output.with_name(f"{args.output.stem}-{language}.zip")
        print(build_language_pack(language, output, args.epoch))
    print(build_ticket_plugin(args.output.with_name(f"{args.output.stem}-plugin-tickets.zip"), args.epoch))
    print(build_invoice_plugin(args.output.with_name(f"{args.output.stem}-plugin-facturas.zip"), args.epoch))
    print(build_reports_plugin(args.output.with_name(f"{args.output.stem}-plugin-informes.zip"), args.epoch))
    print(build_purchases_plugin(args.output.with_name(f"{args.output.stem}-plugin-compras.zip"), args.epoch))
    for plugin in ("alertas_cuotas", "control_inventario"):
        print(build_alert_plugin(args.output.with_name(f"{args.output.stem}-plugin-{plugin}.zip"), args.epoch, plugin))
    print(build_audit_plugin(args.output.with_name(f"{args.output.stem}-plugin-auditoria.zip"), args.epoch))
    print(build_backup_plugin(args.output.with_name(f"{args.output.stem}-plugin-copias_seguridad.zip"), args.epoch))
