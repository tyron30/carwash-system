<?php
/**
 * Activity Log Model
 */
class ActivityLog {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Get activity log by ID
     */
    public function getById($id) {
        $sql = "SELECT al.*, a.username FROM activity_logs al
                LEFT JOIN admins a ON al.admin_id = a.id
                WHERE al.id = ? LIMIT 1";
        return $this->db->fetch($sql, [$id]);
    }

    /**
     * Get all activity logs
     */
    public function getAll($page = 1, $limit = ITEMS_PER_PAGE, $filters = []) {
        $offset = ($page - 1) * $limit;
        $params = [];
        $where = [];

        if (!empty($filters['admin_id'])) {
            $where[] = "al.admin_id = ?";
            $params[] = $filters['admin_id'];
        }

        if (!empty($filters['action'])) {
            $where[] = "al.action LIKE ?";
            $params[] = '%' . $filters['action'] . '%';
        }

        if (!empty($filters['date_from'])) {
            $where[] = "al.created_at >= ?";
            $params[] = $filters['date_from'] . ' 00:00:00';
        }

        if (!empty($filters['date_to'])) {
            $where[] = "al.created_at <= ?";
            $params[] = $filters['date_to'] . ' 23:59:59';
        }

        if (!empty($filters['ip_address'])) {
            $where[] = "al.ip_address LIKE ?";
            $params[] = '%' . $filters['ip_address'] . '%';
        }

        if (!empty($filters['search'])) {
            $where[] = "(al.action LIKE ? OR al.details LIKE ? OR a.username LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params = array_merge($params, [$search, $search, $search]);
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT al.*, a.username FROM activity_logs al
                LEFT JOIN admins a ON al.admin_id = a.id
                {$whereClause}
                ORDER BY al.created_at DESC LIMIT ? OFFSET ?";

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

        if (!empty($filters['admin_id'])) {
            $where[] = "al.admin_id = ?";
            $params[] = $filters['admin_id'];
        }

        if (!empty($filters['action'])) {
            $where[] = "al.action LIKE ?";
            $params[] = '%' . $filters['action'] . '%';
        }

        if (!empty($filters['date_from'])) {
            $where[] = "al.created_at >= ?";
            $params[] = $filters['date_from'] . ' 00:00:00';
        }

        if (!empty($filters['date_to'])) {
            $where[] = "al.created_at <= ?";
            $params[] = $filters['date_to'] . ' 23:59:59';
        }

        if (!empty($filters['ip_address'])) {
            $where[] = "al.ip_address LIKE ?";
            $params[] = '%' . $filters['ip_address'] . '%';
        }

        if (!empty($filters['search'])) {
            $where[] = "(al.action LIKE ? OR al.details LIKE ? OR a.username LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params = array_merge($params, [$search, $search, $search]);
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        $sql = "SELECT COUNT(*) FROM activity_logs al LEFT JOIN admins a ON al.admin_id = a.id {$whereClause}";

        return $this->db->fetchColumn($sql, $params);
    }

    /**
     * Log activity
     */
    public function log($adminId, $action, $details = '', $ipAddress = null) {
        $ip = $ipAddress ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $sql = "INSERT INTO activity_logs (admin_id, action, details, ip_address) VALUES (?, ?, ?, ?)";

        return $this->db->insert($sql, [$adminId, $action, $details, $ip]);
    }

    /**
     * Get recent activities
     */
    public function getRecent($limit = 20) {
        $sql = "SELECT al.*, a.username FROM activity_logs al
                LEFT JOIN admins a ON al.admin_id = a.id
                ORDER BY al.created_at DESC LIMIT ?";

        return $this->db->fetchAll($sql, [$limit]);
    }

    /**
     * Get activity statistics
     */
    public function getStats($days = 30) {
        $sql = "SELECT
                    COUNT(*) as total_activities,
                    COUNT(DISTINCT admin_id) as active_admins,
                    action,
                    COUNT(*) as action_count
                FROM activity_logs
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
                GROUP BY action
                ORDER BY action_count DESC";

        return $this->db->fetchAll($sql, [$days]);
    }

    /**
     * Delete old logs
     */
    public function deleteOldLogs($days = 365) {
        $sql = "DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)";
        return $this->db->execute($sql, [$days]);
    }

    /**
     * Get unique actions
     */
    public function getUniqueActions() {
        $sql = "SELECT DISTINCT action FROM activity_logs ORDER BY action";
        $results = $this->db->fetchAll($sql);
        return array_column($results, 'action');
    }

    /**
     * Get admin activity summary
     */
    public function getAdminActivitySummary($adminId, $days = 30) {
        $sql = "SELECT
                    COUNT(*) as total_actions,
                    MIN(created_at) as first_activity,
                    MAX(created_at) as last_activity
                FROM activity_logs
                WHERE admin_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)";

        return $this->db->fetch($sql, [$adminId, $days]);
    }
}
?>
