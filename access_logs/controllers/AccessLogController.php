<?php
// Block direct browser access
if (basename(__FILE__) == basename($_SERVER["SCRIPT_FILENAME"])) {
    header("Location: ../../login.php");
    exit();
}

session_start();
require_once __DIR__ . '/../models/AccessLogModel.php';
require_once __DIR__ . '/../../logger.php';

class AccessLogController {
    private $model;

    public function __construct() {
        $this->model = new AccessLogModel();
    }

    public function handleRequest() {
        if (!isset($_SESSION['username'])) {
            log_access($_SERVER['REQUEST_URI'], 0);
            header('Location: ../../login.php');
            exit();
        }

        log_access($_SERVER['REQUEST_URI'], 1);

        $filter_ip = $_GET['ip'] ?? '';
        $view = $_GET['view'] ?? 'table';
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
