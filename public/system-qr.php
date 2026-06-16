<?php
// Sistema de Fila Virtual con QR - Newenia Spots

// Incluir archivos necesarios - RUTAS CORRECTAS
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// La sesión se inicia automáticamente en auth.php si es necesario
// NO llamar session_start() aquí para evitar duplicación

// Verificar si hay un turno activo en sesión
$current_turn = isset($_SESSION['turn_number']) ? $_SESSION['turn_number'] : null;
$estimated_wait = isset($_SESSION['estimated_wait']) ? $_SESSION['estimated_wait'] : null;

// Obtener eventos activos
$events = [];
try {
    $events = db_select('events', ['id', 'name', 'location', 'event_date', 'start_time', 'end_time', 'max_capacity', 'current_queue'], [
        'status' => 'active',
        'event_date >=' => date('Y-m-d')
    ], 'event_date ASC, start_time ASC');
} catch (Exception $e) {
    // Log error pero continuar
    error_log("Error getting events: " . $e->getMessage());
}

// Procesar formulario de registro
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    // Validar y procesar registro
    $full_name = sanitize_input($_POST['full_name'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $phone = sanitize_input($_POST['phone'] ?? '');
    $event_id = intval($_POST['event_id'] ?? 0);
    $is_student = isset($_POST['is_student']) ? 1 : 0;
    $is_business = isset($_POST['is_business']) ? 1 : 0;
    
    // Validaciones básicas
    $errors = [];
    if (empty($full_name)) $errors[] = 'Nombre completo es requerido';
    if (!validate_email($email)) $errors[] = 'Email inválido';
    if (!validate_phone($phone)) $errors[] = 'Teléfono inválido';
    if ($event_id <= 0) $errors[] = 'Selecciona un evento válido';
    
    if (empty($errors)) {
        try {
            // Verificar si ya está en fila para este evento
            $existing = db_select('queue', ['id'], [
                'event_id' => $event_id,
                'email' => $email,
                'status' => ['waiting', 'in_progress']
            ]);
            
            if (!empty($existing)) {
                $errors[] = 'Ya estás registrado en la fila para este evento';
            } else {
                // Registrar en fila
                $turn_data = [
                    'event_id' => $event_id,
                    'full_name' => $full_name,
                    'email' => $email,
                    'phone' => $phone,
                    'is_student' => $is_student,
                    'is_business' => $is_business,
                    'status' => 'waiting',
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                $turn_id = db_insert('queue', $turn_data);
                
                if ($turn_id) {
                    // Calcular número de turno
                    $turn_number = db_count('queue', ['event_id' => $event_id]);
                    
                    // Actualizar con número de turno
                    db_update('queue', ['turn_number' => $turn_number], ['id' => $turn_id]);
                    
                    // Calcular tiempo estimado
                    $estimated_wait = $turn_number * 25; // 25 minutos por turno
                    
                    // Guardar en sesión
                    $_SESSION['turn_number'] = $turn_number;
                    $_SESSION['estimated_wait'] = $estimated_wait;
                    $_SESSION['turn_id'] = $turn_id;
                    
                    // Redirigir a confirmación
                    header('Location: ?success=1&turn=' . $turn_number);
                    exit;
                } else {
                    $errors[] = 'Error al registrar en la fila';
                }
            }
        } catch (Exception $e) {
            $errors[] = 'Error del sistema: ' . $e->getMessage();
        }
    }
}

// Obtener página actual
$page = 'home';
if (isset($_GET['page'])) {
    $page = sanitize_input($_GET['page']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Newenia Spots - Sistema de Fila Virtual</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="/">
                <i class="fas fa-qrcode"></i> Newenia Spots
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="/">Inicio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/login.php">Login</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Contenido Principal -->
    <div class="container mt-4">
        <?php if (isset($_GET['success']) && $_GET['success'] == 1): ?>
            <div class="alert alert-success">
                <h4><i class="fas fa-check-circle"></i> ¡Registro Exitoso!</h4>
                <p>Tu turno es: <strong>#<?php echo $_GET['turn'] ?? 'N/A'; ?></strong></p>
                <p>Tiempo estimado de espera: <strong><?php echo $estimated_wait ?? 0; ?> minutos</strong></p>
                <p>Recibirás notificaciones por WhatsApp/Email cuando sea tu turno.</p>
                <a href="/" class="btn btn-primary">Volver al inicio</a>
            </div>
        <?php elseif (!empty($errors)): ?>
            <div class="alert alert-danger">
                <h4><i class="fas fa-exclamation-triangle"></i> Errores:</h4>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h3><i class="fas fa-qrcode"></i> Sistema de Fila Virtual</h3>
                    </div>
                    <div class="card-body">
                        <p class="lead">Regístrate en la fila para instalación de OpenClaw Spots</p>
                        
                        <?php if (empty($events)): ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-info-circle"></i> No hay eventos activos en este momento.
                            </div>
                        <?php else: ?>
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label for="event_id" class="form-label">Selecciona Evento:</label>
                                    <select class="form-select" id="event_id" name="event_id" required>
                                        <option value="">-- Selecciona un evento --</option>
                                        <?php foreach ($events as $event): ?>
                                            <option value="<?php echo $event['id']; ?>">
                                                <?php echo htmlspecialchars($event['name']); ?> - 
                                                <?php echo date('d/m/Y', strtotime($event['event_date'])); ?> 
                                                (<?php echo $event['start_time']; ?> - <?php echo $event['end_time']; ?>)
                                                - <?php echo $event['current_queue']; ?>/<?php echo $event['max_capacity']; ?> lugares
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="full_name" class="form-label">Nombre Completo *</label>
                                            <input type="text" class="form-control" id="full_name" name="full_name" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="email" class="form-label">Email *</label>
                                            <input type="email" class="form-control" id="email" name="email" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="phone" class="form-label">Teléfono *</label>
                                            <input type="tel" class="form-control" id="phone" name="phone" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Tipo de Cliente:</label>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="is_student" name="is_student">
                                                <label class="form-check-label" for="is_student">
                                                    Estudiante (30% descuento)
                                                </label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="is_business" name="is_business">
                                                <label class="form-check-label" for="is_business">
                                                    Empresa (20% adicional)
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i> 
                                    <strong>Precio base:</strong> $30 USD + $5 por funcionalidad adicional.
                                    Estudiantes: 30% descuento. Empresas: 20% adicional.
                                </div>
                                
                                <button type="submit" name="register" class="btn btn-primary btn-lg">
                                    <i class="fas fa-ticket-alt"></i> Obtener Turno
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h4><i class="fas fa-info-circle"></i> Información</h4>
                    </div>
                    <div class="card-body">
                        <h5>¿Cómo funciona?</h5>
                        <ol>
                            <li>Selecciona el evento donde quieres instalar OpenClaw</li>
                            <li>Completa tus datos personales</li>
                            <li>Recibirás un número de turno</li>
                            <li>Te notificaremos por WhatsApp cuando sea tu turno</li>
                            <li>Presenta tu QR al instalador</li>
                        </ol>
                        
                        <h5>Beneficios:</h5>
                        <ul>
                            <li>Sin filas físicas</li>
                            <li>Notificaciones en tiempo real</li>
                            <li>Dashboard educativo incluido</li>
                            <li>Soporte post-instalación</li>
                        </ul>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-clock"></i> 
                            <strong>Tiempo estimado por instalación:</strong> 25 minutos
                        </div>
                    </div>
                </div>
                
                <?php if ($current_turn): ?>
                    <div class="card mt-3">
                        <div class="card-header bg-warning">
                            <h4><i class="fas fa-user-clock"></i> Tu Turno Actual</h4>
                        </div>
                        <div class="card-body">
                            <h2 class="text-center">#<?php echo $current_turn; ?></h2>
                            <p class="text-center">Tiempo estimado: <?php echo $estimated_wait; ?> minutos</p>
                            <div class="progress">
                                <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                     style="width: <?php echo min(100, ($current_turn * 10)); ?>%">
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white mt-5 py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>Newenia Spots</h5>
                    <p>Sistema de fila virtual para instalación de OpenClaw</p>
                </div>
                <div class="col-md-6 text-end">
                    <p>Contacto: hola@newenia.cl</p>
                    <p>Teléfono: +56985710670</p>
                </div>
            </div>
            <div class="text-center mt-3">
                <p>&copy; 2026 Newenia Spots. Todos los derechos reservados.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>