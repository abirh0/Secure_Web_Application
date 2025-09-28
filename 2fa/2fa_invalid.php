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
    <title>Invalid Code</title>
    <link rel="stylesheet" href="../styles/styles.css">
</head>
<body>
<div id="popup" class="popup" style="display:flex;">
    <div class="popup-content error-popup">
        <h3>❌ Invalid Code</h3>
        <p>The 6-digit code is incorrect or expired. Try again.</p>
    </div>
</div>
<script>
    setTimeout(function(){ window.location.href = "2fa.php"; }, 3000);
</script>
</body>
</html>
