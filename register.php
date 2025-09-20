<?php session_start(); ?>

<!DOCTYPE html>
<html>
<head>
    <title>FIFA Esports 2025 - Registration</title>
    <link rel="stylesheet" href="styles/styles.css">
</head>
<body>
    <div class="form-container">
        <img src="images/logo.jpg" alt="FIFA Esports 2025" class="fifa-logo">
        <h2>Register for FIFA Esports 2025</h2>
        <form method="POST" action="register.php">
            <label>Username:</label>
            <input type="text" name="username" required>
            
            <label>Password:</label>
            <input type="password" name="password" required>
            
            <label>Favourite FIFA Players/Teams:</label>
            <textarea name="custom_data" required></textarea>
            
            <label>A word that describes you:</label>
            <input type="text" name="word_choice" required>
            
            <input type="submit" value="Register">
        </form>
        <p class="register-link">
            Already have an account? <a href="login.php">Login</a>
        </p>
    </div>
</body>
</html>

<?php
require '/var/secure/config.php';
require 'logger.php'; // 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

    // Collect inputs
    $username = trim($_POST["username"]);
    $password = $_POST["password"];
    $custom_data = $_POST["custom_data"];
    $word_choice = trim($_POST["word_choice"]);

    // Generate random salt
    $salt = bin2hex(random_bytes(16));

    // Hash password with salt + pepper
    $pwd_peppered = hash_hmac("sha256", $password, GLOBAL_PEPPER);
    $pwd_salted = $salt . $pwd_peppered;
    $password_hash = password_hash($pwd_salted, PASSWORD_BCRYPT);

    // Encrypt custom data
    $encryption_key = base64_encode(openssl_random_pseudo_bytes(32));
    $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length("AES-256-CBC"));
    $encrypted_data = openssl_encrypt($custom_data, "AES-256-CBC", $encryption_key, 0, $iv);
    $final_data = base64_encode($encrypted_data . "::" . $iv . "::" . $encryption_key);

    // Insert into DB
    $stmt = $conn->prepare("INSERT INTO users (username, password_hash, salt, custom_data, word_choice) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $username, $password_hash, $salt, $final_data, $word_choice);

    if ($stmt->execute()) {
        // Log successful registration
        log_access($_SERVER['REQUEST_URI'], 1);

        echo "
        <div id='popup' class='popup'>
            <div class='popup-content'>
                <h3>✅ Registration Successful!</h3>
                <p>Your account has been created.</p>
                <a href='login.php' class='popup-btn'>Go to Login</a>
            </div>
        </div>
        <script>
            document.getElementById('popup').style.display = 'flex';
            setTimeout(function() {
                window.location.href = 'login.php';
            }, 3000);
        </script>";
    } else {
        //Log failed registration
        log_access($_SERVER['REQUEST_URI'], 0);

        echo "
        <div id='popup' class='popup'>
            <div class='popup-content'>
                <h3>❌ Registration Failed!</h3>
                <p>Error: " . htmlspecialchars($stmt->error) . "</p>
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
