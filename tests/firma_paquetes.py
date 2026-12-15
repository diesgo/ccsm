"""Comprobar el ciclo local de firma sin utilizar claves reales."""

import pathlib
import stat
import subprocess
import tempfile
import unittest


ROOT = pathlib.Path(__file__).resolve().parents[1]
TOOL = ROOT / "bin/firma-paquetes.php"


def run(*arguments):
    return subprocess.run(
        ["php", str(TOOL), *map(str, arguments)],
        capture_output=True, text=True, cwd=ROOT, check=False,
    )


class FirmaPaquetesTests(unittest.TestCase):
    def test_key_generation_and_detached_signature(self):
        with tempfile.TemporaryDirectory(prefix="ccsm_firma_") as temporary:
            folder = pathlib.Path(temporary)
            private = folder / "private.key"
            public = folder / "public.key"
            package = folder / "package.zip"
            signature = folder / "package.zip.sig"
            package.write_bytes(b"contenido ficticio")

            self.assertEqual(run("generar", private, public).returncode, 0)
            self.assertEqual(stat.S_IMODE(private.stat().st_mode), 0o600)
            original = private.read_bytes()
            self.assertNotEqual(run("generar", private, public).returncode, 0)
            self.assertEqual(private.read_bytes(), original)
            self.assertEqual(run("firmar", package, private, signature).returncode, 0)
            self.assertEqual(run("verificar", package, signature, public).returncode, 0)
            self.assertNotEqual(run("firmar", package, private, signature).returncode, 0)
            package.write_bytes(b"contenido alterado")
            self.assertNotEqual(run("verificar", package, signature, public).returncode, 0)

    def test_private_key_cannot_be_created_in_application(self):
        with tempfile.TemporaryDirectory(prefix="ccsm_firma_") as temporary:
            private = ROOT / "private-key-test"
            public = pathlib.Path(temporary) / "public.key"
            result = run("generar", private, public)
            self.assertNotEqual(result.returncode, 0)
            self.assertFalse(private.exists())
            self.assertFalse(public.exists())

    def test_private_key_cannot_be_created_in_shared_directory(self):
        with tempfile.TemporaryDirectory(prefix="ccsm_firma_") as temporary:
            folder = pathlib.Path(temporary)
            shared = folder / "shared"
            shared.mkdir(mode=0o755)
            shared.chmod(0o755)
            private = shared / "private.key"
            public = folder / "public.key"
            self.assertNotEqual(run("generar", private, public).returncode, 0)
            self.assertFalse(private.exists())
            self.assertFalse(public.exists())


if __name__ == "__main__":
    unittest.main()
