"""Audit the actual standalone ZIP, its documentation and reproducibility."""

import hashlib
import importlib.util
import pathlib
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
