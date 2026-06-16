<?php
/**
 * navigation.php - Navegación para PromptMaster Academy (subdir prompt/)
 * Integrada con el sistema de autenticación unificado de Newenia
 */

// La sesión ya debería estar activa desde auth.php (cargado vía config.php)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!-- Navegación principal -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 sticky-top shadow">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">
            <i class="bi bi-cpu"></i> Prompt-AI-Copilot
            <span class="badge bg-primary" style="font-size: 0.6em;">v1.0</span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="index.php"><i class="bi bi-magic"></i> Constructor de Prompts</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-book"></i> Módulos de Aprendizaje
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="theory.php"><i class="bi bi-lightbulb"></i> Teoría de Prompts</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><h6 class="dropdown-header text-primary">Módulos del Curso</h6></li>
                        <li><a class="dropdown-item" href="personal-assistant.php"><i class="bi bi-person-badge"></i> IA como Asistente</a></li>
                        <li><a class="dropdown-item" href="data-analysis.php"><i class="bi bi-bar-chart"></i> Análisis de Datos</a></li>
                        <li><a class="dropdown-item" href="image-video.php"><i class="bi bi-camera"></i> Imágenes y Video</a></li>
                        <li><a class="dropdown-item" href="project-management.php"><i class="bi bi-kanban"></i> Gestión de Proyectos</a></li>
                        <li><a class="dropdown-item" href="no-code-automation.php"><i class="bi bi-gear"></i> Automatización Sin Código</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><h6 class="dropdown-header text-success">Módulos Académicos</h6></li>
                        <li><a class="dropdown-item" href="megaprompts.php"><i class="fas fa-university"></i> Generador de Megaprompts</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><h6 class="dropdown-header text-warning">Módulos Empresariales</h6></li>
                        <?php if (isset($_SESSION['access_level']) && $_SESSION['access_level'] === 'premium' || (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin')): ?>
                        <li><a class="dropdown-item" href="notebooklm.php"><i class="bi bi-journal-text"></i> NotebookLM</a></li>
                        <li><a class="dropdown-item" href="plan-marketing.php"><i class="bi bi-megaphone"></i> Plan de Marketing</a></li>
                        <?php else: ?>
                        <li><a class="dropdown-item text-muted" href="../pricing.php"><i class="bi bi-lock-fill"></i> NotebookLM <span class="badge bg-warning text-dark">Premium</span></a></li>
                        <li><a class="dropdown-item text-muted" href="../pricing.php"><i class="bi bi-lock-fill"></i> Plan de Marketing <span class="badge bg-warning text-dark">Premium</span></a></li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?php if(isset($_SESSION['user_id'])): ?>
                <li class="nav-item">
                    <a class="nav-link" href="javascript:void(0)" onclick="document.getElementById('myLibrary').scrollIntoView()">
                        <i class="bi bi-collection"></i> Mi Librería
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="progress.php">
                        <i class="bi bi-graph-up"></i> Mi Progreso
                    </a>
                </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <a href="../index.php" class="btn btn-sm btn-outline-info me-2" title="Volver a Newenia">
                    <i class="bi bi-house-fill"></i> Newenia
                </a>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <span class="navbar-text text-white me-3 d-none d-md-block small">
                        <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($_SESSION['user_name'] ?? $_SESSION['user_email']); ?>
                        <?php if (isset($_SESSION['access_level']) && $_SESSION['access_level'] === 'premium'): ?>
                            <span class="badge bg-warning text-dark">Premium</span>
                        <?php endif; ?>
                    </span>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="bi bi-gear"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="../profile.php"><i class="bi bi-person"></i> Mi Perfil</a></li>
                            <li><a class="dropdown-item" href="../subscription.php"><i class="bi bi-credit-card"></i> Mi Suscripción</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="../logout.php"><i class="bi bi-box-arrow-right"></i> Cerrar Sesión</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="../login.php" class="btn btn-sm btn-outline-light">Iniciar Sesión</a>
                    <a href="../pricing.php" class="btn btn-sm btn-warning">Premium</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
