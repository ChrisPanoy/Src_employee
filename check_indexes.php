<?php
$pdo = new PDO('mysql:host=localhost;dbname=rfid_attendancesystem', 'root', '');
$stmt = $pdo->query('SHOW INDEX FROM AttendanceLogs');
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo $row['Column_name'] . " - " . $row['Key_name'] . "\n";
}
