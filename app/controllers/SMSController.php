<?php
/**
 * SMS Controller
 * Handles SMS operations
 */
class SMSController {
    private $smsModel;

    public function __construct() {
        $this->smsModel = new SMS();
    }

    /**
     * Show SMS logs page
     */
    public function index() {
        requireLogin();

        $page = (int) ($_GET['page'] ?? 1);
        $status = sanitize($_GET['status'] ?? '');
        $phone = sanitize($_GET['phone'] ?? '');
        $dateFrom = sanitize($_GET['date_from'] ?? '');
        $dateTo = sanitize($_GET['date_to'] ?? '');

        $filters = [];
        if (!empty($status)) $filters['status'] = $status;
        if (!empty($phone)) $filters['phone'] = $phone;
        if (!empty($dateFrom)) $filters['date_from'] = $dateFrom;
        if (!empty($dateTo)) $filters['date_to'] = $dateTo;

        $logs = $this->smsModel->getLogs($page, ITEMS_PER_PAGE, $filters);
        $totalCount = $this->smsModel->getTotalCount($filters);
        $totalPages = ceil($totalCount / ITEMS_PER_PAGE);

        $stats = $this->smsModel->getStats();

        include 'app/views/sms.php';
    }

    /**
     * Send SMS (AJAX)
     */
    public function send() {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            exit;
        }

        $phone = sanitize($_POST['phone'] ?? '');
        $message = sanitize($_POST['message'] ?? '');
        $vehicleId = (int) ($_POST['vehicle_id'] ?? 0);
        $appointmentId = (int) ($_POST['appointment_id'] ?? 0);

        if (empty($phone) || empty($message)) {
            echo json_encode(['success' => false, 'message' => 'Phone and message are required']);
            exit;
        }

        if ($this->smsModel->send($phone, $message, $vehicleId ?: null, $appointmentId ?: null)) {
            logActivity('SMS sent', "Phone: {$phone}");
            echo json_encode(['success' => true, 'message' => 'SMS sent successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to send SMS']);
        }
    }

    /**
     * Resend SMS (AJAX)
     */
    public function resend() {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            exit;
        }

        $logId = (int) ($_POST['log_id'] ?? 0);
        if ($logId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid log ID']);
            exit;
        }

        if ($this->smsModel->resend($logId)) {
            logActivity('SMS resent', "Log ID: {$logId}");
            echo json_encode(['success' => true, 'message' => 'SMS resent successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to resend SMS']);
        }
    }

    /**
     * Get SMS logs (AJAX)
     */
    public function getLogs() {
        requireLogin();

        $page = (int) ($_GET['page'] ?? 1);
        $status = sanitize($_GET['status'] ?? '');
        $phone = sanitize($_GET['phone'] ?? '');
        $dateFrom = sanitize($_GET['date_from'] ?? '');
        $dateTo = sanitize($_GET['date_to'] ?? '');

        $filters = [];
        if (!empty($status)) $filters['status'] = $status;
        if (!empty($phone)) $filters['phone'] = $phone;
        if (!empty($dateFrom)) $filters['date_from'] = $dateFrom;
        if (!empty($dateTo)) $filters['date_to'] = $dateTo;

        $logs = $this->smsModel->getLogs($page, ITEMS_PER_PAGE, $filters);
        $totalCount = $this->smsModel->getTotalCount($filters);
        $totalPages = ceil($totalCount / ITEMS_PER_PAGE);

        echo json_encode([
            'success' => true,
            'logs' => $logs,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => $totalPages,
                'total_count' => $totalCount
            ]
        ]);
    }

    /**
     * Send bulk SMS
     */
    public function sendBulk() {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('sms.php');
        }

        $phones = array_filter(array_map('trim', explode("\n", $_POST['phones'] ?? '')));
        $message = sanitize($_POST['message'] ?? '');

        if (empty($phones) || empty($message)) {
            $_SESSION['errors'] = ['Phones and message are required'];
            redirect('sms.php?action=bulk');
        }

        $results = $this->smsModel->sendBulk($phones, $message);
        $successful = count(array_filter($results));
        $failed = count($results) - $successful;

        logActivity('Bulk SMS sent', "Total: " . count($phones) . ", Successful: {$successful}, Failed: {$failed}");

        $_SESSION['success'] = "Bulk SMS sent. Successful: {$successful}, Failed: {$failed}";
        redirect('sms.php');
    }

    /**
     * Show bulk SMS form
     */
    public function bulk() {
        requireLogin();

        include 'app/views/sms_bulk.php';
    }

    /**
     * Auto-send SMS for status changes
     */
    public function autoSendStatusSMS($vehicleId, $status) {
        return $this->smsModel->sendStatusUpdate($vehicleId, $status);
    }

    /**
     * Auto-send appointment confirmation SMS
     */
    public function autoSendAppointmentSMS($appointmentId) {
        return $this->smsModel->sendAppointmentConfirmation($appointmentId);
    }

    /**
     * Send appointment reminders
     */
    public function sendReminders() {
        requireLogin();

        // Get appointments for tomorrow
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $db = Database::getInstance();

        $sql = "SELECT id FROM appointments
                WHERE preferred_date = ? AND status = 'approved'";

        $appointments = $db->fetchAll($sql, [$tomorrow]);

        $sent = 0;
        foreach ($appointments as $appointment) {
            if ($this->smsModel->sendAppointmentReminder($appointment['id'])) {
                $sent++;
            }
        }

        $_SESSION['success'] = "Sent {$sent} appointment reminders";
        redirect('sms.php');
    }
}
?>
