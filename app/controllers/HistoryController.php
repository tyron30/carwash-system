<?php
/**
 * History Controller
 * Handles history and reporting operations
 */
class HistoryController {
    private $activityLogModel;
    private $vehicleModel;

    public function __construct() {
        $this->activityLogModel = new ActivityLog();
        $this->vehicleModel = new Vehicle();
    }

    /**
     * Show history page
     */
    public function index() {
        requireLogin();

        $page = (int) ($_GET['page'] ?? 1);
        $search = sanitize($_GET['search'] ?? '');
        $type = sanitize($_GET['type'] ?? '');
        $dateFrom = sanitize($_GET['date_from'] ?? '');
        $dateTo = sanitize($_GET['date_to'] ?? '');

        $filters = [];
        if (!empty($search)) $filters['search'] = $search;
        if (!empty($type)) $filters['type'] = $type;
        if (!empty($dateFrom)) $filters['date_from'] = $dateFrom;
        if (!empty($dateTo)) $filters['date_to'] = $dateTo;

        // Set variables in global scope for the view
        global $history, $totalCount, $totalPages, $currentPage, $filters, $stats;

        $history = $this->activityLogModel->getAll($page, ITEMS_PER_PAGE, $filters);
        $totalCount = $this->activityLogModel->getTotalCount($filters);
        $totalPages = ceil($totalCount / ITEMS_PER_PAGE);
        $currentPage = $page;
        $stats = $this->getHistoryStats();

        include 'app/views/history.php';
    }

    /**
     * Export CSV
     */
    public function exportCSV() {
        requireLogin();

        $search = sanitize($_GET['search'] ?? '');
        $status = sanitize($_GET['status'] ?? '');
        $vehicleType = sanitize($_GET['vehicle_type'] ?? '');
        $dateFrom = sanitize($_GET['date_from'] ?? '');
        $dateTo = sanitize($_GET['date_to'] ?? '');

        $filters = [];
        if (!empty($search)) $filters['search'] = $search;
        if (!empty($status)) $filters['status'] = $status;
        if (!empty($vehicleType)) $filters['vehicle_type'] = $vehicleType;
        if (!empty($dateFrom)) $filters['date_from'] = $dateFrom;
        if (!empty($dateTo)) $filters['date_to'] = $dateTo;

        // Get all vehicles without pagination
        $vehicles = $this->vehicleModel->getAll(1, 10000, $filters);

        // Set headers for CSV download
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="vehicle_history_' . date('Y-m-d') . '.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');

        // Open output stream
        $output = fopen('php://output', 'w');

        // Write CSV headers
        fputcsv($output, [
            'Plate Number',
            'Owner Name',
            'Email',
            'Contact Number',
            'Vehicle Type',
            'Service Package',
            'Price',
            'Status',
            'Employee Assigned',
            'Estimated Completion',
            'Created Date',
            'Updated Date'
        ]);

        // Write data rows
        foreach ($vehicles as $vehicle) {
            fputcsv($output, [
                $vehicle['plate_number'],
                $vehicle['owner_name'],
                $vehicle['email'] ?? '',
                $vehicle['contact_number'] ?? '',
                ucfirst($vehicle['vehicle_type']),
                $vehicle['service_package_name'] ?? 'N/A',
                $vehicle['price'],
                ucfirst(str_replace('_', ' ', $vehicle['status'])),
                $vehicle['employee_assigned'] ?? '',
                $vehicle['estimated_completion'] ?? '',
                $vehicle['created_at'],
                $vehicle['updated_at']
            ]);
        }

        fclose($output);
        exit;
    }

    /**
     * Get history statistics
     */
    private function getHistoryStats() {
        $db = Database::getInstance();

        // Get activity log statistics
        $sql = "SELECT
                    COUNT(*) as total_activities,
                    COUNT(DISTINCT admin_id) as active_users,
                    COUNT(CASE WHEN action LIKE '%vehicle%' THEN 1 END) as vehicle_activities,
                    COUNT(CASE WHEN action LIKE '%login%' THEN 1 END) as login_activities
                FROM activity_logs
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";

        $activityStats = $db->fetch($sql);

        // Get vehicle statistics
        $vehicleStats = $db->fetch("SELECT
                    COUNT(*) as total_vehicles,
                    COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed,
                    COUNT(CASE WHEN status = 'dispatched' THEN 1 END) as dispatched,
                    SUM(price) as total_revenue,
                    AVG(price) as avg_price
                FROM vehicles");

        return [
            'total_activities' => (int) $activityStats['total_activities'],
            'active_users' => (int) $activityStats['active_users'],
            'vehicle_activities' => (int) $activityStats['vehicle_activities'],
            'total_vehicles' => (int) $vehicleStats['total_vehicles'],
            'completed' => (int) $vehicleStats['completed'],
            'dispatched' => (int) $vehicleStats['dispatched'],
            'total_revenue' => (float) $vehicleStats['total_revenue'],
            'avg_price' => (float) $vehicleStats['avg_price']
        ];
    }

    /**
     * Generate daily sales report
     */
    public function dailyReport() {
        requireLogin();

        $date = sanitize($_GET['date'] ?? date('Y-m-d'));
        $db = Database::getInstance();

        // Get vehicles for the date
        $sql = "SELECT v.*, sp.name as service_package_name
                FROM vehicles v
                LEFT JOIN service_packages sp ON v.service_package_id = sp.id
                WHERE DATE(v.created_at) = ?
                ORDER BY v.created_at ASC";

        $vehicles = $db->fetchAll($sql, [$date]);

        // Calculate totals
        $totalVehicles = count($vehicles);
        $totalRevenue = array_sum(array_column($vehicles, 'price'));
        $cars = count(array_filter($vehicles, fn($v) => $v['vehicle_type'] === 'car'));
        $motorcycles = count(array_filter($vehicles, fn($v) => $v['vehicle_type'] === 'motorcycle'));

        include 'app/views/daily_report.php';
    }

    /**
     * Generate printable receipt
     */
    public function printReceipt() {
        requireLogin();

        $vehicleId = (int) ($_GET['vehicle_id'] ?? 0);
        if ($vehicleId <= 0) {
            die('Invalid vehicle ID');
        }

        $vehicle = $this->vehicleModel->getById($vehicleId);
        if (!$vehicle) {
            die('Vehicle not found');
        }

        // Print receipt
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Receipt - <?php echo htmlspecialchars($vehicle['plate_number']); ?></title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                .receipt { max-width: 400px; margin: 0 auto; border: 1px solid #000; padding: 20px; }
                .header { text-align: center; border-bottom: 1px solid #000; padding-bottom: 10px; margin-bottom: 20px; }
                .details { margin-bottom: 20px; }
                .total { border-top: 1px solid #000; padding-top: 10px; font-weight: bold; }
                @media print { body { margin: 0; } }
            </style>
        </head>
        <body onload="window.print()">
            <div class="receipt">
                <div class="header">
                    <h1><?php echo APP_NAME; ?></h1>
                    <p>Vehicle Wash Receipt</p>
                </div>

                <div class="details">
                    <p><strong>Receipt #:</strong> <?php echo str_pad($vehicle['id'], 6, '0', STR_PAD_LEFT); ?></p>
                    <p><strong>Date:</strong> <?php echo formatDate($vehicle['created_at'], 'M d, Y h:i A'); ?></p>
                    <p><strong>Plate Number:</strong> <?php echo htmlspecialchars($vehicle['plate_number']); ?></p>
                    <p><strong>Owner:</strong> <?php echo htmlspecialchars($vehicle['owner_name']); ?></p>
                    <p><strong>Vehicle Type:</strong> <?php echo ucfirst($vehicle['vehicle_type']); ?></p>
                    <p><strong>Service:</strong> <?php echo htmlspecialchars($vehicle['service_package_name'] ?? 'N/A'); ?></p>
                    <?php if (!empty($vehicle['employee_assigned'])): ?>
                        <p><strong>Employee:</strong> <?php echo htmlspecialchars($vehicle['employee_assigned']); ?></p>
                    <?php endif; ?>
                </div>

                <div class="total">
                    <p><strong>Total Amount: <?php echo formatCurrency($vehicle['price']); ?></strong></p>
                </div>

                <div style="text-align: center; margin-top: 20px; font-size: 12px;">
                    <p>Thank you for choosing our service!</p>
                    <p>Scan QR code to track your vehicle status</p>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
}
?>
