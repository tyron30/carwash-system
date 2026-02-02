<?php
// Loyalty Members List View
$members = $members ?? [];
$totalCount = $totalCount ?? 0;
$totalPages = $totalPages ?? 1;
$currentPage = $currentPage ?? 1;
$filters = $filters ?? [];
$stats = $stats ?? [];
?>
<!DOCTYPE html>
<html lang="en" x-data="loyaltyApp()">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loyalty Program - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // Define loyaltyApp function before Alpine loads
        function loyaltyApp() {
            return {
                showAddPointsModal: false,
                showRedeemPointsModal: false,
                showHistoryModal: false,
                currentMemberId: null,
                pointsForm: {
                    points: '',
                    description: '',
                    type: ''
                },
                historyHtml: '',

                init() {
                    // Initialize any required setup
                },

                addPoints(memberId, memberName) {
                    this.currentMemberId = memberId;
                    this.pointsForm = { points: '', description: '', type: '' };
                    this.showAddPointsModal = true;
                },

                redeemPoints(memberId, memberName) {
                    this.currentMemberId = memberId;
                    this.pointsForm = { points: '', description: '', type: '' };
                    this.showRedeemPointsModal = true;
                },

                viewHistory(memberId, memberName) {
                    this.currentMemberId = memberId;
                    this.showHistoryModal = true;

                    // Load history
                    fetch(`loyalty.php?ajax=get_history&member_id=${memberId}`)
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                this.historyHtml = data.history.map(item => `
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-2 text-sm text-gray-900">${new Date(item.created_at).toLocaleDateString()}</td>
                                        <td class="px-4 py-2 text-sm">
                                            <span class="inline-flex px-2 py-1 text-xs rounded-full ${item.type === 'earned' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}">
                                                ${item.type}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2 text-sm font-medium ${item.type === 'earned' ? 'text-green-600' : 'text-red-600'}">
                                            ${item.type === 'earned' ? '+' : '-'}${item.points}
                                        </td>
                                        <td class="px-4 py-2 text-sm text-gray-600">${item.description}</td>
                                    </tr>
                                `).join('');
                            }
                        });
                },

                submitAddPoints() {
                    const formData = new FormData();
                    formData.append('member_id', this.currentMemberId);
                    formData.append('points', this.pointsForm.points);
                    formData.append('description', this.pointsForm.description);

                    fetch('loyalty.php?ajax=add_points', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            this.showAddPointsModal = false;
                            Swal.fire({
                                icon: 'success',
                                title: 'Points Added',
                                text: 'Points have been added successfully',
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message || 'Failed to add points'
                            });
                        }
                    });
                },

                submitRedeemPoints() {
                    const formData = new FormData();
                    formData.append('member_id', this.currentMemberId);
                    formData.append('points', this.pointsForm.points);
                    formData.append('type', this.pointsForm.type);
                    formData.append('description', this.pointsForm.description);

                    fetch('loyalty.php?ajax=redeem_points', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            this.showRedeemPointsModal = false;
                            Swal.fire({
                                icon: 'success',
                                title: 'Points Redeemed',
                                text: 'Points have been redeemed successfully',
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: data.message || 'Failed to redeem points'
                            });
                        }
                    });
                }
            };
        }
    </script>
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
                    <h1 class="text-2xl font-bold text-gray-900">Loyalty Program</h1>
                    <div class="flex space-x-2">
                        <a href="loyalty.php?action=add" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                            <i class="fas fa-plus mr-2"></i>Add Member
                        </a>
                    </div>
                </div>
            </header>

            <!-- Content -->
            <main class="flex-1 overflow-y-auto p-6">
                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                    <div class="bg-white rounded-lg shadow-sm border p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Members</p>
                                <p class="text-3xl font-bold text-gray-900"><?php echo $stats['total_members'] ?? 0; ?></p>
                            </div>
                            <div class="p-3 bg-blue-100 rounded-full">
                                <i class="fas fa-users text-blue-600 text-xl"></i>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg shadow-sm border p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Points Issued</p>
                                <p class="text-3xl font-bold text-gray-900"><?php echo number_format($stats['total_points_issued'] ?? 0); ?></p>
                            </div>
                            <div class="p-3 bg-green-100 rounded-full">
                                <i class="fas fa-coins text-green-600 text-xl"></i>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg shadow-sm border p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Points Redeemed</p>
                                <p class="text-3xl font-bold text-gray-900"><?php echo number_format($stats['total_points_redeemed'] ?? 0); ?></p>
                            </div>
                            <div class="p-3 bg-purple-100 rounded-full">
                                <i class="fas fa-gift text-purple-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="bg-white rounded-lg shadow-sm border p-6 mb-6">
                    <form method="GET" action="loyalty.php" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                            <input
                                type="text"
                                name="search"
                                value="<?php echo htmlspecialchars($filters['search'] ?? ''); ?>"
                                placeholder="Name, phone, email..."
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                            >
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Rank</label>
                            <select name="rank" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                <option value="">All Ranks</option>
                                <option value="Bronze" <?php echo ($filters['rank'] ?? '') === 'Bronze' ? 'selected' : ''; ?>>Bronze</option>
                                <option value="Silver" <?php echo ($filters['rank'] ?? '') === 'Silver' ? 'selected' : ''; ?>>Silver</option>
                                <option value="Gold" <?php echo ($filters['rank'] ?? '') === 'Gold' ? 'selected' : ''; ?>>Gold</option>
                                <option value="Platinum" <?php echo ($filters['rank'] ?? '') === 'Platinum' ? 'selected' : ''; ?>>Platinum</option>
                            </select>
                        </div>

                        <div class="flex items-end">
                            <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fas fa-search mr-2"></i>Search
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Members Table -->
                <div class="bg-white rounded-lg shadow-sm border overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full table-hover">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Member</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contact</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Points</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rank</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Joined</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (empty($members)): ?>
                                    <tr>
                                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                            <i class="fas fa-users text-4xl mb-4 text-gray-300"></i>
                                            <p>No loyalty members found</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($members as $member): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($member['name']); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900"><?php echo htmlspecialchars($member['phone']); ?></div>
                                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($member['email']); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900"><?php echo number_format($member['total_points']); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full <?php echo getLoyaltyRankBadge($member['rank']); ?>">
                                                    <?php echo htmlspecialchars($member['rank']); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?php echo formatDate($member['created_at'], 'M d, Y'); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <div class="flex items-center space-x-2">
                                                    <button onclick="addPoints(<?php echo $member['id']; ?>, '<?php echo htmlspecialchars($member['name']); ?>')" class="text-green-600 hover:text-green-900">
                                                        <i class="fas fa-plus-circle"></i>
                                                    </button>
                                                    <button onclick="redeemPoints(<?php echo $member['id']; ?>, '<?php echo htmlspecialchars($member['name']); ?>')" class="text-blue-600 hover:text-blue-900">
                                                        <i class="fas fa-gift"></i>
                                                    </button>
                                                    <button onclick="viewHistory(<?php echo $member['id']; ?>, '<?php echo htmlspecialchars($member['name']); ?>')" class="text-purple-600 hover:text-purple-900">
                                                        <i class="fas fa-history"></i>
                                                    </button>
                                                    <a href="loyalty.php?action=edit&id=<?php echo $member['id']; ?>" class="text-blue-600 hover:text-blue-900">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <button onclick="deleteMember(<?php echo $member['id']; ?>, '<?php echo htmlspecialchars($member['name']); ?>')" class="text-red-600 hover:text-red-900">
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

    <!-- Add Points Modal -->
    <div x-show="showAddPointsModal" x-cloak class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50" @click="showAddPointsModal = false">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white" @click.stop>
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-medium text-gray-900">Add Points</h3>
                <button @click="showAddPointsModal = false" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form @submit.prevent="submitAddPoints()">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Points</label>
                    <input type="number" x-model="pointsForm.points" min="1" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <input type="text" x-model="pointsForm.description" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" @click="showAddPointsModal = false" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Add Points</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Redeem Points Modal -->
    <div x-show="showRedeemPointsModal" x-cloak class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50" @click="showRedeemPointsModal = false">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white" @click.stop>
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-medium text-gray-900">Redeem Points</h3>
                <button @click="showRedeemPointsModal = false" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form @submit.prevent="submitRedeemPoints()">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Points</label>
                    <input type="number" x-model="pointsForm.points" min="1" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Type</label>
                    <select x-model="pointsForm.type" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select Type</option>
                        <option value="discount">Discount</option>
                        <option value="free_service">Free Service</option>
                        <option value="gift">Gift</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <input type="text" x-model="pointsForm.description" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" @click="showRedeemPointsModal = false" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Redeem Points</button>
                </div>
            </form>
        </div>
    </div>

    <!-- History Modal -->
    <div x-show="showHistoryModal" x-cloak class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50" @click="showHistoryModal = false">
        <div class="relative top-20 mx-auto p-5 border w-11/12 max-w-4xl shadow-lg rounded-md bg-white" @click.stop>
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-medium text-gray-900">Points History</h3>
                <button @click="showHistoryModal = false" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="max-h-96 overflow-y-auto">
                <table class="w-full table-hover">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Points</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                        </tr>
                    </thead>
                    <tbody x-html="historyHtml"></tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // Define loyaltyApp function first
        function loyaltyApp() {
            return {
                showAddPointsModal: false,
                showRedeemPointsModal: false,
                showHistoryModal: false,
                currentMemberId: null,
                pointsForm: {
                    points: '',
                    description: '',
                    type: ''
                },
                historyHtml: '',

                init() {
                    // Initialize any required setup
                },

                addPoints(memberId, memberName) {
                    this.currentMemberId = memberId;
                    this.pointsForm = { points: '', description: '', type: '' };
                    this.showAddPointsModal = true;
                },

                redeemPoints(memberId, memberName) {
                    this.currentMemberId = memberId;
                    this.pointsForm = { points: '', description: '', type: '' };
                    this.showRedeemPointsModal = true;
                },

                viewHistory(memberId, memberName) {
                    this.currentMemberId = memberId;
                    this.showHistoryModal = true;

                    // Load history
                    fetch(`loyalty.php?ajax=get_history&member_id=${memberId}`)
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                this.historyHtml = data.history.map(item => `
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-2 text-sm text-gray-900">${new Date(item.created_at).toLocaleDateString()}</td>
                                        <td class="px-4 py-2 text-sm">
                                            <span class="inline-flex px-2 py-1 text-xs rounded-full ${item.type === 'earned' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}">
                                                ${item.type}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2 text-sm font-medium ${item.type === 'earned' ? 'text-green-600' : 'text-red-600'}">
                                            ${item.type === 'earned' ? '+' : '-'}${item.points}
                                        </td>
                                        <td class="px-4 py-2 text-sm text-gray-600">${item.description}</td>
                                    </tr>
                                `).join('');
                            }
                        });
                },

                submitAddPoints() {
                    const formData = new FormData();
                    formData.append('member_id', this.currentMemberId);
                    formData.append('points', this.pointsForm.points);
                    formData.append('description', this.pointsForm.description);

                    fetch('loyalty.php?ajax=add_points', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            this.showAddPointsModal = false;
                            Swal.fire({
                                icon: 'success',
                                title: 'Points Added',
                                text: 'Points have been added successfully',
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message || 'Failed to add points'
                            });
                        }
                    });
                },

                submitRedeemPoints() {
                    const formData = new FormData();
                    formData.append('member_id', this.currentMemberId);
                    formData.append('points', this.pointsForm.points);
                    formData.append('type', this.pointsForm.type);
                    formData.append('description', this.pointsForm.description);

                    fetch('loyalty.php?ajax=redeem_points', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            this.showRedeemPointsModal = false;
                            Swal.fire({
                                icon: 'success',
                                title: 'Points Redeemed',
                                text: 'Points have been redeemed successfully',
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: data.message || 'Failed to redeem points'
                            });
                        }
                    });
                }
            };
        }

        // Global helper functions
        function addPoints(memberId, memberName) {
            // Access Alpine instance through DOM
            const element = document.querySelector('[x-data]');
            if (element && element._x_dataStack) {
                const component = element._x_dataStack[element._x_dataStack.length - 1];
                if (component && component.addPoints) {
                    component.addPoints(memberId, memberName);
                }
            }
        }

        function redeemPoints(memberId, memberName) {
            // Access Alpine instance through DOM
            const element = document.querySelector('[x-data]');
            if (element && element._x_dataStack) {
                const component = element._x_dataStack[element._x_dataStack.length - 1];
                if (component && component.redeemPoints) {
                    component.redeemPoints(memberId, memberName);
                }
            }
        }

        function viewHistory(memberId, memberName) {
            // Access Alpine instance through DOM
            const element = document.querySelector('[x-data]');
            if (element && element._x_dataStack) {
                const component = element._x_dataStack[element._x_dataStack.length - 1];
                if (component && component.viewHistory) {
                    component.viewHistory(memberId, memberName);
                }
            }
        }

        function deleteMember(id, name) {
            Swal.fire({
                title: 'Delete Member?',
                text: `Delete loyalty member "${name}"? This action cannot be undone.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('loyalty.php?ajax=delete_member', {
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
                                text: 'Member has been deleted',
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message || 'Failed to delete member'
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
