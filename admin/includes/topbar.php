<div class="top-navbar no-print">
    <button id="sidebarToggle" class="btn-toggle">
        <i class="bi bi-list"></i>
    </button>
    <div class="d-flex align-items-center gap-3">
        <button id="theme-toggle" class="btn btn-light rounded-circle p-2 d-flex align-items-center justify-content-center shadow-sm" style="width: 40px; height: 40px;">
            <i class="bi bi-moon-stars-fill text-primary"></i>
        </button>
        <span class="text-muted small fw-bold d-none d-md-inline"><?= date('F d, Y') ?></span>
        <div class="vr d-none d-md-block mx-2"></div>
        <div class="dropdown ms-1">
            <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                <div class="bg-primary text-white rounded-circle me-2 d-flex align-items-center justify-content-center" style="width: 35px; height: 35px; font-weight: 700; font-size: 0.8rem;">
                    <?php 
                        $fullName = $_SESSION['admin_name'] ?? 'Admin';
                        $words = explode(" ", $fullName);
                        $initials = "";
                        if (count($words) >= 2) {
                            $initials = strtoupper(substr($words[0], 0, 1) . substr($words[count($words)-1], 0, 1));
                        } else {
                            $initials = strtoupper(substr($fullName, 0, 2));
                        }
                        echo htmlspecialchars($initials);
                    ?>
                </div>
                <span class="fw-bold d-none d-sm-inline text-dark"><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Administrator') ?></span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-3 rounded-4">
                <li><a class="dropdown-item py-2" href="settings.php"><i class="bi bi-gear me-2 text-primary"></i>Settings</a></li>
                <li><hr class="dropdown-divider opacity-50"></li>
                <li><a class="dropdown-item py-2 text-danger" href="../logout.php"><i class="bi bi-box-arrow-left me-2"></i>Logout</a></li>
            </ul>
        </div>
    </div>
</div>
