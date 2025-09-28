<?php
// ==========================
// Authentication Middleware
// ==========================

// Always start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '/var/secure/config.php';
require_once __DIR__ . '/../logger.php';

/**
 * Enforce authentication
 * @param bool $require2FA  Whether 2FA verification is mandatory
 * @return void
 */
function enforce_auth($require2FA = false) {
    // ✅ Must be logged in
    if (empty($_SESSION["username"])) {
        log_access($_SERVER['REQUEST_URI'], 0);
        show_forbidden(
            "You must be logged in to access this page.",
            "/kit214-a1-abirh0/login.php"
        );
    }

    // ✅ Must pass 2FA if required
    if ($require2FA) {
        if (empty($_SESSION["2fa_enabled"])) {
            // 2FA not enabled yet → redirect to enable page
            log_access($_SERVER['REQUEST_URI'], 0);
            show_forbidden(
                "You must enable Two-Factor Authentication (2FA) to continue.",
                "/kit214-a1-abirh0/2fa/2fa.php"
            );
        }

        if (empty($_SESSION["2fa_verified"]) || $_SESSION["2fa_verified"] !== true) {
            // 2FA enabled but not yet verified → redirect to verification page
            log_access($_SERVER['REQUEST_URI'], 0);
            show_forbidden(
                "You must verify Two-Factor Authentication (2FA) to continue.",
                "/kit214-a1-abirh0/2fa/verify_login_2fa.php"
            );
        }
    }
    

    // ✅ Success
    log_access($_SERVER['REQUEST_URI'], 1);
}

/**
 * Show styled forbidden popup + auto redirect
 */
function show_forbidden($message, $redirectUrl) {
    http_response_code(403);
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>403 Forbidden</title>
        <link rel="stylesheet" href="/kit214-a1-abirh0/styles/styles.css">
    </head>
    <body>
        <div style="padding:20px; background:#222; color:#fff; border-radius:8px; max-width:500px; margin:80px auto; text-align:center;">
            <h2>🚫 403 Forbidden</h2>
            <p><?= htmlspecialchars($message) ?></p>
            <br>
            <p><a href="<?= htmlspecialchars($redirectUrl) ?>">Continue</a></p>
        </div>
        <script>
            setTimeout(function() {
                window.location.href = "<?= htmlspecialchars($redirectUrl) ?>";
            }, 3000);
        </script>
    </body>
    </html>
    <?php
    exit();
}
