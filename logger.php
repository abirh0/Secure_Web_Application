<?php
require_once '/var/secure/config.php';
date_default_timezone_set("Australia/Hobart"); 

function log_access($url, $allowed) {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) { return; }

    $ip   = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
    $user = $_SESSION['username'] ?? 'GUEST';

    $stmt = $conn->prepare(
        "INSERT INTO access_logs (ip_address, url, username, allowed) VALUES (?, ?, ?, ?)"
    );
    $stmt->bind_param("sssi", $ip, $url, $user, $allowed);
    $stmt->execute();

    $stmt->close();
    $conn->close();
}
