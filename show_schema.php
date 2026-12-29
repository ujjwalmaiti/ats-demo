<?php
require 'config/database.php';
$db = Database::get();
$stmt = $db->query("SHOW CREATE TABLE candidates");
$row = $stmt->fetch(PDO::FETCH_ASSOC);
echo $row['Create Table'];
?>
