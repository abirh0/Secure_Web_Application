<?php
require_once __DIR__ . "/../includes/auth_check.php"; 
enforce_auth();   // Always enforce login

require_once '/var/secure/config.php';   // DB constants
require_once __DIR__ . '/../logger.php'; // logging

// Continue with controller
require_once __DIR__ . '/controllers/AccessLogController.php';
$controller = new AccessLogController();
$controller->handleRequest();
