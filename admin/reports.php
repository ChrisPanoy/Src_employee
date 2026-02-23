<?php
require_once '../core/auth.php';

// Get selected date or default to today
$selectedDate = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$isToday = ($selectedDate === date('Y-m-d'));

try {
    // Enhanced SQL to include special status schedules and assignments
    $sql = "SELECT 
                e.EmployeeID,
                CONCAT(e.FirstName, ' ', e.LastName) AS FullName,
                e.Department,
                -- Get first valid IN
                (SELECT MIN(LogTime) FROM AttendanceLogs 
                 WHERE EmployeeID = e.EmployeeID AND DATE(LogTime) = :targetDate 
                 AND LogType = 'IN' AND Status = 'Valid') AS FirstIn,
                -- Get last valid OUT
                (SELECT MAX(LogTime) FROM AttendanceLogs 
                 WHERE EmployeeID = e.EmployeeID AND DATE(LogTime) = :targetDate 
                 AND LogType = 'OUT' AND Status = 'Valid') AS LastOut,
                -- Check for Assigned Special Status in Logs
                (SELECT LogType FROM AttendanceLogs 
                 WHERE EmployeeID = e.EmployeeID AND DATE(LogTime) = :targetDate 
                 AND LogType IN ('ON TRAVEL', 'OFFICIAL BUSINESS', 'OUTSIDE', 'ABSENT') 
                 LIMIT 1) AS AssignedStatus,
                -- Get Assignment Specific Window
                (SELECT LogStart FROM AttendanceLogs 
                 WHERE EmployeeID = e.EmployeeID AND DATE(LogTime) = :targetDate 
                 AND LogType NOT IN ('IN', 'OUT') LIMIT 1) AS AssignedStart,
                (SELECT LogEnd FROM AttendanceLogs 
                 WHERE EmployeeID = e.EmployeeID AND DATE(LogTime) = :targetDate 
                 AND LogType NOT IN ('IN', 'OUT') LIMIT 1) AS AssignedEnd,
                -- Join with BillableHours for the official total
                b.CalculatedSeconds,
                b.BillableHours,
                b.IsManual,
                (SELECT GROUP_CONCAT(CONCAT(LogType, '|', LogTime) ORDER BY LogTime ASC SEPARATOR '||') 
                 FROM AttendanceLogs 
                 WHERE EmployeeID = e.EmployeeID AND DATE(LogTime) = :targetDate 
                 AND Status = 'Valid') AS LogHistory
            FROM Employees e
            LEFT JOIN BillableHours b ON e.EmployeeID = b.EmployeeID AND b.LogDate = :targetDate
            WHERE e.IsActive = 1
            ORDER BY FullName ASC";

    // Fetch Settings
    $settings = $pdo->query("SELECT WorkStart, GraceMinutes FROM SystemSettings LIMIT 1")->fetch();

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['targetDate' => $selectedDate]);
    $summary = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}

// Helper functions
function checkLate($firstInTime, $workStart, $grace) {
    if (!$firstInTime) return "";
    $inTime = strtotime(date('H:i:s', strtotime($firstInTime)));
    $limit = strtotime($workStart??"08:00:00") + ($grace * 60);
    return ($inTime > $limit) ? "LATE" : "ON TIME";
}

function formatDuration($seconds) {
    if (!$seconds || $seconds <= 0) return "0m";
    $h = floor($seconds / 3600);
    $m = floor(($seconds % 3600) / 60);
    return ($h > 0) ? "{$h}h {$m}m" : "{$m}m";
}

function formatDecimalHours($hours) {
    if (!$hours || $hours <= 0) return "0m";
    $totalSeconds = $hours * 3600;
    return formatDuration($totalSeconds);
}

function formatLogHistoryPop($history) {
    if (!$history) return "No logs found";
    $logs = explode('||', $history);
    $html = '<div class="p-1" style="min-width: 180px;">';
    foreach ($logs as $log) {
        $parts = explode('|', $log);
        $type = $parts[0] ?? '';
        $time = $parts[1] ?? '';
        
        if ($type === 'IN') {
            $html .= '<div class="d-flex justify-content-between gap-3 mb-1 border-bottom pb-1"><span class="text-success"><i class="bi bi-door-open me-1"></i>IN</span><strong>'.date('h:i A', strtotime($time)).'</strong></div>';
        } elseif ($type === 'OUT') {
            $html .= '<div class="d-flex justify-content-between gap-3 mb-1 border-bottom pb-1"><span class="text-danger"><i class="bi bi-door-closed me-1"></i>OUT</span><strong>'.date('h:i A', strtotime($time)).'</strong></div>';
        } else {
            // Assignment Types
            $html .= '<div class="d-flex justify-content-between gap-3 mb-1 border-bottom pb-1"><span class="text-primary"><i class="bi bi-geo-alt me-1"></i>'.$type.'</span><strong>'.date('h:i A', strtotime($time)).'</strong></div>';
        }
    }
    $html .= '</div>';
    return htmlspecialchars($html);
}

function getStatusBadgeConfig($status) {
    return match ($status) {
        'ON TRAVEL', 'OFFICIAL BUSINESS', 'OUTSIDE' => ['class' => 'bg-info text-white', 'icon' => 'bi-geo-alt-fill', 'label' => 'OFF-CAMPUS'],
        'ABSENT'            => ['class' => 'bg-dark text-white',      'icon' => 'bi-person-x'],
        'LATE'              => ['class' => 'bg-danger text-white',   'icon' => 'bi-clock'],
        'ON TIME'           => ['class' => 'bg-success text-white',  'icon' => 'bi-check-circle'],
        'IN'                => ['class' => 'bg-primary text-white',  'icon' => 'bi-door-open'],
        default             => ['class' => 'bg-light text-muted',    'icon' => 'bi-question-circle']
    };
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Summary | Attendance Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/mobile.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        .report-header { background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); border-radius: 12px; }
        .assignment-time { font-size: 0.75rem; color: #6c757d; font-weight: 600; }
        .off-campus-row { background-color: rgba(13, 110, 253, 0.02) !important; }
        .status-assignment { font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 2px; }
        @media print {
            #sidebar, .top-navbar, .no-print { display: none !important; }
            #content { margin-left: 0 !important; width: 100% !important; padding: 0 !important; }
            .card { box-shadow: none !important; border: 1px solid #dee2e6 !important; }
        }
    </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<div id="content">
    <?php include 'includes/topbar.php'; ?>

    <div class="container-fluid">
        <div class="row align-items-center mb-4 g-3 no-print">
            <div class="col-md-6">
                <h1 class="fw-bold h2 mb-1">Daily Summary Report</h1>
                <p class="text-muted">Classification including Off-Campus Assignments and Automated Absences.</p>
            </div>
            <div class="col-md-6 text-md-end">
                <div class="d-inline-flex bg-white p-2 rounded-4 shadow-sm align-items-center">
                    <label class="small fw-bold text-muted px-2">SELECT DATE</label>
                    <input type="date" value="<?= $selectedDate ?>" class="form-control border-0 bg-light rounded-3" style="width: auto;" onchange="window.location.href='?date='+this.value">
                    <button onclick="window.print()" class="btn btn-primary ms-2 rounded-3">
                        <i class="bi bi-printer me-2"></i> Print
                    </button>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
            <div class="card-body p-4 border-bottom report-header no-print">
                <div class="row text-center g-3">
                    <div class="col-6 col-md-3">
                        <div class="small fw-bold text-muted mb-1 text-uppercase">Report Date</div>
                        <div class="h5 fw-bold mb-0 text-primary"><?= date('M d, Y', strtotime($selectedDate)) ?></div>
                    </div>
                    <?php 
                        $present = 0; $lates = 0; $offCampus = 0;
                        foreach($summary as $s) { 
                            if($s['FirstIn']) $present++; 
                            if(checkLate($s['FirstIn'], $settings['WorkStart'], $settings['GraceMinutes']) == 'LATE') $lates++;
                            if($s['AssignedStatus'] && in_array($s['AssignedStatus'], ['ON TRAVEL', 'OFFICIAL BUSINESS', 'OUTSIDE'])) $offCampus++;
                        }
                    ?>
                    <div class="col-6 col-md-3">
                        <div class="small fw-bold text-muted mb-1 text-uppercase">Off-Campus / Field</div>
                        <div class="h5 fw-bold mb-0 text-info"><?= $offCampus ?></div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="small fw-bold text-muted mb-1 text-uppercase">Present On-Site</div>
                        <div class="h5 fw-bold mb-0 text-success"><?= $present ?></div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="small fw-bold text-muted mb-1 text-uppercase">Late Arrivals</div>
                        <div class="h5 fw-bold mb-0 text-danger"><?= $lates ?></div>
                    </div>
                </div>
            </div>
            
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">Employee Name</th>
                                <th>Department</th>
                                <th class="text-center">IN / Start Datetime</th>
                                <th class="text-center">OUT / End Datetime</th>
                                <th class="text-center">Calculated (Hrs)</th>
                                <th class="text-center pe-4">Classification</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($summary) > 0): ?>
                                <?php foreach ($summary as $row): 
                                    // 1. Evaluate Status
                                    $evalStatus = "ABSENT";
                                    $isOffCampus = false;
                                    if ($row['AssignedStatus']) {
                                        $evalStatus = $row['AssignedStatus'];
                                        if (in_array($evalStatus, ['ON TRAVEL', 'OFFICIAL BUSINESS', 'OUTSIDE'])) {
                                            $isOffCampus = true;
                                        }
                                    } elseif ($row['FirstIn']) {
                                        $evalStatus = checkLate($row['FirstIn'], $settings['WorkStart'], $settings['GraceMinutes']);
                                    }
                                    
                                    $badge = getStatusBadgeConfig($evalStatus);
                                    $rowClass = $isOffCampus ? 'off-campus-row' : '';
                                ?>
                                    <tr class="<?= $rowClass ?>">
                                        <td class="ps-4">
                                            <div class="fw-bold fs-6"><?= htmlspecialchars($row['FullName']) ?></div>
                                            <div class="small text-muted font-monospace" style="font-size: 0.75rem;">ID: #<?= $row['EmployeeID'] ?></div>
                                        </td>
                                        <td><span class="small text-muted fw-bold"><?= htmlspecialchars($row['Department']) ?></span></td>
                                        
                                        <td class="text-center fw-bold text-dark" 
                                            data-bs-toggle="popover" 
                                            data-bs-title="Day Timeline" 
                                            data-bs-content="<?= formatLogHistoryPop($row['LogHistory']) ?>">
                                            <?php if ($row['AssignedStart']): ?>
                                                <div class="text-primary"><?= date('h:i A', strtotime($row['AssignedStart'])) ?></div>
                                                <div class="assignment-time fw-normal"><?= date('M d, Y', strtotime($row['AssignedStart'])) ?></div>
                                            <?php elseif ($row['FirstIn']): ?>
                                                <?= date('h:i A', strtotime($row['FirstIn'])) ?>
                                            <?php else: ?>
                                                <span class="text-muted opacity-50">--:--</span>
                                            <?php endif; ?>
                                        </td>
                                        
                                        <td class="text-center fw-bold text-dark"
                                            data-bs-toggle="popover" 
                                            data-bs-title="Day Timeline" 
                                            data-bs-content="<?= formatLogHistoryPop($row['LogHistory']) ?>">
                                            <?php if ($row['AssignedEnd']): ?>
                                                <div class="text-primary"><?= date('h:i A', strtotime($row['AssignedEnd'])) ?></div>
                                                <div class="assignment-time fw-normal"><?= date('M d, Y', strtotime($row['AssignedEnd'])) ?></div>
                                            <?php elseif ($row['LastOut']): ?>
                                                <?= date('h:i A', strtotime($row['LastOut'])) ?>
                                            <?php else: ?>
                                                <span class="text-muted opacity-50">--:--</span>
                                            <?php endif; ?>
                                        </td>
                                        
                                        <td class="text-center text-muted small">
                                            <?= formatDuration($row['CalculatedSeconds']) ?>
                                        </td>
                                        
                                        <td class="text-center pe-4">
                                            <div class="d-flex flex-column align-items-center">
                                                <span class="badge <?= $badge['class'] ?> rounded-pill px-3 py-2 shadow-sm d-inline-flex align-items-center">
                                                    <i class="bi <?= $badge['icon'] ?> me-2"></i>
                                                    <?= $badge['label'] ?? $evalStatus ?>
                                                </span>
                                                <?php if ($isOffCampus): ?>
                                                    <div class="status-assignment text-info"><?= $evalStatus ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>

                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="bi bi-calendar-x d-block display-4 mb-3 opacity-25"></i>
                                        No employees found or no activity recorded.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Initialize Bootstrap Popovers
    document.addEventListener('DOMContentLoaded', function () {
        var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'))
        var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
            return new bootstrap.Popover(popoverTriggerEl, {
                html: true,
                trigger: 'hover',
                placement: 'left',
                boundary: 'viewport'
            })
        })
    });
</script>
</body>
</html>
