<?php
/**
 * InnovaPOS — Módulo de Seguridad
 * CSRF, Headers, Rate Limiting, Validación, Auditoría
 */

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/conexion/database.php';

// ============================================================
// SECURITY HEADERS
// ============================================================

/**
 * Enviar encabezados de seguridad HTTP
 */
function sendSecurityHeaders()
{
    // Prevenir clickjacking
    header('X-Frame-Options: DENY');
    // Prevenir XSS por sniffing de tipo
    header('X-Content-Type-Options: nosniff');
    // Controlar referrer
    header('Referrer-Policy: strict-origin-when-cross-origin');
    // Política de permisos
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    // CSP — Content Security Policy
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self' https://api.openai.com;");
    // Cache control para páginas autenticadas
    if (isLoggedIn()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }
}

// ============================================================
// CSRF PROTECTION
// ============================================================

/**
 * Generar token CSRF y almacenarlo en sesión
 */
function generateCsrfToken()
{
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * Obtener HTML del campo hidden CSRF
 */
function csrfField()
{
    $token = generateCsrfToken();
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Validar token CSRF en request POST
 * @return bool
 */
function validateCsrfToken()
{
    $token = $_POST[CSRF_TOKEN_NAME]
        ?? $_SERVER['HTTP_' . str_replace('-', '_', strtoupper(CSRF_HEADER_NAME))]
        ?? '';

    if (empty($token) || empty($_SESSION[CSRF_TOKEN_NAME])) {
        return false;
    }

    return hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

/**
 * Verificar CSRF — abortar si inválido
 */
function requireCsrf()
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !validateCsrfToken()) {
        http_response_code(403);
        if (isAjaxRequest()) {
            jsonResponse(['success' => false, 'message' => 'Token de seguridad inválido. Recarga la página.'], 403);
        }
        die('<h2>403 — Solicitud rechazada</h2><p>Token de seguridad inválido. <a href="javascript:location.reload()">Recargar página</a>.</p>');
    }
}

/**
 * Detectar request AJAX
 */
if (!function_exists('isAjaxRequest')) {
    function isAjaxRequest()
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
            || (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false);
    }
}

// ============================================================
// RATE LIMITING
// ============================================================

/**
 * Verificar rate limit
 * @param string $clave Identificador (IP o user:ID)
 * @param string $accion Tipo de acción
 * @param int $max Máximo de intentos
 * @param int $ventanaSeg Ventana en segundos
 * @return bool true si permitido, false si limite excedido
 */
function checkRateLimit($clave, $accion, $max = null, $ventanaSeg = null)
{
    $max = $max ?? RATE_LIMIT_REQUESTS;
    $ventanaSeg = $ventanaSeg ?? RATE_LIMIT_WINDOW;

    try {
        $conn = getConnection();

        // Limpiar registros viejos
        $conn->prepare("DELETE FROM rate_limits WHERE ventana < DATE_SUB(NOW(), INTERVAL :seg SECOND)")
            ->execute([':seg' => $ventanaSeg * 2]);

        // Contar intentos en la ventana
        $stmt = $conn->prepare(
            "SELECT SUM(intentos) AS total FROM rate_limits
             WHERE clave = :clave AND accion = :accion AND ventana >= DATE_SUB(NOW(), INTERVAL :seg SECOND)"
        );
        $stmt->execute([':clave' => $clave, ':accion' => $accion, ':seg' => $ventanaSeg]);
        $total = (int) ($stmt->fetch()['total'] ?? 0);

        if ($total >= $max) {
            return false;
        }

        // Registrar intento
        $conn->prepare(
            "INSERT INTO rate_limits (clave, accion, intentos, ventana) VALUES (:clave, :accion, 1, NOW())
             ON DUPLICATE KEY UPDATE intentos = intentos + 1"
        )->execute([':clave' => $clave, ':accion' => $accion]);

        return true;
    } catch (Exception $e) {
        logError('Rate limit error: ' . $e->getMessage());
        return true; // Fail open para no bloquear el sistema
    }
}

/**
 * Obtener IP del cliente
 */
function getClientIP()
{
    $headers = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
    foreach ($headers as $h) {
        if (!empty($_SERVER[$h])) {
            $ip = explode(',', $_SERVER[$h])[0];
            $ip = trim($ip);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    return '0.0.0.0';
}

// ============================================================
// AUDIT LOGGING
// ============================================================

/**
 * Registrar acción en audit log
 */
function auditLog($accion, $tabla = null, $registroId = null, $datosBefore = null, $datosAfter = null)
{
    try {
        $conn = getConnection();
        $stmt = $conn->prepare(
            "INSERT INTO audit_logs (tenant_id, usuario_id, accion, tabla, registro_id, datos_antes, datos_despues, ip, user_agent)
             VALUES (:tenant, :user, :accion, :tabla, :reg, :antes, :despues, :ip, :ua)"
        );
        $stmt->execute([
            ':tenant' => $_SESSION['tenant_id'] ?? null,
            ':user' => $_SESSION['usuario_id'] ?? null,
            ':accion' => $accion,
            ':tabla' => $tabla,
            ':reg' => $registroId,
            ':antes' => $datosBefore ? json_encode($datosBefore, JSON_UNESCAPED_UNICODE) : null,
            ':despues' => $datosAfter ? json_encode($datosAfter, JSON_UNESCAPED_UNICODE) : null,
            ':ip' => getClientIP(),
            ':ua' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
        ]);
    } catch (Exception $e) {
        logError('Audit log error: ' . $e->getMessage());
    }
}

/**
 * Registrar intento de login
 */
function logLoginAttempt($email, $exitoso)
{
    try {
        $conn = getConnection();
        $stmt = $conn->prepare("INSERT INTO login_attempts (email, ip, exitoso) VALUES (:email, :ip, :ok)");
        $stmt->execute([':email' => $email, ':ip' => getClientIP(), ':ok' => $exitoso ? 1 : 0]);
    } catch (Exception $e) {
        logError('Login attempt log error: ' . $e->getMessage());
    }
}

// ============================================================
// PASSWORD POLICY
// ============================================================

/**
 * Validar que la contraseña cumple la política
 * @return array Errores encontrados (vacío si cumple)
 */
function validatePassword($password)
{
    $errors = [];

    if (strlen($password) < PASS_MIN_LENGTH) {
        $errors[] = 'La contraseña debe tener al menos ' . PASS_MIN_LENGTH . ' caracteres';
    }
    if (PASS_REQUIRE_UPPER && !preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Debe contener al menos una letra mayúscula';
    }
    if (PASS_REQUIRE_LOWER && !preg_match('/[a-z]/', $password)) {
        $errors[] = 'Debe contener al menos una letra minúscula';
    }
    if (PASS_REQUIRE_NUMBER && !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Debe contener al menos un número';
    }
    if (PASS_REQUIRE_SPECIAL && !preg_match('/[^a-zA-Z0-9]/', $password)) {
        $errors[] = 'Debe contener al menos un carácter especial (!@#$%...)';
    }

    return $errors;
}

// ============================================================
// INPUT VALIDATION CLASS
// ============================================================

class Validator
{
    private $errors = [];
    private $data = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /**
     * Validar campo requerido
     */
    public function required($field, $label = null)
    {
        $label = $label ?? $field;
        if (empty(trim($this->data[$field] ?? ''))) {
            $this->errors[$field] = "$label es obligatorio";
        }
        return $this;
    }

    /**
     * Validar email
     */
    public function email($field, $label = null)
    {
        $label = $label ?? $field;
        $val = trim($this->data[$field] ?? '');
        if (!empty($val) && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = "$label no es un email válido";
        }
        return $this;
    }

    /**
     * Validar longitud máxima
     */
    public function maxLength($field, $max, $label = null)
    {
        $label = $label ?? $field;
        $val = trim($this->data[$field] ?? '');
        if (mb_strlen($val) > $max) {
            $this->errors[$field] = "$label no puede exceder $max caracteres";
        }
        return $this;
    }

    /**
     * Validar longitud mínima
     */
    public function minLength($field, $min, $label = null)
    {
        $label = $label ?? $field;
        $val = trim($this->data[$field] ?? '');
        if (!empty($val) && mb_strlen($val) < $min) {
            $this->errors[$field] = "$label debe tener al menos $min caracteres";
        }
        return $this;
    }

    /**
     * Validar numérico positivo
     */
    public function numeric($field, $label = null)
    {
        $label = $label ?? $field;
        $val = $this->data[$field] ?? '';
        if ($val !== '' && (!is_numeric($val) || floatval($val) < 0)) {
            $this->errors[$field] = "$label debe ser un número positivo";
        }
        return $this;
    }

    /**
     * Validar entero positivo
     */
    public function integer($field, $label = null)
    {
        $label = $label ?? $field;
        $val = $this->data[$field] ?? '';
        if ($val !== '' && (!ctype_digit(strval($val)) || intval($val) < 0)) {
            $this->errors[$field] = "$label debe ser un número entero positivo";
        }
        return $this;
    }

    /**
     * Validar RFC mexicano
     */
    public function rfc($field, $label = null)
    {
        $label = $label ?? 'RFC';
        $val = strtoupper(trim($this->data[$field] ?? ''));
        if (!empty($val) && !preg_match('/^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}$/', $val)) {
            $this->errors[$field] = "$label no tiene formato válido";
        }
        return $this;
    }

    /**
     * Validar teléfono (10 dígitos MX)
     */
    public function phone($field, $label = null)
    {
        $label = $label ?? 'Teléfono';
        $val = preg_replace('/[^0-9]/', '', $this->data[$field] ?? '');
        if (!empty($val) && (strlen($val) < 10 || strlen($val) > 15)) {
            $this->errors[$field] = "$label debe tener entre 10 y 15 dígitos";
        }
        return $this;
    }

    /**
     * Validar precio (monto monetario)
     */
    public function money($field, $label = null)
    {
        $label = $label ?? $field;
        $val = $this->data[$field] ?? '';
        if ($val !== '' && (!is_numeric($val) || floatval($val) < 0 || floatval($val) > 9999999.99)) {
            $this->errors[$field] = "$label debe ser un monto válido (0 – 9,999,999.99)";
        }
        return $this;
    }

    /**
     * Validar que valor está en un set permitido
     */
    public function inSet($field, array $allowed, $label = null)
    {
        $label = $label ?? $field;
        $val = $this->data[$field] ?? '';
        if (!empty($val) && !in_array($val, $allowed, true)) {
            $this->errors[$field] = "$label contiene un valor no permitido";
        }
        return $this;
    }

    /**
     * Validar fecha
     */
    public function date($field, $format = 'Y-m-d', $label = null)
    {
        $label = $label ?? $field;
        $val = trim($this->data[$field] ?? '');
        if (!empty($val)) {
            $d = DateTime::createFromFormat($format, $val);
            if (!$d || $d->format($format) !== $val) {
                $this->errors[$field] = "$label no es una fecha válida (formato: $format)";
            }
        }
        return $this;
    }

    /**
     * ¿Es válido?
     */
    public function isValid()
    {
        return empty($this->errors);
    }

    /**
     * Obtener errores
     */
    public function getErrors()
    {
        return $this->errors;
    }

    /**
     * Obtener primer error como string
     */
    public function firstError()
    {
        return reset($this->errors) ?: '';
    }

    /**
     * Obtener valor sanitizado
     */
    public function getValue($field, $default = '')
    {
        return htmlspecialchars(trim($this->data[$field] ?? $default), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Obtener valor como float
     */
    public function getFloat($field, $default = 0.0)
    {
        return floatval($this->data[$field] ?? $default);
    }

    /**
     * Obtener valor como int
     */
    public function getInt($field, $default = 0)
    {
        return intval($this->data[$field] ?? $default);
    }
}

// ============================================================
// SESSION HARDENING
// ============================================================

/**
 * Regenerar ID de sesión periódicamente
 */
function regenerateSessionIfNeeded()
{
    $now = time();
    if (!isset($_SESSION['_last_regenerate'])) {
        $_SESSION['_last_regenerate'] = $now;
    }
    if ($now - $_SESSION['_last_regenerate'] > SESSION_REGENERATE) {
        session_regenerate_id(true);
        $_SESSION['_last_regenerate'] = $now;
    }
}

/**
 * Verificar expiración de sesión
 */
function checkSessionExpiry()
{
    if (isset($_SESSION['_last_activity'])) {
        if (time() - $_SESSION['_last_activity'] > SESSION_LIFETIME) {
            session_unset();
            session_destroy();
            session_start();
            return false;
        }
    }
    $_SESSION['_last_activity'] = time();
    return true;
}

// ============================================================
// ERROR HANDLING
// ============================================================

/**
 * Registrar error en log interno
 */
function logError($message, $context = [])
{
    $logDir = APP_ROOT . '/logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0750, true);
    }

    $entry = '[' . date('Y-m-d H:i:s') . '] '
        . '[' . getClientIP() . '] '
        . $message;

    if (!empty($context)) {
        // Never log passwords or tokens
        $safe = array_diff_key($context, array_flip(['password', 'token', 'api_key', 'csrf_token']));
        $entry .= ' | Context: ' . json_encode($safe, JSON_UNESCAPED_UNICODE);
    }

    $entry .= PHP_EOL;
    @file_put_contents($logDir . '/app.log', $entry, FILE_APPEND | LOCK_EX);
}

/**
 * Global exception handler
 */
function globalExceptionHandler($e)
{
    logError('Uncaught exception: ' . $e->getMessage(), [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
    ]);

    if (APP_ENV === 'production') {
        http_response_code(500);
        if (isAjaxRequest()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
        } else {
            echo '<h2>500 — Error Interno</h2><p>Ha ocurrido un error. Inténtalo de nuevo más tarde.</p>';
        }
    } else {
        throw $e;  // Let dev see the error
    }
    exit;
}

// Register the handler in production
if (APP_ENV === 'production') {
    set_exception_handler('globalExceptionHandler');
}

// ============================================================
// PAGE WHITELIST — prevent path traversal
// ============================================================

/**
 * Validar que la página solicitada es válida
 */
function sanitizePage($page)
{
    $allowed = [
        'dashboard',
        'productos',
        'ventas',
        'compras',
        'inventario',
        'clientes',
        'proveedores',
        'ia',
        'login',
        'register',
        'logout',
        'usuarios'
    ];

    // Solo caracteres alfanuméricos y guiones bajos
    $page = preg_replace('/[^a-zA-Z0-9_]/', '', $page);

    if (!in_array($page, $allowed, true)) {
        return 'dashboard';
    }

    return $page;
}
