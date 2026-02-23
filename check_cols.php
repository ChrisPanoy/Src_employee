<?php
require_once 'core/config.php';
$stmt = $pdo->query("DESCRIBE Employees");
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($columns);
?>
