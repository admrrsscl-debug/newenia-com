<?php
/**
 * Admin Helper Functions
 * Newenia Spots - Sistema de Fila Virtual
 */

// Include required dependencies
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

/**
 * Get admin dashboard statistics
 */
function get_admin_stats() {
    $stats = [
        'total_users' => db_count('users', 'status = "active"'),
        'active_users' => db_count('users', 'status = "active" AND last_login >= DATE_SUB(NOW(), INTERVAL 30 DAY)'),
        'total_events' => db_count('events'),
        'active_events' => db_count('events', 'status = "active" AND event_date >= CURDATE()'),
        'queue_total' => db_count('queue'),
        'queue_waiting' => db_count('queue', 'status = "waiting"'),
        'queue_in_progress' => db_count('queue', 'status = "in_progress"'),
        'queue_completed' => db_count('queue', 'status = "completed"'),
        'total_revenue' => get_total_revenue(),
        'today_revenue' => get_today_revenue(),
        'notifications_enabled' => true, // Placeholder
        'system_status' => 'operational'
    ];
    
    return $stats;
}

/**
 * Get total revenue
 */
function get_total_revenue() {
    $result = db_fetch("SELECT SUM(total_price) as revenue FROM queue WHERE status = 'completed'");
    return $result ? (float)$result['revenue'] : 0;
}

/**
 * Get today's revenue
 */
function get_today_revenue() {
    $result = db_fetch(
        "SELECT SUM(total_price) as revenue FROM queue WHERE status = 'completed' AND DATE(updated_at) = CURDATE()"
    );
    return $result ? (float)$result['revenue'] : 0;
}

/**
 * Get recent admin activity
 */
function get_recent_admin_activity($limit = 10) {
    $query = "SELECT 
                a.*,
                u.full_name as user_name,
                u.email as user_email
              FROM user_activity a
              LEFT JOIN users u ON a.user_id = u.id
              WHERE a.user_id IN (SELECT id FROM users WHERE role IN ('admin', 'installer'))
              ORDER BY a.created_at DESC
              LIMIT ?";
    
    return db_fetch_all($query, [$limit]);
}

/**
 * Get upcoming events
 */
function get_upcoming_events($limit = 5) {
    $query = "SELECT * FROM events 
              WHERE event_date >= CURDATE() 
              AND status IN ('upcoming', 'active')
              ORDER BY event_date ASC, start_time ASC
              LIMIT ?";
    
    return db_fetch_all($query, [$limit]);
}

/**
 * Get recent queue entries
 */
function get_recent_queue_entries($limit = 10) {
    $query = "SELECT 
                q.*,
                e.event_name,
                e.event_location
              FROM queue q
              LEFT JOIN events e ON q.event_id = e.id
              ORDER BY q.created_at DESC
              LIMIT ?";
    
    return db_fetch_all($query, [$limit]);
}

/**
 * Get queue statistics
 */
function get_queue_stats($event_id = null) {
    $where = $event_id ? "WHERE event_id = $event_id" : '';
    
    $stats = [
        'waiting' => db_count('queue', $event_id ? 'event_id = ? AND status = "waiting"' : 'status = "waiting"', $event_id ? [$event_id] : []),
        'in_progress' => db_count('queue', $event_id ? 'event_id = ? AND status = "in_progress"' : 'status = "in_progress"', $event_id ? [$event_id] : []),
        'completed' => db_count('queue', $event_id ? 'event_id = ? AND status = "completed"' : 'status = "completed"', $event_id ? [$event_id] : []),
        'cancelled' => db_count('queue', $event_id ? 'event_id = ? AND status = "cancelled"' : 'status = "cancelled"', $event_id ? [$event_id] : []),
        'no_show' => db_count('queue', $event_id ? 'event_id = ? AND status = "no_show"' : 'status = "no_show"', $event_id ? [$event_id] : []),
        'total' => db_count('queue', $event_id ? 'event_id = ?' : '1=1', $event_id ? [$event_id] : [])
    ];
    
    // Calculate revenue
    $revenue_query = $event_id 
        ? "SELECT SUM(total_price) as revenue FROM queue WHERE event_id = ? AND status = 'completed'"
        : "SELECT SUM(total_price) as revenue FROM queue WHERE status = 'completed'";
    
    $revenue_params = $event_id ? [$event_id] : [];
    $revenue_result = db_fetch($revenue_query, $revenue_params);
    $stats['revenue'] = $revenue_result ? (float)$revenue_result['revenue'] : 0;
    
    // Calculate average time
    $time_query = $event_id
        ? "SELECT AVG(TIMESTAMPDIFF(MINUTE, created_at, updated_at)) as avg_time FROM queue WHERE event_id = ? AND status = 'completed'"
        : "SELECT AVG(TIMESTAMPDIFF(MINUTE, created_at, updated_at)) as avg_time FROM queue WHERE status = 'completed'";
    
    $time_result = db_fetch($time_query, $revenue_params);
    $stats['avg_install_time'] = $time_result ? round((float)$time_result['avg_time'], 1) : 0;
    
    return $stats;
}

/**
 * Get events statistics
 */
function get_events_stats() {
    $stats = [
        'total' => db_count('events'),
        'upcoming' => db_count('events', 'status = "upcoming" AND event_date >= CURDATE()'),
        'active' => db_count('events', 'status = "active" AND event_date >= CURDATE()'),
        'completed' => db_count('events', 'status = "completed" OR event_date < CURDATE()'),
        'cancelled' => db_count('events', 'status = "cancelled"'),
        'with_queue' => db_count('events', 'id IN (SELECT DISTINCT event_id FROM queue)')
    ];
    
    return $stats;
}

/**
 * Get users statistics
 */
function get_users_stats() {
    $stats = [
        'total' => db_count('users'),
        'active' => db_count('users', 'status = "active"'),
        'inactive' => db_count('users', 'status = "inactive"'),
        'suspended' => db_count('users', 'status = "suspended"'),
        'admins' => db_count('users', 'role = "admin" AND status = "active"'),
        'installers' => db_count('users', 'role = "installer" AND status = "active"'),
        'clients' => db_count('users', 'role = "client" AND status = "active"'),
        'students' => db_count('users', 'is_student = 1 AND status = "active"'),
        'businesses' => db_count('users', 'is_business = 1 AND status = "active"')
    ];
    
    // New users this month
    $new_users = db_fetch(
        "SELECT COUNT(*) as count FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"
    );
    $stats['new_this_month'] = $new_users ? $new_users['count'] : 0;
    
    return $stats;
}

/**
 * Get status badge HTML
 */
function get_status_badge($status) {
    $badges = [
        'waiting' => '<span class="badge bg-warning">En Espera</span>',
        'in_progress' => '<span class="badge bg-info">En Progreso</span>',
        'completed' => '<span class="badge bg-success">Completado</span>',
        'cancelled' => '<span class="badge bg-secondary">Cancelado</span>',
        'no_show' => '<span class="badge bg-danger">No Presentado</span>',
        'upcoming' => '<span class="badge bg-primary">Próximo</span>',
        'active' => '<span class="badge bg-success">Activo</span>',
        'completed_event' => '<span class="badge bg-secondary">Completado</span>',
        'cancelled_event' => '<span class="badge bg-danger">Cancelado</span>'
    ];
    
    return $badges[$status] ?? '<span class="badge bg-light text-dark">' . htmlspecialchars($status) . '</span>';
}

/**
 * Get activity icon
 */
function get_activity_icon($activity_type) {
    $icons = [
        'login' => 'bi-box-arrow-in-right',
        'logout' => 'bi-box-arrow-right',
        'queue_register' => 'bi-plus-circle',
        'queue_update' => 'bi-pencil',
        'queue_complete' => 'bi-check-circle',
        'queue_cancel' => 'bi-x-circle',
        'event_create' => 'bi-calendar-plus',
        'event_update' => 'bi-calendar-check',
        'event_delete' => 'bi-calendar-x',
        'user_create' => 'bi-person-plus',
        'user_update' => 'bi-person-check',
        'user_delete' => 'bi-person-x',
        'lesson_complete' => 'bi-mortarboard',
        'resource_download' => 'bi-download',
        'api_call' => 'bi-plug'
    ];
    
    $icon = $icons[$activity_type] ?? 'bi-activity';
    return '<i class="bi ' . $icon . ' text-primary fs-5"></i>';
}

/**
 * Get event queue stats
 */
function get_event_queue_stats($event_id) {
    $stats = [
        'waiting' => db_count('queue', 'event_id = ? AND status = "waiting"', [$event_id]),
        'in_progress' => db_count('queue', 'event_id = ? AND status = "in_progress"', [$event_id]),
        'completed' => db_count('queue', 'event_id = ? AND status = "completed"', [$event_id]),
        'cancelled' => db_count('queue', 'event_id = ? AND status = "cancelled"', [$event_id]),
        'no_show' => db_count('queue', 'event_id = ? AND status = "no_show"', [$event_id]),
        'total' => db_count('queue', 'event_id = ?', [$event_id])
    ];
    
    // Calculate revenue
    $revenue_query = "SELECT SUM(total_price) as revenue FROM queue WHERE event_id = ? AND status = 'completed'";
    $revenue_result = db_fetch($revenue_query, [$event_id]);
    $stats['revenue'] = $revenue_result ? (float)$revenue_result['revenue'] : 0;
    
    // Calculate average time
    $time_query = "SELECT AVG(TIMESTAMPDIFF(MINUTE, created_at, updated_at)) as avg_time 
                   FROM queue WHERE event_id = ? AND status = 'completed'";
    
    $time_result = db_fetch($time_query, [$event_id]);
    $stats['avg_install_time'] = $time_result ? round((float)$time_result['avg_time'], 1) : 0;
    
    return $stats;
}

/**
 * Get user queue stats
 */
function get_user_queue_stats($user_id) {
    $stats = [
        'total' => db_count('queue', 'user_id = ?', [$user_id]),
        'waiting' => db_count('queue', 'user_id = ? AND status = "waiting"', [$user_id]),
        'in_progress' => db_count('queue', 'user_id = ? AND status = "in_progress"', [$user_id]),
        'completed' => db_count('queue', 'user_id = ? AND status = "completed"', [$user_id]),
        'cancelled' => db_count('queue', 'user_id = ? AND status = "cancelled"', [$user_id])
    ];
    
    // Calculate total spent
    $spent_query = "SELECT SUM(total_price) as total_spent FROM queue WHERE user_id = ? AND status = 'completed'";
    $spent_result = db_fetch($spent_query, [$user_id]);
    $stats['total_spent'] = $spent_result ? (float)$spent_result['total_spent'] : 0;
    
    return $stats;
}


