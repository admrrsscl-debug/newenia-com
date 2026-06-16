<?php
/**
 * navbar.php - Barra de navegación pública de Newenia
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">
            <i class="bi bi-globe2"></i> Newenia
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="publicNavbar">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="prompt/"><i class="bi bi-cpu"></i> PromptMaster Academy</a></li>
                <li class="nav-item"><a class="nav-link" href="pricing.php"><i class="bi bi-star"></i> Premium</a></li>
            </ul>
            <div class="d-flex gap-2">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span class="navbar-text text-white me-2 small">
                        <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($_SESSION['user_name'] ?? $_SESSION['user_email']); ?>
                    </span>
                    <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                        <a href="admin/index.php" class="btn btn-sm btn-outline-warning">Admin</a>
                    <?php endif; ?>
                    <a href="logout.php" class="btn btn-sm btn-outline-light"><i class="bi bi-box-arrow-right"></i></a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-sm btn-outline-light">Iniciar Sesión</a>
                    <a href="register.php" class="btn btn-sm btn-primary">Registrarse</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
