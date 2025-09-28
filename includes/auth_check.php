<?php
session_start();
require_once '/var/secure/config.php';
require_once __DIR__ . '/../logger.php'; // correct relative path

function enforce_auth($require2FA = false) {
    // Not logged in
    if (!isset($_SESSION["username"])) {
        log_access($_SERVER['REQUEST_URI'], 0);
        show_forbidden(
            "You must be logged in to access this page.",
            "/kit214-a1-abirh0/login.php"
        );
    }

    // 2FA required
    if ($require2FA && (!isset($_SESSION["2fa_verified"]) || $_SESSION["2fa_verified"] !== true)) {
        log_access($_SERVER['REQUEST_URI'], 0);
        show_forbidden(
            "You must verify Two-Factor Authentication (2FA) to continue.",
            "/kit214-a1-abirh0/2fa/2fa.php"
        );
    }

    // Success
    log_access($_SERVER['REQUEST_URI'], 1);
    return true;
}

function show_forbidden($message, $redirectUrl) {
    http_response_code(403);
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>403 Forbidden</title>
        <link rel="stylesheet" href="../styles/styles.css">
        <style>
            body { 
                display:flex; justify-content:center; align-items:center; 
                height:100vh; background:#111; color:#fff; margin:0; 
            }
            .popup { 
                background:#222; padding:25px 35px; border-radius:12px; 
                box-shadow:0 0 15px rgba(0,0,0,0.5); text-align:center; 
                opacity:1; transition: opacity 0.6s ease; 
            }
            .popup h2 { margin:0 0 10px; color:#ff5555; }
            .popup a { color:#4cafef; text-decoration:none; }
        </style>
    </head>
    <body>
        <div id="popup" class="popup">
            <h2>403 Forbidden 🚫</h2>
            <p><?= htmlspecialchars($message) ?></p>
            <p><a href="<?= htmlspecialchars($redirectUrl) ?>">🔑 Continue</a></p>
        </div>

        <script>
            // Wait 3s, fade out, then redirect
            setTimeout(function() {
                let popup = document.getElementById('popup');
                popup.style.opacity = '0';
                setTimeout(function() {
                    window.location.href = "<?= htmlspecialchars($redirectUrl) ?>";
                }, 600); // wait for fade out
            }, 3000); // show popup for 3s
        </script>
    </body>
    </html>
    <?php
    exit();
}
