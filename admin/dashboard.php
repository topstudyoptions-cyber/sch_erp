<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

// Check if user is admin
if ($_SESSION['role'] !== 'admin') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Admin Dashboard";

// Get dashboard statistics
$totalUsers = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$totalStudents = $conn->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'];
$totalTeachers = $conn->query("SELECT COUNT(*) as count FROM teachers")->fetch_assoc()['count'];
$recentAdmissions = $conn->query("SELECT COUNT(*) as count FROM students WHERE admission_status = 'pending'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | School ERP</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
    <style>
        /* Dashboard Grid Section */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        /* Modern Card Styling */
        .dashboard-card {
            background: var(--bg-card) !important;
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            box-shadow: 0 10px 30px -10px rgba(120, 150, 120, 0.08);
            overflow: hidden;
            transition: all 0.3s ease;
            position: relative;
        }

        .dashboard-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #22c55e, #84cc16);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .dashboard-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 15px 40px -10px rgba(120, 150, 120, 0.12);
        }

        .dashboard-card:hover::before {
            opacity: 1;
        }

        .dashboard-card-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1.5rem 1.5rem 1rem;
            border-bottom: 1px solid var(--border-color);
            background: linear-gradient(180deg, rgba(34, 197, 94, 0.04) 0%, transparent 100%);
        }

        .dashboard-card-header svg {
            width: 24px;
            height: 24px;
            color: #22c55e !important;
            flex-shrink: 0;
        }

        .dashboard-card-header h2 {
            font-size: 1.125rem;
            font-weight: 800;
            color: var(--text-main);
            margin: 0;
        }

        .dashboard-card-body {
            padding: 1.5rem;
        }

        /* Quick Links Grid */
        .quick-links {
            display: grid;
            gap: 0.875rem;
        }

        .quick-link {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.25rem;
            background: var(--bg-panel) !important;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            text-decoration: none;
            color: var(--text-main);
            font-weight: 600;
            font-size: 0.9375rem;
            transition: all 0.25s ease;
            position: relative;
            overflow: hidden;
        }

        .quick-link::after {
            content: '';
            position: absolute;
            right: 1rem;
            width: 20px;
            height: 20px;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='20' height='20' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m9 18 6-6-6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: center;
            opacity: 0;
            transform: translateX(-10px);
            transition: all 0.25s ease;
        }

        .quick-link:hover {
            background: linear-gradient(135deg, #84cc16, #22c55e) !important;
            color: white !important;
            border-color: transparent;
            transform: translateX(4px);
            padding-right: 3rem;
        }

        .quick-link:hover::after {
            opacity: 1;
            transform: translateX(0);
            filter: brightness(0) invert(1);
        }

        .quick-link svg {
            width: 22px;
            height: 22px;
            flex-shrink: 0;
            color: #22c55e !important;
            transition: color 0.25s ease;
        }

        .quick-link:hover svg {
            color: white !important;
        }

        /* Status Items */
        .status-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .status-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            padding: 1rem 1.25rem;
            background: var(--bg-panel) !important;
            border-radius: var(--radius);
            border-left: 4px solid #22c55e !important;
            transition: all 0.2s ease;
        }

        .status-item:hover {
            background: rgba(34, 197, 94, 0.05) !important;
            transform: translateX(4px);
        }

        .status-item.success {
            border-left-color: #22c55e !important;
        }

        .status-item.info {
            border-left-color: #84cc16 !important;
        }

        .status-icon {
            width: 40px;
            height: 40px;
            border-radius: var(--radius);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            background: rgba(34, 197, 94, 0.1) !important;
            color: #15803d !important;
        }

        .status-item.success .status-icon {
            background: rgba(34, 197, 94, 0.1) !important;
            color: #15803d !important;
        }

        .status-item.info .status-icon {
            background: rgba(132, 204, 22, 0.1) !important;
            color: #4d7c0f !important;
        }

        .status-content {
            flex: 1;
        }

        .status-title {
            font-weight: 700;
            font-size: 0.9375rem;
            color: var(--text-main);
            margin-bottom: 0.25rem;
        }

        .status-meta {
            font-size: 0.8125rem;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 0.375rem;
        }

        .status-meta svg {
            width: 14px;
            height: 14px;
        }

        .status-indicator {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            font-size: 0.8125rem;
            font-weight: 700;
            color: #15803d !important;
        }

        .status-indicator::before {
            content: '';
            width: 8px;
            height: 8px;
            background: #22c55e !important;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        /* Settings Button */
        .btn-settings {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            width: 100%;
            padding: 0.875rem 1.5rem;
            background: linear-gradient(135deg, #22c55e, #84cc16) !important;
            color: white !important;
            border: none;
            border-radius: var(--radius);
            font-weight: 700;
            font-size: 0.9375rem;
            text-decoration: none;
            transition: all 0.25s ease;
            box-shadow: 0 8px 20px -6px rgba(34, 197, 94, 0.35) !important;
            margin-top: 0.5rem;
        }

        .btn-settings:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 25px -6px rgba(34, 197, 94, 0.45) !important;
        }

        .btn-settings svg {
            width: 18px;
            height: 18px;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .dashboard-grid {
                gap: 1.25rem;
            }

            .dashboard-card-header {
                padding: 1.25rem 1.25rem 0.875rem;
            }

            .dashboard-card-body {
                padding: 1.25rem;
            }
        }

        @media (max-width: 768px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .dashboard-card-header h2 {
                font-size: 1rem;
            }

            .quick-link {
                padding: 0.875rem 1rem;
                font-size: 0.875rem;
            }

            .status-item {
                padding: 0.875rem 1rem;
            }

            .status-icon {
                width: 36px;
                height: 36px;
            }
        }

        @media (max-width: 480px) {
            .dashboard-card-header,
            .dashboard-card-body {
                padding: 1rem;
            }

            .quick-link svg {
                width: 20px;
                height: 20px;
            }

            .btn-settings {
                padding: 0.75rem 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <span class="label">Total Users</span>
                        <div class="value"><?php echo $totalUsers; ?></div>
                    </div>
                    <div class="stat-icon primary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <span class="label">Students</span>
                        <div class="value"><?php echo $totalStudents; ?></div>
                    </div>
                    <div class="stat-icon secondary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <span class="label">Teachers</span>
                        <div class="value"><?php echo $totalTeachers; ?></div>
                    </div>
                    <div class="stat-icon success">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <span class="label">Pending Admissions</span>
                        <div class="value"><?php echo $recentAdmissions; ?></div>
                    </div>
                    <div class="stat-icon warning">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </div>
                </div>
            </div>
            
            <div class="dashboard-grid">
                <!-- Quick Management Card -->
                <div class="dashboard-card">
                    <div class="dashboard-card-header">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                        <h2>Quick Management</h2>
                    </div>
                    <div class="dashboard-card-body">
                        <div class="quick-links">
                            <a href="users.php" class="quick-link">
                                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                <span>Manage User Accounts</span>
                            </a>
                            <a href="students.php" class="quick-link">
                                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                                <span>Student Directory</span>
                            </a>
                            <a href="teachers.php" class="quick-link">
                                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                                <span>Faculty Management</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Notifications Panel -->
                <?php include '../includes/notification-panel.php'; ?>

                <!-- System Overview Card -->
                <div class="dashboard-card">
                    <div class="dashboard-card-header">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>
                        <h2>System Overview</h2>
                    </div>
                    <div class="dashboard-card-body">
                        <div class="status-list">
                            <div class="status-item success">
                                <div class="status-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                                </div>
                                <div class="status-content">
                                    <div class="status-title">Server Status</div>
                                    <div class="status-indicator">Operational - Active</div>
                                </div>
                            </div>
                            <div class="status-item info">
                                <div class="status-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                                </div>
                                <div class="status-content">
                                    <div class="status-title">Last Backup</div>
                                    <div class="status-meta">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                        <?php echo date('d M Y, H:i'); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <a href="settings.php" class="btn-settings">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>
                            System Settings
                        </a>
                    </div>
                </div>
            </div>
                </main>
    </div>


</body>
</html>
