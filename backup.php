<?php
require_once 'config.php';
requireLogin();

// Handle backup request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'backup') {
    // Create backup directory if it doesn't exist
    $backupDir = __DIR__ . '/backups/';
    if (!is_dir($backupDir)) {
        mkdir($backupDir, 0755, true);
    }

    // Generate backup filename
    $timestamp = date('Y-m-d_H-i-s');
    $backupFile = $backupDir . 'carwash_backup_' . $timestamp . '.sql';

    try {
        // Get database connection
        $pdo = getDB();

        // Get all tables
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

        $backupContent = "-- Car & Motorcycle Wash Management System Database Backup\n";
        $backupContent .= "-- Generated on: " . date('Y-m-d H:i:s') . "\n";
        $backupContent .= "-- Version: " . APP_VERSION . "\n\n";

        $backupContent .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

        foreach ($tables as $table) {
            // Get table structure
            $createTable = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_ASSOC);
            $backupContent .= "-- Table structure for `$table`\n";
            $backupContent .= $createTable['Create Table'] . ";\n\n";

            // Get table data
            $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                $backupContent .= "-- Data for `$table`\n";
                foreach ($rows as $row) {
                    $columns = array_keys($row);
                    $values = array_map(function($value) use ($pdo) {
                        return $pdo->quote($value);
                    }, array_values($row));

                    $backupContent .= "INSERT INTO `$table` (`" . implode('`, `', $columns) . "`) VALUES (" . implode(', ', $values) . ");\n";
                }
                $backupContent .= "\n";
            }
        }

        $backupContent .= "SET FOREIGN_KEY_CHECKS = 1;\n";

        // Write backup file
        if (file_put_contents($backupFile, $backupContent)) {
            // Log activity
            logActivity('Database backup created', "File: carwash_backup_{$timestamp}.sql");

            // Set success message
            $_SESSION['success'] = 'Database backup created successfully: carwash_backup_' . $timestamp . '.sql';

            // Offer download
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="carwash_backup_' . $timestamp . '.sql"');
            header('Content-Length: ' . filesize($backupFile));
            readfile($backupFile);
            exit;
        } else {
            $_SESSION['errors'] = ['Failed to create backup file'];
        }

    } catch (Exception $e) {
        $_SESSION['errors'] = ['Backup failed: ' . $e->getMessage()];
    }

    redirect('backup.php');
}

// Get list of existing backups
$backupDir = __DIR__ . '/backups/';
$backups = [];

if (is_dir($backupDir)) {
    $files = scandir($backupDir);
    foreach ($files as $file) {
        if (pathinfo($file, PATHINFO_EXTENSION) === 'sql') {
            $filePath = $backupDir . $file;
            $backups[] = [
                'filename' => $file,
                'size' => filesize($filePath),
                'date' => date('Y-m-d H:i:s', filemtime($filePath)),
                'size_human' => formatBytes(filesize($filePath))
            ];
        }
    }
    // Sort by date descending
    usort($backups, function($a, $b) {
        return strtotime($b['date']) - strtotime($a['date']);
    });
}

// Handle restore request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'restore') {
    $backupFile = sanitize($_POST['backup_file'] ?? '');

    if (empty($backupFile)) {
        $_SESSION['errors'] = ['No backup file selected'];
        redirect('backup.php');
    }

    $filePath = $backupDir . $backupFile;

    if (!file_exists($filePath)) {
        $_SESSION['errors'] = ['Backup file not found'];
        redirect('backup.php');
    }

    try {
        // Read backup file
        $sql = file_get_contents($filePath);

        // Split into individual statements
        $statements = array_filter(array_map('trim', explode(';', $sql)));

        $pdo = getDB();

        // Begin transaction
        $pdo->beginTransaction();

        // Execute each statement
        foreach ($statements as $statement) {
            if (!empty($statement) && !preg_match('/^(SET|INSERT|UPDATE|DELETE|CREATE|DROP|ALTER)/i', $statement)) {
                continue; // Skip comments and non-SQL statements
            }
            if (!empty($statement)) {
                $pdo->exec($statement);
            }
        }

        $pdo->commit();

        logActivity('Database restored', "From file: {$backupFile}");
        $_SESSION['success'] = 'Database restored successfully from: ' . $backupFile;

    } catch (Exception $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['errors'] = ['Restore failed: ' . $e->getMessage()];
    }

    redirect('backup.php');
}

// Handle delete backup
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_backup') {
    $backupFile = sanitize($_POST['backup_file'] ?? '');

    if (empty($backupFile)) {
        $_SESSION['errors'] = ['No backup file selected'];
        redirect('backup.php');
    }

    $filePath = $backupDir . $backupFile;

    if (file_exists($filePath) && unlink($filePath)) {
        logActivity('Backup file deleted', "File: {$backupFile}");
        $_SESSION['success'] = 'Backup file deleted successfully';
    } else {
        $_SESSION['errors'] = ['Failed to delete backup file'];
    }

    redirect('backup.php');
}

function formatBytes($bytes) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, 2) . ' ' . $units[$i];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Backup - <?php echo APP_NAME; ?></title>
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
                <a href="backup.php" class="flex items-center px-6 py-3 bg-blue-50 border-r-4 border-blue-600 text-blue-700">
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
            <div class="max-w-6xl mx-auto">
                <!-- Header -->
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-900 mb-2">
                        <i class="fas fa-database mr-3 text-blue-600"></i>Database Backup & Restore
                    </h1>
                    <p class="text-gray-600">Create backups and restore your database</p>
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

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <!-- Create Backup -->
                    <div class="bg-white rounded-lg shadow-sm border p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-4">
                            <i class="fas fa-plus-circle mr-2 text-green-600"></i>Create Backup
                        </h2>
                        <p class="text-gray-600 mb-6">
                            Create a complete backup of your database including all tables and data.
                        </p>

                        <form method="POST" action="backup.php">
                            <input type="hidden" name="action" value="backup">
                            <button type="submit" class="w-full bg-green-600 text-white px-4 py-3 rounded-lg hover:bg-green-700 transition-colors">
                                <i class="fas fa-download mr-2"></i>Create Database Backup
                            </button>
                        </form>

                        <div class="mt-4 text-sm text-gray-500">
                            <i class="fas fa-info-circle mr-1"></i>
                            Backup files are stored in the 'backups' directory and can be downloaded automatically.
                        </div>
                    </div>

                    <!-- Existing Backups -->
                    <div class="bg-white rounded-lg shadow-sm border p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-4">
                            <i class="fas fa-history mr-2 text-blue-600"></i>Existing Backups
                        </h2>

                        <?php if (empty($backups)): ?>
                            <p class="text-gray-500">No backup files found.</p>
                        <?php else: ?>
                            <div class="space-y-3 max-h-64 overflow-y-auto">
                                <?php foreach ($backups as $backup): ?>
                                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                        <div class="flex-1">
                                            <div class="font-medium text-gray-900"><?php echo htmlspecialchars($backup['filename']); ?></div>
                                            <div class="text-sm text-gray-500">
                                                <?php echo $backup['date']; ?> • <?php echo $backup['size_human']; ?>
                                            </div>
                                        </div>
                                        <div class="flex space-x-2">
                                            <a href="backups/<?php echo urlencode($backup['filename']); ?>" download
                                               class="text-blue-600 hover:text-blue-800 p-2">
                                                <i class="fas fa-download"></i>
                                            </a>
                                            <button onclick="restoreBackup('<?php echo htmlspecialchars($backup['filename']); ?>')"
                                                    class="text-green-600 hover:text-green-800 p-2">
                                                <i class="fas fa-undo"></i>
                                            </button>
                                            <button onclick="deleteBackup('<?php echo htmlspecialchars($backup['filename']); ?>')"
                                                    class="text-red-600 hover:text-red-800 p-2">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- System Information -->
                <div class="mt-8 bg-white rounded-lg shadow-sm border p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-4">
                        <i class="fas fa-info-circle mr-2 text-purple-600"></i>System Information
                    </h2>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <h3 class="font-medium text-gray-900 mb-2">Database</h3>
                            <div class="space-y-1 text-sm text-gray-600">
                                <p><strong>Host:</strong> <?php echo DB_HOST; ?></p>
                                <p><strong>Database:</strong> <?php echo DB_NAME; ?></p>
                                <p><strong>Tables:</strong>
                                    <?php
                                    try {
                                        $db = getDB();
                                        $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
                                        echo count($tables);
                                    } catch (Exception $e) {
                                        echo 'N/A';
                                    }
                                    ?>
                                </p>
                            </div>
                        </div>

                        <div>
                            <h3 class="font-medium text-gray-900 mb-2">Backup Directory</h3>
                            <div class="space-y-1 text-sm text-gray-600">
                                <p><strong>Path:</strong> backups/</p>
                                <p><strong>Files:</strong> <?php echo count($backups); ?></p>
                                <p><strong>Status:</strong>
                                    <span class="text-green-600">
                                        <i class="fas fa-check-circle mr-1"></i>Writable
                                    </span>
                                </p>
                            </div>
                        </div>

                        <div>
                            <h3 class="font-medium text-gray-900 mb-2">Last Backup</h3>
                            <div class="space-y-1 text-sm text-gray-600">
                                <?php if (!empty($backups)): ?>
                                    <p><strong>Date:</strong> <?php echo $backups[0]['date']; ?></p>
                                    <p><strong>Size:</strong> <?php echo $backups[0]['size_human']; ?></p>
                                    <p><strong>File:</strong> <?php echo htmlspecialchars($backups[0]['filename']); ?></p>
                                <?php else: ?>
                                    <p class="text-gray-500">No backups found</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function restoreBackup(filename) {
            Swal.fire({
                title: 'Restore Database?',
                text: `Are you sure you want to restore the database from "${filename}"? This will overwrite all current data.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, restore it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Create form and submit
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = 'backup.php';

                    const actionInput = document.createElement('input');
                    actionInput.type = 'hidden';
                    actionInput.name = 'action';
                    actionInput.value = 'restore';
                    form.appendChild(actionInput);

                    const fileInput = document.createElement('input');
                    fileInput.type = 'hidden';
                    fileInput.name = 'backup_file';
                    fileInput.value = filename;
                    form.appendChild(fileInput);

                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }

        function deleteBackup(filename) {
            Swal.fire({
                title: 'Delete Backup?',
                text: `Are you sure you want to delete "${filename}"? This action cannot be undone.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Create form and submit
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = 'backup.php';

                    const actionInput = document.createElement('input');
                    actionInput.type = 'hidden';
                    actionInput.name = 'action';
                    actionInput.value = 'delete_backup';
                    form.appendChild(actionInput);

                    const fileInput = document.createElement('input');
                    fileInput.type = 'hidden';
                    fileInput.name = 'backup_file';
                    fileInput.value = filename;
                    form.appendChild(fileInput);

                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }
    </script>
</body>
</html>
