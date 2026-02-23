<?php
require_once '../core/auth.php';

// Fetch Admin Logs with Employee Names
try {
    $sql = "SELECT l.*, e.FirstName, e.LastName 
            FROM AdminLogs l 
            LEFT JOIN Employees e ON l.EmployeeID = e.EmployeeID 
            ORDER BY l.CreatedAt DESC";
    $logs = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Logs | Attendance Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/mobile.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<div id="content">
    <?php include 'includes/topbar.php'; ?>

    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="fw-bold h2 mb-1">Audit Logs</h1>
                <p class="text-muted">History of all manual overrides and scan approvals.</p>
            </div>
            <button onclick="window.print()" class="btn btn-outline-primary btn-sm"><i class="bi bi-printer me-2"></i>Export/Print</button>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger shadow-sm border-0 rounded-4"><?= $error ?></div>
        <?php endif; ?>

        <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">Timestamp</th>
                                <th>Admin</th>
                                <th>Employee</th>
                                <th>Action Type</th>
                                <th class="text-center">Old State</th>
                                <th class="text-center">New State</th>
                                <th class="pe-4">Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td class="ps-4 small text-muted">
                                        <?= date('M d, Y', strtotime($log['CreatedAt'])) ?><br>
                                        <span class="text-dark fw-bold"><?= date('h:i A', strtotime($log['CreatedAt'])) ?></span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="bg-primary-subtle text-primary rounded-circle p-2 me-2" style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;">
                                                <i class="bi bi-shield-check"></i>
                                            </div>
                                            <span class="small fw-bold">Admin</span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-primary"><?= $log['FirstName'] . ' ' . $log['LastName'] ?></div>
                                        <div class="small text-muted">Employee ID: #<?= $log['EmployeeID'] ?></div>
                                    </td>
                                    <td>
                                        <?php 
                                            $badge = 'bg-primary';
                                            if($log['ActionType'] == 'Scan Rejection') $badge = 'bg-danger';
                                            if($log['ActionType'] == 'Scan Approval') $badge = 'bg-success';
                                        ?>
                                        <span class="badge <?= $badge ?> rounded-pill px-3 shadow-sm"><?= $log['ActionType'] ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill"><?= $log['OldStatus'] ?: 'NORMAL' ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-success-subtle text-success rounded-pill fw-bold"><?= $log['NewStatus'] ?></span>
                                    </td>
                                    <td class="pe-4 italic small text-muted">
                                        "<?= htmlspecialchars($log['Remarks']) ?>"
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($logs)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="bi bi-journal-x d-block h1 mb-3 opacity-25"></i>
                                        No audit logs found for today.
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
</body>
</html>
