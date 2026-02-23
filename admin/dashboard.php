<?php
require_once '../core/auth.php';

// ─────────────────────────────────────────────────────────────────────────────
// Real-Time Status Computation — Standardised Priority Logic
//
//  Priority 1: Assigned special status (ON TRAVEL / OFFICIAL BUSINESS / OUTSIDE)
//              with StatusStartTime <= NOW() <= StatusEndTime
//  Priority 2: Valid IN/OUT scan record exists for TODAY → Present
//  Priority 3: No scan + no active special status → ABSENT
//
// Each employee is counted under EXACTLY ONE final status.
// ─────────────────────────────────────────────────────────────────────────────

$totalEmployees   = 0;
$presentCount     = 0;
$absentCount      = 0;
$onTravelCount    = 0;
$officialBusiness = 0;
$outsideCount     = 0;
$pendingApprovals = 0;
$initError        = null;

try {
    $today = date('Y-m-d');
    $now   = date('Y-m-d H:i:s');

    // 1. Total active employees
    $totalEmployees = (int) $pdo->query("SELECT COUNT(*) FROM Employees WHERE IsActive = 1")->fetchColumn();

    // 2. Pull the raw data needed for priority evaluation
    $sql = "
        SELECT
            e.EmployeeID,
            e.CurrentStatus      AS OverrideStatus,
            e.StatusStartTime,
            e.StatusEndTime,

            /* Most recent valid IN or OUT scan TYPE today */
            (SELECT LogType
             FROM   AttendanceLogs
             WHERE  EmployeeID  = e.EmployeeID
               AND  LogType    IN ('IN','OUT')
               AND  Status      = 'Valid'
               AND  DATE(LogTime) = :today
             ORDER BY LogTime DESC
             LIMIT 1) AS LastScanType

        FROM  Employees e
        WHERE e.IsActive = 1
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['today' => $today]);
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $specialStatuses = ['ON TRAVEL', 'OFFICIAL BUSINESS', 'OUTSIDE'];

    foreach ($employees as $emp) {
        $override  = $emp['OverrideStatus'];
        $startTime = $emp['StatusStartTime'];
        $endTime   = $emp['StatusEndTime'];
        $lastScan  = $emp['LastScanType'];

        // ── Priority 1: Active assigned special status within its time window ──
        if (
            in_array($override, $specialStatuses) &&
            !empty($startTime) &&
            !empty($endTime) &&
            $now >= $startTime &&
            $now <= $endTime
        ) {
            if ($override === 'ON TRAVEL')             $onTravelCount++;
            elseif ($override === 'OFFICIAL BUSINESS') $officialBusiness++;
            elseif ($override === 'OUTSIDE')           $outsideCount++;

        // ── Priority 2: Valid IN/OUT scan today → Present ─────────────────────
        } elseif (!empty($lastScan)) {
            $presentCount++;

        // ── Priority 3: No scan, no active special status → ABSENT ────────────
        } else {
            $absentCount++;
        }
    }

    // 3. Pending security reviews
    $pendingApprovals = (int) $pdo->query("SELECT COUNT(*) FROM Notifications WHERE IsRead = 0")->fetchColumn();

} catch (Exception $e) {
    $initError = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Attendance Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/mobile.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --bs-body-font-family: 'Plus Jakarta Sans', sans-serif;
            --stat-card-height: 160px;
        }

        body {
            background-color: #f8fafc;
            color: #1e293b;
        }

        /* ── Stat Cards Grid ──────────────────────────────────────── */
        .stat-cards-grid {
            display: grid;
            gap: 20px;
            margin-bottom: 30px;
            grid-template-columns: 1fr;
        }

        @media (min-width: 768px)  { .stat-cards-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (min-width: 1200px) { .stat-cards-grid { grid-template-columns: repeat(4, 1fr); } }
        @media (min-width: 1600px) { .stat-cards-grid { grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); } }

        /* ── Card Shell ───────────────────────────────────────────── */
        .stat-card-link {
            text-decoration: none;
            color: inherit;
            display: block;
            transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        .stat-card-link:hover { transform: translateY(-8px); }

        .stat-card-item {
            background: #ffffff;
            border-radius: 24px;
            padding: 24px;
            height: var(--stat-card-height);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(226, 232, 240, 0.8);
            box-shadow: 0 4px 6px -1px rgba(0,0,0,.10), 0 2px 4px -2px rgba(0,0,0,.10);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: box-shadow 0.3s ease;
        }
        .stat-card-link:hover .stat-card-item {
            box-shadow: 0 20px 25px -5px rgba(0,0,0,.10), 0 8px 10px -6px rgba(0,0,0,.10);
        }

        /* ── Icon Box ─────────────────────────────────────────────── */
        .stat-icon-box {
            width: 48px; height: 48px;
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 12px;
            background: #f1f5f9;
        }

        /* ── Typography ───────────────────────────────────────────── */
        .stat-label {
            font-size: .875rem; font-weight: 600; color: #64748b;
            text-transform: uppercase; letter-spacing: .05em; margin: 0;
        }
        .stat-number {
            font-size: 2.25rem; font-weight: 800; color: #0f172a;
            margin: 0; line-height: 1; font-variant-numeric: tabular-nums;
            transition: transform 0.2s ease;
        }

        /* ── Decorative BG Icon ───────────────────────────────────── */
        .stat-bg-icon {
            position: absolute; right: -10px; bottom: -15px;
            font-size: 6rem; opacity: .03; transform: rotate(-15deg);
            pointer-events: none; transition: transform 0.5s ease;
        }
        .stat-card-link:hover .stat-bg-icon { transform: rotate(0deg) scale(1.1); opacity: .06; }

        /* ── Colour Accents ───────────────────────────────────────── */
        .accent-primary   .stat-icon-box { background-color: rgba(13,110,253,.10); color: #0d6efd; }
        .accent-success   .stat-icon-box { background-color: rgba(25,135, 84,.10); color: #198754; }
        .accent-danger    .stat-icon-box { background-color: rgba(220, 53, 69,.10); color: #dc3545; }
        .accent-warning   .stat-icon-box { background-color: rgba(255,193,  7,.10); color: #9a6d00; }
        .accent-info      .stat-icon-box { background-color: rgba(13,202,240,.10); color: #0dcaf0; }
        .accent-secondary .stat-icon-box { background-color: rgba(108,117,125,.10); color: #6c757d; }

        /* ── Left Accent Bar ──────────────────────────────────────── */
        .stat-card-item::after {
            content: ''; position: absolute;
            left: 0; top: 25%; bottom: 25%;
            width: 4px; border-radius: 0 4px 4px 0;
            background: #cbd5e1;
        }
        .accent-primary::after   { background: #0d6efd; }
        .accent-success::after   { background: #198754; }
        .accent-danger::after    { background: #dc3545; }
        .accent-warning::after   { background: #ffc107; }
        .accent-info::after      { background: #0dcaf0; }
        .accent-secondary::after { background: #6c757d; }

        /* ── Bottom Grid ──────────────────────────────────────────── */
        .bottom-grid { display: grid; grid-template-columns: 1fr; gap: 24px; }
        @media (min-width: 992px) { .bottom-grid { grid-template-columns: 2fr 1fr; } }

        .action-card {
            background: #ffffff; border-radius: 24px; padding: 30px;
            border: 1px solid rgba(226,232,240,.8);
            box-shadow: 0 4px 6px -1px rgba(0,0,0,.10);
        }

        .quick-action-btn {
            background: #f8fafc; border-radius: 20px; padding: 24px;
            text-align: center; text-decoration: none; color: #334155;
            font-weight: 700; border: 1px solid transparent;
            transition: all 0.3s ease;
            display: flex; flex-direction: column; align-items: center; gap: 12px;
        }
        .quick-action-btn:hover {
            background: #ffffff; border-color: #e2e8f0;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,.10);
            transform: translateY(-4px); color: #0d6efd;
        }
        .quick-action-btn i { font-size: 1.75rem; }

        /* ── Live-refresh indicator ───────────────────────────────── */
        #refresh-indicator {
            font-size: .75rem; color: #94a3b8; display: flex;
            align-items: center; gap: 6px; margin-top: 4px;
        }
        #refresh-dot {
            width: 8px; height: 8px; border-radius: 50%;
            background: #22c55e;
            animation: pulse-dot 2s infinite;
        }
        @keyframes pulse-dot {
            0%, 100% { opacity: 1; }
            50%       { opacity: .3; }
        }

        /* Number pop on update */
        .stat-number.updated {
            animation: pop 0.35s ease;
        }
        @keyframes pop {
            0%   { transform: scale(1); }
            50%  { transform: scale(1.18); color: #0d6efd; }
            100% { transform: scale(1); }
        }

        /* ── Error Banner ─────────────────────────────────────────── */
        .db-error-banner {
            background: #fef2f2; border: 1px solid #fecaca;
            border-radius: 12px; padding: 14px 20px;
            color: #dc2626; font-weight: 600; margin-bottom: 24px;
        }
    </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<div id="content">
    <?php include 'includes/topbar.php'; ?>

    <div class="container-fluid py-4">

        <!-- Page Heading -->
        <div class="mb-5 d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-2">
            <div>
                <h1 class="fw-bold display-6 mb-1" style="color:#0f172a;"><b>Dashboard Overview</b></h1>
                <p class="text-secondary fw-medium mb-0">Real-time attendance intelligence and management workstation.</p>
            </div>
            <div id="refresh-indicator" title="Dashboard auto-refreshes every 30 seconds">
                <span id="refresh-dot"></span>
                <span id="refresh-label">Live · refreshing…</span>
            </div>
        </div>

        <?php if ($initError): ?>
        <div class="db-error-banner">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            Database error on page load: <?= htmlspecialchars($initError) ?>. Cached zeros shown; retry in 30 s.
        </div>
        <?php endif; ?>

        <!-- ── STAT CARDS GRID ──────────────────────────────────────── -->
        <div class="stat-cards-grid" id="stat-cards-grid">

            <!-- Total Employees -->
            <a href="employees.php" class="stat-card-link">
                <div class="stat-card-item accent-primary">
                    <div class="stat-icon-box"><i class="bi bi-people-fill"></i></div>
                    <div>
                        <p class="stat-label">Total Employees</p>
                        <h2 class="stat-number" id="card-total"><?= (int)$totalEmployees ?></h2>
                    </div>
                    <i class="bi bi-people-fill stat-bg-icon"></i>
                </div>
            </a>

            <!-- Present (has valid scan today: IN, OUT, or LATE) -->
            <a href="attendance_report.php?status=PRESENT&start_date=<?= date('Y-m-d') ?>&end_date=<?= date('Y-m-d') ?>" class="stat-card-link">
                <div class="stat-card-item accent-success">
                    <div class="stat-icon-box"><i class="bi bi-geo-fill"></i></div>
                    <div>
                        <p class="stat-label">Present Today</p>
                        <h2 class="stat-number" id="card-present"><?= (int)$presentCount ?></h2>
                    </div>
                    <i class="bi bi-geo-fill stat-bg-icon"></i>
                </div>
            </a>

            <!-- Absent -->
            <a href="attendance_report.php?status=ABSENT&start_date=<?= date('Y-m-d') ?>&end_date=<?= date('Y-m-d') ?>" class="stat-card-link">
                <div class="stat-card-item accent-danger">
                    <div class="stat-icon-box"><i class="bi bi-person-x-fill"></i></div>
                    <div>
                        <p class="stat-label">Absent</p>
                        <h2 class="stat-number" id="card-absent"><?= (int)$absentCount ?></h2>
                    </div>
                    <i class="bi bi-person-x-fill stat-bg-icon"></i>
                </div>
            </a>

            <!-- On Travel -->
            <a href="attendance_report.php?status=ON+TRAVEL&start_date=<?= date('Y-m-d') ?>&end_date=<?= date('Y-m-d') ?>" class="stat-card-link">
                <div class="stat-card-item accent-info">
                    <div class="stat-icon-box"><i class="bi bi-airplane-engines-fill"></i></div>
                    <div>
                        <p class="stat-label">On Travel</p>
                        <h2 class="stat-number" id="card-travel"><?= (int)$onTravelCount ?></h2>
                    </div>
                    <i class="bi bi-airplane-engines-fill stat-bg-icon"></i>
                </div>
            </a>

            <!-- Official Business -->
            <a href="attendance_report.php?status=OFFICIAL+BUSINESS&start_date=<?= date('Y-m-d') ?>&end_date=<?= date('Y-m-d') ?>" class="stat-card-link">
                <div class="stat-card-item accent-warning">
                    <div class="stat-icon-box"><i class="bi bi-briefcase-fill"></i></div>
                    <div>
                        <p class="stat-label">Official Business</p>
                        <h2 class="stat-number" id="card-business"><?= (int)$officialBusiness ?></h2>
                    </div>
                    <i class="bi bi-briefcase-fill stat-bg-icon"></i>
                </div>
            </a>

            <!-- Outside -->
            <a href="attendance_report.php?status=OUTSIDE&start_date=<?= date('Y-m-d') ?>&end_date=<?= date('Y-m-d') ?>" class="stat-card-link">
                <div class="stat-card-item accent-secondary">
                    <div class="stat-icon-box"><i class="bi bi-pin-map-fill"></i></div>
                    <div>
                        <p class="stat-label">Outside</p>
                        <h2 class="stat-number" id="card-outside"><?= (int)$outsideCount ?></h2>
                    </div>
                    <i class="bi bi-pin-map-fill stat-bg-icon"></i>
                </div>
            </a>

            <!-- Security Reviews -->
            <a href="reviews.php" class="stat-card-link">
                <div class="stat-card-item accent-info">
                    <div class="stat-icon-box"><i class="bi bi-shield-lock-fill"></i></div>
                    <div>
                        <p class="stat-label">Security Reviews</p>
                        <h2 class="stat-number" id="card-reviews"><?= (int)$pendingApprovals ?></h2>
                    </div>
                    <i class="bi bi-shield-lock-fill stat-bg-icon"></i>
                </div>
            </a>

        </div>
        <!-- /STAT CARDS GRID -->

        <!-- ── BOTTOM SECTION ─────────────────────────────────────── -->
        <div class="bottom-grid mt-4">

            <!-- Quick Actions -->
            <div class="action-card">
                <div class="d-flex align-items-center mb-4">
                    <div class="bg-primary bg-opacity-10 p-2 rounded-3 me-3">
                        <i class="bi bi-lightning-charge-fill text-primary fs-4"></i>
                    </div>
                    <h5 class="fw-bold m-0" style="color:#0f172a;">Command Center</h5>
                </div>
                <div class="row g-3">
                    <div class="col-6 col-sm-3">
                        <a href="employees.php" class="quick-action-btn">
                            <i class="bi bi-person-plus-fill text-primary"></i>
                            <span>Personnel</span>
                        </a>
                    </div>
                    <div class="col-6 col-sm-3">
                        <a href="status.php" class="quick-action-btn">
                            <i class="bi bi-sliders2-vertical text-danger"></i>
                            <span>Overrides</span>
                        </a>
                    </div>
                    <div class="col-6 col-sm-3">
                        <a href="audit_logs.php" class="quick-action-btn">
                            <i class="bi bi-shield-shaded text-info"></i>
                            <span>Audit Logs</span>
                        </a>
                    </div>
                    <div class="col-6 col-sm-3">
                        <a href="payroll.php" class="quick-action-btn">
                            <i class="bi bi-wallet2 text-success"></i>
                            <span>Payroll</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Terminal Status -->
            <div class="action-card">
                <div class="d-flex align-items-center mb-4">
                    <div class="bg-success bg-opacity-10 p-2 rounded-3 me-3">
                        <i class="bi bi-cpu-fill text-success fs-4"></i>
                    </div>
                    <h5 class="fw-bold m-0" style="color:#0f172a;">Kiosk Status</h5>
                </div>
                <div class="p-4 bg-light rounded-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-secondary small fw-bold">ENDPOINT MAPPING</span>
                        <span class="badge bg-success rounded-pill px-3">ACTIVE</span>
                    </div>
                    <p class="small text-muted mb-0">Live terminal synchronization is active. All scan logs are being processed through real-time buffers.</p>
                </div>
                <a href="../scanner_simulator.php" target="_blank" class="btn btn-primary w-100 py-3 rounded-4 fw-bold">
                    <i class="bi bi-broadcast me-2"></i>Launch Monitoring Terminal
                </a>
            </div>

        </div>
        <!-- /BOTTOM SECTION -->

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
/**
 * Dashboard Auto-Refresh
 * Polls get_dashboard_stats.php every 30 seconds and updates card numbers
 * with a smooth pop animation if values changed.
 */
(function () {
    const REFRESH_MS = 30000; // 30 seconds

    const cardMap = {
        'card-total':    'total',
        'card-present':  'present',
        'card-absent':   'absent',
        'card-travel':   'on_travel',
        'card-business': 'official_business',
        'card-outside':  'outside',
        'card-reviews':  'pending_reviews',
    };

    function updateLabel(secondsLeft) {
        const label = document.getElementById('refresh-label');
        if (label) label.textContent = secondsLeft > 0
            ? `Live · next refresh in ${secondsLeft}s`
            : 'Live · refreshing…';
    }

    function animatePop(el) {
        el.classList.remove('updated');
        // Force reflow so animation restarts even if class was already there
        void el.offsetWidth;
        el.classList.add('updated');
        el.addEventListener('animationend', () => el.classList.remove('updated'), { once: true });
    }

    function refreshStats() {
        updateLabel(0);
        fetch('get_dashboard_stats.php', { cache: 'no-store' })
            .then(r => r.json())
            .then(json => {
                if (!json.success) {
                    console.warn('[Dashboard] Stats API error:', json.message);
                    return;
                }
                const data = json.data;
                for (const [elId, key] of Object.entries(cardMap)) {
                    const el = document.getElementById(elId);
                    if (!el) continue;
                    const newVal = parseInt(data[key] ?? 0, 10);
                    const oldVal = parseInt(el.textContent, 10);
                    if (newVal !== oldVal) {
                        el.textContent = newVal;
                        animatePop(el);
                    }
                }
            })
            .catch(err => console.warn('[Dashboard] Fetch failed:', err));
    }

    // Countdown timer
    let countdown = REFRESH_MS / 1000;
    const tick = setInterval(() => {
        countdown--;
        if (countdown <= 0) {
            countdown = REFRESH_MS / 1000;
            refreshStats();
        } else {
            updateLabel(countdown);
        }
    }, 1000);

    // Initial label
    updateLabel(countdown);
})();
</script>
</body>
</html>
