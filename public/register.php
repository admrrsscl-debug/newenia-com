<?php
/**
 * register.php - Registro de usuarios Newenia
 */
require_once __DIR__ . '/includes/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize_input($_POST['full_name'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $phone = sanitize_input($_POST['phone'] ?? '');

    if (empty($full_name) || empty($email) || empty($password)) {
        $error = 'Todos los campos son obligatorios.';
    } elseif (!validate_email($email)) {
        $error = 'Correo electrónico inválido.';
    } elseif (strlen($password) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres.';
    } else {
        $user = register_user([
            'full_name' => $full_name,
            'email' => $email,
            'password' => $password,
            'phone' => $phone
        ]);
        if ($user) {
            redirect('index.php');
        } else {
            $error = 'El correo ya está registrado o los datos son inválidos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro — Newenia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body class="bg-light d-flex align-items-center" style="min-height:100vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="text-center mb-4">
                    <h1 class="fw-bold">Newenia</h1>
                    <p class="text-muted">Crea tu cuenta gratuita</p>
                </div>
                <div class="card shadow border-0 rounded-4 p-4">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nombre completo</label>
                            <input type="text" name="full_name" class="form-control form-control-lg" required placeholder="Tu nombre">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Correo electrónico</label>
                            <input type="email" name="email" class="form-control form-control-lg" required placeholder="tu@email.com">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Teléfono (opcional)</label>
                            <input type="text" name="phone" class="form-control" placeholder="+569XXXXXXXX">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Contraseña</label>
                            <input type="password" name="password" class="form-control form-control-lg" required minlength="6">
                            <small class="text-muted">Mínimo 6 caracteres</small>
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg w-100 mb-3">Crear Cuenta</button>
                        <div class="text-center">
                            <a href="login.php" class="text-decoration-none">¿Ya tienes cuenta? Inicia sesión</a>
                        </div>
                    </form>
                </div>
                <p class="text-center text-muted small mt-3">Al registrarte obtienes acceso gratuito al Constructor de Prompts y Teoría.</p>
            </div>
        </div>
    </div>
</body>
</html>
