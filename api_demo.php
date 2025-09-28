<?php
// ✅ Enforce login + 2FA
require_once __DIR__ . "/includes/auth_check.php";
enforce_auth(true);

// Load config + logger safely
require_once '/var/secure/config.php';
require_once __DIR__ . '/logger.php';

// Safe session values
$username = $_SESSION["username"] ?? "Guest";

// ======================
// API Demo Feature
// ======================
$teamData = null;
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $team = trim($_POST["team"]);
    if (!empty($team)) {
        $url = "https://www.thesportsdb.com/api/v1/json/3/searchteams.php?t=" . urlencode($team);
        $response = @file_get_contents($url);

        if ($response !== false) {
            $teamData = json_decode($response, true);
            if (empty($teamData["teams"])) {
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

    <?php if (!empty($error)): ?>
        <p style="color:red;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <?php if (!empty($teamData["teams"])): 
        $team = $teamData["teams"][0]; ?>
        <div style="margin-top:20px;">
            <h3><?= htmlspecialchars($team["strTeam"]) ?></h3>
            <?php if (!empty($team["strTeamBadge"])): ?>
                <img src="<?= htmlspecialchars($team["strTeamBadge"]) ?>" alt="Team Badge" style="max-width:120px; margin:10px;">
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
