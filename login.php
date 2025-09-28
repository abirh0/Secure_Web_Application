<?php
// Secure session
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.use_strict_mode', 1);

session_start();
?>
<!DOCTYPE html>
<html>
<head>
    <title>FIFA Esports 2025 - Login</title>
    <link rel="stylesheet" href="styles/styles.css">
</head>
<body>
<div class="form-container">
    <img src="images/logo.jpg" alt="FIFA Esports 2025" class="fifa-logo">
    <h2>Login to FIFA Esports 2025</h2>
    <form method="POST" action="">
        <label>Username:</label>
        <input type="text" name="username" required>
        <label>Password:</label>
        <input type="password" name="password" required>
        <input type="submit" value="Login">
    </form>
    <p class="register-link">No account? <a href="register.php">Please Register</a></p>
</div>

<?php
require '/var/secure/config.php';
require 'logger.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    $stmt = $conn->prepare("SELECT password_hash, salt, twofa_secret FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($password_hash, $salt, $twofa_secret);
        $stmt->fetch();

        $pwd_peppered = hash_hmac("sha256", $password, GLOBAL_PEPPER);
        $pwd_salted   = $salt . $pwd_peppered;

        if (password_verify($pwd_salted, $password_hash)) {
            session_regenerate_id(true);
            log_access($_SERVER['REQUEST_URI'], 1);

            if (!empty($twofa_secret)) {
                $_SESSION["pending_user"] = $username;
                header("Location: 2fa/verify_login_2fa.php");
                exit();
            } else {
                $_SESSION["username"] = $username;
                header("Location: home.php");
                error_log("Redirecting user $username to home.php");

                exit();
            }
        } else {
            log_access($_SERVER['REQUEST_URI'], 0);
            ?>
            <div id="popup" class="popup" style="display:flex;">
                <div class="popup-content error-popup">
                    <h3>❌ Login Failed!</h3>
                    <p>Incorrect password.</p>
                </div>
            </div>
            <script>
                setTimeout(function() {
                    let popup = document.getElementById('popup');
                    popup.style.opacity = '0';
                    setTimeout(() => popup.style.display = 'none', 500);
                }, 3000);
            </script>
            <?php
        }
    } else {
        log_access($_SERVER['REQUEST_URI'], 0);
        ?>
        <div id="popup" class="popup" style="display:flex;">
            <div class="popup-content error-popup">
                <h3>❌ Login Failed!</h3>
                <p>Username not found.</p>
            </div>
        </div>
        <script>
            setTimeout(function() {
                let popup = document.getElementById('popup');
                popup.style.opacity = '0';
                setTimeout(() => popup.style.display = 'none', 500);
            }, 3000);
        </script>
        <?php
    }

    $stmt->close();
    $conn->close();
}
?>
</body>
</html>
