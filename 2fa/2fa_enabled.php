<?php session_start(); 
require '../logger.php';
if (!isset($_SESSION["username"])) {
    header("HTTP/1.0 403 Forbidden");
    log_access($_SERVER['REQUEST_URI'], 0); // denied
    exit("403 Forbidden");
}?>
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
