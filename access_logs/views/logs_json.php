<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: ../../login.php");
    exit();
}
?>
<?php
header("Content-Type: application/json");
echo json_encode($logs, JSON_PRETTY_PRINT);
exit();
