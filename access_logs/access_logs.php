<?php
session_start();
require_once '/var/secure/config.php';   // constants only (NO session_start here)
require_once __DIR__ . '/../logger.php'; // project root logger

// Check if logged in
if (!isset($_SESSION['username'])) {
    log_access($_SERVER['REQUEST_URI'], 0); // unauthorized
    header("Location: ../login.php");
    exit();
}

// Continue with controller (controller handles allowed log)
require_once __DIR__ . '/controllers/AccessLogController.php';

$controller = new AccessLogController();
$controller->handleRequest();
