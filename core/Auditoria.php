<?php

/**
 * Persistencia común de eventos. Los puntos de integración son responsables de
 * registrar los cambios dentro de la misma transacción que la operación.
 */
class Auditoria
{
    private const TABLAS = [
        'socios' => ['socios', 'id_socio'],
        'cuotas' => ['cuotas', 'id_cuota'],
        'productos' => ['productos', 'id_producto'],
        'usuarios' => ['users', 'id_user'],
        'compras' => ['compras', 'id_compra'],
        'vencimientos' => ['plugin_alertas_cuotas', 'id'],
        'umbrales' => ['plugin_control_inventario', 'producto_id'],
    ];

    private const CAMPOS = [
        'socios' => [
            'valores' => ['cuota_id', 'exento', 'activo'],
            'protegidos' => ['nombre', 'apellidos', 'genero_id', 'card_id', 'birth', 'pais_id',
                'consumo', 'saldo', 'imagen_perfil', 'idFront', 'idBack'],
        ],
        'cuotas' => [
            'valores' => ['nombre_cuota', 'importe', 'activo'],
            'protegidos' => [],
        ],
        'productos' => [
            'valores' => ['producto', 'categoria_id', 'variedad_id', 'pvp', 'precio_compra',
                'impuesto_id', 'dispensario', 'visible', 'imagen_producto'],
            'protegidos' => [],
        ],
        'usuarios' => [
            'valores' => ['perfil_id', 'activo', 'idioma', 'permisos'],
            'protegidos' => ['nombre', 'apellidos', 'email', 'username', 'password'],
        ],
        'compras' => [
            'valores' => ['proveedor_id', 'producto_id', 'pcm', 'unidades', 'iva', 'subtotal', 'total'],
            'protegidos' => [],
        ],
        'vencimientos' => [
            'valores' => ['vencimiento', 'importe', 'pagado_el'],
            'protegidos' => ['socio_id'],
        ],
        'umbrales' => [
            'valores' => ['umbral'],
            'protegidos' => [],
        ],
    ];

    public static function activada(): bool
    {
        return defined('CCSM_AUDITORIA_ACTIVA') && CCSM_AUDITORIA_ACTIVA === true;
    }

    public static function comprobarPlugins(string $raiz): void
    {
        if (!self::activada()) {
            return;
        }
        $plugins = [
            'compras' => ['CompraController.php', 'Compra.php', 'Compra'],
            'alertas_cuotas' => ['AlertasCuotasController.php', 'AlertasCuotas.php', 'AlertasCuotas'],
            'control_inventario' => ['ControlInventarioController.php', 'ControlInventario.php', 'ControlInventario'],
        ];
        foreach ($plugins as $nombre => [$controlador, $modelo, $clase]) {
            $directorio = $raiz . '/plugins/' . $nombre;
            if (!is_dir($directorio)) {
                if ($nombre === 'compras' && is_file($raiz . '/src/Controllers/CompraController.php')) {
                    throw new RuntimeException('La versión antigua de compras no admite auditoría.');
                }
                continue;
            }
            if (!is_file($directorio . '/' . $controlador) || !is_file($directorio . '/' . $modelo)) {
                throw new RuntimeException('Hay un plugin instalado incompleto.');
            }
            require_once $directorio . '/' . $modelo;
            if (!defined($clase . '::VERSION_AUDITORIA') || constant($clase . '::VERSION_AUDITORIA') !== 1) {
                throw new RuntimeException('Hay un plugin instalado que no admite auditoría.');
            }
        }
    }

    public static function usuarioActual(): int
    {
        $usuario = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($usuario === false) {
            throw new RuntimeException('No se puede identificar al usuario de la auditoría.');
        }
        return $usuario;
    }

    public static function asegurarTransaccional(PDO $db, array $tablas): void
    {
        if (!self::activada()) {
            return;
        }
        $tablas = array_values(array_unique(array_merge($tablas, ['plugin_auditoria_eventos'])));
        $marcadores = implode(',', array_fill(0, count($tablas), '?'));
        $stmt = $db->prepare(
            "SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ($marcadores)"
        );
        $stmt->execute($tablas);
        $encontradas = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $tabla) {
            if (strtoupper((string) $tabla['ENGINE']) !== 'INNODB') {
                throw new RuntimeException('La auditoría requiere tablas transaccionales InnoDB.');
            }
            $encontradas[$tabla['TABLE_NAME']] = true;
        }
        foreach ($tablas as $tabla) {
            if (!isset($encontradas[$tabla])) {
                throw new RuntimeException('Falta una tabla necesaria para la auditoría.');
            }
        }
    }

    public static function instantanea(PDO $db, string $entidad, int $id): ?array
    {
        if (!isset(self::TABLAS[$entidad]) || $id < 1 || !$db->inTransaction()) {
            throw new InvalidArgumentException('No se puede consultar el registro para auditoría.');
        }
        [$tabla, $clave] = self::TABLAS[$entidad];
        $stmt = $db->prepare("SELECT * FROM `$tabla` WHERE `$clave` = ? FOR UPDATE");
        $stmt->execute([$id]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila === false ? null : $fila;
    }

    public static function cambio(PDO $db, string $entidad, ?int $id, callable $operacion): bool
    {
        if (!self::activada()) {
            return $operacion();
        }
        if (!isset(self::TABLAS[$entidad]) || ($id !== null && $id < 1) || $db->inTransaction()) {
            throw new InvalidArgumentException('No se pudo iniciar la operación auditada.');
        }
        $usuario = self::usuarioActual();
        self::asegurarTransaccional($db, [self::TABLAS[$entidad][0]]);
        $db->beginTransaction();
        try {
            $antes = $id === null ? null : self::instantanea($db, $entidad, $id);
            if (!$operacion()) {
                $db->rollBack();
                return false;
            }
            $registro = $id ?? (int) $db->lastInsertId();
            $despues = self::instantanea($db, $entidad, $registro);
            if ($despues === null) {
                throw new RuntimeException('No se pudo verificar el registro modificado.');
            }
            $accion = $id === null ? 'alta' : 'modificacion';
            if ($antes !== null && isset($antes['activo'], $despues['activo'])
                && (int) $antes['activo'] === 1 && (int) $despues['activo'] === 0) {
                $accion = 'baja';
            }
            self::registrar($db, $usuario, $accion, $entidad, $registro, $antes, $despues);
            $db->commit();
            return true;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public static function diferencias(string $entidad, ?array $anterior, ?array $posterior): array
    {
        if (!isset(self::CAMPOS[$entidad])) {
            throw new InvalidArgumentException('Entidad de auditoría no reconocida.');
        }
        $antes = $anterior ?? [];
        $despues = $posterior ?? [];
        $cambios = [];
        foreach (self::CAMPOS[$entidad]['valores'] as $campo) {
            if (!array_key_exists($campo, $antes) && !array_key_exists($campo, $despues)) {
                continue;
            }
            $valorAnterior = $antes[$campo] ?? null;
            $valorPosterior = $despues[$campo] ?? null;
            if ($anterior === null || $posterior === null || $valorAnterior !== $valorPosterior) {
                $cambios[$campo] = ['antes' => $valorAnterior, 'despues' => $valorPosterior];
            }
        }
        foreach (self::CAMPOS[$entidad]['protegidos'] as $campo) {
            if (!array_key_exists($campo, $antes) && !array_key_exists($campo, $despues)) {
                continue;
            }
            if ($anterior === null || $posterior === null || ($antes[$campo] ?? null) !== ($despues[$campo] ?? null)) {
                $cambios[$campo] = ['protegido' => true];
            }
        }
        return $cambios;
    }

    public static function registrar(
        PDO $db, int $usuarioId, string $accion, string $entidad, ?int $registroId,
        ?array $anterior = null, ?array $posterior = null
    ): void
    {
        $esSesion = $entidad === 'sesion';
        if ($usuarioId < 1
            || ($esSesion && (!in_array($accion, ['entrada', 'salida'], true) || $registroId !== null))
            || (!$esSesion && (!isset(self::CAMPOS[$entidad])
                || !in_array($accion, ['alta', 'modificacion', 'baja'], true)
                || $registroId === null || $registroId < 1 || !$db->inTransaction()))) {
            throw new InvalidArgumentException('Evento de auditoría no válido.');
        }
        $cambios = $esSesion ? [] : self::diferencias($entidad, $anterior, $posterior);
        $json = json_encode($cambios, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $stmt = $db->prepare(
            'INSERT INTO plugin_auditoria_eventos (fecha_utc, usuario_id, accion, entidad, registro_id, cambios)
             VALUES (UTC_TIMESTAMP(), :usuario, :accion, :entidad, :registro, :cambios)'
        );
        $stmt->execute([
            'usuario' => $usuarioId, 'accion' => $accion, 'entidad' => $entidad,
            'registro' => $registroId, 'cambios' => $json,
        ]);
    }
}
