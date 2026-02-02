<?php
require_once '../config.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$dashboardController = new DashboardController();

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'realtime':
        $dashboardController->getRealtimeData();
        break;
    case 'notifications':
        $dashboardController->getNotifications();
        break;
    case 'mark_notification_read':
        $dashboardController->markNotificationRead();
        break;
    case 'mark_all_notifications_read':
        $dashboardController->markAllNotificationsRead();
        break;
    case 'activity_summary':
        $dashboardController->getActivitySummary();
        break;
    default:
        // Return dashboard stats for real-time updates
        header('Content-Type: application/json');
        $stats = $dashboardController->getStats();
        $recentVehicles = $dashboardController->getRecentVehicles();
        $todayAppointments = $dashboardController->getTodayAppointments();
        $monthlyIncome = $dashboardController->getMonthlyIncome();
        echo json_encode([
            'success' => true,
            'stats' => $stats,
            'recentVehicles' => $recentVehicles,
            'todayAppointments' => $todayAppointments,
            'monthlyIncome' => $monthlyIncome
        ]);
        break;
}
?>
