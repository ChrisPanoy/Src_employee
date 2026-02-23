<?php
require_once 'core/config.php';
$stmt = $pdo->query("DESCRIBE Employees");
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
file_put_contents('cols.txt', print_r($columns, true));
?>
