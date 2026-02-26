<?php
/**
 * InnovaPOS — Controlador de Autenticación Seguro
 * Rate limiting, lockout progresivo, audit logging, session hardening
 */
require_once dirname(__DIR__) . '/modelos/UsuarioModelo.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/security.php';

/**
 * Procesar login con todas las protecciones
 */
function procesarLogin()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST')
        return null;

    // Validar CSRF en login
    if (!validateCsrfToken()) {
        return ['error' => 'Sesión expirada. Recarga la página e intenta de nuevo.'];
    }

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    // ---- Validación de entrada ----
    $v = new Validator($_POST);
    $v->required('email', 'Correo electrónico')
        ->email('email', 'Correo electrónico')
        ->maxLength('email', 150, 'Correo')
        ->required('password', 'Contraseña');

    if (!$v->isValid()) {
        logLoginAttempt($email, false);
        return ['error' => $v->firstError()];
    }

    // ---- Rate Limiting por IP ----
    $ip = getClientIP();
    if (!checkRateLimit('login_ip:' . $ip, 'login', LOGIN_MAX_ATTEMPTS * 3, LOGIN_LOCKOUT_MINUTES * 60)) {
        logLoginAttempt($email, false);
        return ['error' => 'Demasiados intentos desde esta IP. Espera ' . LOGIN_LOCKOUT_MINUTES . ' minutos.'];
    }

    // ---- Rate Limiting por email ----
    if (!checkRateLimit('login_email:' . $email, 'login', LOGIN_MAX_ATTEMPTS, LOGIN_LOCKOUT_MINUTES * 60)) {
        logLoginAttempt($email, false);
        return ['error' => 'Cuenta bloqueada temporalmente por múltiples intentos. Espera ' . LOGIN_LOCKOUT_MINUTES . ' minutos.'];
    }

    // ---- Verificar lockout en BD ----
    $usuario = getUsuarioByEmail($email);
    if ($usuario && $usuario['bloqueado_hasta'] && strtotime($usuario['bloqueado_hasta']) > time()) {
        $minRestantes = ceil((strtotime($usuario['bloqueado_hasta']) - time()) / 60);
        logLoginAttempt($email, false);
        return ['error' => "Cuenta bloqueada. Intenta de nuevo en $minRestantes minutos."];
    }

    // ---- Verificar credenciales ----
    $resultado = loginUsuario($email, $password);

    if (!$resultado) {
        logLoginAttempt($email, false);

        // Incrementar intentos fallidos en BD
        if ($usuario) {
            incrementLoginAttempts($usuario['id']);
        }

        // Mensaje genérico de seguridad — no revelar si el email existe
        return ['error' => 'Credenciales incorrectas'];
    }

    // ---- Login exitoso ----
    logLoginAttempt($email, true);

    // Regenerar sesión para prevenir session fixation
    session_regenerate_id(true);

    // Establecer datos de sesión
    $_SESSION['usuario_id'] = $resultado['id'];
    $_SESSION['usuario_nombre'] = $resultado['nombre'];
    $_SESSION['usuario_email'] = $resultado['email'];
    $_SESSION['usuario_rol'] = $resultado['rol_nombre'];
    $_SESSION['usuario_rol_id'] = $resultado['rol_id'];
    $_SESSION['tenant_id'] = $resultado['tenant_id'];
    $_SESSION['_last_activity'] = time();
    $_SESSION['_last_regenerate'] = time();
    $_SESSION['_user_ip'] = $ip;

    // Cargar permisos RBAC en sesión
    loadUserPermissions($resultado['rol_id']);

    // Reset lockout
    resetLoginAttempts($resultado['id']);

    // Audit log
    auditLog('login', 'usuarios', $resultado['id']);

    redirect('?page=dashboard');
}

/**
 * Procesar logout seguro
 */
function procesarLogout()
{
    if (isLoggedIn()) {
        auditLog('logout', 'usuarios', $_SESSION['usuario_id'] ?? null);
    }

    // Destruir sesión completamente
    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    session_destroy();
    redirect('?page=login');
}

/**
 * Procesar registro público de nueva cuenta/tenant
 */
function procesarRegistro()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST')
        return null;

    if (!validateCsrfToken()) {
        return ['error' => 'Sesión expirada. Recarga la página e intenta de nuevo.'];
    }

    $empresa = trim($_POST['empresa'] ?? '');
    $nombre = trim($_POST['nombre'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    // ---- Validación de entrada ----
    $v = new Validator($_POST);
    $v->required('empresa', 'Nombre de Empresa')
        ->maxLength('empresa', 150)
        ->required('nombre', 'Nombre Completo')
        ->maxLength('nombre', 100)
        ->required('email', 'Correo electrónico')
        ->email('email')
        ->maxLength('email', 150)
        ->required('password', 'Contraseña');

    if (!$v->isValid()) {
        return ['error' => $v->firstError()];
    }

    // ---- Validar Password Policy ----
    $pwErrors = validatePassword($password);
    if (!empty($pwErrors)) {
        return ['error' => $pwErrors[0]];
    }

    try {
        $conn = getConnection();

        // Verificar si el email ya existe en todo el sistema
        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE email = :email");
        $stmt->execute([':email' => $email]);
        if ($stmt->fetch()) {
            return ['error' => 'El correo electrónico ya está registrado. Por favor, inicia sesión.'];
        }

        // ---- TRANSACCIÓN DE REGISTRO ----
        $conn->beginTransaction();

        // 1. Crear Tenant
        $stmt = $conn->prepare("INSERT INTO tenants (nombre, plan, activo) VALUES (:nombre, 'basico', 1)");
        $stmt->execute([':nombre' => sanitize($empresa)]);
        $tenantId = $conn->lastInsertId();

        // 2. Crear Rol Admin para el Tenant
        $stmt = $conn->prepare("INSERT INTO roles (tenant_id, nombre) VALUES (:tenant_id, 'admin')");
        $stmt->execute([':tenant_id' => $tenantId]);
        $rolId = $conn->lastInsertId();

        // 3. Obtener todos los permisos del sistema
        $stmt = $conn->query("SELECT id FROM permisos");
        $permisosIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // 4. Asignar todos los permisos al Rol Admin
        if (!empty($permisosIds)) {
            $insertPermsQuery = "INSERT INTO rol_permisos (rol_id, permiso_id) VALUES ";
            $insertValues = [];
            $params = [];
            foreach ($permisosIds as $i => $pid) {
                $insertValues[] = "(:rol{$i}, :perm{$i})";
                $params[":rol{$i}"] = $rolId;
                $params[":perm{$i}"] = $pid;
            }
            $stmt = $conn->prepare($insertPermsQuery . implode(', ', $insertValues));
            $stmt->execute($params);
        }

        // 5. Hash Password & Crear Usuario
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = $conn->prepare("INSERT INTO usuarios (tenant_id, rol_id, nombre, email, password, activo) 
                                VALUES (:tenant_id, :rol_id, :nombre, :email, :password, 1)");
        $stmt->execute([
            ':tenant_id' => $tenantId,
            ':rol_id' => $rolId,
            ':nombre' => sanitize($nombre),
            ':email' => $email,
            ':password' => $hashedPassword
        ]);
        $userId = $conn->lastInsertId();

        $conn->commit();

        // ---- Registro OK: Forzar inicio de sesión automático ----
        session_regenerate_id(true);
        $_SESSION['usuario_id'] = $userId;
        $_SESSION['usuario_nombre'] = $nombre;
        $_SESSION['usuario_email'] = $email;
        $_SESSION['usuario_rol'] = 'admin';
        $_SESSION['usuario_rol_id'] = $rolId;
        $_SESSION['tenant_id'] = $tenantId;
        $_SESSION['_last_activity'] = time();
        $_SESSION['_last_regenerate'] = time();
        $_SESSION['_user_ip'] = getClientIP();

        loadUserPermissions($rolId);
        auditLog('tenant_register', 'tenants', $tenantId);
        auditLog('user_register', 'usuarios', $userId);

        redirect('?page=dashboard');

    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        logError('Error en registro SaaS: ' . $e->getMessage());
        return ['error' => 'Ocurrió un error creando tu cuenta. Intenta de nuevo.'];
    }
}

