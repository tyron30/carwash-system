<?php
require_once '../config.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$vehicleController = new VehicleController();

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'list':
        $vehicleController->ajaxList();
        break;
    case 'update_status':
        $vehicleController->updateStatus();
        break;
    case 'delete':
        $vehicleController->delete();
        break;
    case 'get_status':
        $vehicleController->getStatus();
        break;
    case 'search':
        $vehicleController->search();
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>
