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
    <link rel="stylesheet" href="../public/assets/css/main.css">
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
                <a href="loyalty.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-star mr-3"></i>Loyalty
                </a>
                <a href="history.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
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
