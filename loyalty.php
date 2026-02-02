<?php
require_once 'config.php';

// Handle AJAX requests
if (isset($_GET['ajax'])) {
    $loyaltyController = new LoyaltyController();

    switch ($_GET['ajax']) {
        case 'add_points':
            $loyaltyController->addPoints();
            exit;
        case 'redeem_points':
            $loyaltyController->redeemPoints();
            exit;
        case 'get_history':
            $loyaltyController->getHistory();
            exit;
        case 'get_member':
            $loyaltyController->getMemberById();
            exit;
        case 'delete_member':
            $loyaltyController->deleteMember();
            exit;
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loyaltyController = new LoyaltyController();
    $action = $_GET['action'] ?? '';

    switch ($action) {
        case 'create':
            $loyaltyController->create();
            exit;
        case 'update':
            $loyaltyController->update();
            exit;
    }
}

// Handle regular page requests
$loyaltyController = new LoyaltyController();
$action = $_GET['action'] ?? 'index';

switch ($action) {
    case 'add':
        $loyaltyController->add();
        break;
    case 'edit':
        $loyaltyController->edit();
        break;
    default:
        $loyaltyController->index();
        break;
}
