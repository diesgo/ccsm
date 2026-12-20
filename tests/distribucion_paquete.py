"""Audit the actual standalone ZIP, its documentation and reproducibility."""

import hashlib
import importlib.util
import pathlib
import stat
import tempfile
import unittest
import zipfile

ROOT = pathlib.Path(__file__).resolve().parents[1]
spec = importlib.util.spec_from_file_location("empaquetar", ROOT / "bin/empaquetar.py")
builder = importlib.util.module_from_spec(spec)
spec.loader.exec_module(builder)


class PackageTests(unittest.TestCase):
    def test_clean_payload_and_manifest(self):
        with tempfile.TemporaryDirectory(prefix="ccsm_zip_test_") as temporary:
            target = builder.build(pathlib.Path(temporary) / "app.zip", 1780272000)
            self.assertEqual(stat.S_IMODE(target.stat().st_mode), 0o644)
            self.assertEqual(stat.S_IMODE(target.with_suffix(".zip.sha256").stat().st_mode), 0o644)
            with zipfile.ZipFile(target) as archive:
                self.assertIsNone(archive.testzip())
                names = archive.namelist()
                for name in names:
                    self.assertFalse(name.startswith(("/", "../")))
                    self.assertNotIn("..", pathlib.PurePosixPath(name).parts)
                    self.assertFalse(any(part in {
                        ".git", ".vscode", "tests", "bin", "demo_datos.sql",
                        "config.php", "config.local.php", "installed.lock",
                    } for part in pathlib.PurePosixPath(name).parts), name)
                self.assertEqual({n for n in names if n.endswith(".sql")}, {"schema_produccion.sql"})
                self.assertEqual(
                    {n for n in names if n.startswith("public/uploads/") and not n.endswith("/")},
                    {"public/uploads/.htaccess", "public/uploads/socios/default.png",
                     "public/uploads/productos/default.png"},
                )
                self.assertIn("config/distribution.php", names)
                self.assertIn("core/idiomas/es.php", names)
                for language in builder.LANGUAGE_PACKS:
                    self.assertNotIn(f"core/idiomas/{language}.php", names)
                self.assertNotIn("src/Controllers/ContactoController.php", names)
                self.assertNotIn("src/Controllers/DemoController.php", names)
                self.assertNotIn("src/Controllers/SitioController.php", names)
                self.assertNotIn("src/Controllers/TicketController.php", names)
                self.assertFalse(any(name.startswith("plugins/tickets/") for name in names))
                self.assertNotIn("src/Controllers/FacturaController.php", names)
                self.assertFalse(any(name.startswith(("plugins/facturas/", "core/fpdf/")) for name in names))
                self.assertNotIn("src/Controllers/InformeController.php", names)
                self.assertNotIn("src/Controllers/InformeDemoController.php", names)
                self.assertNotIn("src/Models/Informe.php", names)
                self.assertNotIn("src/Views/informes/index.php", names)
                self.assertFalse(any(name.startswith("plugins/informes/") for name in names))
                self.assertNotIn("src/Controllers/CompraController.php", names)
                self.assertNotIn("src/Controllers/ProveedorController.php", names)
                self.assertFalse(any(name.startswith("plugins/compras/") for name in names))
                self.assertFalse(any(name.startswith(("plugins/alertas_cuotas/", "plugins/control_inventario/")) for name in names))
                self.assertFalse(any(name.startswith("plugins/auditoria/") for name in names))
                self.assertIn("core/Auditoria.php", names)
                self.assertIn("core/PluginAlertas.php", names)
                self.assertNotIn("src/Views/auth/demo.php", names)
                self.assertFalse(any(name.startswith("src/Views/sitio/") for name in names))
                self.assertFalse(any(name.startswith("public/css/sitio/") for name in names))
                self.assertNotIn("public/js/demo-actividad.js", names)
                self.assertNotIn("demo/entrar", archive.read("src/Views/auth/login.php").decode())
                manifest = archive.read("MANIFEST.sha256").decode().splitlines()
                covered = set()
                for line in manifest:
                    digest, name = line.split("  ", 1)
                    self.assertEqual(hashlib.sha256(archive.read(name)).hexdigest(), digest, name)
                    covered.add(name)
                self.assertEqual(covered, {n for n in names if not n.endswith("/")} - {"MANIFEST.sha256"})
                for name in covered:
                    if name.endswith(".html"):
                        self.assertNotIn('href="MANTENIMIENTO.md"', archive.read(name).decode())
                checksum = target.with_suffix(".zip.sha256").read_text().split()[0]
                self.assertEqual(checksum, hashlib.sha256(target.read_bytes()).hexdigest())
                second = builder.build(pathlib.Path(temporary) / "app2.zip", 1780272000)
                self.assertEqual(target.read_bytes(), second.read_bytes())

    def test_optional_ticket_plugin(self):
        with tempfile.TemporaryDirectory(prefix="ccsm_ticket_test_") as temporary:
            directory = pathlib.Path(temporary)
            target = builder.build_ticket_plugin(directory / "ticket.zip", 1780272000)
            with zipfile.ZipFile(target) as archive:
                self.assertIsNone(archive.testzip())
                names = {name for name in archive.namelist() if not name.endswith("/")}
                self.assertEqual(names, {
                    "plugins/tickets/TicketController.php", "plugins/tickets/.htaccess",
                    "LEEME.txt", "MANIFEST.sha256",
                })
                for line in archive.read("MANIFEST.sha256").decode().splitlines():
                    digest, name = line.split("  ", 1)
                    self.assertEqual(hashlib.sha256(archive.read(name)).hexdigest(), digest)
                self.assertEqual(
                    archive.read("plugins/tickets/TicketController.php"),
                    (ROOT / "plugins/tickets/TicketController.php").read_bytes(),
                )
            again = builder.build_ticket_plugin(directory / "again.zip", 1780272000)
            self.assertEqual(target.read_bytes(), again.read_bytes())

    def test_optional_alert_plugins(self):
        with tempfile.TemporaryDirectory(prefix="ccsm_alert_plugins_") as temporary:
            directory = pathlib.Path(temporary)
            for name, model in {
                "alertas_cuotas": "AlertasCuotas",
                "control_inventario": "ControlInventario",
            }.items():
                with self.subTest(plugin=name):
                    target = builder.build_alert_plugin(directory / f"{name}.zip", 1780272000, name)
                    with zipfile.ZipFile(target) as archive:
                        self.assertIsNone(archive.testzip())
                        self.assertEqual(
                            {item for item in archive.namelist() if not item.endswith("/")},
                            {"LEEME.txt", "MANIFEST.sha256"} | {
                                f"plugins/{name}/{file}" for file in (
                                    ".htaccess", f"{model}Controller.php", f"{model}.php",
                                    "index.php", "migracion.sql",
                                )
                            },
                        )
                        for line in archive.read("MANIFEST.sha256").decode().splitlines():
                            digest, path = line.split("  ", 1)
                            self.assertEqual(hashlib.sha256(archive.read(path)).hexdigest(), digest)
                    again = builder.build_alert_plugin(directory / f"{name}-again.zip", 1780272000, name)
                    self.assertEqual(target.read_bytes(), again.read_bytes())

    def test_optional_audit_plugin(self):
        with tempfile.TemporaryDirectory(prefix="ccsm_audit_plugin_") as temporary:
            directory = pathlib.Path(temporary)
            target = builder.build_audit_plugin(directory / "audit.zip", 1780272000)
            with zipfile.ZipFile(target) as archive:
                self.assertIsNone(archive.testzip())
                names = {name for name in archive.namelist() if not name.endswith("/")}
                self.assertEqual(names, {
                    "plugins/auditoria/.htaccess", "plugins/auditoria/AuditoriaController.php",
                    "plugins/auditoria/index.php", "plugins/auditoria/migracion.sql",
                    "LEEME.txt", "MANIFEST.sha256",
                })
                for line in archive.read("MANIFEST.sha256").decode().splitlines():
                    digest, path = line.split("  ", 1)
                    self.assertEqual(hashlib.sha256(archive.read(path)).hexdigest(), digest)
            again = builder.build_audit_plugin(directory / "again.zip", 1780272000)
            self.assertEqual(target.read_bytes(), again.read_bytes())

    def test_optional_backup_plugin(self):
        with tempfile.TemporaryDirectory(prefix="ccsm_backup_plugin_") as temporary:
            directory = pathlib.Path(temporary)
            target = builder.build_backup_plugin(directory / "backup.zip", 1780272000)
            with zipfile.ZipFile(target) as archive:
                self.assertIsNone(archive.testzip())
                names = {name for name in archive.namelist() if not name.endswith("/")}
                self.assertEqual(names, {
                    "plugins/copias_seguridad/.htaccess",
                    "plugins/copias_seguridad/CopiasSeguridadController.php",
                    "plugins/copias_seguridad/CopiasSeguridad.php",
                    "plugins/copias_seguridad/index.php",
                    "LEEME.txt",
                    "MANIFEST.sha256",
                })
                self.assertIn("AES-256", archive.read("LEEME.txt").decode())
                for line in archive.read("MANIFEST.sha256").decode().splitlines():
                    digest, path = line.split("  ", 1)
                    self.assertEqual(hashlib.sha256(archive.read(path)).hexdigest(), digest)
            again = builder.build_backup_plugin(directory / "again.zip", 1780272000)
            self.assertEqual(target.read_bytes(), again.read_bytes())

    def test_optional_invoice_plugin(self):
        with tempfile.TemporaryDirectory(prefix="ccsm_invoice_test_") as temporary:
            directory = pathlib.Path(temporary)
            target = builder.build_invoice_plugin(directory / "invoice.zip", 1780272000)
            with zipfile.ZipFile(target) as archive:
                self.assertIsNone(archive.testzip())
                names = {name for name in archive.namelist() if not name.endswith("/")}
                for name in (
                    "plugins/facturas/FacturaController.php", "plugins/facturas/.htaccess",
                    "plugins/facturas/fpdf/fpdf.php", "plugins/facturas/fpdf/font/helvetica.json",
                ):
                    self.assertIn(name, names)
                self.assertFalse(any("makefont/" in name or name.startswith("core/") for name in names))
                self.assertIn("mbstring", archive.read("LEEME.txt").decode())
                covered = set()
                for line in archive.read("MANIFEST.sha256").decode().splitlines():
                    digest, name = line.split("  ", 1)
                    self.assertEqual(hashlib.sha256(archive.read(name)).hexdigest(), digest)
                    covered.add(name)
                self.assertEqual(covered, names - {"MANIFEST.sha256"})
            again = builder.build_invoice_plugin(directory / "again.zip", 1780272000)
            self.assertEqual(target.read_bytes(), again.read_bytes())

    def test_optional_reports_plugin(self):
        with tempfile.TemporaryDirectory(prefix="ccsm_reports_test_") as temporary:
            directory = pathlib.Path(temporary)
            target = builder.build_reports_plugin(directory / "reports.zip", 1780272000)
            with zipfile.ZipFile(target) as archive:
                self.assertIsNone(archive.testzip())
                names = {name for name in archive.namelist() if not name.endswith("/")}
                self.assertEqual(names, {
                    "plugins/informes/InformeController.php", "plugins/informes/Informe.php",
                    "plugins/informes/index.php", "plugins/informes/.htaccess",
                    "LEEME.txt", "MANIFEST.sha256",
                })
                for line in archive.read("MANIFEST.sha256").decode().splitlines():
                    digest, name = line.split("  ", 1)
                    self.assertEqual(hashlib.sha256(archive.read(name)).hexdigest(), digest)
            again = builder.build_reports_plugin(directory / "again.zip", 1780272000)
            self.assertEqual(target.read_bytes(), again.read_bytes())

    def test_optional_purchases_plugin(self):
        with tempfile.TemporaryDirectory(prefix="ccsm_purchases_test_") as temporary:
            directory = pathlib.Path(temporary)
            target = builder.build_purchases_plugin(directory / "compras.zip", 1780272000)
            with zipfile.ZipFile(target) as archive:
                self.assertIsNone(archive.testzip())
                names = {name for name in archive.namelist() if not name.endswith("/")}
                self.assertEqual(names, {
                    "plugins/compras/.htaccess", "plugins/compras/CompraController.php",
                    "plugins/compras/ProveedorController.php", "plugins/compras/Compra.php",
                    "plugins/compras/Proveedor.php", "plugins/compras/vistas/compras/index.php",
                    "plugins/compras/vistas/compras/crear.php",
                    "plugins/compras/vistas/proveedores/index.php",
                    "plugins/compras/vistas/proveedores/edit.php", "LEEME.txt", "MANIFEST.sha256",
                })
                for line in archive.read("MANIFEST.sha256").decode().splitlines():
                    digest, name = line.split("  ", 1)
                    self.assertEqual(hashlib.sha256(archive.read(name)).hexdigest(), digest)
            again = builder.build_purchases_plugin(directory / "again.zip", 1780272000)
            self.assertEqual(target.read_bytes(), again.read_bytes())
            view = (ROOT / "src/Views/sitio/descargas.php").read_text()
            self.assertIn("'compras' => 'web_plugin_compras'", view)
            for language, label in {
                "es": "Compras y proveedores", "en": "Purchases and suppliers",
                "ca": "Compres i proveïdors", "de": "Einkauf und Lieferanten",
                "nl": "Inkoop en leveranciers",
            }.items():
                catalog = (ROOT / f"core/idiomas/{language}.php").read_text()
                self.assertIn(f"'web_plugin_compras' => '{label}'", catalog)

    def test_optional_language_packs(self):
        with tempfile.TemporaryDirectory(prefix="ccsm_language_test_") as temporary:
            directory = pathlib.Path(temporary)
            for language in builder.LANGUAGE_PACKS:
                target = builder.build_language_pack(
                    language, directory / f"language-{language}.zip", 1780272000
                )
                with zipfile.ZipFile(target) as archive:
                    catalog = f"core/idiomas/{language}.php"
                    self.assertIsNone(archive.testzip())
                    self.assertIn(catalog, archive.namelist())
                    self.assertNotIn("core/idiomas/es.php", archive.namelist())
                    self.assertIn(f"Upload {catalog}", archive.read("README.txt").decode())
                    for line in archive.read("MANIFEST.sha256").decode().splitlines():
                        digest, name = line.split("  ", 1)
                        self.assertEqual(hashlib.sha256(archive.read(name)).hexdigest(), digest)
                second = builder.build_language_pack(
                    language, directory / f"language-{language}-again.zip", 1780272000
                )
                self.assertEqual(target.read_bytes(), second.read_bytes())


if __name__ == "__main__":
    unittest.main()
