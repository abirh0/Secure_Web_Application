<?php
if (!isset($_SESSION["username"])) {
    header("HTTP/1.0 403 Forbidden");
    log_access($_SERVER['REQUEST_URI'], 0); // denied
    exit("403 Forbidden");
}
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
