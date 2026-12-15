"""Exercise localized sale errors without a real database."""

import json
import pathlib
import subprocess
import unittest


ROOT = pathlib.Path(__file__).resolve().parents[1]
PHP = r"""
define('ROOT_PATH', getcwd());
$_SESSION = ['idioma' => $argv[1]];
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = ['id_socio' => 1, 'id_producto' => 1, 'cantidad' => 1, 'total' => 5];
class AnaliticaDemo { public static function resultado($result) {} }
class Database {
    public static function getConnection() { return new FakeConnection(); }
}
class FakeConnection {
    public function beginTransaction() {}
    public function rollBack() {}
    public function inTransaction() { return true; }
    public function prepare($sql) {
        global $argv;
        if ($argv[2] === 'database') { throw new PDOException('test detail'); }
        return new FakeStatement(str_contains($sql, 'productos'));
    }
}
class FakeStatement {
    private $product;
    public function __construct($product) { $this->product = $product; }
    public function execute($values) {}
    public function fetch() {
        global $argv;
        return $this->product
            ? ['pvp' => 5, 'dispensario' => $argv[2] === 'stock' ? 0 : 10]
            : ['saldo' => 0];
    }
}
require ROOT_PATH . '/src/Controllers/DispensarioController.php';
(new DispensarioController())->cobrar();
"""


class ErroresIdioma(unittest.TestCase):
    def test_real_sale_failures(self):
        labels = {
            "es": ("Existencias insuficientes", "saldo suficiente", "Fallo crítico en MariaDB"),
            "en": ("Insufficient stock", "insufficient prepaid balance", "Critical MariaDB error"),
            "ca": ("No hi ha prou existències", "prou saldo", "Error crític a MariaDB"),
            "de": ("Nicht genügend Bestand", "nicht genügend Guthaben", "Kritischer MariaDB-Fehler"),
            "nl": ("Onvoldoende voorraad", "onvoldoende prepaidtegoed", "Kritieke MariaDB-fout"),
        }
        for locale, messages in labels.items():
            for scenario, expected in zip(("stock", "balance", "database"), messages):
                with self.subTest(locale=locale, scenario=scenario):
                    result = subprocess.run(
                        ["php", "-r", PHP, locale, scenario], cwd=ROOT, check=True,
                        stdout=subprocess.PIPE, stderr=subprocess.PIPE,
                    )
                    payload = json.loads(result.stdout)
                    self.assertFalse(payload["success"])
                    self.assertIn(expected, payload["message"])
                    if scenario == "database":
                        self.assertIn("test detail", payload["message"])


if __name__ == "__main__":
    unittest.main()
