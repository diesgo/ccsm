"""Exercise localized receipts with fictional records and no database."""

import pathlib
import shutil
import subprocess
import unittest


ROOT = pathlib.Path(__file__).resolve().parents[1]
PHP = r"""
define('ROOT_PATH', getcwd());
$_SESSION = ['idioma' => $argv[1]];
$_GET['id'] = 1;
class Database {
    public static function getConnection() { return new FakeConnection(); }
}
class FakeConnection {
    public function prepare($sql) { return new FakeStatement(); }
}
class FakeStatement {
    public function execute($values) {}
    public function fetch($mode = null) {
        global $argv;
        return [
            'id_venta' => 1, 'nombre' => $argv[3] === 'unsupported' ? '😀' : 'Élodie & André',
            'apellidos' => 'Muñoz', 'card_id' => 'ID & 1', 'saldo_actual' => 12.5,
            'producto' => 'Café & té', 'precio_unitario' => 2.5, 'cantidad' => 2,
            'total' => 5, 'servicio_id' => 2, 'date_add_venta' => '2025-01-02 12:34:56'
        ];
    }
}
if ($argv[2] === 'pdf') {
    require ROOT_PATH . '/plugins/facturas/FacturaController.php';
    (new FacturaController())->generarA4();
} else {
    require ROOT_PATH . '/plugins/tickets/TicketController.php';
    (new TicketController())->imprimir();
}
"""


def render(locale, kind, scenario="normal"):
    return subprocess.run(
        ["php", "-r", PHP, locale, kind, scenario],
        cwd=ROOT, check=True, stdout=subprocess.PIPE, stderr=subprocess.PIPE,
    ).stdout


class DocumentosIdioma(unittest.TestCase):
    def test_ticket_languages_and_escaping(self):
        labels = {
            "es": "SALDO DISPONIBLE", "en": "AVAILABLE BALANCE",
            "ca": "SALDO DISPONIBLE", "de": "VERFÜGBARES GUTHABEN",
            "nl": "BESCHIKBAAR SALDO",
        }
        for locale, label in labels.items():
            with self.subTest(locale=locale):
                html = render(locale, "ticket").decode()
                self.assertIn(f'<html lang="{locale}">', html)
                self.assertIn(label, html)
                self.assertIn("Élodie &amp; André", html)
                self.assertIn("<th scope=\"col\"", html)
                self.assertIn("5.00€" if locale == "en" else "5,00€", html)

    def test_pdf_language_content_and_names(self):
        labels = {
            "es": "FACTURA SIMPLIFICADA", "en": "SIMPLIFIED INVOICE",
            "ca": "FACTURA SIMPLIFICADA", "de": "VEREINFACHTE RECHNUNG",
            "nl": "VEREENVOUDIGDE FACTUUR",
        }
        for locale, label in labels.items():
            with self.subTest(locale=locale):
                pdf = render(locale, "pdf")
                self.assertTrue(pdf.startswith(b"%PDF-"))
                self.assertIn(f"/Lang ({locale})".encode(), pdf)
                if shutil.which("pdftotext"):
                    text = subprocess.run(
                        ["pdftotext", "-layout", "-", "-"], input=pdf,
                        check=True, stdout=subprocess.PIPE, stderr=subprocess.PIPE,
                    ).stdout.decode()
                    self.assertIn(label, text)
                    self.assertIn("Élodie & André Muñoz", text)
                    self.assertIn("Café & té", text)
                    self.assertNotIn("&amp;", text)

    def test_pdf_reports_unsupported_characters(self):
        output = render("en", "pdf", "unsupported")
        self.assertFalse(output.startswith(b"%PDF-"))
        self.assertIn(b"characters unsupported by the font", output)

    def test_pdf_reports_missing_mbstring(self):
        result = subprocess.run(
            ["php", "-n", "-r", PHP, "en", "pdf", "normal"], cwd=ROOT, check=True,
            stdout=subprocess.PIPE, stderr=subprocess.PIPE,
        )
        self.assertIn(b"PHP mbstring extension is missing", result.stdout)


if __name__ == "__main__":
    unittest.main()
