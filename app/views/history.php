<?php
// History View
$history = $history ?? [];
$totalCount = $totalCount ?? 0;
$totalPages = $totalPages ?? 1;
$currentPage = $currentPage ?? 1;
$filters = $filters ?? [];
$stats = $stats ?? [];
?>
<!DOCTYPE html>
<html lang="en" x-data="historyApp()">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>History - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        [x-cloak] { display: none !important; }
        .table-hover tr:hover { background-color: #f9fafb; }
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
                    <h1 class="text-2xl font-bold text-gray-900">Activity History</h1>
                    <div class="flex space-x-2">
                        <button onclick="exportCSV()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                            <i class="fas fa-download mr-2"></i>Export CSV
                        </button>
                    </div>
                </div>
            </header>

            <!-- Content -->
            <main class="flex-1 overflow-y-auto p-6">
                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                    <div class="bg-white rounded-lg shadow-sm border p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Activities</p>
                                <p class="text-3xl font-bold text-gray-900"><?php echo number_format($stats['total_activities'] ?? 0); ?></p>
                            </div>
                            <div class="p-3 bg-blue-100 rounded-full">
                                <i class="fas fa-list text-blue-600 text-xl"></i>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg shadow-sm border p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Active Users</p>
                                <p class="text-3xl font-bold text-gray-900"><?php echo number_format($stats['active_users'] ?? 0); ?></p>
                            </div>
                            <div class="p-3 bg-green-100 rounded-full">
                                <i class="fas fa-users text-green-600 text-xl"></i>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg shadow-sm border p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Vehicles Processed</p>
                                <p class="text-3xl font-bold text-gray-900"><?php echo number_format($stats['total_vehicles'] ?? 0); ?></p>
                            </div>
                            <div class="p-3 bg-purple-100 rounded-full">
                                <i class="fas fa-car text-purple-600 text-xl"></i>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg shadow-sm border p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Revenue Generated</p>
                                <p class="text-3xl font-bold text-gray-900">$<?php echo number_format($stats['total_revenue'] ?? 0, 2); ?></p>
                            </div>
                            <div class="p-3 bg-orange-100 rounded-full">
                                <i class="fas fa-dollar-sign text-orange-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="bg-white rounded-lg shadow-sm border p-6 mb-6">
                    <form method="GET" action="history.php" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                            <input
                                type="text"
                                name="search"
                                value="<?php echo htmlspecialchars($filters['search'] ?? ''); ?>"
                                placeholder="Activity, user, plate..."
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                            >
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Activity Type</label>
                            <select name="type" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                <option value="">All Types</option>
                                <option value="vehicle_created" <?php echo ($filters['type'] ?? '') === 'vehicle_created' ? 'selected' : ''; ?>>Vehicle Created</option>
                                <option value="vehicle_updated" <?php echo ($filters['type'] ?? '') === 'vehicle_updated' ? 'selected' : ''; ?>>Vehicle Updated</option>
                                <option value="status_changed" <?php echo ($filters['type'] ?? '') === 'status_changed' ? 'selected' : ''; ?>>Status Changed</option>
                                <option value="appointment_created" <?php echo ($filters['type'] ?? '') === 'appointment_created' ? 'selected' : ''; ?>>Appointment Created</option>
                                <option value="user_login" <?php echo ($filters['type'] ?? '') === 'user_login' ? 'selected' : ''; ?>>User Login</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date From</label>
                            <input
                                type="date"
                                name="date_from"
                                value="<?php echo htmlspecialchars($filters['date_from'] ?? ''); ?>"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                            >
                        </div>

                        <div class="flex items-end">
                            <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fas fa-search mr-2"></i>Search
                            </button>
                        </div>
                    </form>
                </div>

                <!-- History Table -->
                <div class="bg-white rounded-lg shadow-sm border overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full table-hover">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date & Time</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Activity</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Details</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (empty($history)): ?>
                                    <tr>
                                        <td colspan="4" class="px-6 py-12 text-center text-gray-500">
                                            <i class="fas fa-history text-4xl mb-4 text-gray-300"></i>
                                            <p>No activity history found</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($history as $activity): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900"><?php echo formatDate($activity['created_at'], 'M d, Y'); ?></div>
                                                <div class="text-sm text-gray-500"><?php echo date('h:i A', strtotime($activity['created_at'])); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($activity['username'] ?? 'System'); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-800">
                                                    <?php echo ucwords(str_replace('_', ' ', $activity['action'])); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="text-sm text-gray-900"><?php echo htmlspecialchars($activity['action']); ?></div>
                                                <?php if (!empty($activity['details'])): ?>
                                                    <div class="text-sm text-gray-500 mt-1"><?php echo htmlspecialchars($activity['details']); ?></div>
                                                <?php endif; ?>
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
        function historyApp() {
            return {
                // Initialize any required setup
            };
        }

        function exportCSV() {
            window.location.href = 'history.php?ajax=export_csv';
        }
    </script>
</body>
</html>
