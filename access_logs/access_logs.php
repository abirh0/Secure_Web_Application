<?php
require_once __DIR__ . '/controllers/AccessLogController.php';

$controller = new AccessLogController();
$controller->handleRequest();
