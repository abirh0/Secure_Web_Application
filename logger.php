<?php
require_once '/var/secure/config.php';
date_default_timezone_set("Australia/Hobart");

function log_access($url, $allowed) {
    // Ensure session is available
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        error_log("Logger DB connection failed: " . $conn->connect_error);
        return;
    }

    $ip   = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
    $user = $_SESSION['username'] ?? 'GUEST';

    $stmt = $conn->prepare(
        "INSERT INTO access_logs (ip_address, url, username, allowed) VALUES (?, ?, ?, ?)"
    );
    if ($stmt) {
        $stmt->bind_param("sssi", $ip, $url, $user, $allowed);
        $stmt->execute();
        $stmt->close();
    } else {
        error_log("Logger prepare failed: " . $conn->error);
    }

    $conn->close();
}
