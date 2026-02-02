<?php
require_once 'config.php';

try {
    $db = Database::getInstance();

    // Test the monthly income query from DashboardController
    $sql = "SELECT
                DATE_FORMAT(created_at, '%Y-%m') as month,
                SUM(price) as total_income,
                COUNT(*) as total_vehicles
            FROM vehicles
            WHERE status IN ('completed', 'dispatched')
            AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
            GROUP BY DATE_FORMAT(created_at, '%Y-%m')
            ORDER BY month ASC";

    $results = $db->fetchAll($sql);

    echo "Monthly Income Query Results:\n";
    echo "Number of results: " . count($results) . "\n\n";

    if (empty($results)) {
        echo "No data found. Checking if vehicles table has data...\n";

        // Check total vehicles
        $totalVehicles = $db->fetchColumn('SELECT COUNT(*) FROM vehicles');
        echo "Total vehicles in database: $totalVehicles\n";

        // Check vehicles with completed/dispatched status
        $completedVehicles = $db->fetchColumn("SELECT COUNT(*) FROM vehicles WHERE status IN ('completed', 'dispatched')");
        echo "Vehicles with completed/dispatched status: $completedVehicles\n";

        // Check recent vehicles
        $recentVehicles = $db->fetchAll("SELECT id, plate_number, status, price, created_at FROM vehicles ORDER BY created_at DESC LIMIT 5");
        echo "\nRecent vehicles:\n";
        foreach ($recentVehicles as $vehicle) {
            echo "- ID: {$vehicle['id']}, Plate: {$vehicle['plate_number']}, Status: {$vehicle['status']}, Price: {$vehicle['price']}, Created: {$vehicle['created_at']}\n";
        }

    } else {
        foreach ($results as $row) {
            echo "Month: {$row['month']}, Income: ₱{$row['total_income']}, Vehicles: {$row['total_vehicles']}\n";
        }
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
