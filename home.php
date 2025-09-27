
<?php

session_start();

require '/var/secure/config.php';
require 'vendor/autoload.php';
require 'logger.php'; 

use GuzzleHttp\Client;

// Check login
if (!isset($_SESSION["username"])) {
    header("HTTP/1.0 403 Forbidden");
    log_access($_SERVER['REQUEST_URI'], 0); // denied
    exit("403 Forbidden");
}

// allowed
log_access($_SERVER['REQUEST_URI'], 1);

$username = $_SESSION["username"];

// Fetch user data
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

$stmt = $conn->prepare("SELECT custom_data, word_choice FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($encrypted_data, $word_choice);
$stmt->fetch();
$stmt->close();
$conn->close();

// Decrypt custom FIFA favourites
list($encrypted, $iv, $key) = explode("::", base64_decode($encrypted_data));
$custom_data = openssl_decrypt($encrypted, "AES-256-CBC", $key, 0, $iv);

// Call Words API for synonyms
$synonyms = [];
try {
    $client = new Client();
    $response = $client->request('GET', 'https://wordsapiv1.p.rapidapi.com/words/' . $word_choice . '/synonyms', [
        'headers' => [
            'x-rapidapi-host' => 'wordsapiv1.p.rapidapi.com',
            'X-RapidAPI-Key' => RAPIDAPI_KEY
        ]
    ]);
    $apiData = json_decode($response->getBody(), true);
    $synonyms = $apiData["synonyms"] ?? [];
} catch (Exception $e) {
    $synonyms = ["Error fetching synonyms"];
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Secure Home - FIFA Esports 2025</title>
    <link rel="stylesheet" href="styles/styles.css">
</head>
<body>
    <div class="form-container">
        <img src="images/logo.jpg" alt="FIFA Esports 2025" class="fifa-logo">
        <h2>Welcome, <?php echo htmlspecialchars($username); ?>!</h2>

        <h3 style="color:#00ff88; margin-top:15px;">Your FIFA Favourites:</h3>
        <p><?php echo nl2br(htmlspecialchars($custom_data)); ?></p>

        <h3 style="color:#00c8ff; margin-top:15px;">Word you chose:</h3>
        <p><strong><?php echo htmlspecialchars($word_choice); ?></strong></p>

        <h3 style="color:#ffcc00; margin-top:15px;">Synonyms:</h3>
        <ul>
            <?php foreach ($synonyms as $s) { echo "<li>" . htmlspecialchars($s) . "</li>"; } ?>
        </ul>

        <p style="margin-top:20px;">
            
            <a href="access_logs/access_logs.php">Access Logs</a> |
              <a href="api_demo.php">API Demo Page</a> |
              <a href="2fa/2fa.php">Enable 2FA</a> 
              <br>
              <br>
              <a href="logout.php" class="logout-btn">Logout</a>
        </p>
    </div>
</body>
</html>
