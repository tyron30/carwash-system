<?php
require_once '../config.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$loyaltyController = new LoyaltyController();

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'add_points':
        $loyaltyController->addPoints();
        break;
    case 'redeem_points':
        $loyaltyController->redeemPoints();
        break;
    case 'get_history':
        $loyaltyController->getHistory();
        break;
    case 'delete_member':
        $loyaltyController->deleteMember();
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>
