<?php
require_once 'config.php';

// Handle AJAX requests
if (isset($_GET['ajax'])) {
    $servicePackageController = new ServicePackageController();

    switch ($_GET['ajax']) {
        case 'toggle_active':
            $servicePackageController->toggleActive();
            exit;
        case 'delete':
            $servicePackageController->delete();
            exit;
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $servicePackageController = new ServicePackageController();
    $action = $_GET['action'] ?? '';

    switch ($action) {
        case 'create':
            $servicePackageController->create();
            exit;
        case 'update':
            $servicePackageController->update();
            exit;
    }
}

// Handle regular page requests
$servicePackageController = new ServicePackageController();
$action = $_GET['action'] ?? 'index';

switch ($action) {
    case 'add':
        $servicePackageController->add();
        break;
    case 'edit':
        $servicePackageController->edit();
        break;
    default:
        $servicePackageController->index();
        break;
}
?>
