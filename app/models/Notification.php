<?php
/**
 * Notification Model
 */
class Notification {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Get notification by ID
     */
    public function getById($id) {
        $sql = "SELECT * FROM notifications WHERE id = ? LIMIT 1";
        return $this->db->fetch($sql, [$id]);
    }

    /**
     * Get all notifications
     */
    public function getAll($limit = 50, $onlyUnread = false) {
        $where = $onlyUnread ? "WHERE is_read = FALSE" : "";
        $sql = "SELECT * FROM notifications {$where}
                ORDER BY created_at DESC LIMIT ?";

        return $this->db->fetchAll($sql, [$limit]);
    }

    /**
     * Get unread count
     */
    public function getUnreadCount() {
        return $this->db->fetchColumn("SELECT COUNT(*) FROM notifications WHERE is_read = FALSE");
    }

    /**
     * Create new notification
     */
    public function create($title, $message, $type = 'info') {
        $sql = "INSERT INTO notifications (title, message, type) VALUES (?, ?, ?)";
        return $this->db->insert($sql, [$title, $message, $type]);
    }

    /**
     * Mark as read
     */
    public function markAsRead($id) {
        $sql = "UPDATE notifications SET is_read = TRUE WHERE id = ?";
        return $this->db->execute($sql, [$id]);
    }

    /**
     * Mark all as read
     */
    public function markAllAsRead() {
        $sql = "UPDATE notifications SET is_read = TRUE WHERE is_read = FALSE";
        return $this->db->execute($sql);
    }

    /**
     * Delete notification
     */
    public function delete($id) {
        $sql = "DELETE FROM notifications WHERE id = ?";
        return $this->db->execute($sql, [$id]);
    }

    /**
     * Delete old notifications (older than X days)
     */
    public function deleteOld($days = 30) {
        $sql = "DELETE FROM notifications WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)";
        return $this->db->execute($sql, [$days]);
    }

    /**
     * Create status change notification
     */
    public function createStatusChangeNotification($vehicleId, $oldStatus, $newStatus) {
        $vehicleModel = new Vehicle();
        $vehicle = $vehicleModel->getById($vehicleId);

        if (!$vehicle) return false;

        $title = "Vehicle Status Updated";
        $message = "Vehicle {$vehicle['plate_number']} status changed from " .
                  ucfirst(str_replace('_', ' ', $oldStatus)) . " to " .
                  ucfirst(str_replace('_', ' ', $newStatus));

        return $this->create($title, $message, 'info');
    }

    /**
     * Create appointment notification
     */
    public function createAppointmentNotification($appointmentId, $action = 'created') {
        $appointmentModel = new Appointment();
        $appointment = $appointmentModel->getById($appointmentId);

        if (!$appointment) return false;

        $actions = [
            'created' => ['New Appointment', 'A new appointment has been booked', 'success'],
            'approved' => ['Appointment Approved', 'Appointment has been approved', 'success'],
            'rejected' => ['Appointment Rejected', 'Appointment has been rejected', 'warning'],
            'completed' => ['Appointment Completed', 'Appointment has been completed', 'info']
        ];

        if (!isset($actions[$action])) return false;

        list($title, $message, $type) = $actions[$action];
        $message .= " for {$appointment['customer_name']} ({$appointment['plate_number']})";

        return $this->create($title, $message, $type);
    }

    /**
     * Get recent notifications for dashboard
     */
    public function getRecent($limit = 10) {
        $sql = "SELECT * FROM notifications ORDER BY created_at DESC LIMIT ?";
        return $this->db->fetchAll($sql, [$limit]);
    }
}
?>
