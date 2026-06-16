<?php
/**
 * pricing.php - Planes de precios y suscripción
 */
require_once __DIR__ . '/includes/config.php';
$has_premium = is_authenticated() && has_access(ACCESS_PREMIUM);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Planes — Newenia Premium</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body>

<?php include __DIR__ . '/includes/navbar.php'; ?>

<div class="container py-5">
    <div class="text-center mb-5">
        <h1 class="display-5 fw-bold">Desbloquea todo el potencial</h1>
        <p class="lead text-muted mx-auto" style="max-width:600px;">Accede a todos los módulos académicos y empresariales de PromptMaster Academy, incluyendo NotebookLM y Plan de Marketing.</p>
    </div>

    <?php if ($has_premium): ?>
    <div class="alert alert-success text-center mb-5">
        <i class="bi bi-check-circle-fill"></i> ¡Ya tienes acceso Premium! Disfruta de todos los módulos.
        <a href="prompt/" class="alert-link">Ir a PromptMaster Academy →</a>
    </div>
    <?php endif; ?>

    <div class="row g-4 justify-content-center">
        <!-- Plan Gratuito -->
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm rounded-4">
                <div class="card-body p-4 text-center">
                    <h5 class="text-muted text-uppercase small fw-bold">Gratuito</h5>
                    <h2 class="display-6 fw-bold">$0</h2>
                    <p class="text-muted">Siempre gratis</p>
                    <hr>
                    <ul class="list-unstyled text-start">
                        <li class="mb-2"><i class="bi bi-check text-success me-2"></i> Constructor de Prompts</li>
                        <li class="mb-2"><i class="bi bi-check text-success me-2"></i> Teoría de Prompts</li>
                        <li class="mb-2"><i class="bi bi-check text-success me-2"></i> Módulos del Curso</li>
                        <li class="mb-2 text-muted"><i class="bi bi-x me-2"></i> Módulos Académicos</li>
                        <li class="mb-2 text-muted"><i class="bi bi-x me-2"></i> NotebookLM</li>
                        <li class="mb-2 text-muted"><i class="bi bi-x me-2"></i> Plan de Marketing</li>
                    </ul>
                    <a href="<?php echo is_authenticated() ? 'prompt/index.php' : 'register.php'; ?>" class="btn btn-outline-primary w-100">
                        <?php echo is_authenticated() ? 'Ir a Prompt' : 'Registrarse gratis'; ?>
                    </a>
                </div>
            </div>
        </div>

        <!-- Plan Premium Mensual -->
        <div class="col-md-4">
            <div class="card h-100 border-primary border-2 shadow rounded-4">
                <div class="card-body p-4 text-center position-relative">
                    <span class="position-absolute top-0 start-50 translate-middle badge bg-primary">Recomendado</span>
                    <h5 class="text-primary text-uppercase small fw-bold">Premium Mensual</h5>
                    <h2 class="display-6 fw-bold">$<?php echo number_format(PLAN_MONTHLY_PRICE, 2); ?></h2>
                    <p class="text-muted">por mes</p>
                    <hr>
                    <ul class="list-unstyled text-start">
                        <li class="mb-2"><i class="bi bi-check text-success me-2"></i> Todo del plan Gratuito</li>
                        <li class="mb-2"><i class="bi bi-check text-success me-2"></i> Módulos Académicos</li>
                        <li class="mb-2"><i class="bi bi-check text-success me-2"></i> NotebookLM</li>
                        <li class="mb-2"><i class="bi bi-check text-success me-2"></i> Plan de Marketing</li>
                        <li class="mb-2"><i class="bi bi-check text-success me-2"></i> Acceso prioritario</li>
                        <li class="mb-2"><i class="bi bi-check text-success me-2"></i> Cancelas cuando quieras</li>
                    </ul>
                    <?php if ($has_premium): ?>
                        <button class="btn btn-success w-100" disabled><i class="bi bi-check-lg"></i> Activo</button>
                    <?php elseif (!is_authenticated()): ?>
                        <a href="register.php?redirect=pricing" class="btn btn-primary w-100">Regístrate y compra</a>
                    <?php else: ?>
                        <button class="btn btn-primary w-50" id="paypal-monthly-btn" onclick="alert('Próximamente: integración PayPal')">
                            <i class="bi bi-paypal"></i> PayPal
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Plan Premium Anual -->
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm rounded-4">
                <div class="card-body p-4 text-center">
                    <h5 class="text-success text-uppercase small fw-bold">Premium Anual</h5>
                    <h2 class="display-6 fw-bold">$<?php echo number_format(PLAN_YEARLY_PRICE, 2); ?></h2>
                    <p class="text-muted">por año <span class="badge bg-success">Ahorras 17%</span></p>
                    <hr>
                    <ul class="list-unstyled text-start">
                        <li class="mb-2"><i class="bi bi-check text-success me-2"></i> Todo del plan Mensual</li>
                        <li class="mb-2"><i class="bi bi-check text-success me-2"></i> 2 meses gratis</li>
                        <li class="mb-2"><i class="bi bi-check text-success me-2"></i> Soporte prioritario</li>
                        <li class="mb-2"><i class="bi bi-check text-success me-2"></i> Nuevos módulos sin costo</li>
                    </ul>
                    <?php if ($has_premium): ?>
                        <button class="btn btn-success w-100" disabled><i class="bi bi-check-lg"></i> Activo</button>
                    <?php elseif (!is_authenticated()): ?>
                        <a href="register.php?redirect=pricing" class="btn btn-outline-success w-100">Regístrate y compra</a>
                    <?php else: ?>
                        <button class="btn btn-success w-50" onclick="alert('Próximamente: integración PayPal')">
                            <i class="bi bi-paypal"></i> PayPal
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Canje de código -->
    <div class="row justify-content-center mt-5">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 bg-light">
                <div class="card-body p-4 text-center">
                    <h5 class="fw-bold"><i class="bi bi-ticket-perforated"></i> ¿Tienes un código de acceso?</h5>
                    <p class="text-muted">Si recibiste un código promocional o de cortesía, cánjéalo aquí.</p>
                    <a href="redeem.php" class="btn btn-warning">Canjear Código</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
