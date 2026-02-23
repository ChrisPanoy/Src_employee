<?php
require_once '../core/auth.php';

// Fetch all active employees
try {
    $stmt = $pdo->query("SELECT EmployeeID, FirstName, LastName, Department, Position, CurrentStatus, StatusStartTime, StatusEndTime, Remarks FROM Employees WHERE IsActive = 1 ORDER BY LastName ASC");
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Control | Attendance Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/mobile.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        .status-select { font-weight: 700; border-radius: 12px; border: 2px solid transparent; }
        .status-NORMAL { background-color: #f8f9fa; color: #6c757d; }
        .status-OUTSIDE { background-color: #fff9e6; color: #ffc107; border-color: #ffe69c; }
        .status-ON_TRAVEL { background-color: #e7f1ff; color: #0d6efd; border-color: #9ec5fe; }
        .status-OFFICIAL_BUSINESS { background-color: #f8d7da; color: #dc3545; border-color: #f1aeb5; }
        .status-ABSENT { background-color: #fdfdfe; color: #212529; border-color: #dee2e6; }
    </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<div id="content">
    <?php include 'includes/topbar.php'; ?>

    <div class="container-fluid">
        <div class="mb-4">
            <h1 class="fw-bold h2 mb-1"> Status Control</h1>
            <p class="text-muted">Directly override employee status on the Live Board with forced accountability.</p>
        </div>



        <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">Employee</th>
                                <th width="250">Override Status</th>
                                <th width="250">Log Remark / Reason</th>
                                <th width="120">Schedule</th>
                                <th class="text-center">System Mode</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employees as $emp): 
                                $current = $emp['CurrentStatus'] ?? 'NORMAL';
                                $badgeClass = ($emp['CurrentStatus'] && $emp['CurrentStatus'] !== 'NORMAL') ? 'bg-danger text-white' : 'bg-light text-muted';
                                $modeText = ($emp['CurrentStatus'] && $emp['CurrentStatus'] !== 'NORMAL') ? 'MANUAL' : 'AUTO';
                            ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold fs-6 text-dark"><?= $emp['LastName'] ?>, <?= $emp['FirstName'] ?></div>
                                        <div class="small text-muted text-uppercase" style="font-size: 0.7rem; font-weight: 700;"><?= $emp['Department'] ?> • <?= $emp['Position'] ?></div>
                                    </td>
                                    <td>
                                        <select class="form-select status-select status-<?= str_replace(' ', '_', $current) ?> py-2" 
                                                onchange="updateStatus(<?= $emp['EmployeeID'] ?>, this)">
                                            <option value="NORMAL" <?= $current === 'NORMAL' ? 'selected' : '' ?>>Normal (Auto)</option>
                                            <option value="OUTSIDE" <?= $current === 'OUTSIDE' ? 'selected' : '' ?>>OUTSIDE</option>
                                            <option value="ON TRAVEL" <?= $current === 'ON TRAVEL' ? 'selected' : '' ?>>ON TRAVEL</option>
                                            <option value="OFFICIAL BUSINESS" <?= $current === 'OFFICIAL BUSINESS' ? 'selected' : '' ?>>OFFICIAL BUSINESS</option>
                                            <option value="ABSENT" <?= $current === 'ABSENT' ? 'selected' : '' ?>>ABSENT</option>
                                        </select>
                                    </td>
                                    <td>
                                        <select class="form-select remark-select border-0 bg-light py-2" id="remark-<?= $emp['EmployeeID'] ?>" style="font-size: 0.9rem; border-radius: 12px;">
                                            <?php 
                                            $currRem = $emp['Remarks'] ?? 'Personal Communication';
                                            $options = [
                                                "Personal Communication" => "Personal Communication",
                                                "Official Business Authorized" => "Official Business",
                                                "Medical Certificate Provided" => "Medical/Doctor Checkup",
                                                "Family Emergency" => "Family Emergency",
                                                "Late Filing - Approved" => "Late Filing Approval",
                                                "System Error Correction" => "System Correction"
                                            ];
                                            foreach($options as $val => $text): ?>
                                                <option value="<?= $val ?>" <?= ($currRem === $val || $currRem === $text) ? 'selected' : '' ?>><?= $text ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($emp['CurrentStatus'] && $emp['CurrentStatus'] !== 'NORMAL'): ?>
                                            <button class="btn btn-sm btn-outline-primary rounded-pill px-3" 
                                                    onclick="openScheduleModal(<?= $emp['EmployeeID'] ?>, '<?= $emp['LastName'] ?>, <?= $emp['FirstName'] ?>', '<?= $emp['StatusStartTime'] ?>', '<?= $emp['StatusEndTime'] ?>')">
                                                <i class="bi bi-clock-history"></i> Set
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted small">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= $badgeClass ?> rounded-pill px-3 py-2 small fw-bold shadow-sm" style="letter-spacing: 0.5px;">
                                            <?= $modeText ?>
                                        </span>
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

<!-- Schedule Modal -->
<div class="modal fade" id="scheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="modalEmpName">Schedule Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="scheduleForm">
                    <input type="hidden" id="modalEmpID">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">START DATETIME</label>
                        <input type="datetime-local" id="startTime" class="form-control rounded-3 border-2" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">END DATETIME</label>
                        <input type="datetime-local" id="endTime" class="form-control rounded-3 border-2" required>
                    </div>
                    <div class="text-info small mb-3">
                        <i class="bi bi-info-circle"></i> Once the End Datetime is reached, the system will check for scans. If none are found, the employee will be marked as <strong>ABSENT</strong>.
                    </div>
                </form>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary rounded-pill px-4" onclick="saveSchedule()">Save Schedule</button>
            </div>
        </div>
    </div>
</div>

<script>
let scheduleModal;
document.addEventListener('DOMContentLoaded', () => {
    scheduleModal = new bootstrap.Modal(document.getElementById('scheduleModal'));
});

function openScheduleModal(id, name, start, end) {
    document.getElementById('modalEmpID').value = id;
    document.getElementById('modalEmpName').innerText = 'Schedule for ' + name;
    
    // Format dates for datetime-local input (YYYY-MM-DDTHH:MM)
    if (start && start !== 'null') {
        document.getElementById('startTime').value = start.replace(' ', 'T').substring(0, 16);
    } else {
        const now = new Date();
        now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
        document.getElementById('startTime').value = now.toISOString().substring(0, 16);
    }
    
    if (end && end !== 'null') {
        document.getElementById('endTime').value = end.replace(' ', 'T').substring(0, 16);
    } else {
        const endDay = new Date();
        endDay.setHours(17, 0, 0, 0); // Default to 5 PM
        endDay.setMinutes(endDay.getMinutes() - endDay.getTimezoneOffset());
        document.getElementById('endTime').value = endDay.toISOString().substring(0, 16);
    }
    
    scheduleModal.show();
}

async function saveSchedule() {
    const id = document.getElementById('modalEmpID').value;
    const start = document.getElementById('startTime').value;
    const end = document.getElementById('endTime').value;
    
    if (!start || !end) {
        swalError('Both start and end times are required.');
        return;
    }

    const formData = new FormData();
    formData.append('employee_id', id);
    formData.append('status_start', start);
    formData.append('status_end', end);
    formData.append('action', 'update_schedule');

    try {
        const response = await fetch('update_employee_status.php', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();
        
        if (data.success) {
            swalSuccess('Schedule updated successfully!');
            scheduleModal.hide();
            setTimeout(() => { location.reload(); }, 1000);
        } else {
            swalError('Error: ' + data.message);
        }
    } catch (error) {
        console.error('Error:', error);
        swalError('Failed to save schedule.');
    }
}

async function updateStatus(employeeId, selectElement) {
    const status = selectElement.value;
    const remark = document.getElementById('remark-' + employeeId).value;
    
    const formData = new FormData();
    formData.append('employee_id', employeeId);
    formData.append('status', status);
    formData.append('remarks', remark);

    // Visual feedback
    selectElement.style.opacity = '0.5';
    selectElement.disabled = true;

    try {
        const response = await fetch('update_employee_status.php', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();
        
        if (data.success) {
            swalSuccess(data.message || 'Status updated successfully!');
            // If setting to a manual status, prompt to set schedule if not already set?
            // For now just reload.
            setTimeout(() => { location.reload(); }, 1500);
        } else {
            swalError('Error: ' + data.message);
            setTimeout(() => { location.reload(); }, 3000);
        }
    } catch (error) {
        console.error('Error:', error);
        swalError('Failed to update status.');
        setTimeout(() => { location.reload(); }, 3000);
    } finally {
        selectElement.style.opacity = '1';
        selectElement.disabled = false;
    }
}
</script>

<script>
    <?php if (isset($error) && !empty($error)): ?>
        swalError("<?= addslashes($error) ?>");
    <?php endif; ?>
</script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../js/swal-helpers.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
