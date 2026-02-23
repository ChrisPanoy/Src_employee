<?php
header('Content-Type: application/json');
require_once 'core/config.php';

try {
    $sql = "SELECT 
                al.LogID, 
                al.LogTime, 
                al.LogType, 
                al.Status, 
                al.Remarks,
                e.FirstName, 
                e.LastName,
                e.photo_path
            FROM AttendanceLogs al
            JOIN Employees e ON al.EmployeeID = e.EmployeeID
            WHERE DATE(al.LogTime) = CURDATE()
            ORDER BY al.LogTime DESC
            LIMIT 10";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'data' => $logs]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
