<?php
require_once __DIR__ . '/config/config.php';

if (!is_logged_in()) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$dashboards = ROLE_DASHBOARDS;
$role = $_SESSION['role'] ?? 'recruiter';
header('Location: ' . ($dashboards[$role] ?? BASE_URL . '/login.php'));
exit;
