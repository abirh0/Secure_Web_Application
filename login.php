<?php
// ============================
// Secure Session Setup
// ============================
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
        <form method="POST" action="login.php">
            <label>Username:</label>
            <input type="text" name="username" required>
            
            <label>Password:</label>
            <input type="password" name="password" required>
            
            <input type="submit" value="Login">
        </form>
        <p class="register-link">
            No account? <a href="register.php">Please Register</a>
        </p>
    </div>
</body>
</html>

<?php
require '/var/secure/config.php';
require 'logger.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    // Fetch user data including 2FA secret
    $stmt = $conn->prepare("SELECT password_hash, salt, twofa_secret FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($password_hash, $salt, $twofa_secret);
        $stmt->fetch();

        // Rebuild hashed password
        $pwd_peppered = hash_hmac("sha256", $password, GLOBAL_PEPPER);
        $pwd_salted   = $salt . $pwd_peppered;

        if (password_verify($pwd_salted, $password_hash)) {
            // Prevent session fixation
            session_regenerate_id(true);

            // log successful password check
            log_access($_SERVER['REQUEST_URI'], 1);

            if (!empty($twofa_secret)) {
                // 2FA required → go to verification page
                $_SESSION["pending_user"] = $username;
                header("Location: verify_login_2fa.php");
                exit();
            } else {
                // Normal login (no 2FA)
                $_SESSION["username"] = $username;
                $_SESSION["authenticated"] = true;
                header("Location: home.php");
                exit();
            }
        } else {
            // Wrong password
            log_access($_SERVER['REQUEST_URI'], 0);
            echo "
            <div id='popup' class='popup'>
                <div class='popup-content error-popup'>
                    <h3>❌ Login Failed!</h3>
                    <p>Incorrect password. Please try again.</p>
                </div>
            </div>
            <script>
                document.getElementById('popup').style.display = 'flex';
                setTimeout(function() {
                    document.getElementById('popup').style.opacity = '0';
                    setTimeout(function(){
                        document.getElementById('popup').style.display = 'none';
                    }, 500);
                }, 3000);
            </script>";
        }
    } else {
        // Username not found
        log_access($_SERVER['REQUEST_URI'], 0);
        echo "
        <div id='popup' class='popup'>
            <div class='popup-content error-popup'>
                <h3>❌ Login Failed!</h3>
                <p>Username not found. Please register first.</p>
            </div>
        </div>
        <script>
            document.getElementById('popup').style.display = 'flex';
            setTimeout(function() {
                document.getElementById('popup').style.opacity = '0';
                setTimeout(function(){
                    document.getElementById('popup').style.display = 'none';
                }, 500);
            }, 3000);
        </script>";
    }

    $stmt->close();
    $conn->close();
}
?>
