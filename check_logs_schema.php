<?php
$host   = "localhost";
$dbname = "rfid_attendancesystem"; 
$user   = "root"; 
$pass   = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    
    echo "AttendanceLogs Column types:\n";
    $stmt = $pdo->query("DESCRIBE AttendanceLogs");
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo $row['Field'] . " - " . $row['Type'] . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
