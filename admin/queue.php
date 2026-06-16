<?php
/**
 * Admin Queue Management
 * Newenia Spots - Sistema de Fila Virtual
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check authentication and admin/installer role
if (!is_authenticated()) {
    header('Location: /login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

if (!is_admin() && !is_installer()) {
    header('Location: /dashboard.php');
    exit;
}

// Get action
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$event_id = $_GET['event_id'] ?? null;

// Handle actions
switch ($action) {
    case 'view':
        view_queue_entry($id);
        break;
    case 'edit':
        edit_queue_entry($id);
        break;
    case 'start':
        start_queue_entry($id);
        break;
    case 'complete':
        complete_queue_entry($id);
        break;
    case 'cancel':
        cancel_queue_entry($id);
        break;
    case 'delete':
        delete_queue_entry($id);
        break;
    case 'bulk':
        handle_bulk_actions();
        break;
    default:
        list_queue_entries($event_id);
        break;
}

/**
 * List queue entries
 */
function list_queue_entries($event_id = null) {
    global $conn;
    
    // Build query
    $where = [];
    $params = [];
    
    if ($event_id) {
        $where[] = 'q.event_id = ?';
        $params[] = $event_id;
    }
    
    // Status filter
    $status = $_GET['status'] ?? null;
    if ($status && in_array($status, ['waiting', 'in_progress', 'completed', 'cancelled', 'no_show'])) {
        $where[] = 'q.status = ?';
        $params[] = $status;
    }
    
    // Search
    $search = $_GET['search'] ?? null;
    if ($search) {
        $where[] = '(q.full_name LIKE ? OR q.email LIKE ? OR q.phone LIKE ?)';
        $search_term = "%$search%";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
    }
    
    // Date range
    $date_from = $_GET['date_from'] ?? null;
    $date_to = $_GET['date_to'] ?? null;
    
    if ($date_from) {
        $where[] = 'DATE(q.created_at) >= ?';
        $params[] = $date_from;
    }
    
    if ($date_to) {
        $where[] = 'DATE(q.created_at) <= ?';
        $params[] = $date_to;
    }
    
    $where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    
    // Get total count
    $count_query = "SELECT COUNT(*) as total FROM queue q $where_clause";
    $count_result = db_fetch($count_query, $params);
    $total_count = $count_result ? $count_result['total'] : 0;
    
    // Pagination
    $page = max(1, intval($_GET['page'] ?? 1));
    $per_page = 20;
    $offset = ($page - 1) * $per_page;
    $total_pages = ceil($total_count / $per_page);
    
    // Get queue entries
    $query = "SELECT 
                q.*,
                e.event_name,
                e.event_date,
                e.event_location,
                u.full_name as client_name,
                u.email as client_email,
                u.phone as client_phone,
                i.full_name as installer_name
              FROM queue q
              LEFT JOIN events e ON q.event_id = e.id
              LEFT JOIN users u ON q.user_id = u.id
              LEFT JOIN users i ON q.installer_id = i.id
              $where_clause
              ORDER BY q.created_at DESC
              LIMIT ? OFFSET ?";
    
    $params[] = $per_page;
    $params[] = $offset;
    
    $queue_entries = db_fetch_all($query, $params);
    
    // Get events for filter
    $events = db_fetch_all("SELECT id, event_name FROM events ORDER BY event_date DESC");
    
    // Get stats
    $stats = get_queue_stats($event_id);
    
    // Display page
    display_queue_list($queue_entries, $events, $stats, [
        'page' => $page,
        'total_pages' => $total_pages,
        'total_count' => $total_count,
        'per_page' => $per_page,
        'filters' => [
            'event_id' => $event_id,
            'status' => $status,
            'search' => $search,
            'date_from' => $date_from,
            'date_to' => $date_to
        ]
    ]);
}

/**
 * View queue entry
 */
function view_queue_entry($id) {
    if (!$id) {
        header('Location: queue.php');
        exit;
    }
    
    $query = "SELECT 
                q.*,
                e.event_name,
                e.event_date,
                e.event_location,
                e.start_time,
                e.end_time,
                u.full_name as client_name,
                u.email as client_email,
                u.phone as client_phone,
                u.is_student,
                u.is_business,
                i.full_name as installer_name,
                i.email as installer_email
              FROM queue q
              LEFT JOIN events e ON q.event_id = e.id
              LEFT JOIN users u ON q.user_id = u.id
              LEFT JOIN users i ON q.installer_id = i.id
              WHERE q.id = ?";
    
    $entry = db_fetch($query, [$id]);
    
    if (!$entry) {
        $_SESSION['error_message'] = 'Entrada de fila no encontrada';
        header('Location: queue.php');
        exit;
    }
    
    // Get activity log
    $activity_query = "SELECT * FROM queue_activity 
                       WHERE queue_id = ? 
                       ORDER BY created_at DESC";
    $activity = db_fetch_all($activity_query, [$id]);
    
    // Display page
    display_queue_view($entry, $activity);
}

/**
 * Edit queue entry
 */
function edit_queue_entry($id) {
    if (!$id) {
        header('Location: queue.php');
        exit;
    }
    
    // Check if POST request
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = [
            'status' => $_POST['status'] ?? null,
            'notes' => $_POST['notes'] ?? null,
            'installer_id' => $_POST['installer_id'] ?? null
        ];
        
        // Validate
        $allowed_statuses = ['waiting', 'in_progress', 'completed', 'cancelled', 'no_show'];
        if (!in_array($data['status'], $allowed_statuses)) {
            $_SESSION['error_message'] = 'Estado inválido';
            header("Location: queue.php?action=edit&id=$id");
            exit;
        }
        
        // Update queue entry
        $update_data = [
            'status' => $data['status'],
            'notes' => $data['notes'],
            'installer_id' => $data['installer_id'] ?: null,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $result = db_update('queue', $update_data, 'id = ?', [$id]);
        
        if ($result) {
            // Log activity
            $user_id = $_SESSION['user_id'];
            $activity_data = [
                'queue_id' => $id,
                'user_id' => $user_id,
                'action' => 'update',
                'details' => json_encode($update_data),
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            db_insert('queue_activity', $activity_data);
            
            $_SESSION['success_message'] = 'Entrada actualizada exitosamente';
            header("Location: queue.php?action=view&id=$id");
            exit;
        } else {
            $_SESSION['error_message'] = 'Error al actualizar entrada';
            header("Location: queue.php?action=edit&id=$id");
            exit;
        }
    }
    
    // GET request - show edit form
    $query = "SELECT 
                q.*,
                e.event_name,
                u.full_name as client_name
              FROM queue q
              LEFT JOIN events e ON q.event_id = e.id
              LEFT JOIN users u ON q.user_id = u.id
              WHERE q.id = ?";
    
    $entry = db_fetch($query, [$id]);
    
    if (!$entry) {
        $_SESSION['error_message'] = 'Entrada de fila no encontrada';
        header('Location: queue.php');
        exit;
    }
    
    // Get installers
    $installers = db_fetch_all(
        "SELECT id, full_name, email FROM users WHERE role = 'installer' AND status = 'active' ORDER BY full_name"
    );
    
    // Display edit form
    display_queue_edit($entry, $installers);
}

/**
 * Start queue entry
 */
function start_queue_entry($id) {
    if (!$id) {
        header('Location: queue.php');
        exit;
    }
    
    // Get current user (installer)
    $installer_id = $_SESSION['user_id'];
    
    // Update queue entry
    $update_data = [
        'status' => 'in_progress',
        'installer_id' => $installer_id,
        'started_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    $result = db_update('queue', $update_data, 'id = ? AND status = "waiting"', [$id]);
    
    if ($result) {
        // Log activity
        $activity_data = [
            'queue_id' => $id,
            'user_id' => $installer_id,
            'action' => 'start',
            'details' => json_encode(['installer_id' => $installer_id]),
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        db_insert('queue_activity', $activity_data);
        
        // Send notification
        $queue = db_fetch("SELECT * FROM queue WHERE id = ?", [$id]);
        if ($queue) {
            send_whatsapp_message(
                $queue['phone'],
                "¡Hola {$queue['full_name']}! Es tu turno para la instalación de OpenClaw. Por favor acércate al stand."
            );
        }
        
        $_SESSION['success_message'] = 'Turno iniciado exitosamente';
    } else {
        $_SESSION['error_message'] = 'Error al iniciar turno o turno no está en espera';
    }
    
    header('Location: queue.php');
    exit;
}

/**
 * Complete queue entry
 */
function complete_queue_entry($id) {
    if (!$id) {
        header('Location: queue.php');
        exit;
    }
    
    // Update queue entry
    $update_data = [
        'status' => 'completed',
        'completed_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    $result = db_update('queue', $update_data, 'id = ? AND status = "in_progress"', [$id]);
    
    if ($result) {
        // Log activity
        $user_id = $_SESSION['user_id'];
        $activity_data = [
            'queue_id' => $id,
            'user_id' => $user_id,
            'action' => 'complete',
            'details' => json_encode([]),
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        db_insert('queue_activity', $activity_data);
        
        // Send notification
        $queue = db_fetch("SELECT * FROM queue WHERE id = ?", [$id]);
        if ($queue) {
            send_whatsapp_message(
                $queue['phone'],
                "¡Hola {$queue['full_name']}! Tu instalación de OpenClaw ha sido completada. ¡Gracias por participar!"
            );
        }
        
        $_SESSION['success_message'] = 'Turno completado exitosamente';
    } else {
        $_SESSION['error_message'] = 'Error al completar turno o turno no está en progreso';
    }
    
    header('Location: queue.php');
    exit;
}

/**
 * Cancel queue entry
 */
function cancel_queue_entry($id) {
    if (!$id) {
        header('Location: queue.php');
        exit;
    }
    
    // Update queue entry
    $update_data = [
        'status' => 'cancelled',
        'cancelled_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    $result = db_update('queue', $update_data, 'id = ? AND status IN ("waiting", "in_progress")', [$id]);
    
    if ($result) {
        // Log activity
        $user_id = $_SESSION['user_id'];
        $activity_data = [
            'queue_id' => $id,
            'user_id' => $user_id,
            'action' => 'cancel',
            'details' => json_encode([]),
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        db_insert('queue_activity', $activity_data);
        
        $_SESSION['success_message'] = 'Turno cancelado exitosamente';
    } else {
        $_SESSION['error_message'] = 'Error al cancelar turno';
    }
    
    header('Location: queue.php');
    exit;
}

/**
 * Delete queue entry
 */
function delete_queue_entry($id) {
    if (!$id) {
        header('Location: queue.php');
        exit;
    }
    
    // Only admin can delete
    if (!is_admin()) {
        $_SESSION['error_message'] = 'No autorizado';
        header('Location: queue.php');
        exit;
    }
    
    // Check if can be deleted (only cancelled or no_show)
    $queue = db_fetch("SELECT * FROM queue WHERE id = ?", [$id]);
    
    if (!$queue) {
        $_SESSION['error_message'] = 'Entrada no encontrada';
        header('Location: queue.php');
        exit;
    }
    
    if (!in_array($queue['status'], ['cancelled', 'no_show'])) {
        $_SESSION['error_message'] = 'Solo se pueden eliminar turnos cancelados o no presentados';
        header('Location: queue.php');
        exit;
    }
    
    // Delete
    $result = db_delete('queue', 'id = ?', [$id]);
    
    if ($result) {
        // Also delete activity log
        db_delete('queue_activity', 'queue_id = ?', [$id]);
        
        $_SESSION['success_message'] = 'Entrada eliminada exitosamente';
    } else {
        $_SESSION['error_message'] = 'Error al eliminar entrada';
    }
    
    header('Location: queue.php');
    exit;
}

/**
 * Handle bulk actions
 */
function handle_bulk_actions() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: queue.php');
        exit;
    }
    
    $action = $_POST['bulk_action'] ?? null;
    $selected_ids = $_POST['selected'] ?? [];
    
    if (empty($selected_ids) || !$action) {
        $_SESSION['error_message'] = 'No se seleccionaron elementos o acción inválida';
        header('Location: queue.php');
        exit;
    }
    
    $success_count = 0;
    $error_count = 0;
    
    foreach ($selected_ids as $id) {
        switch ($action) {
            case 'start':
                // Simulate start
                $result = db_update('queue', 
                    ['status' => 'in_progress', 'updated_at' => date('Y-m-d H:i:s')], 
                    'id = ? AND status = "waiting"', 
                    [$id]
                );
                break;
                
            case 'complete':
                $result = db_update('queue', 
                    ['status' => 'completed', 'updated_at' => date('Y-m-d H:i:s')], 
                    'id = ? AND status = "in_progress"', 
                    [$id]
                );
                break;
                
            case 'cancel':
                $result = db_update('queue', 
                    ['status' => 'cancelled', 'updated_at' => date('Y-m-d H:i:s')], 
                    'id = ? AND status IN ("waiting", "in_progress")', 
                    [$id]
                );
                break;
                
            case 'delete':
                if (is_admin()) {
                    $result = db_delete('queue', 'id = ? AND status IN ("cancelled", "no_show")', [$id]);
                } else {
                    $result = false;
                }
                break;
                
            default:
                $result = false;
                break;
        }
        
        if ($result) {
            $success_count++;
        } else {
            $error_count++;
        }
    }
    
    if ($success_count > 0) {
        $_SESSION['success_message'] = "Acción completada: $success_count exitos, $error_count fallos";
    } else {
        $_SESSION['error_message'] = "No se pudo completar la acción";
    }
    
    header('Location: queue.php');
    exit;
}

/**
 * Get queue statistics
 */
function get_queue_stats($event_id = null) {
    $where = $event_id ? "WHERE event_id = $event_id" : '';
    
    $stats = [
        'waiting' => db_count('queue', $event_id ? 'event_id = ? AND status = "waiting"' : 'status = "waiting"', $event_id ? [$event_id] : []),
        'in_progress' => db_count('queue