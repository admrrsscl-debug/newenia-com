<?php
/**
 * Admin Users Management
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
    case 'view':
        view_user($id);
        break;
    case 'edit':
        edit_user($id);
        break;
    case 'create':
        create_user();
        break;
    case 'delete':
        delete_user($id);
        break;
    case 'activate':
        activate_user($id);
        break;
    case 'deactivate':
        deactivate_user($id);
        break;
    case 'impersonate':
        impersonate_user($id);
        break;
    default:
        list_users();
        break;
}

/**
 * List users
 */
function list_users() {
    // Build query
    $where = ['1=1'];
    $params = [];
    
    // Role filter
    $role = $_GET['role'] ?? null;
    if ($role && in_array($role, ['admin', 'installer', 'client'])) {
        $where[] = 'role = ?';
        $params[] = $role;
    }
    
    // Status filter
    $status = $_GET['status'] ?? 'active';
    if (in_array($status, ['active', 'inactive', 'suspended'])) {
        $where[] = 'status = ?';
        $params[] = $status;
    }
    
    // Search
    $search = $_GET['search'] ?? null;
    if ($search) {
        $where[] = '(full_name LIKE ? OR email LIKE ? OR phone LIKE ?)';
        $search_term = "%$search%";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
    }
    
    // Date range
    $date_from = $_GET['date_from'] ?? null;
    $date_to = $_GET['date_to'] ?? null;
    
    if ($date_from) {
        $where[] = 'DATE(created_at) >= ?';
        $params[] = $date_from;
    }
    
    if ($date_to) {
        $where[] = 'DATE(created_at) <= ?';
        $params[] = $date_to;
    }
    
    $where_clause = implode(' AND ', $where);
    
    // Get total count
    $count_query = "SELECT COUNT(*) as total FROM users WHERE $where_clause";
    $count_result = db_fetch($count_query, $params);
    $total_count = $count_result ? $count_result['total'] : 0;
    
    // Pagination
    $page = max(1, intval($_GET['page'] ?? 1));
    $per_page = 20;
    $offset = ($page - 1) * $per_page;
    $total_pages = ceil($total_count / $per_page);
    
    // Get users
    $query = "SELECT 
                u.*,
                (SELECT COUNT(*) FROM queue WHERE user_id = u.id) as total_queue,
                (SELECT COUNT(*) FROM queue WHERE user_id = u.id AND status = 'completed') as completed_queue,
                (SELECT SUM(total_price) FROM queue WHERE user_id = u.id AND status = 'completed') as total_spent,
                (SELECT COUNT(*) FROM lesson_completions WHERE user_id = u.id) as lessons_completed
              FROM users u
              WHERE $where_clause
              ORDER BY created_at DESC
              LIMIT ? OFFSET ?";
    
    $params[] = $per_page;
    $params[] = $offset;
    
    $users = db_fetch_all($query, $params);
    
    // Get stats
    $stats = get_users_stats();
    
    // Display page
    display_users_list($users, $stats, [
        'page' => $page,
        'total_pages' => $total_pages,
        'total_count' => $total_count,
        'per_page' => $per_page,
        'filters' => [
            'role' => $role,
            'status' => $status,
            'search' => $search,
            'date_from' => $date_from,
            'date_to' => $date_to
        ]
    ]);
}

/**
 * View user
 */
function view_user($id) {
    if (!$id) {
        header('Location: users.php');
        exit;
    }
    
    $query = "SELECT 
                u.*,
                (SELECT COUNT(*) FROM queue WHERE user_id = u.id) as total_queue,
                (SELECT COUNT(*) FROM queue WHERE user_id = u.id AND status = 'waiting') as waiting_queue,
                (SELECT COUNT(*) FROM queue WHERE user_id = u.id AND status = 'completed') as completed_queue,
                (SELECT SUM(total_price) FROM queue WHERE user_id = u.id AND status = 'completed') as total_spent,
                (SELECT COUNT(*) FROM lesson_completions WHERE user_id = u.id) as lessons_completed,
                (SELECT COUNT(*) FROM resource_downloads WHERE user_id = u.id) as resources_downloaded
              FROM users u
              WHERE u.id = ?";
    
    $user = db_fetch($query, [$id]);
    
    if (!$user) {
        $_SESSION['error_message'] = 'Usuario no encontrado';
        header('Location: users.php');
        exit;
    }
    
    // Get queue history
    $queue_query = "SELECT 
                      q.*,
                      e.event_name,
                      e.event_date
                    FROM queue q
                    LEFT JOIN events e ON q.event_id = e.id
                    WHERE q.user_id = ?
                    ORDER BY q.created_at DESC
                    LIMIT 10";
    
    $queue_history = db_fetch_all($queue_query, [$id]);
    
    // Get activity log
    $activity_query = "SELECT * FROM user_activity 
                       WHERE user_id = ? 
                       ORDER BY created_at DESC
                       LIMIT 10";
    
    $activity = db_fetch_all($activity_query, [$id]);
    
    // Get lesson completions
    $lessons_query = "SELECT * FROM lesson_completions 
                      WHERE user_id = ? 
                      ORDER BY completed_at DESC";
    
    $lessons = db_fetch_all($lessons_query, [$id]);
    
    // Display page
    display_user_view($user, $queue_history, $activity, $lessons);
}

/**
 * Create user
 */
function create_user() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = [
            'full_name' => trim($_POST['full_name'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'password' => $_POST['password'] ?? '',
            'confirm_password' => $_POST['confirm_password'] ?? '',
            'role' => $_POST['role'] ?? 'client',
            'is_student' => isset($_POST['is_student']) ? 1 : 0,
            'is_business' => isset($_POST['is_business']) ? 1 : 0,
            'status' => $_POST['status'] ?? 'active'
        ];
        
        // Validate
        $errors = [];
        
        if (empty($data['full_name'])) {
            $errors[] = 'El nombre completo es requerido';
        }
        
        if (empty($data['email'])) {
            $errors[] = 'El email es requerido';
        } elseif (!validate_email($data['email'])) {
            $errors[] = 'Email inválido';
        } elseif (get_user_by_email($data['email'])) {
            $errors[] = 'El email ya está registrado';
        }
        
        if (empty($data['phone'])) {
            $errors[] = 'El teléfono es requerido';
        } elseif (!validate_phone($data['phone'])) {
            $errors[] = 'Teléfono inválido';
        }
        
        if (empty($data['password'])) {
            $errors[] = 'La contraseña es requerida';
        } elseif (strlen($data['password']) < 6) {
            $errors[] = 'La contraseña debe tener al menos 6 caracteres';
        } elseif ($data['password'] !== $data['confirm_password']) {
            $errors[] = 'Las contraseñas no coinciden';
        }
        
        if (!in_array($data['role'], ['admin', 'installer', 'client'])) {
            $errors[] = 'Rol inválido';
        }
        
        if (empty($errors)) {
            // Create user
            $user_data = [
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => password_hash($data['password'], PASSWORD_DEFAULT),
                'role' => $data['role'],
                'is_student' => $data['is_student'],
                'is_business' => $data['is_business'],
                'status' => $data['status'],
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            $user_id = db_insert('users', $user_data);
            
            if ($user_id) {
                // Log activity
                $admin_id = $_SESSION['user_id'];
                log_user_activity($admin_id, 'user_create', "Created user: {$data['email']}");
                
                $_SESSION['success_message'] = 'Usuario creado exitosamente';
                header("Location: users.php?action=view&id=$user_id");
                exit;
            } else {
                $errors[] = 'Error al crear el usuario en la base de datos';
            }
        }
        
        // Display form with errors
        display_user_form('create', null, $data, $errors);
        
    } else {
        // Display empty form
        display_user_form('create');
    }
}

/**
 * Edit user
 */
function edit_user($id) {
    if (!$id) {
        header('Location: users.php');
        exit;
    }
    
    // Get current user
    $user = db_fetch("SELECT * FROM users WHERE id = ?", [$id]);
    
    if (!$user) {
        $_SESSION['error_message'] = 'Usuario no encontrado';
        header('Location: users.php');
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = [
            'full_name' => trim($_POST['full_name'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'role' => $_POST['role'] ?? $user['role'],
            'is_student' => isset($_POST['is_student']) ? 1 : 0,
            'is_business' => isset($_POST['is_business']) ? 1 : 0,
            'status' => $_POST['status'] ?? $user['status']
        ];
        
        // Validate
        $errors = [];
        
        if (empty($data['full_name'])) {
            $errors[] = 'El nombre completo es requerido';
        }
        
        if (empty($data['phone'])) {
            $errors[] = 'El teléfono es requerido';
        } elseif (!validate_phone($data['phone'])) {
            $errors[] = 'Teléfono inválido';
        }
        
        if (!in_array($data['role'], ['admin', 'installer', 'client'])) {
            $errors[] = 'Rol inválido';
        }
        
        // Password change if provided
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if ($password) {
            if (strlen($password) < 6) {
                $errors[] = 'La contraseña debe tener al menos 6 caracteres';
            } elseif ($password !== $confirm_password) {
                $errors[] = 'Las contraseñas no coinciden';
            }
        }
        
        if (empty($errors)) {
            // Prepare update data
            $update_data = [
                'full_name' => $data['full_name'],
                'phone' => $data['phone'],
                'role' => $data['role'],
                'is_student' => $data['is_student'],
                'is_business' => $data['is_business'],
                'status' => $data['status'],
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            // Update password if provided
            if ($password) {
                $update_data['password'] = password_hash($password, PASSWORD_DEFAULT);
            }
            
            // Update user
            $result = db_update('users', $update_data, 'id = ?', [$id]);
            
            if ($result) {
                // Log activity
                $admin_id = $_SESSION['user_id'];
                log_user_activity($admin_id, 'user_update', "Updated user: {$user['email']}");
                
                $_SESSION['success_message'] = 'Usuario actualizado exitosamente';
                header("Location: users.php?action=view&id=$id");
                exit;
            } else {
                $errors[] = 'Error al actualizar el usuario';
            }
        }
        
        // Display form with errors
        display_user_form('edit', $id, array_merge($user, $data), $errors);
        
    } else {
        // Display form with current data
        display_user_form('edit', $id, $user);
    }
}

/**
 * Delete user
 */
function delete_user($id) {
    if (!$id) {
        header('Location: users.php');
        exit;
    }
    
    $user = db_fetch("SELECT * FROM users WHERE id = ?", [$id]);
    
    if (!$user) {
        $_SESSION['error_message'] = 'Usuario no encontrado';
        header('Location: users.php');
        exit;
    }
    
    // Check if user has queue entries
    $queue_count = db_count('queue', 'user_id = ?', [$id]);
    
    if ($queue_count > 0) {
        // Instead of deleting, mark as inactive
        $result = db_update('users', ['status' => 'inactive'], 'id = ?', [$id]);
        
        if ($result) {
            // Log activity
            $admin_id = $_SESSION['user_id'];
            log_user_activity($admin_id, 'user_deactivate', "Deactivated user: {$user['email']}");
            
            $_SESSION['success_message'] = 'Usuario desactivado (tiene entradas en fila)';
        } else {
            $_SESSION['error_message'] = 'Error al desactivar usuario';
        }
    } else {
        // Delete user
        $result = db_delete('users', 'id = ?', [$id]);
        
        if ($result) {
            // Also delete related data
            db_delete('user_activity', 'user_id = ?', [$id]);
            db_delete('lesson_completions', 'user_id = ?', [$id]);
            db_delete('resource_downloads', 'user_id = ?', [$id]);
            
            // Log activity
            $admin_id = $_SESSION['user_id'];
            log_user_activity($admin_id, 'user_delete', "Deleted user: {$user['email']}");
            
            $_SESSION['success_message'] = 'Usuario eliminado exitosamente';
        } else {
            $_SESSION['error_message'] = 'Error al eliminar usuario';
        }
    }
    
    header('Location: users.php');
    exit;
}

/**
 * Activate user
 */
function activate_user($id) {
    if (!$id) {
        header('Location: users.php');
        exit;
    }
    
    $result = db_update('users', ['status' => 'active'], 'id = ?', [$id]);
    
    if ($result) {
        // Log activity
        $admin_id = $_SESSION['user_id'];
        $user = db_fetch("SELECT email FROM users WHERE id = ?", [$id]);
        if ($user) {
            log_user_activity($admin_id, 'user_activate', "Activated user: {$user['email']}");
        }
        
        $_SESSION['success_message'] = 'Usuario activado exitosamente';
    } else {
        $_SESSION['error_message'] = 'Error al activar usuario';
    }
    
    header('Location: users.php');
    exit;
}

/**
 * Deactivate user
 */
function deactivate_user($id) {
    if (!$id) {
        header('Location: users.php');
        exit;
    }
    
    $result = db_update('users', ['status' => 'inactive'], 'id = ?', [$id]);
    
    if ($result) {
        // Log activity
        $admin_id = $_SESSION['user_id'];
        $user = db_fetch("SELECT email FROM users WHERE id = ?", [$id]);
        if ($user) {
            log_user_activity($admin_id, 'user_deactivate', "Deactivated user: {$user['email']}");
        }
        
        $_SESSION['success_message'] = 'Usuario desactivado exitosamente';
    } else {
        $_SESSION['error_message'] = 'Error al desactivar usuario';
    }
    
    header('Location: users.php');
    exit;
}

/**
 * Impersonate user (admin only)
 */
function impersonate_user($id) {
    if (!$id) {
        header('Location: users.php');
        exit;
    }
    
    // Only allow for non-admin users
    $user = db_fetch("SELECT * FROM users WHERE id = ? AND role != 'admin'", [$id]);
    
    if (!$user) {
        $_SESSION['error_message'] = 'No se puede impersonar a este usuario';
        header('Location: users.php');
