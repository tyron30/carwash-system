<?php
require_once 'config.php';
requireLogin();

// Get dashboard statistics
$dashboardController = new DashboardController();
$stats = $dashboardController->getStats();
$recentVehicles = $dashboardController->getRecentVehicles();
$todayAppointments = $dashboardController->getTodayAppointments();
$monthlyIncome = $dashboardController->getMonthlyIncome();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="public/assets/css/main.css">
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        [x-cloak] { display: none !important; }
        .glass {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .counter {
            transition: all 0.3s ease;
        }
        .card-hover {
            transition: all 0.3s ease;
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }
    </style>
</head>
<body class="bg-gray-50" x-data="dashboard()" x-init="init()">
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
        <div class="flex-1 p-8 overflow-auto">
            <div class="max-w-7xl mx-auto">
                <!-- Header -->
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-900 mb-2">
                        <i class="fas fa-tachometer-alt mr-3 text-blue-600"></i>Dashboard
                    </h1>
                    <p class="text-gray-600">Welcome back! Here's what's happening today.</p>
                    <div class="mt-2 text-sm text-gray-500">
                        <i class="fas fa-clock mr-1"></i>Last updated: <span x-text="lastUpdate"></span>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <!-- Today's Vehicles -->
                    <div class="bg-white rounded-lg shadow-sm border p-6 card-hover">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Today's Vehicles</p>
                                <p class="text-3xl font-bold text-gray-900 counter" x-text="stats.today_vehicles">0</p>
                            </div>
                            <div class="p-3 bg-blue-100 rounded-full">
                                <i class="fas fa-car text-blue-600 text-xl"></i>
                            </div>
                        </div>
                        <div class="mt-4">
                            <div class="flex items-center text-sm">
                                <i class="fas fa-arrow-up text-green-500 mr-1"></i>
                                <span class="text-green-500">+12%</span>
                                <span class="text-gray-500 ml-1">from yesterday</span>
                            </div>
                        </div>
                    </div>

                    <!-- In Progress -->
                    <div class="bg-white rounded-lg shadow-sm border p-6 card-hover">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">In Progress</p>
                                <p class="text-3xl font-bold text-gray-900 counter" x-text="stats.in_progress">0</p>
                            </div>
                            <div class="p-3 bg-yellow-100 rounded-full">
                                <i class="fas fa-cog text-yellow-600 text-xl"></i>
                            </div>
                        </div>
                        <div class="mt-4">
                            <div class="flex items-center text-sm">
                                <i class="fas fa-clock text-yellow-500 mr-1"></i>
                                <span class="text-yellow-500">Active</span>
                            </div>
                        </div>
                    </div>

                    <!-- Completed Today -->
                    <div class="bg-white rounded-lg shadow-sm border p-6 card-hover">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Completed Today</p>
                                <p class="text-3xl font-bold text-gray-900 counter" x-text="stats.completed_today">0</p>
                            </div>
                            <div class="p-3 bg-green-100 rounded-full">
                                <i class="fas fa-check-circle text-green-600 text-xl"></i>
                            </div>
                        </div>
                        <div class="mt-4">
                            <div class="flex items-center text-sm">
                                <i class="fas fa-check text-green-500 mr-1"></i>
                                <span class="text-green-500">Ready</span>
                            </div>
                        </div>
                    </div>

                    <!-- Today's Revenue -->
                    <div class="bg-white rounded-lg shadow-sm border p-6 card-hover">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Today's Revenue</p>
                                <p class="text-3xl font-bold text-gray-900 counter" x-text="'₱' + stats.today_revenue">0</p>
                            </div>
                            <div class="p-3 bg-purple-100 rounded-full">
                                <i class="fas fa-dollar-sign text-purple-600 text-xl"></i>
                            </div>
                        </div>
                        <div class="mt-4">
                            <div class="flex items-center text-sm">
                                <i class="fas fa-arrow-up text-green-500 mr-1"></i>
                                <span class="text-green-500">+8%</span>
                                <span class="text-gray-500 ml-1">from yesterday</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts and Recent Activity -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                    <!-- Monthly Income Chart -->
                    <div class="bg-white rounded-lg shadow-sm border p-6 h-full">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">
                            <i class="fas fa-chart-line mr-2 text-blue-600"></i>Monthly Income
                        </h3>
                        <div class="relative w-full h-full" style="min-height: 350px;">
                            <canvas id="incomeChart"></canvas>
                        </div>
                    </div>

                    <!-- Status Distribution -->
                    <div class="bg-white rounded-lg shadow-sm border p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">
                            <i class="fas fa-chart-pie mr-2 text-green-600"></i>Status Distribution
                        </h3>
                        <canvas id="statusChart" width="400" height="200"></canvas>
                    </div>
                </div>

                <!-- Recent Vehicles and Appointments -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <!-- Recent Vehicles -->
                    <div class="bg-white rounded-lg shadow-sm border">
                        <div class="p-6 border-b">
                            <h3 class="text-lg font-semibold text-gray-900">
                                <i class="fas fa-car mr-2 text-blue-600"></i>Recent Vehicles
                            </h3>
                        </div>
                        <div class="p-6">
                            <div x-show="recentVehicles.length === 0" class="text-center text-gray-500 py-8">
                                <i class="fas fa-car text-4xl mb-4 text-gray-300"></i>
                                <p>No recent vehicles</p>
                            </div>
                            <div x-show="recentVehicles.length > 0" class="space-y-4">
                                <template x-for="vehicle in recentVehicles" :key="vehicle.id">
                                    <div class="flex items-center justify-between p-4 border rounded-lg hover:bg-gray-50 transition-colors">
                                        <div class="flex items-center space-x-4">
                                            <div class="p-2 bg-blue-100 rounded-full">
                                                <i class="fas fa-car text-blue-600"></i>
                                            </div>
                                            <div>
                                                <p class="font-medium text-gray-900" x-text="vehicle.plate_number"></p>
                                                <p class="text-sm text-gray-600" x-text="vehicle.owner_name"></p>
                                                <span class="inline-block px-2 py-1 text-xs rounded-full mt-1"
                                                      :class="getStatusBadgeClass(vehicle.status)"
                                                      x-text="vehicle.status.replace('_', ' ').toUpperCase()"></span>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <p class="font-medium text-gray-900" x-text="'₱' + vehicle.price"></p>
                                            <p class="text-sm text-gray-500" x-text="formatTime(vehicle.created_at)"></p>
                                        </div>
                                    </div>
                                </template>
                            </div>
                            <div class="mt-4">
                                <a href="vehicles.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                    View all vehicles <i class="fas fa-arrow-right ml-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Today's Appointments -->
                    <div class="bg-white rounded-lg shadow-sm border">
                        <div class="p-6 border-b">
                            <h3 class="text-lg font-semibold text-gray-900">
                                <i class="fas fa-calendar-alt mr-2 text-green-600"></i>Today's Appointments
                            </h3>
                        </div>
                        <div class="p-6">
                            <div x-show="todayAppointments.length === 0" class="text-center text-gray-500 py-8">
                                <i class="fas fa-calendar text-4xl mb-4 text-gray-300"></i>
                                <p>No appointments today</p>
                            </div>
                            <div x-show="todayAppointments.length > 0" class="space-y-4">
                                <template x-for="appointment in todayAppointments" :key="appointment.id">
                                    <div class="flex items-center justify-between p-4 border rounded-lg hover:bg-gray-50 transition-colors">
                                        <div class="flex items-center space-x-4">
                                            <div class="p-2 bg-green-100 rounded-full">
                                                <i class="fas fa-user text-green-600"></i>
                                            </div>
                                            <div>
                                                <p class="font-medium text-gray-900" x-text="appointment.customer_name"></p>
                                                <p class="text-sm text-gray-600" x-text="appointment.plate_number"></p>
                                                <span class="inline-block px-2 py-1 text-xs rounded-full mt-1"
                                                      :class="getAppointmentStatusClass(appointment.status)"
                                                      x-text="appointment.status.toUpperCase()"></span>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-sm text-gray-900" x-text="formatTime(appointment.preferred_time)"></p>
                                            <p class="text-sm text-gray-500" x-text="appointment.vehicle_type"></p>
                                        </div>
                                    </div>
                                </template>
                            </div>
                            <div class="mt-4">
                                <a href="appointments.php" class="text-green-600 hover:text-green-800 text-sm font-medium">
                                    View all appointments <i class="fas fa-arrow-right ml-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="mt-8 bg-white rounded-lg shadow-sm border p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">
                        <i class="fas fa-bolt mr-2 text-yellow-600"></i>Quick Actions
                    </h3>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <a href="vehicles.php?action=add" class="flex flex-col items-center p-4 border-2 border-dashed border-gray-300 rounded-lg hover:border-blue-500 hover:bg-blue-50 transition-colors">
                            <i class="fas fa-plus-circle text-2xl text-blue-500 mb-2"></i>
                            <span class="text-sm font-medium text-gray-700">Add Vehicle</span>
                        </a>
                        <a href="appointments.php?action=add" class="flex flex-col items-center p-4 border-2 border-dashed border-gray-300 rounded-lg hover:border-green-500 hover:bg-green-50 transition-colors">
                            <i class="fas fa-calendar-plus text-2xl text-green-500 mb-2"></i>
                            <span class="text-sm font-medium text-gray-700">New Appointment</span>
                        </a>
                        <a href="qr.php" class="flex flex-col items-center p-4 border-2 border-dashed border-gray-300 rounded-lg hover:border-purple-500 hover:bg-purple-50 transition-colors">
                            <i class="fas fa-qrcode text-2xl text-purple-500 mb-2"></i>
                            <span class="text-sm font-medium text-gray-700">Scan QR</span>
                        </a>
                        <a href="history.php" class="flex flex-col items-center p-4 border-2 border-dashed border-gray-300 rounded-lg hover:border-orange-500 hover:bg-orange-50 transition-colors">
                            <i class="fas fa-chart-bar text-2xl text-orange-500 mb-2"></i>
                            <span class="text-sm font-medium text-gray-700">View Reports</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function dashboard() {
            return {
                stats: <?php echo json_encode($stats); ?>,
                recentVehicles: <?php echo json_encode($recentVehicles); ?>,
                todayAppointments: <?php echo json_encode($todayAppointments); ?>,
                monthlyIncome: <?php echo json_encode($monthlyIncome); ?>,
                lastUpdate: new Date().toLocaleTimeString(),
                incomeChart: null,
                statusChart: null,

                init() {
                    this.initCharts();
                    this.startRealTimeUpdates();
                },

                initCharts() {
                    // Wait for DOM to be ready and Alpine.js to initialize
                    this.$nextTick(() => {
                        setTimeout(() => {
                            try {
                                // Destroy existing charts if they exist
                                if (this.incomeChart) {
                                    this.incomeChart.destroy();
                                }
                                if (this.statusChart) {
                                    this.statusChart.destroy();
                                }

                                // Check if canvas elements exist and are attached to DOM
                                const incomeCanvas = document.getElementById('incomeChart');
                                const statusCanvas = document.getElementById('statusChart');

                                if (!incomeCanvas || !statusCanvas) {
                                    console.warn('Chart canvas elements not found');
                                    return;
                                }

                                // Ensure canvas has dimensions
                                statusCanvas.width = 400;
                                statusCanvas.height = 200;

                                // Income Chart
                                try {
                                    const incomeCtx = incomeCanvas.getContext('2d');
                                    if (incomeCtx && incomeCanvas.parentNode) {
                                        this.incomeChart = new Chart(incomeCtx, {
                                            type: 'line',
                                            data: {
                                                labels: this.monthlyIncome.labels || [],
                                                datasets: [{
                                                    label: 'Monthly Income',
                                                    data: this.monthlyIncome.data || [],
                                                    borderColor: 'rgb(59, 130, 246)',
                                                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                                                    tension: 0.4,
                                                    fill: true
                                                }]
                                            },
                                            options: {
                                                responsive: false,
                                                maintainAspectRatio: false,
                                                plugins: {
                                                    legend: {
                                                        display: false
                                                    }
                                                },
                                                scales: {
                                                    y: {
                                                        beginAtZero: true,
                                                        ticks: {
                                                            callback: function(value) {
                                                                return '\u20B1' + value;
                                                            }
                                                        }
                                                    },
                                                    x: {
                                                        ticks: {
                                                            maxTicksLimit: 6
                                                        }
                                                    }
                                                }
                                            }
                                        });
                                    } else {
                                        console.error('Could not get 2d context for income chart or canvas not attached to DOM');
                                    }
                                } catch (chartError) {
                                    console.error('Error creating income chart:', chartError);
                                }

                                // Status Chart
                                try {
                                    const statusCtx = statusCanvas.getContext('2d');
                                    if (statusCtx && statusCanvas.parentNode) {
                                        this.statusChart = new Chart(statusCtx, {
                                            type: 'doughnut',
                                            data: {
                                                labels: ['Initialized', 'In Progress', 'On Hold', 'Completed', 'Dispatched'],
                                                datasets: [{
                                                    data: [
                                                        this.stats.initialized || 0,
                                                        this.stats.in_progress || 0,
                                                        this.stats.on_hold || 0,
                                                        this.stats.completed || 0,
                                                        this.stats.dispatched || 0
                                                    ],
                                                    backgroundColor: [
                                                        'rgb(156, 163, 175)',
                                                        'rgb(245, 158, 11)',
                                                        'rgb(249, 115, 22)',
                                                        'rgb(34, 197, 94)',
                                                        'rgb(147, 51, 234)'
                                                    ]
                                                }]
                                            },
                                            options: {
                                                responsive: true,
                                                maintainAspectRatio: false,
                                                plugins: {
                                                    legend: {
                                                        position: 'bottom',
                                                        display: true
                                                    }
                                                }
                                            }
                                        });
                                    } else {
                                        console.error('Could not get 2d context for status chart or canvas not attached to DOM');
                                    }
                                } catch (chartError) {
                                    console.error('Error creating status chart:', chartError);
                                }
                            } catch (error) {
                                console.error('Error initializing charts:', error);
                            }
                        }, 500);
                    });
                },

                startRealTimeUpdates() {
                    setInterval(() => {
                        this.updateStats();
                    }, 30000); // Update every 30 seconds
                },

                async updateStats() {
                    try {
                        const response = await fetch('ajax/dashboard.php');
                        const data = await response.json();

                        if (data.success) {
                            this.stats = data.stats;
                            this.recentVehicles = data.recentVehicles;
                            this.todayAppointments = data.todayAppointments;
                            this.monthlyIncome = data.monthlyIncome;
                            this.lastUpdate = new Date().toLocaleTimeString();

                            // Update charts
                            this.updateCharts();
                        }
                    } catch (error) {
                        console.error('Failed to update stats:', error);
                    }
                },

                updateCharts() {
                    try {
                        // Update income chart
                        if (this.incomeChart && this.incomeChart.data &&
                            this.incomeChart.data.datasets && this.incomeChart.data.datasets[0]) {
                            this.incomeChart.data.labels = this.monthlyIncome.labels || [];
                            this.incomeChart.data.datasets[0].data = this.monthlyIncome.data || [];
                            this.incomeChart.update();
                        } else {
                            console.warn('Income chart not properly initialized, skipping update');
                        }

                        // Check if status chart exists and is properly initialized
                        if (this.statusChart && this.statusChart.data &&
                            this.statusChart.data.datasets && this.statusChart.data.datasets[0]) {
                            // Update status chart data
                            this.statusChart.data.datasets[0].data = [
                                this.stats.initialized || 0,
                                this.stats.in_progress || 0,
                                this.stats.on_hold || 0,
                                this.stats.completed || 0,
                                this.stats.dispatched || 0
                            ];
                            this.statusChart.update();
                        } else {
                            console.warn('Status chart not properly initialized, skipping update');
                        }
                    } catch (error) {
                        console.error('Error updating charts:', error);
                    }
                },

                getStatusBadgeClass(status) {
                    const classes = {
                        'initialized': 'bg-gray-100 text-gray-800',
                        'in_progress': 'bg-yellow-100 text-yellow-800',
                        'on_hold': 'bg-orange-100 text-orange-800',
                        'completed': 'bg-green-100 text-green-800',
                        'dispatched': 'bg-purple-100 text-purple-800'
                    };
                    return classes[status] || 'bg-gray-100 text-gray-800';
                },

                getAppointmentStatusClass(status) {
                    const classes = {
                        'pending': 'bg-gray-100 text-gray-800',
                        'approved': 'bg-green-100 text-green-800',
                        'rejected': 'bg-red-100 text-red-800',
                        'completed': 'bg-blue-100 text-blue-800'
                    };
                    return classes[status] || 'bg-gray-100 text-gray-800';
                },

                formatTime(timeString) {
                    const date = new Date(timeString);
                    return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                }
            };
        }
    </script>
</body>
</html>
