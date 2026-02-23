<?php
require_once '../core/auth.php';

$msg = "";
$error = "";

// 1. Fetch Current Settings
try {
    $stmt = $pdo->query("SELECT * FROM SystemSettings LIMIT 1");
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Error fetching settings: " . $e->getMessage();
}

// 2. Handle Form Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    try {
        $sql = "UPDATE SystemSettings SET 
                WorkStart = :ws, 
                WorkEnd = :we, 
                AllowInStart = :ais, 
                AllowInEnd = :aie, 
                AllowOutStart = :aos, 
                AllowOutEnd = :aoe, 
                GraceMinutes = :gm 
                WHERE SettingID = :id";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'ws'  => $_POST['WorkStart'],
            'we'  => $_POST['WorkEnd'],
            'ais' => $_POST['AllowInStart'],
            'aie' => $_POST['AllowInEnd'],
            'aos' => $_POST['AllowOutStart'],
            'aoe' => $_POST['AllowOutEnd'],
            'gm'  => $_POST['GraceMinutes'],
            'id'  => $settings['SettingID']
        ]);
        
        $msg = "System settings updated successfully!";
        // Refresh local settings variable
        $stmt = $pdo->query("SELECT * FROM SystemSettings LIMIT 1");
        $settings = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $error = "Update failed: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings | Attendance Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/mobile.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        .settings-card { border: 2px solid transparent; transition: all 0.3s ease; }
        .settings-card:hover { border-color: var(--primary); }
        .form-label { font-weight: 700; color: #4b5563; font-size: 0.85rem; letter-spacing: 0.5px; }
        .input-group-text { background-color: #f3f4f6; border: 0; color: #6b7280; font-weight: 600; }
        .form-control, .form-select { border: 2px solid #f3f4f6; background-color: #f9fafb; padding: 12px; border-radius: 10px; font-weight: 600; }
        .form-control:focus { border-color: var(--primary); box-shadow: none; background-color: #fff; }
    </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<div id="content">
    <?php include 'includes/topbar.php'; ?>

    <div class="container-fluid">
        <div class="mb-4">
            <h1 class="fw-bold h2 mb-1">System Configuration</h1>
            <p class="text-muted">Master controls for business hours, grace periods, and scanner validation windows.</p>
        </div>

        <?php if ($msg): ?> 
            <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4"><i class="bi bi-check-circle-fill me-2"></i><?= $msg ?></div> 
        <?php endif; ?>
        <?php if ($error): ?> 
            <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4"><i class="bi bi-exclamation-octagon-fill me-2"></i><?= $error ?></div> 
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="action" value="update">
            
            <div class="row g-4 mb-4">
                <!-- Shift Times -->
                <div class="col-lg-6">
                    <div class="card h-100 shadow-sm border-0 rounded-4 settings-card overflow-hidden">
                        <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                            <h5 class="fw-bold text-dark"><i class="bi bi-clock-history text-primary me-2"></i>Shift Schedule</h5>
                            <p class="small text-muted">Define official working hours and allowed lateness.</p>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="form-label text-uppercase">Work Start</label>
                                    <input type="time" name="WorkStart" class="form-control" value="<?= $settings['WorkStart'] ?>" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-uppercase">Work End</label>
                                    <input type="time" name="WorkEnd" class="form-control" value="<?= $settings['WorkEnd'] ?>" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label text-uppercase">Grace Period</label>
                                    <div class="input-group">
                                        <input type="number" name="GraceMinutes" class="form-control" value="<?= $settings['GraceMinutes'] ?>" required>
                                        <span class="input-group-text rounded-end-3">Minutes Late</span>
                                    </div>
                                    <small class="text-muted d-block mt-2">Maximum minutes allowed before marking as "LATE".</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Validation Windows -->
                <div class="col-lg-6">
                    <div class="card h-100 shadow-sm border-0 rounded-4 settings-card overflow-hidden">
                        <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                            <h5 class="fw-bold text-dark"><i class="bi bi-shield-lock text-danger me-2"></i>Scanner Validation</h5>
                            <p class="small text-muted">Set valid time windows for TIME-IN/OUT scans.</p>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="form-label text-uppercase">IN Start</label>
                                    <input type="time" name="AllowInStart" class="form-control" value="<?= $settings['AllowInStart'] ?>" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-uppercase">IN End</label>
                                    <input type="time" name="AllowInEnd" class="form-control" value="<?= $settings['AllowInEnd'] ?>" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-uppercase">OUT Start</label>
                                    <input type="time" name="AllowOutStart" class="form-control" value="<?= $settings['AllowOutStart'] ?>" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-uppercase">OUT End</label>
                                    <input type="time" name="AllowOutEnd" class="form-control" value="<?= $settings['AllowOutEnd'] ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0 rounded-4 bg-primary text-white p-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                    <div class="d-flex align-items-center">
                        <div class="bg-white bg-opacity-25 rounded-circle p-2 me-3">
                            <i class="bi bi-info-circle-fill h4 mb-0"></i>
                        </div>
                        <p class="mb-0 small fw-bold">Updates to these settings will instantly synchronize across all scan terminals and monitoring boards.</p>
                    </div>
                    <button type="submit" class="btn btn-white bg-white text-primary fw-bold px-5 rounded-3 border-0 py-2 shadow-lg">
                        <i class="bi bi-cloud-upload me-2"></i> Apply Changes
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
