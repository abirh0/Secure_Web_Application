<?php
require_once __DIR__ . '/../models/AccessLogModel.php';
//require_once __DIR__ . '/../../logger.php';

session_start();
if (!isset($_SESSION['username'])) {
    header("Location: ../../login.php");
    exit();
}


class AccessLogController {
    private $model;

    public function __construct() {
        $this->model = new AccessLogModel();
    }

    public function handleRequest() {
        session_start();
        if (!isset($_SESSION['username'])) {
            header('Location: ../../login.php');
            exit();
        }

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
