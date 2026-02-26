<?php
/**
 * InnovaPOS — Entry Point / Router Seguro
 * Con protección CSRF, headers de seguridad, page whitelist, y RBAC
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/security.php';

// ============================================================
// 1. Security Headers
// ============================================================
sendSecurityHeaders();

// ============================================================
// 2. Session Hardening
// ============================================================
if (isLoggedIn()) {
    if (!checkSessionExpiry()) {
        header('Location: ?page=login&expired=1');
        exit;
    }
    regenerateSessionIfNeeded();
}

// ============================================================
// 3. Page Whitelist (anti path traversal)
// ============================================================
$page = sanitizePage($_GET['page'] ?? 'dashboard');
$action = preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['action'] ?? '');

// ============================================================
// 4. Authentication Guard
// ============================================================
$publicPages = ['login', 'register'];

if (!in_array($page, $publicPages, true) && !isLoggedIn()) {
    header('Location: ?page=login');
    exit;
}

if ($page === 'login' && isLoggedIn()) {
    header('Location: ?page=dashboard');
    exit;
}

// ============================================================
// 5. Authorization Guard (RBAC)
// ============================================================
if (isLoggedIn() && !in_array($page, $publicPages, true)) {
    $perm = getPagePermission($page);
    if ($perm) {
        requirePermission($perm[0], $perm[1]);
    }
}

// ============================================================
// 6. CSRF Protection on POST
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isAjaxRequest()) {
    requireCsrf();
}

// ============================================================
// 7. Rate Limiting (general)
// ============================================================
$clientIP = getClientIP();
if (!checkRateLimit('ip:' . $clientIP, 'http', RATE_LIMIT_REQUESTS, RATE_LIMIT_WINDOW)) {
    http_response_code(429);
    die('<h2>429 — Demasiadas solicitudes</h2><p>Has excedido el límite de solicitudes. Intenta de nuevo en un momento.</p>');
}

// ============================================================
// 8. Process Logout
// ============================================================
if ($page === 'logout') {
    require_once __DIR__ . '/controladores/AuthController.php';
    procesarLogout();
    exit;
}

// ============================================================
// 9. Process Controller Actions
// ============================================================
$mensaje = null;

switch ($page) {
    case 'login':
        require_once __DIR__ . '/controladores/AuthController.php';
        $mensaje = procesarLogin();
        break;

    case 'register':
        require_once __DIR__ . '/controladores/AuthController.php';
        $mensaje = procesarRegistro();
        break;

    case 'productos':
        if ($action) {
            requirePermission('productos', $action === 'eliminar' ? 'eliminar' : ($action === 'editar' ? 'editar' : 'crear'));
            require_once __DIR__ . '/controladores/ProductoController.php';
            $mensaje = procesarProducto($action);
        }
        break;

    case 'clientes':
        if ($action) {
            requirePermission('clientes', $action === 'eliminar' ? 'eliminar' : ($action === 'editar' ? 'editar' : 'crear'));
        }
        break;

    case 'proveedores':
        if ($action) {
            requirePermission('proveedores', $action === 'eliminar' ? 'eliminar' : ($action === 'editar' ? 'editar' : 'crear'));
        }
        break;
}

// ============================================================
// 10. Render Layout
// ============================================================
if ($page === 'login') {
    include __DIR__ . '/vistas/auth/login.php';
} elseif ($page === 'register') {
    include __DIR__ . '/vistas/auth/register.php';
} else {
    include __DIR__ . '/vistas/layout/header.php';
    include __DIR__ . '/vistas/layout/sidebar.php';

    echo '<main class="main-content" id="main-content">';

    $vistaPath = __DIR__ . '/vistas/' . $page . '/index.php';
    if (file_exists($vistaPath)) {
        include $vistaPath;
    } else {
        echo '<div class="container"><div class="empty-state"><div class="empty-state__icon">🔍</div><div class="empty-state__title">Página no encontrada</div><p class="empty-state__text">La sección solicitada no existe.</p><a href="?page=dashboard" class="btn btn--primary btn--sm">Ir al Dashboard</a></div></div>';
    }

    echo '</main>';
    include __DIR__ . '/vistas/layout/footer.php';
}
