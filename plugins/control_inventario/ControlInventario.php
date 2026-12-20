<?php

$auditoria = dirname(__DIR__, 2) . '/core/Auditoria.php';
if (is_file($auditoria)) {
    require_once $auditoria;
} elseif (defined('CCSM_AUDITORIA_ACTIVA') && CCSM_AUDITORIA_ACTIVA === true) {
    throw new RuntimeException('Falta el soporte de auditoría de la aplicación.');
}

class ErrorControlInventario extends InvalidArgumentException
{
}

class ControlInventario
{
    public const VERSION_AUDITORIA = 1;

    public static function umbral($valor, int $servicio): string
    {
        if (!is_string($valor) || !preg_match('/^\d{1,8}(?:[.,]\d{1,2})?$/D', $valor)) {
            throw new ErrorControlInventario('Indica un umbral válido con un máximo de dos decimales.');
        }
        $valor = str_replace(',', '.', $valor);
        if ($servicio === 2 && (float) $valor !== floor((float) $valor)) {
            throw new ErrorControlInventario('El umbral de un producto por unidades debe ser entero.');
        }
        if (!in_array($servicio, [1, 2], true)) {
            throw new ErrorControlInventario('El producto no tiene una unidad de medida compatible.');
        }
        return $valor;
    }

    public static function productos(PDO $db): array
    {
        return $db->query(
            'SELECT p.id_producto, p.producto, p.dispensario, p.visible, c.servicio_id, u.umbral
             FROM productos p LEFT JOIN categorias c ON c.id_categoria = p.categoria_id
             LEFT JOIN plugin_control_inventario u ON u.producto_id = p.id_producto
             ORDER BY p.producto, p.id_producto'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function guardar(PDO $db, $producto, $umbral): void
    {
        $id = filter_var($producto, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new InvalidArgumentException('Selecciona un producto válido.');
        }
        if (class_exists('Auditoria', false)) {
            Auditoria::asegurarTransaccional($db, ['plugin_control_inventario', 'productos']);
        }
        $db->beginTransaction();
        try {
            $stmt = $db->prepare(
                'SELECT c.servicio_id FROM productos p
                 LEFT JOIN categorias c ON c.id_categoria = p.categoria_id
                 WHERE p.id_producto = :id FOR UPDATE'
            );
            $stmt->execute(['id' => $id]);
            $productoEncontrado = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($productoEncontrado === false) {
                throw new InvalidArgumentException('El producto ya no existe.');
            }
            $antesAuditoria = class_exists('Auditoria', false) && Auditoria::activada()
                ? Auditoria::instantanea($db, 'umbrales', (int) $id) : null;
            if ($umbral === '') {
                $stmt = $db->prepare('DELETE FROM plugin_control_inventario WHERE producto_id = :id');
                $stmt->execute(['id' => $id]);
            } else {
                $valor = self::umbral($umbral, (int) $productoEncontrado['servicio_id']);
                $stmt = $db->prepare(
                    'INSERT INTO plugin_control_inventario (producto_id, umbral) VALUES (:id, :umbral)
                     ON DUPLICATE KEY UPDATE umbral = VALUES(umbral)'
                );
                $stmt->execute(['id' => $id, 'umbral' => $valor]);
            }
            if (class_exists('Auditoria', false) && Auditoria::activada()) {
                $despuesAuditoria = Auditoria::instantanea($db, 'umbrales', (int) $id);
                if ($antesAuditoria !== null || $despuesAuditoria !== null) {
                    $accion = $antesAuditoria === null ? 'alta' : ($despuesAuditoria === null ? 'baja' : 'modificacion');
                    Auditoria::registrar($db, Auditoria::usuarioActual(), $accion, 'umbrales', (int) $id,
                        $antesAuditoria, $despuesAuditoria);
                }
            }
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public static function necesitaAtencion(array $producto): bool
    {
        return (int) $producto['visible'] === 1 && $producto['umbral'] !== null
            && (float) $producto['dispensario'] <= (float) $producto['umbral'];
    }
}
