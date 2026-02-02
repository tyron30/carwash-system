<?php
require_once 'config.php';
requireLogin();

$vehicleId = (int) ($_GET['vehicle_id'] ?? 0);
if ($vehicleId <= 0) {
    die('Invalid vehicle ID');
}

$historyController = new HistoryController();
$historyController->printReceipt();
?>
