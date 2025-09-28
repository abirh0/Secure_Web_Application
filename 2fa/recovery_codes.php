<?php
session_start();
require '/var/secure/config.php';
require '../logger.php';

// ❌ If not logged in → redirect
if (!isset($_SESSION["username"])) {
    log_access($_SERVER['REQUEST_URI'], 0);
    header("Location: ../login.php");
    exit();
}

// ✅ Logged in → log allowed
log_access($_SERVER['REQUEST_URI'], 1);

// If no recovery codes are available → popup + redirect
if (!isset($_SESSION['recovery_codes']) || empty($_SESSION['recovery_codes'])) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>No Recovery Codes</title>
        <link rel="stylesheet" href="../styles/styles.css">
    </head>
    <body>
    <div id="popup" class="popup" style="display:flex;">
        <div class="popup-content error-popup">
            <h3>⚠️ No Recovery Codes</h3>
            <p>No recovery codes are available to display.</p>
            <p>You can generate a new set in the <strong>2FA settings</strong>.</p>
        </div>
    </div>
    <script>
        setTimeout(function(){ 
            window.location.href = "2fa.php"; 
        }, 3000); // redirect after 3 seconds
    </script>
    </body>
    </html>
    <?php
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Recovery Codes</title>
    <link rel="stylesheet" href="../styles/styles.css">
</head>
<body>
<div class="form-container">
    <h2>✅ New Recovery Codes</h2>
    <p style="color:#ffcc00; font-weight:bold;">⚠️ Save these codes now. You won’t see them again!</p>
    <ul class="styled-list">
        <?php foreach ($_SESSION['recovery_codes'] as $c): ?>
            <li><?= htmlspecialchars($c) ?></li>
        <?php endforeach; ?>
    </ul>
    <a href="download_codes.php" class="download-btn">⬇ Download Codes</a>
    <p style="margin-top:15px;"><a href="../home.php" class="popup-btn">⬅ Back to Home</a></p>
</div>
</body>
</html>
