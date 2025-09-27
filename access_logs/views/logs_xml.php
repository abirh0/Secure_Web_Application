<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: ../../login.php");
    exit();
}
?>
<?php
header("Content-Type: application/xml");
$xml = new SimpleXMLElement('<logs/>');
foreach ($logs as $log) {
    $entry = $xml->addChild('log');
    foreach ($log as $key => $value) {
        $entry->addChild($key, htmlspecialchars($value));
    }
}
echo $xml->asXML();
exit();
