<?php
require '../logger.php';
session_start();
if (!isset($_SESSION["username"])) {
    header("HTTP/1.0 403 Forbidden");
    log_access($_SERVER['REQUEST_URI'], 0); // denied
    exit("403 Forbidden");
}
if (!isset($_SESSION['recovery_codes'])) {
    die("No recovery codes available.");
}

$codes = $_SESSION['recovery_codes'];
unset($_SESSION['recovery_codes']); // prevent multiple downloads

header('Content-Type: text/plain');
header('Content-Disposition: attachment; filename="recovery_codes.txt"');

echo "Your FIFA Esports Recovery Codes:\n\n";
foreach ($codes as $c) {
    echo $c . "\n";
}
exit();
?>
