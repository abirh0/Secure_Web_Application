<?php
session_start();
require_once __DIR__ . '/../logger.php';  // path to logger

// Default: not allowed
$allowed = 0;
$user = "GUEST";

// Check if logged in
if (isset($_SESSION['username'])) {
    $allowed = 1;
    $user = $_SESSION['username'];
} else {
    // Log unauthorized attempt before redirect
    log_access($_SERVER['REQUEST_URI'], 0);
    header("Location: ../login.php");
    exit();
}

// Log authorized access
log_access($_SERVER['REQUEST_URI'], 1);

// Continue with controller
require_once __DIR__ . '/controllers/AccessLogController.php';
$controller = new AccessLogController();
$controller->handleRequest();
