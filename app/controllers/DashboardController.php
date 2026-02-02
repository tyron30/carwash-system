<?php
/**
 * Dashboard Controller
 * Handles dashboard related operations
 */
class DashboardController {
    private $vehicleModel;
    private $appointmentModel;
    private $loyaltyModel;
    private $notificationModel;

    public function __construct() {
        $this->vehicleModel = new Vehicle();
        $this->appointmentModel = new Appointment();
        $this->loyaltyModel = new Loyalty();
        $this->notificationModel = new Notification();
    }

    /**
     * Show dashboard
     */
    public function index() {
        requireLogin();

        // Get today's date
        $today = date('Y-m-d');

        // Get statistics
        $stats = $this->getDashboardStats($today);

        // Get recent vehicles
        $recentVehicles = $this->vehicleModel->getAll(1, 10, ['date_from' => $today, 'date_to' => $today]);

        // Get recent appointments
        $recentAppointments = $this->appointmentModel->getAll(1, 10, ['status' => 'pending']);

        // Get recent notifications
        $recentNotifications = $this->notificationModel->getRecent(5);

        // Get monthly income data for chart
        $monthlyIncome = $this->getMonthlyIncomeData();

        // Get loyalty stats
        $loyaltyStats = $this->getLoyaltyStats();

        // Include dashboard view
        include 'app/views/dashboard.php';
    }

    /**
     * Get dashboard statistics
     */
    private function getDashboardStats($today) {
        return [
            'total_cars_today' => $this->vehicleModel->getTotalCount(['date_from' => $today, 'date_to' => $today, 'vehicle_type' => 'car']),
            'total_motorcycles_today' => $this->vehicleModel->getTotalCount(['date_from' => $today, 'date_to' => $today, 'vehicle_type' => 'motorcycle']),
            'in_progress' => $this->vehicleModel->getTotalCount(['status' => 'in_progress']),
            'on_hold' => $this->vehicleModel->getTotalCount(['status' => 'on_hold']),
            'completed_today' => $this->vehicleModel->getTotalCount(['status' => 'completed', 'date_from' => $today, 'date_to' => $today]),
            'dispatched_today' => $this->vehicleModel->getTotalCount(['status' => 'dispatched', 'date_from' => $today, 'date_to' => $today]),
            'appointments_today' => $this->appointmentModel->getTodayCount(),
            'loyalty_members' => $this->loyaltyModel->getTotalCount(),
            'unread_notifications' => $this->notificationModel->getUnreadCount()
        ];
    }

    /**
     * Get monthly income data for chart
     */
    private function getMonthlyIncomeData() {
        $db = Database::getInstance();

        // Get last 12 months data
        $sql = "SELECT
                    DATE_FORMAT(created_at, '%Y-%m') as month,
                    SUM(price) as total_income,
                    COUNT(*) as total_vehicles
                FROM vehicles
                WHERE status IN ('completed', 'dispatched')
                AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                ORDER BY month ASC";

        $results = $db->fetchAll($sql);

        // Format for Chart.js
        $labels = [];
        $income = [];
        $vehicles = [];

        foreach ($results as $row) {
            $labels[] = date('M Y', strtotime($row['month'] . '-01'));
            $income[] = (float) $row['total_income'];
            $vehicles[] = (int) $row['total_vehicles'];
        }

        return [
            'labels' => $labels,
            'income' => $income,
            'vehicles' => $vehicles
        ];
    }

    /**
     * Get loyalty statistics
     */
    private function getLoyaltyStats() {
        $db = Database::getInstance();

        $sql = "SELECT rank, COUNT(*) as count FROM loyalty_members GROUP BY rank";
        $rankStats = $db->fetchAll($sql);

        $ranks = ['bronze' => 0, 'silver' => 0, 'gold' => 0];
        foreach ($rankStats as $stat) {
            $ranks[$stat['rank']] = (int) $stat['count'];
        }

        return $ranks;
    }

    /**
     * Get real-time dashboard data (AJAX)
     */
    public function getRealtimeData() {
        requireLogin();

        header('Content-Type: application/json');

        $today = date('Y-m-d');
        $stats = $this->getDashboardStats($today);

        // Add timestamp for client-side caching
        $stats['timestamp'] = time();

        echo json_encode($stats);
    }

    /**
     * Get notifications for dashboard (AJAX)
     */
    public function getNotifications() {
        requireLogin();

        header('Content-Type: application/json');

        $notifications = $this->notificationModel->getRecent(10);
        $unreadCount = $this->notificationModel->getUnreadCount();

        echo json_encode([
            'notifications' => $notifications,
            'unread_count' => $unreadCount
        ]);
    }

    /**
     * Mark notification as read (AJAX)
     */
    public function markNotificationRead() {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->notificationModel->markAsRead($id);
        }

        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
    }

    /**
     * Mark all notifications as read (AJAX)
     */
    public function markAllNotificationsRead() {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit;
        }

        $this->notificationModel->markAllAsRead();

        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
    }

    /**
     * Get activity summary for dashboard
     */
    public function getActivitySummary() {
        requireLogin();

        header('Content-Type: application/json');

        $activityLog = new ActivityLog();
        $activities = $activityLog->getRecent(10);

        echo json_encode($activities);
    }

    /**
     * Get dashboard stats (public method for dashboard.php)
     */
    public function getStats() {
        requireLogin();
        $today = date('Y-m-d');
        $stats = $this->getDashboardStats($today);

        // Calculate today's revenue
        $db = Database::getInstance();
        $revenueSql = "SELECT SUM(price) as total FROM vehicles WHERE DATE(created_at) = ? AND status IN ('completed', 'dispatched')";
        $revenue = $db->fetchColumn($revenueSql, [$today]) ?? 0;

        return [
            'today_vehicles' => $stats['total_cars_today'] + $stats['total_motorcycles_today'],
            'in_progress' => $stats['in_progress'],
            'completed_today' => $stats['completed_today'],
            'today_revenue' => (float) $revenue,
            'initialized' => $this->vehicleModel->getTotalCount(['status' => 'initialized']),
            'on_hold' => $stats['on_hold'],
            'dispatched' => $stats['dispatched_today'],
            'completed' => $this->vehicleModel->getTotalCount(['status' => 'completed'])
        ];
    }

    /**
     * Get recent vehicles (public method for dashboard.php)
     */
    public function getRecentVehicles() {
        requireLogin();
        $today = date('Y-m-d');
        return $this->vehicleModel->getAll(1, 10, ['date_from' => $today, 'date_to' => $today]);
    }

    /**
     * Get today's appointments (public method for dashboard.php)
     */
    public function getTodayAppointments() {
        requireLogin();
        return $this->appointmentModel->getAll(1, 10, ['status' => 'pending', 'date' => date('Y-m-d')]);
    }

    /**
     * Get monthly income data (public method for dashboard.php)
     */
    public function getMonthlyIncome() {
        requireLogin();
        $data = $this->getMonthlyIncomeData();
        return [
            'labels' => $data['labels'],
            'data' => $data['income']
        ];
    }
}
?>
