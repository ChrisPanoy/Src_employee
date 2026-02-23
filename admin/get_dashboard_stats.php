<?php
/**
 * get_dashboard_stats.php
 * Real-Time Dashboard Statistics API
 *
 * Computes employee status using the standardized priority logic:
 *  Priority 1: Assigned special status (ON TRAVEL / OFFICIAL BUSINESS / OUTSIDE)
 *              within its valid StatusStartTime..StatusEndTime window.
 *  Priority 2: Valid IN/OUT scan record exists for TODAY → Present (IN/OUT).
 *  Priority 3: No scan + no active special status → ABSENT.
 *
 * Each employee is counted under EXACTLY ONE final status.
 * Returns JSON with counters that match the live monitor exactly.
 */

header('Content-Type: application/json');
require_once '../core/auth.php';   // Requires session; also loads $pdo via config.php

try {
    $today = date('Y-m-d');
    $now   = date('Y-m-d H:i:s');

    // ────────────────────────────────────────────────────────────────────────
    // 1. Pull raw data for all active employees in one query
    // ────────────────────────────────────────────────────────────────────────
    $sql = "
        SELECT
            e.EmployeeID,
            e.CurrentStatus      AS OverrideStatus,
            e.StatusStartTime,
            e.StatusEndTime,

            /* Latest valid IN scan today */
            (SELECT MIN(LogTime)
             FROM   AttendanceLogs
             WHERE  EmployeeID = e.EmployeeID
               AND  LogType    = 'IN'
               AND  Status     = 'Valid'
               AND  DATE(LogTime) = :today1)   AS TodayTimeIn,

            /* Latest valid OUT scan today */
            (SELECT MAX(LogTime)
             FROM   AttendanceLogs
             WHERE  EmployeeID = e.EmployeeID
               AND  LogType    = 'OUT'
               AND  Status     = 'Valid'
               AND  DATE(LogTime) = :today2)   AS TodayTimeOut,

            /* Most recent IN or OUT scan type today */
            (SELECT LogType
             FROM   AttendanceLogs
             WHERE  EmployeeID = e.EmployeeID
               AND  LogType   IN ('IN', 'OUT')
               AND  Status    = 'Valid'
               AND  DATE(LogTime) = :today3
             ORDER BY LogTime DESC
             LIMIT 1)                          AS LastScanType,

            /* Remarks for Early-Out detection */
            (SELECT Remarks
             FROM   AttendanceLogs
             WHERE  EmployeeID = e.EmployeeID
               AND  LogType   IN ('IN', 'OUT')
               AND  Status    = 'Valid'
               AND  DATE(LogTime) = :today4
             ORDER BY LogTime DESC
             LIMIT 1)                          AS LastScanRemarks

        FROM  Employees e
        WHERE e.IsActive = 1
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'today1' => $today,
        'today2' => $today,
        'today3' => $today,
        'today4' => $today,
    ]);
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ────────────────────────────────────────────────────────────────────────
    // 2. Apply the SAME priority logic used by get_live_status.php
    // ────────────────────────────────────────────────────────────────────────
    $specialStatuses = ['ON TRAVEL', 'OFFICIAL BUSINESS', 'OUTSIDE'];

    $counts = [
        'total'    => count($employees),
        'present'  => 0,   // IN or OUT (has valid scan) – "came to work today"
        'absent'   => 0,
        'on_travel' => 0,
        'official_business' => 0,
        'outside'  => 0,
        'pending_reviews' => 0, // Loaded separately below
    ];

    foreach ($employees as $emp) {
        $override   = $emp['OverrideStatus'];
        $startTime  = $emp['StatusStartTime'];
        $endTime    = $emp['StatusEndTime'];
        $lastScan   = $emp['LastScanType'];

        // ── Priority 1: Active special status within its datetime window ──
        if (
            in_array($override, $specialStatuses) &&
            !empty($startTime) &&
            !empty($endTime) &&
            $now >= $startTime &&
            $now <= $endTime
        ) {
            if ($override === 'ON TRAVEL')         $counts['on_travel']++;
            elseif ($override === 'OFFICIAL BUSINESS') $counts['official_business']++;
            elseif ($override === 'OUTSIDE')       $counts['outside']++;

        // ── Priority 2: Valid IN/OUT scan today → Present ─────────────────
        } elseif (!empty($lastScan)) {
            $counts['present']++;   // "Present" = has any scan today (IN or OUT)

        // ── Priority 3: No scan, no active special status → ABSENT ────────
        } else {
            $counts['absent']++;
        }
    }

    // ── Pending security reviews (unread notifications) ──────────────────
    $counts['pending_reviews'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM Notifications WHERE IsRead = 0"
    )->fetchColumn();

    echo json_encode(['success' => true, 'data' => $counts, 'generated_at' => $now]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
