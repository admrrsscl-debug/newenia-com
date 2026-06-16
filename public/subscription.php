<?php
/**
 * subscription.php - Estado de la suscripción
 */
require_once __DIR__ . '/includes/config.php';
require_auth();

$user = get_current_user();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Suscripción — Newenia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <a href="index.php" class="btn btn-outline-secondary mb-4"><i class="bi bi-arrow-left"></i> Volver</a>
                <h2 class="fw-bold">Mi Suscripción</h2>

                <div class="card shadow border-0 rounded-4 p-4 mt-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-1">Estado actual</h5>
                            <?php if ($user['access_level'] === 'premium'): ?>
                                <span class="badge bg-warning text-dark fs-6">Premium</span>
                                <?php if ($user['access_expires_at']): ?>
                                    <p class="text-muted small mt-2">Expira: <?php echo format_date($user['access_expires_at']); ?></p>
                                <?php else: ?>
                                    <p class="text-success small mt-2"><i class="bi bi-infinity"></i> Acceso vitalicio</p>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="badge bg-secondary fs-6">Gratuito</span>
                                <p class="text-muted small mt-2">Actualiza a Premium para acceder a todos los módulos.</p>
                            <?php endif; ?>
                        </div>
                        <?php if ($user['access_level'] !== 'premium'): ?>
                            <a href="pricing.php" class="btn btn-primary">Actualizar</a>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($user['access_level'] === 'premium'): ?>
                <div class="card shadow border-0 rounded-4 p-4 mt-3">
                    <h5 class="fw-bold"><i class="bi bi-rocket-takeoff"></i> Módulos disponibles</h5>
                    <ul class="list-group list-group-flush mt-3">
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Constructor de Prompts
                            <span class="badge bg-success rounded-pill"><i class="bi bi-unlock"></i></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Teoría de Prompts
                            <span class="badge bg-success rounded-pill"><i class="bi bi-unlock"></i></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Módulos del Curso (5 módulos)
                            <span class="badge bg-success rounded-pill"><i class="bi bi-unlock"></i></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Módulos Académicos
                            <span class="badge bg-success rounded-pill"><i class="bi bi-unlock"></i></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            NotebookLM
                            <span class="badge bg-success rounded-pill"><i class="bi bi-unlock"></i></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Plan de Marketing
                            <span class="badge bg-success rounded-pill"><i class="bi bi-unlock"></i></span>
                        </li>
                    </ul>
                    <a href="prompt/" class="btn btn-primary w-100 mt-3">Ir a PromptMaster Academy</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
