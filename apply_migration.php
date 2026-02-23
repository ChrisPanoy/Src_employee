<?php
$host   = "localhost";
$dbname = "rfid_attendancesystem"; 
$user   = "root"; 
$pass   = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Checking for columns...\n";
    $stmt = $pdo->query("DESCRIBE Employees");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('StatusStartTime', $columns)) {
        echo "Adding StatusStartTime...\n";
        $pdo->exec("ALTER TABLE Employees ADD COLUMN StatusStartTime DATETIME NULL AFTER CurrentStatus");
    }
    
    if (!in_array('StatusEndTime', $columns)) {
        echo "Adding StatusEndTime...\n";
        $pdo->exec("ALTER TABLE Employees ADD COLUMN StatusEndTime DATETIME NULL AFTER StatusStartTime");
    }

    if (!in_array('Remarks', $columns)) {
        echo "Adding Remarks...\n";
        $pdo->exec("ALTER TABLE Employees ADD COLUMN Remarks TEXT NULL AFTER StatusEndTime");
    }

    echo "Checking AttendanceLogs...\n";
    $stmt = $pdo->query("DESCRIBE AttendanceLogs");
    $logColumns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('LogStart', $logColumns)) {
        echo "Adding LogStart to AttendanceLogs...\n";
        $pdo->exec("ALTER TABLE AttendanceLogs ADD COLUMN LogStart DATETIME NULL");
    }

    if (!in_array('LogEnd', $logColumns)) {
        echo "Adding LogEnd to AttendanceLogs...\n";
        $pdo->exec("ALTER TABLE AttendanceLogs ADD COLUMN LogEnd DATETIME NULL");
    }

    // Add index to LogTime for optimization
    try {
        $pdo->exec("CREATE INDEX idx_logtime ON AttendanceLogs(LogTime)");
        echo "Index idx_logtime created.\n";
    } catch (Exception $e) {
        // Index might already exist
    }
    
    echo "Migration Successful!";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
