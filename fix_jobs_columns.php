require_once 'config/config.php';
$db = Database::get();

try {
    $columns = [
        'company_website' => "VARCHAR(255) DEFAULT NULL",
        'primary_contact_name' => "VARCHAR(100) DEFAULT NULL",
        'primary_contact_number' => "VARCHAR(20) DEFAULT NULL",
        'primary_mail_id' => "VARCHAR(100) DEFAULT NULL",
        'landline_number' => "VARCHAR(20) DEFAULT NULL",
        'secondary_contact_name' => "VARCHAR(100) DEFAULT NULL",
        'secondary_contact_number' => "VARCHAR(20) DEFAULT NULL",
        'secondary_mail_id' => "VARCHAR(100) DEFAULT NULL",
        'primary_language_priority' => "VARCHAR(100) DEFAULT NULL",
        'secondary_language_priority' => "VARCHAR(100) DEFAULT NULL",
        'client_type' => "VARCHAR(100) DEFAULT NULL",
        'industry' => "VARCHAR(100) DEFAULT NULL",
        'agreement_attachment' => "VARCHAR(255) DEFAULT NULL",
        'date_of_agreement' => "DATE DEFAULT NULL",
        'type_of_agreement' => "VARCHAR(100) DEFAULT NULL",
        'year_established' => "INT DEFAULT 0",
        'authorized_capital' => "DECIMAL(15,2) DEFAULT 0.00",
        'paid_capital' => "DECIMAL(15,2) DEFAULT 0.00",
        'client_gst' => "VARCHAR(50) DEFAULT NULL",
        'client_tds' => "VARCHAR(50) DEFAULT NULL",
        'client_gst_number' => "VARCHAR(50) DEFAULT NULL",
        'charges' => "VARCHAR(100) DEFAULT NULL",
        'replacement' => "VARCHAR(100) DEFAULT NULL",
        'payment_duration' => "VARCHAR(100) DEFAULT NULL",
        'client_address' => "TEXT DEFAULT NULL"
    ];

    foreach ($columns as $col => $type) {
        $check = $db->query("SHOW COLUMNS FROM jobs LIKE '$col'");
        if ($check->rowCount() == 0) {
            echo "Adding column $col...\n";
            $db->exec("ALTER TABLE jobs ADD COLUMN $col $type");
        } else {
            echo "Column $col already exists.\n";
        }
    }

    echo "Migration completed successfully!\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
