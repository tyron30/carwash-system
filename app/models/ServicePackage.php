<?php
/**
 * Service Package Model
 */
class ServicePackage {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Get service package by ID
     */
    public function getById($id) {
        $sql = "SELECT * FROM service_packages WHERE id = ? LIMIT 1";
        return $this->db->fetch($sql, [$id]);
    }

    /**
     * Get all service packages
     */
    public function getAll($activeOnly = true) {
        $where = $activeOnly ? "WHERE is_active = TRUE" : "";
        $sql = "SELECT * FROM service_packages {$where} ORDER BY name ASC";
        return $this->db->fetchAll($sql);
    }

    /**
     * Get packages by vehicle type
     */
    public function getByVehicleType($vehicleType) {
        $sql = "SELECT * FROM service_packages WHERE vehicle_type = ? AND is_active = TRUE ORDER BY price ASC";
        return $this->db->fetchAll($sql, [$vehicleType]);
    }

    /**
     * Create new service package
     */
    public function create($data) {
        $sql = "INSERT INTO service_packages (name, description, price, vehicle_type, duration_minutes, is_active)
                VALUES (?, ?, ?, ?, ?, ?)";

        return $this->db->insert($sql, [
            $data['name'],
            $data['description'] ?? null,
            $data['price'],
            $data['vehicle_type'],
            $data['duration_minutes'] ?? 30,
            $data['is_active'] ?? true
        ]);
    }

    /**
     * Update service package
     */
    public function update($id, $data) {
        $fields = [];
        $params = [];

        $updatableFields = ['name', 'description', 'price', 'vehicle_type', 'duration_minutes', 'is_active'];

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
        $sql = "UPDATE service_packages SET " . implode(', ', $fields) . " WHERE id = ?";
        return $this->db->execute($sql, $params);
    }

    /**
     * Delete service package
     */
    public function delete($id) {
        $sql = "DELETE FROM service_packages WHERE id = ?";
        return $this->db->execute($sql, [$id]);
    }

    /**
     * Toggle active status
     */
    public function toggleActive($id) {
        $package = $this->getById($id);
        if (!$package) return false;

        $newStatus = !$package['is_active'];
        return $this->update($id, ['is_active' => $newStatus]);
    }

    /**
     * Check if name exists
     */
    public function nameExists($name, $excludeId = null) {
        $sql = "SELECT COUNT(*) FROM service_packages WHERE name = ?";
        $params = [$name];

        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        return $this->db->fetchColumn($sql, $params) > 0;
    }

    /**
     * Get package statistics
     */
    public function getStats() {
        $sql = "SELECT
                    COUNT(*) as total_packages,
                    COUNT(CASE WHEN is_active = TRUE THEN 1 END) as active_packages,
                    AVG(price) as avg_price,
                    MIN(price) as min_price,
                    MAX(price) as max_price
                FROM service_packages";

        return $this->db->fetch($sql);
    }

    /**
     * Get most popular packages
     */
    public function getPopularPackages($limit = 5) {
        $sql = "SELECT sp.*, COUNT(v.id) as usage_count
                FROM service_packages sp
                LEFT JOIN vehicles v ON sp.id = v.service_package_id
                WHERE sp.is_active = TRUE
                GROUP BY sp.id
                ORDER BY usage_count DESC
                LIMIT ?";

        return $this->db->fetchAll($sql, [$limit]);
    }
}
?>
