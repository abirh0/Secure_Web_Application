<?php
session_start();
require '/var/secure/config.php';
require 'logger.php';

// ======================
// Authentication Checks
// ======================

// 1) Must be logged in
if (!isset($_SESSION["username"])) {
    log_access($_SERVER['REQUEST_URI'], 0); // denied
    header("Location: login.php");
    exit();
}

$username = $_SESSION["username"];

// 2) Must have 2FA enabled
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("DB connection failed: " . $conn->connect_error);
}

$stmt = $conn->prepare("SELECT twofa_secret FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($secret);
$stmt->fetch();
$stmt->close();
$conn->close();

if (empty($secret)) {
    // 🚫 No 2FA → forbidden
    log_access($_SERVER['REQUEST_URI'], 0);
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>403 Forbidden</title>
        <link rel="stylesheet" href="styles/styles.css">
    </head>
    <body>
    <div id="popup" class="popup" style="display:flex;">
        <div class="popup-content error-popup">
            <h3>🚫 403 Forbidden</h3>
            <p>This page requires <strong>Two-Factor Authentication</strong>.</p>
            <p style="margin-top:15px;">
                <a href="home.php" class="popup-btn">⬅ Back to Home</a>
            </p>
        </div>
    </div>
    <script>
        setTimeout(function(){ window.location.href = "home.php"; }, 3000);
    </script>
    </body>
    </html>
    <?php
    exit();
}

// ✅ Passed login + 2FA
log_access($_SERVER['REQUEST_URI'], 1);

// ======================
// API Demo Feature
// ======================
$teamData = null;
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $team = trim($_POST["team"]);
    if (!empty($team)) {
        $url = "https://www.thesportsdb.com/api/v1/json/3/searchteams.php?t=" . urlencode($team);
        $response = file_get_contents($url);

        if ($response !== false) {
            $teamData = json_decode($response, true);
            if (!$teamData["teams"]) {
                $error = "⚠ No team found with that name.";
            }
        } else {
            $error = "⚠ API request failed.";
        }
    } else {
        $error = "⚠ Please enter a team name.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>API Demo - FIFA Esports 2025</title>
    <link rel="stylesheet" href="styles/styles.css">
</head>
<body>
<div class="form-container">
    <h2>⚽ Football Team Search (SportsDB API)</h2>

    <form method="POST" class="filter-form">
        <input type="text" name="team" placeholder="Enter Football Team" required>
        <input type="submit" value="Search">
    </form>

    <?php if ($error): ?>
        <p style="color:red;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <?php if ($teamData && $teamData["teams"]): 
        $team = $teamData["teams"][0]; ?>
        <div style="margin-top:20px;">
            <h3><?= htmlspecialchars($team["strTeam"]) ?></h3>
            <?php if ($team["strTeamBadge"]): ?>
                <img src="<?= $team["strTeamBadge"] ?>" alt="Team Badge" style="max-width:120px; margin:10px;">
            <?php endif; ?>
            <p>🏟 <strong>Stadium:</strong> <?= htmlspecialchars($team["strStadium"]) ?></p>
            <p>🌍 <strong>Country:</strong> <?= htmlspecialchars($team["strCountry"]) ?></p>
            <p>📅 <strong>Formed:</strong> <?= htmlspecialchars($team["intFormedYear"]) ?></p>
            <p>ℹ <strong>Description:</strong> <?= htmlspecialchars($team["strDescriptionEN"]) ?></p>
        </div>
    <?php endif; ?>

    <p style="margin-top:20px;">
        <a href="home.php" class="popup-btn">⬅ Back to Home</a>
    </p>
</div>
</body>
</html>
