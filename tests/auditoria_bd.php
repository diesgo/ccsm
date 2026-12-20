<?php

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/database.php';
define('CCSM_AUDITORIA_ACTIVA', true);
require __DIR__ . '/../core/Auditoria.php';
$_SESSION['user_id'] = 1;

function verificarAuditoria(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

$db = Database::conectarServidor();
$base = 'ccsm_auditoria_test_' . bin2hex(random_bytes(8));
$creada = false;
try {
    $db->exec("CREATE DATABASE `$base` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    $creada = true;
    $db->exec("USE `$base`");
    $sql = file_get_contents(__DIR__ . '/../plugins/auditoria/migracion.sql');
    if ($sql === false) {
        throw new RuntimeException('Falta la migración de auditoría.');
    }
    $db->exec($sql);
    $db->exec($sql);
    $db->exec('CREATE TABLE cuotas (id_cuota INT PRIMARY KEY AUTO_INCREMENT, nombre_cuota VARCHAR(40), importe DECIMAL(9,2) NOT NULL, activo TINYINT NOT NULL) ENGINE=InnoDB');
    $db->exec("INSERT INTO cuotas VALUES (1, 'Cuota', 10.00, 1)");

    $anterior = ['saldo' => '10.00', 'nombre' => 'Nombre reservado', 'activo' => '1', 'password' => 'secreto'];
    $posterior = ['saldo' => '20.00', 'nombre' => 'Otro nombre', 'activo' => '0', 'password' => 'otro secreto'];
    $cambios = Auditoria::diferencias('socios', $anterior, $posterior);
    verificarAuditoria($cambios['saldo'] === ['protegido' => true], 'El saldo debe estar protegido.');
    verificarAuditoria($cambios['nombre'] === ['protegido' => true], 'El nombre debe estar protegido.');
    verificarAuditoria($cambios['activo'] === ['antes' => '1', 'despues' => '0'], 'Faltan valores no protegidos.');
    verificarAuditoria(!isset($cambios['password']), 'Se incluyó un campo ajeno a la entidad.');

    $db->beginTransaction();
    $db->exec('UPDATE cuotas SET importe = 12.00 WHERE id_cuota = 1');
    Auditoria::registrar($db, 1, 'modificacion', 'cuotas', 1, ['importe' => '10.00'], ['importe' => '12.00']);
    $db->rollBack();
    verificarAuditoria((int) $db->query('SELECT COUNT(*) FROM plugin_auditoria_eventos')->fetchColumn() === 0, 'El evento sobrevivió al rollback.');
    verificarAuditoria($db->query('SELECT importe FROM cuotas WHERE id_cuota = 1')->fetchColumn() === '10.00', 'La modificación sobrevivió al rollback.');

    $db->beginTransaction();
    Auditoria::registrar($db, 1, 'modificacion', 'socios', 5, $anterior, $posterior);
    $db->commit();
    $evento = $db->query('SELECT cambios FROM plugin_auditoria_eventos')->fetchColumn();
    verificarAuditoria(strpos($evento, 'Nombre reservado') === false && strpos($evento, 'secreto') === false
        && strpos($evento, '10.00') === false && strpos($evento, '20.00') === false, 'Se guardaron valores protegidos.');
    Auditoria::registrar($db, 1, 'entrada', 'sesion', null);
    try {
        Auditoria::registrar($db, 1, 'modificacion', 'cuotas', 1, [], ['importe' => '5']);
        throw new RuntimeException('Se registró una modificación sin transacción.');
    } catch (InvalidArgumentException $e) {
    }
    Auditoria::cambio($db, 'cuotas', 1, static function () use ($db): bool {
        return $db->exec('UPDATE cuotas SET importe = 12.00 WHERE id_cuota = 1') === 1;
    });
    verificarAuditoria($db->query('SELECT importe FROM cuotas WHERE id_cuota = 1')->fetchColumn() === '12.00', 'No se guardó la modificación auditada.');
    $db->exec('DROP TABLE plugin_auditoria_eventos');
    $fallo = false;
    try {
        Auditoria::cambio($db, 'cuotas', 1, static function () use ($db): bool {
            return $db->exec('UPDATE cuotas SET importe = 15.00 WHERE id_cuota = 1') === 1;
        });
    } catch (PDOException | RuntimeException $e) {
        $fallo = true;
    }
    verificarAuditoria($fallo, 'Se aceptó una modificación sin tabla de auditoría.');
    verificarAuditoria(!$db->inTransaction() && $db->query('SELECT importe FROM cuotas WHERE id_cuota = 1')->fetchColumn() === '12.00', 'El fallo de auditoría no deshizo la modificación.');
    echo "OK: privacidad y atomicidad del registro de auditoría.\n";
} finally {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    if ($creada) {
        $db->exec("DROP DATABASE `$base`");
    }
}
