<?php
session_start();
require '/var/secure/config.php';
require 'vendor/autoload.php';

use OTPHP\TOTP;

// Only logged in users
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) die("DB Connection failed");

// Fetch user
$username = $_SESSION['username'];
$stmt = $conn->prepare("SELECT twofa_secret FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($existingSecret);
$stmt->fetch();
$stmt->close();

if (!$existingSecret) {
    // Generate secret
    $totp = TOTP::create();
    $totp->setLabel("KIT214-514 Secure Login Program");
    $secret = $totp->getSecret();

    // Store encrypted secret
    $enc_secret = base64_encode(openssl_encrypt($secret, "AES-256-CBC", GLOBAL_PEPPER, 0, str_repeat("0", 16)));
    $stmt = $conn->prepare("UPDATE users SET twofa_secret=? WHERE username=?");
    $stmt->bind_param("ss", $enc_secret, $username);
    $stmt->execute();
    $stmt->close();

    // Generate recovery codes
    $codes = [];
    for ($i=0; $i<5; $i++) {
        $codes[] = bin2hex(random_bytes(4)); // 8-char codes
    }
    $codes_json = json_encode($codes);
    $stmt = $conn->prepare("UPDATE users SET recovery_codes=? WHERE username=?");
    $stmt->bind_param("ss", $codes_json, $username);
    $stmt->execute();
    $stmt->close();

    // QR Code URL
    $qr = $totp->getQrCodeUri();

    echo "<h2>Scan this QR Code in Google Authenticator:</h2>";
    echo "<img src='https://api.qrserver.com/v1/create-qr-code/?data=" . urlencode($qr) . "&size=200x200' />";
    echo "<p>Recovery Codes (save them): <pre>" . implode("\n", $codes) . "</pre></p>";
    echo "<form method='POST'>
            <label>Enter code from app:</label>
            <input type='text' name='code' required>
            <input type='submit' value='Verify'>
          </form>";
} else {
    echo "<p>2FA is already enabled.</p>";
}

// Verify step
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['code'])) {
    $stmt = $conn->prepare("SELECT twofa_secret FROM users WHERE username=?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->bind_result($enc_secret);
    $stmt->fetch();
    $stmt->close();

    $secret = openssl_decrypt(base64_decode($enc_secret), "AES-256-CBC", GLOBAL_PEPPER, 0, str_repeat("0", 16));
    $totp = TOTP::create($secret);

    if ($totp->verify($_POST['code'])) {
        echo "<p style='color:green;'>Two-factor authentication enabled!</p>";
    } else {
        echo "<p style='color:red;'>Incorrect code. Try again.</p>";
    }
}
?>
