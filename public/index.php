<?php
/**
 * index.php - Landing principal Newenia
 */
require_once __DIR__ . '/includes/config.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Newenia — Plataforma Educativa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body>

<?php include __DIR__ . '/includes/navbar.php'; ?>

<section class="hero bg-dark text-white py-5">
    <div class="container text-center py-5">
        <h1 class="display-4 fw-bold">Newenia</h1>
        <p class="lead text-white-50 mx-auto" style="max-width: 600px;">Plataforma educativa de ingeniería de prompts, herramientas de IA y eventos tecnológicos.</p>
        <div class="mt-4 d-flex justify-content-center gap-3 flex-wrap">
            <a href="prompt/" class="btn btn-primary btn-lg px-4"><i class="bi bi-cpu"></i> PromptMaster Academy</a>
            <a href="pricing.php" class="btn btn-warning btn-lg px-4"><i class="bi bi-star"></i> Premium</a>
        </div>
    </div>
</section>

<div class="container py-5">
    <div class="row g-4">
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm rounded-4">
                <div class="card-body text-center p-4">
                    <i class="bi bi-cpu display-5 text-primary"></i>
                    <h5 class="fw-bold mt-3">PromptMaster Academy</h5>
                    <p class="text-muted">Aprende ingeniería de prompts desde cero hasta nivel avanzado. Constructor, teoría y módulos prácticos.</p>
                    <a href="prompt/" class="btn btn-outline-primary">Acceder <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm rounded-4">
                <div class="card-body text-center p-4">
                    <i class="bi bi-star display-5 text-warning"></i>
                    <h5 class="fw-bold mt-3">Módulos Premium</h5>
                    <p class="text-muted">NotebookLM, Plan de Marketing Digital y más herramientas exclusivas para suscriptores.</p>
                    <a href="pricing.php" class="btn btn-outline-warning">Ver Planes <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm rounded-4">
                <div class="card-body text-center p-4">
                    <i class="bi bi-qr-code display-5 text-success"></i>
                    <h5 class="fw-bold mt-3">Eventos Newenia</h5>
                    <p class="text-muted">Sistema de fila virtual con QR para eventos de instalación y talleres tecnológicos.</p>
                    <a href="system-qr.php" class="btn btn-outline-success">Ver Eventos <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </div>
</div>

<footer class="bg-dark text-white-50 py-4 mt-5">
    <div class="container text-center">
        <p class="mb-0">&copy; <?php echo date('Y'); ?> Newenia. Todos los derechos reservados.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
