<?php
/**
 * profile.php - Perfil de usuario
 */
require_once __DIR__ . '/includes/config.php';
require_auth();

$user = get_current_user();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'full_name' => sanitize_input($_POST['full_name'] ?? $user['full_name']),
        'phone' => sanitize_input($_POST['phone'] ?? $user['phone']),
        'updated_at' => date('Y-m-d H:i:s')
    ];
    db_update('users', $data, 'id = ?', [$user['id']]);
    $message = 'Perfil actualizado correctamente.';
    $user = get_current_user();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil — Newenia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <a href="index.php" class="btn btn-outline-secondary mb-4"><i class="bi bi-arrow-left"></i> Volver</a>
                <h2 class="fw-bold">Mi Perfil</h2>
                <p class="text-muted">Actualiza tu información personal</p>
                <?php if ($message): ?>
                    <div class="alert alert-success"><?php echo $message; ?></div>
                <?php endif; ?>
                <div class="card shadow border-0 rounded-4 p-4">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email</label>
                            <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nombre completo</label>
                            <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Teléfono</label>
                            <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nivel de acceso</label>
                            <div>
                                <span class="badge bg-<?php echo $user['access_level'] === 'premium' ? 'warning' : 'secondary'; ?> fs-6">
                                    <?php echo $user['access_level'] === 'premium' ? 'PREMIUM' : 'Gratuito'; ?>
                                </span>
                                <?php if ($user['access_expires_at']): ?>
                                    <small class="text-muted ms-2">Expira: <?php echo format_date($user['access_expires_at']); ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Guardar Cambios</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
