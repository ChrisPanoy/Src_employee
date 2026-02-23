<?php
require_once '../core/auth.php';

$msg = "";
$error = "";

// Helper function to handle photo upload
function uploadPhoto($file) {
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) return null;
    
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    $filename = $file['name'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    if (!in_array($ext, $allowed)) {
        throw new Exception("Invalid file type. Only JPG, PNG, and WEBP are allowed.");
    }
    
    if ($file['size'] > 5 * 1024 * 1024) { // 5MB limit
        throw new Exception("File too large. Maximum size is 5MB.");
    }
    
    $upload_dir = '../uploads/employees/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
    
    $unique_name = 'emp_' . time() . '_' . uniqid() . '.' . $ext;
    $target_path = $upload_dir . $unique_name;
    
    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        return 'uploads/employees/' . $unique_name;
    }
    
    return null;
}

// 1. Handle Add/Update/Delete Employee
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // SAVE (Insert New)
    if ($_POST['action'] === 'save') {
        try {
            $pdo->beginTransaction();

            $photo_path = uploadPhoto($_FILES['photo'] ?? null);

            $sqlEmp = "INSERT INTO Employees (EmployeeCode, FirstName, LastName, Department, Position, photo_path, IsActive) 
                       VALUES (:code, :fname, :lname, :dept, :pos, :photo, 1)";
            $stmtEmp = $pdo->prepare($sqlEmp);
            $stmtEmp->execute([
                'code'  => $_POST['EmployeeCode'] ?? '',
                'fname' => $_POST['FirstName'] ?? '',
                'lname' => $_POST['LastName'] ?? '',
                'dept'  => $_POST['Department'] ?? '',
                'pos'   => $_POST['Position'] ?? '',
                'photo' => $photo_path
            ]);
            $newEmpID = $pdo->lastInsertId();

            if (!empty($_POST['RFIDCode'])) {
                $sqlTag = "INSERT INTO RFIDTags (EmployeeID, RFIDCode) VALUES (:empID, :rfid)";
                $stmtTag = $pdo->prepare($sqlTag);
                $stmtTag->execute(['empID' => $newEmpID, 'rfid' => $_POST['RFIDCode']]);
            }

            $pdo->commit();
            $msg = "Employee added successfully!";
        } catch (Exception $e) {
            $pdo->rollBack();
            if (strpos($e->getMessage(), '1062') !== false) {
                $error = "This system did not allowed duplicated rfid and id boi";
            } else {
                $error = "Error: " . $e->getMessage();
            }
        }
    }

    // UPDATE (Edit Existing)
    if ($_POST['action'] === 'update') {
        try {
            $pdo->beginTransaction();
            $empID = $_POST['EmployeeID'];

            // Handle Photo Upload
            $photo_sql = "";
            $params = [
                'code'  => $_POST['EmployeeCode'] ?? '',
                'fname' => $_POST['FirstName'] ?? '',
                'lname' => $_POST['LastName'] ?? '',
                'dept'  => $_POST['Department'] ?? '',
                'pos'   => $_POST['Position'] ?? '',
                'id'    => $empID
            ];

            $new_photo = uploadPhoto($_FILES['photo'] ?? null);
            if ($new_photo) {
                $photo_sql = ", photo_path = :photo";
                $params['photo'] = $new_photo;
            }

            $sqlEmp = "UPDATE Employees SET EmployeeCode = :code, FirstName = :fname, LastName = :lname, 
                       Department = :dept, Position = :pos $photo_sql WHERE EmployeeID = :id";
            $stmtEmp = $pdo->prepare($sqlEmp);
            $stmtEmp->execute($params);

            // Upsert RFID Tag
            if (!empty($_POST['RFIDCode'])) {
                $sqlTag = "INSERT INTO RFIDTags (EmployeeID, RFIDCode) VALUES (:empID, :rfid) 
                           ON DUPLICATE KEY UPDATE RFIDCode = :rfid2";
                $pdo->prepare($sqlTag)->execute([
                    'empID' => $empID, 
                    'rfid' => $_POST['RFIDCode'],
                    'rfid2' => $_POST['RFIDCode']
                ]);
            }

            $pdo->commit();
            $msg = "Employee profile updated!";
        } catch (Exception $e) {
            $pdo->rollBack();
            if (strpos($e->getMessage(), '1062') !== false) {
                $error = "This system did not allowed duplicated rfid and id para mas maangas";
            } else {
                $error = "Error: " . $e->getMessage();
            }
        }
    }

    // ARCHIVE (Soft Delete)
    if ($_POST['action'] === 'delete') {
        try {
            $sql = "UPDATE Employees SET IsActive = 0 WHERE EmployeeID = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['id' => $_POST['EmployeeID']]);
            $msg = "Employee record archived (Deactivated).";
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// 2. Fetch All Employees (with their tags)
$sql = "SELECT e.*, r.RFIDCode 
        FROM Employees e 
        LEFT JOIN RFIDTags r ON e.EmployeeID = r.EmployeeID 
        WHERE e.IsActive = 1 
        ORDER BY e.LastName";
$employees = $pdo->query($sql)->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employees | Attendance Pro</title>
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
        <div class="row align-items-center mb-4 g-3">
            <div class="col-md-6">
                <h1 class="fw-bold h2 mb-1">Employee of SANTA RITA COLLEGE</h1>
                <p class="text-muted">Manage your workforce profiles and RFID assignments.</p>
            </div>
            <div class="col-md-6 text-md-end">
                <button class="btn btn-primary px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#addModal">
                    <i class="bi bi-person-plus me-2"></i> Add New Employee
                </button>
            </div>
        </div>



        <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 emp-table">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">Employee</th>
                                <th>RFID Tag</th>
                                <th>Department</th>
                                <th>Position</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employees as $emp): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center">
                                        <?php if (!empty($emp['photo_path'])): ?>
                                            <img src="../<?= $emp['photo_path'] ?>" class="me-3 rounded-circle shadow-sm object-fit-cover" style="width: 45px; height: 45px; border: 2px solid #58a6ff;">
                                        <?php else: ?>
                                            <div class="profile-img-circle me-3 bg-secondary-subtle d-flex align-items-center justify-content-center text-secondary fw-bold rounded-circle border" style="width: 45px; height: 45px;">
                                                <?= strtoupper(substr($emp['FirstName']??"", 0, 1) . substr($emp['LastName']??"", 0, 1)) ?>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <div class="fw-bold fs-6"><?= $emp['FirstName'] ?> <?= $emp['LastName'] ?></div>
                                            <div class="small text-muted font-monospace">ID: <?= $emp['EmployeeCode'] ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($emp['RFIDCode']): ?>
                                        <span class="badge bg-dark-subtle text-dark border border-dark-subtle font-monospace px-3 py-2">
                                            <i class="bi bi-tag-fill me-1"></i> <?= $emp['RFIDCode'] ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted italic small">No Tag Assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary fw-bold text-uppercase" style="font-size: 0.7rem;">
                                        <?= $emp['Department'] ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="small fw-bold"><?= $emp['Position'] ?></div>
                                </td>
                                 <td class="text-end pe-4">
                                    <div class="btn-action-group">
                                        <!-- Edit Button -->
                                        <button class="btn btn-sm btn-edit-inline rounded-pill px-3 edit-btn" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editModal"
                                                data-id="<?= $emp['EmployeeID'] ?>"
                                                data-code="<?= $emp['EmployeeCode'] ?>"
                                                data-fname="<?= $emp['FirstName'] ?>"
                                                data-lname="<?= $emp['LastName'] ?>"
                                                data-dept="<?= $emp['Department'] ?>"
                                                data-pos="<?= $emp['Position'] ?>"
                                                data-rfid="<?= $emp['RFIDCode'] ?>"
                                                data-photo="<?= $emp['photo_path'] ? '../' . $emp['photo_path'] : '' ?>">
                                            <i class="bi bi-pencil me-1"></i> <span class="d-none d-xl-inline">Edit</span>
                                        </button>

                                        <!-- Archive Form -->
                                        <form method="POST" class="d-inline archive-form">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="EmployeeID" value="<?= $emp['EmployeeID'] ?>">
                                            <button class="btn btn-sm btn-archive-inline rounded-pill px-3" type="button" 
                                                    onclick="swalConfirm('Archive Employee?', 'Are you sure you want to deactivate this employee?', 'warning', 'Yes, archive!', () => { this.closest('form').submit(); })">
                                                <i class="bi bi-archive me-1"></i> <span class="d-none d-xl-inline">Archive</span>
                                            </button>
                                        </form>
                                    </div>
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

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 rounded-4 shadow" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="save">
            <div class="modal-header border-0 pb-0">
                <h4 class="modal-title fw-bold">Employee Registration</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-12 text-center mb-3">
                        <div class="position-relative d-inline-block">
                            <img id="add_preview" src="https://ui-avatars.com/api/?name=New+Employee&background=f1f5f9&color=64748b&size=128" 
                                 class="rounded-circle border shadow-sm object-fit-cover" style="width: 120px; height: 120px;">
                            <label for="add_photo" class="btn btn-sm btn-primary rounded-circle position-absolute bottom-0 end-0 shadow-sm" style="width: 35px; height: 35px; padding: 0; line-height: 35px;">
                                <i class="bi bi-camera-fill"></i>
                            </label>
                            <input type="file" name="photo" id="add_photo" class="d-none" accept="image/*" onchange="previewImage(this, 'add_preview')">
                        </div>
                        <div class="small text-muted mt-2">Upload Photo (JPG, PNG)</div>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold text-muted">EMPLOYEE CODE</label>
                        <input type="text" name="EmployeeCode" class="form-control bg-light border-0 py-2 rounded-3" placeholder="e.g. EMP-001" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold text-muted">RFID SERIAL</label>
                        <input type="text" name="RFIDCode" class="form-control bg-light border-0 py-2 rounded-3" placeholder="Tap Card...">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold text-muted">FIRST NAME</label>
                        <input type="text" name="FirstName" class="form-control bg-light border-0 py-2 rounded-3" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold text-muted">LAST NAME</label>
                        <input type="text" name="LastName" class="form-control bg-light border-0 py-2 rounded-3" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold text-muted">DEPARTMENT</label>
                        <select name="Department" class="form-select bg-light border-0 py-2 rounded-3">
                            <option value="College Department">College Department</option>
                            <option value="Senior High School Department">Senior High School Department</option>
                            <option value="High School Department">High School Department</option>
                            <option value="Elementary Department">Elementary Department</option>
                            <option value="Maintenance">Maintenance</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold text-muted">POSITION</label>
                        <input type="text" name="Position" class="form-control bg-light border-0 py-2 rounded-3" placeholder="e.g. Software Engineer">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light px-4 rounded-3 fw-bold" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4 rounded-3 fw-bold">Register Employee</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 rounded-4 shadow" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="EmployeeID" id="edit_id">
            <div class="modal-header border-0 pb-0">
                <h4 class="modal-title fw-bold text-primary">Edit Employee Profile</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-12 text-center mb-3">
                        <div class="position-relative d-inline-block">
                            <img id="edit_preview" src="" 
                                 class="rounded-circle border shadow-sm object-fit-cover" style="width: 120px; height: 120px;">
                            <label for="edit_photo" class="btn btn-sm btn-success rounded-circle position-absolute bottom-0 end-0 shadow-sm" style="width: 35px; height: 35px; padding: 0; line-height: 35px;">
                                <i class="bi bi-camera-fill"></i>
                            </label>
                            <input type="file" name="photo" id="edit_photo" class="d-none" accept="image/*" onchange="previewImage(this, 'edit_preview')">
                        </div>
                        <div class="small text-muted mt-2">Change Photo</div>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold text-muted">EMPLOYEE CODE</label>
                        <input type="text" name="EmployeeCode" id="edit_code" class="form-control bg-light border-0 py-2 rounded-3" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold text-muted">RFID SERIAL</label>
                        <input type="text" name="RFIDCode" id="edit_rfid" class="form-control bg-light border-0 py-2 rounded-3">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold text-muted">FIRST NAME</label>
                        <input type="text" name="FirstName" id="edit_fname" class="form-control bg-light border-0 py-2 rounded-3" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold text-muted">LAST NAME</label>
                        <input type="text" name="LastName" id="edit_lname" class="form-control bg-light border-0 py-2 rounded-3" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold text-muted">DEPARTMENT</label>
                        <select name="Department" id="edit_dept" class="form-select bg-light border-0 py-2 rounded-3">
                            <option value="College Department">College Department</option>
                            <option value="Senior High School Department">Senior High School Department</option>
                            <option value="High School Department">High School Department</option>
                            <option value="Elementary Department">Elementary Department</option>
                            <option value="Maintenance">Maintenance</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold text-muted">POSITION</label>
                        <input type="text" name="Position" id="edit_pos" class="form-control bg-light border-0 py-2 rounded-3">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light px-4 rounded-3 fw-bold" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success px-4 rounded-3 fw-bold text-white">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    $(document).ready(function() {
        $('.edit-btn').on('click', function() {
            const photo = $(this).data('photo');
            $('#edit_id').val($(this).data('id'));
            $('#edit_code').val($(this).data('code'));
            $('#edit_fname').val($(this).data('fname'));
            $('#edit_lname').val($(this).data('lname'));
            $('#edit_dept').val($(this).data('dept'));
            $('#edit_pos').val($(this).data('pos'));
            $('#edit_rfid').val($(this).data('rfid'));
            
            if (photo) {
                $('#edit_preview').attr('src', photo);
            } else {
                const name = encodeURIComponent($(this).data('fname') + ' ' + $(this).data('lname'));
                $('#edit_preview').attr('src', `https://ui-avatars.com/api/?name=${name}&background=f1f5f9&color=64748b&size=128`);
            }
        });
    });

    function previewImage(input, previewId) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $(`#${previewId}`).attr('src', e.target.result);
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    // SweetAlert Notifications
    <?php if ($msg): ?>
    swalSuccess("<?= $msg ?>");
    <?php endif; ?>

    <?php if ($error): ?>
    swalError("<?= $error ?>");
    <?php endif; ?>
</script>
</body>
</html>
