<?php
/**
 * Vehicle Controller
 * Handles vehicle related operations
 */
class VehicleController {
    private $vehicleModel;
    private $servicePackageModel;
    private $notificationModel;
    private $smsModel;

    public function __construct() {
        $this->vehicleModel = new Vehicle();
        $this->servicePackageModel = new ServicePackage();
        $this->notificationModel = new Notification();
        $this->smsModel = new SMS();
    }

    /**
     * Show vehicles list
     */
    public function index() {
        requireLogin();

        $page = (int) ($_GET['page'] ?? 1);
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

        // Set variables in global scope for the view
        global $vehicles, $totalCount, $totalPages, $currentPage, $filters, $servicePackages;

        $vehicles = $this->vehicleModel->getAll($page, ITEMS_PER_PAGE, $filters);
        $totalCount = $this->vehicleModel->getTotalCount($filters);
        $totalPages = ceil($totalCount / ITEMS_PER_PAGE);
        $currentPage = $page;
        $servicePackages = $this->servicePackageModel->getAll();
    }

    /**
     * Show add vehicle form
     */
    public function add() {
        requireLogin();

        $servicePackages = $this->servicePackageModel->getAll();
        include 'app/views/vehicle_form.php';
    }

    /**
     * Create new vehicle
     */
    public function create() {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('vehicles.php');
        }

        $data = [
            'plate_number' => sanitize($_POST['plate_number'] ?? ''),
            'owner_name' => sanitize($_POST['owner_name'] ?? ''),
            'email' => sanitize($_POST['email'] ?? ''),
            'contact_number' => sanitize($_POST['contact_number'] ?? ''),
            'vehicle_type' => sanitize($_POST['vehicle_type'] ?? ''),
            'service_package_id' => (int) ($_POST['service_package_id'] ?? 0),
            'price' => (float) ($_POST['price'] ?? 0),
            'notes' => sanitize($_POST['notes'] ?? ''),
            'status' => 'initialized'
        ];

        // Validation
        $errors = $this->validateVehicleData($data);
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['old_data'] = $data;
            redirect('vehicles.php?action=add');
        }

        // Check for duplicate plate number
        if ($this->vehicleModel->getByPlateNumber($data['plate_number'])) {
            $_SESSION['errors'] = ['Plate number already exists'];
            $_SESSION['old_data'] = $data;
            redirect('vehicles.php?action=add');
        }

        // Auto-fill price from service package if not set
        if ($data['service_package_id'] > 0 && $data['price'] == 0) {
            $package = $this->servicePackageModel->getById($data['service_package_id']);
            if ($package) {
                $data['price'] = $package['price'];
            }
        }

        // Create vehicle
        $vehicleId = $this->vehicleModel->create($data);

        if ($vehicleId) {
            // Generate QR code
            $qrData = APP_URL . '/track.php?id=' . $vehicleId;
            $qrUrl = generateQRCode($qrData);
            $this->vehicleModel->update($vehicleId, ['qr_code' => $qrUrl]);

            // Send confirmation SMS
            $message = "Vehicle registered: {$data['plate_number']}. Track: {$qrData}";
            $this->smsModel->send($data['contact_number'], $message, $vehicleId);

            // Create notification
            $this->notificationModel->create(
                'New Vehicle Registered',
                "Vehicle {$data['plate_number']} has been registered for washing.",
                'success'
            );

            logActivity('Vehicle created', "Vehicle ID: {$vehicleId}, Plate: {$data['plate_number']}");
            $_SESSION['success'] = 'Vehicle created successfully';
            redirect('vehicles.php');
        } else {
            $_SESSION['errors'] = ['Failed to create vehicle'];
            $_SESSION['old_data'] = $data;
            redirect('vehicles.php?action=add');
        }
    }

    /**
     * Show edit vehicle form
     */
    public function edit() {
        requireLogin();

        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            redirect('vehicles.php');
        }

        $vehicle = $this->vehicleModel->getById($id);
        if (!$vehicle) {
            $_SESSION['errors'] = ['Vehicle not found'];
            redirect('vehicles.php');
        }

        $servicePackages = $this->servicePackageModel->getAll();
        include 'app/views/vehicle_form.php';
    }

    /**
     * Update vehicle
     */
    public function update() {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('vehicles.php');
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            redirect('vehicles.php');
        }

        $data = [
            'plate_number' => sanitize($_POST['plate_number'] ?? ''),
            'owner_name' => sanitize($_POST['owner_name'] ?? ''),
            'email' => sanitize($_POST['email'] ?? ''),
            'contact_number' => sanitize($_POST['contact_number'] ?? ''),
            'vehicle_type' => sanitize($_POST['vehicle_type'] ?? ''),
            'service_package_id' => (int) ($_POST['service_package_id'] ?? 0),
            'price' => (float) ($_POST['price'] ?? 0),
            'notes' => sanitize($_POST['notes'] ?? ''),
            'status' => sanitize($_POST['status'] ?? ''),
            'employee_assigned' => sanitize($_POST['employee_assigned'] ?? ''),
            'estimated_completion' => sanitize($_POST['estimated_completion'] ?? '')
        ];

        // Validation
        $errors = $this->validateVehicleData($data, $id);
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['old_data'] = $data;
            redirect("vehicles.php?action=edit&id={$id}");
        }

        // Check for duplicate plate number (excluding current vehicle)
        $existing = $this->vehicleModel->getByPlateNumber($data['plate_number']);
        if ($existing && $existing['id'] != $id) {
            $_SESSION['errors'] = ['Plate number already exists'];
            $_SESSION['old_data'] = $data;
            redirect("vehicles.php?action=edit&id={$id}");
        }

        // Update vehicle
        if ($this->vehicleModel->update($id, $data)) {
            logActivity('Vehicle updated', "Vehicle ID: {$id}, Plate: {$data['plate_number']}");
            $_SESSION['success'] = 'Vehicle updated successfully';
        } else {
            $_SESSION['errors'] = ['Failed to update vehicle'];
        }

        redirect('vehicles.php');
    }

    /**
     * Update vehicle status (AJAX)
     */
    public function updateStatus() {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        $status = sanitize($_POST['status'] ?? '');

        if ($id <= 0 || empty($status)) {
            echo json_encode(['success' => false, 'message' => 'Invalid data']);
            exit;
        }

        $vehicle = $this->vehicleModel->getById($id);
        if (!$vehicle) {
            echo json_encode(['success' => false, 'message' => 'Vehicle not found']);
            exit;
        }

        if ($this->vehicleModel->updateStatus($id, $status, $_SESSION['admin_id'])) {
            // Auto-add loyalty points if completed
            if ($status === 'completed') {
                $loyaltyController = new LoyaltyController();
                $loyaltyController->autoAddPoints($id);
            }

            echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update status']);
        }
    }

    /**
     * Delete vehicle (AJAX)
     */
    public function delete() {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid vehicle ID']);
            exit;
        }

        $vehicle = $this->vehicleModel->getById($id);
        if (!$vehicle) {
            echo json_encode(['success' => false, 'message' => 'Vehicle not found']);
            exit;
        }

        if ($this->vehicleModel->delete($id)) {
            logActivity('Vehicle deleted', "Vehicle ID: {$id}, Plate: {$vehicle['plate_number']}");
            echo json_encode(['success' => true, 'message' => 'Vehicle deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete vehicle']);
        }
    }

    /**
     * Get vehicle status (AJAX for public tracking)
     */
    public function getStatus() {
        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid vehicle ID']);
            exit;
        }

        $vehicle = $this->vehicleModel->getById($id);
        if (!$vehicle) {
            echo json_encode(['success' => false, 'message' => 'Vehicle not found']);
            exit;
        }

        echo json_encode([
            'success' => true,
            'vehicle' => [
                'id' => $vehicle['id'],
                'plate_number' => $vehicle['plate_number'],
                'owner_name' => $vehicle['owner_name'],
                'vehicle_type' => $vehicle['vehicle_type'],
                'service_package_name' => $vehicle['service_package_name'],
                'status' => $vehicle['status'],
                'price' => $vehicle['price'],
                'created_at' => $vehicle['created_at'],
                'estimated_completion' => $vehicle['estimated_completion']
            ]
        ]);
    }

    /**
     * Search vehicles (AJAX)
     */
    public function search() {
        $plateNumber = sanitize($_GET['plate'] ?? '');
        if (empty($plateNumber)) {
            echo json_encode(['success' => false, 'message' => 'Plate number required']);
            exit;
        }

        $vehicle = $this->vehicleModel->searchByPlate($plateNumber);
        if ($vehicle) {
            echo json_encode([
                'success' => true,
                'vehicle' => [
                    'id' => $vehicle['id'],
                    'plate_number' => $vehicle['plate_number'],
                    'owner_name' => $vehicle['owner_name'],
                    'vehicle_type' => $vehicle['vehicle_type'],
                    'service_package_name' => $vehicle['service_package_name'],
                    'status' => $vehicle['status'],
                    'price' => $vehicle['price'],
                    'created_at' => $vehicle['created_at']
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Vehicle not found']);
        }
    }

    /**
     * Show QR scanner page
     */
    public function qrScanner() {
        requireLogin();
        include 'app/views/qr_scanner.php';
    }

    /**
     * Validate vehicle data
     */
    private function validateVehicleData($data, $excludeId = null) {
        $errors = [];

        if (empty($data['plate_number'])) {
            $errors[] = 'Plate number is required';
        }

        if (empty($data['owner_name'])) {
            $errors[] = 'Owner name is required';
        }

        if (empty($data['vehicle_type']) || !in_array($data['vehicle_type'], ['car', 'motorcycle'])) {
            $errors[] = 'Valid vehicle type is required';
        }

        if ($data['price'] < 0) {
            $errors[] = 'Price cannot be negative';
        }

        if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email address is required';
        }

        if (isset($data['status']) && !in_array($data['status'], ['initialized', 'in_progress', 'on_hold', 'completed', 'dispatched'])) {
            $errors[] = 'Invalid status';
        }

        return $errors;
    }
}
?>
