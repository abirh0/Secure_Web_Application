<?php
session_start();
require_once __DIR__ . '/../models/AccessLogModel.php';
require_once __DIR__ . '/../../logger.php';

class AccessLogController {
    private $model;

    public function __construct() {
        $this->model = new AccessLogModel();
    }

    public function handleRequest() {
        // Check login
        if (!isset($_SESSION['username'])) {
            log_access($_SERVER['REQUEST_URI'], 0); // log denied
            header('Location: ../../login.php');
            exit();
        }

        // Log allowed access
        log_access($_SERVER['REQUEST_URI'], 1);

        // Filtering + view handling
        $filter_ip = isset($_GET['ip']) ? $_GET['ip'] : '';
        $view = isset($_GET['view']) ? $_GET['view'] : 'table';

        $logs = $this->model->fetchLogs($filter_ip);

        switch ($view) {
            case 'list':
                include __DIR__ . '/../views/logs_list.php';
                break;
            case 'json':
                include __DIR__ . '/../views/logs_json.php';
                break;
            case 'xml':
                include __DIR__ . '/../views/logs_xml.php';
                break;
            default:
                include __DIR__ . '/../views/logs_table.php';
        }
    }
}
