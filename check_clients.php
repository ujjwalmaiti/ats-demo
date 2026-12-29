<?php
require_once __DIR__ . '/config/config.php';
$db = Database::get();
try {
    $stmt = $db->query("DESCRIBE clients");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "COLUMNS: " . implode(', ', $columns) . "\n";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
