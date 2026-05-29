<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'teacher') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Teacher Dashboard";

// Get teacher information
$userId = $_SESSION['user_id'];
$teacherQuery = $conn->prepare("SELECT t.*, u.name, u.email FROM teachers t 
                               JOIN users u ON t.user_id = u.id 
                               WHERE t.user_id = ?");
$teacherQuery->bind_param("i", $userId);
$teacherQuery->execute();
$teacherResult = $teacherQuery->get_result();

if ($teacherResult->num_rows == 0) {
    header("Location: /sch_erp/auth/logout.php");
    exit();
}

$teacher = $teacherResult->fetch_assoc();
$teacherQuery->close();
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

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 40px -10px rgba(120, 150, 120, 0.12) !important;
        }

        .stat-info .label {
            font-size: 0.875rem;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .stat-info .value {
            font-size: 2rem;
            font-weight: 800;
            color: var(--text-main);
        }

        .stat-icon {
            width: 56px;
            height: 56px;
            border-radius: var(--radius);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .stat-icon.primary { background: rgba(34, 197, 94, 0.1); color: #15803d; }
        .stat-icon.secondary { background: rgba(132, 204, 22, 0.1); color: #4d7c0f; }
        .stat-icon.success { background: rgba(34, 197, 94, 0.1); color: #15803d; }
        .stat-icon.warning { background: rgba(250, 204, 21, 0.1); color: #a16207; }

        .card-title {
            font-weight: 800;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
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
                        <span class="label">Assigned Class</span>
                        <div class="value"><?php echo $teacher['class_assigned']; ?></div>
                    </div>
                    <div class="stat-icon primary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v15.5a2.5 2.5 0 0 1-2.5 2.5H6.5a2.5 2.5 0 0 1-2.5-2.5z"/><path d="M8 7h6"/><path d="M8 11h8"/></svg>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <span class="label">Primary Subject</span>
                        <div class="value"><?php echo $teacher['subject']; ?></div>
                    </div>
                    <div class="stat-icon secondary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <span class="label">Today's Attendance</span>
                        <div class="value">Done</div>
                    </div>
                    <div class="stat-icon success">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </div>
                </div>
            </div>
            
            <div class="grid grid-2">
                <div class="card animate-up">
                    <h2 class="card-title">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        Faculty Details
                    </h2>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div style="padding: 1rem; background: var(--bg-body); border-radius: var(--radius);">
                            <span style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600; display: block;">Qualification</span>
                            <span style="font-weight: 600;"><?php echo $teacher['qualification'] ?: 'Not Set'; ?></span>
                        </div>
                        <div style="padding: 1rem; background: var(--bg-body); border-radius: var(--radius);">
                            <span style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600; display: block;">Joining Date</span>
                            <span style="font-weight: 600;"><?php echo date('d M Y'); ?></span>
                        </div>
                    </div>
                    <div style="margin-top: 1.5rem; display: grid; gap: 0.75rem;">
                        <a href="my-classes.php" class="btn btn-primary" style="width: 100%;">View My Schedule</a>
                    </div>
                </div>

                <div class="card animate-up" style="animation-delay: 0.1s;">
                    <h2 class="card-title">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--secondary);"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                        Quick Management
                    </h2>
                    <div style="display: grid; gap: 1rem;">
                        <a href="attendance.php" class="btn btn-outline" style="justify-content: flex-start; padding: 1.25rem; gap: 1rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                            <div>
                                <div style="font-weight: 700;">Take Attendance</div>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">Mark student presence for today</div>
                            </div>
                        </a>
                        <a href="marks.php" class="btn btn-outline" style="justify-content: flex-start; padding: 1.25rem; gap: 1rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--secondary);"><path d="M12 20V10"/><path d="M18 20V4"/><path d="M6 20v-4"/></svg>
                            <div>
                                <div style="font-weight: 700;">Upload Marks</div>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">Enter test & exam results</div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Notifications Section -->
            <div style="margin-top: 1.5rem;">
                <?php include '../includes/notification-panel.php'; ?>
            </div>
        </main>
    </div>


</body>
</html>
