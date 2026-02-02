<?php
require_once 'config.php';

try {
    $db = Database::getInstance();

    // Check appointments count
    $count = $db->fetchColumn('SELECT COUNT(*) FROM appointments');
    echo "Total appointments: $count\n";

    // Check if table exists
    $tables = $db->fetchAll("SHOW TABLES LIKE 'appointments'");
    echo "Appointments table exists: " . (count($tables) > 0 ? 'Yes' : 'No') . "\n";

    // Get sample appointments
    $appointments = $db->fetchAll('SELECT id, customer_name, status, preferred_date FROM appointments LIMIT 5');
    echo "Sample appointments:\n";
    foreach ($appointments as $apt) {
        echo "- ID: {$apt['id']}, Name: {$apt['customer_name']}, Status: {$apt['status']}, Date: {$apt['preferred_date']}\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
