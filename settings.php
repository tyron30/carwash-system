<?php
require_once 'config.php';
requireLogin();

$adminModel = new Admin();
$message = '';
$messageType = '';
$activeTab = $_GET['tab'] ?? 'password';

// Handle admin management actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'change_password') {
        // Handle password change
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            $message = 'All fields are required';
            $messageType = 'error';
        } elseif ($newPassword !== $confirmPassword) {
            $message = 'New passwords do not match';
            $messageType = 'error';
        } elseif (strlen($newPassword) < 6) {
            $message = 'New password must be at least 6 characters long';
            $messageType = 'error';
        } else {
            $auth = new Auth();
            if ($auth->changePassword($currentPassword, $newPassword)) {
                $message = 'Password changed successfully';
                $messageType = 'success';
            } else {
                $message = 'Current password is incorrect';
                $messageType = 'error';
            }
        }
    } elseif ($action === 'create_admin') {
        // Handle admin creation
        $username = sanitize($_POST['username'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = sanitize($_POST['role'] ?? 'admin');

        if (empty($username) || empty($email) || empty($password)) {
            $message = 'All fields are required';
            $messageType = 'error';
        } elseif (strlen($password) < 6) {
            $message = 'Password must be at least 6 characters long';
            $messageType = 'error';
        } elseif ($adminModel->usernameExists($username)) {
            $message = 'Username already exists';
            $messageType = 'error';
        } elseif ($adminModel->emailExists($email)) {
            $message = 'Email already exists';
            $messageType = 'error';
        } else {
            $adminData = [
                'username' => $username,
                'email' => $email,
                'password' => $password,
                'role' => $role
            ];

            if ($adminModel->create($adminData)) {
                logActivity('Admin account created', "Username: {$username}, Email: {$email}");
                $message = 'Admin account created successfully';
                $messageType = 'success';
            } else {
                $message = 'Failed to create admin account';
                $messageType = 'error';
            }
        }
    } elseif ($action === 'update_admin') {
        // Handle admin update
        $adminId = (int) ($_POST['admin_id'] ?? 0);
        $username = sanitize($_POST['username'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $role = sanitize($_POST['role'] ?? 'admin');
        $password = $_POST['password'] ?? '';

        if ($adminId <= 0) {
            $message = 'Invalid admin ID';
            $messageType = 'error';
        } elseif (empty($username) || empty($email)) {
            $message = 'Username and email are required';
            $messageType = 'error';
        } elseif ($adminModel->usernameExists($username, $adminId)) {
            $message = 'Username already exists';
            $messageType = 'error';
        } elseif ($adminModel->emailExists($email, $adminId)) {
            $message = 'Email already exists';
            $messageType = 'error';
        } else {
            $adminData = [
                'username' => $username,
                'email' => $email,
                'role' => $role
            ];

            if (!empty($password)) {
                if (strlen($password) < 6) {
                    $message = 'Password must be at least 6 characters long';
                    $messageType = 'error';
                } else {
                    $adminData['password'] = $password;
                }
            }

            if ($messageType !== 'error' && $adminModel->update($adminId, $adminData)) {
                logActivity('Admin account updated', "Admin ID: {$adminId}, Username: {$username}");
                $message = 'Admin account updated successfully';
                $messageType = 'success';
            } elseif ($messageType !== 'error') {
                $message = 'Failed to update admin account';
                $messageType = 'error';
            }
        }
    }
}

// Handle AJAX requests for admin management
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');

    if ($_GET['ajax'] === 'delete_admin' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $adminId = (int) ($_POST['id'] ?? 0);

        if ($adminId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid admin ID']);
            exit;
        }

        // Prevent deleting own account
        if ($adminId === $_SESSION['admin_id']) {
            echo json_encode(['success' => false, 'message' => 'Cannot delete your own account']);
            exit;
        }

        $admin = $adminModel->getById($adminId);
        if (!$admin) {
            echo json_encode(['success' => false, 'message' => 'Admin not found']);
            exit;
        }

        if ($adminModel->delete($adminId)) {
            logActivity('Admin account deleted', "Admin ID: {$adminId}, Username: {$admin['username']}");
            echo json_encode(['success' => true, 'message' => 'Admin account deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete admin account']);
        }
    }
    exit;
}

// Get all admins for display
$admins = $adminModel->getAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
                <a href="backup.php" class="flex items-center px-6 py-3 text-gray-700 hover:bg-gray-100">
                    <i class="fas fa-database mr-3"></i>Backup
                </a>
                <a href="settings.php" class="flex items-center px-6 py-3 bg-blue-50 border-r-4 border-blue-600 text-blue-700">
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
            <div class="max-w-4xl mx-auto">
                <div class="bg-white rounded-lg shadow-sm border p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h1 class="text-2xl font-bold text-gray-900">
                            <i class="fas fa-cog mr-2"></i>Settings
                        </h1>
                    </div>

                    <?php if ($message): ?>
                        <div class="mb-6 p-4 rounded-lg <?php echo $messageType === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                            <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> mr-2"></i>
                            <?php echo htmlspecialchars($message); ?>
                        </div>
                    <?php endif; ?>

                    <!-- Tabs -->
                    <div class="border-b border-gray-200 mb-6">
                        <nav class="-mb-px flex space-x-8">
                            <a href="?tab=password" class="py-2 px-1 border-b-2 font-medium text-sm <?php echo $activeTab === 'password' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?>">
                                <i class="fas fa-lock mr-2"></i>Password
                            </a>
                            <a href="?tab=admins" class="py-2 px-1 border-b-2 font-medium text-sm <?php echo $activeTab === 'admins' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?>">
                                <i class="fas fa-users mr-2"></i>Admin Accounts
                            </a>
                        </nav>
                    </div>

                    <!-- Password Change Tab -->
                    <?php if ($activeTab === 'password'): ?>
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Change Password</h3>
                            <form method="POST" class="space-y-4">
                                <input type="hidden" name="action" value="change_password">
                                <div>
                                    <label for="current_password" class="block text-sm font-medium text-gray-700">Current Password</label>
                                    <input
                                        type="password"
                                        id="current_password"
                                        name="current_password"
                                        required
                                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                    >
                                </div>

                                <div>
                                    <label for="new_password" class="block text-sm font-medium text-gray-700">New Password</label>
                                    <input
                                        type="password"
                                        id="new_password"
                                        name="new_password"
                                        required
                                        minlength="6"
                                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                    >
                                    <p class="mt-1 text-sm text-gray-500">Password must be at least 6 characters long</p>
                                </div>

                                <div>
                                    <label for="confirm_password" class="block text-sm font-medium text-gray-700">Confirm New Password</label>
                                    <input
                                        type="password"
                                        id="confirm_password"
                                        name="confirm_password"
                                        required
                                        minlength="6"
                                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                    >
                                </div>

                                <div class="flex justify-end">
                                    <button
                                        type="submit"
                                        class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors"
                                    >
                                        <i class="fas fa-save mr-2"></i>Change Password
                                    </button>
                                </div>
                            </form>
                        </div>

                    <!-- Admin Management Tab -->
                    <?php elseif ($activeTab === 'admins'): ?>
                        <div>
                            <div class="flex justify-between items-center mb-6">
                                <h3 class="text-lg font-medium text-gray-900">Admin Accounts</h3>
                                <button
                                    onclick="showCreateAdminModal()"
                                    class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors"
                                >
                                    <i class="fas fa-plus mr-2"></i>Add Admin
                                </button>
                            </div>

                            <!-- Admin List -->
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Username</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        <?php foreach ($admins as $admin): ?>
                                            <tr>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                                    <?php echo htmlspecialchars($admin['username']); ?>
                                                    <?php if ($admin['id'] === $_SESSION['admin_id']): ?>
                                                        <span class="ml-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                            You
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                    <?php echo htmlspecialchars($admin['email']); ?>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap">
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                        <?php echo htmlspecialchars($admin['role']); ?>
                                                    </span>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                    <?php echo formatDate($admin['created_at']); ?>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                    <button
                                                        onclick="editAdmin(<?php echo $admin['id']; ?>, '<?php echo htmlspecialchars($admin['username']); ?>', '<?php echo htmlspecialchars($admin['email']); ?>', '<?php echo htmlspecialchars($admin['role']); ?>')"
                                                        class="text-indigo-600 hover:text-indigo-900 mr-3"
                                                    >
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <?php if ($admin['id'] !== $_SESSION['admin_id']): ?>
                                                        <button
                                                            onclick="deleteAdmin(<?php echo $admin['id']; ?>, '<?php echo htmlspecialchars($admin['username']); ?>')"
                                                            class="text-red-600 hover:text-red-900"
                                                        >
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Password confirmation validation (only on password tab)
        if (document.getElementById('confirm_password')) {
            document.getElementById('confirm_password').addEventListener('input', function() {
                const newPassword = document.getElementById('new_password').value;
                const confirmPassword = this.value;

                if (newPassword !== confirmPassword) {
                    this.setCustomValidity('Passwords do not match');
                } else {
                    this.setCustomValidity('');
                }
            });
        }

        // Admin management functions
        function showCreateAdminModal() {
            Swal.fire({
                title: 'Create New Admin',
                html: `
                    <form id="createAdminForm" class="text-left">
                        <div class="mb-4">
                            <label for="admin_username" class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                            <input type="text" id="admin_username" name="username" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required>
                        </div>
                        <div class="mb-4">
                            <label for="admin_email" class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                            <input type="email" id="admin_email" name="email" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required>
                        </div>
                        <div class="mb-4">
                            <label for="admin_password" class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                            <input type="password" id="admin_password" name="password" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required minlength="6">
                        </div>
                        <div class="mb-4">
                            <label for="admin_role" class="block text-sm font-medium text-gray-700 mb-2">Role</label>
                            <select id="admin_role" name="role" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                <option value="admin">Admin</option>
                                <option value="manager">Manager</option>
                            </select>
                        </div>
                    </form>
                `,
                showCancelButton: true,
                confirmButtonText: 'Create Admin',
                cancelButtonText: 'Cancel',
                customClass: {
                    popup: 'swal-wide'
                },
                preConfirm: () => {
                    const form = document.getElementById('createAdminForm');
                    const formData = new FormData(form);

                    // Validate form
                    const username = formData.get('username').trim();
                    const email = formData.get('email').trim();
                    const password = formData.get('password');
                    const role = formData.get('role');

                    if (!username || !email || !password) {
                        Swal.showValidationMessage('All fields are required');
                        return false;
                    }

                    if (password.length < 6) {
                        Swal.showValidationMessage('Password must be at least 6 characters long');
                        return false;
                    }

                    return { username, email, password, role };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Submit form
                    const formData = new FormData();
                    formData.append('action', 'create_admin');
                    formData.append('username', result.value.username);
                    formData.append('email', result.value.email);
                    formData.append('password', result.value.password);
                    formData.append('role', result.value.role);

                    fetch('settings.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.text())
                    .then(() => {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: 'Admin account created successfully',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Failed to create admin account'
                        });
                    });
                }
            });
        }

        function editAdmin(adminId, username, email, role) {
            Swal.fire({
                title: 'Edit Admin Account',
                html: `
                    <form id="editAdminForm" class="text-left">
                        <input type="hidden" name="admin_id" value="${adminId}">
                        <div class="mb-4">
                            <label for="edit_username" class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                            <input type="text" id="edit_username" name="username" value="${username}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required>
                        </div>
                        <div class="mb-4">
                            <label for="edit_email" class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                            <input type="email" id="edit_email" name="email" value="${email}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required>
                        </div>
                        <div class="mb-4">
                            <label for="edit_role" class="block text-sm font-medium text-gray-700 mb-2">Role</label>
                            <select id="edit_role" name="role" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                <option value="admin" ${role === 'admin' ? 'selected' : ''}>Admin</option>
                                <option value="manager" ${role === 'manager' ? 'selected' : ''}>Manager</option>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label for="edit_password" class="block text-sm font-medium text-gray-700 mb-2">New Password (leave empty to keep current)</label>
                            <input type="password" id="edit_password" name="password" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" minlength="6">
                        </div>
                    </form>
                `,
                showCancelButton: true,
                confirmButtonText: 'Update Admin',
                cancelButtonText: 'Cancel',
                customClass: {
                    popup: 'swal-wide'
                },
                preConfirm: () => {
                    const form = document.getElementById('editAdminForm');
                    const formData = new FormData(form);

                    // Validate form
                    const username = formData.get('username').trim();
                    const email = formData.get('email').trim();

                    if (!username || !email) {
                        Swal.showValidationMessage('Username and email are required');
                        return false;
                    }

                    return {
                        admin_id: formData.get('admin_id'),
                        username,
                        email,
                        role: formData.get('role'),
                        password: formData.get('password')
                    };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Submit form
                    const formData = new FormData();
                    formData.append('action', 'update_admin');
                    formData.append('admin_id', result.value.admin_id);
                    formData.append('username', result.value.username);
                    formData.append('email', result.value.email);
                    formData.append('role', result.value.role);
                    if (result.value.password) {
                        formData.append('password', result.value.password);
                    }

                    fetch('settings.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.text())
                    .then(() => {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: 'Admin account updated successfully',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Failed to update admin account'
                        });
                    });
                }
            });
        }

        function deleteAdmin(adminId, username) {
            Swal.fire({
                title: 'Delete Admin Account',
                text: `Are you sure you want to delete the admin account "${username}"? This action cannot be undone.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('settings.php?ajax=delete_admin', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'id=' + adminId
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
                                text: 'Admin account has been deleted successfully',
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message || 'Failed to delete admin account'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'An error occurred while deleting the admin account'
                        });
                    });
                }
            });
        }
    </script>

    <style>
        .swal-wide {
            width: 600px !important;
        }
    </style>
</body>
</html>
