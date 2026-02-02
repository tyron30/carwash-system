<?php
/**
 * Admin Model
 */
class Admin {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Get admin by ID
     */
    public function getById($id) {
        $sql = "SELECT id, username, email, role, created_at, updated_at FROM admins WHERE id = ? LIMIT 1";
        return $this->db->fetch($sql, [$id]);
    }

    /**
     * Get admin by username
     */
    public function getByUsername($username) {
        $sql = "SELECT id, username, email, role, created_at, updated_at FROM admins WHERE username = ? LIMIT 1";
        return $this->db->fetch($sql, [$username]);
    }

    /**
     * Get all admins
     */
    public function getAll() {
        $sql = "SELECT id, username, email, role, created_at FROM admins ORDER BY created_at DESC";
        return $this->db->fetchAll($sql);
    }

    /**
     * Create new admin
     */
    public function create($data) {
        $sql = "INSERT INTO admins (username, password, email, role) VALUES (?, ?, ?, ?)";
        return $this->db->insert($sql, [
            $data['username'],
            password_hash($data['password'], PASSWORD_DEFAULT),
            $data['email'],
            $data['role'] ?? 'admin'
        ]);
    }

    /**
     * Update admin
     */
    public function update($id, $data) {
        $fields = [];
        $params = [];

        if (isset($data['username'])) {
            $fields[] = "username = ?";
            $params[] = $data['username'];
        }

        if (isset($data['email'])) {
            $fields[] = "email = ?";
            $params[] = $data['email'];
        }

        if (isset($data['role'])) {
            $fields[] = "role = ?";
            $params[] = $data['role'];
        }

        if (isset($data['password'])) {
            $fields[] = "password = ?";
            $params[] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        if (empty($fields)) {
            return false;
        }

        $params[] = $id;
        $sql = "UPDATE admins SET " . implode(', ', $fields) . " WHERE id = ?";
        return $this->db->execute($sql, $params);
    }

    /**
     * Delete admin
     */
    public function delete($id) {
        $sql = "DELETE FROM admins WHERE id = ?";
        return $this->db->execute($sql, [$id]);
    }

    /**
     * Check if username exists
     */
    public function usernameExists($username, $excludeId = null) {
        $sql = "SELECT COUNT(*) FROM admins WHERE username = ?";
        $params = [$username];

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
        $sql = "SELECT COUNT(*) FROM admins WHERE email = ?";
        $params = [$email];

        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        return $this->db->fetchColumn($sql, $params) > 0;
    }
}
?>
