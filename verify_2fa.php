<?php
session_start();
require '/var/secure/config.php';
require 'vendor/autoload.php';

use OTPHP\TOTP;

if (!isset($_SESSION['username']) || !isset($_SESSION['2fa_pending'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$stmt = $conn->prepare("SELECT twofa_secret FROM users WHERE username=?");
$stmt->bind_param("s", $_SESSION['username']);
$stmt->execute();
$stmt->bind_result($twofa_secret);
$stmt->fetch();
$stmt->close();
$conn->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code']);
    $totp = TOTP::create($twofa_secret);

    if ($totp->verify($code)) {
        unset($_SESSION['2fa_pending']);
        $_SESSION['2fa_verified'] = true;
        header("Location: home.php");
        exit();
    } else {
        $error = "Invalid 2FA code. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Verify 2FA</title>
    <link rel="stylesheet" href="styles/styles.css">
</head>
<body>
<div class="form-container">
    <h2>Two-Factor Authentication</h2>
    <p>Please enter the 6-digit code from your Authenticator app.</p>
    <form method="POST">
        <input type="text" name="code" maxlength="6" required>
        <input type="submit" value="Verify">
    </form>
    <?php if (!empty($error)): ?>
        <div class="popup" style="display:flex;">
            <div class="popup-content">
                <h3>❌ Verification Failed</h3>
                <p><?= htmlspecialchars($error) ?></p>
            </div>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
