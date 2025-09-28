<?php
session_start();
require '/var/secure/config.php';
require '../logger.php';

// ❌ Not logged in → redirect to login
if (!isset($_SESSION["username"])) {
    log_access($_SERVER['REQUEST_URI'], 0); // denied
    header("Location: ../login.php");
    exit();
}

// ✅ Logged in → log allowed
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
