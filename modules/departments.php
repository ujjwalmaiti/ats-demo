<?php
/**
 * Departments AJAX Module
 */
require_once dirname(__DIR__) . '/config/config.php';
require_role('admin');
header('Content-Type: application/json');

$db = Database::get();
$action = $_POST['action'] ?? '';

if ($action === 'create') {
    $name = sanitize($_POST['name'] ?? '');
    if (!$name)
        json_response(false, 'Department name is required.');

    $stmt = $db->prepare("INSERT INTO departments (name, description, head_user_id, is_active) VALUES (?,?,?,?)");
    $stmt->execute([
        $name,
        sanitize($_POST['description'] ?? ''),
        (int) ($_POST['user_id'] ?? 0) ?: null,
        (int) ($_POST['is_active'] ?? 1),
    ]);
    log_activity("Created department: $name", 'department', (int) $db->lastInsertId());
    json_response(true, 'Department created successfully.');
}

if ($action === 'update') {
    $id = (int) ($_POST['id'] ?? 0);
    $name = sanitize($_POST['name'] ?? '');
    if (!$id || !$name)
        json_response(false, 'Invalid data.');

    $stmt = $db->prepare("UPDATE departments SET name=?, description=?, head_user_id=?, is_active=? WHERE id=?");
    $stmt->execute([
        $name,
        sanitize($_POST['description'] ?? ''),
        (int) ($_POST['user_id'] ?? 0) ?: null,
        (int) ($_POST['is_active'] ?? 1),
        $id,
    ]);
    log_activity("Updated department: $name", 'department', $id);
    json_response(true, 'Department updated successfully.');
}

json_response(false, 'Invalid action.');
