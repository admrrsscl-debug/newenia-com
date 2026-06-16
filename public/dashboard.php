<?php
// Dashboard Educativo Newenia Spots
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Verificar autenticación usando función de auth.php
if (!is_authenticated() || !has_role('client')) {
    header('Location: login.php');
    exit;
}

// Obtener datos del usuario
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_email = $_SESSION['user_email'];

// Obtener información de la instalación
$conn = get_db_connection();
$installation_info = null;
$course_progress = [];
$available_resources = [];

if ($conn) {
    // Obtener última instalación del usuario
    $sql = "SELECT q.*, e.name as event_name, e.location, e.event_date,
                   GROUP_CONCAT(f.feature_name SEPARATOR ', ') as features
            FROM queue q
            LEFT JOIN events e ON q.event_id = e.event_id
            LEFT JOIN queue_features f ON q.id = f.queue_id
            WHERE q.user_id = ? AND q.status = 'completed'
            GROUP BY q.id
            ORDER BY q.created_at DESC
            LIMIT 1";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $installation_info = $result->fetch_assoc();
    }
    $stmt->close();
    
    // Obtener progreso del curso
    $sql = "SELECT * FROM course_progress 
            WHERE user_id = ? 
            ORDER BY FIELD(module_id, 'day1', 'day2', 'day3', 'day4', 'day5', 'day6', 'day7')";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $course_progress[] = $row;
    }
    $stmt->close();
    
    // Obtener recursos disponibles
    $sql = "SELECT r.*, 
                   (SELECT COUNT(*) FROM resource_downloads rd 
                    WHERE rd.resource_id = r.id AND rd.user_id = ?) as downloaded
            FROM resources r
            WHERE r.is_active = TRUE 
            AND (r.requires_access = FALSE OR ? = TRUE)
            ORDER BY r.is_premium, r.created_at";
    
    $requires_access = $installation_info ? TRUE : FALSE;
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ii', $user_id, $requires_access);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $available_resources[] = $row;
    }
    $stmt->close();
}

// Módulos del curso
$course_modules = [
    'day1' => [
        'title' => 'Día 1: Instalación y configuración básica',
        'description' => 'Primeros pasos con OpenClaw, interfaz básica, comandos esenciales',
        'duration' => '45 min',
        'resources' => ['guide_quick_start', 'video_installation']
    ],
    'day2' => [
        'title' => 'Día 2: Automatización de WhatsApp',
        'description' => 'Configuración de respuestas automáticas, gestión de contactos',
        'duration' => '60 min',
        'resources' => ['template_whatsapp']
    ],
    'day3' => [
        'title' => 'Día 3: Integración con Gmail/Calendario',
        'description' => 'Lectura y respuesta de emails, agendamiento automático',
        'duration' => '50 min',
        'resources' => []
    ],
    'day4' => [
        'title' => 'Día 4: Speech-to-Text y voz',
        'description' => 'Comandos por voz, transcripción, Text-to-Speech',
        'duration' => '55 min',
        'resources' => []
    ],
    'day5' => [
        'title' => 'Día 5: Dashboard y monitoreo',
        'description' => 'Panel de control, logs, métricas de uso',
        'duration' => '40 min',
        'resources' => []
    ],
    'day6' => [
        'title' => 'Día 6: Proyectos prácticos',
        'description' => 'Casos de uso reales, automatizaciones avanzadas',
        'duration' => '75 min',
        'resources' => ['script_backup']
    ],
    'day7' => [
        'title' => 'Día 7: Optimización y troubleshooting',
        'description' => 'Solución de problemas, optimización de performance',
        'duration' => '50 min',
        'resources' => ['guide_advanced', 'cheatsheet_commands']
    ]
];

// Calcular progreso general
$total_modules = count($course_modules);
$completed_modules = 0;
$total_time = 0;

foreach ($course_progress as $progress) {
    if ($progress['status'] === 'completed') {
        $completed_modules++;
        $total_time += $progress['time_spent'];
    }
}

$progress_percentage = $total_modules > 0 ? round(($completed_modules / $total_modules) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Educativo - Newenia Spots</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <!-- CSS Personalizado -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        .dashboard-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            width: 280px;
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
            color: white;
            padding: 0;
            z-index: 1000;
            overflow-y: auto;
        }
        
        .dashboard-main {
            margin-left: 280px;
            min-height: 100vh;
            background-color: #f8fafc;
        }
        
        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid #334155;
        }
        
        .sidebar-logo {
            font-size: 1.5rem;
            font-weight: 700;
            color: #60a5fa;
            margin-bottom: 0.5rem;
        }
        
        .sidebar-user {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #334155;
        }
        
        .sidebar-nav {
            padding: 1rem 0;
        }
        
        .nav-item {
            margin-bottom: 0.25rem;
        }
        
        .nav-link {
            color: #cbd5e1;
            padding: 0.75rem 1.5rem;
            border-left: 3px solid transparent;
            transition: all 0.2s;
        }
        
        .nav-link:hover, .nav-link.active {
            color: white;
            background-color: rgba(96, 165, 250, 0.1);
            border-left-color: #60a5fa;
        }
        
        .nav-link i {
            width: 20px;
            margin-right: 0.75rem;
        }
        
        .sidebar-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid #334155;
            font-size: 0.875rem;
            color: #94a3b8;
        }
        
        .dashboard-header {
            background-color: white;
            border-bottom: 1px solid #e2e8f0;
            padding: 1rem 2rem;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .dashboard-content {
            padding: 2rem;
        }
        
        .progress-circle {
            width: 120px;
            height: 120px;
            position: relative;
        }
        
        .progress-circle svg {
            width: 120px;
            height: 120px;
            transform: rotate(-90deg);
        }
        
        .progress-circle-bg {
            fill: none;
            stroke: #e2e8f0;
            stroke-width: 8;
        }
        
        .progress-circle-fill {
            fill: none;
            stroke: #3b82f6;
            stroke-width: 8;
            stroke-linecap: round;
            stroke-dasharray: 314;
            stroke-dashoffset: calc(314 - (314 * <?php echo $progress_percentage; ?> / 100));
            transition: stroke-dashoffset 0.5s ease;
        }
        
        .progress-circle-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 1.5rem;
            font-weight: 700;
            color: #1e293b;
        }
        
        .module-card {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            transition: all 0.3s;
            overflow: hidden;
        }
        
        .module-card:hover {
            border-color: #3b82f6;
            box-shadow: 0 10px 25px rgba(59, 130, 246, 0.1);
        }
        
        .module-status {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
        }
        
        .status-not-started {
            background-color: #e2e8f0;
            color: #64748b;
        }
        
        .status-in-progress {
            background-color: #fef3c7;
            color: #d97706;
        }
        
        .status-completed {
            background-color: #d1fae5;
            color: #059669;
        }
        
        .resource-card {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 1rem;
            transition: all 0.2s;
        }
        
        .resource-card:hover {
            border-color: #3b82f6;
            transform: translateY(-2px);
        }
        
        .resource-icon {
            width: 48px;
            height: 48px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }
        
        .icon-pdf { background-color: #fee2e2; color: #dc2626; }
        .icon-video { background-color: #dbeafe; color: #2563eb; }
        .icon-template { background-color: #f0f9ff; color: #0ea5e9; }
        .icon-script { background-color: #f0fdf4; color: #16a34a; }
        .icon-cheatsheet { background-color: #fef3c7; color: #d97706; }
        
        @media (max-width: 992px) {
            .dashboard-sidebar {
                width: 100%;
                position: relative;
                height: auto;
            }
            
            .dashboard-main {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="dashboard-sidebar d-none d-lg-block">
        <div class="sidebar-header">
            <div class="sidebar-logo">NEWENIA ACADEMY</div>
            <p class="small mb-0 text-slate-300">Dashboard educativo OpenClaw</p>
        </div>
        
        <div class="sidebar-user">
            <div class="d-flex align-items-center">
                <div class="rounded-circle bg-primary bg-opacity-10 p-2 me-3">
                    <i class="bi bi-person-circle fs-4 text-primary"></i>
                </div>
                <div>
                    <h6 class="mb-0"><?php echo htmlspecialchars($user_name); ?></h6>
                    <small class="text-slate-300"><?php echo htmlspecialchars($user_email); ?></small>
                </div>
            </div>
        </div>
        
        <div class="sidebar-nav">
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link active" href="#">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#course">
                        <i class="bi bi-journals"></i> Curso de 7 días
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#resources">
                        <i class="bi bi-folder"></i> Recursos
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#community">
                        <i class="bi bi-people"></i> Comunidad
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#support">
                        <i class="bi bi-question-circle"></i> Soporte
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="settings.php">
                        <i class="bi bi-gear"></i> Configuración
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="sidebar-footer">
            <div class="mb-2">
                <i class="bi bi-lightning-charge text-warning me-2"></i>
                <strong>OpenClaw v2026.3.8</strong>
            </div>
            <div class="small">
                <i class="bi bi-calendar-check me-1"></i>
                Acceso válido hasta: 
                <?php 
                if ($installation_info) {
                    $expiry = date('d/m/Y', strtotime($installation_info['created_at'] . ' +90 days'));
                    echo $expiry;
                } else {
                    echo 'No disponible';
                }
                ?>
            </div>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="dashboard-main">
        <!-- Header -->
        <div class="dashboard-header d-flex justify-content-between align-items-center">
            <div>
                <h1 class="h3 mb-0">Dashboard Educativo</h1>
                <p class="text-muted mb-0">Bienvenido al curso de OpenClaw</p>
            </div>
            <div class="d-flex align-items-center">
                <button class="btn btn-outline-primary me-2 d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMobile">
                    <i class="bi bi-list"></i>
                </button>
                <a href="logout.php" class="btn btn-outline-danger">
                    <i class="bi bi-box-arrow-right me-1"></i> Salir
                </a>
            </div>
        </div>
        
        <!-- Content -->
        <div class="dashboard-content">
            <!-- Resumen -->
            <div class="row mb-5">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <h3 class="h5 fw-bold mb-4">Tu progreso en el curso</h3>
                            <div class="row align-items-center">
                                <div class="col-auto">
                                    <div class="progress-circle">
                                        <svg>
                                            <circle class="progress-circle-bg" cx="60" cy="60" r="50"></circle>
                                            <circle class="progress-circle-fill" cx="60" cy="60" r="50"></circle>
                                        </svg>
                                        <div class="progress-circle-text"><?php echo $progress_percentage; ?>%</div>
                                    </div>
                                </div>
                                <div class="col">
                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <div class="text-center">
                                                <div class="h2 fw-bold text-primary mb-1"><?php echo $completed_modules; ?></div>
                                                <div class="text-muted">Módulos completados</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <div class="text-center">
                                                <div class="h2 fw-bold text-primary mb-1"><?php echo $total_modules - $completed_modules; ?></div>
                                                <div class="text-muted">Módulos pendientes</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <div class="text-center">
                                                <div class="h2 fw-bold text-primary mb-1"><?php echo $total_time; ?></div>
                                                <div class="text-muted">Minutos dedicados</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <div class="progress" style="height: 10px;">
                                            <div class="progress-bar" role="progressbar" 
                                                 style="width: <?php echo $progress_percentage; ?>%;"
                                                 aria-valuenow="<?php echo $progress_percentage; ?>" 
                                                 aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                        <div class="d-flex justify-content-between mt-1">
                                            <small class="text-muted">Inicio</small>
                                            <small class="text-muted"><?php echo $progress_percentage; ?>% completado</small>
                                            <small class="text-muted">Certificación</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <h3 class="h5 fw-bold mb-4">Tu instalación</h3>
                            <?php if ($installation_info): ?>
                            <div class="mb-3">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="bi bi-calendar-event text-primary me-2"></i>
                                    <div>
                                        <small class="text-muted">Evento</small>
                                        <div class="fw-bold"><?php echo htmlspecialchars($installation_info['event_name']); ?></div>
                                    </div>
                                </div>
                                
                                <div class="d-flex align-items-center mb-2">
                                    <i class="bi bi-geo-alt text-primary me-2"></i>
                                    <div>
                                        <small class="text-muted">Ubicación</small>
                                        <div class="fw-bold"><?php echo htmlspecialchars($installation_info['location']); ?></div>
                                    </div>
                                </div>
                                
                                <div class="d-flex align-items-center mb-2">
                                    <i class="bi bi-cash-stack text-primary me-2"></i>
                                    <div>
                                        <small class="text-muted">Inversión</small>
                                        <div class="fw-bold">USD $<?php echo number_format($installation_info['total_price'], 0); ?></div>
                                    </div>
                                </div>
                                
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-puzzle text-primary me-2"></i>
                                    <div>
                                        <small class="text-muted">Funcionalidades</small>
                                        <div class="fw-bold"><?php echo htmlspecialchars($installation_info['features'] ?? 'Básica'); ?></div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="alert alert-success mt-3">
                                <i class="bi bi-check-circle me-2"></i>
                                <small>Instalación completada el <?php echo date('d/m/Y', strtotime($installation_info['created_at'])); ?></small>
                            </div>
                            <?php else: ?>
                            <div class="text-center py-4">
                                <i class="bi bi-info-circle fs-1 text-muted mb-3 d-block"></i>
                                <p class="text-muted mb-0">No hay información de instalación disponible.</p>
                                <a href="../index.php#qr-fila" class="btn btn-sm btn-outline-primary mt-2">
                                    <i class="bi bi-qr-code-scan me-1"></i>Obtener turno
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Curso de 7 días -->
            <div id="course" class="mb-5">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="h4 fw-bold">Curso de 7 días</h2>
                    <a href="#" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-download me-1"></i>Descargar programa completo
                    </a>
                </div>
                
                <div class="row g-4">
                    <?php foreach ($course_modules as $module_id => $module): 
                        $progress = array_filter($course_progress, function($p) use ($module_id) {
                            return $p['module_id'] === $module_id;
                        });
                        $progress = reset($progress);
                        
                        $status = $progress['status'] ?? 'not_started';
                        $status_class = 'status-' . str_replace('_', '-', $status);
                        $status_text = [
                            'not_started' => 'No iniciado',
                            'in_progress' => 'En progreso',
                            'completed' => 'Completado'
                        ][$status];
                    ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="module-card">
                            <div class="p-3">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <span class="badge bg-light text-dark mb-2"><?php echo $module['duration']; ?></span>
                                        <h4 class="h6 fw-bold mb-1"><?php echo $module['title']; ?></h4>
                                    </div>
                                    <div class="module-status <?php echo $status_class; ?>" 
                                         title="<?php echo $status_text; ?>">
                                        <?php if ($status === 'completed'): ?>
                                        <i class="bi bi-check"></i>
                                        <?php elseif ($status === 'in_progress'): ?>
                                        <i class="bi bi-arrow-clockwise"></i>
                                        <?php else: ?>
                                        <i class="bi bi-dash"></i>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <p class="small text-muted mb-3"><?php echo $module['description']; ?></p>
                                
                                <?php if (!empty($module['resources'])): ?>
                                <div class="mb-3">
                                    <small class="text-muted d-block mb-1">Recursos incluidos:</small>
                                    <div class="d-flex flex-wrap gap-1">
                                        <?php foreach ($module['resources'] as $resource_id): ?>
                                        <span class="badge bg-light text-dark">
                                            <i class="bi bi-paperclip me-1"></i><?php echo $resource_id; ?>
                                        </span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">
                                        <?php if ($progress && $progress['completed_at']): ?>
                                        Completado: <?php echo date('d/m', strtotime($progress['completed_at'])); ?>
                                        <?php elseif ($progress && $progress['started_at']): ?>
                                        En progreso desde: <?php echo date('d/m', strtotime($progress['started_at'])); ?>
                                        <?php else: ?>
                                        No iniciado
                                        <?php endif; ?>
                                    </small>
                                    
                                    <?php if ($status === 'not_started'): ?>
                                    <button class="btn btn-sm btn-outline-primary" 
                                            onclick="startModule('<?php echo $module_id; ?>')">
                                        <i class="bi bi-play me-1"></i>Comenzar
                                    </button>
                                    <?php elseif ($status === 'in_progress'): ?>
                                    <button class="btn btn-sm btn-primary" 
                                            onclick="continueModule('<?php echo $module_id; ?>')">
                                        <i class="bi bi-play-fill me-1"></i>Continuar
                                    </button>
                                    <?php else: ?>
                                    <button class="btn btn-sm btn-success" 
                                            onclick="reviewModule('<?php echo $module_id; ?>')">
                                        <i class="bi bi-eye me-1"></i>Repasar
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Recursos -->
            <div id="resources" class="mb-5">
                <h2 class="h4 fw-bold mb-4">Recursos exclusivos</h2>
                
                <?php if (empty($available_resources)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-folder-x fs-1 text-muted mb-3 d-block"></i>
                    <p class="text-muted mb-0">No hay recursos disponibles.</p>
                    <small class="text-muted">Completa tu instalación para acceder a los recursos.</small>
                </div>
                <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($available_resources as $resource): 
                        $icon_class = 'icon-' . $resource['type'];
                        $icon_map = [
                            'pdf' => 'bi-file-earmark-pdf',
                            'video' => 'bi-play-circle',
                            'template' => 'bi-file-earmark-text',
                            'script' => 'bi-code-slash',
                            'cheatsheet' => 'bi-card-checklist'
                        ];
                        $icon = $icon_map[$resource['type']] ?? 'bi-file-earmark';
                    ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="resource-card">
                            <div class="resource-icon <?php echo $icon_class; ?>">
                                <i class="bi <?php echo $icon; ?>"></i>
                            </div>
                            
                            <h5 class="h6 fw-bold mb-2"><?php echo htmlspecialchars($resource['title']); ?></h5>
                            <p class="small text-muted mb-3"><?php echo htmlspecialchars($resource['description']); ?></p>
                            
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <?php if ($resource['is_premium']): ?>
                                    <span class="badge bg-warning">Premium</span>
                                    <?php endif; ?>
                                    <small class="text-muted">
                                        <?php if ($resource['file_size']): ?>
                                        <?php echo round($resource['file_size'] / 1024 / 1024, 2); ?> MB
                                        <?php endif; ?>
                                    </small>
                                </div>
                                
                                <div>
                                    <?php if ($resource['downloaded'] > 0): ?>
                                    <small class="text-muted me-2">
                                        <i class="bi bi-download"></i> <?php echo $resource['downloaded']; ?>
                                    </small>
                                    <?php endif; ?>
                                    
                                    <button class="btn btn-sm btn-outline-primary" 
                                            onclick="downloadResource(<?php echo $resource['id']; ?>)">
                                        <i class="bi bi-download"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Comunidad y Soporte -->
            <div class="row">
                <div class="col-lg-6 mb-4">
                    <div id="community" class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <h3 class="h5 fw-bold mb-4">Comunidad</h3>
                            <div class="mb-4">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="rounded-circle bg-success bg-opacity-10 p-2 me-3">
                                        <i class="bi bi-whatsapp fs-4 text-success"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-1">Grupo WhatsApp Exclusivo</h6>
                                        <p class="small text-muted mb-0">Comunidad de usuarios OpenClaw</p>
                                    </div>
                                </div>
                                
                                <div class="d-flex align-items-center mb-3">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-2 me-3">
                                        <i class="bi bi-chat-dots fs-4 text-primary"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-1">Foro de Preguntas</h6>
                                        <p class="small text-muted mb-0">Pregunta y comparte soluciones</p>
                                    </div>
                                </div>
                                
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle bg-warning bg-opacity-10 p-2 me-3">
                                        <i class="bi bi-calendar-event fs-4 text-warning"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-1">Eventos en Vivo Mensuales</h6>
                                        <p class="small text-muted mb-0">Webinars y sesiones de Q&A</p>
                                    </div>
                                </div>
                            </div>
                            
                            <a href="#" class="btn btn-primary w-100">
                                <i class="bi bi-people me-2"></i>Unirse a la comunidad
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <div id="support" class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <h3 class="h5 fw-bold mb-4">Soporte Técnico</h3>
                            <div class="mb-4">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="rounded-circle bg-info bg-opacity-10 p-2 me-3">
                                        <i class="bi bi-question-circle fs-4 text-info"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-1">Base de Conocimiento</h6>
                                        <p class="small text-muted mb-0">Artículos y tutoriales detallados</p>
                                    </div>
                                </div>
                                
                                <div class="d-flex align-items-center mb-3">
                                    <div class="rounded-circle bg-danger bg-opacity-10 p-2 me-3">
                                        <i class="bi bi-ticket-detailed fs-4 text-danger"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-1">Sistema de Tickets</h6>
                                        <p class="small text-muted mb-0">Soporte prioritario para problemas</p>
                                    </div>
                                </div>
                                
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle bg-secondary bg-opacity-10 p-2 me-3">
                                        <i class="bi bi-telephone fs-4 text-secondary"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-1">Soporte por WhatsApp</h6>
                                        <p class="small text-muted mb-0">Respuesta en menos de 24 horas</p>
                                    </div>
                                </div>
                            </div>
                            
                            <a href="support.php" class="btn btn-outline-primary w-100">
                                <i class="bi bi-headset me-2"></i>Solicitar soporte
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Sidebar Mobile (Offcanvas) -->
    <div class="offcanvas offcanvas-start d-lg-none" tabindex="-1" id="sidebarMobile">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title">NEWENIA ACADEMY</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body">
            <!-- Contenido igual al sidebar desktop -->
            <div class="sidebar-user mb-4">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-primary bg-opacity-10 p-2 me-3">
                        <i class="bi bi-person-circle fs-4 text-primary"></i>
                    </div>
                    <div>
                        <h6 class="mb-0"><?php echo htmlspecialchars($user_name); ?></h6>
                        <small class="text-muted"><?php echo htmlspecialchars($user_email); ?></small>
                    </div>
                </div>
            </div>
            
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link active" href="#">
                        <i class="bi bi-speedometer2 me-2"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#course">
                        <i class="bi bi-journals me-2"></i> Curso de 7 días
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#resources">
                        <i class="bi bi-folder me-2"></i> Recursos
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#community">
                        <i class="bi bi-people me-2"></i> Comunidad
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#support">
                        <i class="bi bi-question-circle me-2"></i> Soporte
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="settings.php">
                        <i class="bi bi-gear me-2"></i> Configuración
                    </a>
                </li>
            </ul>
            
            <div class="mt-4 pt-4 border-top">
                <div class="small text-muted">
                    <i class="bi bi-lightning-charge text-warning me-2"></i>
                    <strong>OpenClaw v2026.3.8</strong>
                </div>
                <div class="small text-muted mt-2">
                    <i class="bi bi-calendar-check me-1"></i>
                    Acceso válido hasta: 
                    <?php 
                    if ($installation_info) {
                        $expiry = date('d/m/Y', strtotime($installation_info['created_at'] . ' +90 days'));
                        echo $expiry;
                    } else {
                        echo 'No disponible';
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Funciones para módulos
        function startModule(moduleId) {
            if (confirm('¿Comenzar este módulo ahora?')) {
                // Enviar petición AJAX para iniciar módulo
                fetch('api/start_module.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        module_id: moduleId,
                        user_id: <?php echo $user_id; ?>
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('¡Módulo iniciado! Redirigiendo...');
                        window.location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al iniciar módulo');
                });
            }
        }
        
        function continueModule(moduleId) {
            // Redirigir al contenido del módulo
            window.location.href = 'module.php?id=' + moduleId;
        }
        
        function reviewModule(moduleId) {
            // Redirigir para repasar
            window.location.href = 'module.php?id=' + moduleId + '&review=true';
        }
        
        // Funciones para recursos
        function downloadResource(resourceId) {
            // Abrir en nueva pestaña
            window.open('download.php?id=' + resourceId, '_blank');
            
            // Registrar descarga
            fetch('api/register_download.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    resource_id: resourceId,
                    user_id: <?php echo $user_id; ?>
                })
            })
            .catch(error => console.error('Error registrando descarga:', error));
        }
        
        // Actualizar progreso del círculo cuando se carga la página
        document.addEventListener('DOMContentLoaded', function() {
            const progressCircle = document.querySelector('.progress-circle-fill');
            if (progressCircle) {
                // La animación ya está en CSS
                progressCircle.style.strokeDashoffset = progressCircle.style.strokeDashoffset;
            }
            
            // Smooth scroll para enlaces internos
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    e.preventDefault();
                    const targetId = this.getAttribute('href');
                    if (targetId === '#') return;
                    
                    const targetElement = document.querySelector(targetId);
                    if (targetElement) {
                        targetElement.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });
            
            // Auto-hide alerts después de 5 segundos
            setTimeout(() => {
                document.querySelectorAll('.alert').forEach(alert => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                });
            }, 5000);
        });
        
        // Actualizar tiempo en línea
        let onlineTime = 0;
        setInterval(() => {
            onlineTime++;
            const hours = Math.floor(onlineTime / 3600);
            const minutes = Math.floor((onlineTime % 3600) / 60);
            const seconds = onlineTime % 60;
            
            // Podrías mostrar esto en algún lugar si quieres
            // console.log(`Tiempo en línea: ${hours}h ${minutes}m ${seconds}s`);
        }, 1000);
    </script>
</body>
</html>