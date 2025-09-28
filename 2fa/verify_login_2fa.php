<?php
require '/var/secure/config.php';
require '../vendor/autoload.php';
require '../logger.php';

use OTPHP\TOTP;

session_start();

// If user not in pending state, go back to login
if (!isset($_SESSION['pending_user'])) {
    header("Location: ../login.php");
    exit();
}

$username = $_SESSION['pending_user'];

// DB connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) { 
    die("DB connection failed: " . $conn->connect_error); 
}

$stmt = $conn->prepare("SELECT twofa_secret, recovery_codes FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($secret, $recoveryJson);
$stmt->fetch();
$stmt->close();

$recoveryCodes = $recoveryJson ? json_decode($recoveryJson, true) : [];

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $code = trim($_POST['code']);
    $valid = false;

    // Try TOTP first
    $totp = TOTP::create($secret);
    $totp->setLabel($username);
    $totp->setIssuer("KIT214-514 Secure Login Program");

    if ($totp->verify($code)) {
        $valid = true;
    } else {
        // Fallback: check recovery codes
        if (in_array($code, $recoveryCodes)) {
            $valid = true;
            // Remove used recovery code
            $recoveryCodes = array_diff($recoveryCodes, [$code]);
            $newJson = json_encode(array_values($recoveryCodes));
            $stmt = $conn->prepare("UPDATE users SET recovery_codes=? WHERE username=?");
            $stmt->bind_param("ss", $newJson, $username);
            $stmt->execute();
            $stmt->close();
        }
    }

    if ($valid) {
        // ✅ Correct: set both enabled + verified flags
        unset($_SESSION['pending_user']);
        $_SESSION['username']      = $username;
        $_SESSION['2fa_enabled']   = true;   // mark that 2FA is on
        $_SESSION['2fa_verified']  = true;   // mark this session as verified

        log_access($_SERVER['REQUEST_URI'], 1);

        // Debugging (remove later)
        echo "<pre>DEBUG SESSION after 2FA success:\n";
        print_r($_SESSION);
        echo "</pre>";

        // Success popup + redirect
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>2FA Verified</title>
            <link rel="stylesheet" href="../styles/styles.css">
        </head>
        <body>
        <div id="popup" class="popup" style="display:flex;">
            <div class="popup-content success-popup">
                <h3>✅ 2FA Verified</h3>
                <p>Welcome back, <strong><?= htmlspecialchars($username) ?></strong>!</p>
            </div>
        </div>
        <script>
            setTimeout(function(){ window.location.href = "../home.php"; }, 2000);
        </script>
        </body>
        </html>
        <?php
        exit();
    } else {
        log_access($_SERVER['REQUEST_URI'], 0);
        $error = "❌ Invalid 2FA or recovery code.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Verify 2FA Login</title>
    <link rel="stylesheet" href="../styles/styles.css">
</head>
<body>
<div class="form-container">
    <h2>Two-Factor Verification</h2>
    <form method="POST" action="">
        <label>Enter 6-digit code from your Authenticator app 
        <br><small style="color:#aaa;">Or enter one of your recovery codes</small></label>
        <input type="text" name="code" required>
        <input type="submit" value="Verify">
    </form>

    <?php if (!empty($error)): ?>
        <div id="popup" class="popup" style="display:flex;">
            <div class="popup-content error-popup">
                <h3><?= htmlspecialchars($error) ?></h3>
            </div>
        </div>
        <script>
            setTimeout(function(){ window.location.href = "verify_login_2fa.php"; }, 2000);
        </script>
    <?php endif; ?>
</div>
</body>
</html>
