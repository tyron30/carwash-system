<?php
// Car & Motorcycle Wash Management System Configuration

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'carwash_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Application Configuration
define('APP_NAME', 'Car & Motorcycle Wash Management System');
define('APP_URL', 'http://localhost/Carwash%20System');
define('APP_VERSION', '1.0.0');

// Security Configuration
define('SESSION_LIFETIME', 3600); // 1 hour
define('PASSWORD_MIN_LENGTH', 8);

// SMS Configuration (Twilio Example)
define('SMS_ENABLED', false);
define('TWILIO_SID', 'your_twilio_sid');
define('TWILIO_TOKEN', 'your_twilio_token');
define('TWILIO_FROM', '+1234567890');

// Email Configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your_email@gmail.com');
define('SMTP_PASS', 'your_app_password');
define('FROM_EMAIL', 'noreply@carwash.com');
define('FROM_NAME', APP_NAME);

// Loyalty Configuration
define('POINTS_PER_WASH', 10);
define('POINTS_FOR_PREMIUM', 20);
define('BRONZE_THRESHOLD', 100);
define('SILVER_THRESHOLD', 250);
define('GOLD_THRESHOLD', 500);

// QR Code Configuration
define('QR_CODE_SIZE', 300);
define('QR_CODE_MARGIN', 4);

// Pagination
define('ITEMS_PER_PAGE', 25);

// Timezone
date_default_timezone_set('Asia/Manila');

// Error Reporting (set to false in production)
ini_set('display_errors', true);
error_reporting(E_ALL);

// Autoload classes
spl_autoload_register(function ($class_name) {
    $paths = [
        __DIR__ . '/app/models/',
        __DIR__ . '/app/controllers/',
        __DIR__ . '/includes/'
    ];

    foreach ($paths as $path) {
        $file = $path . $class_name . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Start session
if (session_status() == PHP_SESSION_NONE) {
    session_set_cookie_params(SESSION_LIFETIME);
    session_start();
}

// Database Connection Function
function getDB() {
    static $db = null;
    if ($db === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $db = new PDO($dsn, DB_USER, DB_PASS);
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        } catch (PDOException $e) {
            die('Database connection failed: ' . $e->getMessage());
        }
    }
    return $db;
}

// Helper Functions
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function isLoggedIn() {
    return isset($_SESSION['admin_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    return $_SESSION['admin_username'] ?? 'Admin';
}

function logActivity($action, $details = '') {
    if (!isLoggedIn()) return;

    $db = getDB();
    $stmt = $db->prepare("INSERT INTO activity_logs (admin_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->execute([
        $_SESSION['admin_id'],
        $action,
        $details,
        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ]);
}

function generateQRCode($data) {
    // Using Google Charts API for QR generation (free alternative)
    $size = QR_CODE_SIZE;
    $url = "https://chart.googleapis.com/chart?chs={$size}x{$size}&cht=qr&chl=" . urlencode($data);
    return $url;
}

function sendSMS($phone, $message) {
    if (!SMS_ENABLED) return false;

    // Twilio example
    try {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.twilio.com/2010-04-01/Accounts/" . TWILIO_SID . "/Messages.json");
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'From' => TWILIO_FROM,
            'To' => $phone,
            'Body' => $message
        ]));
        curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
        curl_setopt($ch, CURLOPT_USERPWD, TWILIO_SID . ":" . TWILIO_TOKEN);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);

        $result = json_decode($response, true);
        return isset($result['sid']);
    } catch (Exception $e) {
        return false;
    }
}

function sendEmail($to, $subject, $message, $isHTML = true) {
    $headers = "From: " . FROM_NAME . " <" . FROM_EMAIL . ">\r\n";
    if ($isHTML) {
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    }

    return mail($to, $subject, $message, $headers);
}

function formatCurrency($amount) {
    return '₱' . number_format($amount, 2);
}

function formatDate($date, $format = 'M d, Y') {
    return date($format, strtotime($date));
}

function getStatusBadge($status) {
    $badges = [
        'initialized' => 'bg-blue-100 text-blue-800',
        'in_progress' => 'bg-yellow-100 text-yellow-800',
        'on_hold' => 'bg-orange-100 text-orange-800',
        'completed' => 'bg-green-100 text-green-800',
        'dispatched' => 'bg-purple-100 text-purple-800',
        'pending' => 'bg-gray-100 text-gray-800',
        'approved' => 'bg-green-100 text-green-800',
        'rejected' => 'bg-red-100 text-red-800'
    ];
    return $badges[$status] ?? 'bg-gray-100 text-gray-800';
}

function getVehicleTypeIcon($type) {
    return $type === 'car' ? 'fas fa-car' : 'fas fa-motorcycle';
}

function calculateLoyaltyRank($points) {
    if ($points >= GOLD_THRESHOLD) return 'gold';
    if ($points >= SILVER_THRESHOLD) return 'silver';
    return 'bronze';
}

function getLoyaltyRankBadge($rank) {
    $badges = [
        'bronze' => 'bg-yellow-100 text-yellow-800',
        'silver' => 'bg-gray-100 text-gray-800',
        'gold' => 'bg-yellow-400 text-yellow-900',
        'platinum' => 'bg-purple-100 text-purple-800'
    ];
    return $badges[$rank] ?? 'bg-gray-100 text-gray-800';
}
?>
