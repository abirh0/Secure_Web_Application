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

// Fetch stored secret (if exists)
$stmt = $conn->prepare("SELECT twofa_secret FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($stored_secret);
$stmt->fetch();
$stmt->close();

// Handle disabling
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['disable'])) {
    $stmt = $conn->prepare("UPDATE users SET twofa_secret=NULL WHERE username=?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->close();
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>2FA Disabled</title>
        <link rel="stylesheet" href="styles/styles.css">
    </head>
    <body>
    <div class="form-container error-popup">
        <h2>❌ 2FA Disabled</h2>
        <p>You can enable it again anytime.</p>
        <a href="home.php" class="popup-btn">Back to Home</a>
    </div>
    </body>
    </html>
    <?php
    exit();
}

// If already enabled → show disable option
if ($stored_secret) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>2FA Status</title>
        <link rel="stylesheet" href="styles/styles.css">
    </head>
    <body>
    <div class="form-container">
        <h2>🔒 2FA Already Enabled</h2>
        <p>Your account is protected with 2FA.</p>
        <form method="POST" action="">
            <input type="hidden" name="disable" value="1">
            <input type="submit" value="Disable 2FA" style="background:#ff4444; color:#fff; border:none; padding:10px 15px; border-radius:6px; cursor:pointer;">
        </form>
        <p><a href="home.php" class="popup-btn">⬅ Back to Home</a></p>
    </div>
    </body>
    </html>
    <?php
    exit();
}

// ---------------------
// Setup flow (no secret yet)
// ---------------------
$error = "";
$secret = $_SESSION['temp_2fa_secret'] ?? null;

// If no temp secret in session → generate one
if (!$secret) {
    $totp = TOTP::create();
    $totp->setLabel($username);
    $totp->setIssuer("KIT214-514 Secure Login Program");
    $secret = $totp->getSecret();
    $_SESSION['temp_2fa_secret'] = $secret; // keep until verified
}

$otpauthUrl = "otpauth://totp/KIT214-514%20Secure%20Login%20Program:{$username}?secret={$secret}&issuer=KIT214-514%20Secure%20Login%20Program";
$qrCodeUrl  = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($otpauthUrl);

// Handle verification attempt
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['code'])) {
    $code = trim($_POST['code']);
    $totp = TOTP::create($secret);
    $totp->setLabel($username);
    $totp->setIssuer("KIT214-514 Secure Login Program");

    if ($totp->verify($code)) {
        // Save secret permanently
        $stmt = $conn->prepare("UPDATE users SET twofa_secret=? WHERE username=?");
        $stmt->bind_param("ss", $secret, $username);
        $stmt->execute();
        $stmt->close();
        unset($_SESSION['temp_2fa_secret']); // cleanup
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>2FA Enabled</title>
            <link rel="stylesheet" href="styles/styles.css">
        </head>
        <body>
        <div class="form-container">
            <h2>✅ 2FA Enabled</h2>
            <p>Your account is now protected with Two-Factor Authentication.</p>
            <a href="home.php" class="popup-btn">Go to Home</a>
        </div>
        </body>
        </html>
        <?php
        exit();
    } else {
        $error = "❌ Invalid code. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Enable Two-Factor Authentication</title>
    <link rel="stylesheet" href="styles/styles.css">
</head>
<body>
<div class="form-container">
    <h2>Enable Two-Factor Authentication</h2>
    <p>Scan this QR code with Google or Microsoft Authenticator:</p>
    <img src="<?= htmlspecialchars($qrCodeUrl) ?>" alt="QR Code" class="qr-code">
    <p><strong>Or enter this secret manually:</strong></p>
    <div class="secret-box"><?= htmlspecialchars($secret) ?></div>

    <?php if ($error): ?>
        <p style="color:#ff4444; font-weight:bold;"><?= $error ?></p>
    <?php endif; ?>

    <form method="POST" action="">
        <label>Enter the 6-digit code from your app:</label>
        <input type="text" name="code" required pattern="[0-9]{6}">
        <input type="submit" value="Verify & Enable">
    </form>
</div>
</body>
</html>
