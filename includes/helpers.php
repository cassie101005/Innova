<?php
/**
 * InnovaPOS — Funciones Helper
 * Utilidades, permisos, formatos
 */

// ============================================================
// AUTENTICACIÓN
// ============================================================

function isLoggedIn()
{
    return isset($_SESSION['usuario_id']) && isset($_SESSION['tenant_id']);
}

function currentUser()
{
    return [
        'id' => $_SESSION['usuario_id'] ?? null,
        'nombre' => $_SESSION['usuario_nombre'] ?? '',
        'email' => $_SESSION['usuario_email'] ?? '',
        'rol' => $_SESSION['usuario_rol'] ?? '',
        'rol_id' => $_SESSION['usuario_rol_id'] ?? null,
        'tenant_id' => $_SESSION['tenant_id'] ?? null,
    ];
}

function isAdmin()
{
    return in_array($_SESSION['usuario_rol'] ?? '', ['admin', 'superadmin'], true);
}

function requireLogin()
{
    if (!isLoggedIn()) {
        redirect('?page=login');
    }
}

// ============================================================
// RBAC — Permisos
// ============================================================

/**
 * Cargar permisos del usuario en sesión
 */
function loadUserPermissions($rol_id)
{
    $conn = getConnection();
    $stmt = $conn->prepare(
        "SELECT p.modulo, p.accion
         FROM rol_permisos rp
         JOIN permisos p ON rp.permiso_id = p.id
         WHERE rp.rol_id = :rol_id"
    );
    $stmt->execute([':rol_id' => $rol_id]);
    $perms = [];
    foreach ($stmt->fetchAll() as $row) {
        $perms[] = $row['modulo'] . '.' . $row['accion'];
    }
    $_SESSION['permisos'] = $perms;
    return $perms;
}

/**
 * Verificar si el usuario tiene un permiso
 * @param string $modulo Ej: 'productos'
 * @param string $accion Ej: 'crear'
 */
function hasPermission($modulo, $accion = 'ver')
{
    $rol = $_SESSION['usuario_rol'] ?? '';
    // Los administradores (globales y de tenant) tienen acceso total a sus respectivos módulos
    if ($rol === 'superadmin' || $rol === 'admin') {
        return true;
    }

    $perms = $_SESSION['permisos'] ?? [];
    return in_array("$modulo.$accion", $perms, true);
}

/**
 * Requerir permiso o abortar con 403
 */
function requirePermission($modulo, $accion = 'ver')
{
    if (!hasPermission($modulo, $accion)) {
        http_response_code(403);
        if (isAjaxRequest()) {
            jsonResponse(['success' => false, 'message' => 'No tienes permisos para esta acción'], 403);
        }
        die('<div style="text-align:center;padding:60px;"><h2>403 — Acceso denegado</h2><p>No tienes permisos para acceder a esta sección.</p><a href="?page=dashboard">Volver al Dashboard</a></div>');
    }
}

/**
 * Mapa de permisos requeridos por página
 */
function getPagePermission($page)
{
    $map = [
        'dashboard' => ['dashboard', 'ver'],
        'productos' => ['productos', 'ver'],
        'ventas' => ['ventas', 'ver'],
        'compras' => ['compras', 'ver'],
        'inventario' => ['inventario', 'ver'],
        'clientes' => ['clientes', 'ver'],
        'proveedores' => ['proveedores', 'ver'],
        'ia' => ['ia', 'ver'],
        'usuarios' => ['usuarios', 'ver'],
    ];
    return $map[$page] ?? null;
}

// ============================================================
// REDIRECT & ROUTING
// ============================================================

function redirect($url)
{
    header("Location: " . APP_URL . "/" . $url);
    exit;
}

// ============================================================
// TENANT
// ============================================================

function currentTenantId()
{
    return $_SESSION['tenant_id'] ?? null;
}

// ============================================================
// FORMATEO
// ============================================================

function formatMoney($amount)
{
    return '$' . number_format(floatval($amount), 2, '.', ',');
}

function formatDate($date)
{
    if (empty($date))
        return '—';
    return date('d/m/Y', strtotime($date));
}

function formatDateTime($date)
{
    if (empty($date))
        return '—';
    return date('d/m/Y H:i', strtotime($date));
}

function generarFolio($prefijo = 'V')
{
    return $prefijo . date('Ymd') . str_pad(random_int(1, 9999), 4, '0', STR_PAD_LEFT);
}

// ============================================================
// SANITIZACIÓN
// ============================================================

function sanitize($input)
{
    if ($input === null)
        return '';
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function sanitizeInt($input)
{
    return intval($input);
}

function sanitizeFloat($input)
{
    return floatval($input);
}

// ============================================================
// JSON RESPONSE
// ============================================================

function jsonResponse($data, $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!function_exists('isAjaxRequest')) {
    function isAjaxRequest()
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
            || (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false);
    }
}
