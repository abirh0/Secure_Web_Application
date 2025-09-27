<?php

require '/var/secure/config.php';
require '../vendor/autoload.php';


require '../logger.php'; 

if (!isset($_SESSION["username"])) {
    header("HTTP/1.0 403 Forbidden");
    log_access($_SERVER['REQUEST_URI'], 0); // denied
    exit("403 Forbidden");
}
use OTPHP\TOTP;

session_start();
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

$username = $_SESSION['username'];
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) { die("DB connection failed: " . $conn->connect_error); }

// Fetch stored secret + recovery codes
$stmt = $conn->prepare("SELECT twofa_secret, recovery_codes FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($stored_secret, $stored_codes);
$stmt->fetch();
$stmt->close();

/* ---------------------
   Disable 2FA
--------------------- */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['disable'])) {
    $stmt = $conn->prepare("UPDATE users SET twofa_secret=NULL, recovery_codes=NULL WHERE username=?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->close();
    header("Location: 2fa_disabled.php");
    exit();
}

/* ---------------------
   Generate New Recovery Codes
--------------------- */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['regen_codes'])) {
    $newCodes = [];
    for ($i = 0; $i < 10; $i++) {
        $newCodes[] = bin2hex(random_bytes(4));
    }
    $jsonCodes = json_encode($newCodes);

    $stmt = $conn->prepare("UPDATE users SET recovery_codes=? WHERE username=?");
    $stmt->bind_param("ss", $jsonCodes, $username);
    $stmt->execute();
    $stmt->close();

    $_SESSION['recovery_codes'] = $newCodes;
    header("Location: recovery_codes.php");
    exit();
}

/* ---------------------
   Already Enabled
--------------------- */
if ($stored_secret) {
    if ($stored_codes) {
        $_SESSION['recovery_codes'] = json_decode($stored_codes, true);
    }
    // Show status page
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>2FA Status</title>
        <link rel="stylesheet" href="../styles/styles.css">
    </head>
    <body>
    <div class="form-container">
        <h2>🔒 2FA Already Enabled</h2>
        <p>Your account is protected with 2FA.</p>
        <br>
        <?php if (!empty($_SESSION['recovery_codes'])): ?>
            <a href="download_codes.php" class="download-btn">⬇ Download Recovery Codes</a>
        <?php endif; ?>

        <form method="POST" action="" style="margin-top:15px;">
            <input type="hidden" name="regen_codes" value="1">
            <input type="submit" value="Generate New Recovery Codes" class="popup-btn" style="margin-bottom:10px;">
        </form>

        <form method="POST" action="">
            <input type="hidden" name="disable" value="1">
            <input type="submit" value="Disable 2FA" class="disable-btn">
        </form>

        <p style="margin-top:15px;"><a href="../home.php" class="popup-btn">⬅ Back to Home</a></p>
    </div>
    </body>
    </html>
    <?php
    exit();
}

/* ---------------------
   Setup flow (first-time enable)
--------------------- */
$secret = $_SESSION['temp_2fa_secret'] ?? null;
if (!$secret) {
    $totp = TOTP::create();
    $totp->setLabel($username);
    $totp->setIssuer("KIT214-514 Secure Login Program");
    $secret = $totp->getSecret();
    $_SESSION['temp_2fa_secret'] = $secret;
}

$otpauthUrl = "otpauth://totp/KIT214-514%20Secure%20Login%20Program:{$username}?secret={$secret}&issuer=KIT214-514%20Secure%20Login%20Program";
$qrCodeUrl  = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($otpauthUrl);

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['code'])) {
    $code = trim($_POST['code']);
    $totp = TOTP::create($secret);
    $totp->setLabel($username);
    $totp->setIssuer("KIT214-514 Secure Login Program");

    if ($totp->verify($code)) {
        $newCodes = [];
        for ($i = 0; $i < 10; $i++) {
            $newCodes[] = bin2hex(random_bytes(4));
        }
        $jsonCodes = json_encode($newCodes);

        $stmt = $conn->prepare("UPDATE users SET twofa_secret=?, recovery_codes=? WHERE username=?");
        $stmt->bind_param("sss", $secret, $jsonCodes, $username);
        $stmt->execute();
        $stmt->close();
        unset($_SESSION['temp_2fa_secret']);

        $_SESSION['recovery_codes'] = $newCodes;
        header("Location: 2fa_enabled.php");
        exit();
    } else {
        header("Location: 2fa_invalid.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Enable Two-Factor Authentication</title>
    <link rel="stylesheet" href="../styles/styles.css">
</head>
<body>
<div class="form-container">
    <h2>Enable Two-Factor Authentication</h2>
    <p>Scan this QR code with Google or Microsoft Authenticator:</p>
    <img src="<?= htmlspecialchars($qrCodeUrl) ?>" alt="QR Code" class="qr-code">
    <form method="POST" action="">
        <label>Enter the 6-digit code from your app:</label>
        <input type="text" name="code" required pattern="[0-9]{6}">
        <input type="submit" value="Verify & Enable">
    </form>
</div>
</body>
</html>
