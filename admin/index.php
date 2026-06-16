<?php
/**
 * Admin Dashboard - Main Page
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

// Get admin stats
$stats = get_admin_stats();
$recent_activity = get_recent_admin_activity(10);
$upcoming_events = get_upcoming_events(5);
$recent_queue = get_recent_queue_entries(10);

// Page title
$page_title = 'Dashboard Administrador - Newenia Spots';

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <link href="/assets/css/style.css" rel="stylesheet">
    <link href="/assets/css/admin.css" rel="stylesheet">
    
    <style>
        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.2s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.8;
        }
        
        .quick-actions .btn {
            border-radius: 50px;
            padding: 0.5rem 1.5rem;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <!-- Admin Header -->
    <header class="admin-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">
                        <i class="bi bi-speedometer2 me-2"></i>
                        Dashboard Administrador
                    </h1>
                    <p class="mb-0 opacity-75">Newenia Spots - Sistema de Fila Virtual</p>
                </div>
                <div class="d-flex align-items-center">
                    <span class="me-3">Hola, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></span>
                    <a href="/dashboard.php" class="btn btn-outline-light btn-sm me-2">
                        <i class="bi bi-person-circle"></i> Mi Perfil
                    </a>
                    <a href="/logout.php" class="btn btn-light btn-sm">
                        <i class="bi bi-box-arrow-right"></i> Salir
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container">
        <!-- Quick Stats -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card stat-card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-subtitle mb-2 opacity-75">Usuarios Totales</h6>
                                <h2 class="card-title mb-0"><?php echo $stats['total_users']; ?></h2>
                                <small class="opacity-75"><?php echo $stats['active_users']; ?> activos</small>
                            </div>
                            <div class="stat-icon">
                                <i class="bi bi-people"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="card stat-card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-subtitle mb-2 opacity-75">Eventos Activos</h6>
                                <h2 class="card-title mb-0"><?php echo $stats['active_events']; ?></h2>
                                <small class="opacity-75"><?php echo $stats['total_events']; ?> totales</small>
                            </div>
                            <div class="stat-icon">
                                <i class="bi bi-calendar-event"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="card stat-card bg-warning text-dark">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-subtitle mb-2 opacity-75">En Fila</h6>
                                <h2 class="card-title mb-0"><?php echo $stats['queue_waiting']; ?></h2>
                                <small class="opacity-75"><?php echo $stats['queue_total']; ?> total</small>
                            </div>
                            <div class="stat-icon">
                                <i class="bi bi-clock"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="card stat-card bg-info text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-subtitle mb-2 opacity-75">Ingresos</h6>
                                <h2 class="card-title mb-0">$<?php echo number_format($stats['total_revenue'], 0); ?></h2>
                                <small class="opacity-75">USD totales</small>
                            </div>
                            <div class="stat-icon">
                                <i class="bi bi-currency-dollar"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="bi bi-lightning-charge me-2"></i>Acciones Rápidas</h5>
                    </div>
                    <div class="card-body quick-actions">
                        <div class="d-flex flex-wrap gap-2">
                            <a href="events.php?action=create" class="btn btn-primary">
                                <i class="bi bi-plus-circle me-1"></i> Nuevo Evento
                            </a>
                            <a href="queue.php" class="btn btn-success">
                                <i class="bi bi-list-task me-1"></i> Gestionar Fila
                            </a>
                            <a href="users.php" class="btn btn-info">
                                <i class="bi bi-people me-1"></i> Ver Usuarios
                            </a>
                            <a href="reports.php" class="btn btn-warning">
                                <i class="bi bi-bar-chart me-1"></i> Reportes
                            </a>
                            <a href="/system-qr.php" class="btn btn-secondary">
                                <i class="bi bi-qr-code me-1"></i> Generar QR
                            </a>
                            <a href="/dashboard.php" class="btn btn-outline-primary">
                                <i class="bi bi-mortarboard me-1"></i> Dashboard Educativo
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Two Column Layout -->
        <div class="row">
            <!-- Left Column: Recent Activity & Queue -->
            <div class="col-lg-8 mb-4">
                <!-- Recent Queue Entries -->
                <div class="card mb-4">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Turnos Recientes</h5>
                        <a href="queue.php" class="btn btn-sm btn-outline-primary">Ver Todos</a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Nombre</th>
                                        <th>Evento</th>
                                        <th>Estado</th>
                                        <th>Hora</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($recent_queue)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted">
                                                <i class="bi bi-inbox me-2"></i>No hay turnos recientes
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($recent_queue as $entry): ?>
                                            <tr>
                                                <td class="fw-bold"><?php echo $entry['queue_number']; ?></td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="me-2">
                                                            <i class="bi bi-person-circle"></i>
                                                        </div>
                                                        <div>
                                                            <div class="fw-medium"><?php echo htmlspecialchars($entry['full_name']); ?></div>
                                                            <small class="text-muted"><?php echo htmlspecialchars($entry['email']); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <small class="text-muted"><?php echo htmlspecialchars($entry['event_name'] ?? 'N/A'); ?></small>
                                                </td>
                                                <td>
                                                    <?php echo get_status_badge($entry['status']); ?>
                                                </td>
                                                <td>
                                                    <small class="text-muted"><?php echo time_ago($entry['created_at']); ?></small>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="queue.php?action=view&id=<?php echo $entry['id']; ?>" 
                                                           class="btn btn-outline-primary btn-sm" title="Ver">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                        <?php if ($entry['status'] === 'waiting'): ?>
                                                            <a href="queue.php?action=start&id=<?php echo $entry['id']; ?>" 
                                                               class="btn btn-outline-success btn-sm" title="Comenzar">
                                                                <i class="bi bi-play-circle"></i>
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="bi bi-activity me-2"></i>Actividad Reciente</h5>
                    </div>
                    <div class="card-body">
                        <div class="list-group list-group-flush">
                            <?php if (empty($recent_activity)): ?>
                                <div class="text-center py-4 text-muted">
                                    <i class="bi bi-inbox me-2"></i>No hay actividad reciente
                                </div>
                            <?php else: ?>
                                <?php foreach ($recent_activity as $activity): ?>
                                    <div class="list-group-item border-0 px-0 py-2">
                                        <div class="d-flex align-items-start">
                                            <div class="me-3">
                                                <?php echo get_activity_icon($activity['activity_type']); ?>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <h6 class="mb-0"><?php echo htmlspecialchars($activity['description']); ?></h6>
                                                    <small class="text-muted"><?php echo time_ago($activity['created_at']); ?></small>
                                                </div>
                                                <small class="text-muted">
                                                    <i class="bi bi-person me-1"></i>
                                                    <?php echo htmlspecialchars($activity['user_name'] ?? 'Usuario'); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Upcoming Events & System Status -->
            <div class="col-lg-4 mb-4">
                <!-- Upcoming Events -->
                <div class="card mb-4">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-calendar2-week me-2"></i>Próximos Eventos</h5>
                        <a href="events.php" class="btn btn-sm btn-outline-primary">Ver Todos</a>
                    </div>
                    <div class="card-body">
                        <div class="list-group list-group-flush">
                            <?php if (empty($upcoming_events)): ?>
                                <div class="text-center py-4 text-muted">
                                    <i class="bi bi-calendar-x me-2"></i>No hay eventos próximos
                                </div>
                            <?php else: ?>
                                <?php foreach ($upcoming_events as $event): ?>
                                    <div class="list-group-item border-0 px-0 py-2">
                                        <div class="d-flex align-items-start">
                                            <div class="me-3">
                                                <div class="bg-primary text-white rounded-circle p-2">
                                                    <i class="bi bi-calendar-event"></i>
                                                </div>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($event['event_name']); ?></h6>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <small class="text-muted">
                                                        <i class="bi bi-geo-alt me-1"></i>
                                                        <?php echo htmlspecialchars($event['event_location']); ?>
                                                    </small>
                                                    <span class="badge bg-<?php echo $event['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                                        <?php echo $event['status']; ?>
                                                    </span>
                                                </div>
                                                <small class="text-muted d-block mt-1">
                                                    <i class="bi bi-clock me-1"></i>
                                                    <?php echo format_date($event['event_date']); ?> 
                                                    <?php echo date('H:i', strtotime($event['start_time'])); ?>
                                                </small>
                                                <div class="mt-2">
                                                    <a href="events.php?action=view&id=<?php echo $event['id']; ?>" 
                                                       class="btn btn-sm btn-outline-primary">Ver Detalles</a>
                                                    <?php if ($event['status'] === 'active'): ?>
                                                        <a href="/system-qr.php?event=<?php echo $event['id']; ?>" 
                                                           class="btn btn-sm btn-outline-success">QR</a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- System Status -->
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="bi bi-hdd-stack me-2"></i>Estado del Sistema</h5>
                    </div>
                    <div class="card-body">
                        <div class="list-group list-group-flush">
                            <div class="list-group-item border-0 px-0 py-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span>Base de Datos</span>
                                    <span class="badge bg-success">
                                        <i class="bi bi-check-circle me-1"></i>Conectada
                                    </span>
                                </div>
                            </div>
                            <div class="list-group-item border-0 px-0 py-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span>API REST</span>
                                    <span class="badge bg-success">
                                        <i class="bi bi-check-circle me-1"></i>Operativa
                                    </span>
                                </div>
                            </div>
                            <div class="list-group-item border-0 px-0 py-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span>Notificaciones</span>
                                    <span class="badge bg-<?php echo $stats['notifications_enabled'] ? 'success' : 'warning'; ?>">
                                        <i class="bi bi-<?php echo $stats['notifications_enabled'] ? 'check' : 'exclamation'; ?>-circle me-1"></i>
                                        <?php echo $stats['notifications_enabled'] ? 'Activas