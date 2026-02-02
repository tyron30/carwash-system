<?php
require_once 'config.php';

try {
    $db = Database::getInstance();

    // Update service package prices to realistic carwash prices
    $updates = [
        ['Basic Wash', 150.00],
        ['Premium Wash', 350.00],
        ['Deluxe Wash', 500.00],
        ['Basic Motorcycle Wash', 100.00],
        ['Premium Motorcycle Wash', 250.00]
    ];

    foreach ($updates as $update) {
        $sql = "UPDATE service_packages SET price = ? WHERE name = ?";
        $db->execute($sql, [$update[1], $update[0]]);
        echo "Updated {$update[0]} to ₱{$update[1]}\n";
    }

    echo "\nService package prices updated successfully!\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
