<?php
session_start();
require '/var/secure/config.php';
require '../logger.php';

// Not logged in → redirect to login
if (!isset($_SESSION["username"])) {
    log_access($_SERVER['REQUEST_URI'], 0);
    header("Location: ../login.php");
    exit();
}

$username = $_SESSION["username"];

// DB connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Remove 2FA secret + recovery codes from DB
$stmt = $conn->prepare("UPDATE users SET twofa_secret=NULL, recovery_codes=NULL WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->close();
$conn->close();

// Clear session flags
$_SESSION['2fa_enabled']  = false;
unset($_SESSION['2fa_verified']);

log_access($_SERVER['REQUEST_URI'], 1);
?>
<!DOCTYPE html>
<html>
<head>
    <title>2FA Disabled</title>
    <link rel="stylesheet" href="../styles/styles.css">
</head>
<body>
<div id="popup" class="popup" style="display:flex;">
    <div class="popup-content error-popup">
        <h3>❌ 2FA Disabled</h3>
        <p>You can enable it again anytime.</p>
    </div>
</div>
<script>
    setTimeout(function(){ window.location.href = "../home.php"; }, 3000);
</script>
</body>
</html>
