<?php
require_once 'core/config.php';
$stmt = $pdo->query("SHOW CREATE VIEW vwEmployeeCurrentStatus");
$res = $stmt->fetch();
file_put_contents('view_definition.txt', $res['Create View']);
?>
