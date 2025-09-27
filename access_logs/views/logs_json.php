

<?php
header("Content-Type: application/json");
echo json_encode($logs, JSON_PRETTY_PRINT);
exit();
