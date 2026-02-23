<?php
// core/cron_daily_reset.php
// MASTER DAEMON: Handles Daily Absence Marking & System Reset

require_once __DIR__ . '/config.php';

/**
 * Executes the full daily cycle:
 * 1. Ensure DB Schema is compatible
 * 2. Mark Absences for the current day
 * 3. Reset Transient Statuses for the next day
 */
function runSystemDailyCycle($pdo, $force = false) {
    try {
        // ALWAYS run schedule evaluation regardless of the daily reset cycle
        checkScheduledStatuses($pdo);

        $today = date('Y-m-d');
        
        // 0. SCHEMA SELF-HEAL (Ensure columns exist)
        ensureSchemaReady($pdo);

        // 1. DUPLICATE CHECK
        // Check if we already finished the "Absence + Reset" cycle for today
        $lastCycle = $pdo->query("SELECT LastResetDate FROM SystemSettings LIMIT 1")->fetchColumn();
        
        // At 23:59, we are finishing "Today". 
        // If it's already reset and we aren't in the force window (23:59), we skip.
        if (!$force && $lastCycle === $today) {
            return "ALREADY COMPLETE: Daily cycle for $today is done.";
        }

        $pdo->beginTransaction();

        // 2. ABSENCE EVALUATION
        // Find employees who didn't scan today and mark them
        $absenceCount = runAbsenceEvaluation($pdo, $today);

        // 3. SYSTEM RESET
        // Revert manual statuses (TRAVEL, BUSINESS, etc.) to NORMAL for tomorrow
        $pdo->exec("UPDATE Employees SET CurrentStatus = 'NORMAL'");
        
        // Mark old notifications as read
        $pdo->exec("UPDATE Notifications SET IsRead = 1 WHERE DATE(CreatedAt) < CURDATE()");

        // 4. MARK COMPLETION
        $pdo->prepare("UPDATE SystemSettings SET LastResetDate = ?")->execute([$today]);

        // 5. AUDIT LOG
        $logMsg = "Daily Auto-Process: Marked $absenceCount employees as ABSENT. System refreshed for next day.";
        $pdo->prepare("INSERT INTO AdminLogs (AdminID, EmployeeID, ActionType, Remarks) 
                      VALUES (0, 0, 'SYSTEM_DAEMON', ?)")
            ->execute([$logMsg]);

        $pdo->commit();
        return "SUCCESS: Cycle completed for $today. $logMsg";

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return "CRITICAL ERROR: " . $e->getMessage();
    }
}

/**
 * Marks Active employees with NO logs today as ABSENT
 */
function runAbsenceEvaluation($pdo, $date) {
    // Skip Sundays
    if (date('N', strtotime($date)) == 7) {
        return 0;
    }

    // Subquery: Employees who have ANY valid log today — including special-status logs
    // (ON TRAVEL / OFFICIAL BUSINESS / OUTSIDE are logged to AttendanceLogs by the override
    //  system, so these employees must NOT be double-marked as ABSENT here.)
    $scannedSubquery = "
        SELECT DISTINCT EmployeeID
        FROM   AttendanceLogs
        WHERE  DATE(LogTime) = :today
          AND  Status = 'Valid'
    ";

    // Main Query: Active employees NOT in the subquery
    $sql = "SELECT EmployeeID FROM Employees
            WHERE IsActive = 1
            AND EmployeeID NOT IN ({$scannedSubquery})";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['today' => $date]);
    $missed = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($missed)) return 0;

    $timestamp = $date . ' 23:59:59';
    $insert = $pdo->prepare(
        "INSERT INTO AttendanceLogs (EmployeeID, LogTime, LogType, Status, Remarks)
         VALUES (?, ?, 'ABSENT', 'Valid', 'Auto-tagged by System')"
    );

    $count = 0;
    foreach ($missed as $id) {
        $insert->execute([$id, $timestamp]);
        $count++;
    }
    return $count;
}

/**
 * Migration helper
 */
function ensureSchemaReady($pdo) {
    // Ensure SystemSettings row
    $count = $pdo->query("SELECT COUNT(*) FROM SystemSettings")->fetchColumn();
    if ($count == 0) $pdo->exec("INSERT INTO SystemSettings (WorkStart) VALUES ('08:00:00')");

    // Check Columns
    $columns = $pdo->query("SHOW COLUMNS FROM SystemSettings LIKE 'LastResetDate'")->fetch();
    if (!$columns) {
        $pdo->exec("ALTER TABLE SystemSettings ADD COLUMN LastResetDate DATE");
    }

    // Ensure AttendanceLogs.LogType is wide enough for 'OFFICIAL BUSINESS' (18 chars)
    $pdo->exec("ALTER TABLE AttendanceLogs MODIFY LogType VARCHAR(20)");

    // Ensure status columns (for safety in case manual run missed them)
    $cols = $pdo->query("SHOW COLUMNS FROM Employees LIKE 'StatusStartTime'")->fetch();
    if (!$cols) {
        $pdo->exec("ALTER TABLE Employees ADD COLUMN StatusStartTime DATETIME NULL, ADD COLUMN StatusEndTime DATETIME NULL");
    }
}

/**
 * Checks for expired special statuses and reverts the employee back to Normal (Auto)
 * tracking WITHOUT touching any AttendanceLogs records.
 *
 * DESIGN PRINCIPLE — Separation of Active Status vs Historical Record:
 *   - The attendance record (AttendanceLogs) for the day the special status was
 *     active is written ONCE by update_employee_status.php and is PERMANENT.
 *   - This function's sole job is to flip Employees.CurrentStatus back to NORMAL
 *     once StatusEndTime is past so that future evaluations use normal logic.
 *   - It must NEVER delete, overwrite, or add ABSENT logs — that would corrupt
 *     the historical record.
 *   - End-of-day runAbsenceEvaluation() will naturally skip these employees
 *     because their ON TRAVEL / etc. log (Status='Valid') already exists.
 */
function checkScheduledStatuses($pdo) {
    $now = date('Y-m-d H:i:s');

    // Find all employees whose assigned special status window has now closed
    $sql = "
        SELECT EmployeeID,
               CONCAT(FirstName, ' ', LastName) AS FullName,
               CurrentStatus
        FROM   Employees
        WHERE  CurrentStatus IN ('ON TRAVEL', 'OFFICIAL BUSINESS', 'OUTSIDE')
          AND  StatusEndTime IS NOT NULL
          AND  StatusEndTime <= :now
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['now' => $now]);
    $expired = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($expired)) return;

    // Revert each expired employee back to NORMAL tracking.
    // Historical AttendanceLogs records are NOT modified — they preserve the
    // fact that the employee was ON TRAVEL / OFFICIAL BUSINESS / OUTSIDE.
    $revert = $pdo->prepare("
        UPDATE Employees
        SET    CurrentStatus   = 'NORMAL',
               StatusStartTime = NULL,
               StatusEndTime   = NULL
        WHERE  EmployeeID = ?
    ");

    foreach ($expired as $emp) {
        $revert->execute([$emp['EmployeeID']]);
        error_log(
            "System: Auto-reverted {$emp['FullName']} from {$emp['CurrentStatus']} "
            . "back to NORMAL (status window expired at {$now}). "
            . "Historical attendance record preserved in AttendanceLogs."
        );
    }
}

// Support CLI/Cron
if (php_sapi_name() === 'cli') {
    $force = (isset($argv[1]) && $argv[1] == '--force');
    echo runSystemDailyCycle($pdo, $force) . "\n";
}
?>
