<?php
require_once 'config.php';

// Get vehicle ID from URL
$vehicleId = (int) ($_GET['id'] ?? 0);

if ($vehicleId <= 0) {
    die('Invalid tracking ID');
}

// Get vehicle details
$vehicleModel = new Vehicle();
$vehicle = $vehicleModel->getById($vehicleId);

if (!$vehicle) {
    die('Vehicle not found');
}

// Get service package details
$servicePackageModel = new ServicePackage();
$servicePackage = $servicePackageModel->getById($vehicle['service_package_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Your Vehicle - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .glass {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .status-card {
            transition: all 0.3s ease;
        }
        .status-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }
    </style>
</head>
<body class="bg-gradient-to-br from-blue-500 to-purple-600" x-data="trackingApp()">
    <div class="min-h-screen py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-4xl mx-auto">
            <!-- Header -->
            <div class="text-center mb-8">
                <i class="fas fa-car text-white text-6xl mb-4"></i>
                <h1 class="text-4xl font-bold text-white mb-2"><?php echo APP_NAME; ?></h1>
                <p class="text-blue-100 text-lg">Vehicle Wash Status Tracker</p>
            </div>

            <!-- Vehicle Info Card -->
            <div class="glass rounded-2xl p-8 mb-8 shadow-2xl">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <h2 class="text-2xl font-bold text-white mb-4">Vehicle Details</h2>
                        <div class="space-y-3">
                            <div class="flex items-center">
                                <i class="fas fa-id-card text-blue-300 w-6"></i>
                                <span class="text-white ml-3"><strong>Plate Number:</strong> <?php echo htmlspecialchars($vehicle['plate_number']); ?></span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-user text-blue-300 w-6"></i>
                                <span class="text-white ml-3"><strong>Owner:</strong> <?php echo htmlspecialchars($vehicle['owner_name']); ?></span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-<?php echo $vehicle['vehicle_type']; ?> text-blue-300 w-6"></i>
                                <span class="text-white ml-3"><strong>Type:</strong> <?php echo ucfirst($vehicle['vehicle_type']); ?></span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-cogs text-blue-300 w-6"></i>
                                <span class="text-white ml-3"><strong>Service:</strong> <?php echo htmlspecialchars($vehicle['service_package_name'] ?? 'N/A'); ?></span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <h2 class="text-2xl font-bold text-white mb-4">Service Info</h2>
                        <div class="space-y-3">
                            <div class="flex items-center">
                                <i class="fas fa-calendar text-blue-300 w-6"></i>
                                <span class="text-white ml-3"><strong>Registered:</strong> <?php echo formatDate($vehicle['created_at'], 'M d, Y h:i A'); ?></span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-clock text-blue-300 w-6"></i>
                                <span class="text-white ml-3"><strong>Estimated Completion:</strong> <?php echo $vehicle['estimated_completion'] ? formatDate($vehicle['estimated_completion'], 'M d, Y h:i A') : 'Not set'; ?></span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-dollar-sign text-blue-300 w-6"></i>
                                <span class="text-white ml-3"><strong>Price:</strong> <?php echo formatCurrency($vehicle['price']); ?></span>
                            </div>
                            <?php if (!empty($vehicle['employee_assigned'])): ?>
                            <div class="flex items-center">
                                <i class="fas fa-user-tie text-blue-300 w-6"></i>
                                <span class="text-white ml-3"><strong>Assigned to:</strong> <?php echo htmlspecialchars($vehicle['employee_assigned']); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php if (!empty($vehicle['notes'])): ?>
                <div class="mt-6 pt-6 border-t border-white/20">
                    <h3 class="text-lg font-semibold text-white mb-2">Notes</h3>
                    <p class="text-blue-100"><?php echo htmlspecialchars($vehicle['notes']); ?></p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Status Tracking -->
            <div class="glass rounded-2xl p-8 shadow-2xl">
                <h2 class="text-2xl font-bold text-white mb-6 text-center">Wash Status</h2>

                <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-8">
                    <!-- Status Steps -->
                    <?php
                    $statuses = [
                        'initialized' => ['icon' => 'fas fa-plus-circle', 'label' => 'Initialized', 'color' => 'blue'],
                        'in_progress' => ['icon' => 'fas fa-spinner', 'label' => 'In Progress', 'color' => 'yellow'],
                        'on_hold' => ['icon' => 'fas fa-pause-circle', 'label' => 'On Hold', 'color' => 'orange'],
                        'completed' => ['icon' => 'fas fa-check-circle', 'label' => 'Completed', 'color' => 'green'],
                        'dispatched' => ['icon' => 'fas fa-truck', 'label' => 'Dispatched', 'color' => 'purple']
                    ];

                    $currentStatusIndex = array_search($vehicle['status'], array_keys($statuses));
                    ?>

                    <?php foreach ($statuses as $statusKey => $statusInfo): ?>
                        <?php
                        $statusIndex = array_search($statusKey, array_keys($statuses));
                        $isCompleted = $statusIndex <= $currentStatusIndex;
                        $isCurrent = $statusKey === $vehicle['status'];
                        ?>
                        <div class="status-card text-center p-4 rounded-lg <?php echo $isCompleted ? 'bg-white/20' : 'bg-white/10'; ?> border <?php echo $isCurrent ? 'border-' . $statusInfo['color'] . '-400' : 'border-white/20'; ?>">
                            <div class="mb-2">
                                <i class="<?php echo $statusInfo['icon']; ?> text-2xl <?php echo $isCompleted ? 'text-' . $statusInfo['color'] . '-400' : 'text-white/50'; ?>"></i>
                            </div>
                            <h3 class="text-sm font-medium <?php echo $isCompleted ? 'text-white' : 'text-white/70'; ?>">
                                <?php echo $statusInfo['label']; ?>
                            </h3>
                            <?php if ($isCurrent): ?>
                                <div class="mt-2">
                                    <span class="inline-block w-3 h-3 bg-<?php echo $statusInfo['color']; ?>-400 rounded-full animate-pulse"></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Current Status Details -->
                <div class="text-center">
                    <div class="inline-flex items-center px-6 py-3 rounded-full bg-white/20 border border-white/30">
                        <i class="fas fa-info-circle text-blue-300 mr-3"></i>
                        <span class="text-white font-medium">
                            Current Status:
                            <span class="font-bold text-<?php echo $statuses[$vehicle['status']]['color']; ?>-400">
                                <?php echo $statuses[$vehicle['status']]['label']; ?>
                            </span>
                        </span>
                    </div>
                </div>

                <!-- Status Messages -->
                <div class="mt-8 text-center">
                    <?php
                    $statusMessages = [
                        'initialized' => 'Your vehicle has been registered and is waiting to be washed.',
                        'in_progress' => 'Your vehicle is currently being washed. Please wait.',
                        'on_hold' => 'Your vehicle wash is temporarily on hold. We will resume soon.',
                        'completed' => 'Your vehicle wash has been completed! Ready for pickup.',
                        'dispatched' => 'Your vehicle has been dispatched and is ready for delivery/pickup.'
                    ];
                    ?>
                    <div class="bg-white/10 rounded-lg p-6 border border-white/20">
                        <p class="text-white text-lg"><?php echo $statusMessages[$vehicle['status']]; ?></p>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="mt-8 flex flex-col sm:flex-row gap-4 justify-center">
                    <button onclick="refreshStatus()" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors flex items-center justify-center">
                        <i class="fas fa-sync-alt mr-2"></i>Refresh Status
                    </button>
                    <button onclick="contactUs()" class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 transition-colors flex items-center justify-center">
                        <i class="fas fa-phone mr-2"></i>Contact Us
                    </button>
                    <button onclick="window.print()" class="bg-purple-600 text-white px-6 py-3 rounded-lg hover:bg-purple-700 transition-colors flex items-center justify-center">
                        <i class="fas fa-print mr-2"></i>Print Details
                    </button>
                </div>
            </div>

            <!-- Footer -->
            <div class="text-center mt-8">
                <p class="text-blue-100">
                    <i class="fas fa-shield-alt mr-2"></i>
                    Secure tracking powered by <?php echo APP_NAME; ?>
                </p>
            </div>
        </div>
    </div>

    <!-- Auto-refresh functionality -->
    <script>
        function trackingApp() {
            return {
                vehicleId: <?php echo $vehicleId; ?>,
                currentStatus: '<?php echo $vehicle['status']; ?>'
            }
        }

        function refreshStatus() {
            // Show loading
            const button = event.target.closest('button');
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Refreshing...';
            button.disabled = true;

            // Fetch updated status
            fetch('ajax/vehicles.php?action=get_status&id=' + trackingApp().vehicleId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (data.vehicle.status !== trackingApp().currentStatus) {
                            // Status changed, reload page
                            location.reload();
                        } else {
                            // Status same, just update button
                            button.innerHTML = originalText;
                            button.disabled = false;
                        }
                    } else {
                        button.innerHTML = originalText;
                        button.disabled = false;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    button.innerHTML = originalText;
                    button.disabled = false;
                });
        }

        function contactUs() {
            // You can customize this to open a contact modal or redirect to contact page
            alert('Please call us at: +1 (555) 123-4567\nOr email: info@carwash.com');
        }

        // Auto-refresh every 30 seconds
        setInterval(refreshStatus, 30000);
    </script>
</body>
</html>
