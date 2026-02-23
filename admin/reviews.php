<?php
require_once '../core/auth.php';

$msg = "";
$error = "";

// 1. Handle Decisions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $logID = $_POST['LogID'];
    $notifID = $_POST['NotifID'];
    
    if ($_POST['action'] === 'approve') {
        $remark = $_POST['Remark']; 
        try {
            // Fetch EmployeeID for logging
            $getEmp = $pdo->prepare("SELECT EmployeeID FROM AttendanceLogs WHERE LogID = ?");
            $getEmp->execute([$logID]);
            $empID = $getEmp->fetchColumn();

            // Update Log
            $stmt = $pdo->prepare("UPDATE AttendanceLogs SET Status = 'Valid' WHERE LogID = :lid");
            $stmt->execute(['lid' => $logID]);
            
            // Log Admin Decision
            $pdo->prepare("INSERT INTO AdminLogs (AdminID, EmployeeID, ActionType, OldStatus, NewStatus, Remarks) 
                           VALUES (:aid, :eid, 'Scan Approval', 'Pending', 'Valid', :rem)")
                ->execute([
                    'aid' => $_SESSION['admin_id'] ?? 1,
                    'eid' => $empID, 
                    'rem' => $remark
                ]);

            // Mark Notification as read
            $pdo->prepare("UPDATE Notifications SET IsRead = 1 WHERE NotifID = ?")->execute([$notifID]);
            
            $msg = "Scan approved with remark: $remark";
        } catch (Exception $e) { $error = $e->getMessage(); }
    }
    
    if ($_POST['action'] === 'reject') {
        try {
            // Fetch EmployeeID for logging
            $getEmp = $pdo->prepare("SELECT EmployeeID FROM AttendanceLogs WHERE LogID = ?");
            $getEmp->execute([$logID]);
            $empID = $getEmp->fetchColumn();

            // Update Log to Rejected
            $stmt = $pdo->prepare("UPDATE AttendanceLogs SET Status = 'Rejected' WHERE LogID = :lid");
            $stmt->execute(['lid' => $logID]);
            
            // Log Admin Decision
            $pdo->prepare("INSERT INTO AdminLogs (AdminID, EmployeeID, ActionType, OldStatus, NewStatus, Remarks) 
                           VALUES (:aid, :eid, 'Scan Rejection', 'Pending', 'Rejected', 'Admin Rejected')")
                ->execute([
                    'aid' => $_SESSION['admin_id'] ?? 1,
                    'eid' => $empID
                ]);

            // Mark Notif as read
            $pdo->prepare("UPDATE Notifications SET IsRead = 1 WHERE NotifID = ?")->execute([$notifID]);
            
            $msg = "Scan rejected.";
        } catch (Exception $e) { $error = $e->getMessage(); }
    }
}

// 2. Fetch Pending Notifications (All types: Early, Late, Outside Window)
$notifications = $pdo->query("SELECT n.*, e.FirstName, e.LastName, l.LogType 
                             FROM Notifications n 
                             JOIN Employees e ON n.EmployeeID = e.EmployeeID 
                             JOIN AttendanceLogs l ON n.LogID = l.LogID
                             WHERE n.IsRead = 0 
                             ORDER BY n.CreatedAt DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Scans | Attendance Pro</title>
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
        <div class="mb-4">
            <h1 class="fw-bold h2 mb-1">Awaiting Authorization</h1>
            <p class="text-muted">Review and authorize scans made outside of official system windows.</p>
        </div>




        <div class="row">
            <?php if(empty($notifications)): ?>
                <div class="col-12 text-center py-5">
                    <div class="bg-white p-5 rounded-4 shadow-sm d-inline-block">
                        <i class="bi bi-cloud-check text-success display-1 mb-3 opacity-50"></i>
                        <h3 class="fw-bold text-dark">All Caught Up!</h3>
                        <p class="text-muted">There are no early scans awaiting review at this moment.</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach($notifications as $n): ?>
                    <div class="col-md-6 mb-4">
                        <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden">
                            <div class="card-header bg-warning py-3 px-4 border-0">
                                <div class="d-flex justify-content-between align-items-center text-dark">
                                    <span class="small fw-800 text-uppercase"><i class="bi bi-hourglass-split me-2"></i>Awaiting Review</span>
                                    <span class="small fw-bold opacity-75"><?= date('h:i A', strtotime($n['CreatedAt'])) ?></span>
                                </div>
                            </div>
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center mb-4">
                                    <div class="bg-light rounded-circle p-3 me-3" style="width: 60px; height: 60px; display: flex; align-items: center; justify-content: center;">
                                        <i class="bi bi-person-badge h2 mb-0 text-primary"></i>
                                    </div>
                                    <div>
                                        <h5 class="fw-bold mb-0"><?= $n['FirstName'] ?> <?= $n['LastName'] ?></h5>
                                        <div class="d-flex gap-2 align-items-center mt-1">
                                            <span class="badge bg-primary-subtle text-primary rounded-pill small">ID #<?= $n['EmployeeID'] ?></span>
                                            <span class="badge <?= $n['LogType'] == 'IN' ? 'bg-success' : 'bg-info' ?> rounded-pill small">TYPE: <?= $n['LogType'] ?></span>
                                        </div>
                                    </div>
                                </div>
                                <p class="text-muted mb-4 p-3 bg-light rounded-3 italic">"<?= $n['Message'] ?>"</p>
                                
                                <form method="POST">
                                    <input type="hidden" name="LogID" value="<?= $n['LogID'] ?>">
                                    <input type="hidden" name="NotifID" value="<?= $n['NotifID'] ?>">
                                    
                                    <div class="mb-4">
                                        <label class="form-label small fw-bold text-muted">AUTHORIZATION REMARK</label>
                                        <select name="Remark" class="form-select bg-light border-0 py-2 rounded-3" required>
                                            <option value="Early Arrival">Early Arrival Authorized</option>
                                            <option value="Overtime Request">Overtime Request approved</option>
                                            <option value="Official Business Early">Official Business (Early Task)</option>
                                            <option value="System Sync Error">System/Clock Sync Correction</option>
                                        </select>
                                    </div>
                                    
                                    <div class="d-flex gap-2 pt-2">
                                        <button type="submit" name="action" value="approve" class="btn btn-success flex-grow-1 py-2 rounded-3 fw-bold shadow-sm">
                                            <i class="bi bi-check-lg me-1"></i> Approve
                                        </button>
                                        <button type="button" class="btn btn-outline-danger px-4 rounded-3 fw-bold border-2" onclick="swalConfirm('Reject Scan?', 'Are you sure you want to reject this scan record?', 'error', 'Yes, reject', () => { const f = this.closest('form'); const hidden = document.createElement('input'); hidden.type='hidden'; hidden.name='action'; hidden.value='reject'; f.appendChild(hidden); f.submit(); })">
                                            Reject
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    <?php if ($msg): ?>
        swalSuccess("<?= $msg ?>");
    <?php endif; ?>
    <?php if ($error): ?>
        swalError("<?= $error ?>");
    <?php endif; ?>
</script>
</body>
</html>
