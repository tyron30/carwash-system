<?php
require_once 'config.php';
requireLogin();

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $vehicleId = (int) ($_POST['vehicle_id'] ?? 0);
    $status = sanitize($_POST['status'] ?? '');

    if ($vehicleId > 0 && !empty($status)) {
        $vehicleModel = new Vehicle();
        if ($vehicleModel->updateStatus($vehicleId, $status, $_SESSION['admin_id'])) {
            // Auto-add loyalty points if completed
            if ($status === 'completed') {
                $loyaltyController = new LoyaltyController();
                $loyaltyController->autoAddPoints($vehicleId);
            }

            // Send SMS notification
            $vehicle = $vehicleModel->getById($vehicleId);
            if ($vehicle) {
                $smsModel = new SMS();
                $message = "Vehicle {$vehicle['plate_number']} status updated to: " . ucfirst(str_replace('_', ' ', $status));
                $smsModel->send($vehicle['contact_number'], $message, $vehicleId);
            }

            logActivity('Queue status updated', "Vehicle ID: {$vehicleId}, Status: {$status}");
            $_SESSION['success'] = 'Vehicle status updated successfully';
        } else {
            $_SESSION['errors'] = ['Failed to update vehicle status'];
        }
    }

    redirect('queue.php');
}

// Get queue data
$vehicleModel = new Vehicle();
$queue = [
    'initialized' => $vehicleModel->getByStatus('initialized'),
    'in_progress' => $vehicleModel->getByStatus('in_progress'),
    'on_hold' => $vehicleModel->getByStatus('on_hold'),
    'completed' => $vehicleModel->getByStatus('completed'),
    'dispatched' => $vehicleModel->getByStatus('dispatched')
];

// Calculate queue statistics
$stats = [
    'total' => array_sum(array_map('count', $queue)),
    'initialized' => count($queue['initialized']),
    'in_progress' => count($queue['in_progress']),
    'on_hold' => count($queue['on_hold']),
    'completed' => count($queue['completed']),
    'dispatched' => count($queue['dispatched'])
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Queue Management - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        [x-cloak] { display: none !important; }
        .queue-card {
            transition: all 0.3s ease;
        }
        .queue-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        .status-initialized { border-left: 4px solid #3b82f6; }
        .status-in_progress { border-left: 4px solid #f59e0b; }
        .status-on_hold { border-left: 4px solid #f97316; }
        .status-completed { border-left: 4px solid #10b981; }
        .status-dispatched { border-left: 4px solid #8b5cf6; }
    </style>
</head>
<body class="bg-gray-50" x-data="queueManager()">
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
                <a href="queue.php" class="flex items-center px-6 py-3 bg-blue-50 border-r-4 border-blue-600 text-blue-700">
                    <i class="fas fa-list-ol mr-3"></i>Queue
                </a>
                <a href="loyalty.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-star mr-3"></i>Loyalty
                </a>
                <a href="history.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-history mr-3"></i>History
                </a>
                <a href="qr.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-qrcode mr-3"></i>QR Scanner
                </a>
                <a href="pricing.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-dollar-sign mr-3"></i>Pricing
                </a>
                <a href="backup.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-database mr-3"></i>Backup
                </a>
                <a href="settings.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-cog mr-3"></i>Settings
                </a>
            </nav>

            <div class="absolute bottom-0 w-64 p-4">
                <div class="text-center mb-2">
                    <span class="text-sm text-gray-600">Welcome, <?php echo htmlspecialchars(getCurrentUser()); ?></span>
                </div>
                <a href="logout.php" class="flex items-center px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-sign-out-alt mr-3"></i>Logout
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="flex-1 p-8">
            <div class="max-w-7xl mx-auto">
                <!-- Header -->
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-900 mb-2">
                        <i class="fas fa-list-ol mr-3 text-blue-600"></i>Queue Management
                    </h1>
                    <p class="text-gray-600">Monitor and manage vehicle wash queue</p>
                </div>

                <!-- Success/Error Messages -->
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6">
                        <i class="fas fa-check-circle mr-2"></i><?php echo $_SESSION['success']; ?>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['errors'])): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        <ul class="list-disc list-inside mt-2">
                            <?php foreach ($_SESSION['errors'] as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php unset($_SESSION['errors']); ?>
                <?php endif; ?>

                <!-- Queue Statistics -->
                <div class="grid grid-cols-2 md:grid-cols-6 gap-4 mb-8">
                    <div class="bg-white rounded-lg shadow-sm border p-4 text-center">
                        <div class="text-2xl font-bold text-gray-900"><?php echo $stats['total']; ?></div>
                        <div class="text-sm text-gray-600">Total Vehicles</div>
                    </div>
                    <div class="bg-blue-50 rounded-lg shadow-sm border p-4 text-center">
                        <div class="text-2xl font-bold text-blue-600"><?php echo $stats['initialized']; ?></div>
                        <div class="text-sm text-gray-600">Initialized</div>
                    </div>
                    <div class="bg-yellow-50 rounded-lg shadow-sm border p-4 text-center">
                        <div class="text-2xl font-bold text-yellow-600"><?php echo $stats['in_progress']; ?></div>
                        <div class="text-sm text-gray-600">In Progress</div>
                    </div>
                    <div class="bg-orange-50 rounded-lg shadow-sm border p-4 text-center">
                        <div class="text-2xl font-bold text-orange-600"><?php echo $stats['on_hold']; ?></div>
                        <div class="text-sm text-gray-600">On Hold</div>
                    </div>
                    <div class="bg-green-50 rounded-lg shadow-sm border p-4 text-center">
                        <div class="text-2xl font-bold text-green-600"><?php echo $stats['completed']; ?></div>
                        <div class="text-sm text-gray-600">Completed</div>
                    </div>
                    <div class="bg-purple-50 rounded-lg shadow-sm border p-4 text-center">
                        <div class="text-2xl font-bold text-purple-600"><?php echo $stats['dispatched']; ?></div>
                        <div class="text-sm text-gray-600">Dispatched</div>
                    </div>
                </div>

                <!-- Queue Columns -->
                <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">
                    <!-- Initialized -->
                    <div class="bg-white rounded-lg shadow-sm border">
                        <div class="p-4 border-b bg-blue-50">
                            <h3 class="font-bold text-blue-900 flex items-center">
                                <i class="fas fa-plus-circle mr-2"></i>Initialized
                                <span class="ml-auto bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded-full">
                                    <?php echo count($queue['initialized']); ?>
                                </span>
                            </h3>
                        </div>
                        <div class="p-4 space-y-3 max-h-96 overflow-y-auto">
                            <?php if (empty($queue['initialized'])): ?>
                                <p class="text-gray-500 text-center py-8">No vehicles initialized</p>
                            <?php else: ?>
                                <?php foreach ($queue['initialized'] as $vehicle): ?>
                                    <div class="queue-card bg-white border rounded-lg p-3 status-initialized">
                                        <div class="flex justify-between items-start mb-2">
                                            <h4 class="font-semibold text-gray-900"><?php echo htmlspecialchars($vehicle['plate_number']); ?></h4>
                                            <span class="text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded"><?php echo ucfirst($vehicle['vehicle_type']); ?></span>
                                        </div>
                                        <p class="text-sm text-gray-600 mb-2"><?php echo htmlspecialchars($vehicle['owner_name']); ?></p>
                                        <p class="text-sm text-gray-600 mb-3"><?php echo htmlspecialchars($vehicle['service_package_name'] ?? 'N/A'); ?></p>
                                        <div class="flex justify-between items-center">
                                            <span class="text-xs text-gray-500"><?php echo formatDate($vehicle['created_at'], 'M d, H:i'); ?></span>
                                            <button @click="updateStatus(<?php echo $vehicle['id']; ?>, 'in_progress')"
                                                    class="text-xs bg-blue-600 text-white px-2 py-1 rounded hover:bg-blue-700 transition-colors">
                                                Start
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- In Progress -->
                    <div class="bg-white rounded-lg shadow-sm border">
                        <div class="p-4 border-b bg-yellow-50">
                            <h3 class="font-bold text-yellow-900 flex items-center">
                                <i class="fas fa-spinner mr-2"></i>In Progress
                                <span class="ml-auto bg-yellow-100 text-yellow-800 text-xs px-2 py-1 rounded-full">
                                    <?php echo count($queue['in_progress']); ?>
                                </span>
                            </h3>
                        </div>
                        <div class="p-4 space-y-3 max-h-96 overflow-y-auto">
                            <?php if (empty($queue['in_progress'])): ?>
                                <p class="text-gray-500 text-center py-8">No vehicles in progress</p>
                            <?php else: ?>
                                <?php foreach ($queue['in_progress'] as $vehicle): ?>
                                    <div class="queue-card bg-white border rounded-lg p-3 status-in_progress">
                                        <div class="flex justify-between items-start mb-2">
                                            <h4 class="font-semibold text-gray-900"><?php echo htmlspecialchars($vehicle['plate_number']); ?></h4>
                                            <span class="text-xs bg-yellow-100 text-yellow-800 px-2 py-1 rounded"><?php echo ucfirst($vehicle['vehicle_type']); ?></span>
                                        </div>
                                        <p class="text-sm text-gray-600 mb-2"><?php echo htmlspecialchars($vehicle['owner_name']); ?></p>
                                        <p class="text-sm text-gray-600 mb-3"><?php echo htmlspecialchars($vehicle['service_package_name'] ?? 'N/A'); ?></p>
                                        <?php if (!empty($vehicle['employee_assigned'])): ?>
                                            <p class="text-xs text-blue-600 mb-2">
                                                <i class="fas fa-user mr-1"></i><?php echo htmlspecialchars($vehicle['employee_assigned']); ?>
                                            </p>
                                        <?php endif; ?>
                                        <div class="flex justify-between items-center">
                                            <span class="text-xs text-gray-500"><?php echo formatDate($vehicle['created_at'], 'M d, H:i'); ?></span>
                                            <div class="flex space-x-1">
                                                <button @click="updateStatus(<?php echo $vehicle['id']; ?>, 'on_hold')"
                                                        class="text-xs bg-orange-600 text-white px-2 py-1 rounded hover:bg-orange-700 transition-colors">
                                                    Hold
                                                </button>
                                                <button @click="updateStatus(<?php echo $vehicle['id']; ?>, 'completed')"
                                                        class="text-xs bg-green-600 text-white px-2 py-1 rounded hover:bg-green-700 transition-colors">
                                                    Complete
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- On Hold -->
                    <div class="bg-white rounded-lg shadow-sm border">
                        <div class="p-4 border-b bg-orange-50">
                            <h3 class="font-bold text-orange-900 flex items-center">
                                <i class="fas fa-pause-circle mr-2"></i>On Hold
                                <span class="ml-auto bg-orange-100 text-orange-800 text-xs px-2 py-1 rounded-full">
                                    <?php echo count($queue['on_hold']); ?>
                                </span>
                            </h3>
                        </div>
                        <div class="p-4 space-y-3 max-h-96 overflow-y-auto">
                            <?php if (empty($queue['on_hold'])): ?>
                                <p class="text-gray-500 text-center py-8">No vehicles on hold</p>
                            <?php else: ?>
                                <?php foreach ($queue['on_hold'] as $vehicle): ?>
                                    <div class="queue-card bg-white border rounded-lg p-3 status-on_hold">
                                        <div class="flex justify-between items-start mb-2">
                                            <h4 class="font-semibold text-gray-900"><?php echo htmlspecialchars($vehicle['plate_number']); ?></h4>
                                            <span class="text-xs bg-orange-100 text-orange-800 px-2 py-1 rounded"><?php echo ucfirst($vehicle['vehicle_type']); ?></span>
                                        </div>
                                        <p class="text-sm text-gray-600 mb-2"><?php echo htmlspecialchars($vehicle['owner_name']); ?></p>
                                        <p class="text-sm text-gray-600 mb-3"><?php echo htmlspecialchars($vehicle['service_package_name'] ?? 'N/A'); ?></p>
                                        <div class="flex justify-between items-center">
                                            <span class="text-xs text-gray-500"><?php echo formatDate($vehicle['created_at'], 'M d, H:i'); ?></span>
                                            <button @click="updateStatus(<?php echo $vehicle['id']; ?>, 'in_progress')"
                                                    class="text-xs bg-yellow-600 text-white px-2 py-1 rounded hover:bg-yellow-700 transition-colors">
                                                Resume
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Completed -->
                    <div class="bg-white rounded-lg shadow-sm border">
                        <div class="p-4 border-b bg-green-50">
                            <h3 class="font-bold text-green-900 flex items-center">
                                <i class="fas fa-check-circle mr-2"></i>Completed
                                <span class="ml-auto bg-green-100 text-green-800 text-xs px-2 py-1 rounded-full">
                                    <?php echo count($queue['completed']); ?>
                                </span>
                            </h3>
                        </div>
                        <div class="p-4 space-y-3 max-h-96 overflow-y-auto">
                            <?php if (empty($queue['completed'])): ?>
                                <p class="text-gray-500 text-center py-8">No completed vehicles</p>
                            <?php else: ?>
                                <?php foreach ($queue['completed'] as $vehicle): ?>
                                    <div class="queue-card bg-white border rounded-lg p-3 status-completed">
                                        <div class="flex justify-between items-start mb-2">
                                            <h4 class="font-semibold text-gray-900"><?php echo htmlspecialchars($vehicle['plate_number']); ?></h4>
                                            <span class="text-xs bg-green-100 text-green-800 px-2 py-1 rounded"><?php echo ucfirst($vehicle['vehicle_type']); ?></span>
                                        </div>
                                        <p class="text-sm text-gray-600 mb-2"><?php echo htmlspecialchars($vehicle['owner_name']); ?></p>
                                        <p class="text-sm text-gray-600 mb-3"><?php echo htmlspecialchars($vehicle['service_package_name'] ?? 'N/A'); ?></p>
                                        <div class="flex justify-between items-center">
                                            <span class="text-xs text-gray-500"><?php echo formatDate($vehicle['updated_at'], 'M d, H:i'); ?></span>
                                            <button @click="updateStatus(<?php echo $vehicle['id']; ?>, 'dispatched')"
                                                    class="text-xs bg-purple-600 text-white px-2 py-1 rounded hover:bg-purple-700 transition-colors">
                                                Dispatch
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Dispatched -->
                    <div class="bg-white rounded-lg shadow-sm border">
                        <div class="p-4 border-b bg-purple-50">
                            <h3 class="font-bold text-purple-900 flex items-center">
                                <i class="fas fa-truck mr-2"></i>Dispatched
                                <span class="ml-auto bg-purple-100 text-purple-800 text-xs px-2 py-1 rounded-full">
                                    <?php echo count($queue['dispatched']); ?>
                                </span>
                            </h3>
                        </div>
                        <div class="p-4 space-y-3 max-h-96 overflow-y-auto">
                            <?php if (empty($queue['dispatched'])): ?>
                                <p class="text-gray-500 text-center py-8">No dispatched vehicles</p>
                            <?php else: ?>
                                <?php foreach ($queue['dispatched'] as $vehicle): ?>
                                    <div class="queue-card bg-white border rounded-lg p-3 status-dispatched">
                                        <div class="flex justify-between items-start mb-2">
                                            <h4 class="font-semibold text-gray-900"><?php echo htmlspecialchars($vehicle['plate_number']); ?></h4>
                                            <span class="text-xs bg-purple-100 text-purple-800 px-2 py-1 rounded"><?php echo ucfirst($vehicle['vehicle_type']); ?></span>
                                        </div>
                                        <p class="text-sm text-gray-600 mb-2"><?php echo htmlspecialchars($vehicle['owner_name']); ?></p>
                                        <p class="text-sm text-gray-600 mb-3"><?php echo htmlspecialchars($vehicle['service_package_name'] ?? 'N/A'); ?></p>
                                        <div class="text-xs text-gray-500">
                                            <?php echo formatDate($vehicle['updated_at'], 'M d, H:i'); ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Auto-refresh indicator -->
                <div class="mt-6 text-center">
                    <div class="inline-flex items-center text-sm text-gray-500">
                        <i class="fas fa-sync-alt mr-2 animate-spin"></i>
                        Auto-refreshing every 30 seconds
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function queueManager() {
            return {
                updateStatus(vehicleId, newStatus) {
                    const statusLabels = {
                        'in_progress': 'start washing',
                        'on_hold': 'put on hold',
                        'completed': 'mark as completed',
                        'dispatched': 'mark as dispatched'
                    };

                    Swal.fire({
                        title: 'Update Status?',
                        text: `Are you sure you want to ${statusLabels[newStatus]} this vehicle?`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#3085d6',
                        cancelButtonColor: '#d33',
                        confirmButtonText: 'Yes, update'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Create form and submit
                            const form = document.createElement('form');
                            form.method = 'POST';
                            form.action = 'queue.php';

                            const actionInput = document.createElement('input');
                            actionInput.type = 'hidden';
                            actionInput.name = 'action';
                            actionInput.value = 'update_status';
                            form.appendChild(actionInput);

                            const vehicleInput = document.createElement('input');
                            vehicleInput.type = 'hidden';
                            vehicleInput.name = 'vehicle_id';
                            vehicleInput.value = vehicleId;
                            form.appendChild(vehicleInput);

                            const statusInput = document.createElement('input');
                            statusInput.type = 'hidden';
                            statusInput.name = 'status';
                            statusInput.value = newStatus;
                            form.appendChild(statusInput);

                            document.body.appendChild(form);
                            form.submit();
                        }
                    });
                }
            }
        }

        // Auto-refresh every 30 seconds
        setInterval(() => {
            location.reload();
        }, 30000);
    </script>
</body>
</html>
