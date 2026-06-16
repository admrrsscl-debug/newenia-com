<?php
/**
 * redeem.php - Canje de código de acceso
 */
require_once __DIR__ . '/includes/config.php';
require_auth();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = strtoupper(trim(sanitize_input($_POST['code'] ?? '')));

    if (empty($code)) {
        $error = 'Ingresa un código de acceso.';
    } else {
        // Buscar código válido
        $access_code = db_fetch(
            "SELECT * FROM access_codes WHERE code = ? AND status = 'active' AND (max_uses IS NULL OR used_count < max_uses) AND (expires_at IS NULL OR expires_at > NOW())",
            [$code]
        );

        if ($access_code) {
            // Aplicar premium al usuario
            $expires_at = null;
            if ($access_code['duration_days'] > 0) {
                $expires_at = date('Y-m-d H:i:s', strtotime("+{$access_code['duration_days']} days"));
            }

            db_update('users', [
                'access_level' => ACCESS_PREMIUM,
                'access_expires_at' => $expires_at,
                'updated_at' => date('Y-m-d H:i:s')
            ], 'id = ?', [$_SESSION['user_id']]);

            // Registrar canje
            db_insert('redeemed_codes', [
                'user_id' => $_SESSION['user_id'],
                'code_id' => $access_code['id'],
                'redeemed_at' => date('Y-m-d H:i:s')
            ]);

            // Actualizar contador
            db_update('access_codes', ['used_count' => $access_code['used_count'] + 1], 'id = ?', [$access_code['id']]);

            // Actualizar sesión
            $_SESSION['access_level'] = ACCESS_PREMIUM;
            $_SESSION['access_expires_at'] = $expires_at;

            log_user_activity($_SESSION['user_id'], 'code_redeemed', "Código canjeado: $code");
            $success = '¡Código canjeado exitosamente! Ahora tienes acceso Premium.';
        } else {
            $error = 'Código inválido o expirado.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Canjear Código — Newenia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <a href="pricing.php" class="btn btn-outline-secondary mb-4"><i class="bi bi-arrow-left"></i> Volver</a>
                <div class="card shadow border-0 rounded-4 p-4">
                    <div class="text-center mb-4">
                        <i class="bi bi-ticket-perforated" style="font-size:3rem;"></i>
                        <h3 class="fw-bold mt-2">Canjear Código</h3>
                        <p class="text-muted">Ingresa tu código de acceso para desbloquear Premium</p>
                    </div>

                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                        <a href="prompt/" class="btn btn-primary w-100">Ir a PromptMaster Academy</a>
                    <?php else: ?>
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        <form method="POST">
                            <div class="mb-4">
                                <input type="text" name="code" class="form-control form-control-lg text-center text-uppercase fw-bold"
                                       placeholder="XXXX-XXXX" style="letter-spacing:0.2em;" maxlength="20" required autofocus>
                            </div>
                            <button type="submit" class="btn btn-warning btn-lg w-100">Canjear Código</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
