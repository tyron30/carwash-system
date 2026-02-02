<?php
/**
 * Appointment Controller
 * Handles appointment related operations
 */
class AppointmentController {
    private $appointmentModel;
    private $servicePackageModel;
    private $notificationModel;
    private $smsModel;

    public function __construct() {
        $this->appointmentModel = new Appointment();
        $this->servicePackageModel = new ServicePackage();
        $this->notificationModel = new Notification();
        $this->smsModel = new SMS();
    }

    /**
     * Show appointments list
     */
    public function index() {
        requireLogin();

        $page = (int) ($_GET['page'] ?? 1);
        $search = sanitize($_GET['search'] ?? '');
        $status = sanitize($_GET['status'] ?? '');
        $dateFrom = sanitize($_GET['date_from'] ?? '');
        $dateTo = sanitize($_GET['date_to'] ?? '');

        $filters = [];
        if (!empty($search)) $filters['search'] = $search;
        if (!empty($status)) $filters['status'] = $status;
        if (!empty($dateFrom)) $filters['date_from'] = $dateFrom;
        if (!empty($dateTo)) $filters['date_to'] = $dateTo;

        // Set variables in global scope for the view
        global $appointments, $totalCount, $totalPages, $currentPage, $filters, $servicePackages;

        $appointments = $this->appointmentModel->getAll($page, ITEMS_PER_PAGE, $filters);
        $totalCount = $this->appointmentModel->getTotalCount($filters);
        $totalPages = ceil($totalCount / ITEMS_PER_PAGE);
        $currentPage = $page;
        $servicePackages = $this->servicePackageModel->getAll();
    }

    /**
     * Show add appointment form
     */
    public function add() {
        requireLogin();

        $servicePackages = $this->servicePackageModel->getAll();
        include 'app/views/appointment_form.php';
    }

    /**
     * Create new appointment
     */
    public function create() {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('appointments.php');
        }

        $data = [
            'customer_name' => sanitize($_POST['customer_name'] ?? ''),
            'email' => sanitize($_POST['email'] ?? ''),
            'phone' => sanitize($_POST['phone'] ?? ''),
            'vehicle_type' => sanitize($_POST['vehicle_type'] ?? ''),
            'plate_number' => sanitize($_POST['plate_number'] ?? ''),
            'service_package_id' => (int) ($_POST['service_package_id'] ?? 0),
            'preferred_date' => sanitize($_POST['preferred_date'] ?? ''),
            'preferred_time' => sanitize($_POST['preferred_time'] ?? ''),
            'notes' => sanitize($_POST['notes'] ?? ''),
            'status' => 'pending'
        ];

        // Validation
        $errors = $this->validateAppointmentData($data);
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['old_data'] = $data;
            redirect('appointments.php?action=add');
        }

        // Check for time conflicts
        if ($this->appointmentModel->hasTimeConflict($data['preferred_date'], $data['preferred_time'])) {
            $_SESSION['errors'] = ['Time slot is already booked'];
            $_SESSION['old_data'] = $data;
            redirect('appointments.php?action=add');
        }

        // Create appointment
        $appointmentId = $this->appointmentModel->create($data);

        if ($appointmentId) {
            // Create notification
            $this->notificationModel->createAppointmentNotification($appointmentId, 'created');

            // Send confirmation SMS
            $message = "Appointment confirmed for {$data['preferred_date']} at {$data['preferred_time']}. We'll see you soon!";
            $this->smsModel->send($data['phone'], $message, null, $appointmentId);

            // Send confirmation email
            $this->sendAppointmentEmail($appointmentId, 'confirmation');

            logActivity('Appointment created', "Appointment ID: {$appointmentId}, Customer: {$data['customer_name']}");

            $_SESSION['success'] = 'Appointment created successfully';
            redirect('appointments.php');
        } else {
            $_SESSION['errors'] = ['Failed to create appointment'];
            $_SESSION['old_data'] = $data;
            redirect('appointments.php?action=add');
        }
    }

    /**
     * Show edit appointment form
     */
    public function edit() {
        requireLogin();

        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            redirect('appointments.php');
        }

        $appointment = $this->appointmentModel->getById($id);
        if (!$appointment) {
            $_SESSION['errors'] = ['Appointment not found'];
            redirect('appointments.php');
        }

        $servicePackages = $this->servicePackageModel->getAll();
        include 'app/views/appointment_form.php';
    }

    /**
     * Update appointment
     */
    public function update() {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('appointments.php');
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            redirect('appointments.php');
        }

        $data = [
            'customer_name' => sanitize($_POST['customer_name'] ?? ''),
            'email' => sanitize($_POST['email'] ?? ''),
            'phone' => sanitize($_POST['phone'] ?? ''),
            'vehicle_type' => sanitize($_POST['vehicle_type'] ?? ''),
            'plate_number' => sanitize($_POST['plate_number'] ?? ''),
            'service_package_id' => (int) ($_POST['service_package_id'] ?? 0),
            'preferred_date' => sanitize($_POST['preferred_date'] ?? ''),
            'preferred_time' => sanitize($_POST['preferred_time'] ?? ''),
            'notes' => sanitize($_POST['notes'] ?? '')
        ];

        // Validation
        $errors = $this->validateAppointmentData($data, $id);
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['old_data'] = $data;
            redirect("appointments.php?action=edit&id={$id}");
        }

        // Check for time conflicts (excluding current appointment)
        if ($this->appointmentModel->hasTimeConflict($data['preferred_date'], $data['preferred_time'], $id)) {
            $_SESSION['errors'] = ['Time slot is already booked'];
            $_SESSION['old_data'] = $data;
            redirect("appointments.php?action=edit&id={$id}");
        }

        // Update appointment
        if ($this->appointmentModel->update($id, $data)) {
            logActivity('Appointment updated', "Appointment ID: {$id}, Customer: {$data['customer_name']}");
            $_SESSION['success'] = 'Appointment updated successfully';
        } else {
            $_SESSION['errors'] = ['Failed to update appointment'];
        }

        redirect('appointments.php');
    }

    /**
     * Approve appointment
     */
    public function approve() {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid appointment ID']);
            exit;
        }

        $appointment = $this->appointmentModel->getById($id);
        if (!$appointment) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Appointment not found']);
            exit;
        }

        if ($appointment['status'] !== 'pending') {
            echo json_encode(['success' => false, 'message' => 'Appointment is not pending']);
            exit;
        }

        if ($this->appointmentModel->approve($id, $_SESSION['admin_id'])) {
            // Create notification
            $this->notificationModel->createAppointmentNotification($id, 'approved');

            // Send approval SMS
            $message = "Your appointment for {$appointment['preferred_date']} at {$appointment['preferred_time']} has been approved!";
            $this->smsModel->send($appointment['phone'], $message, null, $id);

            // Send approval email
            $this->sendAppointmentEmail($id, 'approved');

            logActivity('Appointment approved', "Appointment ID: {$id}");

            echo json_encode(['success' => true, 'message' => 'Appointment approved successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to approve appointment']);
        }
    }

    /**
     * Reject appointment
     */
    public function reject() {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid appointment ID']);
            exit;
        }

        $appointment = $this->appointmentModel->getById($id);
        if (!$appointment) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Appointment not found']);
            exit;
        }

        if ($appointment['status'] !== 'pending') {
            echo json_encode(['success' => false, 'message' => 'Appointment is not pending']);
            exit;
        }

        if ($this->appointmentModel->reject($id, $_SESSION['admin_id'])) {
            // Create notification
            $this->notificationModel->createAppointmentNotification($id, 'rejected');

            // Send rejection SMS
            $message = "Sorry, your appointment for {$appointment['preferred_date']} at {$appointment['preferred_time']} has been rejected.";
            $this->smsModel->send($appointment['phone'], $message, null, $id);

            // Send rejection email
            $this->sendAppointmentEmail($id, 'rejected');

            logActivity('Appointment rejected', "Appointment ID: {$id}");

            echo json_encode(['success' => true, 'message' => 'Appointment rejected successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to reject appointment']);
        }
    }

    /**
     * Convert appointment to vehicle
     */
    public function convertToVehicle() {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid appointment ID']);
            exit;
        }

        $appointment = $this->appointmentModel->getById($id);
        if (!$appointment || $appointment['status'] !== 'approved') {
            echo json_encode(['success' => false, 'message' => 'Appointment not found or not approved']);
            exit;
        }

        $vehicleId = $this->appointmentModel->convertToVehicle($id);

        if ($vehicleId) {
            // Create notification
            $this->notificationModel->createAppointmentNotification($id, 'completed');

            logActivity('Appointment converted to vehicle', "Appointment ID: {$id}, Vehicle ID: {$vehicleId}");

            echo json_encode(['success' => true, 'message' => 'Appointment converted to vehicle successfully', 'vehicle_id' => $vehicleId]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to convert appointment']);
        }
    }

    /**
     * Delete appointment
     */
    public function delete() {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid appointment ID']);
            exit;
        }

        $appointment = $this->appointmentModel->getById($id);
        if (!$appointment) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Appointment not found']);
            exit;
        }

        if ($this->appointmentModel->delete($id)) {
            logActivity('Appointment deleted', "Appointment ID: {$id}, Customer: {$appointment['customer_name']}");
            echo json_encode(['success' => true, 'message' => 'Appointment deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete appointment']);
        }
    }

    /**
     * Get calendar data (AJAX)
     */
    public function getCalendarData() {
        requireLogin();

        $start = sanitize($_GET['start'] ?? date('Y-m-d'));
        $end = sanitize($_GET['end'] ?? date('Y-m-d', strtotime('+1 month')));

        $appointments = $this->appointmentModel->getCalendarAppointments($start, $end);

        $events = [];
        foreach ($appointments as $appointment) {
            $events[] = [
                'id' => $appointment['id'],
                'title' => $appointment['customer_name'] . ' - ' . $appointment['plate_number'],
                'start' => $appointment['preferred_date'] . 'T' . $appointment['preferred_time'],
                'backgroundColor' => $this->getStatusColor($appointment['status']),
                'borderColor' => $this->getStatusColor($appointment['status']),
                'extendedProps' => [
                    'status' => $appointment['status'],
                    'phone' => $appointment['phone'],
                    'service' => $appointment['service_package_name']
                ]
            ];
        }

        header('Content-Type: application/json');
        echo json_encode($events);
    }

    /**
     * Public booking page
     */
    public function book() {
        $servicePackages = $this->servicePackageModel->getAll();
        include 'app/views/public_booking.php';
    }

    /**
     * Process public booking
     */
    public function processBooking() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('book.php');
        }

        $data = [
            'customer_name' => sanitize($_POST['customer_name'] ?? ''),
            'email' => sanitize($_POST['email'] ?? ''),
            'phone' => sanitize($_POST['phone'] ?? ''),
            'vehicle_type' => sanitize($_POST['vehicle_type'] ?? ''),
            'plate_number' => sanitize($_POST['plate_number'] ?? ''),
            'service_package_id' => (int) ($_POST['service_package_id'] ?? 0),
            'preferred_date' => sanitize($_POST['preferred_date'] ?? ''),
            'preferred_time' => sanitize($_POST['preferred_time'] ?? ''),
            'notes' => sanitize($_POST['notes'] ?? ''),
            'status' => 'pending'
        ];

        // Validation
        $errors = $this->validateAppointmentData($data);
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['old_data'] = $data;
            redirect('book.php');
        }

        // Check for time conflicts
        if ($this->appointmentModel->hasTimeConflict($data['preferred_date'], $data['preferred_time'])) {
            $_SESSION['errors'] = ['Time slot is already booked'];
            $_SESSION['old_data'] = $data;
            redirect('book.php');
        }

        // Create appointment
        $appointmentId = $this->appointmentModel->create($data);

        if ($appointmentId) {
            // Send confirmation SMS
            $message = "Appointment request received for {$data['preferred_date']} at {$data['preferred_time']}. We'll confirm soon!";
            $this->smsModel->send($data['phone'], $message, null, $appointmentId);

            // Send confirmation email
            $this->sendAppointmentEmail($appointmentId, 'booking_confirmation');

            $_SESSION['success'] = 'Appointment request submitted successfully. We will contact you soon!';
            redirect('book.php');
        } else {
            $_SESSION['errors'] = ['Failed to submit appointment request'];
            $_SESSION['old_data'] = $data;
            redirect('book.php');
        }
    }

    /**
     * Validate appointment data
     */
    private function validateAppointmentData($data, $excludeId = null) {
        $errors = [];

        if (empty($data['customer_name'])) {
            $errors[] = 'Customer name is required';
        }

        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required';
        }

        if (empty($data['phone'])) {
            $errors[] = 'Phone number is required';
        }

        if (empty($data['vehicle_type']) || !in_array($data['vehicle_type'], ['car', 'motorcycle'])) {
            $errors[] = 'Valid vehicle type is required';
        }

        if (empty($data['plate_number'])) {
            $errors[] = 'Plate number is required';
        }

        if (empty($data['preferred_date']) || strtotime($data['preferred_date']) < strtotime('today')) {
            $errors[] = 'Valid future date is required';
        }

        if (empty($data['preferred_time'])) {
            $errors[] = 'Preferred time is required';
        }

        return $errors;
    }

    /**
     * Get status color for calendar
     */
    private function getStatusColor($status) {
        $colors = [
            'pending' => '#fbbf24',    // yellow
            'approved' => '#10b981',   // green
            'rejected' => '#ef4444',   // red
            'completed' => '#6366f1'   // indigo
        ];
        return $colors[$status] ?? '#6b7280'; // gray
    }

    /**
     * Send appointment email
     */
    private function sendAppointmentEmail($appointmentId, $type) {
        $appointment = $this->appointmentModel->getById($appointmentId);
        if (!$appointment) return;

        $subject = '';
        $message = '';

        switch ($type) {
            case 'confirmation':
                $subject = 'Appointment Confirmation - ' . APP_NAME;
                $message = "Dear {$appointment['customer_name']},\n\n";
                $message .= "Your appointment has been confirmed!\n\n";
                $message .= "Details:\n";
                $message .= "- Date: {$appointment['preferred_date']}\n";
                $message .= "- Time: {$appointment['preferred_time']}\n";
                $message .= "- Service: {$appointment['service_package_name']}\n";
                $message .= "- Vehicle: {$appointment['plate_number']}\n\n";
                $message .= "Thank you for choosing our service!\n\n";
                $message .= APP_NAME;
                break;

            case 'approved':
                $subject = 'Appointment Approved - ' . APP_NAME;
                $message = "Dear {$appointment['customer_name']},\n\n";
                $message .= "Your appointment has been approved!\n\n";
                $message .= "Details:\n";
                $message .= "- Date: {$appointment['preferred_date']}\n";
                $message .= "- Time: {$appointment['preferred_time']}\n";
                $message .= "- Service: {$appointment['service_package_name']}\n\n";
                $message .= "We look forward to serving you!\n\n";
                $message .= APP_NAME;
                break;

            case 'rejected':
                $subject = 'Appointment Update - ' . APP_NAME;
                $message = "Dear {$appointment['customer_name']},\n\n";
                $message .= "Unfortunately, we are unable to accommodate your appointment request at this time.\n\n";
                $message .= "Requested Details:\n";
                $message .= "- Date: {$appointment['preferred_date']}\n";
                $message .= "- Time: {$appointment['preferred_time']}\n";
                $message .= "- Service: {$appointment['service_package_name']}\n\n";
                $message .= "Please contact us to reschedule.\n\n";
                $message .= APP_NAME;
                break;

            case 'booking_confirmation':
                $subject = 'Appointment Request Received - ' . APP_NAME;
                $message = "Dear {$appointment['customer_name']},\n\n";
                $message .= "Thank you for your appointment request!\n\n";
                $message .= "Details:\n";
                $message .= "- Date: {$appointment['preferred_date']}\n";
                $message .= "- Time: {$appointment['preferred_time']}\n";
                $message .= "- Service: {$appointment['service_package_name']}\n\n";
                $message .= "We will review your request and contact you soon.\n\n";
                $message .= APP_NAME;
                break;
        }

        if (!empty($subject) && !empty($message)) {
            sendEmail($appointment['email'], $subject, $message);
        }
    }
}
?>
