<?php
require_once 'config.php';

$appointmentController = new AppointmentController();
$appointmentController->index();

echo "Appointments fetched: " . count($appointments ?? []) . "\n";
echo "Total count: " . ($totalCount ?? 0) . "\n";
echo "Total pages: " . ($totalPages ?? 0) . "\n";
echo "Current page: " . ($currentPage ?? 0) . "\n";

if (!empty($appointments)) {
    foreach ($appointments as $apt) {
        echo "- {$apt['customer_name']} - {$apt['status']}\n";
    }
} else {
    echo "No appointments found\n";
}
?>
