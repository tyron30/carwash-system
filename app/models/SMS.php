<?php
/**
 * SMS Model
 */
class SMS {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Send SMS
     */
    public function send($phone, $message, $vehicleId = null, $appointmentId = null) {
        $result = sendSMS($phone, $message);

        // Log SMS
        $sql = "INSERT INTO sms_logs (phone, message, status, vehicle_id, appointment_id)
                VALUES (?, ?, ?, ?, ?)";

        $this->db->insert($sql, [
            $phone,
            $message,
            $result ? 'sent' : 'failed',
            $vehicleId,
            $appointmentId
        ]);

        return $result;
    }

    /**
     * Resend SMS
     */
    public function resend($logId) {
        $log = $this->getLogById($logId);
        if (!$log) return false;

        $result = sendSMS($log['phone'], $log['message']);

        // Update log status
        $sql = "UPDATE sms_logs SET status = ? WHERE id = ?";
        $this->db->execute($sql, [$result ? 'sent' : 'failed', $logId]);

        return $result;
    }

    /**
     * Get SMS log by ID
     */
    public function getLogById($id) {
        $sql = "SELECT * FROM sms_logs WHERE id = ? LIMIT 1";
        return $this->db->fetch($sql, [$id]);
    }

    /**
     * Get SMS logs with pagination
     */
    public function getLogs($page = 1, $limit = ITEMS_PER_PAGE, $filters = []) {
        $offset = ($page - 1) * $limit;
        $params = [];
        $where = [];

        if (!empty($filters['status'])) {
            $where[] = "status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['phone'])) {
            $where[] = "phone LIKE ?";
            $params[] = '%' . $filters['phone'] . '%';
        }

        if (!empty($filters['date_from'])) {
            $where[] = "created_at >= ?";
            $params[] = $filters['date_from'] . ' 00:00:00';
        }

        if (!empty($filters['date_to'])) {
            $where[] = "created_at <= ?";
            $params[] = $filters['date_to'] . ' 23:59:59';
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT sl.*, v.plate_number, a.customer_name
                FROM sms_logs sl
                LEFT JOIN vehicles v ON sl.vehicle_id = v.id
                LEFT JOIN appointments a ON sl.appointment_id = a.id
                {$whereClause}
                ORDER BY sl.created_at DESC LIMIT ? OFFSET ?";

        $params[] = $limit;
        $params[] = $offset;

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Get total count for pagination
     */
    public function getTotalCount($filters = []) {
        $params = [];
        $where = [];

        if (!empty($filters['status'])) {
            $where[] = "status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['phone'])) {
            $where[] = "phone LIKE ?";
            $params[] = '%' . $filters['phone'] . '%';
        }

        if (!empty($filters['date_from'])) {
            $where[] = "created_at >= ?";
            $params[] = $filters['date_from'] . ' 00:00:00';
        }

        if (!empty($filters['date_to'])) {
            $where[] = "created_at <= ?";
            $params[] = $filters['date_to'] . ' 23:59:59';
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        $sql = "SELECT COUNT(*) FROM sms_logs {$whereClause}";

        return $this->db->fetchColumn($sql, $params);
    }

    /**
     * Get SMS statistics
     */
    public function getStats($days = 30) {
        $sql = "SELECT
                    COUNT(*) as total_sent,
                    COUNT(CASE WHEN status = 'sent' THEN 1 END) as successful,
                    COUNT(CASE WHEN status = 'failed' THEN 1 END) as failed,
                    AVG(LENGTH(message)) as avg_message_length
                FROM sms_logs
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)";

        return $this->db->fetch($sql, [$days]);
    }

    /**
     * Delete old logs
     */
    public function deleteOldLogs($days = 90) {
        $sql = "DELETE FROM sms_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)";
        return $this->db->execute($sql, [$days]);
    }

    /**
     * Send status update SMS
     */
    public function sendStatusUpdate($vehicleId, $status) {
        $vehicleModel = new Vehicle();
        $vehicle = $vehicleModel->getById($vehicleId);

        if (!$vehicle || empty($vehicle['contact_number'])) return false;

        $statusMessages = [
            'initialized' => 'Your vehicle has been registered for washing.',
            'in_progress' => 'Your vehicle wash has started.',
            'on_hold' => 'Your vehicle wash is currently on hold.',
            'completed' => 'Your vehicle wash has been completed.',
            'dispatched' => 'Your vehicle is ready for pickup.'
        ];

        $message = APP_NAME . ": {$vehicle['plate_number']} - " . ($statusMessages[$status] ?? 'Status updated');
        $message .= "\nTrack: " . APP_URL . "/track.php?id={$vehicleId}";

        return $this->send($vehicle['contact_number'], $message, $vehicleId);
    }

    /**
     * Send appointment confirmation SMS
     */
    public function sendAppointmentConfirmation($appointmentId) {
        $appointmentModel = new Appointment();
        $appointment = $appointmentModel->getById($appointmentId);

        if (!$appointment) return false;

        $message = APP_NAME . ": Appointment confirmed for {$appointment['preferred_date']} at {$appointment['preferred_time']}.";
        $message .= "\nService: {$appointment['service_package_name']}";

        return $this->send($appointment['phone'], $message, null, $appointmentId);
    }

    /**
     * Send appointment reminder SMS
     */
    public function sendAppointmentReminder($appointmentId) {
        $appointmentModel = new Appointment();
        $appointment = $appointmentModel->getById($appointmentId);

        if (!$appointment) return false;

        $message = APP_NAME . ": Reminder - Your appointment is tomorrow at {$appointment['preferred_time']}.";
        $message .= "\nService: {$appointment['service_package_name']}";

        return $this->send($appointment['phone'], $message, null, $appointmentId);
    }

    /**
     * Bulk send SMS
     */
    public function sendBulk($phones, $message) {
        $results = [];
        foreach ($phones as $phone) {
            $results[] = $this->send($phone, $message);
        }
        return $results;
    }
}
?>
