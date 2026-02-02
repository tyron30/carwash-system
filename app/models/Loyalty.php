<?php
/**
 * Loyalty Model
 */
class Loyalty {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Get loyalty member by ID
     */
    public function getById($id) {
        $sql = "SELECT * FROM loyalty_members WHERE id = ? LIMIT 1";
        return $this->db->fetch($sql, [$id]);
    }

    /**
     * Get member by phone
     */
    public function getByPhone($phone) {
        $sql = "SELECT * FROM loyalty_members WHERE phone = ? LIMIT 1";
        return $this->db->fetch($sql, [$phone]);
    }

    /**
     * Get member by email
     */
    public function getByEmail($email) {
        $sql = "SELECT * FROM loyalty_members WHERE email = ? LIMIT 1";
        return $this->db->fetch($sql, [$email]);
    }

    /**
     * Get all loyalty members with pagination
     */
    public function getAll($page = 1, $limit = ITEMS_PER_PAGE, $filters = []) {
        $offset = ($page - 1) * $limit;
        $params = [];
        $where = [];

        if (!empty($filters['rank'])) {
            $where[] = "rank = ?";
            $params[] = $filters['rank'];
        }

        if (!empty($filters['search'])) {
            $where[] = "(name LIKE ? OR phone LIKE ? OR email LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params = array_merge($params, [$search, $search, $search]);
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT * FROM loyalty_members {$whereClause}
                ORDER BY total_points DESC, created_at DESC LIMIT ? OFFSET ?";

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

        if (!empty($filters['rank'])) {
            $where[] = "rank = ?";
            $params[] = $filters['rank'];
        }

        if (!empty($filters['search'])) {
            $where[] = "(name LIKE ? OR phone LIKE ? OR email LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params = array_merge($params, [$search, $search, $search]);
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        $sql = "SELECT COUNT(*) FROM loyalty_members {$whereClause}";

        return $this->db->fetchColumn($sql, $params);
    }

    /**
     * Create new loyalty member
     */
    public function create($data) {
        $sql = "INSERT INTO loyalty_members (phone, email, name, total_points, rank)
                VALUES (?, ?, ?, ?, ?)";

        return $this->db->insert($sql, [
            $data['phone'],
            $data['email'] ?? null,
            $data['name'],
            $data['total_points'] ?? 0,
            $data['rank'] ?? 'bronze'
        ]);
    }

    /**
     * Update loyalty member
     */
    public function update($id, $data) {
        $fields = [];
        $params = [];

        $updatableFields = ['phone', 'email', 'name', 'total_points', 'rank'];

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
        $sql = "UPDATE loyalty_members SET " . implode(', ', $fields) . " WHERE id = ?";
        return $this->db->execute($sql, $params);
    }

    /**
     * Delete loyalty member
     */
    public function delete($id) {
        // Delete points history first
        $this->db->execute("DELETE FROM loyalty_points WHERE member_id = ?", [$id]);

        // Delete member
        $sql = "DELETE FROM loyalty_members WHERE id = ?";
        return $this->db->execute($sql, [$id]);
    }

    /**
     * Add points to member
     */
    public function addPoints($memberId, $points, $description = '', $vehicleId = null) {
        $this->db->beginTransaction();

        try {
            // Add points record
            $sql = "INSERT INTO loyalty_points (member_id, points, type, description, vehicle_id)
                    VALUES (?, ?, 'earned', ?, ?)";

            $this->db->insert($sql, [$memberId, $points, $description, $vehicleId]);

            // Update member total points
            $sql = "UPDATE loyalty_members SET total_points = total_points + ? WHERE id = ?";
            $this->db->execute($sql, [$points, $memberId]);

            // Update rank
            $member = $this->getById($memberId);
            $newRank = calculateLoyaltyRank($member['total_points'] + $points);
            $this->db->execute("UPDATE loyalty_members SET rank = ? WHERE id = ?", [$newRank, $memberId]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            return false;
        }
    }

    /**
     * Redeem points
     */
    public function redeemPoints($memberId, $points, $type, $description = '') {
        $this->db->beginTransaction();

        try {
            // Check if member has enough points
            $member = $this->getById($memberId);
            if (!$member || $member['total_points'] < $points) {
                $this->db->rollback();
                return false;
            }

            // Add redemption record
            $sql = "INSERT INTO loyalty_points (member_id, points, type, description)
                    VALUES (?, ?, 'redeemed', ?)";

            $this->db->insert($sql, [$memberId, $points, $description]);

            // Update member total points
            $sql = "UPDATE loyalty_members SET total_points = total_points - ? WHERE id = ?";
            $this->db->execute($sql, [$points, $memberId]);

            // Update rank
            $newRank = calculateLoyaltyRank($member['total_points'] - $points);
            $this->db->execute("UPDATE loyalty_members SET rank = ? WHERE id = ?", [$newRank, $memberId]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            return false;
        }
    }

    /**
     * Get points history
     */
    public function getHistory($memberId, $page = 1, $limit = 10) {
        $offset = ($page - 1) * $limit;

        $sql = "SELECT lp.*, v.plate_number
                FROM loyalty_points lp
                LEFT JOIN vehicles v ON lp.vehicle_id = v.id
                WHERE lp.member_id = ?
                ORDER BY lp.created_at DESC LIMIT ? OFFSET ?";

        return $this->db->fetchAll($sql, [$memberId, $limit, $offset]);
    }

    /**
     * Get history count
     */
    public function getHistoryCount($memberId) {
        $sql = "SELECT COUNT(*) FROM loyalty_points WHERE member_id = ?";
        return $this->db->fetchColumn($sql, [$memberId]);
    }

    /**
     * Get loyalty statistics
     */
    public function getStats() {
        // Get member stats
        $memberStats = $this->db->fetch("
            SELECT
                COUNT(*) as total_members,
                AVG(total_points) as avg_points,
                SUM(total_points) as current_total_points,
                COUNT(CASE WHEN rank = 'gold' THEN 1 END) as gold_members,
                COUNT(CASE WHEN rank = 'silver' THEN 1 END) as silver_members,
                COUNT(CASE WHEN rank = 'bronze' THEN 1 END) as bronze_members
            FROM loyalty_members
        ");

        // Get points transaction stats
        $pointsStats = $this->db->fetch("
            SELECT
                SUM(CASE WHEN type = 'earned' THEN points ELSE 0 END) as total_points_issued,
                SUM(CASE WHEN type = 'redeemed' THEN points ELSE 0 END) as total_points_redeemed
            FROM loyalty_points
        ");

        return array_merge($memberStats, $pointsStats);
    }

    /**
     * Get top members by points
     */
    public function getTopMembers($limit = 10) {
        $sql = "SELECT * FROM loyalty_members ORDER BY total_points DESC LIMIT ?";
        return $this->db->fetchAll($sql, [$limit]);
    }

    /**
     * Check if phone exists
     */
    public function phoneExists($phone, $excludeId = null) {
        $sql = "SELECT COUNT(*) FROM loyalty_members WHERE phone = ?";
        $params = [$phone];

        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        return $this->db->fetchColumn($sql, $params) > 0;
    }

    /**
     * Check if email exists
     */
    public function emailExists($email, $excludeId = null) {
        $sql = "SELECT COUNT(*) FROM loyalty_members WHERE email = ?";
        $params = [$email];

        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        return $this->db->fetchColumn($sql, $params) > 0;
    }
}
?>
