<?php
/**
 * InnovaPOS — Conexión a Base de Datos
 * PDO con singleton, tenant scope, y query helpers seguros
 */

require_once dirname(__DIR__) . '/config/app.php';

/**
 * Obtiene una conexión PDO a la base de datos
 */
function getConnection()
{
    static $conn = null;

    if ($conn === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ];
            $conn = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log("DB Connection Error: " . $e->getMessage());
            if (APP_ENV === 'production') {
                die(json_encode(['success' => false, 'message' => 'Error del servidor']));
            } else {
                die("Error de conexión: " . $e->getMessage());
            }
        }
    }

    return $conn;
}

/**
 * Obtener el tenant_id del usuario actual
 */
function getTenantId()
{
    return $_SESSION['tenant_id'] ?? null;
}

/**
 * Agregar filtro de tenant a una query — OBLIGATORIO en todas las consultas
 * @param string $alias Alias de la tabla (ej: 'p' para productos)
 * @return string Fragmento SQL " AND alias.tenant_id = ?"
 */
function tenantFilter($alias = '')
{
    $prefix = $alias ? "$alias." : '';
    return " AND {$prefix}tenant_id = :_tenant_id ";
}

/**
 * Agregar tenant_id a un array de parámetros
 */
function withTenant(array $params = [])
{
    $params[':_tenant_id'] = getTenantId();
    return $params;
}

/**
 * Ejecutar query segura con tenant scope
 * @param string $sql Query con placeholders
 * @param array $params Parámetros (sin tenant_id, se agrega auto)
 * @param bool $addTenant Si se agrega tenant automáticamente
 * @return PDOStatement
 */
function queryTenant($sql, array $params = [], $addTenant = true)
{
    $conn = getConnection();
    if ($addTenant) {
        $params = withTenant($params);
    }
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}
