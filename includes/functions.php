<?php
/**
 * Funciones helper — Newenia Platform
 */

defined('ROOT_PATH') or die('Direct access not allowed');

function sanitize_input($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function generate_token($length = 32) {
    return bin2hex(random_bytes($length));
}

function generate_access_code($length = 8) {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $code;
}

function format_date($date, $format = 'd/m/Y H:i') {
    if (empty($date)) return '';
    return date($format, strtotime($date));
}

function time_ago($datetime) {
    $time = strtotime($datetime);
    $diff = time() - $time;
    if ($diff < 60) return 'hace unos segundos';
    if ($diff < 3600) return 'hace ' . floor($diff / 60) . ' min';
    if ($diff < 86400) return 'hace ' . floor($diff / 3600) . ' h';
    return 'hace ' . floor($diff / 86400) . ' días';
}

function base_url() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $protocol . '://' . $_SERVER['HTTP_HOST'] . '/';
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function json_response($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function is_ajax_request() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

// ── Newenia Spots - helpers originales ──

function get_active_event() {
    return db_fetch(
        "SELECT * FROM events WHERE event_date >= CURDATE() AND status = 'active' ORDER BY event_date ASC LIMIT 1"
    );
}

function get_current_queue_position($event_id) {
    $result = db_fetch(
        "SELECT COUNT(*) as position FROM queue WHERE event_id = ? AND status IN ('waiting', 'in_progress')",
        [$event_id]
    );
    return $result ? (int)$result['position'] + 1 : 1;
}

function calculate_estimated_time($queue_position) {
    $avg_time = defined('AVG_INSTALL_TIME') ? AVG_INSTALL_TIME : 25;
    $max_wait = defined('MAX_WAIT_TIME') ? MAX_WAIT_TIME : 120;
    $estimated = ($queue_position - 1) * $avg_time;
    return min($estimated, $max_wait);
}

function calculate_price($features_count, $is_student = false, $is_business = false) {
    $base = defined('BASE_PRICE') ? BASE_PRICE : 30;
    $feature_price = defined('FEATURE_PRICE') ? FEATURE_PRICE : 5;
    $business_price = defined('BUSINESS_PRICE') ? BUSINESS_PRICE : 10;
    $student_discount = defined('STUDENT_DISCOUNT') ? STUDENT_DISCOUNT : 0.7;

    $price = $base + ($features_count - 1) * $feature_price;
    if ($is_business) $price += $business_price;
    if ($is_student) $price *= $student_discount;

    return round($price, 2);
}
