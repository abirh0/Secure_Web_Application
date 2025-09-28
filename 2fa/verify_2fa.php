<?php
session_start();
require '/var/secure/config.php';
require '../vendor/autoload.php';
require '../logger.php';

use OTPHP\TOTP;

// Not logged in → back to login
if (!isset($_SESSION["username"]) && !isset($_SESSION["pending_user"])) {
    log_access($_SERVER['REQUEST_URI'], 0);
    header("Location: ../login.php");
    exit();
}

// Use the pending_user if verifying at login
$username = $_SESSION['pending_user'] ?? $_SESSION['username'];

// DB connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("DB connection failed: " . $conn->connect_error);
}

$stmt = $conn->prepare("SELECT twofa_secret FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($secret);
$stmt->fetch();
$stmt->close();

// Verify 2FA
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['code'])) {
    $code = trim($_POST['code']);

    $totp = TOTP::create($secret);
    $totp->setLabel($username);
    $totp->setIssuer("KIT214-514 Secure Login Program");

    if ($totp->verify($code)) {
        // ✅ Mark 2FA as verified
        $_SESSION["username"] = $username;
        $_SESSION["2fa_verified"] = true;   // <--- FIX ADDED
        unset($_SESSION["pending_user"]);

        log_access($_SERVER['REQUEST_URI'], 1);
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>2FA Verified</title>
            <link rel="stylesheet" href="../styles/styles.css">
        </head>
        <body>
        <div id="popup" class="popup" style="display:flex;">
            <div class="popup-content success-popup">
                <h3>✅ 2FA Verified</h3>
                <p>Welcome back, <strong><?= htmlspecialchars($username) ?></strong>!</p>
            </div>
        </div>
        <script>
            setTimeout(function(){ window.location.href = "../home.php"; }, 2000);
        </script>
        </body>
        </html>
        <?php
        exit();
    } else {
        log_access($_SERVER['REQUEST_URI'], 0);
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
                <p>The 6-digit code is incorrect or expired. Please try again.</p>
            </div>
        </div>
        <script>
            setTimeout(function(){ window.location.href = "verify_login_2fa.php"; }, 2000);
        </script>
        </body>
        </html>
        <?php
        exit();
    }
}
?>
