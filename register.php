<?php session_start(); ?>
<!DOCTYPE html>
<html>
<head>
    <title>FIFA Esports 2025 - Registration</title>
    <style>
        body { font-family: Arial, sans-serif; background: #1d1f27; color: #f5f5f5; }
        .form-container { width: 400px; margin: 50px auto; padding: 20px; background: #2b2e3d; border-radius: 10px; }
        input, textarea { width: 100%; padding: 10px; margin: 8px 0; border-radius: 5px; border: none; }
        input[type="submit"] { background: #00aaff; color: white; cursor: pointer; }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>Register for FIFA Esports 2025</h2>
        <form method="POST" action="register.php">
            <label>Username:</label>
            <input type="text" name="username" required>
            
            <label>Password:</label>
            <input type="password" name="password" required>
            
            <label>Favourite FIFA Players/Teams:</label>
            <textarea name="custom_data" required></textarea>
            
            <label>A word that describes you (for API):</label>
            <input type="text" name="word_choice" required>
            
            <input type="submit" value="Register">
        </form>
    </div>
</body>
</html>

<?php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    require '/var/secure/pepper.php'; // GLOBAL_PEPPER
    $conn = new mysqli("localhost", "root", "auntor123", "Kit214-a1-abirh0");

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
        echo "<p style='color:lime;'>Registration successful! <a href='login.php'>Login here</a></p>";
    } else {
        echo "<p style='color:red;'>Error: " . $stmt->error . "</p>";
    }

    $stmt->close();
    $conn->close();
}
?>
