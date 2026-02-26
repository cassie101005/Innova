<?php
/**
 * InnovaPOS — Modelo de Productos (Multi-tenant)
 */
require_once dirname(__DIR__) . '/conexion/database.php';

function getProductos($buscar = '')
{
    $conn = getConnection();
    $sql = "SELECT p.*, c.nombre AS categoria_nombre
            FROM productos p
            LEFT JOIN categorias c ON p.categoria_id = c.id
            WHERE p.activo = 1 AND p.tenant_id = :_tenant_id";
    $params = withTenant();

    if ($buscar) {
        $buscar = substr($buscar, 0, 100); // Limitar longitud
        $sql .= " AND (p.nombre LIKE :buscar OR p.codigo LIKE :buscar2)";
        $sql .= " ORDER BY p.nombre LIMIT 100";
        $params[':buscar'] = "%$buscar%";
        $params[':buscar2'] = "%$buscar%";
    } else {
        $sql .= " ORDER BY p.nombre";
    }

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getProductoById($id)
{
    $stmt = queryTenant(
        "SELECT p.*, c.nombre AS categoria_nombre
         FROM productos p LEFT JOIN categorias c ON p.categoria_id = c.id
         WHERE p.id = :id AND p.tenant_id = :_tenant_id",
        [':id' => intval($id)]
    );
    return $stmt->fetch();
}

function getProductoByCodigo($codigo)
{
    $stmt = queryTenant(
        "SELECT * FROM productos WHERE codigo = :codigo AND activo = 1 AND tenant_id = :_tenant_id",
        [':codigo' => $codigo]
    );
    return $stmt->fetch();
}

function crearProducto($datos)
{
    $conn = getConnection();
    $stmt = $conn->prepare(
        "INSERT INTO productos (tenant_id, codigo, nombre, descripcion, categoria_id, precio_compra, precio_venta, stock, stock_minimo, unidad)
         VALUES (:tenant, :codigo, :nombre, :desc, :cat, :pc, :pv, :stock, :smin, :unidad)"
    );
    $ok = $stmt->execute([
        ':tenant' => getTenantId(),
        ':codigo' => $datos['codigo'],
        ':nombre' => $datos['nombre'],
        ':desc' => $datos['descripcion'] ?? '',
        ':cat' => $datos['categoria_id'] ?: null,
        ':pc' => $datos['precio_compra'],
        ':pv' => $datos['precio_venta'],
        ':stock' => $datos['stock'] ?? 0,
        ':smin' => $datos['stock_minimo'] ?? 5,
        ':unidad' => $datos['unidad'] ?? 'pieza'
    ]);
    if ($ok) {
        auditLog('crear_producto', 'productos', $conn->lastInsertId(), null, $datos);
    }
    return $ok;
}

function actualizarProducto($id, $datos)
{
    // Verificar que pertenece al tenant
    $old = getProductoById($id);
    if (!$old)
        return false;

    $stmt = queryTenant(
        "UPDATE productos SET codigo = :codigo, nombre = :nombre, descripcion = :desc,
         categoria_id = :cat, precio_compra = :pc, precio_venta = :pv,
         stock = :stock, stock_minimo = :smin, unidad = :unidad
         WHERE id = :id AND tenant_id = :_tenant_id",
        [
            ':id' => intval($id),
            ':codigo' => $datos['codigo'],
            ':nombre' => $datos['nombre'],
            ':desc' => $datos['descripcion'] ?? '',
            ':cat' => $datos['categoria_id'] ?: null,
            ':pc' => $datos['precio_compra'],
            ':pv' => $datos['precio_venta'],
            ':stock' => $datos['stock'] ?? 0,
            ':smin' => $datos['stock_minimo'] ?? 5,
            ':unidad' => $datos['unidad'] ?? 'pieza'
        ]
    );
    auditLog('editar_producto', 'productos', $id, $old, $datos);
    return true;
}

function eliminarProducto($id)
{
    $old = getProductoById($id);
    if (!$old)
        return false;

    queryTenant(
        "UPDATE productos SET activo = 0 WHERE id = :id AND tenant_id = :_tenant_id",
        [':id' => intval($id)]
    );
    auditLog('eliminar_producto', 'productos', $id, $old);
    return true;
}

function actualizarStock($producto_id, $cantidad, $tipo = 'restar')
{
    $op = ($tipo === 'sumar') ? '+' : '-';
    queryTenant(
        "UPDATE productos SET stock = stock $op :cant WHERE id = :id AND tenant_id = :_tenant_id",
        [':cant' => intval($cantidad), ':id' => intval($producto_id)]
    );
}

function getProductosStockBajo()
{
    $stmt = queryTenant(
        "SELECT p.*, c.nombre AS categoria_nombre
         FROM productos p LEFT JOIN categorias c ON p.categoria_id = c.id
         WHERE p.activo = 1 AND p.stock <= p.stock_minimo AND p.tenant_id = :_tenant_id
         ORDER BY p.stock ASC"
    );
    return $stmt->fetchAll();
}

function getCategorias()
{
    $stmt = queryTenant(
        "SELECT * FROM categorias WHERE activo = 1 AND tenant_id = :_tenant_id ORDER BY nombre"
    );
    return $stmt->fetchAll();
}
