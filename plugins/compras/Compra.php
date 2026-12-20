<?php

$auditoria = dirname(__DIR__, 2) . '/core/Auditoria.php';
if (is_file($auditoria)) {
    require_once $auditoria;
} elseif (defined('CCSM_AUDITORIA_ACTIVA') && CCSM_AUDITORIA_ACTIVA === true) {
    throw new RuntimeException('Falta el soporte de auditoría de la aplicación.');
}

class Compra
{
    public const VERSION_AUDITORIA = 1;

    public static function productos(): array
    {
        return Database::getConnection()->query(
            'SELECT p.id_producto, p.producto, p.dispensario, p.precio_compra, p.pvp, c.servicio_id
             FROM productos p INNER JOIN categorias c ON p.categoria_id = c.id_categoria
             WHERE p.visible = 1 ORDER BY p.producto'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function historial(): array
    {
        $filas = Database::getConnection()->query(
            'SELECT c.id_compra, c.albaran_id, c.date_compra, c.proveedor_id, c.producto_id,
                    c.pcm, c.unidades, c.iva, c.subtotal, c.total,
                    p.producto, cat.servicio_id, pr.proveedor
             FROM compras c
             INNER JOIN productos p ON c.producto_id = p.id_producto
             INNER JOIN categorias cat ON p.categoria_id = cat.id_categoria
             INNER JOIN proveedores pr ON c.proveedor_id = pr.id_proveedor
             ORDER BY c.date_compra DESC, c.id_compra DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
        $albaranes = [];
        foreach ($filas as $fila) {
            $clave = $fila['albaran_id'] === null ? 'anterior-' . $fila['id_compra'] : 'albaran-' . $fila['albaran_id'];
            if (!isset($albaranes[$clave])) {
                $albaranes[$clave] = [
                    'id_albaran' => $fila['albaran_id'],
                    'fecha' => $fila['date_compra'],
                    'proveedor_id' => $fila['proveedor_id'],
                    'proveedor' => $fila['proveedor'],
                    'total' => 0,
                    'lineas' => [],
                ];
            }
            $albaranes[$clave]['lineas'][] = $fila;
            $albaranes[$clave]['total'] += (int) round((float) $fila['total'] * 100);
        }
        return array_values($albaranes);
    }

    private static function decimal($valor, string $campo, bool $positivo = true): int
    {
        if ((!is_string($valor) && !is_int($valor)) || !preg_match('/^\d{1,7}(?:\.\d{1,2})?$/D', (string) $valor)) {
            throw new InvalidArgumentException($campo . ': introduce un número válido con hasta dos decimales.');
        }
        $centimos = (int) round((float) $valor * 100);
        if ($positivo && $centimos <= 0) {
            throw new InvalidArgumentException($campo . ': el valor debe ser mayor que cero.');
        }
        return $centimos;
    }

    public static function validarLineas($entrada): array
    {
        if (!is_array($entrada) || !$entrada) {
            throw new InvalidArgumentException('Añade al menos un artículo a la compra.');
        }
        $lineas = [];
        $productos = [];
        foreach ($entrada as $fila) {
            if (!is_array($fila)) {
                throw new InvalidArgumentException('Una línea de compra no es válida.');
            }
            $id = filter_var($fila['producto_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false || isset($productos[$id])) {
                throw new InvalidArgumentException('Selecciona artículos válidos sin repetir el mismo producto.');
            }
            $productos[$id] = true;
            $pcm = self::decimal($fila['pcm'] ?? '', 'Precio de compra');
            $cantidad = self::decimal($fila['unidades'] ?? '', 'Cantidad');
            $iva = $fila['iva'] ?? null;
            if (!in_array($iva, ['0', '4', '10', '21', 0, 4, 10, 21], true)) {
                throw new InvalidArgumentException('Selecciona una tasa de IVA válida.');
            }
            $pvp = ($fila['pvp_nuevo'] ?? '') === '' ? null : self::decimal($fila['pvp_nuevo'], 'PVP', false);
            $subtotal = (int) round($pcm * $cantidad / 100);
            $total = (int) round($subtotal * (100 + (int) $iva) / 100);
            if ($total > 999999999) {
                throw new InvalidArgumentException('El importe de una línea supera el máximo admitido (9.999.999,99 €).');
            }
            $lineas[] = [
                'producto_id' => $id, 'pcm' => $pcm / 100, 'unidades' => $cantidad / 100,
                'iva' => (int) $iva, 'subtotal' => $subtotal / 100, 'total' => $total / 100,
                'pvp_nuevo' => $pvp === null ? null : $pvp / 100,
            ];
        }
        return $lineas;
    }

    public static function registrar($proveedor, $entrada): int
    {
        $proveedorId = filter_var($proveedor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($proveedorId === false) {
            throw new InvalidArgumentException('Selecciona un proveedor válido.');
        }
        $lineas = self::validarLineas($entrada);
        $db = Database::getConnection();
        if (class_exists('Auditoria', false)) {
            Auditoria::asegurarTransaccional($db, ['compras_albaranes', 'compras', 'productos', 'movimientos_stock']);
        }
        $db->beginTransaction();
        try {
            $stmt = $db->prepare('SELECT id_proveedor FROM proveedores WHERE id_proveedor = ?');
            $stmt->execute([$proveedorId]);
            if (!$stmt->fetchColumn()) {
                throw new InvalidArgumentException('El proveedor seleccionado ya no existe.');
            }
            // Bloquear siempre en el mismo orden evita interbloqueos entre compras.
            $ordenadas = $lineas;
            usort($ordenadas, static function ($a, $b) { return $a['producto_id'] <=> $b['producto_id']; });
            $consulta = $db->prepare(
                'SELECT p.dispensario, c.servicio_id FROM productos p
                 INNER JOIN categorias c ON p.categoria_id = c.id_categoria
                 WHERE p.id_producto = ? AND p.visible = 1 FOR UPDATE'
            );
            $productos = [];
            foreach ($ordenadas as $linea) {
                $consulta->execute([$linea['producto_id']]);
                $producto = $consulta->fetch(PDO::FETCH_ASSOC);
                if (!$producto) {
                    throw new InvalidArgumentException('Uno de los artículos ya no está disponible. Revisa la compra.');
                }
                if ((int) $producto['servicio_id'] !== 1 && floor($linea['unidades']) != $linea['unidades']) {
                    throw new InvalidArgumentException('Los artículos por unidades no admiten cantidades fraccionadas.');
                }
                if (class_exists('Auditoria', false) && Auditoria::activada()) {
                    $producto['auditoria'] = Auditoria::instantanea($db, 'productos', (int) $linea['producto_id']);
                    if ($producto['auditoria'] === null) {
                        throw new RuntimeException('Falta el producto para la auditoría.');
                    }
                }
                $productos[$linea['producto_id']] = $producto;
            }
            $cabecera = $db->prepare('INSERT INTO compras_albaranes (proveedor_id) VALUES (?)');
            $cabecera->execute([$proveedorId]);
            $idAlbaran = (int) $db->lastInsertId();
            $consultaFecha = $db->prepare('SELECT fecha FROM compras_albaranes WHERE id_albaran = ?');
            $consultaFecha->execute([$idAlbaran]);
            $fecha = $consultaFecha->fetchColumn();
            $compra = $db->prepare(
                'INSERT INTO compras (albaran_id, proveedor_id, producto_id, pcm, unidades, iva, subtotal, total, date_compra)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stock = $db->prepare('UPDATE productos SET dispensario = dispensario + ?, precio_compra = ? WHERE id_producto = ?');
            $pvp = $db->prepare('UPDATE productos SET pvp = ? WHERE id_producto = ?');
            $movimiento = $db->prepare(
                'INSERT INTO movimientos_stock (proveedor_id, producto_id, stock_antes, unidades, retirada, destino_id, stock_despues, pcm, date_add_movimiento_stock)
                 VALUES (?, ?, ?, ?, 0, 1, ?, ?, ?)'
            );
            foreach ($lineas as $linea) {
                $id = $linea['producto_id'];
                $antes = (float) $productos[$id]['dispensario'];
                $compra->execute([$idAlbaran, $proveedorId, $id, $linea['pcm'], $linea['unidades'], $linea['iva'], $linea['subtotal'], $linea['total'], $fecha]);
                $idCompra = (int) $db->lastInsertId();
                $stock->execute([$linea['unidades'], $linea['pcm'], $id]);
                if ($linea['pvp_nuevo'] !== null) {
                    $pvp->execute([$linea['pvp_nuevo'], $id]);
                }
                $movimiento->execute([$proveedorId, $id, $antes, $linea['unidades'], $antes + $linea['unidades'], $linea['pcm'], $fecha]);
                if (class_exists('Auditoria', false) && Auditoria::activada()) {
                    $usuario = Auditoria::usuarioActual();
                    Auditoria::registrar($db, $usuario, 'alta', 'compras', $idCompra, null,
                        Auditoria::instantanea($db, 'compras', $idCompra));
                    Auditoria::registrar($db, $usuario, 'modificacion', 'productos', (int) $id,
                        $productos[$id]['auditoria'], Auditoria::instantanea($db, 'productos', (int) $id));
                }
            }
            $db->commit();
            return $idAlbaran;
        } catch (PDOException | InvalidArgumentException | RuntimeException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }
}
