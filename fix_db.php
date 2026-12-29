<?php
require 'config/database.php';
$db = Database::get();
try {
    $db->exec("ALTER TABLE candidates CHANGE full_name first_name VARCHAR(150) NOT NULL");
    $db->exec("ALTER TABLE candidates ADD last_name VARCHAR(150) NOT NULL AFTER first_name");
    $db->exec("ALTER TABLE candidates CHANGE email primary_email VARCHAR(150) DEFAULT NULL");
    $db->exec("ALTER TABLE candidates ADD secondary_email VARCHAR(150) DEFAULT NULL AFTER primary_email");
    $db->exec("ALTER TABLE candidates CHANGE phone primary_phone VARCHAR(20) DEFAULT NULL");
    $db->exec("ALTER TABLE candidates ADD secondary_phone VARCHAR(20) DEFAULT NULL AFTER primary_phone");
    $db->exec("ALTER TABLE candidates CHANGE location current_location VARCHAR(100) DEFAULT NULL");
    $db->exec("ALTER TABLE candidates ADD permanent_location VARCHAR(100) DEFAULT NULL AFTER current_location");
    
    // Attempt to split first_name into first and last name for existing records
    $db->exec("UPDATE candidates SET last_name = SUBSTRING_INDEX(first_name, ' ', -1), first_name = TRIM(TRAILING SUBSTRING_INDEX(first_name, ' ', -1) FROM first_name) WHERE first_name LIKE '% %'");
    echo 'Success';
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage();
}
