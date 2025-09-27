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

// Fetch stored secret + recovery codes
$stmt = $conn->prepare("SELECT twofa_secret, recovery_codes FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($stored_secret, $stored_codes);
$stmt->fetch();
$stmt->close();

/* ======================================================
   Disable 2FA
====================================================== */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['disable'])) {
    $stmt = $conn->prepare("UPDATE users SET twofa_secret=NULL, recovery_codes=NULL WHERE username=?");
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
    <div id="popup" class="popup" style="display:flex;">
        <div class="popup-content error-popup">
            <h3>❌ 2FA Disabled</h3>
            <p>You can enable it again anytime.</p>
        </div>
    </div>
    <script>
        setTimeout(function(){ window.location.href = "home.php"; }, 3000);
    </script>
    </body>
    </html>
    <?php
    exit();
}

/* ======================================================
   Generate / Regenerate Recovery Codes
====================================================== */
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

    // prepare downloadable file
    $fileName = "recovery_" . $username . ".txt";
    $filePath = __DIR__ . "/downloads/" . $fileName;
    if (!is_dir(__DIR__ . "/downloads")) { mkdir(__DIR__ . "/downloads", 0755, true); }
    file_put_contents($filePath, "Your FIFA Esports Recovery Codes:\n\n" . implode(PHP_EOL, $newCodes));
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Recovery Codes</title>
        <link rel="stylesheet" href="styles/styles.css">
    </head>
    <body>
    <div class="form-container">
        <h2>New Recovery Codes</h2>
        <p style="color:#ffcc00; font-weight:bold;">⚠️ Save these codes now. You won’t see them again!</p>
        <ul class="styled-list">
            <?php foreach ($newCodes as $c): ?>
                <li><?= htmlspecialchars($c) ?></li>
            <?php endforeach; ?>
        </ul>
        <a href="downloads/<?= htmlspecialchars($fileName) ?>" download class="download-btn">⬇ Download Codes</a>
        <p style="margin-top:15px;"><a href="home.php" class="popup-btn">Back to Home</a></p>
    </div>
    </body>
    </html>
    <?php
    exit();
}

/* ======================================================
   Already Enabled
====================================================== */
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
        <form method="POST" action="" style="margin-top:15px;">
            <input type="hidden" name="regen_codes" value="1">
            <input type="submit" value="Generate New Recovery Codes" class="popup-btn" style="margin-bottom:10px;">
        </form>
        <form method="POST" action="">
            <input type="hidden" name="disable" value="1">
            <input type="submit" value="Disable 2FA" class="disable-btn">
        </form>
        <p style="margin-top:15px;"><a href="home.php" class="popup-btn">⬅ Back to Home</a></p>
    </div>
    </body>
    </html>
    <?php
    exit();
}

/* ======================================================
   Setup Flow (if 2FA not enabled yet)
====================================================== */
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
        // Save secret + recovery codes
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

        // downloadable file
        $fileName = "recovery_" . $username . ".txt";
        $filePath = __DIR__ . "/downloads/" . $fileName;
        if (!is_dir(__DIR__ . "/downloads")) { mkdir(__DIR__ . "/downloads", 0755, true); }
        file_put_contents($filePath, "Your FIFA Esports Recovery Codes:\n\n" . implode(PHP_EOL, $newCodes));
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
            <p style="color:#ffcc00; font-weight:bold;">⚠️ Save these recovery codes now:</p>
            <ul class="styled-list">
                <?php foreach ($newCodes as $c): ?>
                    <li><?= htmlspecialchars($c) ?></li>
                <?php endforeach; ?>
            </ul>
            <a href="downloads/<?= htmlspecialchars($fileName) ?>" download class="download-btn">⬇ Download Codes</a>
            <p style="margin-top:15px;"><a href="home.php" class="popup-btn">Go to Home</a></p>
        </div>
        </body>
        </html>
        <?php
        exit();
    } else {
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>Invalid Code</title>
            <link rel="stylesheet" href="styles/styles.css">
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
        <?php
        exit();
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
    <form method="POST" action="">
        <label>Enter the 6-digit code from your app:</label>
        <input type="text" name="code" required pattern="[0-9]{6}">
        <input type="submit" value="Verify & Enable">
    </form>
</div>
</body>
</html>
