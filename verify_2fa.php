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

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $code = trim($_POST['code']);

    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $stmt = $conn->prepare("SELECT twofa_secret FROM users WHERE username=?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->bind_result($secret);
    $stmt->fetch();
    $stmt->close();

    $totp = TOTP::create($secret);

    if ($totp->verify($code)) {
        unset($_SESSION['pending_user']);
        $_SESSION['username'] = $username;
        header("Location: home.php");
        exit();
    } else {
        $error = "Invalid code. Try again.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>2FA Verification</title>
    <link rel="stylesheet" href="styles/styles.css">
</head>
<body>
<div class="form-container">
    <h2>Two-Factor Verification</h2>
    <form method="POST">
        <label>Enter 6-digit code:</label>
        <input type="text" name="code" required>
        <input type="submit" value="Verify">
    </form>
    <?php if (!empty($error)) echo "<p style='color:red;'>$error</p>"; ?>
</div>
</body>
</html>
