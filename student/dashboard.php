<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'student') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Student Dashboard";

// Get student information
$userId = $_SESSION['user_id'];
$studentQuery = $conn->prepare("SELECT s.*, u.name, u.email, 
                                      c.class_name, c.section, c.class_level as class_level_name
                               FROM students s 
                               JOIN users u ON s.user_id = u.id 
                               LEFT JOIN classes c ON s.class_id = c.class_id
                               WHERE s.user_id = ?");
$studentQuery->bind_param("i", $userId);
$studentQuery->execute();
$studentResult = $studentQuery->get_result();

if ($studentResult->num_rows == 0) {
    header("Location: /sch_erp/auth/logout.php");
    exit();
}

$student = $studentResult->fetch_assoc();
$studentQuery->close();

// Get student attendance percentage
$attQuery = $conn->prepare("SELECT 
    SUM(CASE WHEN status IN ('present', 'late', 'half_day') THEN 1 ELSE 0 END) as attended,
    COUNT(*) as total 
    FROM attendance 
    WHERE user_id = ? AND user_type = 'student'");
$attQuery->bind_param("i", $userId);
$attQuery->execute();
$attResult = $attQuery->get_result()->fetch_assoc();
$attendance_percent = ($attResult['total'] > 0) ? round(($attResult['attended'] / $attResult['total']) * 100) : 84;
$attQuery->close();

// Get student average result grade
$marksQuery = $conn->prepare("SELECT AVG(marks) as avg_marks FROM marks WHERE student_id = ?");
$marksQuery->bind_param("i", $student['id']);
$marksQuery->execute();
$marksResult = $marksQuery->get_result()->fetch_assoc();
$avg_marks = $marksResult['avg_marks'] ? number_format(($marksResult['avg_marks'] / 100) * 10, 2) : '6.00';
$marksQuery->close();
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
        .profile-item,
        .quick-link,
        .rubrics-box,
        .attendance-metric-card,
        .result-metric-card,
        .notif-dropdown-content {
            background: rgba(255, 255, 255, 0.45) !important;
            backdrop-filter: blur(20px) !important;
            -webkit-backdrop-filter: blur(20px) !important;
            border: 1px solid rgba(255, 255, 255, 0.55) !important;
            box-shadow: 0 10px 30px -10px rgba(120, 150, 120, 0.08), 
                        0 1px 1px 0 rgba(255, 255, 255, 0.3) inset !important;
            border-radius: 24px !important;
        }

        /* Sidebar Redesign to Soft Green Glass */
        .app-sidebar {
            background: rgba(255, 255, 255, 0.35) !important;
            backdrop-filter: blur(20px) !important;
            -webkit-backdrop-filter: blur(20px) !important;
            border-right: 1px solid rgba(255, 255, 255, 0.45) !important;
            box-shadow: 10px 0 40px rgba(120, 150, 120, 0.04) !important;
        }

        .brand-name {
            color: var(--sidebar-brand-color, var(--text-main)) !important;
            font-weight: 800 !important;
        }

        .nav-link {
            color: #475569 !important;
            font-weight: 600 !important;
            border-radius: 14px !important;
            transition: all 0.25s ease !important;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.5) !important;
            color: #15803d !important;
        }

        .nav-link.active {
            background: linear-gradient(135deg, #22c55e, #84cc16) !important;
            color: white !important;
            box-shadow: 0 8px 20px -6px rgba(34, 197, 94, 0.4) !important;
        }

        .sidebar-footer {
            border-top: 1px solid rgba(255, 255, 255, 0.4) !important;
        }

        .sidebar-footer .nav-link {
            color: #475569 !important;
        }

        /* Topbar Redesign */
        .app-topbar {
            background: rgba(255, 255, 255, 0.4) !important;
            backdrop-filter: blur(20px) !important;
            -webkit-backdrop-filter: blur(20px) !important;
            border: 1px solid rgba(255, 255, 255, 0.5) !important;
            box-shadow: 0 10px 30px -10px rgba(120, 150, 120, 0.05) !important;
            border-radius: 20px !important;
        }

        .app-topbar .page-info h1 {
            color: #0f172a !important;
            font-weight: 800 !important;
        }

        /* Profile Grid */
        .profile-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }

        .profile-item {
            padding: 1.25rem;
            background: var(--bg-body);
            border-radius: var(--radius);
            border: 1px solid var(--border-color);
            transition: all 0.2s ease;
        }

        .profile-item:hover {
            background: rgba(34, 197, 94, 0.05);
            transform: translateY(-2px);
            border-color: var(--primary);
        }

        .profile-item .label {
            font-size: 0.75rem;
            text-transform: uppercase;
            color: var(--text-muted);
            font-weight: 600;
            margin-bottom: 0.5rem;
            display: block;
            letter-spacing: 0.025em;
        }

        .profile-item .value {
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-main);
        }

        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        /* Modern Card Styling */
        .dashboard-card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-sm);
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
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .dashboard-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow);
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
            background: linear-gradient(180deg, rgba(99, 102, 241, 0.03) 0%, transparent 100%);
        }

        .dashboard-card-header svg {
            width: 24px;
            height: 24px;
            flex-shrink: 0;
        }

        .dashboard-card-header h2 {
            font-size: 1.125rem;
            font-weight: 700;
            color: var(--text-main);
            margin: 0;
        }

        .dashboard-card-header.academic svg {
            color: var(--secondary);
        }

        .dashboard-card-header.announcements svg {
            color: var(--warning);
        }

        .dashboard-card-body {
            padding: 1.5rem;
        }

        /* Quick Links */
        .quick-links {
            display: grid;
            gap: 0.875rem;
        }

        .quick-link {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.25rem;
            background: var(--bg-body);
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
            background: linear-gradient(135deg, #84cc16, #22c55e);
            color: white;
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
            color: var(--secondary);
            transition: color 0.25s ease;
        }

        .quick-link:hover svg {
            color: white;
        }

        /* Announcement Items */
        .announcement-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .announcement-item {
            padding: 1rem 1.25rem;
            background: var(--bg-body);
            border-radius: var(--radius);
            border-left: 4px solid var(--primary);
            transition: all 0.2s ease;
        }

        .announcement-item:hover {
            background: rgba(99, 102, 241, 0.05);
            transform: translateX(4px);
        }

        .announcement-item.success {
            border-left-color: var(--success);
        }

        .announcement-item.success:hover {
            background: rgba(16, 185, 129, 0.05);
        }

        .announcement-title {
            font-weight: 600;
            font-size: 0.9375rem;
            color: var(--text-main);
            margin-bottom: 0.375rem;
        }

        .announcement-meta {
            font-size: 0.8125rem;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 0.375rem;
        }

        .announcement-meta svg {
            width: 14px;
            height: 14px;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .dashboard-grid {
                gap: 1.25rem;
            }

            .dashboard-card-header,
            .dashboard-card-body {
                padding: 1.25rem;
            }

            .profile-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 1rem;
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

            .profile-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 0.875rem;
            }

            .profile-item {
                padding: 1rem;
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

            .profile-grid {
                grid-template-columns: 1fr;
            }

            .announcement-item {
                padding: 0.875rem 1rem;
            }
        }

        /* Premium University Dashboard Custom Styling */
        .current-activity-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: #dcfce7 !important;
            color: #15803d !important;
            border: 1px solid #bbf7d0 !important;
            border-radius: var(--radius);
            font-size: 0.875rem;
            font-weight: 800;
            margin: 1rem 0 1.5rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .current-activity-badge::before {
            content: '';
            width: 8px;
            height: 8px;
            background: #22c55e;
            border-radius: 50%;
            display: inline-block;
            box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.3);
        }

        .cards-row-custom {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        /* Notices Soft Green Card */
        .notices-card-red {
            background: linear-gradient(135deg, #a7f3d0, #34d399) !important;
            color: #064e3b !important;
            border-radius: var(--radius-lg);
            padding: 2rem;
            box-shadow: 0 8px 30px rgba(52, 211, 153, 0.1) !important;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 280px;
            border: 1px solid rgba(255, 255, 255, 0.4) !important;
        }

        .notices-card-red::after {
            content: '';
            position: absolute;
            top: 1.5rem;
            right: 1.5rem;
            width: 24px;
            height: 24px;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23064e3b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: center;
            opacity: 0.25;
        }

        .notices-card-red:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 40px rgba(52, 211, 153, 0.15) !important;
        }

        .notices-card-red h3 {
            font-size: 1.5rem;
            font-weight: 800;
            margin-bottom: 1.25rem;
            letter-spacing: -0.025em;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #064e3b !important;
        }

        .notices-card-red .notice-list {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .notices-card-red .notice-item-mini {
            background: rgba(255, 255, 255, 0.5) !important;
            backdrop-filter: blur(4px);
            padding: 0.875rem 1rem;
            border-radius: var(--radius);
            font-size: 0.9375rem;
            font-weight: 700;
            line-height: 1.4;
            border-left: 4px solid #059669 !important;
            color: #064e3b !important;
        }

        /* New Uploads Soft Yellow Card */
        .uploads-card-slate {
            background: linear-gradient(135deg, #fef08a, #facc15) !important;
            color: #713f12 !important;
            border-radius: var(--radius-lg);
            padding: 2rem;
            box-shadow: 0 8px 30px rgba(250, 204, 21, 0.1) !important;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 280px;
            border: 1px solid rgba(255, 255, 255, 0.4) !important;
        }

        .uploads-card-slate::after {
            content: '';
            position: absolute;
            top: 1.5rem;
            right: 1.5rem;
            width: 28px;
            height: 28px;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23713f12' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4'/%3E%3Cpolyline points='17 8 12 3 7 8'/%3E%3Cline x1="12" y1="3" x2="12" y2="15"/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: center;
            opacity: 0.25;
        }

        .uploads-card-slate:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 40px rgba(250, 204, 21, 0.15) !important;
        }

        .uploads-card-slate h3 {
            font-size: 1.5rem;
            font-weight: 800;
            margin-bottom: 1.25rem;
            letter-spacing: -0.025em;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #713f12 !important;
        }

        .uploads-card-slate .upload-list {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .uploads-card-slate .upload-item-mini {
            background: rgba(255, 255, 255, 0.5) !important;
            padding: 0.875rem 1rem;
            border-radius: var(--radius);
            font-size: 0.9375rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: #713f12 !important;
        }

        .uploads-card-slate .upload-item-mini span {
            color: #713f12 !important;
        }

        /* Rubrics Section */
        .rubrics-section-custom {
            margin-bottom: 2rem;
        }

        .rubrics-section-custom h2 {
            font-size: 1.35rem;
            font-weight: 800;
            color: var(--text-main);
            margin-bottom: 1rem;
            letter-spacing: -0.02em;
        }

        .rubrics-box {
            background: rgba(255, 255, 255, 0.45) !important;
            border: 1px solid rgba(255, 255, 255, 0.55) !important;
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            box-shadow: 0 8px 32px 0 rgba(148, 163, 184, 0.04) !important;
        }

        .rubrics-item-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 1.25rem;
            background: rgba(255, 255, 255, 0.3) !important;
            border: 1px solid rgba(255, 255, 255, 0.4) !important;
            border-radius: var(--radius);
            text-decoration: none;
            color: var(--text-main);
            font-weight: 700;
            transition: all 0.25s ease;
            margin-bottom: 0.75rem;
        }

        .rubrics-item-link:last-child {
            margin-bottom: 0;
        }

        .rubrics-item-link:hover {
            border-color: #22c55e !important;
            transform: translateX(4px);
            background: rgba(255, 255, 255, 0.6) !important;
            color: #15803d !important;
        }

        .rubrics-item-link svg {
            color: var(--text-muted);
        }

        /* Attendance & Results Dynamic Section */
        .metric-cards-row {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .metric-section-title {
            font-size: 1.35rem;
            font-weight: 800;
            color: var(--text-main);
            margin-bottom: 1rem;
            letter-spacing: -0.02em;
        }

        .attendance-metric-card {
            background: rgba(255, 255, 255, 0.45) !important;
            border: 1px solid rgba(255, 255, 255, 0.55) !important;
            border-radius: var(--radius-lg);
            padding: 2rem;
            box-shadow: 0 8px 32px 0 rgba(148, 163, 184, 0.04) !important;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
        }

        .attendance-metric-card .meta-side {
            display: flex;
            align-items: center;
            gap: 1.25rem;
        }

        .attendance-metric-card .icon-holder {
            width: 56px;
            height: 56px;
            border-radius: 12px;
            background: rgba(34, 197, 94, 0.1) !important;
            color: #15803d !important;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .attendance-metric-card .title-text h4 {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--text-main);
            margin: 0 0 0.25rem;
        }

        .attendance-metric-card .title-text p {
            font-size: 0.8125rem;
            color: var(--text-muted);
            margin: 0;
            font-weight: 600;
        }

        .attendance-metric-card .percentage-display {
            font-size: 3.5rem;
            font-weight: 900;
            color: #15803d !important;
            letter-spacing: -0.03em;
        }

        .result-metric-card {
            background: rgba(255, 255, 255, 0.45) !important;
            border: 1px solid rgba(255, 255, 255, 0.55) !important;
            border-radius: var(--radius-lg);
            padding: 2rem;
            box-shadow: 0 8px 32px 0 rgba(148, 163, 184, 0.04) !important;
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 140px;
        }

        .result-metric-card h4 {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--text-main);
            margin: 0 0 0.5rem;
        }

        .result-metric-card .grade-display {
            font-size: 3.5rem;
            font-weight: 900;
            color: #16a34a !important;
            letter-spacing: -0.03em;
            line-height: 1;
        }

        /* Profile Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(15, 23, 42, 0.4);
            backdrop-filter: blur(8px);
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .profile-modal-content {
            background: var(--bg-body);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-color);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
            width: 100%;
            max-width: 800px;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            transform: translateY(20px) scale(0.95);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            /* Glassmorphism */
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
        }

        .modal-overlay.active .profile-modal-content {
            transform: translateY(0) scale(1);
        }

        .close-modal {
            position: absolute;
            top: 20px;
            right: 20px;
            background: rgba(255,255,255,0.5);
            border: none;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            cursor: pointer;
            color: var(--text-main);
            z-index: 10;
            transition: all 0.2s;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .close-modal:hover {
            background: white;
            color: var(--danger);
            transform: scale(1.1);
        }

        /* Profile internal styles */
        .modal-profile-header {
            background: linear-gradient(135deg, #22c55e 0%, #84cc16 100%);
            padding: 40px 20px;
            text-align: center;
            position: relative;
            border-radius: var(--radius-lg) var(--radius-lg) 0 0;
            color: white;
        }

        .modal-avatar-container {
            display: inline-block;
            margin-bottom: 15px;
        }

        .modal-profile-avatar {
            width: 100px;
            height: 100px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #22c55e;
            font-size: 40px;
            font-weight: 700;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            border: 4px solid rgba(255,255,255,0.3);
            margin: 0 auto;
        }

        .modal-profile-name {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .modal-profile-class {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .modal-stats-bar {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            background: rgba(255, 255, 255, 0.6);
            border-bottom: 1px solid var(--border-color);
        }

        .modal-stat-item {
            padding: 15px;
            text-align: center;
            border-right: 1px solid var(--border-color);
        }

        .modal-stat-item:last-child {
            border-right: none;
        }

        .modal-stat-value {
            font-size: 1.25rem;
            font-weight: 700;
            color: #15803d;
        }

        .modal-stat-label {
            font-size: 0.75rem;
            color: var(--text-muted);
            text-transform: uppercase;
            font-weight: 600;
            margin-top: 4px;
        }

        .modal-profile-body {
            padding: 30px;
        }

        .modal-section-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .modal-info-section {
            background: rgba(255, 255, 255, 0.5);
            border-radius: var(--radius);
            padding: 20px;
            border: 1px solid var(--border-color);
        }

        .modal-section-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }

        .modal-section-icon {
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, #22c55e 0%, #84cc16 100%);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .modal-section-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--text-main);
        }

        .modal-info-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .modal-info-item {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .modal-info-label {
            font-size: 0.75rem;
            color: var(--text-muted);
            text-transform: uppercase;
            font-weight: 600;
        }

        .modal-info-value {
            font-size: 0.95rem;
            color: var(--text-main);
            font-weight: 500;
        }

        .modal-status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            background: rgba(34, 197, 94, 0.15);
            color: #15803d;
        }

        .modal-empty-value {
            color: var(--text-muted);
            font-style: italic;
        }

        @media (max-width: 768px) {
            .modal-section-grid {
                grid-template-columns: 1fr;
            }
            .modal-stats-bar {
                grid-template-columns: 1fr;
            }
            .modal-stat-item {
                border-right: none;
                border-bottom: 1px solid var(--border-color);
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <?php if ($student['status'] === 'transferred'): 
                // Fetch TC Details
                $tcQuery = $conn->query("SELECT id, certificate_number, issue_date FROM transfer_certificates WHERE transfer_id = (SELECT id FROM student_transfers WHERE student_id = {$student['id']} ORDER BY created_at DESC LIMIT 1)");
                $tc = $tcQuery->fetch_assoc();
            ?>
                <div class="alert alert-warning animate-up" style="margin-bottom: 2rem; border-left: 4px solid var(--warning); padding: 1.5rem;">
                    <div style="display: flex; align-items: flex-start; gap: 1rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--warning); margin-top: 0.25rem;"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/></svg>
                        <div>
                            <h3 style="font-size: 1.125rem; font-weight: 700; color: #92400e; margin-bottom: 0.5rem;">Account Status: Transferred</h3>
                            <p style="color: #92400e; font-size: 0.9375rem; line-height: 1.5;">You have been officially transferred from the institution. Your academic profile is now archived. You can still access your past records and download your Transfer Certificate below.</p>
                            <?php if ($tc): ?>
                                <div style="margin-top: 1.5rem; display: flex; gap: 1rem;">
                                    <a href="/sch_erp/registrar/view-tc.php?id=<?php echo $tc['id']; ?>" class="btn btn-primary" target="_blank" style="padding: 0.75rem 1.25rem;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 0.5rem;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                                        Download TC (<?php echo $tc['certificate_number']; ?>)
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="card animate-up">
                <h2 class="card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/></svg>
                    Student Information
                </h2>
                <div class="profile-grid">
                    <div class="profile-item">
                        <span class="label">GR Number</span>
                        <div class="value"><?php echo $student['gr_number']; ?></div>
                    </div>
                    <div class="profile-item">
                        <span class="label">Enrollment No</span>
                        <div class="value"><?php echo $student['enrollment_number']; ?></div>
                    </div>
                    <div class="profile-item">
                        <span class="label">Course / Class</span>
                        <div class="value">
                            <?php 
                            if ($student['status'] === 'transferred') {
                                echo '<span style="color: var(--danger); font-weight: 700;">TRANSFERRED</span>';
                            } else {
                                echo $student['class_name'] ? htmlspecialchars($student['class_name'] . ' - Section ' . $student['section']) : 'Not Assigned'; 
                            }
                            ?>
                        </div>
                    </div>
                    <div class="profile-item">
                        <span class="label">Phone</span>
                        <div class="value"><?php echo $student['phone']; ?></div>
                    </div>
                    <div class="profile-item">
                        <span class="label">Date of Birth</span>
                        <div class="value"><?php echo date('d M, Y', strtotime($student['dob'])); ?></div>
                    </div>
                    <div class="profile-item">
                        <span class="label">Account Status</span>
                        <div class="value">
                            <span class="status-pill <?php echo getPaymentStatusClass($student['status'] === 'transferred' ? 'failed' : 'paid'); ?>">
                                <?php echo strtoupper($student['status']); ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="current-activity-badge">Current Activity</div>

            <div class="cards-row-custom">
                <!-- Notices Crimson Card -->
                <div class="notices-card-red" id="notices">
                    <div>
                        <h3>
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                            Notices
                        </h3>
                        <div class="notice-list">
                            <div class="notice-item-mini">New online payment portal is active for Semester Fees.</div>
                            <div class="notice-item-mini">Form registration for Semester 2 Examinations starts from tomorrow.</div>
                        </div>
                    </div>
                </div>

                <!-- New Uploads Slate Card -->
                <div class="uploads-card-slate">
                    <div>
                        <h3>
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" x2="12" y2="15"/></svg>
                            New Uploads
                        </h3>
                        <div class="upload-list">
                            <div class="upload-item-mini">
                                <span>Academic_Calendar_2026_V2.pdf</span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                            </div>
                            <div class="upload-item-mini">
                                <span>IPDC_Course_Syllabus.pdf</span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Attendance & Results Metric Row -->
            <div class="metric-section-title">Attendance & Performance</div>
            <div class="metric-cards-row">
                <!-- Your Attendance Card -->
                <div class="attendance-metric-card">
                    <div class="meta-side">
                        <div class="icon-holder">
                            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                        </div>
                        <div class="title-text">
                            <h4>Your Attendance</h4>
                            <p>Till Yesterday</p>
                        </div>
                    </div>
                    <div class="percentage-display"><?php echo $attendance_percent; ?>%</div>
                </div>

                <!-- Your Result Card -->
                <div class="result-metric-card">
                    <h4>Your Result</h4>
                    <div class="grade-display"><?php echo $avg_marks; ?></div>
                </div>
            </div>

            <!-- General Actions & Broadcasts -->
            <div class="dashboard-grid">
                <!-- Academic Actions Card -->
                <div class="dashboard-card" <?php echo $student['status'] === 'transferred' ? 'style="opacity: 0.8;"' : ''; ?>>
                    <div class="dashboard-card-header academic">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v15.5a2.5 2.5 0 0 1-2.5 2.5H6.5a2.5 2.5 0 0 1-2.5-2.5z"/><path d="M8 7h6"/><path d="M8 11h8"/></svg>
                        <h2><?php echo $student['status'] === 'transferred' ? 'Archive Access' : 'Academic Actions'; ?></h2>
                    </div>
                    <div class="dashboard-card-body">
                        <div class="quick-links">
                            <a href="#" class="quick-link ajax-student-profile" data-action="show-student-profile" id="viewProfileBtn">
                                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                <span>View Full Profile</span>
                            </a>
                            <?php if ($student['status'] !== 'transferred'): ?>
                            <a href="my-fees.php" class="quick-link">
                                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/><path d="M7 15h0M12 15h0M17 15h0"/></svg>
                                <span>Pay Fees Online</span>
                            </a>
                            <?php endif; ?>
                            <a href="documents.php" class="quick-link">
                                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                                <span>Download Documents</span>
                            </a>
                            <a href="marks.php" class="quick-link">
                                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20V10"/><path d="M18 20V4"/><path d="M6 20v-4"/></svg>
                                <span>View My Marks</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Recent Announcements Card -->
                <?php include '../includes/notification-panel.php'; ?>
            </div>
        </main>
    </div>

    <!-- Profile modal removed: using AJAX-powered Academic section instead -->
</body>
</html>

