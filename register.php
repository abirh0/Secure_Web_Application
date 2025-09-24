<?php session_start(); ?>

<!DOCTYPE html>
<html>
<head>
    <title>FIFA Esports 2025 - Registration</title>
    <link rel="stylesheet" href="styles/styles.css">
    <script src="scripts/validation.js" defer></script> <!-- Client-side validation -->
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
require 'logger.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

    // Collect inputs
    $username = trim($_POST["username"]);
    $password = $_POST["password"];
    $custom_data = trim($_POST["custom_data"]);
    $word_choice = trim($_POST["word_choice"]);

    // ========================
    // SERVER-SIDE VALIDATION
    // ========================
    $errors = [];

    if (empty($username) || !preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
        $errors[] = "Invalid username. Must be 3–20 letters, numbers, or underscores.";
    }

    if (empty($password) || strlen($password) < 8 || 
        !preg_match('/[A-Za-z]/', $password) || 
        !preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must be at least 8 characters and contain both letters and numbers.";
    }

    if (empty($custom_data)) {
        $errors[] = "Please enter your FIFA favourites.";
    }

    if (empty($word_choice) || !preg_match('/^[a-zA-Z]+$/', $word_choice)) {
        $errors[] = "Word choice must be a single word (letters only).";
    }

    // If there are validation errors
    if (!empty($errors)) {
        log_access($_SERVER['REQUEST_URI'], 0);
        echo "
        <div id='popup' class='popup' style='display:flex;'>
            <div class='popup-content error-popup'>
                <h3>❌ Registration Failed!</h3>
                <ul style='text-align:left;'>";
        foreach ($errors as $err) {
            echo "<li>" . htmlspecialchars($err) . "</li>";
        }
        echo "</ul>
            </div>
        </div>
        <script>
            setTimeout(function() {
                document.getElementById('popup').style.opacity = '0';
                setTimeout(function(){
                    document.getElementById('popup').style.display = 'none';
                }, 500);
            }, 4000);
        </script>";
        exit();
    }

    // ========================
    // SECURE STORAGE
    // ========================

    $salt = bin2hex(random_bytes(16));
    $pwd_peppered = hash_hmac("sha256", $password, GLOBAL_PEPPER);
    $pwd_salted = $salt . $pwd_peppered;
    $password_hash = password_hash($pwd_salted, PASSWORD_BCRYPT);

    // Encrypt custom data
    $encryption_key = base64_encode(openssl_random_pseudo_bytes(32));
    $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length("AES-256-CBC"));
    $encrypted_data = openssl_encrypt($custom_data, "AES-256-CBC", $encryption_key, 0, $iv);
    $final_data = base64_encode($encrypted_data . "::" . $iv . "::" . $encryption_key);

    $stmt = $conn->prepare("INSERT INTO users (username, password_hash, salt, custom_data, word_choice) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $username, $password_hash, $salt, $final_data, $word_choice);

    if ($stmt->execute()) {
        log_access($_SERVER['REQUEST_URI'], 1);
        echo "
        <div id='popup' class='popup' style='display:flex;'>
            <div class='popup-content'>
                <h3>✅ Registration Successful!</h3>
                <p>Your account has been created.</p>
                <a href='login.php' class='popup-btn'>Go to Login</a>
            </div>
        </div>
        <script>
            setTimeout(function() {
                window.location.href = 'login.php';
            }, 3000);
        </script>";
    } else {
        log_access($_SERVER['REQUEST_URI'], 0);
        echo "
        <div id='popup' class='popup' style='display:flex;'>
            <div class='popup-content error-popup'>
                <h3>❌ Registration Failed!</h3>
                <p>Error: " . htmlspecialchars($stmt->error) . "</p>
            </div>
        </div>
        <script>
            setTimeout(function() {
                document.getElementById('popup').style.opacity = '0';
                setTimeout(function(){
                    document.getElementById('popup').style.display = 'none';
                }, 500);
            }, 4000);
        </script>";
    }

    $stmt->close();
    $conn->close();
}
?>
