<?php
require '/var/secure/config.php';
require '../vendor/autoload.php';
require '../logger.php';

if (!isset($_SESSION["username"])) {
    header("HTTP/1.0 403 Forbidden");
    log_access($_SERVER['REQUEST_URI'], 0); // denied
    exit("403 Forbidden");
}
use OTPHP\TOTP;

session_start();
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

$username = $_SESSION['username'];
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
    $totp->setLabel($username);
    $totp->setIssuer("KIT214-514 Secure Login Program");

    if ($totp->verify($code)) {
        echo "<div class='form-container'><h2>✅ 2FA Enabled</h2><p>Next time you log in, you will need your Authenticator app.</p><a href='home.php' class='popup-btn'>Go to Home</a></div>";
    } else {
        echo "<div class='form-container'><h2>❌ Invalid Code</h2><p>Try again.</p><a href='2fa.php' class='popup-btn'>Back</a></div>";
    }
}
?>
