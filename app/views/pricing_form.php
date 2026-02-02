<?php
// Service Package Form View (Add/Edit)
$package = $package ?? null;
$errors = $_SESSION['errors'] ?? [];
$oldData = $_SESSION['old_data'] ?? [];
unset($_SESSION['errors'], $_SESSION['old_data']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $package ? 'Edit' : 'Add'; ?> Service Package - <?php echo APP_NAME; ?></title>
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
                <a href="vehicles.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-car mr-3"></i>Vehicles
                </a>
                <a href="appointments.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-calendar-alt mr-3"></i>Appointments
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
                <a href="pricing.php" class="flex items-center px-6 py-3 bg-blue-50 border-r-4 border-blue-600 text-blue-700">
                    <i class="fas fa-dollar-sign mr-3"></i>Pricing
                </a>
                <a href="queue.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-list mr-3"></i>Queue
                </a>
                <a href="backup.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-database mr-3"></i>Backup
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
                            <i class="fas fa-<?php echo $package ? 'edit' : 'plus'; ?> mr-2"></i>
                            <?php echo $package ? 'Edit' : 'Add'; ?> Service Package
                        </h1>
                        <a href="pricing.php" class="text-gray-600 hover:text-gray-900">
                            <i class="fas fa-arrow-left mr-2"></i>Back to Packages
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

                    <!-- Success Message -->
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6">
                            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="pricing.php?action=<?php echo $package ? 'update' : 'create'; ?>">
                        <?php if ($package): ?>
                            <input type="hidden" name="id" value="<?php echo $package['id']; ?>">
                        <?php endif; ?>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Package Name -->
                            <div class="md:col-span-2">
                                <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-tag mr-1"></i>Package Name *
                                </label>
                                <input
                                    type="text"
                                    id="name"
                                    name="name"
                                    required
                                    value="<?php echo htmlspecialchars($oldData['name'] ?? $package['name'] ?? ''); ?>"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                    placeholder="e.g., Basic Car Wash"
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
                                    <option value="car" <?php echo ($oldData['vehicle_type'] ?? $package['vehicle_type'] ?? '') === 'car' ? 'selected' : ''; ?>>Car</option>
                                    <option value="motorcycle" <?php echo ($oldData['vehicle_type'] ?? $package['vehicle_type'] ?? '') === 'motorcycle' ? 'selected' : ''; ?>>Motorcycle</option>
                                </select>
                            </div>

                            <!-- Price -->
                            <div>
                                <label for="price" class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-dollar-sign mr-1"></i>Price (₱) *
                                </label>
                                <input
                                    type="number"
                                    id="price"
                                    name="price"
                                    step="0.01"
                                    min="0"
                                    required
                                    value="<?php echo htmlspecialchars($oldData['price'] ?? $package['price'] ?? ''); ?>"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                    placeholder="0.00"
                                >
                            </div>

                            <!-- Duration -->
                            <div>
                                <label for="duration_minutes" class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-clock mr-1"></i>Duration (minutes) *
                                </label>
                                <input
                                    type="number"
                                    id="duration_minutes"
                                    name="duration_minutes"
                                    min="1"
                                    required
                                    value="<?php echo htmlspecialchars($oldData['duration_minutes'] ?? $package['duration_minutes'] ?? '30'); ?>"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                    placeholder="30"
                                >
                            </div>

                            <!-- Active Status -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-toggle-on mr-1"></i>Status
                                </label>
                                <div class="flex items-center">
                                    <input
                                        type="checkbox"
                                        id="is_active"
                                        name="is_active"
                                        value="1"
                                        <?php echo ($oldData['is_active'] ?? $package['is_active'] ?? 1) ? 'checked' : ''; ?>
                                        class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                    >
                                    <label for="is_active" class="ml-2 block text-sm text-gray-900">
                                        Active (available for selection)
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Description -->
                        <div class="mt-6">
                            <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-align-left mr-1"></i>Description
                            </label>
                            <textarea
                                id="description"
                                name="description"
                                rows="4"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                placeholder="Describe what this service package includes..."
                            ><?php echo htmlspecialchars($oldData['description'] ?? $package['description'] ?? ''); ?></textarea>
                        </div>

                        <!-- Submit Button -->
                        <div class="mt-6 flex justify-end space-x-3">
                            <a href="pricing.php" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                                Cancel
                            </a>
                            <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fas fa-save mr-2"></i><?php echo $package ? 'Update' : 'Create'; ?> Package
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
