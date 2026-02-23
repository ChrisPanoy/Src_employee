<?php
// sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);

function isActive($page, $current) {
    return ($page == $current) ? 'active' : '';
}

// Fetch pending scans for the badge
$pendingScans = 0;
try {
    // Assuming $pdo is available from the parent file
    $pendingStmt = $pdo->query("SELECT COUNT(*) FROM Notifications WHERE IsRead = 0");
    $pendingScans = $pendingStmt->fetchColumn();
} catch (Exception $e) {}
?>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside id="sidebar">
    <head>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.0/font/bootstrap-icons.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; /* Modern, clean font */
        }
        .sidebar-brand {
            display: flex;
            align-items: center;
            padding: 10px 15px;
            background-color: #252b61; /* Light background for the brand area */
            border-bottom: 1px solid #e9ecef; /* Subtle bottom border */
        }
        .sidebar-brand i {
            margin-right: 10px;
            font-size: 1.5em; /* Larger icon */
            color: #007bff; /* Bootstrap primary blue */
        }
        .sidebar-logo {
            width: 40px;
            height: 40px;
            margin-right: 10px;
            object-fit: contain;
        }
        .sidebar-brand span {
            font-size: 1.2em; /* Slightly larger text */
            font-weight: bold; /* Make the text bold */
            color: #edf1f5ff; /* Darker text color */
        }
        .btn-close-sidebar {
            background: none;
            border: none;
            margin-left: auto; /* Pushes the button to the right */
            font-size: 1.5em; /* Larger close icon */
            color: #6c757d; /* Muted color for the close icon */
            cursor: pointer;
            padding: 5px;
        }
        .btn-close-sidebar:hover {
            color: #dc3545; /* Red color on hover for close button */
        }
    </style>
</head>
<body>
    <div class="sidebar-brand">
        <img src="includes/image/src.jpg" alt="Logo" class="sidebar-logo">
        <span>SRC ATTENDANCE</span>
        <button class="btn-close-sidebar" id="closeSidebar"><i class="bi bi-x"></i></button>
    </div>
</body>

    
    
    <div class="nav-item">
        <a href="dashboard.php" class="nav-link <?= isActive('dashboard.php', $current_page) ?>">
            <i class="bi bi-grid-1x2"></i>
            <span>Dashboard</span>
        </a>
    </div>

    <div class="nav-item">
        <a href="audit_logs.php" class="nav-link <?= isActive('audit_logs.php', $current_page) ?>">
            <i class="bi bi-journal-text"></i>
            <span>Audit Logs</span>
        </a>
    </div>

    <div class="nav-item">
        <a href="employees.php" class="nav-link <?= isActive('employees.php', $current_page) ?>">
            <i class="bi bi-people"></i>
            <span>Employees</span>
        </a>
    </div>

    <div class="nav-item">
        <a href="status.php" class="nav-link <?= isActive('status.php', $current_page) ?>">
            <i class="bi bi-sliders"></i>
            <span>Status Control</span>
        </a>
    </div>

    <div class="nav-item">
        <a href="reviews.php" class="nav-link <?= isActive('reviews.php', $current_page) ?>">
            <i class="bi bi-bell"></i>
            <span>Review Scans</span>
            <?php if ($pendingScans > 0): ?>
                <span class="badge bg-danger ms-auto rounded-pill"><?= $pendingScans ?></span>
            <?php endif; ?>
        </a>
    </div>

    <div class="nav-item">
        <a href="reports.php" class="nav-link <?= isActive('reports.php', $current_page) ?>">
            <i class="bi bi-file-earmark-bar-graph"></i>
            <span>Reports</span>
        </a>
    </div>

    <div class="nav-item">
        <a href="attendance_report.php" class="nav-link <?= isActive('attendance_report.php', $current_page) ?>">
            <i class="bi bi-calendar-check"></i>
            <span>Attendance Report</span>
        </a>
    </div>

    <div class="nav-item">
        <a href="settings.php" class="nav-link <?= isActive('settings.php', $current_page) ?>">
            <i class="bi bi-gear"></i>
            <span>Settings</span>
        </a>
    </div>

    <div class="mt-auto py-4">
        <hr class="mx-3 opacity-25">
        <div class="nav-item">
            <a href="../index.php" target="_blank" class="nav-link">
                <i class="bi bi-display"></i>
                <span>Live Board</span>
            </a>
        </div>
    </div>
</aside>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../js/swal-helpers.js"></script>
<script src="../js/theme.js"></script>
<script>
    // Initialize theme immediately to prevent flash
    (function() {
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-theme', savedTheme);
    })();
</script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const sidebar = document.getElementById('sidebar');
        const content = document.getElementById('content');
        const toggle = document.getElementById('sidebarToggle');
        const overlay = document.getElementById('sidebarOverlay');
        const closeBtn = document.getElementById('closeSidebar');

        function toggleSidebar() {
            if (window.innerWidth < 992) {
                if (sidebar) sidebar.classList.toggle('show');
                if (overlay) overlay.classList.toggle('show');
            }
        }

        if (toggle) toggle.addEventListener('click', toggleSidebar);
        if (overlay) overlay.addEventListener('click', toggleSidebar);
        if (closeBtn) closeBtn.addEventListener('click', toggleSidebar);

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 992) {
                if (sidebar) sidebar.classList.remove('show');
                if (overlay) overlay.classList.remove('show');
            }
        });

        // Handle desktop collapse if needed
        if (window.innerWidth >= 992 && localStorage.getItem('sidebarCollapsed') === 'true') {
            if (sidebar) sidebar.classList.add('collapsed');
            if (content) content.classList.add('expanded');
        }
    });
</script>
