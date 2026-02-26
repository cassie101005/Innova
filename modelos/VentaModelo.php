<?php
/**
 * InnovaPOS — Modelo de Ventas (Multi-tenant)
 */
require_once dirname(__DIR__) . '/conexion/database.php';

function registrarVenta($datos, $productos)
{
    $conn = getConnection();
    $conn->beginTransaction();

    try {
        $folio = generarFolioVenta();
        $tenantId = getTenantId();

        $stmt = $conn->prepare(
            "INSERT INTO ventas (tenant_id, folio, cliente_id, usuario_id, subtotal, impuesto, descuento, total, metodo_pago, notas)
             VALUES (:t, :folio, :cli, :usr, :sub, :imp, :desc, :total, :mp, :notas)"
        );
        $stmt->execute([
            ':t' => $tenantId,
            ':folio' => $folio,
            ':cli' => $datos['cliente_id'] ?: null,
            ':usr' => $datos['usuario_id'],
            ':sub' => $datos['subtotal'],
            ':imp' => $datos['impuesto'] ?? 0,
            ':desc' => $datos['descuento'] ?? 0,
            ':total' => $datos['total'],
            ':mp' => $datos['metodo_pago'] ?? 'efectivo',
            ':notas' => $datos['notas'] ?? ''
        ]);
        $venta_id = $conn->lastInsertId();

        $stmtD = $conn->prepare("INSERT INTO detalle_ventas (venta_id, producto_id, cantidad, precio_unitario, subtotal) VALUES (:vid, :pid, :cant, :pu, :sub)");
        $stmtS = $conn->prepare("UPDATE productos SET stock = stock - :cant WHERE id = :id AND tenant_id = :t");

        foreach ($productos as $p) {
            $stmtD->execute([':vid' => $venta_id, ':pid' => $p['producto_id'], ':cant' => $p['cantidad'], ':pu' => $p['precio_unitario'], ':sub' => $p['cantidad'] * $p['precio_unitario']]);
            $stmtS->execute([':cant' => $p['cantidad'], ':id' => $p['producto_id'], ':t' => $tenantId]);
        }

        $conn->commit();
        auditLog('crear_venta', 'ventas', $venta_id, null, ['folio' => $folio, 'total' => $datos['total']]);
        return ['success' => true, 'venta_id' => $venta_id, 'folio' => $folio];
    } catch (Exception $e) {
        $conn->rollBack();
        logError('Error registrando venta: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Error al procesar la venta'];
    }
}

function generarFolioVenta()
{
    $stmt = queryTenant("SELECT COUNT(*) AS total FROM ventas WHERE DATE(created_at) = CURDATE() AND tenant_id = :_tenant_id");
    $num = ($stmt->fetch()['total'] ?? 0) + 1;
    return 'V' . date('Ymd') . str_pad($num, 4, '0', STR_PAD_LEFT);
}

function getVentas($fecha_inicio = null, $fecha_fin = null, $limit = 50)
{
    $conn = getConnection();
    $sql = "SELECT v.*, u.nombre AS vendedor, c.nombre AS cliente_nombre
            FROM ventas v LEFT JOIN usuarios u ON v.usuario_id = u.id LEFT JOIN clientes c ON v.cliente_id = c.id
            WHERE v.tenant_id = :_tenant_id";
    $params = withTenant();

    if ($fecha_inicio) {
        $sql .= " AND DATE(v.created_at) >= :fi";
        $params[':fi'] = $fecha_inicio;
    }
    if ($fecha_fin) {
        $sql .= " AND DATE(v.created_at) <= :ff";
        $params[':ff'] = $fecha_fin;
    }

    $sql .= " ORDER BY v.created_at DESC LIMIT " . intval($limit);
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getDetalleVenta($venta_id)
{
    $stmt = queryTenant(
        "SELECT dv.*, p.nombre AS producto_nombre, p.codigo
         FROM detalle_ventas dv JOIN productos p ON dv.producto_id = p.id
         JOIN ventas v ON dv.venta_id = v.id
         WHERE dv.venta_id = :vid AND v.tenant_id = :_tenant_id",
        [':vid' => intval($venta_id)]
    );
    return $stmt->fetchAll();
}

function getVentasHoy()
{
    $stmt = queryTenant("SELECT COALESCE(SUM(total),0) AS total, COUNT(*) AS cantidad FROM ventas WHERE DATE(created_at) = CURDATE() AND estado='completada' AND tenant_id = :_tenant_id");
    return $stmt->fetch();
}

function getVentasMes()
{
    $stmt = queryTenant("SELECT COALESCE(SUM(total),0) AS total, COUNT(*) AS cantidad FROM ventas WHERE MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE()) AND estado='completada' AND tenant_id = :_tenant_id");
    return $stmt->fetch();
}

function getVentasMesAnterior()
{
    $stmt = queryTenant("SELECT COALESCE(SUM(total),0) AS total, COUNT(*) AS cantidad FROM ventas WHERE MONTH(created_at)=MONTH(CURDATE()-INTERVAL 1 MONTH) AND YEAR(created_at)=YEAR(CURDATE()-INTERVAL 1 MONTH) AND estado='completada' AND tenant_id = :_tenant_id");
    return $stmt->fetch();
}

function getVentasPorDia($dias = 30)
{
    $stmt = queryTenant(
        "SELECT DATE(created_at) AS fecha, SUM(total) AS total, COUNT(*) AS cantidad
         FROM ventas WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL :dias DAY) AND estado='completada' AND tenant_id = :_tenant_id
         GROUP BY DATE(created_at) ORDER BY fecha",
        [':dias' => intval($dias)]
    );
    return $stmt->fetchAll();
}

function getProductosMasVendidos($limit = 10)
{
    $conn = getConnection();
    $stmt = $conn->prepare(
        "SELECT p.nombre, p.codigo, SUM(dv.cantidad) AS total_vendido, SUM(dv.subtotal) AS total_ingresos
         FROM detalle_ventas dv JOIN productos p ON dv.producto_id = p.id JOIN ventas v ON dv.venta_id = v.id
         WHERE v.estado='completada' AND v.tenant_id = :_tenant_id
         GROUP BY p.id ORDER BY total_vendido DESC LIMIT :lim"
    );
    $stmt->bindValue(':_tenant_id', getTenantId(), PDO::PARAM_INT);
    $stmt->bindValue(':lim', intval($limit), PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}
