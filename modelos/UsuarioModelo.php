<?php
/**
 * InnovaPOS — Modelo de Usuarios (Multi-tenant + RBAC)
 */
require_once dirname(__DIR__) . '/conexion/database.php';

/**
 * Buscar usuario por email para login
 */
function getUsuarioByEmail($email)
{
    $conn = getConnection();
    $stmt = $conn->prepare(
        "SELECT u.*, r.nombre AS rol_nombre
         FROM usuarios u
         JOIN roles r ON u.rol_id = r.id
         WHERE u.email = :email AND u.activo = 1
         LIMIT 1"
    );
    $stmt->execute([':email' => $email]);
    return $stmt->fetch();
}

/**
 * Verificar credenciales de login
 */
function loginUsuario($email, $password)
{
    $usuario = getUsuarioByEmail($email);
    if ($usuario && password_verify($password, $usuario['password'])) {
        // Actualizar último login
        $conn = getConnection();
        $conn->prepare("UPDATE usuarios SET ultimo_login = NOW() WHERE id = :id")
            ->execute([':id' => $usuario['id']]);
        return $usuario;
    }
    return false;
}

/**
 * Incrementar intentos de login fallidos
 */
function incrementLoginAttempts($usuario_id)
{
    $conn = getConnection();
    $stmt = $conn->prepare(
        "UPDATE usuarios SET intentos_login = intentos_login + 1,
         bloqueado_hasta = IF(intentos_login + 1 >= :max, DATE_ADD(NOW(), INTERVAL :mins MINUTE), bloqueado_hasta)
         WHERE id = :id"
    );
    $stmt->execute([
        ':max' => LOGIN_MAX_ATTEMPTS,
        ':mins' => LOGIN_LOCKOUT_MINUTES,
        ':id' => $usuario_id
    ]);
}

/**
 * Resetear intentos de login después de login exitoso
 */
function resetLoginAttempts($usuario_id)
{
    $conn = getConnection();
    $conn->prepare("UPDATE usuarios SET intentos_login = 0, bloqueado_hasta = NULL WHERE id = :id")
        ->execute([':id' => $usuario_id]);
}

/**
 * Obtener usuario por ID (con tenant scope)
 */
function getUsuarioById($id)
{
    $stmt = queryTenant(
        "SELECT u.id, u.nombre, u.email, u.rol_id, r.nombre AS rol_nombre, u.avatar, u.created_at
         FROM usuarios u JOIN roles r ON u.rol_id = r.id
         WHERE u.id = :id AND u.tenant_id = :_tenant_id",
        [':id' => $id]
    );
    return $stmt->fetch();
}

/**
 * Listar usuarios del tenant
 */
function getUsuarios()
{
    $stmt = queryTenant(
        "SELECT u.id, u.nombre, u.email, r.nombre AS rol_nombre, u.activo, u.ultimo_login, u.created_at
         FROM usuarios u JOIN roles r ON u.rol_id = r.id
         WHERE u.tenant_id = :_tenant_id ORDER BY u.nombre"
    );
    return $stmt->fetchAll();
}

/**
 * Crear usuario (con validación de password policy)
 */
function crearUsuario($datos)
{
    $conn = getConnection();
    $stmt = $conn->prepare(
        "INSERT INTO usuarios (tenant_id, rol_id, nombre, email, password)
         VALUES (:tenant, :rol, :nombre, :email, :pass)"
    );
    return $stmt->execute([
        ':tenant' => getTenantId(),
        ':rol' => $datos['rol_id'],
        ':nombre' => $datos['nombre'],
        ':email' => $datos['email'],
        ':pass' => password_hash($datos['password'], PASSWORD_BCRYPT, ['cost' => 12]),
    ]);
}
