<?php
require_once 'config.php';

// Handle AJAX requests
if (isset($_GET['ajax'])) {
    $historyController = new HistoryController();

    switch ($_GET['ajax']) {
        case 'export_csv':
            $historyController->exportCSV();
            exit;
    }
}

// Handle regular page requests
$historyController = new HistoryController();
$historyController->index();
