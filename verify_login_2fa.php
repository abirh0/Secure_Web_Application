<?php
require '/var/secure/config.php';
require 'vendor/autoload.php';

use OTPHP\TOTP;

session_start();
if (!isset($_SESSION['pending_2fa_user'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['pending_2fa_user'];
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) { die("DB connection failed: " . $conn->connect_error); }

$stmt = $conn->prepare("SELECT twofa_secret FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($secret);
$stmt->fetch();
$stmt->close();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $code = trim($_POST['code']);
    $totp = TOTP::create($secret);

    if ($totp->verify($code)) {
        // ✅ Login success
        $_SESSION['authenticated'] = true;
        $_SESSION['username'] = $username;
        unset($_SESSION['pending_2fa_user']);
        header("Location: home.php");
        exit();
    } else {
        $error = "❌ Invalid code. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Two-Factor Verification</title>
    <link rel="stylesheet" href="styles/styles.css">
</head>
<body>
<div class="form-container">
    <h2>TWO-FACTOR VERIFICATION</h2>
    <form method="POST">
        <label>Enter 6-digit code:</label>
        <input type="text" name="code" required pattern="[0-9]{6}">
        <input type="submit" value="Verify">
    </form>
    <?php if (!empty($error)) echo "<p style='color:red;'>$error</p>"; ?>
</div>
</body>
</html>
