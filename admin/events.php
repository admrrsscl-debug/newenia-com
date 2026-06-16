<?php
/**
 * Admin Events Management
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

// Get action
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Handle actions
switch ($action) {
    case 'create':
        create_event();
        break;
    case 'view':
        view_event($id);
        break;
    case 'edit':
        edit_event($id);
        break;
    case 'delete':
        delete_event($id);
        break;
    case 'activate':
        activate_event($id);
        break;
    case 'deactivate':
        deactivate_event($id);
        break;
    case 'generate_qr':
        generate_event_qr($id);
        break;
    default:
        list_events();
        break;
}

/**
 * List events
 */
function list_events() {
    // Build query
    $where = [];
    $params = [];
    
    // Status filter
    $status = $_GET['status'] ?? null;
    if ($status && in_array($status, ['upcoming', 'active', 'completed', 'cancelled'])) {
        $where[] = 'status = ?';
        $params[] = $status;
    }
    
    // Search
    $search = $_GET['search'] ?? null;
    if ($search) {
        $where[] = '(event_name LIKE ? OR event_location LIKE ?)';
        $search_term = "%$search%";
        $params[] = $search_term;
        $params[] = $search_term;
    }
    
    // Date range
    $date_from = $_GET['date_from'] ?? null;
    $date_to = $_GET['date_to'] ?? null;
    
    if ($date_from) {
        $where[] = 'event_date >= ?';
        $params[] = $date_from;
    }
    
    if ($date_to) {
        $where[] = 'event_date <= ?';
        $params[] = $date_to;
    }
    
    $where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    
    // Get total count
    $count_query = "SELECT COUNT(*) as total FROM events $where_clause";
    $count_result = db_fetch($count_query, $params);
    $total_count = $count_result ? $count_result['total'] : 0;
    
    // Pagination
    $page = max(1, intval($_GET['page'] ?? 1));
    $per_page = 15;
    $offset = ($page - 1) * $per_page;
    $total_pages = ceil($total_count / $per_page);
    
    // Get events
    $query = "SELECT 
                e.*,
                (SELECT COUNT(*) FROM queue WHERE event_id = e.id) as total_queue,
                (SELECT COUNT(*) FROM queue WHERE event_id = e.id AND status = 'waiting') as waiting_queue,
                (SELECT COUNT(*) FROM queue WHERE event_id = e.id AND status = 'completed') as completed_queue,
                (SELECT SUM(total_price) FROM queue WHERE event_id = e.id AND status = 'completed') as total_revenue
              FROM events e
              $where_clause
              ORDER BY event_date DESC, start_time ASC
              LIMIT ? OFFSET ?";
    
    $params[] = $per_page;
    $params[] = $offset;
    
    $events = db_fetch_all($query, $params);
    
    // Get stats
    $stats = get_events_stats();
    
    // Display page
    display_events_list($events, $stats, [
        'page' => $page,
        'total_pages' => $total_pages,
        'total_count' => $total_count,
        'per_page' => $per_page,
        'filters' => [
            'status' => $status,
            'search' => $search,
            'date_from' => $date_from,
            'date_to' => $date_to
        ]
    ]);
}

/**
 * Create event
 */
function create_event() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = [
            'event_name' => trim($_POST['event_name'] ?? ''),
            'event_date' => $_POST['event_date'] ?? '',
            'start_time' => $_POST['start_time'] ?? '',
            'end_time' => $_POST['end_time'] ?? '',
            'event_location' => trim($_POST['event_location'] ?? ''),
            'max_capacity' => intval($_POST['max_capacity'] ?? 0),
            'description' => trim($_POST['description'] ?? ''),
            'status' => $_POST['status'] ?? 'upcoming'
        ];
        
        // Validate
        $errors = [];
        
        if (empty($data['event_name'])) {
            $errors[] = 'El nombre del evento es requerido';
        }
        
        if (empty($data['event_date'])) {
            $errors[] = 'La fecha del evento es requerida';
        } elseif (!validate_date($data['event_date'])) {
            $errors[] = 'Formato de fecha inválido (YYYY-MM-DD)';
        }
        
        if (empty($data['start_time'])) {
            $errors[] = 'La hora de inicio es requerida';
        } elseif (!validate_time($data['start_time'])) {
            $errors[] = 'Formato de hora inválido (HH:MM)';
        }
        
        if (empty($data['end_time'])) {
            $errors[] = 'La hora de término es requerida';
        } elseif (!validate_time($data['end_time'])) {
            $errors[] = 'Formato de hora inválido (HH:MM)';
        }
        
        if (empty($data['event_location'])) {
            $errors[] = 'La ubicación es requerida';
        }
        
        if ($data['max_capacity'] <= 0) {
            $errors[] = 'La capacidad máxima debe ser mayor a 0';
        }
        
        // Check time order
        if ($data['start_time'] >= $data['end_time']) {
            $errors[] = 'La hora de inicio debe ser anterior a la hora de término';
        }
        
        // Check for overlapping events
        if (empty($errors)) {
            $overlap_query = "SELECT * FROM events 
                              WHERE event_date = ? 
                              AND (
                                (start_time <= ? AND end_time >= ?) OR
                                (start_time <= ? AND end_time >= ?) OR
                                (start_time >= ? AND end_time <= ?)
                              )
                              AND status != 'cancelled'";
            
            $overlap_params = [
                $data['event_date'], $data['start_time'], $data['start_time'],
                $data['end_time'], $data['end_time'], $data['start_time'], $data['end_time']
            ];
            
            $overlapping = db_fetch_all($overlap_query, $overlap_params);
            
            if (!empty($overlapping)) {
                $errors[] = 'El evento se solapa con un evento existente';
            }
        }
        
        if (empty($errors)) {
            // Create event
            $event_data = [
                'event_name' => $data['event_name'],
                'event_date' => $data['event_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'event_location' => $data['event_location'],
                'max_capacity' => $data['max_capacity'],
                'description' => $data['description'],
                'status' => $data['status'],
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            $event_id = db_insert('events', $event_data);
            
            if ($event_id) {
                // Log activity
                $user_id = $_SESSION['user_id'];
                log_user_activity($user_id, 'event_create', "Created event: {$data['event_name']}");
                
                $_SESSION['success_message'] = 'Evento creado exitosamente';
                header("Location: events.php?action=view&id=$event_id");
                exit;
            } else {
                $errors[] = 'Error al crear el evento en la base de datos';
            }
        }
        
        // Display form with errors
        display_event_form('create', null, $data, $errors);
        
    } else {
        // Display empty form
        display_event_form('create');
    }
}

/**
 * View event
 */
function view_event($id) {
    if (!$id) {
        header('Location: events.php');
        exit;
    }
    
    $query = "SELECT 
                e.*,
                (SELECT COUNT(*) FROM queue WHERE event_id = e.id) as total_queue,
                (SELECT COUNT(*) FROM queue WHERE event_id = e.id AND status = 'waiting') as waiting_queue,
                (SELECT COUNT(*) FROM queue WHERE event_id = e.id AND status = 'in_progress') as in_progress_queue,
                (SELECT COUNT(*) FROM queue WHERE event_id = e.id AND status = 'completed') as completed_queue,
                (SELECT SUM(total_price) FROM queue WHERE event_id = e.id AND status = 'completed') as total_revenue,
                (SELECT AVG(TIMESTAMPDIFF(MINUTE, created_at, updated_at)) FROM queue WHERE event_id = e.id AND status = 'completed') as avg_install_time
              FROM events e
              WHERE e.id = ?";
    
    $event = db_fetch($query, [$id]);
    
    if (!$event) {
        $_SESSION['error_message'] = 'Evento no encontrado';
        header('Location: events.php');
        exit;
    }
    
    // Get queue entries for this event
    $queue_query = "SELECT 
                      q.*,
                      u.full_name as client_name,
                      u.email as client_email,
                      i.full_name as installer_name
                    FROM queue q
                    LEFT JOIN users u ON q.user_id = u.id
                    LEFT JOIN users i ON q.installer_id = i.id
                    WHERE q.event_id = ?
                    ORDER BY q.queue_number ASC";
    
    $queue_entries = db_fetch_all($queue_query, [$id]);
    
    // Get QR code if exists
    $qr = db_fetch("SELECT * FROM event_qr_codes WHERE event_id = ?", [$id]);
    
    // Display page
    display_event_view($event, $queue_entries, $qr);
}

/**
 * Edit event
 */
function edit_event($id) {
    if (!$id) {
        header('Location: events.php');
        exit;
    }
    
    // Get current event
    $event = db_fetch("SELECT * FROM events WHERE id = ?", [$id]);
    
    if (!$event) {
        $_SESSION['error_message'] = 'Evento no encontrado';
        header('Location: events.php');
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = [
            'event_name' => trim($_POST['event_name'] ?? ''),
            'event_date' => $_POST['event_date'] ?? '',
            'start_time' => $_POST['start_time'] ?? '',
            'end_time' => $_POST['end_time'] ?? '',
            'event_location' => trim($_POST['event_location'] ?? ''),
            'max_capacity' => intval($_POST['max_capacity'] ?? 0),
            'description' => trim($_POST['description'] ?? ''),
            'status' => $_POST['status'] ?? 'upcoming'
        ];
        
        // Validate
        $errors = [];
        
        if (empty($data['event_name'])) {
            $errors[] = 'El nombre del evento es requerido';
        }
        
        if (empty($data['event_date'])) {
            $errors[] = 'La fecha del evento es requerida';
        } elseif (!validate_date($data['event_date'])) {
            $errors[] = 'Formato de fecha inválido (YYYY-MM-DD)';
        }
        
        if (empty($data['start_time'])) {
            $errors[] = 'La hora de inicio es requerida';
        } elseif (!validate_time($data['start_time'])) {
            $errors[] = 'Formato de hora inválido (HH:MM)';
        }
        
        if (empty($data['end_time'])) {
            $errors[] = 'La hora de término es requerida';
        } elseif (!validate_time($data['end_time'])) {
            $errors[] = 'Formato de hora inválido (HH:MM)';
        }
        
        if (empty($data['event_location'])) {
            $errors[] = 'La ubicación es requerida';
        }
        
        if ($data['max_capacity'] <= 0) {
            $errors[] = 'La capacidad máxima debe ser mayor a 0';
        }
        
        // Check time order
        if ($data['start_time'] >= $data['end_time']) {
            $errors[] = 'La hora de inicio debe ser anterior a la hora de término';
        }
        
        // Check for overlapping events (excluding current event)
        if (empty($errors)) {
            $overlap_query = "SELECT * FROM events 
                              WHERE id != ? 
                              AND event_date = ? 
                              AND (
                                (start_time <= ? AND end_time >= ?) OR
                                (start_time <= ? AND end_time >= ?) OR
                                (start_time >= ? AND end_time <= ?)
                              )
                              AND status != 'cancelled'";
            
            $overlap_params = [
                $id, $data['event_date'], $data['start_time'], $data['start_time'],
                $data['end_time'], $data['end_time'], $data['start_time'], $data['end_time']
            ];
            
            $overlapping = db_fetch_all($overlap_query, $overlap_params);
            
            if (!empty($overlapping)) {
                $errors[] = 'El evento se solapa con un evento existente';
            }
        }
        
        if (empty($errors)) {
            // Update event
            $update_data = [
                'event_name' => $data['event_name'],
                'event_date' => $data['event_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'event_location' => $data['event_location'],
                'max_capacity' => $data['max_capacity'],
                'description' => $data['description'],
                'status' => $data['status'],
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            $result = db_update('events', $update_data, 'id = ?', [$id]);
            
            if ($result) {
                // Log activity
                $user_id = $_SESSION['user_id'];
                log_user_activity($user_id, 'event_update', "Updated event: {$data['event_name']}");
                
                $_SESSION['success_message'] = 'Evento actualizado exitosamente';
                header("Location: events.php?action=view&id=$id");
                exit;
            } else {
                $errors[] = 'Error al actualizar el evento';
            }
        }
        
        // Display form with errors
        display_event_form('edit', $id, $data, $errors);
        
    } else {
        // Display form with current data
        display_event_form('edit', $id, $event);
    }
}

/**
 * Delete event
 */
function delete_event($id) {
    if (!$id) {
        header('Location: events.php');
        exit;
    }
    
    $event = db_fetch("SELECT * FROM events WHERE id = ?", [$id]);
    
    if (!$event) {
        $_SESSION['error_message'] = 'Evento no encontrado';
        header('Location: events.php');
        exit;
    }
    
    // Check if event has queue entries
    $queue_count = db_count('queue', 'event_id = ?', [$id]);
    
    if ($queue_count > 0) {
        // Instead of deleting, mark as cancelled
        $result = db_update('events', ['status' => 'cancelled'], 'id = ?', [$id]);
        
        if ($result) {
            // Log activity
            $user_id = $_SESSION['user_id'];
            log_user_activity($user_id, 'event_cancel', "Cancelled event: {$event['event_name']}");
            
            $_SESSION['success_message'] = 'Evento cancelado (tiene entradas en fila)';
        } else {
            $_SESSION['error_message'] = 'Error al cancelar evento';
        }
    } else {
        // Delete event
        $result = db_delete('events', 'id = ?', [$id]);
        
        if ($result) {
            // Also delete QR code
            db_delete('event_qr_codes', 'event_id = ?', [$id]);
            
            // Log activity
            $user_id = $_SESSION['user_id'];
            log_user_activity($user_id, 'event_delete', "Deleted event: {$event['event_name']}");
            
            $_SESSION['success_message'] = 'Evento eliminado exitosamente';
        } else {
            $_SESSION['error_message'] = 'Error al eliminar evento';
        }
    }
    
    header('Location: events.php');
    exit;
}

/**
 * Activate event
 */
function activate_event($id) {
    if (!$id) {
        header('Location: events.php');
        exit;
    }
    
    $result = db_update('events', ['status' => 'active'], 'id = ?', [$id]);
    
    if ($result) {
        // Log activity
        $user_id = $_SESSION['user_id'];
        $event = db_fetch("SELECT event_name FROM events WHERE id = ?", [$id]);
        if ($event) {
            log_user_activity($user_id, 'event_activate', "Activated event: {$event['event_name']