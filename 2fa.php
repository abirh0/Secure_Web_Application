<?php
require '/var/secure/config.php';
require 'vendor/autoload.php';

use OTPHP\TOTP;

session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) { die("DB connection failed: " . $conn->connect_error); }

// Check if user already has a secret
$stmt = $conn->prepare("SELECT twofa_secret FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($secret);
$stmt->fetch();
$stmt->close();

if (!$secret) {
    // Generate new secret
    $totp = TOTP::create();
    $totp->setLabel($username);
    $totp->setIssuer("KIT214-514 Secure Login Program");
    $secret = $totp->getSecret();

    // Save secret to DB
    $stmt = $conn->prepare("UPDATE users SET twofa_secret=? WHERE username=?");
    $stmt->bind_param("ss", $secret, $username);
    $stmt->execute();
    $stmt->close();
}

// Generate otpauth:// URI
$otpauthUrl = "otpauth://totp/KIT214-514%20Secure%20Login%20Program:{$username}?secret={$secret}&issuer=KIT214-514%20Secure%20Login%20Program";

// Generate QR Code with Google Chart API
$qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($otpauthUrl);


?>


<!DOCTYPE html>
<html>
<head>
    <title>Enable Two-Factor Authentication</title>
    <link rel="stylesheet" href="styles/styles.css">
</head>
<body>
<div class="form-container">
    <h2>ENABLE TWO-FACTOR AUTHENTICATION</h2>
    <p>Scan this QR code with <strong>Google Authenticator</strong> or <strong>Microsoft Authenticator</strong>:</p>
    
    <img src="<?= htmlspecialchars($qrCodeUrl) ?>" alt="QR Code" class="qr-code">


    <p><strong>Or enter this secret manually:</strong></p>
<div class="secret-box">
    <?= htmlspecialchars($secret) ?>
</div>


    <form method="POST" action="verify_2fa.php">
        <label>Enter the 6-digit code from your app:</label>
        <input type="text" name="code" required pattern="[0-9]{6}">
        <input type="submit" value="Verify & Enable">
    </form>
</div>
</body>
</html>
