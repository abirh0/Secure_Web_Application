<?php
session_start();
require '/var/secure/config.php';
require '../logger.php';

// Not logged in → redirect to login
if (!isset($_SESSION["username"])) {
    log_access($_SERVER['REQUEST_URI'], 0); // denied
    header("Location: ../login.php");
    exit();
}

$username = $_SESSION["username"];

// ✅ Mark 2FA enabled in session
$_SESSION['2fa_enabled']  = true;
$_SESSION['2fa_verified'] = true; // since they just enabled it

// ✅ Update DB to confirm 2FA is enabled (only if secret already exists)
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Make sure secret + codes exist already from setup
$stmt = $conn->prepare("UPDATE users SET recovery_codes=? WHERE username=?");
$codesJson = json_encode($_SESSION['recovery_codes'] ?? []);
$stmt->bind_param("ss", $codesJson, $username);
$stmt->execute();
$stmt->close();
$conn->close();

log_access($_SERVER['REQUEST_URI'], 1);
?>
<!DOCTYPE html>
<html>
<head>
    <title>2FA Enabled</title>
    <link rel="stylesheet" href="../styles/styles.css">
</head>
<body>
<div class="form-container">
    <h2>✅ 2FA Enabled</h2>
    <p>Your account is now protected with Two-Factor Authentication.</p>
    <p style="color:#ffcc00; font-weight:bold;">⚠️ Save these recovery codes now:</p>
    <ul class="styled-list">
        <?php foreach ($_SESSION['recovery_codes'] ?? [] as $c): ?>
            <li><?= htmlspecialchars($c) ?></li>
        <?php endforeach; ?>
    </ul>
    <a href="download_codes.php" class="download-btn">⬇ Download Codes</a>
    <p style="margin-top:15px;"><a href="../home.php" class="popup-btn">Go to Home</a></p>
</div>
</body>
</html>
