<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

// Check if user is registrar
if ($_SESSION['role'] !== 'registrar') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Registrar Dashboard";

// Get total admissions
$totalAdmissions = $conn->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'];
$pendingAdmissions = $conn->query("SELECT COUNT(*) as count FROM students WHERE admission_status = 'pending'")->fetch_assoc()['count'];
$approvedAdmissions = $conn->query("SELECT COUNT(*) as count FROM students WHERE admission_status = 'approved'")->fetch_assoc()['count'];
$completedAdmissions = $conn->query("SELECT COUNT(*) as count FROM students WHERE admission_status = 'completed'")->fetch_assoc()['count'];
$completedAdmissions = (int) $completedAdmissions;

// Get pending payments count (awaiting verification)
$pendingPayments = $conn->query("SELECT COUNT(*) as count FROM payments WHERE status = 'under_review'")->fetch_assoc()['count'];
$pendingPayments = (int) $pendingPayments;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | School ERP</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
    <style>
        /* Pastel Green & Glassmorphism Theme Overrides */
        :root {
            --primary: #22c55e;
            --primary-hover: #16a34a;
            --secondary: #84cc16;
            --accent: #facc15;
            --success: #22c55e;
            --warning: #eab308;
            --danger: #ef4444;
            --info: #0ea5e9;
            --bg-body: #f0fdf4;
            --bg-card: rgba(255, 255, 255, 0.45);
            --border-color: rgba(255, 255, 255, 0.5);
            --text-main: #0f172a;
            --text-muted: #475569;
            --radius-sm: 8px;
            --radius: 16px;
            --radius-lg: 24px;
        }

        body {
            background: radial-gradient(circle at 5% 5%, rgba(220, 252, 231, 0.9) 0%, rgba(240, 253, 244, 0.95) 40%, rgba(236, 254, 255, 0.7) 70%, rgba(247, 254, 231, 0.85) 100%) !important;
            background-attachment: fixed !important;
            color: var(--text-main) !important;
        }

        /* Glassmorphism Overrides for All Primary Elements */
        .card,
        .dashboard-card,
        .stat-card {
            background: rgba(255, 255, 255, 0.45) !important;
            backdrop-filter: blur(20px) !important;
            -webkit-backdrop-filter: blur(20px) !important;
            border: 1px solid rgba(255, 255, 255, 0.55) !important;
            box-shadow: 0 10px 30px -10px rgba(120, 150, 120, 0.08), 
                        0 1px 1px 0 rgba(255, 255, 255, 0.3) inset !important;
            border-radius: 24px !important;
        }

        .registrar-container { padding: 1.2rem; }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .stat-card {
            padding: 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: var(--transition);
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 40px -10px rgba(120, 150, 120, 0.12) !important;
        }
        
        .stat-info .label {
            font-size: 0.875rem;
            color: var(--text-muted);
            margin-bottom: 0.25rem;
            font-weight: 600;
        }
        
        .stat-info .value {
            font-size: 1.75rem;
            font-weight: 800;
            color: var(--text-main);
        }
        
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: var(--radius);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .stat-icon.primary { background: rgba(34, 197, 94, 0.1); color: #15803d; }
        .stat-icon.warning { background: rgba(250, 204, 21, 0.1); color: #a16207; }
        .stat-icon.success { background: rgba(34, 197, 94, 0.1); color: #15803d; }
        .stat-icon.secondary { background: rgba(132, 204, 22, 0.1); color: #4d7c0f; }
        
        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }
        
        .card {
            padding: 1.5rem;
        }
        
        .card-title {
            display: flex;
            align-items: center;
            font-weight: 800;
            gap: 0.75rem;
            font-size: 1.125rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--text-main);
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.25rem;
            border-radius: var(--radius);
            font-weight: 500;
            text-decoration: none;
            transition: var(--transition);
            border: none;
            cursor: pointer;
            font-size: 0.9375rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(99, 102, 241, 0.3);
        }
        
        .btn-outline {
            background: var(--bg-body);
            color: var(--text-main);
            border: 1px solid var(--border-color);
        }
        
        .btn-outline:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        /* Responsive */
        @media (max-width: 1200px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }
        
        @media (max-width: 768px) {
            .registrar-container { padding: 0.75rem; }
            .stats-grid { 
                grid-template-columns: repeat(2, 1fr); 
                gap: 0.75rem;
            }
            .stat-card { padding: 1rem; }
            .stat-info .value { font-size: 1.5rem; }
            .stat-icon { width: 40px; height: 40px; }
            .grid-2 { grid-template-columns: 1fr; }
            .card { padding: 1.25rem; }
        }
        
        @media (max-width: 480px) {
            .stats-grid { grid-template-columns: 1fr; }
            .stat-card {
                flex-direction: row;
                align-items: center;
            }
            .btn { width: 100%; }
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <div class="registrar-container">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <span class="label">Total Admissions</span>
                        <div class="value"><?php echo $totalAdmissions; ?></div>
                    </div>
                    <div class="stat-icon primary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="16" x2="22" y1="11" y2="11"/></svg>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <span class="label">Pending Review</span>
                        <div class="value"><?php echo $pendingAdmissions; ?></div>
                    </div>
                    <div class="stat-icon warning">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <span class="label">Approved</span>
                        <div class="value"><?php echo $approvedAdmissions; ?></div>
                    </div>
                    <div class="stat-icon success">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </div>
                </div>
                
                <div class="stat-card" style="cursor: pointer;" onclick="location.href='verify-payments.php'">
                    <div class="stat-info">
                        <span class="label">Pending Payments</span>
                        <div class="value" style="color: var(--danger);"><?php echo $pendingPayments; ?></div>
                    </div>
                    <div class="stat-icon warning">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/><path d="M7 15h0M12 15h0M17 15h0"/></svg>
                    </div>
                </div>
            </div>
            
            <div class="grid grid-2">
                <div class="card animate-up">
                    <h2 class="card-title">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        Registration Hub
                    </h2>
                    <p style="color: var(--text-muted); margin-bottom: 2rem;">Manage student onboarding and documentation from a single workspace.</p>
                    <div style="display: grid; gap: 1rem;">
                        <a href="admission-form.php" class="btn btn-primary" style="padding: 1.25rem; gap: 0.75rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="16" x2="22" y1="11" y2="11"/></svg>
                            <span>Start New Admission</span>
                        </a>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                            <a href="students-list.php" class="btn btn-outline" style="gap: 0.5rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                                View Directory
                            </a>
                            <a href="search-students.php" class="btn btn-outline" style="gap: 0.5rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                                Find Student
                            </a>
                        </div>
                        <a href="verify-payments.php" class="btn btn-outline" style="width: 100%; gap: 0.75rem; border-color: var(--warning); color: var(--warning);">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                            <span>Verify Pending Payments (<?php echo $pendingPayments; ?>)</span>
                        </a>
                    </div>
                </div>

                <div class="card animate-up" style="animation-delay: 0.1s;">
                    <h2 class="card-title">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--secondary);"><path d="M21.21 15.89A10 10 0 1 1 8 2.83"/><path d="M22 12A10 10 0 0 0 12 2v10z"/></svg>
                        Admission Progress
                    </h2>
                    <div style="margin-top: 1.5rem;">
                        <?php 
                        $total = $totalAdmissions ?: 1;
                        $pending_pct = ($pendingAdmissions / $total) * 100;
                        $approved_pct = ($approvedAdmissions / $total) * 100;
                        $completed_pct = ($completedAdmissions / $total) * 100;
                        ?>
                        <div style="margin-bottom: 1.5rem;">
                            <div style="display: flex; justify-content: space-between; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.5rem;">
                                <span>Completed</span>
                                <span><?php echo round($completed_pct); ?>%</span>
                            </div>
                            <div style="height: 8px; background: var(--bg-body); border-radius: 4px; overflow: hidden;">
                                <div style="height: 100%; width: <?php echo $completed_pct; ?>%; background: var(--success);"></div>
                            </div>
                        </div>
                        <div style="margin-bottom: 1.5rem;">
                            <div style="display: flex; justify-content: space-between; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.5rem;">
                                <span>Approved</span>
                                <span><?php echo round($approved_pct); ?>%</span>
                            </div>
                            <div style="height: 8px; background: var(--bg-body); border-radius: 4px; overflow: hidden;">
                                <div style="height: 100%; width: <?php echo $approved_pct; ?>%; background: var(--primary);"></div>
                            </div>
                        </div>
                        <div>
                            <div style="display: flex; justify-content: space-between; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.5rem;">
                                <span>Pending</span>
                                <span><?php echo round($pending_pct); ?>%</span>
                            </div>
                            <div style="height: 8px; background: var(--bg-body); border-radius: 4px; overflow: hidden;">
                                <div style="height: 100%; width: <?php echo $pending_pct; ?>%; background: var(--warning);"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Notifications Section -->
            <div style="margin-top: 1.5rem;">
                <?php include '../includes/notification-panel.php'; ?>
            </div>
            </div>
        </main>
    </div>


</body>
</html>
