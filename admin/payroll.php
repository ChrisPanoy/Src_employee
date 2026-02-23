<?php
require_once '../core/auth.php';

$msg = "";
$error = "";

// Get Filter Params
$month = $_GET['month'] ?? date('m');
$year  = $_GET['year'] ?? date('Y');

// 2. Fetch Employee Payroll Summary for the month
try {
    $sql = "SELECT 
                e.EmployeeID, 
                e.FirstName, 
                e.LastName, 
                e.Department,
                COUNT(b.BillableID) as DaysWorked,
                SUM(b.CalculatedSeconds) as TotalCalcSeconds,
                SUM(b.BillableHours) as TotalBillableHours
            FROM Employees e
            LEFT JOIN BillableHours b ON e.EmployeeID = b.EmployeeID 
                AND MONTH(b.LogDate) = :m AND YEAR(b.LogDate) = :y
            WHERE e.IsActive = 1
            GROUP BY e.EmployeeID, e.FirstName, e.LastName, e.Department
            ORDER BY e.LastName ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['m' => $month, 'y' => $year]);
    $payroll = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $error = $e->getMessage(); }

function formatSeconds($seconds) {
    if (!$seconds || $seconds <= 0) return "0m";
    $h = floor($seconds / 3600);
    $m = floor(($seconds % 3600) / 60);
    return ($h > 0) ? "{$h}h {$m}m" : "{$m}m";
}

function formatDecimalHours($hours) {
    if (!$hours || $hours <= 0) return "0m";
    return formatSeconds($hours * 3600);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll Management | Attendance Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/mobile.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        .payroll-card { border-radius: 20px; border: none; transition: transform 0.2s; }
        .payroll-card:hover { transform: translateY(-5px); }
        .table-rounded { border-radius: 15px; overflow: hidden; }
    </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<div id="content">
    <?php include 'includes/topbar.php'; ?>

    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="fw-bold h2 mb-1">Payroll & Billable Hours</h1>
                <p class="text-muted">Review accurate system-calculated billable hours for payroll processing.</p>
            </div>
            
            <form class="d-flex gap-2 bg-white p-2 rounded-4 shadow-sm">
                <select name="month" class="form-select border-0 bg-light" onchange="this.form.submit()">
                    <?php for($m=1; $m<=12; $m++): ?>
                        <option value="<?= sprintf('%02d', $m) ?>" <?= $month == $m ? 'selected' : '' ?>>
                            <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                        </option>
                    <?php endfor; ?>
                </select>
                <select name="year" class="form-select border-0 bg-light" onchange="this.form.submit()">
                    <?php for($y=date('Y'); $y>=2024; $y--): ?>
                        <option value="<?= $y ?>" <?= $year == $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </form>
        </div>

        <?php if($error): ?> <div class="alert alert-danger rounded-4 border-0 shadow-sm"><i class="bi bi-exclamation-circle me-2"></i><?= $error ?></div> <?php endif; ?>

        <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">Employee</th>
                                <th>Department</th>
                                <th class="text-center">Days Present</th>
                                <th class="text-center">System Calc (Hrs)</th>
                                <th class="text-center pe-4">Billable Total (Hrs)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($payroll as $p): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold fs-6"><?= $p['LastName'] ?>, <?= $p['FirstName'] ?></div>
                                        <div class="small text-muted">ID: #<?= $p['EmployeeID'] ?></div>
                                    </td>
                                    <td><span class="badge bg-light text-dark rounded-pill"><?= $p['Department'] ?></span></td>
                                    <td class="text-center fw-bold"><?= $p['DaysWorked'] ?: 0 ?></td>
                                    <td class="text-center"><?= formatSeconds($p['TotalCalcSeconds']) ?></td>
                                    <td class="text-center pe-4">
                                        <div class="h5 mb-0 fw-800 text-primary"><?= formatDecimalHours($p['TotalBillableHours']) ?></div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
