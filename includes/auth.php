<?php
/**
 * Authentication System — Newenia Platform
 * Soporta roles (admin, installer, client) + niveles de acceso (free, premium)
 */

defined('ROOT_PATH') or die('Direct access not allowed');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Funciones de autenticación básica ──

function is_authenticated() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

function has_role($role) {
    return is_authenticated() && $_SESSION['user_role'] === $role;
}

function is_admin()    { return has_role('admin'); }
function is_installer(){ return has_role('installer'); }
function is_client()   { return has_role('client'); }

function get_current_user() {
    if (!is_authenticated()) return null;
    return db_fetch("SELECT * FROM users WHERE id = ? AND status = 'active'", [$_SESSION['user_id']]);
}

// ── Niveles de acceso (Premium / Free) ──

function get_user_access_level() {
    if (!is_authenticated()) return ACCESS_FREE;
    if ($_SESSION['user_role'] === 'admin') return ACCESS_ADMIN;
    return $_SESSION['access_level'] ?? ACCESS_FREE;
}

function has_access($required_level) {
    if (!is_authenticated()) return false;

    $level = get_user_access_level();
    if ($level === ACCESS_ADMIN) return true;
    if ($level === ACCESS_PREMIUM) {
        // Verificar expiración
        if (!isset($_SESSION['access_expires_at']) || $_SESSION['access_expires_at'] === null) {
            return true; // vitalicio / sin expiración
        }
        return strtotime($_SESSION['access_expires_at']) > time();
    }
    return false; // free
}

function require_access($required_level = ACCESS_PREMIUM, $redirect_url = 'login.php') {
    if (!is_authenticated()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header("Location: $redirect_url");
        exit;
    }
    if (!has_access($required_level)) {
        header("Location: pricing.php");
        exit;
    }
}

// ── Login / Logout ──

function login_user($email, $password) {
    if (!check_login_attempts($email)) return false;

    $user = db_fetch("SELECT * FROM users WHERE email = ? AND status = 'active'", [$email]);
    if (!$user || !password_verify($password, $user['password_hash'])) {
        log_failed_login_attempt($email);
        return false;
    }

    session_regenerate_id(true);

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['logged_in'] = true;
    $_SESSION['login_time'] = time();
    $_SESSION['access_level'] = $user['access_level'] ?? ACCESS_FREE;
    $_SESSION['access_expires_at'] = $user['access_expires_at'] ?? null;

    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    clear_failed_login_attempts($email);
    log_user_activity($user['id'], 'login_success', 'Inicio de sesión exitoso');

    // Actualizar último login
    db_update('users', ['last_login' => date('Y-m-d H:i:s')], 'id = ?', [$user['id']]);
    db_update('users', ['updated_at' => date('Y-m-d H:i:s')], 'id = ?', [$user['id']]);

    return $user;
}

function logout_user() {
    if (is_authenticated()) {
        log_user_activity($_SESSION['user_id'], 'logout', 'Cierre de sesión');
    }
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}

// ── Registro ──

function register_user($user_data) {
    if (!function_exists('get_user_by_email')) require_once __DIR__ . '/database.php';

    $required = ['email', 'password', 'full_name'];
    foreach ($required as $field) {
        if (empty($user_data[$field])) return false;
    }

    if (!filter_var($user_data['email'], FILTER_VALIDATE_EMAIL)) return false;
    if (db_exists('users', 'email = ?', [$user_data['email']])) return false;

    $data = [
        'email' => $user_data['email'],
        'password_hash' => password_hash($user_data['password'], PASSWORD_DEFAULT),
        'full_name' => $user_data['full_name'],
        'phone' => $user_data['phone'] ?? '',
        'role' => 'client',
        'access_level' => ACCESS_FREE,
        'status' => 'active',
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s')
    ];

    $user_id = db_insert('users', $data);
    if (!$user_id) return false;

    log_user_activity($user_id, 'registration', 'Nuevo usuario registrado');

    // Auto-login
    $user = db_fetch("SELECT * FROM users WHERE id = ?", [$user_id]);
    if ($user) {
        login_user($user_data['email'], $user_data['password']);
    }

    return $user;
}

// ── Rate limiting ──

function check_login_attempts($email) {
    $max_attempts = defined('LOGIN_ATTEMPTS') ? LOGIN_ATTEMPTS : 5;
    $lockout_time = 15 * 60;

    $result = db_fetch(
        "SELECT COUNT(*) as attempts FROM login_attempts WHERE email = ? AND attempt_time > DATE_SUB(NOW(), INTERVAL ? SECOND)",
        [$email, $lockout_time]
    );
    $attempts = $result ? (int)$result['attempts'] : 0;
    return $attempts < $max_attempts;
}

function log_failed_login_attempt($email) {
    db_insert('login_attempts', [
        'email' => $email,
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
        'attempt_time' => date('Y-m-d H:i:s')
    ]);
}

function clear_failed_login_attempts($email) {
    db_query("DELETE FROM login_attempts WHERE email = ?", [$email]);
}

// ── CSRF ──

function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ── Middleware ──

function require_auth($redirect_url = 'login.php') {
    if (!is_authenticated()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header("Location: $redirect_url");
        exit;
    }
}

function require_role($role, $redirect_url = 'index.php') {
    require_auth();
    if (!has_role($role)) {
        header("Location: $redirect_url");
        exit;
    }
}

function require_admin($redirect_url = 'index.php') {
    require_role('admin', $redirect_url);
}

// ── Session timeout ──

function check_session_timeout() {
    $timeout = defined('SESSION_TIMEOUT') ? SESSION_TIMEOUT : 3600;
    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > $timeout)) {
        logout_user();
        header("Location: login.php?timeout=1");
        exit;
    }
    $_SESSION['login_time'] = time();
}
check_session_timeout();

// ── Activity log ──

function log_user_activity($user_id, $action, $details = '') {
    return db_insert('user_activity', [
        'user_id' => $user_id,
        'action' => $action,
        'details' => $details,
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
        'created_at' => date('Y-m-d H:i:s')
    ]) !== false;
}

// ── Helpers de Prompt (compatibilidad) ──

/**
 * Alias para que las páginas de Prompt puedan usar $pdo
 * Crea un wrapper PDO sobre la conexión MySQLi existente
 */
function get_pdo() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            log_error("PDO connection failed: " . $e->getMessage());
            if (defined('DEBUG_MODE') && DEBUG_MODE) {
                die("PDO Error: " . $e->getMessage());
            }
            die("Error del sistema.");
        }
    }
    return $pdo;
}
