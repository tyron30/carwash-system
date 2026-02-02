<?php
/**
 * Service Package Controller
 * Handles service package related operations
 */
class ServicePackageController {
    private $servicePackageModel;
    private $notificationModel;

    public function __construct() {
        $this->servicePackageModel = new ServicePackage();
        $this->notificationModel = new Notification();
    }

    /**
     * Show service packages list
     */
    public function index() {
        requireLogin();

        $page = (int) ($_GET['page'] ?? 1);
        $search = sanitize($_GET['search'] ?? '');
        $vehicleType = sanitize($_GET['vehicle_type'] ?? '');
        $active = isset($_GET['active']) ? (int) $_GET['active'] : null;

        $filters = [];
        if (!empty($search)) $filters['search'] = $search;
        if (!empty($vehicleType)) $filters['vehicle_type'] = $vehicleType;
        if ($active !== null) $filters['active'] = $active;

        // Get all packages (not just active ones) for admin management
        $packages = $this->servicePackageModel->getAll(false);
        $stats = $this->servicePackageModel->getStats();

        // Apply filters
        if (!empty($filters)) {
            $packages = array_filter($packages, function($package) use ($filters) {
                if (!empty($filters['search'])) {
                    $searchTerm = strtolower($filters['search']);
                    if (strpos(strtolower($package['name']), $searchTerm) === false &&
                        strpos(strtolower($package['description'] ?? ''), $searchTerm) === false) {
                        return false;
                    }
                }
                if (!empty($filters['vehicle_type']) && $package['vehicle_type'] !== $filters['vehicle_type']) {
                    return false;
                }
                if ($filters['active'] !== null && $package['is_active'] != $filters['active']) {
                    return false;
                }
                return true;
            });
        }

        // Calculate pagination
        $perPage = ITEMS_PER_PAGE;
        $totalCount = count($packages);
        $totalPages = ceil($totalCount / $perPage);
        $offset = ($page - 1) * $perPage;
        $packages = array_slice($packages, $offset, $perPage);

        // Format stats for view
        $formattedStats = [
            'total' => $stats['total_packages'] ?? 0,
            'active' => $stats['active_packages'] ?? 0,
            'inactive' => ($stats['total_packages'] ?? 0) - ($stats['active_packages'] ?? 0)
        ];

        // Extract variables for view
        $packages = $packages;
        $stats = $formattedStats;
        $totalCount = $totalCount;
        $totalPages = $totalPages;
        $currentPage = $page;
        $filters = $filters;

        include 'app/views/pricing.php';
    }

    /**
     * Show add service package form
     */
    public function add() {
        requireLogin();
        include 'app/views/pricing_form.php';
    }

    /**
     * Create new service package
     */
    public function create() {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('pricing.php');
        }

        $data = [
            'name' => sanitize($_POST['name'] ?? ''),
            'description' => sanitize($_POST['description'] ?? ''),
            'price' => (float) ($_POST['price'] ?? 0),
            'vehicle_type' => sanitize($_POST['vehicle_type'] ?? ''),
            'duration_minutes' => (int) ($_POST['duration_minutes'] ?? 30),
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ];

        // Validation
        $errors = $this->validatePackageData($data);
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['old_data'] = $data;
            redirect('pricing.php?action=add');
        }

        // Check for duplicate name
        if ($this->servicePackageModel->nameExists($data['name'])) {
            $_SESSION['errors'] = ['Package name already exists'];
            $_SESSION['old_data'] = $data;
            redirect('pricing.php?action=add');
        }

        // Create package
        $packageId = $this->servicePackageModel->create($data);

        if ($packageId) {
            // Create notification
            $this->notificationModel->create(
                'New Service Package Added',
                "Service package '{$data['name']}' has been added.",
                'success'
            );

            logActivity('Service package created', "Package ID: {$packageId}, Name: {$data['name']}");
            $_SESSION['success'] = 'Service package created successfully';
            redirect('pricing.php');
        } else {
            $_SESSION['errors'] = ['Failed to create service package'];
            $_SESSION['old_data'] = $data;
            redirect('pricing.php?action=add');
        }
    }

    /**
     * Show edit service package form
     */
    public function edit() {
        requireLogin();

        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            redirect('pricing.php');
        }

        $package = $this->servicePackageModel->getById($id);
        if (!$package) {
            $_SESSION['errors'] = ['Service package not found'];
            redirect('pricing.php');
        }

        include 'app/views/pricing_form.php';
    }

    /**
     * Update service package
     */
    public function update() {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('pricing.php');
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            redirect('pricing.php');
        }

        $data = [
            'name' => sanitize($_POST['name'] ?? ''),
            'description' => sanitize($_POST['description'] ?? ''),
            'price' => (float) ($_POST['price'] ?? 0),
            'vehicle_type' => sanitize($_POST['vehicle_type'] ?? ''),
            'duration_minutes' => (int) ($_POST['duration_minutes'] ?? 30),
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ];

        // Validation
        $errors = $this->validatePackageData($data, $id);
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['old_data'] = $data;
            redirect("pricing.php?action=edit&id={$id}");
        }

        // Check for duplicate name (excluding current package)
        if ($this->servicePackageModel->nameExists($data['name'], $id)) {
            $_SESSION['errors'] = ['Package name already exists'];
            $_SESSION['old_data'] = $data;
            redirect("pricing.php?action=edit&id={$id}");
        }

        // Update package
        if ($this->servicePackageModel->update($id, $data)) {
            logActivity('Service package updated', "Package ID: {$id}, Name: {$data['name']}");
            $_SESSION['success'] = 'Service package updated successfully';
        } else {
            $_SESSION['errors'] = ['Failed to update service package'];
        }

        redirect('pricing.php');
    }

    /**
     * Delete service package (AJAX)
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
            echo json_encode(['success' => false, 'message' => 'Invalid package ID']);
            exit;
        }

        $package = $this->servicePackageModel->getById($id);
        if (!$package) {
            echo json_encode(['success' => false, 'message' => 'Service package not found']);
            exit;
        }

        if ($this->servicePackageModel->delete($id)) {
            logActivity('Service package deleted', "Package ID: {$id}, Name: {$package['name']}");
            echo json_encode(['success' => true, 'message' => 'Service package deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete service package']);
        }
    }

    /**
     * Toggle active status (AJAX)
     */
    public function toggleActive() {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid package ID']);
            exit;
        }

        $package = $this->servicePackageModel->getById($id);
        if (!$package) {
            echo json_encode(['success' => false, 'message' => 'Service package not found']);
            exit;
        }

        if ($this->servicePackageModel->toggleActive($id)) {
            $newStatus = $package['is_active'] ? 'deactivated' : 'activated';
            logActivity('Service package status changed', "Package ID: {$id}, Status: {$newStatus}");
            echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update status']);
        }
    }

    /**
     * Validate service package data
     */
    private function validatePackageData($data, $excludeId = null) {
        $errors = [];

        if (empty($data['name'])) {
            $errors[] = 'Package name is required';
        }

        if ($data['price'] < 0) {
            $errors[] = 'Price cannot be negative';
        }

        if (empty($data['vehicle_type']) || !in_array($data['vehicle_type'], ['car', 'motorcycle'])) {
            $errors[] = 'Valid vehicle type is required';
        }

        if ($data['duration_minutes'] < 1) {
            $errors[] = 'Duration must be at least 1 minute';
        }

        return $errors;
    }
}
?>
