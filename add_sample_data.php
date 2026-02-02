<?php
require_once 'config.php';

try {
    $db = Database::getInstance();

    // Add more realistic sample vehicles with higher prices and different dates
    $sampleVehicles = [
        // January 2026 (already exists, but let's add more)
        ['ABC-123', 'Juan Dela Cruz', 'juan@email.com', '09123456789', 'car', 1, 150.00, 'Full service wash', 'completed', '2026-01-15 10:00:00'],
        ['XYZ-456', 'Maria Santos', 'maria@email.com', '09987654321', 'motorcycle', 4, 80.00, 'Basic wash', 'completed', '2026-01-20 14:30:00'],
        ['DEF-789', 'Pedro Reyes', 'pedro@email.com', '09112233445', 'car', 2, 200.00, 'Premium detailing', 'completed', '2026-01-25 16:45:00'],

        // December 2025
        ['GHI-012', 'Ana Garcia', 'ana@email.com', '09988776655', 'car', 3, 250.00, 'Deluxe service', 'completed', '2025-12-05 09:15:00'],
        ['JKL-345', 'Carlos Lopez', 'carlos@email.com', '09115566778', 'motorcycle', 5, 60.00, 'Quick wash', 'completed', '2025-12-12 11:20:00'],
        ['MNO-678', 'Rosa Martinez', 'rosa@email.com', '09994433221', 'car', 1, 150.00, 'Standard wash', 'completed', '2025-12-18 13:40:00'],
        ['PQR-901', 'Miguel Torres', 'miguel@email.com', '09113355779', 'car', 2, 200.00, 'Interior cleaning', 'completed', '2025-12-22 15:55:00'],
        ['STU-234', 'Elena Cruz', 'elena@email.com', '09996644880', 'motorcycle', 4, 80.00, 'Basic service', 'completed', '2025-12-28 17:10:00'],

        // November 2025
        ['VWX-567', 'Roberto Diaz', 'roberto@email.com', '09114466991', 'car', 3, 250.00, 'Full detailing', 'completed', '2025-11-08 10:25:00'],
        ['YZA-890', 'Isabel Flores', 'isabel@email.com', '09997755112', 'car', 1, 150.00, 'Express wash', 'completed', '2025-11-15 12:35:00'],
        ['BCD-123', 'Fernando Reyes', 'fernando@email.com', '09116677334', 'motorcycle', 5, 60.00, 'Quick service', 'completed', '2025-11-20 14:50:00'],
        ['EFG-456', 'Carmen Morales', 'carmen@email.com', '09998866545', 'car', 2, 200.00, 'Premium wash', 'completed', '2025-11-25 16:15:00'],

        // October 2025
        ['HIJ-789', 'Antonio Silva', 'antonio@email.com', '09117788556', 'car', 3, 250.00, 'Complete service', 'completed', '2025-10-10 09:45:00'],
        ['KLM-012', 'Patricia Ruiz', 'patricia@email.com', '09999977767', 'motorcycle', 4, 80.00, 'Standard wash', 'completed', '2025-10-16 11:30:00'],
        ['NOP-345', 'Luis Hernandez', 'luis@email.com', '09118899778', 'car', 1, 150.00, 'Basic service', 'completed', '2025-10-22 13:20:00'],
        ['QRS-678', 'Gabriela Castro', 'gabriela@email.com', '09990011223', 'car', 2, 200.00, 'Interior detailing', 'completed', '2025-10-28 15:40:00'],

        // September 2025
        ['TUV-901', 'Ricardo Gomez', 'ricardo@email.com', '09119900334', 'motorcycle', 5, 60.00, 'Quick wash', 'completed', '2025-09-12 10:55:00'],
        ['WXY-234', 'Monica Vargas', 'monica@email.com', '09991122345', 'car', 3, 250.00, 'Deluxe package', 'completed', '2025-09-18 12:10:00'],
        ['ZAB-567', 'Diego Medina', 'diego@email.com', '09110033456', 'car', 1, 150.00, 'Standard wash', 'completed', '2025-09-24 14:25:00'],
    ];

    $sql = "INSERT INTO vehicles (plate_number, owner_name, email, contact_number, vehicle_type, service_package_id, price, notes, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    foreach ($sampleVehicles as $vehicle) {
        try {
            $db->execute($sql, $vehicle);
            echo "Added vehicle: {$vehicle[0]} - ₱{$vehicle[6]}\n";
        } catch (Exception $e) {
            echo "Error adding vehicle {$vehicle[0]}: " . $e->getMessage() . "\n";
        }
    }

    echo "\nSample data added successfully!\n";

    // Show updated monthly income
    $incomeSql = "SELECT
                    DATE_FORMAT(created_at, '%Y-%m') as month,
                    SUM(price) as total_income,
                    COUNT(*) as total_vehicles
                FROM vehicles
                WHERE status IN ('completed', 'dispatched')
                AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                ORDER BY month ASC";

    $results = $db->fetchAll($incomeSql);
    echo "\nUpdated Monthly Income Data:\n";
    foreach ($results as $row) {
        echo "Month: {$row['month']}, Income: ₱{$row['total_income']}, Vehicles: {$row['total_vehicles']}\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
