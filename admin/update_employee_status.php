<?php
require_once '../core/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employeeID = $_POST['employee_id'] ?? null;
    $status = $_POST['status'] ?? null;
    $remarks = $_POST['remarks'] ?? 'No remarks provided';

    if ($employeeID === null) {
        echo json_encode(['success' => false, 'message' => 'Employee ID is required.']);
        exit;
    }

    try {
        // Helper to sync logs for a period
        $syncLogs = function($pdo, $eid, $type, $start, $end, $rem) {
            if (!$start || !$end) return;
            
            $startDate = new DateTime($start);
            $endDate = new DateTime($end);
            $interval = new DateInterval('P1D');
            $period = new DatePeriod($startDate, $interval, $endDate->modify('+1 day'));

            foreach ($period as $date) {
                $logDay = $date->format('Y-m-d');
                // Use a specific time for the log entry if it's the start/end day, or mid-day otherwise
                $logTime = ($date->format('Y-m-d') === $startDate->format('Y-m-d')) ? $start : $logDay . ' 08:00:00';
                
                $check = $pdo->prepare("SELECT LogID FROM AttendanceLogs WHERE EmployeeID = ? AND DATE(LogTime) = ? AND LogType NOT IN ('IN', 'OUT') LIMIT 1");
                $check->execute([$eid, $logDay]);
                $logID = $check->fetchColumn();

                if ($logID) {
                    $upd = $pdo->prepare("UPDATE AttendanceLogs SET LogType = ?, LogStart = ?, LogEnd = ?, Remarks = ?, Status = 'Valid' WHERE LogID = ?");
                    $upd->execute([$type, $start, $end, $rem, $logID]);
                } else {
                    $ins = $pdo->prepare("INSERT INTO AttendanceLogs (EmployeeID, LogTime, LogType, LogStart, LogEnd, Remarks, Status) 
                                          VALUES (?, ?, ?, ?, ?, ?, 'Valid')");
                    $ins->execute([$eid, $logTime, $type, $start, $end, $rem]);
                }
            }
        };

        // --- 1. HANDLE SCHEDULE UPDATE ACTION ---
        if (isset($_POST['action']) && $_POST['action'] === 'update_schedule') {
            $start = $_POST['status_start'] ?? null;
            $end = $_POST['status_end'] ?? null;
            
            // Update the Employee's Current Schedule
            $stmt = $pdo->prepare("UPDATE Employees SET StatusStartTime = ?, StatusEndTime = ? WHERE EmployeeID = ?");
            $stmt->execute([$start, $end, $employeeID]);

            // Sync with AttendanceLogs if a special status is already active
            $emp = $pdo->prepare("SELECT CurrentStatus, Remarks FROM Employees WHERE EmployeeID = ?");
            $emp->execute([$employeeID]);
            $current = $emp->fetch(PDO::FETCH_ASSOC);
            
            if ($current && in_array($current['CurrentStatus'], ['ON TRAVEL', 'OFFICIAL BUSINESS', 'OUTSIDE', 'ABSENT'])) {
                $syncLogs($pdo, $employeeID, $current['CurrentStatus'], $start, $end, $current['Remarks'] ?: $remarks);
            }
            
            echo json_encode(['success' => true, 'message' => 'Schedule and logs synchronized successfully.']);
            exit;
        }

        // --- 2. HANDLE STATUS CHANGE ACTION ---

        // Fetch current employee data
        $empStmt = $pdo->prepare("SELECT CurrentStatus, StatusStartTime, StatusEndTime FROM Employees WHERE EmployeeID = ?");
        $empStmt->execute([$employeeID]);
        $empData = $empStmt->fetch(PDO::FETCH_ASSOC);
        $oldStatus = $empData['CurrentStatus'] ?: 'NORMAL';

        // Convert 'NORMAL' to NULL to resume automatic tracking
        $dbStatus = ($status === 'NORMAL' || empty($status)) ? null : $status;

        if ($dbStatus === null) {
            // Reverting to NORMAL: Clear schedules in Employees table
            $stmt = $pdo->prepare("UPDATE Employees SET CurrentStatus = NULL, StatusStartTime = NULL, StatusEndTime = NULL WHERE EmployeeID = ?");
            $stmt->execute([$employeeID]);
            // (We keep historical logs as audit trail)
        } else {
            // Setting a Manual Status
            $stmt = $pdo->prepare("UPDATE Employees SET CurrentStatus = ?, Remarks = ? WHERE EmployeeID = ?");
            $stmt->execute([$dbStatus, $remarks, $employeeID]);

            // Synchronize logs for the period
            $start = $empData['StatusStartTime'];
            $end = $empData['StatusEndTime'];
            
            if ($start && $end) {
                $syncLogs($pdo, $employeeID, $status, $start, $end, $remarks);
            } else {
                // No schedule set yet, just log for today as a placeholder
                $today = date('Y-m-d');
                $check = $pdo->prepare("SELECT LogID FROM AttendanceLogs WHERE EmployeeID = ? AND DATE(LogTime) = ? AND LogType NOT IN ('IN', 'OUT') LIMIT 1");
                $check->execute([$employeeID, $today]);
                $logID = $check->fetchColumn();
                
                if ($logID) {
                    $pdo->prepare("UPDATE AttendanceLogs SET LogType = ?, Remarks = ?, Status = 'Valid' WHERE LogID = ?")
                        ->execute([$status, $remarks, $logID]);
                } else {
                    $pdo->prepare("INSERT INTO AttendanceLogs (EmployeeID, LogTime, LogType, Remarks, Status) VALUES (?, NOW(), ?, ?, 'Valid')")
                        ->execute([$employeeID, $status, $remarks]);
                }
            }
        }

        // --- 3. AUDIT TRAIL ---
        $logSql = "INSERT INTO AdminLogs (AdminID, EmployeeID, ActionType, OldStatus, NewStatus, Remarks) 
                   VALUES (:aid, :eid, 'Status Override', :old, :new, :rem)";
        $logStmt = $pdo->prepare($logSql);
        $logStmt->execute([
            'aid' => $_SESSION['admin_id'] ?? 1,
            'eid' => $employeeID,
            'old' => $oldStatus,
            'new' => $status,
            'rem' => $remarks
        ]);

        echo json_encode(['success' => true, 'message' => 'Status and historical records updated successfully.']);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
?>
