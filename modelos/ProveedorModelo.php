<?php
/**
 * InnovaPOS — Modelo de Proveedores (Multi-tenant)
 */
require_once dirname(__DIR__) . '/conexion/database.php';

function getProveedores($buscar = '')
{
    $conn = getConnection();
    $sql = "SELECT * FROM proveedores WHERE activo = 1 AND tenant_id = :_tenant_id";
    $params = withTenant();
    if ($buscar) {
        $buscar = substr($buscar, 0, 100);
        $sql .= " AND (nombre LIKE :b1 OR contacto LIKE :b2)";
        $params[':b1'] = "%$buscar%";
        $params[':b2'] = "%$buscar%";
    }
    $sql .= " ORDER BY nombre";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getProveedorById($id)
{
    $stmt = queryTenant("SELECT * FROM proveedores WHERE id = :id AND tenant_id = :_tenant_id", [':id' => intval($id)]);
    return $stmt->fetch();
}

function crearProveedor($datos)
{
    $conn = getConnection();
    $stmt = $conn->prepare("INSERT INTO proveedores (tenant_id, nombre, contacto, email, telefono, direccion, rfc, notas) VALUES (:t, :n, :c, :e, :tel, :dir, :rfc, :notas)");
    $ok = $stmt->execute([':t' => getTenantId(), ':n' => $datos['nombre'], ':c' => $datos['contacto'] ?? '', ':e' => $datos['email'] ?? '', ':tel' => $datos['telefono'] ?? '', ':dir' => $datos['direccion'] ?? '', ':rfc' => $datos['rfc'] ?? '', ':notas' => $datos['notas'] ?? '']);
    if ($ok)
        auditLog('crear_proveedor', 'proveedores', $conn->lastInsertId(), null, $datos);
    return $ok;
}

function actualizarProveedor($id, $datos)
{
    $old = getProveedorById($id);
    if (!$old)
        return false;
    queryTenant(
        "UPDATE proveedores SET nombre=:n, contacto=:c, email=:e, telefono=:tel, direccion=:dir, rfc=:rfc, notas=:notas WHERE id=:id AND tenant_id=:_tenant_id",
        [':id' => intval($id), ':n' => $datos['nombre'], ':c' => $datos['contacto'] ?? '', ':e' => $datos['email'] ?? '', ':tel' => $datos['telefono'] ?? '', ':dir' => $datos['direccion'] ?? '', ':rfc' => $datos['rfc'] ?? '', ':notas' => $datos['notas'] ?? '']
    );
    auditLog('editar_proveedor', 'proveedores', $id, $old, $datos);
    return true;
}

function eliminarProveedor($id)
{
    $old = getProveedorById($id);
    if (!$old)
        return false;
    queryTenant("UPDATE proveedores SET activo = 0 WHERE id = :id AND tenant_id = :_tenant_id", [':id' => intval($id)]);
    auditLog('eliminar_proveedor', 'proveedores', $id, $old);
    return true;
}
