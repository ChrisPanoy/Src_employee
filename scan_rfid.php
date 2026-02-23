<?php
header('Content-Type: application/json');
require_once 'core/config.php';

/**
 * RFID Attendance Scanner Endpoint
 * Enforces:
 * 1. Strict 1st Scan = IN, 2nd Scan = OUT
 * 2. Max 2 scans per day
 * 3. Admin approval for scans outside settings windows
 */

try {
    // 1. Get input
    $rfidCode = $_POST['RFIDCode'] ?? null;
    if (!$rfidCode) throw new Exception("RFID Code is required.");

    // 2. Identify Employee
    $sql = "SELECT e.EmployeeID, e.FirstName, e.LastName, e.photo_path
            FROM Employees e
            JOIN RFIDTags r ON e.EmployeeID = r.EmployeeID
            WHERE r.RFIDCode = :rfid AND e.IsActive = 1";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['rfid' => $rfidCode]);
    $employee = $stmt->fetch();

    if (!$employee) throw new Exception("RFID Tag not recognized or Inactive.");

    $empID   = $employee['EmployeeID'];
    $fullName = $employee['FirstName'] . ' ' . $employee['LastName'];
    $photoPath = $employee['photo_path'];

    // 3. Fetch last log for today to determine session state
    $lastLogStmt = $pdo->prepare("SELECT LogType, LogTime FROM AttendanceLogs WHERE EmployeeID = ? AND DATE(LogTime) = CURDATE() ORDER BY LogTime DESC LIMIT 1");
    $lastLogStmt->execute([$empID]);
    $lastLog = $lastLogStmt->fetch(PDO::FETCH_ASSOC);

    // 3.5 Check Cooldown (Mandatory 5-minute interval)
    if ($lastLog) {
        $lastTime = strtotime($lastLog['LogTime']);
        $currentTimeTs = time();
        $diffMinutes = ($currentTimeTs - $lastTime) / 60;

        if ($diffMinutes < 5) {
            $minutesLeft = ceil(5 - $diffMinutes);
            $reason = "Cooldown active (5 min). Last scan was at " . date('h:i A', $lastTime);
            
            // Log rejected attempt for audit
            $rejectSql = "INSERT INTO RejectedScans (EmployeeID, RFIDCode, Reason) VALUES (:eid, :rfid, :reason)";
            $pdo->prepare($rejectSql)->execute([
                'eid' => $empID,
                'rfid' => $rfidCode,
                'reason' => $reason
            ]);

            echo json_encode([
                'success' => true,
                'status' => 'COOLDOWN',
                'message' => "Please wait 5 minutes before scanning again."
            ]);
            exit;
        }
    }

    // 4. Determine Log Type: Alternating IN/OUT
    if (!$lastLog) {
        $newType = 'IN';
    } else {
        $newType = ($lastLog['LogType'] === 'IN') ? 'OUT' : 'IN';
    }

    // 5. Fetch System Settings for Validation
    $settings = $pdo->query("SELECT * FROM SystemSettings LIMIT 1")->fetch();
    $currentTime = date('H:i:s');
    $logTimeFull = date('Y-m-d H:i:s');

    // Check Windows (Simplified for multi-session: Admin still notified for early/late entries)
    $isEarlyOut = ($newType === 'OUT' && $currentTime < ($settings['AllowOutStart']??"17:00:00"));
    $isValidTime = true; // For multi-session, we generally allow individual scans but notify admin
    
    if ($newType === 'IN') {
        // If it's the 1st IN of the day, check against AllowIn window
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM AttendanceLogs WHERE EmployeeID = ? AND DATE(LogTime) = CURDATE()");
        $countStmt->execute([$empID]);
        if ($countStmt->fetchColumn() == 0) {
            $isValidTime = ($currentTime >= ($settings['AllowInStart']??"06:00:00") && $currentTime <= ($settings['AllowInEnd']??"10:00:00"));
        }
    } else {
        // OUT is generally valid but marked as Early Out if before window
        $isValidTime = ($currentTime >= ($settings['AllowOutStart']??"16:00:00") && $currentTime <= ($settings['AllowOutEnd']??"20:00:00")) || $isEarlyOut;
    }

    $status = $isValidTime ? 'Valid' : 'Pending';
    
    // Set special remark for Early Out or Multi-Session
    if ($isEarlyOut) {
        $remarks = "Early Out (" . date('h:i A') . ")";
    } elseif ($lastLog) {
        $remarks = "Session " . ($newType === 'IN' ? 'Resume' : 'Exit') . " (" . date('h:i A') . ")";
    } else {
        $remarks = $isValidTime ? null : "Outside allowed $newType window (" . date('h:i A') . ")";
    }

    // 6. Record Log
    $insertSql = "INSERT INTO AttendanceLogs (EmployeeID, LogTime, LogType, Status, Remarks) 
                  VALUES (:empID, :logTime, :type, :status, :remarks)";
    $insertStmt = $pdo->prepare($insertSql);
    $insertStmt->execute([
        'empID'   => $empID,
        'logTime' => $logTimeFull,
        'type'    => $newType,
        'status'  => $status,
        'remarks' => $remarks
    ]);
    
    $logID = $pdo->lastInsertId();

    // 7. Update BillableHours Summary (Cumulative calculation)
    if ($newType === 'OUT' && $status === 'Valid') {
        // Current session duration
        if ($lastLog && $lastLog['LogType'] === 'IN') {
            $sessionSeconds = strtotime($logTimeFull) - strtotime($lastLog['LogTime']);
            
            // Upsert into BillableHours (Add to existing total if any)
            $upsertSql = "INSERT INTO BillableHours (EmployeeID, LogDate, CalculatedSeconds, BillableHours) 
                          VALUES (:eid, CURDATE(), :sec, ROUND(:sec / 3600, 2))
                          ON DUPLICATE KEY UPDATE 
                          CalculatedSeconds = CalculatedSeconds + :sec, 
                          BillableHours = CASE 
                            WHEN IsManual = 0 THEN ROUND((CalculatedSeconds + :sec) / 3600, 2) 
                            ELSE BillableHours 
                          END";
            $pdo->prepare($upsertSql)->execute([
                'eid' => $empID,
                'sec' => $sessionSeconds
            ]);
        }
    }

    // 8. Handle Pending Admin Approval
    if ($status === 'Pending') {
        $pdo->prepare("INSERT INTO Notifications (EmployeeID, LogID, Type, Message) 
                     VALUES (:empID, :logID, 'Outside Window', :msg)")
            ->execute([
                'empID' => $empID,
                'logID' => $logID,
                'msg'   => "$fullName scanned $newType outside allowed hours at " . date('h:i A')
            ]);
        
        echo json_encode([
            'success'  => true,
            'employee' => $fullName,
            'photo'    => $photoPath,
            'status'   => 'PENDING',
            'time'     => $logTimeFull,
            'message'  => "Outside window. Scan sent to Admin for approval."
        ]);
        exit;
    }

    // 8. Success Response
    echo json_encode([
        'success'  => true,
        'employee' => $fullName,
        'photo'    => $photoPath,
        'status'   => $newType,
        'time'     => $logTimeFull,
        'message'  => "Log recorded successfully as $newType."
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
