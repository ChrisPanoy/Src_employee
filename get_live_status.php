<?php
header('Content-Type: application/json');
require_once 'core/config.php';

/**
 * Live Status API — Dynamic Attendance Evaluation
 *
 * Priority 1: Assigned Special Status (ON TRAVEL / OFFICIAL BUSINESS / OUTSIDE)
 *             → Only if NOW() is within StatusStartTime..StatusEndTime
 * Priority 2: Valid scan record exists for today → IN / OUT / EARLY OUT
 * Priority 3: No scan + no active special status → ABSENT
 */

try {
    // -------------------------------------------------------------------
    // SYSTEM DAEMON TRIGGER (Daily Reset & Absence Logging)
    // This still writes ABSENT logs at EOD for reporting/audit purposes.
    // -------------------------------------------------------------------
    require_once 'core/cron_daily_reset.php';
    $time = date('H:i');

    if ($time === '23:59') {
        runSystemDailyCycle($pdo, true);
    } else {
        $today = date('Y-m-d');
        try {
            $last = $pdo->query("SELECT LastResetDate FROM SystemSettings LIMIT 1")->fetchColumn();
            if ($last !== $today) runSystemDailyCycle($pdo);
        } catch (Exception $e) {
            runSystemDailyCycle($pdo);
        }
    }
    // -------------------------------------------------------------------

    $now = date('Y-m-d H:i:s');

    // Fetch all active employees with their raw data
    $sql = "SELECT
                e.EmployeeID,
                CONCAT(e.FirstName, ' ', e.LastName)  AS FullName,
                e.Department,
                e.Position,
                e.photo_path                           AS ProfilePicture,
                e.CurrentStatus                        AS OverrideStatus,
                e.StatusStartTime,
                e.StatusEndTime,

                /* Most recent valid scan today (for last-seen display) */
                (SELECT MAX(LogTime)
                 FROM AttendanceLogs
                 WHERE EmployeeID = e.EmployeeID
                   AND DATE(LogTime) = CURDATE()
                   AND LogType IN ('IN', 'OUT'))       AS LastLogTime,

                /* Time-In = earliest IN today */
                (SELECT MIN(LogTime)
                 FROM AttendanceLogs
                 WHERE EmployeeID = e.EmployeeID
                   AND LogType   = 'IN'
                   AND DATE(LogTime) = CURDATE()
                   AND Status    = 'Valid')             AS TodayTimeIn,

                /* Time-Out = latest OUT today */
                (SELECT MAX(LogTime)
                 FROM AttendanceLogs
                 WHERE EmployeeID = e.EmployeeID
                   AND LogType   = 'OUT'
                   AND DATE(LogTime) = CURDATE()
                   AND Status    = 'Valid')             AS TodayTimeOut,

                /* Last scan log type today (for IN/OUT/EARLY OUT detection) */
                (SELECT LogType
                 FROM AttendanceLogs
                 WHERE EmployeeID = e.EmployeeID
                   AND DATE(LogTime) = CURDATE()
                   AND Status    = 'Valid'
                   AND LogType  IN ('IN', 'OUT')
                 ORDER BY LogTime DESC
                 LIMIT 1)                              AS LastScanType,

                /* Last scan remarks (for Early Out detection) */
                (SELECT Remarks
                 FROM AttendanceLogs
                 WHERE EmployeeID = e.EmployeeID
                   AND DATE(LogTime) = CURDATE()
                   AND Status    = 'Valid'
                   AND LogType  IN ('IN', 'OUT')
                 ORDER BY LogTime DESC
                 LIMIT 1)                              AS LastScanRemarks

            FROM Employees e
            WHERE e.IsActive = 1
            ORDER BY e.LastName, e.FirstName";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // -------------------------------------------------------------------
    // DYNAMIC STATUS EVALUATION (Priority 1 → 2 → 3)
    // -------------------------------------------------------------------
    $specialStatuses = ['ON TRAVEL', 'OFFICIAL BUSINESS', 'OUTSIDE'];

    foreach ($employees as &$emp) {
        $override  = $emp['OverrideStatus'];  // Value stored in Employees.CurrentStatus
        $startTime = $emp['StatusStartTime'];
        $endTime   = $emp['StatusEndTime'];

        // ── Priority 1: Active special status within its time window ──────
        if (
            in_array($override, $specialStatuses) &&
            !empty($startTime) &&
            !empty($endTime) &&
            $now >= $startTime &&
            $now <= $endTime
        ) {
            $emp['CurrentStatus'] = $override;

        // ── Priority 2: Valid scan record exists today ────────────────────
        } elseif (!empty($emp['LastScanType'])) {
            $lastType    = $emp['LastScanType'];
            $lastRemarks = $emp['LastScanRemarks'] ?? '';

            if ($lastType === 'OUT' && stripos($lastRemarks, 'Early Out') !== false) {
                $emp['CurrentStatus'] = 'EARLY OUT';
            } else {
                $emp['CurrentStatus'] = $lastType; // 'IN' or 'OUT'
            }

        // ── Priority 3: No scan, no active special status → ABSENT ────────
        } else {
            $emp['CurrentStatus'] = 'ABSENT';
        }
    }
    unset($emp); // break reference

    echo json_encode(['success' => true, 'data' => $employees ?: []]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
