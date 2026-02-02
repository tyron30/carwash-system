<?php
require_once 'config.php';

// Handle AJAX requests
if (isset($_GET['ajax'])) {
    $vehicleController = new VehicleController();

    switch ($_GET['ajax']) {
        case 'list':
            $vehicleController->ajaxList();
            exit;
        case 'update_status':
            $vehicleController->updateStatus();
            exit;
        case 'delete':
            $vehicleController->delete();
            exit;
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicleController = new VehicleController();
    $action = $_GET['action'] ?? '';

    switch ($action) {
        case 'create':
            $vehicleController->create();
            exit;
        case 'update':
            $vehicleController->update();
            exit;
    }
}

// Handle regular page requests
$vehicleController = new VehicleController();
$action = $_GET['action'] ?? 'index';

switch ($action) {
    case 'add':
        $vehicleController->add();
        break;
    case 'edit':
        $vehicleController->edit();
        break;
    default:
        $vehicleController->index();
        break;
}
?>
<?php
// Vehicles List View
$vehicles = $vehicles ?? [];
$totalCount = $totalCount ?? 0;
$totalPages = $totalPages ?? 1;
$currentPage = $currentPage ?? 1;
$filters = $filters ?? [];
$servicePackages = $servicePackages ?? [];
?>
<!DOCTYPE html>
<html lang="en" x-data="vehiclesApp()">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicles - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="public/assets/css/main.css">
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        [x-cloak] { display: none !important; }
        .table-hover tr:hover { background-color: #f9fafb; }
        .status-transition { transition: all 0.3s ease; }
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
                <?php
                $currentPage = basename($_SERVER['PHP_SELF']);
                $navItems = [
                    'dashboard.php' => ['icon' => 'fas fa-tachometer-alt', 'label' => 'Dashboard'],
                    'vehicles.php' => ['icon' => 'fas fa-car', 'label' => 'Vehicles'],
                    'appointments.php' => ['icon' => 'fas fa-calendar-alt', 'label' => 'Appointments'],
                    'queue.php' => ['icon' => 'fas fa-list-ol', 'label' => 'Queue'],
                    'loyalty.php' => ['icon' => 'fas fa-star', 'label' => 'Loyalty'],
                    'history.php' => ['icon' => 'fas fa-history', 'label' => 'History'],
                    'qr.php' => ['icon' => 'fas fa-qrcode', 'label' => 'QR Scanner'],
                    'pricing.php' => ['icon' => 'fas fa-dollar-sign', 'label' => 'Pricing'],
                    'backup.php' => ['icon' => 'fas fa-database', 'label' => 'Backup'],
                    'settings.php' => ['icon' => 'fas fa-cog', 'label' => 'Settings']
                ];

                foreach ($navItems as $page => $item) {
                    $isActive = $currentPage === $page;
                    $classes = $isActive
                        ? 'flex items-center px-6 py-3 bg-blue-50 border-r-4 border-blue-600 text-blue-700'
                        : 'flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100';
                    echo "<a href=\"{$page}\" class=\"{$classes}\">";
                    echo "<i class=\"{$item['icon']} mr-3\"></i>{$item['label']}";
                    echo "</a>";
                }
                ?>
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
        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- Header -->
            <header class="bg-white shadow-sm border-b">
                <div class="flex items-center justify-between px-6 py-4">
                    <h1 class="text-2xl font-bold text-gray-900">Vehicles</h1>
                    <a href="vehicles.php?action=add" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                        <i class="fas fa-plus mr-2"></i>Add Vehicle
                    </a>
                </div>
            </header>

            <!-- Content -->
            <main class="flex-1 overflow-y-auto p-6">
                <!-- Filters -->
                <div class="bg-white rounded-lg shadow-sm border p-6 mb-6">
                    <form method="GET" action="vehicles.php" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                            <input
                                type="text"
                                name="search"
                                value="<?php echo htmlspecialchars($filters['search'] ?? ''); ?>"
                                placeholder="Plate number, owner name..."
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                            >
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                            <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                <option value="">All Status</option>
                                <option value="initialized" <?php echo ($filters['status'] ?? '') === 'initialized' ? 'selected' : ''; ?>>Initialized</option>
                                <option value="in_progress" <?php echo ($filters['status'] ?? '') === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                <option value="on_hold" <?php echo ($filters['status'] ?? '') === 'on_hold' ? 'selected' : ''; ?>>On Hold</option>
                                <option value="completed" <?php echo ($filters['status'] ?? '') === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="dispatched" <?php echo ($filters['status'] ?? '') === 'dispatched' ? 'selected' : ''; ?>>Dispatched</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Vehicle Type</label>
                            <select name="vehicle_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                <option value="">All Types</option>
                                <option value="car" <?php echo ($filters['vehicle_type'] ?? '') === 'car' ? 'selected' : ''; ?>>Car</option>
                                <option value="motorcycle" <?php echo ($filters['vehicle_type'] ?? '') === 'motorcycle' ? 'selected' : ''; ?>>Motorcycle</option>
                            </select>
                        </div>

                        <div class="flex items-end">
                            <button type="submit" class="w-full bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fas fa-search mr-2"></i>Filter
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Vehicles Table -->
                <div class="bg-white rounded-lg shadow-sm border overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full table-hover">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vehicle</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Owner</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Service</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (empty($vehicles)): ?>
                                    <tr>
                                        <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                            <i class="fas fa-car text-4xl mb-4 text-gray-300"></i>
                                            <p>No vehicles found</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($vehicles as $vehicle): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <i class="fas fa-<?php echo $vehicle['vehicle_type']; ?> text-gray-600 mr-3"></i>
                                                    <div>
                                                        <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($vehicle['plate_number']); ?></div>
                                                        <div class="text-sm text-gray-500"><?php echo ucfirst($vehicle['vehicle_type']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900"><?php echo htmlspecialchars($vehicle['owner_name']); ?></div>
                                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($vehicle['contact_number'] ?? 'N/A'); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900"><?php echo htmlspecialchars($vehicle['service_package_name'] ?? 'N/A'); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <select
                                                    onchange="updateStatus(<?php echo $vehicle['id']; ?>, this.value)"
                                                    class="status-transition text-sm rounded-full px-2 py-1 font-medium <?php echo getStatusBadge($vehicle['status']); ?>"
                                                >
                                                    <option value="initialized" <?php echo $vehicle['status'] === 'initialized' ? 'selected' : ''; ?>>Initialized</option>
                                                    <option value="in_progress" <?php echo $vehicle['status'] === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                                    <option value="on_hold" <?php echo $vehicle['status'] === 'on_hold' ? 'selected' : ''; ?>>On Hold</option>
                                                    <option value="completed" <?php echo $vehicle['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                    <option value="dispatched" <?php echo $vehicle['status'] === 'dispatched' ? 'selected' : ''; ?>>Dispatched</option>
                                                </select>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php echo formatCurrency($vehicle['price']); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?php echo formatDate($vehicle['created_at']); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <div class="flex items-center space-x-2">
                                                    <a href="vehicles.php?action=edit&id=<?php echo $vehicle['id']; ?>" class="text-blue-600 hover:text-blue-900">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <button onclick="printQR(<?php echo $vehicle['id']; ?>)" class="text-green-600 hover:text-green-900">
                                                        <i class="fas fa-qrcode"></i>
                                                    </button>
                                                    <button onclick="deleteVehicle(<?php echo $vehicle['id']; ?>, '<?php echo htmlspecialchars($vehicle['plate_number']); ?>')" class="text-red-600 hover:text-red-900">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <div class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6">
                            <div class="flex items-center justify-between">
                                <div class="text-sm text-gray-700">
                                    Showing page <?php echo $currentPage; ?> of <?php echo $totalPages; ?>
                                </div>
                                <div class="flex space-x-1">
                                    <?php if ($currentPage > 1): ?>
                                        <a href="?page=<?php echo $currentPage - 1; ?><?php echo !empty($_SERVER['QUERY_STRING']) ? '&' . http_build_query(array_diff_key($_GET, ['page' => ''])) : ''; ?>" class="px-3 py-1 text-sm border border-gray-300 rounded hover:bg-gray-50">Previous</a>
                                    <?php endif; ?>

                                    <?php for ($i = max(1, $currentPage - 2); $i <= min($totalPages, $currentPage + 2); $i++): ?>
                                        <a href="?page=<?php echo $i; ?><?php echo !empty($_SERVER['QUERY_STRING']) ? '&' . http_build_query(array_diff_key($_GET, ['page' => ''])) : ''; ?>"
                                           class="px-3 py-1 text-sm border <?php echo $i === $currentPage ? 'bg-blue-600 text-white border-blue-600' : 'border-gray-300 hover:bg-gray-50'; ?> rounded">
                                            <?php echo $i; ?>
                                        </a>
                                    <?php endfor; ?>

                                    <?php if ($currentPage < $totalPages): ?>
                                        <a href="?page=<?php echo $currentPage + 1; ?><?php echo !empty($_SERVER['QUERY_STRING']) ? '&' . http_build_query(array_diff_key($_GET, ['page' => ''])) : ''; ?>" class="px-3 py-1 text-sm border border-gray-300 rounded hover:bg-gray-50">Next</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <script>
        function vehiclesApp() {
            return {
                // Add any Alpine.js data here if needed
            }
        }

        function updateStatus(vehicleId, newStatus) {
            fetch('vehicles.php?ajax=update_status', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'id=' + vehicleId + '&status=' + newStatus
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Status Updated',
                        text: 'Vehicle status has been updated successfully',
                        timer: 2000,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message || 'Failed to update status'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'An error occurred while updating status'
                });
            });
        }

        function deleteVehicle(vehicleId, plateNumber) {
            Swal.fire({
                title: 'Are you sure?',
                text: `Delete vehicle ${plateNumber}? This action cannot be undone.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('vehicles.php?ajax=delete', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'id=' + vehicleId
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
                                text: 'Vehicle has been deleted successfully',
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message || 'Failed to delete vehicle'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'An error occurred while deleting vehicle'
                        });
                    });
                }
            });
        }

        function printQR(vehicleId) {
            window.open(`qr.php?vehicle_id=${vehicleId}&print=1`, '_blank');
        }
    </script>
</body>
</html>
<?php
// Vehicle Form View (Add/Edit)
$vehicle = $vehicle ?? null;
$servicePackages = $servicePackages ?? [];
$errors = $_SESSION['errors'] ?? [];
$oldData = $_SESSION['old_data'] ?? [];
unset($_SESSION['errors'], $_SESSION['old_data']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $vehicle ? 'Edit' : 'Add'; ?> Vehicle - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex">
        <!-- Sidebar -->
        <div class="w-64 bg-white shadow-lg">
            <div class="flex items-center justify-center h-16 bg-gradient-to-r from-blue-600 to-purple-600">
                <i class="fas fa-car text-white text-2xl mr-2"></i>
                <span class="text-white font-bold text-lg"><?php echo APP_NAME; ?></span>
            </div>

            <nav class="mt-8">
                <a href="dashboard.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-tachometer-alt mr-3"></i>Dashboard
                </a>
                <a href="vehicles.php" class="flex items-center px-6 py-3 bg-blue-50 border-r-4 border-blue-600 text-blue-700">
                    <i class="fas fa-car mr-3"></i>Vehicles
                </a>
                <a href="appointments.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-calendar-alt mr-3"></i>Appointments
                </a>
                <a href="queue.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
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
            <div class="max-w-2xl mx-auto">
                <div class="bg-white rounded-lg shadow-sm border p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h1 class="text-2xl font-bold text-gray-900">
                            <i class="fas fa-<?php echo $vehicle ? 'edit' : 'plus'; ?> mr-2"></i>
                            <?php echo $vehicle ? 'Edit' : 'Add'; ?> Vehicle
                        </h1>
                        <a href="vehicles.php" class="text-gray-600 hover:text-gray-900">
                            <i class="fas fa-arrow-left mr-2"></i>Back to Vehicles
                        </a>
                    </div>

                    <!-- Error Messages -->
                    <?php if (!empty($errors)): ?>
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6">
                            <ul class="list-disc list-inside">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo $error; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="vehicles.php?action=<?php echo $vehicle ? 'update' : 'create'; ?>">
                        <?php if ($vehicle): ?>
                            <input type="hidden" name="id" value="<?php echo $vehicle['id']; ?>">
                        <?php endif; ?>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Plate Number -->
                            <div>
                                <label for="plate_number" class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-id-card mr-1"></i>Plate Number *
                                </label>
                                <input
                                    type="text"
                                    id="plate_number"
                                    name="plate_number"
                                    required
                                    value="<?php echo htmlspecialchars($oldData['plate_number'] ?? $vehicle['plate_number'] ?? ''); ?>"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                    placeholder="ABC-123"
                                >
                            </div>

                            <!-- Owner Name -->
                            <div>
                                <label for="owner_name" class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-user mr-1"></i>Owner Name *
                                </label>
                                <input
                                    type="text"
                                    id="owner_name"
                                    name="owner_name"
                                    required
                                    value="<?php echo htmlspecialchars($oldData['owner_name'] ?? $vehicle['owner_name'] ?? ''); ?>"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                    placeholder="John Doe"
                                >
                            </div>

                            <!-- Email -->
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-envelope mr-1"></i>Email
                                </label>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    value="<?php echo htmlspecialchars($oldData['email'] ?? $vehicle['email'] ?? ''); ?>"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                    placeholder="john@example.com"
                                >
                            </div>

                            <!-- Contact Number -->
                            <div>
                                <label for="contact_number" class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-phone mr-1"></i>Contact Number
                                </label>
                                <input
                                    type="tel"
                                    id="contact_number"
                                    name="contact_number"
                                    value="<?php echo htmlspecialchars($oldData['contact_number'] ?? $vehicle['contact_number'] ?? ''); ?>"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                    placeholder="+1 (555) 123-4567"
                                >
                            </div>

                            <!-- Vehicle Type -->
                            <div>
                                <label for="vehicle_type" class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-car mr-1"></i>Vehicle Type *
                                </label>
                                <select
                                    id="vehicle_type"
                                    name="vehicle_type"
                                    required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                >
                                    <option value="">Select Type</option>
                                    <option value="car" <?php echo ($oldData['vehicle_type'] ?? $vehicle['vehicle_type'] ?? '') === 'car' ? 'selected' : ''; ?>>Car</option>
                                    <option value="motorcycle" <?php echo ($oldData['vehicle_type'] ?? $vehicle['vehicle_type'] ?? '') === 'motorcycle' ? 'selected' : ''; ?>>Motorcycle</option>
                                </select>
                            </div>

                            <!-- Service Package -->
                            <div>
                                <label for="service_package_id" class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-cogs mr-1"></i>Service Package
                                </label>
                                <select
                                    id="service_package_id"
                                    name="service_package_id"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                >
                                    <option value="">Select Package</option>
                                    <?php foreach ($servicePackages as $package): ?>
                                        <option
                                            value="<?php echo $package['id']; ?>"
                                            data-price="<?php echo $package['price']; ?>"
                                            <?php echo ($oldData['service_package_id'] ?? $vehicle['service_package_id'] ?? '') == $package['id'] ? 'selected' : ''; ?>
                                        >
                                            <?php echo htmlspecialchars($package['name']); ?> - <?php echo formatCurrency($package['price']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Price -->
                            <div>
                                <label for="price" class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-dollar-sign mr-1"></i>Price *
                                </label>
                                <input
                                    type="number"
                                    id="price"
                                    name="price"
                                    step="0.01"
                                    required
                                    value="<?php echo htmlspecialchars($oldData['price'] ?? $vehicle['price'] ?? ''); ?>"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                    placeholder="0.00"
                                >
                            </div>

                            <!-- Status (Edit only) -->
                            <?php if ($vehicle): ?>
                                <div>
                                    <label for="status" class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-info-circle mr-1"></i>Status
                                    </label>
                                    <select
                                        id="status"
                                        name="status"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                    >
                                        <option value="initialized" <?php echo ($vehicle['status'] ?? '') === 'initialized' ? 'selected' : ''; ?>>Initialized</option>
                                        <option value="in_progress" <?php echo ($vehicle['status'] ?? '') === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                        <option value="on_hold" <?php echo ($vehicle['status'] ?? '') === 'on_hold' ? 'selected' : ''; ?>>On Hold</option>
                                        <option value="completed" <?php echo ($vehicle['status'] ?? '') === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                        <option value="dispatched" <?php echo ($vehicle['status'] ?? '') === 'dispatched' ? 'selected' : ''; ?>>Dispatched</option>
                                    </select>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Notes -->
                        <div class="mt-6">
                            <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-sticky-note mr-1"></i>Notes
                            </label>
                            <textarea
                                id="notes"
                                name="notes"
                                rows="4"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                placeholder="Any special instructions or notes..."
                            ><?php echo htmlspecialchars($oldData['notes'] ?? $vehicle['notes'] ?? ''); ?></textarea>
                        </div>

                        <!-- Submit Button -->
                        <div class="mt-6 flex justify-end space-x-3">
                            <a href="vehicles.php" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                                Cancel
                            </a>
                            <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fas fa-save mr-2"></i><?php echo $vehicle ? 'Update' : 'Create'; ?> Vehicle
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Auto-update price when service package is selected
        document.getElementById('service_package_id').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const price = selectedOption.getAttribute('data-price');
            if (price) {
                document.getElementById('price').value = price;
            }
        });
    </script>
</body>
</html>
