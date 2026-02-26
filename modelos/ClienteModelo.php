<?php
/**
 * InnovaPOS — Modelo de Clientes (Multi-tenant)
 */
require_once dirname(__DIR__) . '/conexion/database.php';

function getClientes($buscar = '')
{
    $conn = getConnection();
    $sql = "SELECT * FROM clientes WHERE activo = 1 AND tenant_id = :_tenant_id";
    $params = withTenant();
    if ($buscar) {
        $buscar = substr($buscar, 0, 100);
        $sql .= " AND (nombre LIKE :b1 OR email LIKE :b2 OR telefono LIKE :b3)";
        $params[':b1'] = "%$buscar%";
        $params[':b2'] = "%$buscar%";
        $params[':b3'] = "%$buscar%";
    }
    $sql .= " ORDER BY nombre";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getClienteById($id)
{
    $stmt = queryTenant("SELECT * FROM clientes WHERE id = :id AND tenant_id = :_tenant_id", [':id' => intval($id)]);
    return $stmt->fetch();
}

function crearCliente($datos)
{
    $conn = getConnection();
    $stmt = $conn->prepare("INSERT INTO clientes (tenant_id, nombre, email, telefono, direccion, rfc, notas) VALUES (:t, :n, :e, :tel, :dir, :rfc, :notas)");
    $ok = $stmt->execute([':t' => getTenantId(), ':n' => $datos['nombre'], ':e' => $datos['email'] ?? '', ':tel' => $datos['telefono'] ?? '', ':dir' => $datos['direccion'] ?? '', ':rfc' => $datos['rfc'] ?? '', ':notas' => $datos['notas'] ?? '']);
    if ($ok)
        auditLog('crear_cliente', 'clientes', $conn->lastInsertId(), null, $datos);
    return $ok;
}

function actualizarCliente($id, $datos)
{
    $old = getClienteById($id);
    if (!$old)
        return false;
    queryTenant(
        "UPDATE clientes SET nombre=:n, email=:e, telefono=:tel, direccion=:dir, rfc=:rfc, notas=:notas WHERE id=:id AND tenant_id=:_tenant_id",
        [':id' => intval($id), ':n' => $datos['nombre'], ':e' => $datos['email'] ?? '', ':tel' => $datos['telefono'] ?? '', ':dir' => $datos['direccion'] ?? '', ':rfc' => $datos['rfc'] ?? '', ':notas' => $datos['notas'] ?? '']
    );
    auditLog('editar_cliente', 'clientes', $id, $old, $datos);
    return true;
}

function eliminarCliente($id)
{
    $old = getClienteById($id);
    if (!$old)
        return false;
    queryTenant("UPDATE clientes SET activo = 0 WHERE id = :id AND tenant_id = :_tenant_id", [':id' => intval($id)]);
    auditLog('eliminar_cliente', 'clientes', $id, $old);
    return true;
}

function getTotalClientes()
{
    $stmt = queryTenant("SELECT COUNT(*) AS total FROM clientes WHERE activo = 1 AND tenant_id = :_tenant_id");
    return $stmt->fetch()['total'];
}
