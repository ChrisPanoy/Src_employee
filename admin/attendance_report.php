<?php
require_once '../core/auth.php';

// ─────────────────────────────────────────────────────────────
//  Helper: build shared WHERE clauses + params from GET input
// ─────────────────────────────────────────────────────────────
function buildFilters(PDO $pdo): array
{
    $startDate    = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d');
    $endDate      = isset($_GET['end_date'])   ? $_GET['end_date']   : date('Y-m-d');
    $deptFilter   = isset($_GET['department']) ? trim($_GET['department']) : '';
    $search       = isset($_GET['search'])     ? trim($_GET['search'])     : '';
    $statusFilter = isset($_GET['status'])     ? trim($_GET['status'])     : '';

    // Split filter clauses into those for the primary Employee record 
    // and those for the joined Attendance Logs.
    $employeeWhere = ["e.IsActive = 1"];
    $logWhere      = ["al.Status = 'Valid'"];
    
    $params = [
        'start_date' => $startDate,
        'end_date'   => $endDate,
    ];

    if ($deptFilter !== '') {
        $employeeWhere[] = "e.Department = :dept";
        $params['dept'] = $deptFilter;
    }

    if ($search !== '') {
        $employeeWhere[] = "(e.LastName LIKE :search OR e.FirstName LIKE :search OR e.EmployeeCode LIKE :search)";
        $params['search'] = "%{$search}%";
    }

    return [
        'startDate'     => $startDate,
        'endDate'       => $endDate,
        'deptFilter'    => $deptFilter,
        'search'        => $search,
        'statusFilter'  => $statusFilter,
        'employeeWhere' => $employeeWhere,
        'logWhere'      => $logWhere,
        'params'        => $params,
    ];
}

// ─────────────────────────────────────────────────────────────
//  Helper: build the inner (sub)query string
// ─────────────────────────────────────────────────────────────
function buildSubQuery(array $employeeWhere, array $logWhere): string
{
    $empSqlStr = implode(' AND ', $employeeWhere);
    $logSqlStr = implode(' AND ', $logWhere);

    // ─────────────────────────────────────────────────────────────────────
    // STATUS PRIORITY (matches real-time dashboard logic):
    //   P1 – Special assigned status (ON TRAVEL / OFFICIAL BUSINESS / OUTSIDE / ABSENT)
    //        stored in AttendanceLogs with non IN/OUT LogType — takes precedence.
    //   P2 – Valid IN/OUT scan records exist → IN (still in), OUT (left), LATE (came late)
    //   P3 – No qualifying records at all → ABSENT
    // ─────────────────────────────────────────────────────────────────────
    return "
        SELECT
            e.EmployeeID,
            e.EmployeeCode,
            CONCAT(e.FirstName, ' ', e.LastName) AS FullName,
            e.FirstName,
            e.LastName,
            e.Department,
            COALESCE(DATE(al.LogTime), :end_date) AS LogDate,
            MIN(CASE WHEN al.LogType = 'IN'  AND ({$logSqlStr}) THEN al.LogTime END) AS TimeIn,
            MAX(CASE WHEN al.LogType = 'OUT' AND ({$logSqlStr}) THEN al.LogTime END) AS TimeOut,
            MAX(CASE WHEN al.LogType NOT IN ('IN','OUT') AND ({$logSqlStr}) THEN al.LogStart END) AS LogStart,
            MAX(CASE WHEN al.LogType NOT IN ('IN','OUT') AND ({$logSqlStr}) THEN al.LogEnd END) AS LogEnd,
            bh.BillableHours AS TotalHours,
            bh.CalculatedSeconds,
            GROUP_CONCAT(CONCAT(al.LogType, '|', al.LogTime) ORDER BY al.LogTime ASC SEPARATOR '||') AS LogHistory,
            CASE
                /* P1 – Special assigned statuses (logged into AttendanceLogs by the admin override system) */
                WHEN MAX(CASE WHEN al.LogType = 'ON TRAVEL'         AND ({$logSqlStr}) THEN 1 ELSE 0 END) = 1 THEN 'ON TRAVEL'
                WHEN MAX(CASE WHEN al.LogType = 'OFFICIAL BUSINESS' AND ({$logSqlStr}) THEN 1 ELSE 0 END) = 1 THEN 'OFFICIAL BUSINESS'
                WHEN MAX(CASE WHEN al.LogType = 'OUTSIDE'           AND ({$logSqlStr}) THEN 1 ELSE 0 END) = 1 THEN 'OUTSIDE'
                WHEN MAX(CASE WHEN al.LogType = 'ABSENT'            AND ({$logSqlStr}) THEN 1 ELSE 0 END) = 1 THEN 'ABSENT'
                /* P2 – Scan-based statuses — LATE first, then IN-only, then IN+OUT = OUT */
                WHEN TIME(MIN(CASE WHEN al.LogType = 'IN' AND ({$logSqlStr}) THEN al.LogTime END))
                         > ADDTIME(:work_start1, SEC_TO_TIME(:grace1 * 60))
                    THEN 'LATE'
                WHEN MIN(CASE WHEN al.LogType = 'IN'  AND ({$logSqlStr}) THEN al.LogTime END) IS NOT NULL
                 AND MAX(CASE WHEN al.LogType = 'OUT' AND ({$logSqlStr}) THEN al.LogTime END) IS NULL
                    THEN 'IN'
                WHEN MIN(CASE WHEN al.LogType = 'IN'  AND ({$logSqlStr}) THEN al.LogTime END) IS NOT NULL
                    THEN 'OUT'
                /* P3 – No records → ABSENT */
                ELSE 'ABSENT'
            END AS CalculatedStatus
        FROM Employees e
        LEFT JOIN AttendanceLogs al
            ON  e.EmployeeID = al.EmployeeID
            AND DATE(al.LogTime) BETWEEN :start_date AND :end_date
        LEFT JOIN BillableHours bh
            ON  e.EmployeeID = bh.EmployeeID
            AND bh.LogDate = COALESCE(DATE(al.LogTime), :end_date)
        WHERE {$empSqlStr}
        GROUP BY e.EmployeeID, DATE(al.LogTime)
    ";
}

// ─────────────────────────────────────────────────────────────
//  CSV EXPORT — must happen before any HTML output
// ─────────────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    try {
        $settings  = $pdo->query("SELECT WorkStart, GraceMinutes FROM SystemSettings LIMIT 1")->fetch();
        $workStart = $settings['WorkStart']    ?? '08:00:00';
        $grace     = $settings['GraceMinutes'] ?? 15;

        $f       = buildFilters($pdo);
        $subQ    = buildSubQuery($f['employeeWhere'], $f['logWhere']);
        $outerQ  = "SELECT * FROM ({$subQ}) AS report";

        $f['params']['work_start1'] = $workStart;
        $f['params']['grace1']      = $grace;

        if ($f['statusFilter'] === 'PRESENT') {
            // PRESENT = employee has a valid scan (IN, OUT, or LATE)
            $outerQ .= " WHERE CalculatedStatus IN ('IN', 'OUT', 'LATE')";
        } elseif ($f['statusFilter'] !== '') {
            $outerQ .= " WHERE CalculatedStatus = :status";
            $f['params']['status'] = $f['statusFilter'];
        }
        $outerQ .= " ORDER BY LogDate DESC, FullName ASC";

        $stmt = $pdo->prepare($outerQ);
        $stmt->execute($f['params']);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // ── Send CSV headers ──────────────────────────────────
        $filename = 'attendance_report_' . date('Y-m-d_His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');

        // UTF-8 BOM so Excel opens it correctly
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

        // Column headers
        fputcsv($out, [
            'Employee ID',
            'Employee Code',
            'Full Name',
            'Last Name',
            'First Name',
            'Department',
            'Date',
            'Time In / Start',
            'Time Out / End',
            'Total Hours',
            'Status',
        ]);

        foreach ($rows as $row) {
            fputcsv($out, [
                $row['EmployeeID'],
                $row['EmployeeCode'],
                $row['FullName'],
                $row['LastName'],
                $row['FirstName'],
                $row['Department'],
                $row['LogDate'],
                $row['LogStart'] ? date('F j, Y – h:i A', strtotime($row['LogStart'])) : ($row['TimeIn'] ? date('h:i A', strtotime($row['TimeIn'])) : ($row['CalculatedStatus'] === 'ABSENT' ? 'No scan detected' : '')),
                $row['LogEnd']   ? date('F j, Y – h:i A', strtotime($row['LogEnd']))   : ($row['TimeOut'] ? date('h:i A', strtotime($row['TimeOut'])) : ($row['CalculatedStatus'] === 'ABSENT' ? 'No scan detected' : '')),
                formatDuration($row['CalculatedSeconds']),
                $row['CalculatedStatus'],
            ]);
        }

        fclose($out);
        exit;

    } catch (Exception $e) {
        http_response_code(500);
        die('CSV export error: ' . htmlspecialchars($e->getMessage()));
    }
}

// ─────────────────────────────────────────────────────────────
//  NORMAL PAGE — Pagination + display
// ─────────────────────────────────────────────────────────────
$limit  = 20;
$page   = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

try {
    $settings  = $pdo->query("SELECT WorkStart, GraceMinutes FROM SystemSettings LIMIT 1")->fetch();
    $workStart = $settings['WorkStart']    ?? '08:00:00';
    $grace     = $settings['GraceMinutes'] ?? 15;

    $f = buildFilters($pdo);

    $subQ   = buildSubQuery($f['employeeWhere'], $f['logWhere']);
    $outerQ = "SELECT * FROM ({$subQ}) AS report";

    $f['params']['work_start1'] = $workStart;
    $f['params']['grace1']      = $grace;

    if ($f['statusFilter'] === 'PRESENT') {
        // PRESENT = any employee with a valid scan: IN, OUT, or LATE
        $outerQ .= " WHERE CalculatedStatus IN ('IN', 'OUT', 'LATE')";
    } elseif ($f['statusFilter'] !== '') {
        $outerQ .= " WHERE CalculatedStatus = :status";
        $f['params']['status'] = $f['statusFilter'];
    }

    // Count total for pagination
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM ({$outerQ}) AS cnt");
    $countStmt->execute($f['params']);
    $totalRecords = (int)$countStmt->fetchColumn();
    $totalPages   = max(1, ceil($totalRecords / $limit));

    // Fetch current page
    $outerQ .= " ORDER BY LogDate DESC, FullName ASC LIMIT {$limit} OFFSET {$offset}";
    $stmt = $pdo->prepare($outerQ);
    $stmt->execute($f['params']);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Departments for filter dropdown
    $depts = $pdo->query(
        "SELECT DISTINCT Department FROM Employees WHERE Department IS NOT NULL AND Department != '' ORDER BY Department"
    )->fetchAll(PDO::FETCH_COLUMN);

} catch (Exception $e) {
    die('Error: ' . htmlspecialchars($e->getMessage()));
}

// ─────────────────────────────────────────────────────────────
//  Helpers for badge rendering
// ─────────────────────────────────────────────────────────────
function getStatusClass(string $status): string
{
    return match ($status) {
        'IN'                => 'bg-success text-white',
        'LATE'              => 'bg-danger text-white',
        'OUT'               => 'bg-primary text-white',
        'ABSENT'            => 'bg-dark text-white',
        'ON TRAVEL'         => 'bg-info text-dark',
        'OFFICIAL BUSINESS' => 'bg-warning text-dark',
        'OUTSIDE'           => 'bg-secondary text-white',
        default             => 'bg-light text-dark border',
    };
}

function getStatusIcon(string $status): string
{
    return match ($status) {
        'IN'                => '<i class="bi bi-door-open me-1"></i>',
        'LATE'              => '<i class="bi bi-clock-history me-1"></i>',
        'OUT'               => '<i class="bi bi-door-closed me-1"></i>',
        'ABSENT'            => '<i class="bi bi-person-x me-1"></i>',
        'ON TRAVEL'         => '<i class="bi bi-airplane me-1"></i>',
        'OFFICIAL BUSINESS' => '<i class="bi bi-briefcase me-1"></i>',
        'OUTSIDE'           => '<i class="bi bi-geo-alt me-1"></i>',
        default             => '',
    };
}

function formatDuration($seconds) {
    if (!$seconds || $seconds <= 0) return '0h 0m';
    $h = floor($seconds / 3600);
    $m = floor(($seconds % 3600) / 60);
    return "{$h}h {$m}m";
}

function formatLogHistoryPop($history) {
    if (!$history) return "No logs found";
    $logs = explode('||', $history);
    $html = '<div class="p-1">';
    foreach ($logs as $log) {
        $parts = explode('|', $log);
        $type = $parts[0] ?? '';
        $time = $parts[1] ?? '';
        
        if ($type === 'IN') {
            $html .= '<div class="d-flex justify-content-between gap-4 mb-1 border-bottom pb-1"><span><i class="bi bi-door-open text-success"></i> IN</span><strong>'.date('h:i A', strtotime($time)).'</strong></div>';
        } elseif ($type === 'OUT') {
            $html .= '<div class="d-flex justify-content-between gap-4 mb-1 border-bottom pb-1"><span><i class="bi bi-door-closed text-danger"></i> OUT</span><strong>'.date('h:i A', strtotime($time)).'</strong></div>';
        } else {
            // Assignment Types
            $html .= '<div class="d-flex justify-content-between gap-4 mb-1 border-bottom pb-1"><span><i class="bi bi-geo-alt text-primary"></i> '.$type.'</span><strong>'.date('M d', strtotime($time)).'</strong></div>';
        }
    }
    $html .= '</div>';
    return htmlspecialchars($html);
}

// Build the CSV export URL (same filters, no pagination)
$csvParams        = $_GET;
$csvParams['export'] = 'csv';
unset($csvParams['page']);
$csvUrl = 'attendance_report.php?' . http_build_query($csvParams);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advanced Attendance Report | Attendance Pro</title>
    <meta name="description" content="View and export detailed employee attendance records with advanced search and filtering.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/mobile.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ── Filter Card ───────────────────────────────────── */
        .filter-card {
            background: var(--bg-card);
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
            border: 1px solid var(--border-color);
        }

        /* ── Download CSV Button ───────────────────────────── */
        .btn-csv {
            background: linear-gradient(135deg, #198754 0%, #20c997 100%);
            color: #fff;
            border: none;
            transition: opacity .2s, transform .15s;
        }
        .btn-csv:hover {
            color: #fff;
            opacity: .88;
            transform: translateY(-1px);
        }
        .btn-csv:active {
            transform: translateY(0);
        }

        /* ── Scrollable Table ──────────────────────────────── */
        .table-container {
            max-height: 70vh;
            overflow-y: auto;
            border-radius: 15px;
        }
        .table thead th {
            position: sticky;
            top: 0;
            z-index: 10;
            background-color: var(--light, #f8f9fa) !important;
            border-bottom: 2px solid var(--border-color);
        }
        .row-late {
            background-color: rgba(247, 37, 133, 0.03) !important;
        }

        /* ── Fixed column widths ───────────────────────────── */
        .table { table-layout: fixed; }
        .table th:nth-child(1), .table td:nth-child(1) { width: 22%; }
        .table th:nth-child(2), .table td:nth-child(2) { width: 14%; }
        .table th:nth-child(3), .table td:nth-child(3) { width: 10%; }
        .table th:nth-child(4), .table td:nth-child(4) { width: 20%; }
        .table th:nth-child(5), .table td:nth-child(5) { width: 14%; }
        .table th:nth-child(6), .table td:nth-child(6) { width: 12%; }
        .table th:nth-child(7), .table td:nth-child(7) { width: 14%; }

        .table td {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* ── Pagination ────────────────────────────────────── */
        .pagination .page-link {
            border-radius: 8px;
            margin: 0 3px;
            color: var(--primary);
            border: 1px solid var(--border-color);
        }
        .pagination .page-item.active .page-link {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }

        /* ── Search hint badge ─────────────────────────────── */
        .search-hint {
            font-size: .7rem;
            color: var(--bs-secondary);
            margin-top: .25rem;
        }
    </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<div id="content">
    <?php include 'includes/topbar.php'; ?>

    <div class="container-fluid">

        <!-- ── Page Header ──────────────────────────────────── -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
            <div>
                <h1 class="fw-bold h2 mb-1">Attendance Report</h1>
                <p class="text-muted mb-0">Search, filter, and export detailed attendance history.</p>
            </div>
            <div class="d-flex gap-2 no-print flex-wrap">
                <!-- Download CSV -->
                <a href="<?= htmlspecialchars($csvUrl) ?>"
                   id="btn-download-csv"
                   class="btn btn-csv px-3"
                   title="Download filtered data as CSV">
                    <i class="bi bi-file-earmark-spreadsheet me-2"></i>Download CSV
                </a>
                <!-- Print -->
                <button onclick="window.print()" class="btn btn-outline-primary">
                    <i class="bi bi-printer me-2"></i>Print
                </button>
            </div>
        </div>

        <!-- ── Advanced Filters Form ────────────────────────── -->
        <div class="card filter-card no-print">
            <div class="card-body p-4">
                <form method="GET" id="filter-form" class="row g-3">

                    <!-- Search: Last Name or Employee ID -->
                    <div class="col-md-3">
                        <label for="input-search" class="form-label small fw-bold text-muted text-uppercase">
                            Search Employee
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text"
                                   id="input-search"
                                   name="search"
                                   class="form-control bg-light border-start-0"
                                   placeholder="Last name or Employee ID…"
                                   value="<?= htmlspecialchars($f['search']) ?>">
                        </div>
                        <div class="search-hint">
                            <i class="bi bi-info-circle me-1"></i>Searches Last Name, First Name, or Employee Code
                        </div>
                    </div>

                    <!-- Date Range -->
                    <div class="col-md-2">
                        <label for="input-start" class="form-label small fw-bold text-muted text-uppercase">Start Date</label>
                        <input type="date" id="input-start" name="start_date"
                               class="form-control bg-light"
                               value="<?= htmlspecialchars($f['startDate']) ?>">
                    </div>
                    <div class="col-md-2">
                        <label for="input-end" class="form-label small fw-bold text-muted text-uppercase">End Date</label>
                        <input type="date" id="input-end" name="end_date"
                               class="form-control bg-light"
                               value="<?= htmlspecialchars($f['endDate']) ?>">
                    </div>

                    <!-- Department -->
                    <div class="col-md-2">
                        <label for="input-dept" class="form-label small fw-bold text-muted text-uppercase">Department</label>
                        <select id="input-dept" name="department" class="form-select bg-light">
                            <option value="">All Departments</option>
                            <?php foreach ($depts as $d): ?>
                                <option value="<?= htmlspecialchars($d) ?>"
                                    <?= $f['deptFilter'] === $d ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($d) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Status -->
                    <div class="col-md-1">
                        <label for="input-status" class="form-label small fw-bold text-muted text-uppercase">Status</label>
                        <select id="input-status" name="status" class="form-select bg-light">
                            <option value="">All</option>
                            <option value="PRESENT"           <?= $f['statusFilter'] === 'PRESENT'           ? 'selected' : '' ?>>PRESENT (Any Scan)</option>
                            <option value="IN"                <?= $f['statusFilter'] === 'IN'                ? 'selected' : '' ?>>IN (On-site)</option>
                            <option value="OUT"               <?= $f['statusFilter'] === 'OUT'               ? 'selected' : '' ?>>OUT (Left)</option>
                            <option value="LATE"              <?= $f['statusFilter'] === 'LATE'              ? 'selected' : '' ?>>LATE</option>
                            <option value="ABSENT"            <?= $f['statusFilter'] === 'ABSENT'            ? 'selected' : '' ?>>ABSENT</option>
                            <option value="ON TRAVEL"         <?= $f['statusFilter'] === 'ON TRAVEL'         ? 'selected' : '' ?>>ON TRAVEL</option>
                            <option value="OFFICIAL BUSINESS" <?= $f['statusFilter'] === 'OFFICIAL BUSINESS' ? 'selected' : '' ?>>OFFICIAL BUSINESS</option>
                            <option value="OUTSIDE"           <?= $f['statusFilter'] === 'OUTSIDE'           ? 'selected' : '' ?>>OUTSIDE</option>
                        </select>
                    </div>

                    <!-- Actions -->
                    <div class="col-md-2 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            <i class="bi bi-funnel me-1"></i>Apply
                        </button>
                        <a href="attendance_report.php" class="btn btn-light" title="Reset all filters">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    </div>

                </form>
            </div>
        </div>

        <!-- ── Report Table ──────────────────────────────────── -->
        <div class="card shadow-sm border-0 rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <span class="text-muted small fw-bold">
                    SHOWING <?= count($records) ?> OF <?= number_format($totalRecords) ?> RECORDS
                    <?php if ($f['search']): ?>
                        &mdash; filtered by &ldquo;<strong><?= htmlspecialchars($f['search']) ?></strong>&rdquo;
                    <?php endif; ?>
                </span>
                <?php if ($totalPages > 1): ?>
                    <nav aria-label="Page navigation">
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>
                            <?php
                            // Smart window: show pages around current page
                            $window = 2;
                            $pStart = max(1, $page - $window);
                            $pEnd   = min($totalPages, $page + $window);
                            if ($pStart > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>">1</a>
                                </li>
                                <?php if ($pStart > 2): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
                            <?php endif; ?>
                            <?php for ($i = $pStart; $i <= $pEnd; $i++): ?>
                                <li class="page-item <?= ($i === $page) ? 'active' : '' ?>">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            <?php if ($pEnd < $totalPages): ?>
                                <?php if ($pEnd < $totalPages - 1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $totalPages])) ?>"><?= $totalPages ?></a>
                                </li>
                            <?php endif; ?>
                            <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>

            <div class="card-body p-0">
                <div class="table-container">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Employee</th>
                                <th>Department</th>
                                <th class="text-center">Date</th>
                                <th class="text-center">In / Start</th>
                                <th class="text-center">Out / End</th>
                                <th class="text-center">Worked Hours</th>
                                <th class="text-center pe-4">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($records) > 0): ?>
                                <?php foreach ($records as $row):
                                    $isLate   = ($row['CalculatedStatus'] === 'LATE');
                                    $rowClass = $isLate ? 'row-late' : '';
                                ?>
                                    <tr class="<?= $rowClass ?>">
                                        <!-- Employee Name + Code -->
                                        <td class="ps-4">
                                            <div class="fw-bold fs-6 text-dark"><?= htmlspecialchars($row['FullName']) ?></div>
                                            <div class="small text-muted font-monospace" style="font-size:.7rem;">
                                                ID: #<?= htmlspecialchars($row['EmployeeCode'] ?: $row['EmployeeID']) ?>
                                            </div>
                                        </td>
                                        <!-- Department -->
                                        <td>
                                            <span class="badge bg-light text-muted border">
                                                <?= htmlspecialchars($row['Department']) ?>
                                            </span>
                                        </td>
                                        <!-- Date -->
                                        <td class="text-center fw-semibold">
                                            <?= date('M d, Y', strtotime($row['LogDate'])) ?>
                                        </td>
                                        <!-- Time In / Start -->
                                         <td class="text-center" 
                                             data-bs-toggle="popover" 
                                             data-bs-title="Time Log Sessions" 
                                             data-bs-content="<?= formatLogHistoryPop($row['LogHistory']) ?>">
                                            <?php if ($row['LogStart']): ?>
                                                <div class="fw-bold text-dark" style="font-size: 0.8rem; white-space: normal;">
                                                    <?= date('F j, Y – h:i A', strtotime($row['LogStart'])) ?>
                                                </div>
                                            <?php elseif ($row['TimeIn']): ?>
                                                <div class="fw-bold <?= $isLate ? 'text-danger' : 'text-dark' ?>">
                                                    <?= date('h:i A', strtotime($row['TimeIn'])) ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted opacity-50" style="font-size: 0.8rem;">
                                                    <?= $row['CalculatedStatus'] === 'ABSENT' ? 'No scan detected' : '--:--' ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <!-- Time Out / End -->
                                        <td class="text-center"
                                            data-bs-toggle="popover" 
                                            data-bs-title="Time Log Sessions" 
                                            data-bs-content="<?= formatLogHistoryPop($row['LogHistory']) ?>">
                                            <?php if ($row['LogEnd']): ?>
                                                <div class="fw-bold text-dark" style="font-size: 0.8rem; white-space: normal;">
                                                    <?= date('F j, Y – h:i A', strtotime($row['LogEnd'])) ?>
                                                </div>
                                            <?php elseif ($row['TimeOut']): ?>
                                                <div class="fw-bold text-dark">
                                                    <?= date('h:i A', strtotime($row['TimeOut'])) ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted opacity-50">--:--</span>
                                            <?php endif; ?>
                                        </td>
                                        <!-- Total Worked Hours -->
                                        <td class="text-center">
                                            <div class="fw-bold text-primary">
                                                <?= formatDuration($row['CalculatedSeconds'] ?? 0) ?>
                                            </div>
                                        </td>
                                        <!-- Status Badge -->
                                        <td class="text-center pe-4">
                                            <span class="badge <?= getStatusClass($row['CalculatedStatus']) ?> rounded-pill px-3 py-2 shadow-sm d-inline-flex align-items-center"
                                                  style="min-width:90px;">
                                                <?= getStatusIcon($row['CalculatedStatus']) ?>
                                                <?= htmlspecialchars($row['CalculatedStatus']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <div class="py-4">
                                            <i class="bi bi-search d-block display-1 mb-3 opacity-10"></i>
                                            <h4 class="fw-bold text-dark">No records matching your filters</h4>
                                            <p>Try adjusting your search criteria or date range.</p>
                                            <a href="attendance_report.php" class="btn btn-outline-primary btn-sm mt-2">
                                                Clear All Filters
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div><!-- /.card -->

    </div><!-- /.container-fluid -->
</div><!-- /#content -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    /**
     * Keep the CSV download link in sync whenever any filter changes,
     * so the exported file always reflects what is on-screen.
     */
    (function () {
        const form   = document.getElementById('filter-form');
        const csvBtn = document.getElementById('btn-download-csv');

        function updateCsvLink() {
            const data = new FormData(form);
            const params = new URLSearchParams(data);
            params.set('export', 'csv');
            params.delete('page'); // export = all pages
            csvBtn.href = 'attendance_report.php?' + params.toString();
        }

        // Update on every input change
        form.addEventListener('input',  updateCsvLink);
        form.addEventListener('change', updateCsvLink);

        // Initial sync on page load
        updateCsvLink();
    })();
</script>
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
