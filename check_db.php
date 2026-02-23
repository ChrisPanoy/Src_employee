<?php
$host   = "localhost";
$dbname = "rfid_attendancesystem"; 
$user   = "root"; 
$pass   = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $stmt = $pdo->query("DESCRIBE Employees");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    file_put_contents('debug_columns.txt', implode("\n", $columns));
    echo "Success";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
