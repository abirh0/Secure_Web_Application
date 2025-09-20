<?php
session_start();

// If user is not logged in, just send them back to login
if (!isset($_SESSION["username"])) {
    header("Location: login.php");
    exit();
}

// Destroy session
session_unset();
session_destroy();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Logout - FIFA Esports 2025</title>
    <link rel="stylesheet" href="styles/styles.css">
</head>
<body>
    <!-- Popup -->
    <div id="popup" class="popup" style="display:flex;">
        <div class="popup-content">
            <h3>You have been logged out</h3>
            <p>Redirecting to login page...</p>
        </div>
    </div>

    <script>
        // Auto close popup + redirect
        setTimeout(function() {
            document.getElementById('popup').style.opacity = '0';
            setTimeout(function() {
                window.location.href = 'login.php';
            }, 500); // wait for fade before redirect
        }, 3000); // 3s visible
    </script>
</body>
</html>
