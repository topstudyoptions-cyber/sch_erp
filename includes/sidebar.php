<?php
$current_page = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? 'student';

// Fetch sidebar visibility preferences securely
$sidebar_prefs = [];
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    if (isset($_SESSION['sidebar_preferences']) && is_array($_SESSION['sidebar_preferences'])) {
        $sidebar_prefs = $_SESSION['sidebar_preferences'];
    } else {
        // Fetch from database securely
        $stmt = $conn->prepare("SELECT sidebar_preferences FROM users WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $stmt->bind_result($prefs_json);
            $stmt->fetch();
            $stmt->close();
            if (!empty($prefs_json)) {
                $sidebar_prefs = json_decode($prefs_json, true);
                if (is_array($sidebar_prefs)) {
                    $_SESSION['sidebar_preferences'] = $sidebar_prefs;
                } else {
                    $sidebar_prefs = [];
                }
            }
        }
    }
}

// Global script variable so JavaScript can instantly access the preferences
echo "<script>window.ERP_SIDEBAR_PREFERENCES = " . json_encode($sidebar_prefs) . ";</script>";

function getSidebarItemClass($itemId, $sidebar_prefs) {
    $visible = !isset($sidebar_prefs[$itemId]) || $sidebar_prefs[$itemId] === true;
    return $visible ? '' : 'sidebar-item-hidden';
}
?>
<style>
    /* Styling for customized hidden sidebar items */
    .sidebar-item-hidden {
        display: none !important;
    }

    /*
     * Sidebar brand lock:
     * Page-specific styles sometimes redefine generic .brand-name colors.
     * Keep the school title tied to global sidebar variables in every module.
     */
    .app-sidebar .sidebar-header .brand-name {
        color: var(--sidebar-brand-color, var(--text-main)) !important;
        font-size: 1.25rem !important;
        font-weight: 800 !important;
        letter-spacing: -0.025em !important;
        line-height: 1.15 !important;
        text-shadow: none !important;
    }

    .app-sidebar .sidebar-header .brand-logo {
        background: var(--sidebar-brand-logo-bg, #ffffff) !important;
        color: var(--sidebar-brand-logo-color, var(--primary)) !important;
        box-shadow: var(--sidebar-brand-logo-shadow, 0 0 20px rgba(0, 0, 0, 0.05)) !important;
    }

    .sidebar-close-btn {
        display: none;
        border: none;
        background: transparent;
        color: var(--text-main);
        width: 40px;
        height: 40px;
        border-radius: 50%;
        cursor: pointer;
        align-items: center;
        justify-content: center;
        position: absolute;
        top: 1rem;
        right: 1rem;
        transition: transform 0.15s ease;
    }

    @media (max-width: 1024px) {
        .sidebar-close-btn {
            display: flex;
        }
    }

    .sidebar-close-btn:hover {
        transform: scale(1.05);
    }

    body.dark-mode .app-sidebar .sidebar-header .brand-name,
    :root.dark-mode .app-sidebar .sidebar-header .brand-name {
        color: var(--sidebar-brand-color, var(--text-main)) !important;
    }
</style>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<aside class="app-sidebar">
    <div class="sidebar-header" style="position: relative;">
        <button id="sidebarCloseBtn" class="sidebar-close-btn" aria-label="Close Sidebar" type="button">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
        <div class="brand-logo">
            <?php 
            $logo = getSetting($conn, 'school_logo');
            if ($logo): ?>
                <img src="/sch_erp/uploads/system/<?php echo $logo; ?>" alt="Logo" style="width: 52px; height: 52px; object-fit: contain;">
            <?php else: ?>
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m4 6 8-4 8 4v10l-8 4-8-4V6Z"/><path d="m12 10 4 2v4l-4 2-4-2v-4l4-2Z"/><path d="M12 22v-6"/><path d="M12 2v4"/></svg>
            <?php endif; ?>
        </div>
        <div class="brand-name"><?php echo getSetting($conn, 'school_name', 'School ERP'); ?></div>
    </div>
    
    <nav class="sidebar-nav">
        <ul class="nav-menu">
            <?php if ($role === 'admin'): ?>
                <li data-sidebar-id="admin-dashboard" class="<?php echo getSidebarItemClass('admin-dashboard', $sidebar_prefs); ?>">
                    <a href="/sch_erp/admin/dashboard.php" class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li data-sidebar-id="admin-reports" class="<?php echo getSidebarItemClass('admin-reports', $sidebar_prefs); ?>">
                    <a href="/sch_erp/admin/reports.php" class="nav-link <?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
                        <span>Reports & Insights</span>
                    </a>
                </li>
                <li data-sidebar-id="admin-users" class="<?php echo getSidebarItemClass('admin-users', $sidebar_prefs); ?>">
                    <a href="/sch_erp/admin/users.php" class="nav-link <?php echo $current_page == 'users.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span>Users</span>
                    </a>
                </li>
                <li data-sidebar-id="admin-students" class="<?php echo getSidebarItemClass('admin-students', $sidebar_prefs); ?>">
                    <a href="/sch_erp/admin/students.php" class="nav-link <?php echo $current_page == 'students.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                        <span>Students</span>
                    </a>
                </li>
                <li data-sidebar-id="admin-teachers" class="<?php echo getSidebarItemClass('admin-teachers', $sidebar_prefs); ?>">
                    <a href="/sch_erp/admin/teachers.php" class="nav-link <?php echo $current_page == 'teachers.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                        <span>Teachers</span>
                    </a>
                </li>
                <li data-sidebar-id="admin-fee-structures" class="<?php echo getSidebarItemClass('admin-fee-structures', $sidebar_prefs); ?>">
                    <a href="/sch_erp/admin/fees-structures.php" class="nav-link <?php echo $current_page == 'fees-structures.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/><path d="M7 15h0M12 15h0M17 15h0"/></svg>
                        <span>Fee Structures</span>
                    </a>
                </li>
                <li data-sidebar-id="admin-transactions" class="<?php echo getSidebarItemClass('admin-transactions', $sidebar_prefs); ?>">
                    <a href="/sch_erp/registrar/transaction-history.php" class="nav-link <?php echo $current_page == 'transaction-history.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                        <span>Transactions</span>
                    </a>
                </li>
                <li data-sidebar-id="admin-classes" class="<?php echo getSidebarItemClass('admin-classes', $sidebar_prefs); ?>">
                    <a href="/sch_erp/admin/classes.php" class="nav-link <?php echo $current_page == 'classes.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                        <span>Classes</span>
                    </a>
                </li>
                <li data-sidebar-id="admin-attendance" class="<?php echo getSidebarItemClass('admin-attendance', $sidebar_prefs); ?>">
                    <a href="/sch_erp/admin/attendance.php" class="nav-link <?php echo $current_page == 'attendance.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/><path d="M8 14h.01"/><path d="M12 14h.01"/></svg>
                        <span>Student Attendance</span>
                    </a>
                </li>
                <li data-sidebar-id="admin-teacher-attendance" class="<?php echo getSidebarItemClass('admin-teacher-attendance', $sidebar_prefs); ?>">
                    <a href="/sch_erp/admin/teacher-attendance.php" class="nav-link <?php echo $current_page == 'teacher-attendance.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 7V3"/><path d="M5 11V7"/><path d="M19 11V7"/><path d="M2 11h20"/><path d="M4 11v9a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-9"/><path d="M10 16h4"/></svg>
                        <span>Teacher Attendance</span>
                    </a>
                </li>
                <li data-sidebar-id="admin-teacher-payroll" class="<?php echo getSidebarItemClass('admin-teacher-payroll', $sidebar_prefs); ?>">
                    <a href="/sch_erp/admin/teacher-payroll.php" class="nav-link <?php echo $current_page == 'teacher-payroll.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="12" x2="12" y1="9" y2="15"/><line x1="10" x2="14" y1="12" y2="12"/><circle cx="12" cy="12" r="3"/><path d="M16 5v14"/><path d="M8 5v14"/></svg>
                        <span>Teacher Payroll</span>
                    </a>
                </li>
                <li data-sidebar-id="admin-broadcasts" class="<?php echo getSidebarItemClass('admin-broadcasts', $sidebar_prefs); ?>">
                    <a href="/sch_erp/admin/notifications.php" class="nav-link <?php echo $current_page == 'notifications.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        <span>Announcements</span>
                    </a>
                </li>
                <li data-sidebar-id="admin-settings" class="<?php echo getSidebarItemClass('admin-settings', $sidebar_prefs); ?>">
                    <a href="/sch_erp/admin/settings.php" class="nav-link <?php echo $current_page == 'settings.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>
                        <span>Settings</span>
                    </a>
                </li>
            <?php elseif ($role === 'registrar'): ?>
                <li data-sidebar-id="registrar-dashboard" class="<?php echo getSidebarItemClass('registrar-dashboard', $sidebar_prefs); ?>">
                    <a href="/sch_erp/registrar/dashboard.php" class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li data-sidebar-id="registrar-admission" class="<?php echo getSidebarItemClass('registrar-admission', $sidebar_prefs); ?>">
                    <a href="/sch_erp/registrar/admission-form.php" class="nav-link <?php echo $current_page == 'admission-form.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="16" x2="22" y1="11" y2="11"/></svg>
                        <span>New Admission</span>
                    </a>
                </li>
                <li data-sidebar-id="registrar-transfer" class="<?php echo getSidebarItemClass('registrar-transfer', $sidebar_prefs); ?>">
                    <a href="/sch_erp/registrar/transfer.php" class="nav-link <?php echo $current_page == 'transfer.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 16V9"/><path d="M16 12l3-3 3 3"/></svg>
                        <span>Student Transfer</span>
                    </a>
                </li>
                <li data-sidebar-id="registrar-exit-records" class="<?php echo getSidebarItemClass('registrar-exit-records', $sidebar_prefs); ?>">
                    <a href="/sch_erp/registrar/transferred-students.php" class="nav-link <?php echo $current_page == 'transferred-students.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/><path d="M12 11v6"/><path d="m9 14 3 3 3-3"/></svg>
                        <span>Exit Records</span>
                    </a>
                </li>
                <li data-sidebar-id="registrar-students" class="<?php echo getSidebarItemClass('registrar-students', $sidebar_prefs); ?>">
                    <a href="/sch_erp/registrar/students-list.php" class="nav-link <?php echo $current_page == 'students-list.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                        <span>Students List</span>
                    </a>
                </li>
                <li data-sidebar-id="registrar-fees" class="<?php echo getSidebarItemClass('registrar-fees', $sidebar_prefs); ?>">
                    <a href="/sch_erp/registrar/fees-management.php" class="nav-link <?php echo ($current_page == 'fees-management.php' || $current_page == 'assign-fees.php') ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/><path d="M7 15h0M12 15h0M17 15h0"/></svg>
                        <span>Fees Collection</span>
                    </a>
                </li>
                <li data-sidebar-id="registrar-verify-payments" class="<?php echo getSidebarItemClass('registrar-verify-payments', $sidebar_prefs); ?>">
                    <a href="/sch_erp/registrar/verify-payments.php" class="nav-link <?php echo $current_page == 'verify-payments.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                        <span>Verify Payments</span>
                    </a>
                </li>
                <li data-sidebar-id="registrar-transactions" class="<?php echo getSidebarItemClass('registrar-transactions', $sidebar_prefs); ?>">
                    <a href="/sch_erp/registrar/transaction-history.php" class="nav-link <?php echo $current_page == 'transaction-history.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                        <span>Transactions</span>
                    </a>
                </li>
            <?php elseif ($role === 'teacher'): ?>
                <li data-sidebar-id="teacher-dashboard" class="<?php echo getSidebarItemClass('teacher-dashboard', $sidebar_prefs); ?>">
                    <a href="/sch_erp/teacher/dashboard.php" class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li data-sidebar-id="teacher-classes" class="<?php echo getSidebarItemClass('teacher-classes', $sidebar_prefs); ?>">
                    <a href="/sch_erp/teacher/my-classes.php" class="nav-link <?php echo $current_page == 'my-classes.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                        <span>My Classes</span>
                    </a>
                </li>
                <li data-sidebar-id="teacher-marks" class="<?php echo getSidebarItemClass('teacher-marks', $sidebar_prefs); ?>">
                    <a href="/sch_erp/teacher/marks.php" class="nav-link <?php echo $current_page == 'marks.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20V10"/><path d="M18 20V4"/><path d="M6 20v-4"/></svg>
                        <span>Marks</span>
                    </a>
                </li>
            <?php elseif ($role === 'student'): ?>
                <li data-sidebar-id="student-dashboard" class="<?php echo getSidebarItemClass('student-dashboard', $sidebar_prefs); ?>">
                    <a href="/sch_erp/student/dashboard.php" class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li data-sidebar-id="student-academic" class="<?php echo getSidebarItemClass('student-academic', $sidebar_prefs); ?>">
                    <a href="#" data-action="show-student-profile" class="nav-link ajax-student-profile <?php echo $current_page == 'academic.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                        <span>Academic</span>
                    </a>
                </li>
                <li data-sidebar-id="student-exam" class="<?php echo getSidebarItemClass('student-exam', $sidebar_prefs); ?>">
                    <a href="/sch_erp/student/marks.php" class="nav-link <?php echo $current_page == 'marks.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20V10"/><path d="M18 20V4"/><path d="M6 20v-4"/></svg>
                        <span>Exam</span>
                    </a>
                </li>
                <li data-sidebar-id="student-fees" class="<?php echo getSidebarItemClass('student-fees', $sidebar_prefs); ?>">
                    <a href="/sch_erp/student/my-fees.php" class="nav-link <?php echo $current_page == 'my-fees.php' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/><path d="M7 15h0M12 15h0M17 15h0"/></svg>
                        <span>Fees</span>
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
    
    <!-- Logout - Fixed at bottom outside scroll area -->
    <div class="sidebar-footer" style="margin-top: auto; padding-top: 1rem; border-top: 1px solid rgba(255,255,255,0.1); flex-shrink: 0;">
        <a href="/sch_erp/auth/logout.php" class="nav-link">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
            <span>Logout</span>
        </a>
    </div>
</aside>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        // Preserve Sidebar Scroll Position
        const sidebarNav = document.querySelector('.sidebar-nav');
        if (sidebarNav) {
            // Restore position
            const scrollPos = localStorage.getItem('sidebar-scroll');
            if (scrollPos) {
                sidebarNav.scrollTop = scrollPos;
            }

            // Save position on any link click
            sidebarNav.querySelectorAll('.nav-link').forEach(link => {
                link.addEventListener('click', () => {
                    localStorage.setItem('sidebar-scroll', sidebarNav.scrollTop);
                });
            });
        }

        // Sidebar open/close management - Enhanced for all screen sizes
        const sidebar = document.querySelector('.app-sidebar');
        const toggleBtn = document.getElementById('sidebarToggleBtn');
        const overlay = document.getElementById('sidebarOverlay');
        const htmlElement = document.documentElement;
        const appContent = document.querySelector('.app-content');

        // Ensure all elements exist
        if (toggleBtn && sidebar && overlay) {
            // Restore sidebar state from localStorage
            const savedSidebarState = localStorage.getItem('sidebarState');
            const isDesktop = window.innerWidth > 1024;
            
            // Initialize sidebar state based on saved preference or default
            if (savedSidebarState === 'closed' && isDesktop) {
                sidebar.classList.remove('open');
                sidebar.classList.add('closed');
                if (appContent) appContent.classList.add('expanded');
                toggleBtn.setAttribute('aria-expanded', 'false');
            } else if (savedSidebarState === 'open' || !savedSidebarState) {
                if (isDesktop) {
                    sidebar.classList.add('open');
                    sidebar.classList.remove('closed');
                    if (appContent) appContent.classList.remove('expanded');
                    toggleBtn.setAttribute('aria-expanded', 'true');
                }
            }

            // Debounced toggle handler for the sidebar button
            let toggleLock = false;
            let pointerMoved = false;
            let pointerStartX = 0;
            let pointerStartY = 0;
            const TOGGLE_DEBOUNCE_MS = 250;
            const MOVE_THRESHOLD = 12;

            toggleBtn.addEventListener('pointerdown', function(e) {
                pointerMoved = false;
                pointerStartX = e.clientX;
                pointerStartY = e.clientY;
            });

            toggleBtn.addEventListener('pointermove', function(e) {
                if (Math.abs(e.clientX - pointerStartX) > MOVE_THRESHOLD || Math.abs(e.clientY - pointerStartY) > MOVE_THRESHOLD) {
                    pointerMoved = true;
                }
            });

            toggleBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();

                if (pointerMoved) {
                    return;
                }

                if (toggleLock) {
                    return;
                }
                toggleLock = true;
                window.setTimeout(() => toggleLock = false, TOGGLE_DEBOUNCE_MS);

                const isOpen = sidebar.classList.contains('open');
                if (isOpen) {
                    closeSidebar();
                } else {
                    openSidebar();
                }
            });

            const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');
            if (sidebarCloseBtn) {
                sidebarCloseBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    closeSidebar();
                });
            }

            // Helper function to open sidebar
            function openSidebar() {
                sidebar.classList.add('open');
                sidebar.classList.remove('closed');
                
                if (window.innerWidth > 1024) {
                    // Desktop: expand content area
                    if (appContent) appContent.classList.remove('expanded');
                } else {
                    // Mobile/tablet: show overlay and lock scroll
                    overlay.classList.add('active');
                    document.body.style.overflow = 'hidden';
                    htmlElement.style.overflow = 'hidden';
                }
                localStorage.setItem('sidebarState', 'open');
                
                toggleBtn.setAttribute('aria-expanded', 'true');
            }

            // Helper function to close sidebar
            function closeSidebar() {
                sidebar.classList.remove('open');
                
                if (window.innerWidth > 1024) {
                    // Desktop: collapse sidebar and expand content
                    sidebar.classList.add('closed');
                    if (appContent) appContent.classList.add('expanded');
                } else {
                    // Mobile/tablet: hide overlay and unlock scroll
                    overlay.classList.remove('active');
                    document.body.style.overflow = '';
                    htmlElement.style.overflow = '';
                }
                localStorage.setItem('sidebarState', 'closed');
                
                toggleBtn.setAttribute('aria-expanded', 'false');
            }

            // Close when clicking overlay (mobile/tablet only)
            overlay.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                closeSidebar();
            });

            // Prevent touchmove from activating the overlay or sidebar when it is visible
            overlay.addEventListener('touchmove', function(e) {
                if (overlay.classList.contains('active')) {
                    e.preventDefault();
                }
            }, { passive: false });

            sidebar.addEventListener('touchmove', function(e) {
                if (sidebar.classList.contains('open') && window.innerWidth <= 1024) {
                    e.stopPropagation();
                }
            }, { passive: false });

            // Close when clicking sidebar links (mobile/tablet only)
            sidebar.querySelectorAll('.nav-link').forEach(link => {
                link.addEventListener('click', function() {
                    if (window.innerWidth <= 1024) {
                        // Small delay to allow navigation
                        setTimeout(() => closeSidebar(), 100);
                    }
                });
            });

            // Close when clicking outside of sidebar & toggle button (mobile/tablet only)
            document.addEventListener('click', function(e) {
                if (sidebar.classList.contains('open') && window.innerWidth <= 1024) {
                    const isClickInside = sidebar.contains(e.target) || toggleBtn.contains(e.target);
                    if (!isClickInside) {
                        closeSidebar();
                    }
                }
            });

            // Close on Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && sidebar.classList.contains('open')) {
                    closeSidebar();
                    toggleBtn.focus();
                }
            });

            // Handle window resize - adjust sidebar behavior
            window.addEventListener('resize', function() {
                const isNowDesktop = window.innerWidth > 1024;
                const currentState = localStorage.getItem('sidebarState') || 'open';
                
                if (isNowDesktop) {
                    // Switched to desktop: apply saved state
                    overlay.classList.remove('active');
                    document.body.style.overflow = '';
                    htmlElement.style.overflow = '';
                    
                    if (currentState === 'closed') {
                        sidebar.classList.remove('open');
                        sidebar.classList.add('closed');
                        if (appContent) appContent.classList.add('expanded');
                        toggleBtn.setAttribute('aria-expanded', 'false');
                    } else {
                        sidebar.classList.add('open');
                        sidebar.classList.remove('closed');
                        if (appContent) appContent.classList.remove('expanded');
                        toggleBtn.setAttribute('aria-expanded', 'true');
                    }
                } else {
                    // Switched to mobile/tablet: preserve current visible state
                    const currentState = localStorage.getItem('sidebarState') || 'closed';
                    if (currentState === 'open') {
                        sidebar.classList.add('open');
                        sidebar.classList.remove('closed');
                        overlay.classList.add('active');
                        document.body.style.overflow = 'hidden';
                        htmlElement.style.overflow = 'hidden';
                        toggleBtn.setAttribute('aria-expanded', 'true');
                    } else {
                        sidebar.classList.remove('open');
                        sidebar.classList.add('closed');
                        overlay.classList.remove('active');
                        document.body.style.overflow = '';
                        htmlElement.style.overflow = '';
                        toggleBtn.setAttribute('aria-expanded', 'false');
                    }
                }
            });

            // Set initial aria attribute
            toggleBtn.setAttribute('aria-expanded', sidebar.classList.contains('open') ? 'true' : 'false');
        } else {
            console.warn('Sidebar toggle elements not found');
        }

        // Shared student sidebar action handler for AJAX page loading
        function setActiveSidebarLink(link) {
            const sidebarLinks = document.querySelectorAll('.sidebar-nav .nav-link');
            sidebarLinks.forEach(nav => nav.classList.remove('active'));

            let activeLink = link.closest('.nav-link');
            if (!activeLink && link.dataset && link.dataset.action === 'show-student-profile') {
                activeLink = document.querySelector('.sidebar-nav li[data-sidebar-id="student-academic"] .nav-link');
            }

            if (activeLink) {
                activeLink.classList.add('active');
            }
        }

        function createStudentContentArea() {
            const appContent = document.querySelector('.app-content');
            if (!appContent) return null;

            let wrapper = document.getElementById('studentDynamicContent');
            if (!wrapper) {
                wrapper = document.createElement('div');
                wrapper.id = 'studentDynamicContent';
                wrapper.className = 'student-dynamic-content';
                wrapper.style.minHeight = '48vh';
                wrapper.style.width = '100%';
                wrapper.style.marginTop = '1.5rem';
            }

            const topbar = appContent.querySelector('.app-topbar');
            let next = topbar ? topbar.nextElementSibling : appContent.firstElementChild;
            while (next) {
                const current = next;
                next = next.nextElementSibling;
                if (current.id !== 'studentDynamicContent') {
                    appContent.removeChild(current);
                }
            }

            if (topbar && wrapper.parentNode !== appContent) {
                appContent.appendChild(wrapper);
            } else if (!topbar && wrapper.parentNode !== appContent) {
                appContent.appendChild(wrapper);
            }

            return wrapper;
        }

        function clearStudentContent(container) {
            if (!container) return;
            container.innerHTML = '';
        }

        function renderStudentAcademicContent(container, data) {
            if (!container) return;
            const student = data.student || {};
            const attendance = data.attendance || {};
            const fees = data.fees || {};
            const marks = data.marks || {};
            const attendancePercent = Number(attendance.percentage || 0);
            const feesTotal = Number(fees.total || 0);
            const feesPaid = Number(fees.paid || 0);
            const feesBalance = Number(fees.balance || 0);
            const feeStatus = feesBalance <= 0 ? 'Paid' : (feesPaid > 0 ? 'Partial' : 'Pending');
            const feeStatusClass = feesBalance <= 0 ? 'paid' : (feesPaid > 0 ? 'partial' : 'pending');
            const classSection = `${escapeHtml(student.class_name || 'N/A')} / ${escapeHtml(student.section || 'N/A')}`;

            container.innerHTML = `
                <style>
                    .student-academic-wrap{width:100%;max-width:1180px;margin:0 auto;padding:1rem}
                    .student-academic-hero,.student-academic-card,.student-summary-tile{background:var(--bg-card,rgba(255,255,255,.86));border:1px solid rgba(148,163,184,.22);box-shadow:0 18px 45px -28px rgba(15,23,42,.35);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px)}
                    .student-academic-hero{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:1.35rem;margin-bottom:1rem;border-radius:24px}
                    .student-academic-title{display:flex;align-items:center;gap:.75rem;margin:0;color:var(--text-main);font-size:clamp(1.45rem,3vw,2rem);font-weight:850;line-height:1.15}
                    .student-academic-icon,.student-card-icon{width:42px;height:42px;border-radius:14px;display:inline-flex;align-items:center;justify-content:center;color:#fff;background:linear-gradient(135deg,var(--primary,#22c55e),var(--secondary,#84cc16));flex-shrink:0}
                    .student-academic-subtitle{margin:.45rem 0 0 3.4rem;color:var(--text-muted);font-weight:600;line-height:1.5}
                    .student-summary-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1rem;margin-bottom:1rem}
                    .student-summary-tile{border-radius:18px;padding:1rem;min-width:0}
                    .student-summary-label,.student-detail-label,.student-metric-label{display:block;color:var(--text-muted);font-size:.73rem;font-weight:850;letter-spacing:.05em;text-transform:uppercase}
                    .student-summary-value{margin-top:.45rem;color:var(--text-main);font-size:1.2rem;font-weight:900;line-height:1.25;overflow-wrap:anywhere}
                    .student-summary-note{margin-top:.35rem;color:var(--text-muted);font-size:.82rem;font-weight:650}
                    .student-card-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem}
                    .student-academic-card{border-radius:24px;overflow:hidden}
                    .student-card-head{display:flex;align-items:center;gap:.85rem;padding:1rem 1.15rem;border-bottom:1px solid rgba(148,163,184,.2);background:linear-gradient(180deg,rgba(34,197,94,.08),transparent)}
                    .student-card-icon{width:38px;height:38px;border-radius:12px}
                    .student-card-title{margin:0;color:var(--text-main);font-size:1rem;font-weight:850}
                    .student-card-caption{margin:.15rem 0 0;color:var(--text-muted);font-size:.82rem;font-weight:600}
                    .student-card-body{padding:1.15rem}
                    .student-detail-list{display:grid;gap:.75rem}
                    .student-detail-row{display:grid;grid-template-columns:minmax(118px,.44fr) minmax(0,1fr);gap:1rem;align-items:center;min-height:46px;padding:.75rem .85rem;border:1px solid rgba(148,163,184,.16);border-radius:14px;background:rgba(255,255,255,.58)}
                    .student-detail-value{min-width:0;color:var(--text-main);font-size:.98rem;font-weight:750;line-height:1.35;overflow-wrap:anywhere;text-align:right}
                    .student-metric-stack{display:grid;gap:1rem}
                    .student-metric-panel{border:1px solid rgba(148,163,184,.16);border-radius:18px;background:rgba(255,255,255,.58);padding:1rem}
                    .student-metric-head{display:flex;align-items:flex-start;justify-content:space-between;gap:1rem}
                    .student-metric-value{color:var(--text-main);font-size:1.55rem;font-weight:900;line-height:1;text-align:right}
                    .student-metric-value.success{color:var(--success,#22c55e)}.student-metric-value.info{color:var(--info,#0ea5e9)}.student-metric-value.danger{color:var(--danger,#ef4444)}
                    .student-metric-note{margin-top:.35rem;color:var(--text-muted);font-size:.86rem;font-weight:650}
                    .student-progress-track{width:100%;height:10px;margin-top:.85rem;overflow:hidden;border-radius:999px;background:rgba(148,163,184,.22)}
                    .student-progress-fill{width:${Math.max(0, Math.min(100, attendancePercent))}%;height:100%;border-radius:inherit;background:linear-gradient(90deg,var(--primary,#22c55e),var(--secondary,#84cc16))}
                    .student-status-chip{display:inline-flex;align-items:center;justify-content:center;min-height:30px;padding:.35rem .75rem;border-radius:999px;font-size:.8rem;font-weight:850;background:var(--bg-success-light,#dcfce7);color:var(--text-success-dark,#166534)}
                    .student-status-chip.partial{background:var(--bg-warning-light,#fef9c3);color:var(--text-warning-dark,#854d0e)}.student-status-chip.pending{background:var(--bg-danger-light,#fee2e2);color:var(--text-danger-dark,#991b1b)}
                    body.dark-mode .student-academic-hero,body.dark-mode .student-academic-card,body.dark-mode .student-summary-tile{background:var(--bg-card,rgba(15,23,42,.95));border-color:rgba(148,163,184,.18)}
                    body.dark-mode .student-detail-row,body.dark-mode .student-metric-panel{background:rgba(15,23,42,.48);border-color:rgba(148,163,184,.18)}
                    @media(max-width:1100px){.student-summary-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
                    @media(max-width:820px){.student-card-grid{grid-template-columns:1fr}}
                    @media(max-width:640px){.student-academic-wrap{padding:.75rem}.student-academic-hero{align-items:flex-start;flex-direction:column;padding:1rem}.student-academic-subtitle{margin-left:0}.student-summary-grid{grid-template-columns:1fr}.student-detail-row{grid-template-columns:1fr;gap:.3rem;align-items:flex-start}.student-detail-value,.student-metric-value{text-align:left}.student-metric-head{flex-direction:column;gap:.5rem}}
                </style>
                <div class="student-academic-wrap animate-up">
                    <div class="student-academic-hero">
                        <div>
                            <h2 class="student-academic-title"><span class="student-academic-icon"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg></span>Academic Profile</h2>
                            <p class="student-academic-subtitle">Viewing your personal, academic, attendance and fee summary without leaving the page.</p>
                        </div>
                    </div>
                    <div class="student-summary-grid">
                        <div class="student-summary-tile"><span class="student-summary-label">Student</span><div class="student-summary-value">${escapeHtml(student.name || 'N/A')}</div><div class="student-summary-note">Enrollment: ${escapeHtml(student.enrollment_number || 'N/A')}</div></div>
                        <div class="student-summary-tile"><span class="student-summary-label">Class / Section</span><div class="student-summary-value">${classSection}</div><div class="student-summary-note">GR: ${escapeHtml(student.gr_number || 'N/A')}</div></div>
                        <div class="student-summary-tile"><span class="student-summary-label">Attendance</span><div class="student-summary-value" style="color:var(--primary);">${attendancePercent}%</div><div class="student-summary-note">${attendance.attended || 0} of ${attendance.total || 0} days</div></div>
                        <div class="student-summary-tile"><span class="student-summary-label">Fees</span><div class="student-summary-value">${formatCurrency(feesBalance)}</div><div class="student-summary-note"><span class="student-status-chip ${feeStatusClass}">${feeStatus}</span></div></div>
                    </div>
                    <div class="student-card-grid">
                        <section class="student-academic-card">
                            <div class="student-card-head"><span class="student-card-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></span><div><h3 class="student-card-title">Personal Details</h3><p class="student-card-caption">Identity and contact information</p></div></div>
                            <div class="student-card-body"><div class="student-detail-list">
                                <div class="student-detail-row"><span class="student-detail-label">Full Name</span><span class="student-detail-value">${escapeHtml(student.name || 'N/A')}</span></div>
                                <div class="student-detail-row"><span class="student-detail-label">Gender</span><span class="student-detail-value">${escapeHtml(student.gender || 'N/A')}</span></div>
                                <div class="student-detail-row"><span class="student-detail-label">Date of Birth</span><span class="student-detail-value">${student.dob ? new Date(student.dob).toLocaleDateString() : 'N/A'}</span></div>
                                <div class="student-detail-row"><span class="student-detail-label">Email</span><span class="student-detail-value">${escapeHtml(student.email || 'N/A')}</span></div>
                                <div class="student-detail-row"><span class="student-detail-label">Phone</span><span class="student-detail-value">${escapeHtml(student.phone || 'N/A')}</span></div>
                                <div class="student-detail-row"><span class="student-detail-label">Address</span><span class="student-detail-value">${escapeHtml(student.address || 'N/A')}</span></div>
                            </div></div>
                        </section>
                        <section class="student-academic-card">
                            <div class="student-card-head"><span class="student-card-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg></span><div><h3 class="student-card-title">Academic Details</h3><p class="student-card-caption">Enrollment and class placement</p></div></div>
                            <div class="student-card-body"><div class="student-detail-list">
                                <div class="student-detail-row"><span class="student-detail-label">GR Number</span><span class="student-detail-value">${escapeHtml(student.gr_number || 'N/A')}</span></div>
                                <div class="student-detail-row"><span class="student-detail-label">Enrollment</span><span class="student-detail-value">${escapeHtml(student.enrollment_number || 'N/A')}</span></div>
                                <div class="student-detail-row"><span class="student-detail-label">Class / Section</span><span class="student-detail-value">${classSection}</span></div>
                                <div class="student-detail-row"><span class="student-detail-label">Roll Number</span><span class="student-detail-value">${escapeHtml(student.roll_number || 'N/A')}</span></div>
                            </div></div>
                        </section>
                        <section class="student-academic-card">
                            <div class="student-card-head"><span class="student-card-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg></span><div><h3 class="student-card-title">Attendance & Results</h3><p class="student-card-caption">Current attendance and academic average</p></div></div>
                            <div class="student-card-body"><div class="student-metric-stack">
                                <div class="student-metric-panel"><div class="student-metric-head"><div><span class="student-metric-label">Attendance</span><div class="student-metric-note">${attendance.attended || 0} of ${attendance.total || 0} days</div></div><div class="student-metric-value success">${attendancePercent}%</div></div><div class="student-progress-track"><div class="student-progress-fill"></div></div></div>
                                <div class="student-metric-panel"><div class="student-metric-head"><div><span class="student-metric-label">Average Grade (CGPA)</span><div class="student-metric-note">Calculated from assigned marks</div></div><div class="student-metric-value info">${escapeHtml(marks.avg_marks ?? 'N/A')}</div></div></div>
                            </div></div>
                        </section>
                        <section class="student-academic-card">
                            <div class="student-card-head"><span class="student-card-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg></span><div><h3 class="student-card-title">Financial Summary</h3><p class="student-card-caption">Fee totals and outstanding balance</p></div></div>
                            <div class="student-card-body"><div class="student-metric-stack">
                                <div class="student-metric-panel"><div class="student-metric-head"><span class="student-metric-label">Total Fees Payable</span><div class="student-metric-value">${formatCurrency(feesTotal)}</div></div></div>
                                <div class="student-metric-panel"><div class="student-metric-head"><span class="student-metric-label">Amount Paid</span><div class="student-metric-value success">${formatCurrency(feesPaid)}</div></div></div>
                                <div class="student-metric-panel"><div class="student-metric-head"><div><span class="student-metric-label">Outstanding Balance</span><div class="student-metric-note"><span class="student-status-chip ${feeStatusClass}">${feeStatus}</span></div></div><div class="student-metric-value danger">${formatCurrency(feesBalance)}</div></div></div>
                            </div></div>
                        </section>
                    </div>
                </div>
            `;
        }

        function loadStudentAcademicSection() {
            const container = createStudentContentArea();
            if (!container) {
                window.location.href = '/sch_erp/student/academic.php';
                return;
            }

            clearStudentContent(container);
            container.innerHTML = `<div class="loader" style="padding:3rem 0;text-align:center;"><div class="spinner"></div></div>`;

            fetch('/sch_erp/student/api-academic-data.php', {
                method: 'GET',
                headers: {
                    'Accept': 'application/json'
                }
            })
            .then(resp => {
                if (!resp.ok) {
                    throw new Error('Server returned ' + resp.status);
                }
                return resp.json();
            })
            .then(data => {
                if (!data || data.status !== 'success') {
                    if (data && data.message && data.message.toLowerCase().includes('unauthorized')) {
                        window.location.href = '/sch_erp/index.php';
                        return;
                    }
                    container.innerHTML = `<div class="error-message" style="padding:1.5rem;">${escapeHtml(data.message || 'Unable to load academic details.')}</div>`;
                    return;
                }

                renderStudentAcademicContent(container, data);
            })
            .catch(err => {
                container.innerHTML = `<div class="error-message" style="padding:1.5rem;">Network error while loading academic details.</div>`;
                console.error('AJAX load student academic failed:', err);
            });
        }

        const studentProfileLinks = document.querySelectorAll('[data-action="show-student-profile"]');
        if (studentProfileLinks.length > 0) {
            studentProfileLinks.forEach(el => {
                el.addEventListener('click', function(e) {
                    e.preventDefault();
                    if (window.innerWidth <= 1024 && typeof closeSidebar === 'function') {
                        closeSidebar();
                    }
                    setActiveSidebarLink(this);
                    loadStudentAcademicSection();
                });
            });
        }

        function escapeHtml(unsafe) {
            if (unsafe === null || unsafe === undefined) return '';
            return String(unsafe).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
        }

        function formatCurrency(amount) {
            amount = amount || 0;
            return '₹' + parseFloat(amount).toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2});
        }
    });
</script>
