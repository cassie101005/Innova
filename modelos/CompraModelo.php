<?php
/**
 * InnovaPOS — Modelo de Compras (Multi-tenant)
 */
require_once dirname(__DIR__) . '/conexion/database.php';

function registrarCompra($datos, $productos)
{
    $conn = getConnection();
    $conn->beginTransaction();
    try {
        $tenantId = getTenantId();
        $folio = 'C' . date('Ymd') . str_pad(random_int(1, 9999), 4, '0', STR_PAD_LEFT);

        $stmt = $conn->prepare("INSERT INTO compras (tenant_id, folio, proveedor_id, usuario_id, subtotal, impuesto, total, notas) VALUES (:t, :folio, :prov, :usr, :sub, :imp, :total, :notas)");
        $stmt->execute([':t' => $tenantId, ':folio' => $folio, ':prov' => $datos['proveedor_id'] ?: null, ':usr' => $datos['usuario_id'], ':sub' => $datos['subtotal'], ':imp' => $datos['impuesto'] ?? 0, ':total' => $datos['total'], ':notas' => $datos['notas'] ?? '']);
        $compra_id = $conn->lastInsertId();

        $stmtD = $conn->prepare("INSERT INTO detalle_compras (compra_id, producto_id, cantidad, precio_unitario, subtotal) VALUES (:cid, :pid, :cant, :pu, :sub)");
        $stmtS = $conn->prepare("UPDATE productos SET stock = stock + :cant WHERE id = :id AND tenant_id = :t");

        foreach ($productos as $p) {
            $stmtD->execute([':cid' => $compra_id, ':pid' => $p['producto_id'], ':cant' => $p['cantidad'], ':pu' => $p['precio_unitario'], ':sub' => $p['cantidad'] * $p['precio_unitario']]);
            $stmtS->execute([':cant' => $p['cantidad'], ':id' => $p['producto_id'], ':t' => $tenantId]);
        }

        $conn->commit();
        auditLog('crear_compra', 'compras', $compra_id, null, ['folio' => $folio, 'total' => $datos['total']]);
        return ['success' => true, 'compra_id' => $compra_id, 'folio' => $folio];
    } catch (Exception $e) {
        $conn->rollBack();
        logError('Error registrando compra: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Error al procesar la compra'];
    }
}

function getCompras($limit = 50)
{
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT co.*, p.nombre AS proveedor_nombre, u.nombre AS usuario_nombre FROM compras co LEFT JOIN proveedores p ON co.proveedor_id = p.id LEFT JOIN usuarios u ON co.usuario_id = u.id WHERE co.tenant_id = :_tenant_id ORDER BY co.created_at DESC LIMIT :lim");
    $stmt->bindValue(':_tenant_id', getTenantId(), PDO::PARAM_INT);
    $stmt->bindValue(':lim', intval($limit), PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function getDetalleCompra($compra_id)
{
    $stmt = queryTenant("SELECT dc.*, p.nombre AS producto_nombre, p.codigo FROM detalle_compras dc JOIN productos p ON dc.producto_id = p.id JOIN compras c ON dc.compra_id = c.id WHERE dc.compra_id = :cid AND c.tenant_id = :_tenant_id", [':cid' => intval($compra_id)]);
    return $stmt->fetchAll();
}
