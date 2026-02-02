<?php
/**
 * Loyalty Controller
 * Handles loyalty program operations
 */
class LoyaltyController {
    private $loyaltyModel;
    private $vehicleModel;

    public function __construct() {
        $this->loyaltyModel = new Loyalty();
        $this->vehicleModel = new Vehicle();
    }

    /**
     * Show loyalty members list
     */
    public function index() {
        requireLogin();

        $page = (int) ($_GET['page'] ?? 1);
        $search = sanitize($_GET['search'] ?? '');
        $rank = sanitize($_GET['rank'] ?? '');

        $filters = [];
        if (!empty($search)) $filters['search'] = $search;
        if (!empty($rank)) $filters['rank'] = $rank;

        $members = $this->loyaltyModel->getAll($page, ITEMS_PER_PAGE, $filters);
        $totalCount = $this->loyaltyModel->getTotalCount($filters);
        $totalPages = ceil($totalCount / ITEMS_PER_PAGE);

        $stats = $this->loyaltyModel->getStats();

        include 'app/views/loyalty.php';
    }

    /**
     * Show add member form
     */
    public function add() {
        requireLogin();

        include 'app/views/loyalty_form.php';
    }

    /**
     * Create new member
     */
    public function create() {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('loyalty.php');
        }

        $data = [
            'phone' => sanitize($_POST['phone'] ?? ''),
            'email' => sanitize($_POST['email'] ?? ''),
            'name' => sanitize($_POST['name'] ?? ''),
            'total_points' => (int) ($_POST['total_points'] ?? 0)
        ];

        // Validation
        $errors = $this->validateMemberData($data);
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['old_data'] = $data;
            redirect('loyalty.php?action=add');
        }

        // Check if phone already exists
        if ($this->loyaltyModel->getByPhone($data['phone'])) {
            $_SESSION['errors'] = ['Phone number already exists'];
            $_SESSION['old_data'] = $data;
            redirect('loyalty.php?action=add');
        }

        // Calculate rank
        $data['rank'] = calculateLoyaltyRank($data['total_points']);

        // Create member
        $memberId = $this->loyaltyModel->create($data);

        if ($memberId) {
            logActivity('Loyalty member created', "Member ID: {$memberId}, Phone: {$data['phone']}");
            $_SESSION['success'] = 'Loyalty member created successfully';
            redirect('loyalty.php');
        } else {
            $_SESSION['errors'] = ['Failed to create member'];
            $_SESSION['old_data'] = $data;
            redirect('loyalty.php?action=add');
        }
    }

    /**
     * Show edit member form
     */
    public function edit() {
        requireLogin();

        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            redirect('loyalty.php');
        }

        $member = $this->loyaltyModel->getById($id);
        if (!$member) {
            $_SESSION['errors'] = ['Member not found'];
            redirect('loyalty.php');
        }

        include 'app/views/loyalty_form.php';
    }

    /**
     * Update member
     */
    public function update() {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('loyalty.php');
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            redirect('loyalty.php');
        }

        $data = [
            'phone' => sanitize($_POST['phone'] ?? ''),
            'email' => sanitize($_POST['email'] ?? ''),
            'name' => sanitize($_POST['name'] ?? ''),
            'total_points' => (int) ($_POST['total_points'] ?? 0)
        ];

        // Validation
        $errors = $this->validateMemberData($data, $id);
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['old_data'] = $data;
            redirect("loyalty.php?action=edit&id={$id}");
        }

        // Check if phone already exists (excluding current member)
        $existing = $this->loyaltyModel->getByPhone($data['phone']);
        if ($existing && $existing['id'] != $id) {
            $_SESSION['errors'] = ['Phone number already exists'];
            $_SESSION['old_data'] = $data;
            redirect("loyalty.php?action=edit&id={$id}");
        }

        // Calculate rank
        $data['rank'] = calculateLoyaltyRank($data['total_points']);

        // Update member
        if ($this->loyaltyModel->update($id, $data)) {
            logActivity('Loyalty member updated', "Member ID: {$id}, Phone: {$data['phone']}");
            $_SESSION['success'] = 'Member updated successfully';
        } else {
            $_SESSION['errors'] = ['Failed to update member'];
        }

        redirect('loyalty.php');
    }

    /**
     * Add points to member (AJAX)
     */
    public function addPoints() {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            exit;
        }

        $memberId = (int) ($_POST['member_id'] ?? 0);
        $points = (int) ($_POST['points'] ?? 0);
        $description = sanitize($_POST['description'] ?? '');
        $vehicleId = (int) ($_POST['vehicle_id'] ?? 0);

        if ($memberId <= 0 || $points <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid data']);
            exit;
        }

        if ($this->loyaltyModel->addPoints($memberId, $points, $description, $vehicleId)) {
            logActivity('Points added', "Member ID: {$memberId}, Points: {$points}");
            echo json_encode(['success' => true, 'message' => 'Points added successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to add points']);
        }
    }

    /**
     * Redeem points (AJAX)
     */
    public function redeemPoints() {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            exit;
        }

        $memberId = (int) ($_POST['member_id'] ?? 0);
        $points = (int) ($_POST['points'] ?? 0);
        $type = sanitize($_POST['type'] ?? '');
        $description = sanitize($_POST['description'] ?? '');

        if ($memberId <= 0 || $points <= 0 || empty($type)) {
            echo json_encode(['success' => false, 'message' => 'Invalid data']);
            exit;
        }

        $member = $this->loyaltyModel->getById($memberId);
        if (!$member) {
            echo json_encode(['success' => false, 'message' => 'Member not found']);
            exit;
        }

        if ($member['total_points'] < $points) {
            echo json_encode(['success' => false, 'message' => 'Insufficient points']);
            exit;
        }

        if ($this->loyaltyModel->redeemPoints($memberId, $points, $type, $description)) {
            logActivity('Points redeemed', "Member ID: {$memberId}, Points: {$points}, Type: {$type}");
            echo json_encode(['success' => true, 'message' => 'Points redeemed successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to redeem points']);
        }
    }

    /**
     * Get points history (AJAX)
     */
    public function getHistory() {
        requireLogin();

        $memberId = (int) ($_GET['member_id'] ?? 0);
        $page = (int) ($_GET['page'] ?? 1);

        if ($memberId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid member ID']);
            exit;
        }

        $history = $this->loyaltyModel->getHistory($memberId, $page, 10);
        $totalCount = $this->loyaltyModel->getHistoryCount($memberId);
        $totalPages = ceil($totalCount / 10);

        echo json_encode([
            'success' => true,
            'history' => $history,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => $totalPages,
                'total_count' => $totalCount
            ]
        ]);
    }

    /**
     * Delete member (AJAX)
     */
    public function deleteMember() {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid member ID']);
            exit;
        }

        $member = $this->loyaltyModel->getById($id);
        if (!$member) {
            echo json_encode(['success' => false, 'message' => 'Member not found']);
            exit;
        }

        if ($this->loyaltyModel->delete($id)) {
            logActivity('Loyalty member deleted', "Member ID: {$id}, Phone: {$member['phone']}");
            echo json_encode(['success' => true, 'message' => 'Member deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete member']);
        }
    }

    /**
     * Auto-add points when vehicle is completed
     */
    public function autoAddPoints($vehicleId) {
        $vehicle = $this->vehicleModel->getById($vehicleId);
        if (!$vehicle || $vehicle['status'] !== 'completed') return;

        // Try to find member by phone or email
        $member = null;
        if (!empty($vehicle['contact_number'])) {
            $member = $this->loyaltyModel->getByPhone($vehicle['contact_number']);
        }
        if (!$member && !empty($vehicle['email'])) {
            $member = $this->loyaltyModel->getByEmail($vehicle['email']);
        }

        if (!$member) {
            // Create new member
            $memberData = [
                'phone' => $vehicle['contact_number'],
                'email' => $vehicle['email'],
                'name' => $vehicle['owner_name'],
                'total_points' => POINTS_PER_WASH
            ];
            $memberData['rank'] = calculateLoyaltyRank($memberData['total_points']);
            $memberId = $this->loyaltyModel->create($memberData);

            if ($memberId) {
                $this->loyaltyModel->addPoints($memberId, POINTS_PER_WASH, 'Vehicle wash completed', $vehicleId);
            }
        } else {
            // Add points to existing member
            $points = POINTS_PER_WASH;
            if ($vehicle['service_package_id']) {
                $points += POINTS_FOR_PREMIUM; // Bonus for premium services
            }
            $this->loyaltyModel->addPoints($member['id'], $points, 'Vehicle wash completed', $vehicleId);
        }
    }

    /**
     * Get member by ID (for AJAX)
     */
    public function getMemberById() {
        requireLogin();

        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid member ID']);
            exit;
        }

        $member = $this->loyaltyModel->getById($id);
        if (!$member) {
            echo json_encode(['success' => false, 'message' => 'Member not found']);
            exit;
        }

        echo json_encode(['success' => true, 'member' => $member]);
    }

    /**
     * Validate member data
     */
    private function validateMemberData($data, $excludeId = null) {
        $errors = [];

        if (empty($data['phone'])) {
            $errors[] = 'Phone number is required';
        }

        if (empty($data['name'])) {
            $errors[] = 'Name is required';
        }

        if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email address is required';
        }

        if ($data['total_points'] < 0) {
            $errors[] = 'Points cannot be negative';
        }

        return $errors;
    }
}
?>
