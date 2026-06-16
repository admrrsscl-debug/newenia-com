<?php
/**
 * Configuración unificada — Newenia Platform
 * Integra Newenia Spots + PromptMaster Academy
 */

// Headers de seguridad
if (!headers_sent()) {
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('X-XSS-Protection: 1; mode=block');
}

// Ruta base
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}

// Entorno
if (isset($_SERVER['HTTP_HOST'])) {
    $host = $_SERVER['HTTP_HOST'];
    if (strpos($host, 'localhost') !== false || strpos($host, '127.0.0.1') !== false) {
        define('ENVIRONMENT', 'development');
    } else {
        define('ENVIRONMENT', 'production');
    }
} else {
    define('ENVIRONMENT', 'development');
}

// Debug
if (ENVIRONMENT === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    define('DB_USER', 'root');
    define('DB_PASS', '');
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    define('DB_USER', 'newenia_user');
    define('DB_PASS', 'secure_password_here');
}

define('DB_HOST', 'localhost');
define('DB_NAME', 'newenia_com');
define('SITE_NAME', 'Newenia');
define('SITE_URL', 'https://newenia.cl');
define('SITE_EMAIL', 'hola@newenia.cl');
define('BASE_PATH', dirname(__DIR__));
define('CURRENCY', 'USD');

// Timezone
date_default_timezone_set('America/Santiago');

// Sesión
if (session_status() === PHP_SESSION_NONE) {
    if (ENVIRONMENT === 'production') {
        ini_set('session.cookie_secure', 1);
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_samesite', 'Strict');
    }
}

// Newenia Spots - constantes heredadas
define('BASE_PRICE', 30);
define('FEATURE_PRICE', 5);
define('BUSINESS_PRICE', 10);
define('STUDENT_DISCOUNT', 0.7);
define('MAX_QUEUE_SIZE', 25);
define('AVG_INSTALL_TIME', 25);
define('MAX_WAIT_TIME', 120);
define('WHATSAPP_ENABLED', true);
define('EMAIL_ENABLED', true);
define('SESSION_TIMEOUT', 3600);
define('LOGIN_ATTEMPTS', 5);
define('MAX_FILE_SIZE', 5242880);
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('LOG_PATH', __DIR__ . '/../logs/');
define('ERROR_LOG', LOG_PATH . 'errors/error.log');
define('API_KEY', 'newenia_api_' . md5(SITE_URL . date('Y-m')));

// Redes sociales
define('TWITTER_URL', 'https://twitter.com/newenia');
define('INSTAGRAM_URL', 'https://instagram.com/newenia');
define('TIKTOK_URL', 'https://tiktok.com/@newenia');
define('LINKEDIN_URL', 'https://linkedin.com/company/newenia');
define('WHATSAPP_NUMBER', '56985710670');

// PayPal (para Fase 2)
define('PAYPAL_CLIENT_ID', '');
define('PAYPAL_SECRET', '');
define('PAYPAL_MODE', 'sandbox'); // sandbox | live

// Mercado Pago (para Fase 3)
define('MERCADOPAGO_ACCESS_TOKEN', '');
define('MERCADOPAGO_PUBLIC_KEY', '');

// Planes de precios
define('PLAN_MONTHLY_PRICE', 9.99);
define('PLAN_YEARLY_PRICE', 99.99);
define('PLAN_MONTHLY_NAME', 'Premium Mensual');
define('PLAN_YEARLY_NAME', 'Premium Anual');

// Niveles de acceso
define('ACCESS_FREE', 'free');
define('ACCESS_PREMIUM', 'premium');
define('ACCESS_ADMIN', 'admin');

// Autoload
spl_autoload_register(function ($class_name) {
    $class_file = __DIR__ . '/classes/' . $class_name . '.php';
    if (file_exists($class_file)) require_once $class_file;
});

// Funciones helper
function log_error($error, $type = 'ERROR') {
    $timestamp = date('Y-m-d H:i:s');
    $log_message = "[$timestamp] [$type] $error" . PHP_EOL;
    if (!is_dir(dirname(ERROR_LOG))) mkdir(dirname(ERROR_LOG), 0755, true);
    file_put_contents(ERROR_LOG, $log_message, FILE_APPEND);
}

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
