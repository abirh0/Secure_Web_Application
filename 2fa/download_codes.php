<?php
require '../logger.php';
session_start();

if (!isset($_SESSION['recovery_codes'])) {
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
            <p>No recovery codes are available for download.</p>
            <p>You can generate a new set in the 2FA settings page.</p>
        </div>
    </div>
    <script>
        setTimeout(function(){ 
            window.location.href = "2fa.php"; 
        }, 3000); // 3 second timeout
    </script>
    </body>
    </html>
    <?php
    exit();
}

$codes = $_SESSION['recovery_codes'];
unset($_SESSION['recovery_codes']); // prevent multiple downloads

header('Content-Type: text/plain');
header('Content-Disposition: attachment; filename="recovery_codes.txt"');

echo "Your FIFA Esports Recovery Codes:\n\n";
foreach ($codes as $c) {
    echo $c . "\n";
}
exit();
?>
