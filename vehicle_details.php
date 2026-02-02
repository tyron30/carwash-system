<?php
require_once 'config.php';
requireLogin();

$vehicleId = (int) ($_GET['id'] ?? 0);
if ($vehicleId <= 0) {
    $_SESSION['errors'] = ['Invalid vehicle ID'];
    redirect('history.php');
}

$vehicleModel = new Vehicle();
$vehicle = $vehicleModel->getById($vehicleId);

if (!$vehicle) {
    $_SESSION['errors'] = ['Vehicle not found'];
    redirect('history.php');
}

// Get activity logs for this vehicle
$db = getDB();
$stmt = $db->prepare("SELECT * FROM activity_logs WHERE details LIKE ? ORDER BY created_at DESC LIMIT 10");
$stmt->execute(["%Vehicle ID: {$vehicleId}%"]);
$activityLogs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Details - <?php echo htmlspecialchars($vehicle['plate_number']); ?> - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Sidebar -->
    <div class="flex h-screen">
        <div class="w-64 bg-white shadow-lg">
            <div class="flex items-center justify-center h-16 bg-gradient-to-r from-blue-600 to-purple-600">
                <i class="fas fa-car text-white text-2xl mr-2"></i>
                <span class="text-white font-bold text-lg"><?php echo APP_NAME; ?></span>
            </div>

            <nav class="mt-8">
                <a href="dashboard.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-tachometer-alt mr-3"></i>Dashboard
                </a>
                <a href="vehicles.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-car mr-3"></i>Vehicles
                </a>
                <a href="appointments.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-calendar-alt mr-3"></i>Appointments
                </a>
                <a href="loyalty.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-star mr-3"></i>Loyalty
                </a>
                <a href="history.php" class="flex items-center px-6 py-3 bg-blue-50 border-r-4 border-blue-600 text-blue-700">
                    <i class="fas fa-history mr-3"></i>History
                </a>
                <a href="qr.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-qrcode mr-3"></i>QR Scanner
                </a>
                <a href="settings.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-cog mr-3"></i>Settings
                </a>
            </nav>

            <div class="absolute bottom-0 w-64 p-4">
                <a href="logout.php" class="flex items-center px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-sign-out-alt mr-3"></i>Logout
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="flex-1 p-8">
            <div class="max-w-6xl mx-auto">
                <!-- Header -->
                <div class="mb-8">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-4">
                            <button onclick="window.history.back()" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors">
                                <i class="fas fa-arrow-left mr-2"></i>Back
                            </button>
                            <h1 class="text-3xl font-bold text-gray-900">
                                <i class="fas fa-car mr-3 text-blue-600"></i>Vehicle Details
                            </h1>
                        </div>
                        <div class="flex space-x-2">
                            <button onclick="printReceipt(<?php echo $vehicle['id']; ?>)" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                                <i class="fas fa-print mr-2"></i>Print Receipt
                            </button>
                            <button onclick="printQR(<?php echo $vehicle['id']; ?>)" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fas fa-qrcode mr-2"></i>Print QR
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Vehicle Information -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
                    <!-- Main Details -->
                    <div class="lg:col-span-2">
                        <div class="bg-white rounded-lg shadow-sm border p-6">
                            <h2 class="text-xl font-semibold text-gray-900 mb-6">
                                <i class="fas fa-info-circle mr-2 text-blue-600"></i>Vehicle Information
                            </h2>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Plate Number</label>
                                        <p class="mt-1 text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($vehicle['plate_number']); ?></p>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Owner Name</label>
                                        <p class="mt-1 text-lg text-gray-900"><?php echo htmlspecialchars($vehicle['owner_name']); ?></p>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Contact Number</label>
                                        <p class="mt-1 text-gray-900"><?php echo htmlspecialchars($vehicle['contact_number'] ?? 'N/A'); ?></p>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Email</label>
                                        <p class="mt-1 text-gray-900"><?php echo htmlspecialchars($vehicle['email'] ?? 'N/A'); ?></p>
                                    </div>
                                </div>

                                <div class="space-y-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Vehicle Type</label>
                                        <p class="mt-1 text-gray-900">
                                            <i class="fas fa-<?php echo $vehicle['vehicle_type']; ?> mr-2"></i>
                                            <?php echo ucfirst($vehicle['vehicle_type']); ?>
                                        </p>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Service Package</label>
                                        <p class="mt-1 text-gray-900"><?php echo htmlspecialchars($vehicle['service_package_name'] ?? 'N/A'); ?></p>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Price</label>
                                        <p class="mt-1 text-2xl font-bold text-green-600"><?php echo formatCurrency($vehicle['price']); ?></p>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Status</label>
                                        <span class="inline-flex px-3 py-1 text-sm font-medium rounded-full <?php echo getStatusBadge($vehicle['status']); ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $vehicle['status'])); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <?php if (!empty($vehicle['notes'])): ?>
                                <div class="mt-6">
                                    <label class="block text-sm font-medium text-gray-700">Notes</label>
                                    <p class="mt-1 text-gray-900 bg-gray-50 p-3 rounded-lg"><?php echo nl2br(htmlspecialchars($vehicle['notes'])); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Status & Timeline -->
                    <div>
                        <div class="bg-white rounded-lg shadow-sm border p-6 mb-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                                <i class="fas fa-clock mr-2 text-green-600"></i>Timeline
                            </h3>

                            <div class="space-y-4">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0">
                                        <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                                            <i class="fas fa-plus text-blue-600 text-sm"></i>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <p class="text-sm font-medium text-gray-900">Vehicle Registered</p>
                                        <p class="text-sm text-gray-500"><?php echo formatDate($vehicle['created_at'], 'M d, Y h:i A'); ?></p>
                                    </div>
                                </div>

                                <?php if (!empty($vehicle['estimated_completion'])): ?>
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0">
                                            <div class="w-8 h-8 bg-yellow-100 rounded-full flex items-center justify-center">
                                                <i class="fas fa-clock text-yellow-600 text-sm"></i>
                                            </div>
                                        </div>
                                        <div class="ml-4">
                                            <p class="text-sm font-medium text-gray-900">Estimated Completion</p>
                                            <p class="text-sm text-gray-500"><?php echo formatDate($vehicle['estimated_completion'], 'M d, Y h:i A'); ?></p>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if ($vehicle['status'] === 'completed' || $vehicle['status'] === 'dispatched'): ?>
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0">
                                            <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center">
                                                <i class="fas fa-check text-green-600 text-sm"></i>
                                            </div>
                                        </div>
                                        <div class="ml-4">
                                            <p class="text-sm font-medium text-gray-900">Service Completed</p>
                                            <p class="text-sm text-gray-500"><?php echo formatDate($vehicle['updated_at'], 'M d, Y h:i A'); ?></p>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if ($vehicle['status'] === 'dispatched'): ?>
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0">
                                            <div class="w-8 h-8 bg-purple-100 rounded-full flex items-center justify-center">
                                                <i class="fas fa-truck text-purple-600 text-sm"></i>
                                            </div>
                                        </div>
                                        <div class="ml-4">
                                            <p class="text-sm font-medium text-gray-900">Vehicle Dispatched</p>
                                            <p class="text-sm text-gray-500"><?php echo formatDate($vehicle['updated_at'], 'M d, Y h:i A'); ?></p>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Quick Actions -->
                        <div class="bg-white rounded-lg shadow-sm border p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                                <i class="fas fa-bolt mr-2 text-yellow-600"></i>Quick Actions
                            </h3>

                            <div class="space-y-3">
                                <button onclick="printReceipt(<?php echo $vehicle['id']; ?>)" class="w-full bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                                    <i class="fas fa-print mr-2"></i>Print Receipt
                                </button>

                                <button onclick="printQR(<?php echo $vehicle['id']; ?>)" class="w-full bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                                    <i class="fas fa-qrcode mr-2"></i>Print QR Code
                                </button>

                                <a href="track.php?id=<?php echo $vehicle['id']; ?>" target="_blank" class="w-full bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition-colors text-center block">
                                    <i class="fas fa-external-link-alt mr-2"></i>Track Status
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Activity Logs -->
                <?php if (!empty($activityLogs)): ?>
                    <div class="bg-white rounded-lg shadow-sm border">
                        <div class="p-6 border-b">
                            <h3 class="text-lg font-semibold text-gray-900">
                                <i class="fas fa-history mr-2 text-gray-600"></i>Activity Log
                            </h3>
                        </div>
                        <div class="p-6">
                            <div class="space-y-4">
                                <?php foreach ($activityLogs as $log): ?>
                                    <div class="flex items-start space-x-4">
                                        <div class="flex-shrink-0">
                                            <div class="w-8 h-8 bg-gray-100 rounded-full flex items-center justify-center">
                                                <i class="fas fa-user text-gray-600 text-sm"></i>
                                            </div>
                                        </div>
                                        <div class="flex-1">
                                            <p class="text-sm text-gray-900"><?php echo htmlspecialchars($log['action']); ?></p>
                                            <p class="text-sm text-gray-500"><?php echo htmlspecialchars($log['details']); ?></p>
                                            <p class="text-xs text-gray-400"><?php echo formatDate($log['created_at'], 'M d, Y h:i A'); ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function printReceipt(vehicleId) {
            window.open(`receipt.php?vehicle_id=${vehicleId}`, '_blank');
        }

        function printQR(vehicleId) {
            window.open(`qr.php?vehicle_id=${vehicleId}&print=1`, '_blank');
        }
    </script>
</body>
</html>
