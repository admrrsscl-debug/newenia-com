<?php
/**
 * db.php - Bridge de compatibilidad para PromptMaster Academy
 * Usa la base de datos unificada de Newenia Platform
 */

// Cargar configuración unificada
$unified_path = dirname(__DIR__, 2) . '/includes/config.php';
if (file_exists($unified_path)) {
    require_once $unified_path;
} else {
    // Fallback local (para desarrollo independiente)
    require_once __DIR__ . '/config.php';
}

// Compatibilidad: expone $pdo para las páginas de Prompt
global $pdo;
$pdo = get_pdo();

// Asegurar que las tablas de Prompt existen
function ensure_prompt_tables() {
    global $pdo;

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(191) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS prompts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        domain VARCHAR(100) NOT NULL,
        role VARCHAR(100) NOT NULL,
        context TEXT,
        final_prompt TEXT NOT NULL,
        rating INT DEFAULT 5,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

ensure_prompt_tables();
