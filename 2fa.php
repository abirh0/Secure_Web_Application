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

// Fetch secret
$stmt = $conn->prepare("SELECT twofa_secret FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($secret);
$stmt->fetch();
$stmt->close();

// Handle disabling 2FA
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['disable'])) {
    $stmt = $conn->prepare("UPDATE users SET twofa_secret=NULL WHERE username=?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->close();

    echo "
    <div class='form-container'>
        <h2>✅ Two-Factor Authentication Disabled</h2>
        <p>You can enable it again anytime.</p>
        <a href='home.php' class='popup-btn'>Back to Home</a>
    </div>";
    exit();
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Two-Factor Authentication</title>
    <link rel="stylesheet" href="styles/styles.css">
</head>
<body>
<div class="form-container">
    <?php if ($secret): ?>
        <h2>🔒 2FA Already Enabled</h2>
        <p>Your account is protected with 2FA.</p>
        <form method="POST" action="">
            <input type="hidden" name="disable" value="1">
            <input type="submit" value="Disable 2FA" style="background:#ff4444; color:#fff;">
        </form>
        <p><a href="home.php">⬅ Back to Home</a></p>
    <?php else: ?>
        <?php
        // Generate new secret
        $totp = TOTP::create();
        $totp->setLabel($username);
        $totp->setIssuer("KIT214-514 Secure Login Program");
        $secret = $totp->getSecret();

        // Save secret
        $stmt = $conn->prepare("UPDATE users SET twofa_secret=? WHERE username=?");
        $stmt->bind_param("ss", $secret, $username);
        $stmt->execute();
        $stmt->close();

        $otpauthUrl = "otpauth://totp/KIT214-514%20Secure%20Login%20Program:{$username}?secret={$secret}&issuer=KIT214-514%20Secure%20Login%20Program";
        $qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($otpauthUrl);
        ?>

        <h2>Enable Two-Factor Authentication</h2>
        <p>Scan this QR code with Google Authenticator or Microsoft Authenticator:</p>
        <img src="<?= htmlspecialchars($qrCodeUrl) ?>" alt="QR Code" class="qr-code">
        <p><strong>Or enter this secret manually:</strong></p>
        <div class="secret-box"><?= htmlspecialchars($secret) ?></div>

        <form method="POST" action="verify_2fa.php">
            <label>Enter the 6-digit code from your app:</label>
            <input type="text" name="code" required pattern="[0-9]{6}">
            <input type="submit" value="Verify & Enable">
        </form>
    <?php endif; ?>
</div>
</body>
</html>
