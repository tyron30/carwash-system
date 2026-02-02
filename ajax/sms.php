<?php
require_once '../config.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$smsController = new SMSController();

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'send':
        $smsController->send();
        break;
    case 'resend':
        $smsController->resend();
        break;
    case 'get_logs':
        $smsController->getLogs();
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>
