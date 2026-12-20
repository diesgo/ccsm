<?php

$auditoria = dirname(__DIR__, 2) . '/core/Auditoria.php';
if (is_file($auditoria)) {
    require_once $auditoria;
} elseif (defined('CCSM_AUDITORIA_ACTIVA') && CCSM_AUDITORIA_ACTIVA === true) {
    throw new RuntimeException('Falta el soporte de auditoría de la aplicación.');
}

class ErrorAlertaCuota extends InvalidArgumentException
{
    public string $campo;

    public function __construct(string $campo, string $mensaje)
    {
        parent::__construct($mensaje);
        $this->campo = $campo;
    }
}

class AlertasCuotas
{
    public const VERSION_AUDITORIA = 1;

    public static function fecha($valor, string $campo = 'vencimiento'): string
    {
        if (!is_string($valor) || !preg_match('/^[1-9]\d{3}-\d{2}-\d{2}$/D', $valor)) {
            throw new ErrorAlertaCuota($campo, 'Indica una fecha válida.');
        }
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
        $errores = DateTimeImmutable::getLastErrors();
        if (!$fecha || ($errores !== false && ($errores['warning_count'] || $errores['error_count']))
            || $fecha->format('Y-m-d') !== $valor) {
            throw new ErrorAlertaCuota($campo, 'Indica una fecha válida.');
        }
        return $valor;
    }

    public static function importe($valor): string
    {
        if (!is_string($valor) || !preg_match('/^\d{1,8}(?:[.,]\d{1,2})?$/D', $valor)) {
            throw new ErrorAlertaCuota('importe', 'Indica un importe válido con un máximo de dos decimales.');
        }
        return str_replace(',', '.', $valor);
    }

    public static function identificador($valor, string $campo = 'socio_id'): int
    {
        $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new ErrorAlertaCuota($campo, 'Selecciona un registro válido.');
        }
        return $id;
    }

    public static function socios(PDO $db): array
    {
        return $db->query('SELECT id_socio, nombre, apellidos FROM socios WHERE activo = 1 ORDER BY nombre, apellidos, id_socio')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function registros(PDO $db): array
    {
        return $db->query(
            'SELECT a.id, a.socio_id, a.vencimiento, a.importe, a.pagado_el, s.nombre, s.apellidos
             FROM plugin_alertas_cuotas a JOIN socios s ON s.id_socio = a.socio_id
             ORDER BY a.pagado_el IS NOT NULL, a.vencimiento ASC, a.id ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function registrar(PDO $db, $socio, $vencimiento, $importe): void
    {
        $id = self::identificador($socio);
        $fecha = self::fecha($vencimiento);
        $cantidad = self::importe($importe);
        $stmt = $db->prepare(
            'INSERT INTO plugin_alertas_cuotas (socio_id, vencimiento, importe)
             SELECT id_socio, :vencimiento, :importe FROM socios WHERE id_socio = :socio AND activo = 1'
        );
        $operacion = static function () use ($stmt, $id, $fecha, $cantidad): bool {
            $stmt->execute(['socio' => $id, 'vencimiento' => $fecha, 'importe' => $cantidad]);
            if ($stmt->rowCount() !== 1) {
                throw new ErrorAlertaCuota('socio_id', 'El socio no existe o ya no está activo.');
            }
            return true;
        };
        if (class_exists('Auditoria', false)) {
            Auditoria::cambio($db, 'vencimientos', null, $operacion);
        } else {
            $operacion();
        }
    }

    public static function registrarPago(PDO $db, $registro, $fecha): void
    {
        $id = self::identificador($registro, 'id');
        $pago = self::fecha($fecha, 'pagado_el');
        if ($pago > date('Y-m-d')) {
            throw new ErrorAlertaCuota('pagado_el', 'La fecha de pago no puede estar en el futuro.');
        }
        $stmt = $db->prepare('UPDATE plugin_alertas_cuotas SET pagado_el = :fecha WHERE id = :id AND pagado_el IS NULL');
        $operacion = static function () use ($stmt, $id, $pago): bool {
            $stmt->execute(['fecha' => $pago, 'id' => $id]);
            if ($stmt->rowCount() !== 1) {
                throw new ErrorAlertaCuota('id', 'El registro no existe o ya figura como pagado.');
            }
            return true;
        };
        if (class_exists('Auditoria', false)) {
            Auditoria::cambio($db, 'vencimientos', $id, $operacion);
        } else {
            $operacion();
        }
    }

    public static function corregir(PDO $db, $registro, $socio, $vencimiento, $importe, $pagado): void
    {
        $id = self::identificador($registro, 'id');
        $socioId = self::identificador($socio);
        $fecha = self::fecha($vencimiento);
        $cantidad = self::importe($importe);
        $pago = $pagado === '' ? null : self::fecha($pagado, 'pagado_el');
        if ($pago !== null && $pago > date('Y-m-d')) {
            throw new ErrorAlertaCuota('pagado_el', 'La fecha de pago no puede estar en el futuro.');
        }
        if (class_exists('Auditoria', false)) {
            Auditoria::asegurarTransaccional($db, ['plugin_alertas_cuotas']);
        }
        $db->beginTransaction();
        try {
            $stmt = $db->prepare('SELECT socio_id FROM plugin_alertas_cuotas WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $anterior = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($anterior === false) {
                throw new ErrorAlertaCuota('id', 'El registro ya no existe.');
            }
            $antesAuditoria = class_exists('Auditoria', false) && Auditoria::activada()
                ? Auditoria::instantanea($db, 'vencimientos', $id) : null;
            $stmt = $db->prepare('SELECT activo FROM socios WHERE id_socio = :id');
            $stmt->execute(['id' => $socioId]);
            $socioEncontrado = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($socioEncontrado === false || (!(int) $socioEncontrado['activo'] && $socioId !== (int) $anterior['socio_id'])) {
                throw new ErrorAlertaCuota('socio_id', 'El socio no existe o ya no está activo.');
            }
            $stmt = $db->prepare(
                'UPDATE plugin_alertas_cuotas SET socio_id = :socio, vencimiento = :vencimiento,
                 importe = :importe, pagado_el = :pago WHERE id = :id'
            );
            $stmt->execute(['id' => $id, 'socio' => $socioId, 'vencimiento' => $fecha, 'importe' => $cantidad, 'pago' => $pago]);
            if (class_exists('Auditoria', false) && Auditoria::activada()) {
                Auditoria::registrar($db, Auditoria::usuarioActual(), 'modificacion', 'vencimientos', $id,
                    $antesAuditoria, Auditoria::instantanea($db, 'vencimientos', $id));
            }
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public static function estado(array $registro, string $hoy): string
    {
        if ($registro['pagado_el'] !== null) {
            return 'Pagada';
        }
        if ($registro['vencimiento'] < $hoy) {
            return 'Vencida';
        }
        $limite = (new DateTimeImmutable($hoy))->modify('+15 days')->format('Y-m-d');
        return $registro['vencimiento'] <= $limite ? 'Próxima a vencer' : 'Pendiente';
    }
}
