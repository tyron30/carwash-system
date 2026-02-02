<?php
class Auth {
    private $db;

    public function __construct() {
        $this->db = getDB();
    }

    /**
     * Attempt to log in a user
     */
    public function login($username, $password, $remember = false) {
        try {
            // Get admin by username
            $stmt = $this->db->prepare("SELECT * FROM admins WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if (!$admin) {
                return false;
            }

            // Verify password
            if (!password_verify($password, $admin['password'])) {
                return false;
            }

            // Check if admin is active (you can add an active field later)
            // For now, assume all admins are active

            // Set session data
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_email'] = $admin['email'];
            $_SESSION['admin_role'] = $admin['role'];

            // Set remember me cookie if requested
            if ($remember) {
                $token = bin2hex(random_bytes(32));
                $expires = time() + (30 * 24 * 60 * 60); // 30 days

                // Store token in database (you might want to add a remember_tokens table)
                // For now, we'll just set a cookie
                setcookie('remember_token', $token, $expires, '/', '', false, true);
            }

            return $admin;
        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Log out the current user
     */
    public function logout() {
        // Clear session data
        $_SESSION = [];

        // Destroy session
        session_destroy();

        // Clear remember me cookie
        if (isset($_COOKIE['remember_token'])) {
            setcookie('remember_token', '', time() - 3600, '/');
        }

        return true;
    }

    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        return isset($_SESSION['admin_id']);
    }

    /**
     * Get current user data
     */
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }

        return [
            'id' => $_SESSION['admin_id'],
            'username' => $_SESSION['admin_username'],
            'email' => $_SESSION['admin_email'],
            'role' => $_SESSION['admin_role']
        ];
    }

    /**
     * Check if current user has specific role
     */
    public function hasRole($role) {
        $user = $this->getCurrentUser();
        return $user && $user['role'] === $role;
    }

    /**
     * Require authentication for protected pages
     */
    public function requireAuth() {
        if (!$this->isLoggedIn()) {
            header('Location: login.php');
            exit;
        }
    }

    /**
     * Require specific role for protected pages
     */
    public function requireRole($role) {
        $this->requireAuth();

        if (!$this->hasRole($role)) {
            // You might want to show an access denied page
            header('Location: dashboard.php');
            exit;
        }
    }

    /**
     * Change password for current user
     */
    public function changePassword($currentPassword, $newPassword) {
        $user = $this->getCurrentUser();
        if (!$user) {
            return false;
        }

        try {
            // Verify current password
            $stmt = $this->db->prepare("SELECT password FROM admins WHERE id = ?");
            $stmt->execute([$user['id']]);
            $admin = $stmt->fetch();

            if (!password_verify($currentPassword, $admin['password'])) {
                return false;
            }

            // Hash new password
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

            // Update password
            $stmt = $this->db->prepare("UPDATE admins SET password = ? WHERE id = ?");
            $stmt->execute([$hashedPassword, $user['id']]);

            return true;
        } catch (Exception $e) {
            error_log("Password change error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if remember token is valid (for future implementation)
     */
    public function validateRememberToken($token) {
        // This would check against a remember_tokens table
        // For now, return false
        return false;
    }
}
?>
