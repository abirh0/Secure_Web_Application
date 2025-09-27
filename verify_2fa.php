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

// Fetch user's 2FA secret
$stmt = $conn->prepare("SELECT twofa_secret FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($secret);
$stmt->fetch();
$stmt->close();

if (!$secret) {
    die("❌ No 2FA secret found. Please go back and enable 2FA.");
}

// Handle code verification
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $code = trim($_POST['code']);

    $totp = TOTP::create($secret);
    $totp->setLabel($username);
    $totp->setIssuer("KIT214-514 Secure Login Program");

    if ($totp->verify($code)) {
        // ✅ Verified successfully
        $_SESSION['2fa_verified'] = true;

        echo "
        <div class='form-container'>
            <h2>✅ Two-Factor Authentication Enabled</h2>
            <p>Your account is now protected with 2FA. You’ll need the authenticator app each time you log in.</p>
            <a href='home.php' class='popup-btn'>Go to Home</a>
        </div>";
    } else {
        // ❌ Invalid code
        echo "
        <div class='form-container'>
            <h2>❌ Invalid Code</h2>
            <p>The 6-digit code you entered is incorrect or expired. Please try again.</p>
            <a href='2fa.php' class='popup-btn'>Back to 2FA Setup</a>
        </div>";
    }
}
?>
    