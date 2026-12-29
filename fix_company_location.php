<?php
require 'config/database.php';
$db = Database::get();
try {
    $db->exec("ALTER TABLE candidates ADD current_company_location VARCHAR(100) DEFAULT NULL AFTER current_company");
    echo 'Success';
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo 'Success: Column already exists';
    } else {
        echo 'Error: ' . $e->getMessage();
    }
}
