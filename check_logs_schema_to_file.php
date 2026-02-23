<?php
$host   = "localhost";
$dbname = "rfid_attendancesystem"; 
$user   = "root"; 
$pass   = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $stmt = $pdo->query("DESCRIBE AttendanceLogs");
    $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
    file_put_contents('logs_schema.txt', print_r($res, true));
    echo "Done";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
