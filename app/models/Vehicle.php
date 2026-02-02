<?php
/**
 * Vehicle Model
 */
class Vehicle {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Get vehicle by ID
     */
    public function getById($id) {
        $sql = "SELECT v.*, sp.name as service_package_name, sp.price as package_price
                FROM vehicles v
                LEFT JOIN service_packages sp ON v.service_package_id = sp.id
                WHERE v.id = ? LIMIT 1";
        return $this->db->fetch($sql, [$id]);
    }

    /**
     * Get vehicle by plate number
     */
    public function getByPlateNumber($plateNumber) {
        $sql = "SELECT v.*, sp.name as service_package_name, sp.price as package_price
                FROM vehicles v
                LEFT JOIN service_packages sp ON v.service_package_id = sp.id
                WHERE v.plate_number = ? LIMIT 1";
        return $this->db->fetch($sql, [$plateNumber]);
    }

    /**
     * Get all vehicles with pagination
     */
    public function getAll($page = 1, $limit = ITEMS_PER_PAGE, $filters = []) {
        $offset = ($page - 1) * $limit;
        $params = [];
        $where = [];

        if (!empty($filters['status'])) {
            $where[] = "v.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['vehicle_type'])) {
            $where[] = "v.vehicle_type = ?";
            $params[] = $filters['vehicle_type'];
        }

        if (!empty($filters['date_from'])) {
            $where[] = "v.created_at >= ?";
            $params[] = $filters['date_from'] . ' 00:00:00';
        }

        if (!empty($filters['date_to'])) {
            $where[] = "v.created_at <= ?";
            $params[] = $filters['date_to'] . ' 23:59:59';
        }

        if (!empty($filters['search'])) {
            $where[] = "(v.plate_number LIKE ? OR v.owner_name LIKE ? OR v.contact_number LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params = array_merge($params, [$search, $search, $search]);
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT v.*, sp.name as service_package_name, sp.price as package_price
                FROM vehicles v
                LEFT JOIN service_packages sp ON v.service_package_id = sp.id
                {$whereClause}
                ORDER BY v.created_at DESC LIMIT ? OFFSET ?";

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

        if (!empty($filters['vehicle_type'])) {
            $where[] = "vehicle_type = ?";
            $params[] = $filters['vehicle_type'];
        }

        if (!empty($filters['date_from'])) {
            $where[] = "created_at >= ?";
            $params[] = $filters['date_from'] . ' 00:00:00';
        }

        if (!empty($filters['date_to'])) {
            $where[] = "created_at <= ?";
            $params[] = $filters['date_to'] . ' 23:59:59';
        }

        if (!empty($filters['search'])) {
            $where[] = "(plate_number LIKE ? OR owner_name LIKE ? OR contact_number LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params = array_merge($params, [$search, $search, $search]);
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        $sql = "SELECT COUNT(*) FROM vehicles {$whereClause}";

        return $this->db->fetchColumn($sql, $params);
    }

    /**
     * Create new vehicle
     */
    public function create($data) {
        $sql = "INSERT INTO vehicles (plate_number, owner_name, email, contact_number, vehicle_type, service_package_id, price, notes, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        return $this->db->insert($sql, [
            $data['plate_number'],
            $data['owner_name'],
            $data['email'] ?? null,
            $data['contact_number'] ?? null,
            $data['vehicle_type'],
            $data['service_package_id'] ?? null,
            $data['price'],
            $data['notes'] ?? null,
            $data['status'] ?? 'initialized'
        ]);
    }

    /**
     * Update vehicle
     */
    public function update($id, $data) {
        $fields = [];
        $params = [];

        $updatableFields = ['plate_number', 'owner_name', 'email', 'contact_number', 'vehicle_type',
                          'service_package_id', 'price', 'notes', 'status', 'employee_assigned',
                          'estimated_completion', 'qr_code'];

        foreach ($updatableFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "{$field} = ?";
                $params[] = $data[$field];
            }
        }

        if (empty($fields)) {
            return false;
        }

        $params[] = $id;
        $sql = "UPDATE vehicles SET " . implode(', ', $fields) . " WHERE id = ?";
        return $this->db->execute($sql, $params);
    }

    /**
     * Update vehicle status
     */
    public function updateStatus($id, $status, $adminId = null) {
        $sql = "UPDATE vehicles SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
        $result = $this->db->execute($sql, [$status, $id]);

        if ($result) {
            // Create notification
            $notificationModel = new Notification();
            $notificationModel->createStatusChangeNotification($id, $this->getById($id)['status'], $status);

            // Send SMS notification
            $this->sendStatusSMS($id, $status);

            // Log activity
            if ($adminId) {
                logActivity('Vehicle status updated', "Vehicle ID: {$id}, Status: {$status}");
            }
        }

        return $result;
    }

    /**
     * Delete vehicle
     */
    public function delete($id) {
        $sql = "DELETE FROM vehicles WHERE id = ?";
        return $this->db->execute($sql, [$id]);
    }

    /**
     * Get vehicles by status
     */
    public function getByStatus($status) {
        $sql = "SELECT v.*, sp.name as service_package_name
                FROM vehicles v
                LEFT JOIN service_packages sp ON v.service_package_id = sp.id
                WHERE v.status = ? ORDER BY v.created_at ASC";
        return $this->db->fetchAll($sql, [$status]);
    }

    /**
     * Get dashboard statistics
     */
    public function getDashboardStats($today) {
        $sql = "SELECT
                    COUNT(*) as total_today,
                    SUM(CASE WHEN vehicle_type = 'car' THEN 1 ELSE 0 END) as cars_today,
                    SUM(CASE WHEN vehicle_type = 'motorcycle' THEN 1 ELSE 0 END) as motorcycles_today
                FROM vehicles
                WHERE DATE(created_at) = ?";
        return $this->db->fetch($sql, [$today]);
    }

    /**
     * Get monthly income data
     */
    public function getMonthlyIncome($months = 12) {
        $sql = "SELECT
                    DATE_FORMAT(created_at, '%Y-%m') as month,
                    SUM(price) as income,
                    COUNT(*) as count
                FROM vehicles
                WHERE status IN ('completed', 'dispatched')
                AND created_at >= DATE_SUB(NOW(), INTERVAL ? MONTH)
                GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                ORDER BY month ASC";

        return $this->db->fetchAll($sql, [$months]);
    }

    /**
     * Send status update SMS
     */
    private function sendStatusSMS($vehicleId, $status) {
        $vehicle = $this->getById($vehicleId);
        if (!$vehicle || empty($vehicle['contact_number'])) return;

        $statusMessages = [
            'initialized' => 'Your vehicle has been registered for washing.',
            'in_progress' => 'Your vehicle wash has started.',
            'on_hold' => 'Your vehicle wash is currently on hold.',
            'completed' => 'Your vehicle wash has been completed.',
            'dispatched' => 'Your vehicle is ready for pickup.'
        ];

        $message = "CarWash Update: {$vehicle['plate_number']} - " . ($statusMessages[$status] ?? 'Status updated');
        $message .= "\nTrack: " . APP_URL . "/track.php?id={$vehicleId}";

        sendSMS($vehicle['contact_number'], $message);
    }

    /**
     * Search vehicles by plate number
     */
    public function searchByPlate($plateNumber) {
        $sql = "SELECT v.*, sp.name as service_package_name
                FROM vehicles v
                LEFT JOIN service_packages sp ON v.service_package_id = sp.id
                WHERE v.plate_number LIKE ? LIMIT 1";
        return $this->db->fetch($sql, ['%' . $plateNumber . '%']);
    }
}
?>
