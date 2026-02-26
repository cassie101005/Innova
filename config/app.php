<?php
/**
 * InnovaPOS - Configuración Global
 * Sistema POS Inteligente SaaS para PyMES
 */

// ============================================================
// Entorno
// ============================================================
define('APP_ENV', 'development'); // 'development' | 'production'

// Zona horaria
date_default_timezone_set('America/Mexico_City');

// ============================================================
// Base de Datos
// ============================================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'innova_saas');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// ============================================================
// Aplicación
// ============================================================
define('APP_NAME', 'InnovaPOS');
define('APP_VERSION', '2.0.0');
define('APP_URL', 'http://localhost/innova');
define('APP_ROOT', dirname(__DIR__));

// ============================================================
// Agente IA
// ============================================================
define('IA_API_KEY', '');
define('IA_API_URL', 'https://api.openai.com/v1/chat/completions');
define('IA_MODEL', 'gpt-4o-mini');

// ============================================================
// Seguridad — Sesiones
// ============================================================
define('SESSION_LIFETIME', 3600);       // 1 hora
define('SESSION_REGENERATE', 300);      // Regenerar ID cada 5 min
define('SESSION_NAME', 'INNOVA_SESS');

// ============================================================
// Seguridad — Rate Limiting
// ============================================================
define('LOGIN_MAX_ATTEMPTS', 5);        // Intentos antes de lockout
define('LOGIN_LOCKOUT_MINUTES', 15);    // Minutos de bloqueo
define('RATE_LIMIT_REQUESTS', 60);      // Requests por ventana
define('RATE_LIMIT_WINDOW', 60);        // Ventana en segundos

// ============================================================
// Seguridad — Password Policy
// ============================================================
define('PASS_MIN_LENGTH', 8);
define('PASS_REQUIRE_UPPER', true);
define('PASS_REQUIRE_LOWER', true);
define('PASS_REQUIRE_NUMBER', true);
define('PASS_REQUIRE_SPECIAL', true);

// ============================================================
// Seguridad — CSRF
// ============================================================
define('CSRF_TOKEN_NAME', 'csrf_token');
define('CSRF_HEADER_NAME', 'X-CSRF-Token');

// ============================================================
// Límites
// ============================================================
define('MAX_REQUEST_SIZE', 2 * 1024 * 1024); // 2 MB
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5 MB
define('ALLOWED_UPLOAD_TYPES', ['image/jpeg', 'image/png', 'image/webp']);

// ============================================================
// Sesión segura
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.use_strict_mode', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
    ini_set('session.cookie_lifetime', SESSION_LIFETIME);
    session_name(SESSION_NAME);

    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        ini_set('session.cookie_secure', 1);
    }

    session_start();
}

// ============================================================
// Manejo de errores
// ============================================================
if (APP_ENV === 'production') {
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', APP_ROOT . '/logs/error.log');
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
} else {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
}
