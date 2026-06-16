<?php
/**
 * admin/codes.php - Gestión de códigos de acceso premium
 */
require_once __DIR__ . '/../includes/config.php';
require_admin();

$message = '';

// Crear código
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create') {
        $code = generate_access_code();
        $duration = (int)($_POST['duration_days'] ?? 30);
        $max_uses = (int)($_POST['max_uses'] ?? 0);
        $notes = sanitize_input($_POST['notes'] ?? '');

        $id = db_insert('access_codes', [
            'code' => $code,
            'duration_days' => $duration,
            'max_uses' => $max_uses > 0 ? $max_uses : null,
            'used_count' => 0,
            'notes' => $notes,
            'created_by' => $_SESSION['user_id'],
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s')
        ]);

        if ($id) {
            $message = "Código creado: <strong>$code</strong> ($duration días, " . ($max_uses ?: '∞') . " usos)";
        } else {
            $message = 'Error al crear el código.';
        }
    }

    // Desactivar código
    if ($_POST['action'] === 'deactivate' && isset($_POST['code_id'])) {
        db_update('access_codes', ['status' => 'inactive'], 'id = ?', [(int)$_POST['code_id']]);
        $message = 'Código desactivado.';
    }

    // Reactivar código
    if ($_POST['action'] === 'activate' && isset($_POST['code_id'])) {
        db_update('access_codes', ['status' => 'active'], 'id = ?', [(int)$_POST['code_id']]);
        $message = 'Código reactivado.';
    }
}

$codes = db_fetch_all("SELECT ac.*, u.full_name as creator_name FROM access_codes ac LEFT JOIN users u ON ac.created_by = u.id ORDER BY ac.created_at DESC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Códigos — Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body>
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <a href="index.php" class="btn btn-sm btn-outline-secondary mb-2"><i class="bi bi-arrow-left"></i> Dashboard</a>
                <h2 class="fw-bold"><i class="bi bi-ticket-perforated"></i> Códigos de Acceso</h2>
            </div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createModal">
                <i class="bi bi-plus-lg"></i> Nuevo Código
            </button>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo strpos($message, 'Error') !== false ? 'danger' : 'success'; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="card shadow border-0 rounded-4">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Duración</th>
                                <th>Usos</th>
                                <th>Estado</th>
                                <th>Creado por</th>
                                <th>Notas</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($codes)): ?>
                                <tr><td colspan="7" class="text-center text-muted py-4">No hay códigos aún. ¡Crea el primero!</td></tr>
                            <?php else: ?>
                                <?php foreach ($codes as $c): ?>
                                <tr>
                                    <td><code class="fw-bold"><?php echo htmlspecialchars($c['code']); ?></code></td>
                                    <td><?php echo $c['duration_days'] ? $c['duration_days'] . ' días' : '∞'; ?></td>
                                    <td><?php echo (int)$c['used_count']; ?> / <?php echo $c['max_uses'] ?? '∞'; ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $c['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                            <?php echo $c['status']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($c['creator_name'] ?? 'Sistema'); ?></td>
                                    <td><small class="text-muted"><?php echo htmlspecialchars($c['notes'] ?? ''); ?></small></td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="code_id" value="<?php echo $c['id']; ?>">
                                            <?php if ($c['status'] === 'active'): ?>
                                                <button type="submit" name="action" value="deactivate" class="btn btn-sm btn-outline-danger"
                                                        onclick="return confirm('¿Desactivar este código?')">
                                                    <i class="bi bi-pause-circle"></i>
                                                </button>
                                            <?php else: ?>
                                                <button type="submit" name="action" value="activate" class="btn btn-sm btn-outline-success">
                                                    <i class="bi bi-play-circle"></i>
                                                </button>
                                            <?php endif; ?>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Crear Código -->
    <div class="modal fade" id="createModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Nuevo Código de Acceso</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Duración (días)</label>
                            <input type="number" name="duration_days" class="form-control" value="30" min="1" max="3650">
                            <small class="text-muted">0 = sin expiración</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Usos máximos</label>
                            <input type="number" name="max_uses" class="form-control" value="1" min="0" max="9999">
                            <small class="text-muted">0 = ilimitado</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Notas</label>
                            <input type="text" name="notes" class="form-control" placeholder="Ej: Alumno diplomado Julio 2026">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Generar Código</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
