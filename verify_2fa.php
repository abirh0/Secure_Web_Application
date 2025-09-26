<?php
session_start();
require '/var/secure/config.php';
require 'vendor/autoload.php';

use OTPHP\TOTP;

if (!isset($_SESSION['pending_user'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['pending_user'];

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$stmt = $conn->prepare("SELECT twofa_secret, recovery_codes FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($enc_secret, $recovery_codes);
$stmt->fetch();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code']);
    $secret = openssl_decrypt(base64_decode($enc_secret), "AES-256-CBC", GLOBAL_PEPPER, 0, str_repeat("0", 16));
    $totp = TOTP::create($secret);

    $codes = json_decode($recovery_codes, true);

    if ($totp->verify($code)) {
        $_SESSION['username'] = $username;
        unset($_SESSION['pending_user']);
        header("Location: home.php");
        exit();
    } elseif (in_array($code, $codes)) {
        $_SESSION['username'] = $username;
        unset($_SESSION['pending_user']);
        // Remove used recovery code
        $codes = array_diff($codes, [$code]);
        $new_codes = json_encode(array_values($codes));
        $stmt = $conn->prepare("UPDATE users SET recovery_codes=? WHERE username=?");
        $stmt->bind_param("ss", $new_codes, $username);
        $stmt->execute();
        $stmt->close();

        header("Location: home.php");
        exit();
    } else {
        echo "<p style='color:red;'>Invalid code.</p>";
    }
}
?>

<form method="POST">
    <h2>Two-Factor Authentication</h2>
    <input type="text" name="code" placeholder="Enter 6-digit code or recovery code" required>
    <input type="submit" value="Verify">
</form>
