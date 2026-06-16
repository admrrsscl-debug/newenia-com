<?php
/**
 * logout.php - Cierre de sesión
 */
require_once __DIR__ . '/includes/config.php';
logout_user();
header("Location: login.php");
exit;
