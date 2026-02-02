<?php
/**
 * Appointment Model
 */
class Appointment {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Get appointment by ID
     */
    public function getById($id) {
        $sql = "SELECT a.*, sp.name as service_package_name, sp.price as package_price
                FROM appointments a
                LEFT JOIN service_packages sp ON a.service_package_id = sp.id
                WHERE a.id = ? LIMIT 1";
        return $this->db->fetch($sql, [$id]);
    }

    /**
     * Get all appointments with pagination
     */
    public function getAll($page = 1, $limit = ITEMS_PER_PAGE, $filters = []) {
        $offset = ($page - 1) * $limit;
        $params = [];
        $where = [];

        if (!empty($filters['status'])) {
            $where[] = "a.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['date_from'])) {
            $where[] = "a.preferred_date >= ?";
            $params[] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $where[] = "a.preferred_date <= ?";
            $params[] = $filters['date_to'];
        }

        if (!empty($filters['search'])) {
            $where[] = "(a.customer_name LIKE ? OR a.email LIKE ? OR a.phone LIKE ? OR a.plate_number LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params = array_merge($params, [$search, $search, $search, $search]);
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT a.*, sp.name as service_package_name, sp.price as package_price
                FROM appointments a
                LEFT JOIN service_packages sp ON a.service_package_id = sp.id
                {$whereClause}
                ORDER BY a.preferred_date ASC, a.preferred_time ASC
                LIMIT ? OFFSET ?";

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

        if (!empty($filters['date_from'])) {
            $where[] = "preferred_date >= ?";
            $params[] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $where[] = "preferred_date <= ?";
            $params[] = $filters['date_to'];
        }

        if (!empty($filters['search'])) {
            $where[] = "(customer_name LIKE ? OR email LIKE ? OR phone LIKE ? OR plate_number LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params = array_merge($params, [$search, $search, $search, $search]);
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        $sql = "SELECT COUNT(*) FROM appointments {$whereClause}";

        return $this->db->fetchColumn($sql, $params);
    }

    /**
     * Create new appointment
     */
    public function create($data) {
        $sql = "INSERT INTO appointments (customer_name, email, phone, vehicle_type, plate_number, service_package_id, preferred_date, preferred_time, status, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        return $this->db->insert($sql, [
            $data['customer_name'],
            $data['email'],
            $data['phone'],
            $data['vehicle_type'],
            $data['plate_number'],
            $data['service_package_id'] ?? null,
            $data['preferred_date'],
            $data['preferred_time'],
            $data['status'] ?? 'pending',
            $data['notes'] ?? null
        ]);
    }

    /**
     * Update appointment
     */
    public function update($id, $data) {
        $fields = [];
        $params = [];

        $updatableFields = ['customer_name', 'email', 'phone', 'vehicle_type', 'plate_number',
                          'service_package_id', 'preferred_date', 'preferred_time', 'status', 'notes', 'approved_by'];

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
        $sql = "UPDATE appointments SET " . implode(', ', $fields) . " WHERE id = ?";
        return $this->db->execute($sql, $params);
    }

    /**
     * Delete appointment
     */
    public function delete($id) {
        $sql = "DELETE FROM appointments WHERE id = ?";
        return $this->db->execute($sql, [$id]);
    }

    /**
     * Approve appointment
     */
    public function approve($id, $adminId) {
        $sql = "UPDATE appointments SET status = 'approved', approved_by = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
        return $this->db->execute($sql, [$adminId, $id]);
    }

    /**
     * Reject appointment
     */
    public function reject($id, $adminId) {
        $sql = "UPDATE appointments SET status = 'rejected', approved_by = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
        return $this->db->execute($sql, [$adminId, $id]);
    }

    /**
     * Convert appointment to vehicle
     */
    public function convertToVehicle($appointmentId) {
        $appointment = $this->getById($appointmentId);
        if (!$appointment || $appointment['status'] !== 'approved') {
            return false;
        }

        $vehicleModel = new Vehicle();
        $vehicleData = [
            'plate_number' => $appointment['plate_number'],
            'owner_name' => $appointment['customer_name'],
            'email' => $appointment['email'],
            'contact_number' => $appointment['phone'],
            'vehicle_type' => $appointment['vehicle_type'],
            'service_package_id' => $appointment['service_package_id'],
            'price' => $appointment['package_price'] ?? 0,
            'notes' => $appointment['notes'],
            'status' => 'initialized'
        ];

        $vehicleId = $vehicleModel->create($vehicleData);

        if ($vehicleId) {
            // Update appointment status to completed
            $this->update($appointmentId, ['status' => 'completed']);
        }

        return $vehicleId;
    }

    /**
     * Get appointments for calendar
     */
    public function getCalendarAppointments($startDate, $endDate) {
        $sql = "SELECT a.*, sp.name as service_package_name
                FROM appointments a
                LEFT JOIN service_packages sp ON a.service_package_id = sp.id
                WHERE a.preferred_date BETWEEN ? AND ?
                ORDER BY a.preferred_date, a.preferred_time";

        return $this->db->fetchAll($sql, [$startDate, $endDate]);
    }

    /**
     * Check for time conflicts
     */
    public function hasTimeConflict($date, $time, $excludeId = null) {
        $sql = "SELECT COUNT(*) FROM appointments WHERE preferred_date = ? AND preferred_time = ?";
        $params = [$date, $time];

        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        return $this->db->fetchColumn($sql, $params) > 0;
    }

    /**
     * Get today's appointments count
     */
    public function getTodayCount() {
        $today = date('Y-m-d');
        return $this->db->fetchColumn(
            "SELECT COUNT(*) FROM appointments WHERE preferred_date = ?", [$today]
        );
    }

    /**
     * Get pending appointments
     */
    public function getPending() {
        $sql = "SELECT a.*, sp.name as service_package_name
                FROM appointments a
                LEFT JOIN service_packages sp ON a.service_package_id = sp.id
                WHERE a.status = 'pending'
                ORDER BY a.preferred_date ASC, a.preferred_time ASC";
        return $this->db->fetchAll($sql);
    }
}
?>
