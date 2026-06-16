<?php
/**
 * Admin Reports
 * Newenia Spots - Sistema de Fila Virtual
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check authentication and admin role
if (!is_authenticated()) {
    header('Location: /login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

if (!is_admin()) {
    header('Location: /dashboard.php');
    exit;
}

// Get report type
$report_type = $_GET['type'] ?? 'overview';
$export = $_GET['export'] ?? null;

// Handle different report types
switch ($report_type) {
    case 'queue':
        generate_queue_report($export);
        break;
    case 'events':
        generate_events_report($export);
        break;
    case 'users':
        generate_users_report($export);
        break;
    case 'revenue':
        generate_revenue_report($export);
        break;
    case 'performance':
        generate_performance_report($export);
        break;
    default:
        generate_overview_report($export);
        break;
}

/**
 * Generate overview report
 */
function generate_overview_report($export = null) {
    // Get date range
    $date_from = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
    $date_to = $_GET['date_to'] ?? date('Y-m-d');
    
    // Validate dates
    if (!validate_date($date_from) || !validate_date($date_to)) {
        $date_from = date('Y-m-d', strtotime('-30 days'));
        $date_to = date('Y-m-d');
    }
    
    // Get overview stats
    $stats = get_overview_stats($date_from, $date_to);
    
    // Get daily trends
    $daily_trends = get_daily_trends($date_from, $date_to);
    
    // Get top events
    $top_events = get_top_events($date_from, $date_to, 5);
    
    // Get top installers
    $top_installers = get_top_installers($date_from, $date_to, 5);
    
    // Get recent activity
    $recent_activity = get_recent_admin_activity(10);
    
    // Export if requested
    if ($export === 'csv') {
        export_overview_csv($stats, $daily_trends, $top_events, $top_installers, $date_from, $date_to);
        exit;
    } elseif ($export === 'pdf') {
        export_overview_pdf($stats, $daily_trends, $top_events, $top_installers, $date_from, $date_to);
        exit;
    }
    
    // Display report
    display_overview_report($stats, $daily_trends, $top_events, $top_installers, $recent_activity, [
        'date_from' => $date_from,
        'date_to' => $date_to
    ]);
}

/**
 * Generate queue report
 */
function generate_queue_report($export = null) {
    // Get filters
    $date_from = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
    $date_to = $_GET['date_to'] ?? date('Y-m-d');
    $event_id = $_GET['event_id'] ?? null;
    $status = $_GET['status'] ?? null;
    
    // Validate dates
    if (!validate_date($date_from) || !validate_date($date_to)) {
        $date_from = date('Y-m-d', strtotime('-30 days'));
        $date_to = date('Y-m-d');
    }
    
    // Build query
    $where = ['DATE(q.created_at) BETWEEN ? AND ?'];
    $params = [$date_from, $date_to];
    
    if ($event_id) {
        $where[] = 'q.event_id = ?';
        $params[] = $event_id;
    }
    
    if ($status && in_array($status, ['waiting', 'in_progress', 'completed', 'cancelled', 'no_show'])) {
        $where[] = 'q.status = ?';
        $params[] = $status;
    }
    
    $where_clause = implode(' AND ', $where);
    
    // Get queue data
    $query = "SELECT 
                q.*,
                e.event_name,
                e.event_date,
                e.event_location,
                u.full_name as client_name,
                u.email as client_email,
                u.phone as client_phone,
                i.full_name as installer_name,
                TIMESTAMPDIFF(MINUTE, q.created_at, q.updated_at) as duration_minutes
              FROM queue q
              LEFT JOIN events e ON q.event_id = e.id
              LEFT JOIN users u ON q.user_id = u.id
              LEFT JOIN users i ON q.installer_id = i.id
              WHERE $where_clause
              ORDER BY q.created_at DESC";
    
    $queue_data = db_fetch_all($query, $params);
    
    // Get stats
    $stats = get_queue_report_stats($date_from, $date_to, $event_id, $status);
    
    // Get events for filter
    $events = db_fetch_all("SELECT id, event_name FROM events ORDER BY event_date DESC");
    
    // Export if requested
    if ($export === 'csv') {
        export_queue_csv($queue_data, $stats, $date_from, $date_to);
        exit;
    } elseif ($export === 'pdf') {
        export_queue_pdf($queue_data, $stats, $date_from, $date_to);
        exit;
    }
    
    // Display report
    display_queue_report($queue_data, $stats, $events, [
        'date_from' => $date_from,
        'date_to' => $date_to,
        'event_id' => $event_id,
        'status' => $status
    ]);
}

/**
 * Generate events report
 */
function generate_events_report($export = null) {
    // Get filters
    $date_from = $_GET['date_from'] ?? date('Y-m-01'); // Start of current month
    $date_to = $_GET['date_to'] ?? date('Y-m-d');
    $status = $_GET['status'] ?? null;
    
    // Validate dates
    if (!validate_date($date_from) || !validate_date($date_to)) {
        $date_from = date('Y-m-01');
        $date_to = date('Y-m-d');
    }
    
    // Build query
    $where = ['e.event_date BETWEEN ? AND ?'];
    $params = [$date_from, $date_to];
    
    if ($status && in_array($status, ['upcoming', 'active', 'completed', 'cancelled'])) {
        $where[] = 'e.status = ?';
        $params[] = $status;
    }
    
    $where_clause = implode(' AND ', $where);
    
    // Get events data
    $query = "SELECT 
                e.*,
                (SELECT COUNT(*) FROM queue WHERE event_id = e.id) as total_queue,
                (SELECT COUNT(*) FROM queue WHERE event_id = e.id AND status = 'waiting') as waiting_queue,
                (SELECT COUNT(*) FROM queue WHERE event_id = e.id AND status = 'in_progress') as in_progress_queue,
                (SELECT COUNT(*) FROM queue WHERE event_id = e.id AND status = 'completed') as completed_queue,
                (SELECT SUM(total_price) FROM queue WHERE event_id = e.id AND status = 'completed') as total_revenue,
                (SELECT AVG(TIMESTAMPDIFF(MINUTE, created_at, updated_at)) FROM queue WHERE event_id = e.id AND status = 'completed') as avg_install_time,
                (SELECT COUNT(DISTINCT installer_id) FROM queue WHERE event_id = e.id AND installer_id IS NOT NULL) as installers_count
              FROM events e
              WHERE $where_clause
              ORDER BY e.event_date DESC, e.start_time ASC";
    
    $events_data = db_fetch_all($query, $params);
    
    // Get stats
    $stats = get_events_report_stats($date_from, $date_to, $status);
    
    // Export if requested
    if ($export === 'csv') {
        export_events_csv($events_data, $stats, $date_from, $date_to);
        exit;
    } elseif ($export === 'pdf') {
        export_events_pdf($events_data, $stats, $date_from, $date_to);
        exit;
    }
    
    // Display report
    display_events_report($events_data, $stats, [
        'date_from' => $date_from,
        'date_to' => $date_to,
        'status' => $status
    ]);
}

/**
 * Generate users report
 */
function generate_users_report($export = null) {
    // Get filters
    $date_from = $_GET['date_from'] ?? null;
    $date_to = $_GET['date_to'] ?? null;
    $role = $_GET['role'] ?? null;
    $status = $_GET['status'] ?? 'active';
    
    // Build query
    $where = ['1=1'];
    $params = [];
    
    if ($date_from) {
        $where[] = 'DATE(u.created_at) >= ?';
        $params[] = $date_from;
    }
    
    if ($date_to) {
        $where[] = 'DATE(u.created_at) <= ?';
        $params[] = $date_to;
    }
    
    if ($role && in_array($role, ['admin', 'installer', 'client'])) {
        $where[] = 'u.role = ?';
        $params[] = $role;
    }
    
    if (in_array($status, ['active', 'inactive', 'suspended'])) {
        $where[] = 'u.status = ?';
        $params[] = $status;
    }
    
    $where_clause = implode(' AND ', $where);
    
    // Get users data
    $query = "SELECT 
                u.*,
                (SELECT COUNT(*) FROM queue WHERE user_id = u.id) as total_queue,
                (SELECT COUNT(*) FROM queue WHERE user_id = u.id AND status = 'completed') as completed_queue,
                (SELECT SUM(total_price) FROM queue WHERE user_id = u.id AND status = 'completed') as total_spent,
                (SELECT COUNT(*) FROM lesson_completions WHERE user_id = u.id) as lessons_completed,
                (SELECT COUNT(*) FROM resource_downloads WHERE user_id = u.id) as resources_downloaded,
                DATEDIFF(CURDATE(), u.created_at) as days_since_join
              FROM users u
              WHERE $where_clause
              ORDER BY u.created_at DESC";
    
    $users_data = db_fetch_all($query, $params);
    
    // Get stats
    $stats = get_users_report_stats($date_from, $date_to, $role, $status);
    
    // Export if requested
    if ($export === 'csv') {
        export_users_csv($users_data, $stats, $date_from, $date_to);
        exit;
    } elseif ($export === 'pdf') {
        export_users_pdf($users_data, $stats, $date_from, $date_to);
        exit;
    }
    
    // Display report
    display_users_report($users_data, $stats, [
        'date_from' => $date_from,
        'date_to' => $date_to,
        'role' => $role,
        'status' => $status
    ]);
}

/**
 * Generate revenue report
 */
function generate_revenue_report($export = null) {
    // Get filters
    $date_from = $_GET['date_from'] ?? date('Y-m-01'); // Start of current month
    $date_to = $_GET['date_to'] ?? date('Y-m-d');
    $group_by = $_GET['group_by'] ?? 'day'; // day, week, month, event
    
    // Validate dates
    if (!validate_date($date_from) || !validate_date($date_to)) {
        $date_from = date('Y-m-01');
        $date_to = date('Y-m-d');
    }
    
    // Get revenue data
    $revenue_data = get_revenue_data($date_from, $date_to, $group_by);
    
    // Get stats
    $stats = get_revenue_stats($date_from, $date_to);
    
    // Get top revenue sources
    $top_sources = get_top_revenue_sources($date_from, $date_to, 10);
    
    // Export if requested
    if ($export === 'csv') {
        export_revenue_csv($revenue_data, $stats, $top_sources, $date_from, $date_to);
        exit;
    } elseif ($export === 'pdf') {
        export_revenue_pdf($revenue_data, $stats, $top_sources, $date_from, $date_to);
        exit;
    }
    
    // Display report
    display_revenue_report($revenue_data, $stats, $top_sources, [
        'date_from' => $date_from,
        'date_to' => $date_to,
        'group_by' => $group_by
    ]);
}

/**
 * Generate performance report
 */
function generate_performance_report($export = null) {
    // Get filters
    $date_from = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
    $date_to = $_GET['date_to'] ?? date('Y-m-d');
    
    // Validate dates
    if (!validate_date($date_from) || !validate_date($date_to)) {
        $date_from = date('Y-m-d', strtotime('-30 days'));
        $date_to = date('Y-m-d');
    }
    
    // Get performance metrics
    $metrics = get_performance_metrics($date_from, $date_to);
    
    // Get installer performance
    $installer_performance = get_installer_performance($date_from, $date_to);
    
    // Get system metrics
    $system_metrics = get_system_metrics($date_from, $date_to);
    
    // Get bottleneck analysis
    $bottlenecks = get_bottleneck_analysis($date_from, $date_to);
    
    // Export if requested
    if ($export === 'csv') {
        export_performance_csv($metrics, $installer_performance, $system_metrics, $bottlenecks, $date_from, $date_to);
        exit;
    } elseif ($export === 'pdf') {
        export_performance_pdf($metrics, $installer_performance, $system_metrics, $bottlenecks, $date_from, $date_to);
        exit;
    }
    
    // Display report
    display_performance_report($metrics, $installer_performance, $system_metrics, $bottlenecks, [
        'date_from' => $date_from,
        'date_to' => $date_to
    ]);
}

// Helper functions for data retrieval would be defined here...

?>