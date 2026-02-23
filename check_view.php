<?php
require_once 'core/config.php';
$stmt = $pdo->query("SHOW CREATE VIEW vwEmployeeCurrentStatus");
$res = $stmt->fetch();
echo $res['Create View'];
?>
