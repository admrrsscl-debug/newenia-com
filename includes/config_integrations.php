<?php
/**
 * Integration Configuration
 * Newenia Spots - Sistema de Fila Virtual
 * 
 * This file contains configuration for external integrations.
 * For production, these values should be set via environment variables.
 */

// Twilio WhatsApp Configuration
$config['twilio'] = [
    'account_sid' => getenv('TWILIO_ACCOUNT_SID') ?: '',
    'auth_token' => getenv('TWILIO_AUTH_TOKEN') ?: '',
    'from_number' => getenv('TWILIO_WHATSAPP_NUMBER') ?: '+14155238886', // Twilio sandbox number
    'enabled' => getenv('TWILIO_ENABLED') ?: false
];

// SMTP Email Configuration
$config['smtp'] = [
    'host' => getenv('SMTP_HOST') ?: 'smtp.gmail.com',
    'port' => getenv('SMTP_PORT') ?: 587,
    'username' => getenv('SMTP_USERNAME') ?: '',
    'password' => getenv('SMTP_PASSWORD') ?: '',
    'from_email' => getenv('SMTP_FROM_EMAIL') ?: 'notificaciones@newenia.cl',
    'from_name' => getenv('SMTP_FROM_NAME') ?: 'Newenia Spots',
    'enabled' => getenv('SMTP_ENABLED') ?: false
];

// QR Code Configuration
$config['qrcode'] = [
    'library' => getenv('QRCODE_LIBRARY') ?: 'phpqrcode', // phpqrcode, endroid, or fallback
    'size' => getenv('QRCODE_SIZE') ?: 300,
    'margin' => getenv('QRCODE_MARGIN') ?: 10,
    'error_correction' => getenv('QRCODE_ERROR_CORRECTION') ?: 'L' // L, M, Q, H
];

// File Upload Configuration
$config['uploads'] = [
    'max_size' => getenv('UPLOAD_MAX_SIZE') ?: 5242880, // 5MB in bytes
    'allowed_types' => [
        'image/jpeg',
        'image/png',
        'image/gif',
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'text/plain'
    ],
    'upload_path' => __DIR__ . '/../uploads/',
    'qr_codes_path' => __DIR__ . '/../uploads/qr_codes/',
    'resources_path' => __DIR__ . '/../uploads/resources/',
    'temp_path' => __DIR__ . '/../uploads/temp/'
];

// API Configuration
$config['api'] = [
    'rate_limit' => [
        'enabled' => getenv('API_RATE_LIMIT_ENABLED') ?: true,
        'max_requests' => getenv('API_RATE_LIMIT_MAX') ?: 100,
        'period' => getenv('API_RATE_LIMIT_PERIOD') ?: 3600 // 1 hour in seconds
    ],
    'cors' => [
        'enabled' => getenv('API_CORS_ENABLED') ?: true,
        'allowed_origins' => getenv('API_CORS_ORIGINS') ?: ['https://newenia.cl', 'https://www.newenia.cl'],
        'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'],
        'allowed_headers' => ['Content-Type', 'Authorization', 'X-API-Key']
    ]
];

// Notification Configuration
$config['notifications'] = [
    'whatsapp' => [
        'queue_confirmation' => true,
        'queue_start' => true,
        'queue_complete' => true,
        'queue_cancel' => true,
        'test_mode' => getenv('WHATSAPP_TEST_MODE') ?: true
    ],
    'email' => [
        'queue_confirmation' => true,
        'queue_start' => true,
        'queue_complete' => true,
        'queue_cancel' => true,
        'password_reset' => true,
        'welcome' => true,
        'certificate' => true,
        'test_mode' => getenv('EMAIL_TEST_MODE') ?: true
    ]
];

// System Configuration
$config['system'] = [
    'timezone' => getenv('SYSTEM_TIMEZONE') ?: 'America/Santiago',
    'maintenance_mode' => getenv('MAINTENANCE_MODE') ?: false,
    'debug_mode' => getenv('DEBUG_MODE') ?: false,
    'log_level' => getenv('LOG_LEVEL') ?: 'error', // debug, info, warning, error
    'backup_enabled' => getenv('BACKUP_ENABLED') ?: true,
    'backup_schedule' => getenv('BACKUP_SCHEDULE') ?: 'daily' // daily, weekly, monthly
];

// Business Configuration
$config['business'] = [
    'company_name' => 'Newenia Spots',
    'company_email' => 'hola@newenia.cl',
    'company_phone' => '+56985710670',
    'company_address' => 'Temuco, Región de la Araucanía, Chile',
    'base_price' => 30.00, // USD
    'feature_price' => 5.00, // USD per feature
    'student_discount' => 0.30, // 30% discount
    'business_premium' => 0.20, // 20% premium
    'currency' => 'USD',
    'tax_rate' => 0.19, // 19% IVA (Chile)
    'payment_methods' => ['cash', 'transfer', 'card']
];

// Event Configuration
$config['events'] = [
    'default_capacity' => 50,
    'max_capacity' => 100,
    'min_duration' => 60, // minutes
    'max_duration' => 480, // minutes (8 hours)
    'advance_registration' => 7, // days in advance
    'auto_cancel_hours' => 24, // auto-cancel if no queue after X hours
    'reminder_hours' => [24, 2] // send reminders X hours before
];

// Security Configuration
$config['security'] = [
    'password_min_length' => 6,
    'password_require_special' => false,
    'session_timeout' => 1800, // 30 minutes in seconds
    'login_attempts' => 5,
    'login_lockout' => 900, // 15 minutes in seconds
    'csrf_enabled' => true,
    'xss_protection' => true,
    'sql_injection_protection' => true
];

// Return configuration array
return $config;

/**
 * Helper function to get configuration value with fallback
 */
function get_config($key, $default = null) {
    global $config;
    
    $keys = explode('.', $key);
    $value = $config;
    
    foreach ($keys as $k) {
        if (isset($value[$k])) {
            $value = $value[$k];
        } else {
            return $default;
        }
    }
    
    return $value;
}

/**
 * Check if integration is enabled
 */
function integration_enabled($integration) {
    $integrations = [
        'whatsapp' => get_config('twilio.enabled'),
        'email' => get_config('smtp.enabled'),
        'api' => true,
        'uploads' => true
    ];
    
    return $integrations[$integration] ?? false;
}

/**
 * Get business configuration
 */
function get_business_config() {
    return get_config('business');
}

/**
 * Get system configuration
 */
function get_system_config() {
    return get_config('system');
}

/**
 * Get security configuration
 */
function get_security_config() {
    return get_config('security');
}

// Set timezone
date_default_timezone_set(get_config('system.timezone'));

// Enable error reporting based on debug mode
if (get_config('system.debug_mode')) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Create upload directories if they don't exist
$upload_dirs = [
    get_config('uploads.upload_path'),
    get_config('uploads.qr_codes_path'),
    get_config('uploads.resources_path'),
    get_config('uploads.temp_path')
];

foreach ($upload_dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Set upload limits
ini_set('upload_max_filesize', get_config('uploads.max_size'));
ini_set('post_max_size', get_config('uploads.max_size'));

?>