<?php
require_once 'config.php';

// Handle AJAX requests
if (isset($_GET['ajax'])) {
    $appointmentController = new AppointmentController();

    switch ($_GET['ajax']) {
        case 'approve':
            $appointmentController->approve();
            exit;
        case 'reject':
            $appointmentController->reject();
            exit;
        case 'convert':
            $appointmentController->convertToVehicle();
            exit;
        case 'delete':
            $appointmentController->delete();
            exit;
        case 'calendar':
            $appointmentController->getCalendarData();
            exit;
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointmentController = new AppointmentController();
    $action = $_GET['action'] ?? '';

    switch ($action) {
        case 'create':
            $appointmentController->create();
            exit;
        case 'update':
            $appointmentController->update();
            exit;
    }
}

// Handle regular page requests
$appointmentController = new AppointmentController();
$action = $_GET['action'] ?? 'index';

switch ($action) {
    case 'add':
        $appointmentController->add();
        break;
    case 'edit':
        $appointmentController->edit();
        break;
    default:
        $appointmentController->index();
        break;
}
?>
?>
<?php
// Appointments List View
$appointments = $appointments ?? [];
$totalCount = $totalCount ?? 0;
$totalPages = $totalPages ?? 1;
$currentPage = $currentPage ?? 1;
$filters = $filters ?? [];
$servicePackages = $servicePackages ?? [];
?>
<!DOCTYPE html>
<html lang="en" x-data="appointmentsApp()">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="public/assets/css/main.css">
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        [x-cloak] { display: none !important; }
        .table-hover tr:hover { background-color: #f9fafb; }
    </style>
</head>
<body class="bg-gray-50" x-cloak>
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
                    <h1 class="text-2xl font-bold text-gray-900">Appointments</h1>
                    <div class="flex space-x-2">
                        <button onclick="openCalendar()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                            <i class="fas fa-calendar mr-2"></i>Calendar View
                        </button>
                        <a href="appointments.php?action=add" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                            <i class="fas fa-plus mr-2"></i>Add Appointment
                        </a>
                    </div>
                </div>
            </header>

            <!-- Content -->
            <main class="flex-1 overflow-y-auto p-6">
                <!-- Filters -->
                <div class="bg-white rounded-lg shadow-sm border p-6 mb-6">
                    <form method="GET" action="appointments.php" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                            <input
                                type="text"
                                name="search"
                                value="<?php echo htmlspecialchars($filters['search'] ?? ''); ?>"
                                placeholder="Name, email, phone, plate..."
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                            >
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                            <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                <option value="">All Status</option>
                                <option value="pending" <?php echo ($filters['status'] ?? '') === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="approved" <?php echo ($filters['status'] ?? '') === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                <option value="rejected" <?php echo ($filters['status'] ?? '') === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                <option value="completed" <?php echo ($filters['status'] ?? '') === 'completed' ? 'selected' : ''; ?>>Completed</option>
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

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date To</label>
                            <input
                                type="date"
                                name="date_to"
                                value="<?php echo htmlspecialchars($filters['date_to'] ?? ''); ?>"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                            >
                        </div>
                    </form>
                </div>

                <!-- Appointments Table -->
                <div class="bg-white rounded-lg shadow-sm border overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full table-hover">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vehicle</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Service</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date & Time</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (empty($appointments)): ?>
                                    <tr>
                                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                            <i class="fas fa-calendar-times text-4xl mb-4 text-gray-300"></i>
                                            <p>No appointments found</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($appointments as $appointment): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($appointment['customer_name']); ?></div>
                                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($appointment['email']); ?></div>
                                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($appointment['phone']); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <i class="fas fa-<?php echo $appointment['vehicle_type']; ?> text-gray-600 mr-2"></i>
                                                    <div>
                                                        <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($appointment['plate_number']); ?></div>
                                                        <div class="text-sm text-gray-500"><?php echo ucfirst($appointment['vehicle_type']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900"><?php echo htmlspecialchars($appointment['service_package_name'] ?? 'N/A'); ?></div>
                                                <div class="text-sm text-gray-500"><?php echo formatCurrency($appointment['package_price'] ?? 0); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900"><?php echo formatDate($appointment['preferred_date'], 'M d, Y'); ?></div>
                                                <div class="text-sm text-gray-500"><?php echo date('h:i A', strtotime($appointment['preferred_time'])); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full <?php echo getStatusBadge($appointment['status']); ?>">
                                                    <?php echo ucfirst($appointment['status']); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <div class="flex items-center space-x-2">
                                                    <?php if ($appointment['status'] === 'pending'): ?>
                                                        <button onclick="approveAppointment(<?php echo $appointment['id']; ?>, '<?php echo htmlspecialchars($appointment['customer_name']); ?>')" class="text-green-600 hover:text-green-900">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                        <button onclick="rejectAppointment(<?php echo $appointment['id']; ?>, '<?php echo htmlspecialchars($appointment['customer_name']); ?>')" class="text-red-600 hover:text-red-900">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    <?php elseif ($appointment['status'] === 'approved'): ?>
                                                        <button onclick="convertToVehicle(<?php echo $appointment['id']; ?>, '<?php echo htmlspecialchars($appointment['customer_name']); ?>')" class="text-blue-600 hover:text-blue-900">
                                                            <i class="fas fa-car"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    <a href="appointments.php?action=edit&id=<?php echo $appointment['id']; ?>" class="text-blue-600 hover:text-blue-900">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <button onclick="deleteAppointment(<?php echo $appointment['id']; ?>, '<?php echo htmlspecialchars($appointment['customer_name']); ?>')" class="text-red-600 hover:text-red-900">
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

    <!-- Calendar Modal -->
    <div x-show="showCalendar" x-cloak class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50" @click="showCalendar = false">
        <div class="relative top-20 mx-auto p-5 border w-11/12 max-w-4xl shadow-lg rounded-md bg-white" @click.stop>
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-medium text-gray-900">Appointment Calendar</h3>
                <button @click="showCalendar = false" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="calendar" class="h-96"></div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet">

    <script>
        function appointmentsApp() {
            return {
                showCalendar: false
            }
        }

        function openCalendar() {
            appointmentsApp().showCalendar = true;

            setTimeout(() => {
                const calendarEl = document.getElementById('calendar');
                const calendar = new FullCalendar.Calendar(calendarEl, {
                    initialView: 'dayGridMonth',
                    headerToolbar: {
                        left: 'prev,next today',
                        center: 'title',
                        right: 'dayGridMonth,timeGridWeek,timeGridDay'
                    },
                    events: 'appointments.php?ajax=calendar',
                    eventClick: function(info) {
                        // Handle event click
                        console.log('Event clicked:', info.event);
                    },
                    height: '100%'
                });
                calendar.render();
            }, 100);
        }

        function approveAppointment(id, name) {
            Swal.fire({
                title: 'Approve Appointment?',
                text: `Approve appointment for ${name}?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#10b981',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, approve'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('appointments.php?ajax=approve', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'id=' + id
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Approved!',
                                text: 'Appointment has been approved',
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message || 'Failed to approve appointment'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'An error occurred'
                        });
                    });
                }
            });
        }

        function rejectAppointment(id, name) {
            Swal.fire({
                title: 'Reject Appointment?',
                text: `Reject appointment for ${name}?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, reject'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('appointments.php?ajax=reject', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'id=' + id
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Rejected',
                                text: 'Appointment has been rejected',
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message || 'Failed to reject appointment'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'An error occurred'
                        });
                    });
                }
            });
        }

        function convertToVehicle(id, name) {
            Swal.fire({
                title: 'Convert to Vehicle?',
                text: `Convert appointment for ${name} to vehicle entry?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3b82f6',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, convert'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('appointments.php?ajax=convert', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'id=' + id
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Converted!',
                                text: 'Appointment converted to vehicle successfully',
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message || 'Failed to convert appointment'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'An error occurred'
                        });
                    });
                }
            });
        }

        function deleteAppointment(id, name) {
            Swal.fire({
                title: 'Delete Appointment?',
                text: `Delete appointment for ${name}? This action cannot be undone.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('appointments.php?ajax=delete', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'id=' + id
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
                                text: 'Appointment has been deleted',
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message || 'Failed to delete appointment'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'An error occurred'
                        });
                    });
                }
            });
        }
    </script>
</body>
</html>
<?php
// Appointment Form View (Add/Edit)
$appointment = $appointment ?? null;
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
    <title><?php echo $appointment ? 'Edit' : 'Add'; ?> Appointment - <?php echo APP_NAME; ?></title>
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
                <a href="appointments.php" class="flex items-center px-6 py-3 bg-blue-50 border-r-4 border-blue-600 text-blue-700">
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
                            <i class="fas fa-<?php echo $appointment ? 'edit' : 'plus'; ?> mr-2"></i>
                            <?php echo $appointment ? 'Edit' : 'Add'; ?> Appointment
                        </h1>
                        <a href="appointments.php" class="text-gray-600 hover:text-gray-900">
                            <i class="fas fa-arrow-left mr-2"></i>Back to Appointments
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

                    <form method="POST" action="appointments.php?action=<?php echo $appointment ? 'update' : 'create'; ?>">
                        <?php if ($appointment): ?>
                            <input type="hidden" name="id" value="<?php echo $appointment['id']; ?>">
                        <?php endif; ?>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Customer Name -->
                            <div>
                                <label for="customer_name" class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-user mr-1"></i>Customer Name *
                                </label>
                                <input
                                    type="text"
                                    id="customer_name"
                                    name="customer_name"
                                    required
                                    value="<?php echo htmlspecialchars($oldData['customer_name'] ?? $appointment['customer_name'] ?? ''); ?>"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                    placeholder="John Doe"
                                >
                            </div>

                            <!-- Email -->
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-envelope mr-1"></i>Email *
                                </label>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    required
                                    value="<?php echo htmlspecialchars($oldData['email'] ?? $appointment['email'] ?? ''); ?>"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                    placeholder="john@example.com"
                                >
                            </div>

                            <!-- Phone -->
                            <div>
                                <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-phone mr-1"></i>Phone *
                                </label>
                                <input
                                    type="tel"
                                    id="phone"
                                    name="phone"
                                    required
                                    value="<?php echo htmlspecialchars($oldData['phone'] ?? $appointment['phone'] ?? ''); ?>"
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
                                    <option value="car" <?php echo ($oldData['vehicle_type'] ?? $appointment['vehicle_type'] ?? '') === 'car' ? 'selected' : ''; ?>>Car</option>
                                    <option value="motorcycle" <?php echo ($oldData['vehicle_type'] ?? $appointment['vehicle_type'] ?? '') === 'motorcycle' ? 'selected' : ''; ?>>Motorcycle</option>
                                </select>
                            </div>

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
                                    value="<?php echo htmlspecialchars($oldData['plate_number'] ?? $appointment['plate_number'] ?? ''); ?>"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                    placeholder="ABC-123"
                                >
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
                                            <?php echo ($oldData['service_package_id'] ?? $appointment['service_package_id'] ?? '') == $package['id'] ? 'selected' : ''; ?>
                                        >
                                            <?php echo htmlspecialchars($package['name']); ?> - <?php echo formatCurrency($package['price']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Preferred Date -->
                            <div>
                                <label for="preferred_date" class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-calendar mr-1"></i>Preferred Date *
                                </label>
                                <input
                                    type="date"
                                    id="preferred_date"
                                    name="preferred_date"
                                    required
                                    min="<?php echo date('Y-m-d'); ?>"
                                    value="<?php echo htmlspecialchars($oldData['preferred_date'] ?? $appointment['preferred_date'] ?? ''); ?>"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                >
                            </div>

                            <!-- Preferred Time -->
                            <div>
                                <label for="preferred_time" class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-clock mr-1"></i>Preferred Time *
                                </label>
                                <input
                                    type="time"
                                    id="preferred_time"
                                    name="preferred_time"
                                    required
                                    value="<?php echo htmlspecialchars($oldData['preferred_time'] ?? $appointment['preferred_time'] ?? ''); ?>"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                >
                            </div>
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
                            ><?php echo htmlspecialchars($oldData['notes'] ?? $appointment['notes'] ?? ''); ?></textarea>
                        </div>

                        <!-- Submit Button -->
                        <div class="mt-6 flex justify-end space-x-3">
                            <a href="appointments.php" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                                Cancel
                            </a>
                            <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fas fa-save mr-2"></i><?php echo $appointment ? 'Update' : 'Create'; ?> Appointment
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
