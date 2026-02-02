<?php
require_once 'config.php';

// Handle QR code generation and printing
if (isset($_GET['vehicle_id']) && isset($_GET['print'])) {
    $vehicleId = (int) $_GET['vehicle_id'];
    $vehicleModel = new Vehicle();
    $vehicle = $vehicleModel->getById($vehicleId);

    if (!$vehicle) {
        die('Vehicle not found');
    }

    // Generate QR code if not exists
    if (empty($vehicle['qr_code'])) {
        $qrData = APP_URL . '/track.php?id=' . $vehicleId;
        $qrUrl = generateQRCode($qrData);

        // Update vehicle with QR code
        $vehicleModel->update($vehicleId, ['qr_code' => $qrUrl]);
        $vehicle['qr_code'] = $qrUrl;
    }

    // Print QR code
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>QR Code - <?php echo htmlspecialchars($vehicle['plate_number']); ?></title>
        <style>
            body { font-family: Arial, sans-serif; text-align: center; margin: 20px; }
            .qr-container { border: 2px solid #000; padding: 20px; display: inline-block; }
            .vehicle-info { margin-top: 20px; }
            @media print { body { margin: 0; } }
        </style>
    </head>
    <body onload="window.print()">
        <h1><?php echo APP_NAME; ?></h1>
        <h2>Vehicle QR Code</h2>

        <div class="qr-container">
            <img src="<?php echo $vehicle['qr_code']; ?>" alt="QR Code" style="width: 200px; height: 200px;">
        </div>

        <div class="vehicle-info">
            <h3><?php echo htmlspecialchars($vehicle['plate_number']); ?></h3>
            <p>Owner: <?php echo htmlspecialchars($vehicle['owner_name']); ?></p>
            <p>Service: <?php echo htmlspecialchars($vehicle['service_package_name'] ?? 'N/A'); ?></p>
            <p>Scan to track your vehicle status</p>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Handle QR scanner page
$vehicleController = new VehicleController();
$vehicleController->qrScanner();
