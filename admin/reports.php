<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'admin') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Reports & Insights";

function scalarQuery($conn, $sql, $default = 0) {
    try {
        $result = $conn->query($sql);
        if (!$result) {
            return $default;
        }
        $row = $result->fetch_assoc();
        return $row ? array_values($row)[0] : $default;
    } catch (Throwable $e) {
        return $default;
    }
}

function fetchRows($conn, $sql, $limit = 10) {
    try {
        $result = $conn->query($sql);
        $rows = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
                if (count($rows) >= $limit) break;
            }
        }
        return $rows;
    } catch (Throwable $e) {
        return [];
    }
}

$totalStudents = (int) scalarQuery($conn, "SELECT COUNT(*) FROM students s JOIN users u ON s.user_id = u.id WHERE u.status = 'active'");
$totalTeachers = (int) scalarQuery($conn, "SELECT COUNT(*) FROM teachers t JOIN users u ON t.user_id = u.id WHERE u.status = 'active'");
$pendingAdmissions = (int) scalarQuery($conn, "SELECT COUNT(*) FROM students WHERE admission_status = 'pending'");
$feeDueAmount = (float) scalarQuery($conn, "SELECT COALESCE(SUM(balance_amount), 0) FROM student_fees WHERE status != 'paid'");
$feeDueStudents = (int) scalarQuery($conn, "SELECT COUNT(DISTINCT student_id) FROM student_fees WHERE status != 'paid'");
$todayPresent = (int) scalarQuery($conn, "SELECT COUNT(*) FROM attendance WHERE user_type = 'student' AND status = 'present' AND date = CURDATE()");
$todayMarked = (int) scalarQuery($conn, "SELECT COUNT(*) FROM attendance WHERE user_type = 'student' AND date = CURDATE()");
$todayAttendanceRate = $todayMarked > 0 ? round(($todayPresent / $todayMarked) * 100, 1) : 0;
$totalFeesCollected = (float) scalarQuery($conn, "SELECT COALESCE(SUM(amount_paid), 0) FROM student_fees WHERE status = 'paid'");
$activeClasses = (int) scalarQuery($conn, "SELECT COUNT(*) FROM classes WHERE status = 'active'");

$feeDefaulters = fetchRows($conn, "SELECT u.name, u.phone, c.class_name, c.section, SUM(sf.balance_amount) AS balance
    FROM student_fees sf
    JOIN students s ON sf.student_id = s.id
    JOIN users u ON s.user_id = u.id
    LEFT JOIN classes c ON s.class_id = c.class_id
    WHERE sf.status != 'paid'
    GROUP BY sf.student_id, u.name, u.phone, c.class_name, c.section
    HAVING balance > 0
    ORDER BY balance DESC", 8);

$lowAttendance = fetchRows($conn, "SELECT u.name, c.class_name, c.section,
        ROUND((SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 1) AS percentage,
        COUNT(*) AS marked_days
    FROM attendance a
    JOIN students s ON a.user_id = s.user_id
    JOIN users u ON s.user_id = u.id
    LEFT JOIN classes c ON s.class_id = c.class_id
    WHERE a.user_type = 'student'
    GROUP BY a.user_id, u.name, c.class_name, c.section
    HAVING percentage < 75 AND marked_days >= 3
    ORDER BY percentage ASC", 8);

$classCapacity = fetchRows($conn, "SELECT class_name, section, current_student_count, maximum_capacity,
        CASE WHEN maximum_capacity > 0 THEN ROUND((current_student_count / maximum_capacity) * 100, 1) ELSE 0 END AS filled_percent
    FROM classes
    WHERE status = 'active'
    ORDER BY filled_percent DESC", 8);

$teacherWorkload = fetchRows($conn, "SELECT u.name, COUNT(DISTINCT ta.class_id) AS class_count, COUNT(DISTINCT ta.subject_id) AS subject_count
    FROM teachers t
    JOIN users u ON t.user_id = u.id
    LEFT JOIN teacher_assignments ta ON t.id = ta.teacher_id
    GROUP BY t.teacher_id, u.name
    ORDER BY class_count DESC, subject_count DESC", 8);

$attendanceTrend = [];
$attendanceTrendResult = $conn->query("SELECT DATE(date) AS date, SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) AS present_count, COUNT(*) AS marked_count FROM attendance WHERE user_type = 'student' AND date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(date) ORDER BY DATE(date) ASC");
if ($attendanceTrendResult) {
    while ($row = $attendanceTrendResult->fetch_assoc()) {
        $attendanceTrend[] = $row;
    }
}

$classFeeChart = fetchRows($conn, "SELECT COALESCE(c.class_name, 'Unassigned') AS class_name, COALESCE(c.section, '') AS section, SUM(sf.balance_amount) AS due_amount
    FROM student_fees sf
    JOIN students s ON sf.student_id = s.id
    LEFT JOIN classes c ON s.class_id = c.class_id
    WHERE sf.status != 'paid'
    GROUP BY c.class_name, c.section
    ORDER BY due_amount DESC", 5);

if (!function_exists('reportCurrency')) {
    function reportCurrency($amount) {
        return 'Rs. ' . number_format((float) $amount, 2);
    }
}

$trendRates = array_map(function($row) {
    $marked = (int) ($row['marked_count'] ?? 0);
    return $marked > 0 ? round(((int) $row['present_count'] / $marked) * 100, 1) : 0;
}, $attendanceTrend);
$attendanceTrendAverage = count($trendRates) ? round(array_sum($trendRates) / count($trendRates), 1) : 0;
$avgClassFill = count($classCapacity) ? round(array_sum(array_map(function($row) {
    return (float) ($row['filled_percent'] ?? 0);
}, $classCapacity)) / count($classCapacity), 1) : 0;
$topClass = $classCapacity[0] ?? null;
$topClassLabel = $topClass ? trim(($topClass['class_name'] ?? '') . ' ' . ($topClass['section'] ?? '')) : 'No active class';
$assignedTeacherCount = count(array_filter($teacherWorkload, function($row) {
    return ((int) ($row['class_count'] ?? 0) + (int) ($row['subject_count'] ?? 0)) > 0;
}));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | School ERP</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
    <style>
        .reports-page { display: grid; gap: 1.35rem; }
        .reports-hero {
            display: grid;
            grid-template-columns: minmax(0, 1.6fr) minmax(280px, 0.7fr);
            gap: 1.25rem;
            align-items: stretch;
        }
        .reports-heading,
        .report-panel,
        .kpi-card,
        .filter-bar {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
        }
        .reports-heading {
            border-radius: var(--radius-lg);
            padding: clamp(1.25rem, 3vw, 2rem);
            display: grid;
            align-content: space-between;
            gap: 1.25rem;
            overflow: hidden;
            position: relative;
        }
        .reports-heading::before {
            content: '';
            position: absolute;
            inset: 0 0 auto 0;
            height: 5px;
            background: linear-gradient(90deg, var(--primary), var(--secondary), var(--accent));
        }
        .eyebrow {
            color: var(--primary);
            font-size: 0.76rem;
            font-weight: 850;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .reports-heading h1 {
            color: var(--text-main);
            font-size: clamp(1.75rem, 3vw, 2.55rem);
            font-weight: 900;
            line-height: 1.05;
            margin: 0.35rem 0 0;
        }
        .reports-heading p {
            color: var(--text-muted);
            max-width: 760px;
            margin: 0.65rem 0 0;
            font-size: 1rem;
            line-height: 1.65;
        }
        .hero-actions,
        .export-actions,
        .table-actions {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            flex-wrap: wrap;
        }
        .hero-actions .btn,
        .export-actions .btn,
        .table-actions .btn { min-height: 42px; }
        .hero-snapshot {
            border-radius: var(--radius-lg);
            padding: 1.25rem;
            background: linear-gradient(145deg, rgba(34, 197, 94, 0.16), rgba(250, 204, 21, 0.10)), var(--bg-card);
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow);
            display: grid;
            gap: 1rem;
        }
        .snapshot-total {
            display: grid;
            gap: 0.25rem;
            padding-bottom: 0.85rem;
            border-bottom: 1px solid var(--border-color);
        }
        .snapshot-total span,
        .metric-label,
        .filter-group label {
            color: var(--text-muted);
            font-size: 0.75rem;
            font-weight: 850;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }
        .snapshot-total strong {
            color: var(--text-main);
            font-size: clamp(1.55rem, 2vw, 2.1rem);
            font-weight: 900;
            line-height: 1.1;
        }
        .snapshot-list { display: grid; gap: 0.75rem; }
        .snapshot-item,
        .insight-row,
        .class-row,
        .workload-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 0.85rem;
            align-items: center;
            padding: 0.85rem;
            border-radius: var(--radius);
            border: 1px solid var(--border-color);
            background: var(--bg-panel);
        }
        .snapshot-item strong,
        .insight-row strong,
        .class-row strong,
        .workload-row strong { color: var(--text-main); font-weight: 850; }
        .snapshot-item span,
        .insight-row span,
        .class-row span,
        .workload-row span { color: var(--text-muted); font-size: 0.86rem; }
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
        }
        .kpi-card {
            border-radius: var(--radius-lg);
            padding: 1.2rem;
            min-height: 158px;
            display: grid;
            align-content: space-between;
            gap: 1rem;
            position: relative;
            overflow: hidden;
        }
        .kpi-card::before {
            content: '';
            position: absolute;
            inset: 0 auto 0 0;
            width: 4px;
            background: linear-gradient(180deg, var(--primary), var(--secondary));
        }
        .kpi-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.85rem;
        }
        .kpi-icon {
            width: 42px;
            height: 42px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            background: rgba(34, 197, 94, 0.12);
            flex-shrink: 0;
        }
        .kpi-icon svg,
        .section-icon svg { width: 21px; height: 21px; }
        .kpi-value {
            color: var(--text-main);
            font-size: clamp(1.65rem, 2.3vw, 2.35rem);
            font-weight: 900;
            line-height: 1;
            overflow-wrap: anywhere;
        }
        .kpi-note { color: var(--text-muted); font-size: 0.88rem; line-height: 1.45; }
        .filter-bar {
            border-radius: var(--radius-lg);
            padding: 1rem;
            display: grid;
            grid-template-columns: repeat(3, minmax(160px, 1fr)) auto;
            gap: 0.9rem;
            align-items: end;
        }
        .filter-group { display: grid; gap: 0.45rem; min-width: 0; }
        .filter-group input,
        .filter-group select {
            width: 100%;
            min-height: 44px;
            border-radius: var(--radius);
            border: 1px solid var(--border-color);
            background: var(--bg-surface);
            color: var(--text-main);
            padding: 0.75rem 0.9rem;
            font: inherit;
            outline: none;
            transition: var(--transition);
        }
        .filter-group input:focus,
        .filter-group select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.12);
        }
        .report-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.55fr) minmax(320px, 0.85fr);
            gap: 1rem;
        }
        .report-panel {
            border-radius: var(--radius-lg);
            overflow: hidden;
        }
        .panel-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            padding: 1.25rem 1.35rem;
            border-bottom: 1px solid var(--border-color);
            background: linear-gradient(180deg, rgba(34, 197, 94, 0.07), transparent);
        }
        .panel-title {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            min-width: 0;
        }
        .section-icon {
            width: 42px;
            height: 42px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            background: rgba(34, 197, 94, 0.12);
            flex-shrink: 0;
        }
        .panel-header h2 {
            margin: 0;
            color: var(--text-main);
            font-size: 1.05rem;
            font-weight: 900;
        }
        .panel-header p {
            color: var(--text-muted);
            margin: 0.2rem 0 0;
            font-size: 0.88rem;
            line-height: 1.45;
        }
        .panel-body { padding: 1.25rem 1.35rem; }
        .mini-metrics {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.8rem;
            margin-bottom: 1rem;
        }
        .mini-metric {
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            background: var(--bg-panel);
            padding: 0.9rem;
        }
        .mini-metric strong {
            display: block;
            color: var(--text-main);
            font-size: 1.25rem;
            font-weight: 900;
            line-height: 1;
            margin-bottom: 0.35rem;
        }
        .chart-axis,
        .insight-stack,
        .class-stack,
        .workload-stack { display: grid; gap: 0.8rem; }
        .fee-due-chart { margin-top: 1rem; }
        .chart-row { display: grid; gap: 0.45rem; }
        .chart-row-head {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            color: var(--text-main);
            font-size: 0.9rem;
            font-weight: 800;
        }
        .chart-row-head span:last-child {
            color: var(--text-muted);
            font-weight: 700;
            white-space: nowrap;
        }
        .chart-bar-wrap {
            height: 12px;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.18);
            overflow: hidden;
        }
        .chart-bar-inner {
            height: 100%;
            border-radius: inherit;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            transition: width 0.45s ease;
        }
        .chart-subtext {
            color: var(--text-muted);
            font-size: 0.82rem;
            display: flex;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 28px;
            padding: 0.32rem 0.65rem;
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 850;
            white-space: nowrap;
        }
        .badge.success { color: var(--text-success-dark); background: var(--bg-success-light); }
        .badge.warning { color: var(--text-warning-dark); background: var(--bg-warning-light); }
        .badge.danger { color: var(--text-danger-dark); background: var(--bg-danger-light); }
        .badge.info { color: var(--text-info-dark); background: var(--bg-info-light); }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1rem;
        }
        .table-wrap { overflow-x: auto; }
        .report-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 680px;
        }
        .report-table th,
        .report-table td {
            padding: 0.95rem 1rem;
            border-bottom: 1px solid var(--border-color);
            text-align: left;
            color: var(--text-main);
            font-size: 0.92rem;
        }
        .report-table th {
            color: var(--text-muted);
            background: rgba(34, 197, 94, 0.05);
            font-size: 0.78rem;
            font-weight: 900;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }
        .report-table tbody tr:hover { background: rgba(34, 197, 94, 0.06); }
        .table-empty {
            color: var(--text-muted);
            padding: 1.25rem;
            border: 1px dashed var(--border-color);
            border-radius: var(--radius);
            background: var(--bg-panel);
        }
        .money { color: var(--text-main); font-weight: 900; white-space: nowrap; }
        @media (max-width: 1180px) {
            .reports-hero,
            .report-grid { grid-template-columns: 1fr; }
            .kpi-grid,
            .summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .filter-bar { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 720px) {
            .reports-page { gap: 1rem; }
            .reports-heading,
            .hero-snapshot,
            .panel-body,
            .panel-header { padding: 1rem; }
            .kpi-grid,
            .summary-grid,
            .mini-metrics,
            .filter-bar { grid-template-columns: 1fr; }
            .panel-header,
            .hero-actions,
            .export-actions,
            .table-actions { align-items: stretch; flex-direction: column; }
            .hero-actions .btn,
            .export-actions .btn,
            .table-actions .btn { width: 100%; }
            .snapshot-item,
            .insight-row,
            .class-row,
            .workload-row { grid-template-columns: 1fr; }
            .report-table { min-width: 620px; }
        }
        @media print {
            .app-sidebar,
            .app-topbar,
            .filter-bar,
            .hide-print { display: none !important; }
            .app-content { width: 100% !important; padding: 0 !important; }
            .reports-page { gap: 0.75rem; }
            .report-panel,
            .kpi-card,
            .reports-heading,
            .hero-snapshot { box-shadow: none; break-inside: avoid; }
        }
    </style>
    <script defer src="/sch_erp/assets/js/theme.js"></script>
</head>
<body>
<div class="dashboard-layout">
    <?php include '../includes/sidebar.php'; ?>
    <main class="app-content">
        <?php include '../includes/topbar.php'; ?>

        <div class="reports-page">
            <section class="reports-hero">
                <div class="reports-heading">
                    <div>
                        <span class="eyebrow">Executive reporting</span>
                        <h1><?php echo $page_title; ?></h1>
                        <p>Monitor attendance, fees, class capacity, and staff workload from one polished control surface built for quick review and export.</p>
                    </div>
                    <div class="hero-actions hide-print">
                        <button class="btn btn-primary" id="print-report">Print Overview</button>
                        <button class="btn btn-outline" id="download-summary">Quick Export</button>
                    </div>
                </div>

                <aside class="hero-snapshot">
                    <div class="snapshot-total">
                        <span>Outstanding collection</span>
                        <strong><?php echo reportCurrency($feeDueAmount); ?></strong>
                    </div>
                    <div class="snapshot-list">
                        <div class="snapshot-item">
                            <div><strong><?php echo $todayAttendanceRate; ?>% present today</strong><span><?php echo $todayPresent; ?> of <?php echo $todayMarked; ?> marked present</span></div>
                            <span class="badge success">Live</span>
                        </div>
                        <div class="snapshot-item">
                            <div><strong><?php echo $feeDueStudents; ?> students with dues</strong><span>Highest balances listed below</span></div>
                            <span class="badge danger">Fees</span>
                        </div>
                        <div class="snapshot-item">
                            <div><strong><?php echo $topClassLabel; ?></strong><span>Highest class occupancy snapshot</span></div>
                            <span class="badge info"><?php echo $topClass ? $topClass['filled_percent'] . '%' : '0%'; ?></span>
                        </div>
                    </div>
                </aside>
            </section>

            <section class="kpi-grid">
                <article class="kpi-card">
                    <div class="kpi-top"><span class="metric-label">Active students</span><span class="kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span></div>
                    <div><div class="kpi-value"><?php echo $totalStudents; ?></div><div class="kpi-note">Currently active enrolled students.</div></div>
                </article>
                <article class="kpi-card">
                    <div class="kpi-top"><span class="metric-label">Active teachers</span><span class="kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg></span></div>
                    <div><div class="kpi-value"><?php echo $totalTeachers; ?></div><div class="kpi-note"><?php echo $assignedTeacherCount; ?> teachers have active workload records.</div></div>
                </article>
                <article class="kpi-card">
                    <div class="kpi-top"><span class="metric-label">Attendance health</span><span class="kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg></span></div>
                    <div><div class="kpi-value"><?php echo $attendanceTrendAverage; ?>%</div><div class="kpi-note">Average attendance across the recent trend.</div></div>
                </article>
                <article class="kpi-card">
                    <div class="kpi-top"><span class="metric-label">Pending admissions</span><span class="kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M3 6h.01"/><path d="M3 12h.01"/><path d="M3 18h.01"/></svg></span></div>
                    <div><div class="kpi-value"><?php echo $pendingAdmissions; ?></div><div class="kpi-note">Admissions waiting for review.</div></div>
                </article>
            </section>

            <section class="filter-bar hide-print">
                <div class="filter-group">
                    <label for="report-start-date">Start date</label>
                    <input type="date" id="report-start-date" value="<?php echo date('Y-m-d', strtotime('-7 days')); ?>">
                </div>
                <div class="filter-group">
                    <label for="report-end-date">End date</label>
                    <input type="date" id="report-end-date" value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="filter-group">
                    <label for="report-type">Report scope</label>
                    <select id="report-type">
                        <option value="all">All insights</option>
                        <option value="attendance">Attendance trend</option>
                        <option value="fees">Fee defaulters</option>
                        <option value="classes">Class capacity</option>
                    </select>
                </div>
                <div class="export-actions">
                    <button class="btn btn-primary" id="export-fee-defaulters">Export Fees</button>
                    <button class="btn btn-outline" id="export-low-attendance">Export Attendance</button>
                </div>
            </section>

            <div class="report-grid">
                <section class="report-panel" data-report-section="attendance">
                    <div class="panel-header">
                        <div class="panel-title">
                            <span class="section-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/></svg></span>
                            <div><h2>Attendance Summary</h2><p id="attendance-range-label">Date range: <?php echo date('d M', strtotime('-6 days')); ?> - <?php echo date('d M'); ?></p></div>
                        </div>
                        <span class="badge success"><?php echo $todayAttendanceRate; ?>% today</span>
                    </div>
                    <div class="panel-body">
                        <div class="mini-metrics">
                            <div class="mini-metric"><strong><?php echo $todayPresent; ?></strong><span class="metric-label">Present today</span></div>
                            <div class="mini-metric"><strong><?php echo $todayMarked; ?></strong><span class="metric-label">Marked today</span></div>
                            <div class="mini-metric"><strong><?php echo count($lowAttendance); ?></strong><span class="metric-label">Below 75%</span></div>
                        </div>
                        <div class="chart-axis" id="attendance-trend"></div>
                    </div>
                </section>

                <section class="report-panel" data-report-section="fees">
                    <div class="panel-header">
                        <div class="panel-title">
                            <span class="section-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="14" x="2" y="5" rx="2"/><path d="M2 10h20"/></svg></span>
                            <div><h2>Fees Snapshot</h2><p>Collection pressure and class-wise dues.</p></div>
                        </div>
                        <span class="badge danger"><?php echo $feeDueStudents; ?> due</span>
                    </div>
                    <div class="panel-body">
                        <div class="insight-stack">
                            <div class="insight-row"><div><strong><?php echo reportCurrency($totalFeesCollected); ?></strong><span>Total collected fees</span></div><span class="badge success">Collected</span></div>
                            <div class="insight-row"><div><strong><?php echo reportCurrency($feeDueAmount); ?></strong><span>Total outstanding balance</span></div><span class="badge danger">Action</span></div>
                        </div>
                        <div class="chart-axis fee-due-chart" id="fee-due-chart"></div>
                    </div>
                </section>
            </div>

            <section class="summary-grid">
                <div class="report-panel" data-report-section="classes">
                    <div class="panel-header">
                        <div class="panel-title">
                            <span class="section-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg></span>
                            <div><h2>Class Capacity</h2><p><?php echo $activeClasses; ?> active classes, <?php echo $avgClassFill; ?>% average fill.</p></div>
                        </div>
                    </div>
                    <div class="panel-body class-stack">
                        <?php if (empty($classCapacity)): ?>
                            <div class="table-empty">No active class capacity records found.</div>
                        <?php else: ?>
                            <?php foreach ($classCapacity as $row): ?>
                                <div class="class-row">
                                    <div><strong><?php echo htmlspecialchars(trim(($row['class_name'] ?? '') . ' ' . ($row['section'] ?? ''))); ?></strong><span><?php echo (int) $row['current_student_count']; ?> of <?php echo (int) $row['maximum_capacity']; ?> seats filled</span></div>
                                    <span class="badge <?php echo ((float) $row['filled_percent'] >= 90) ? 'warning' : 'info'; ?>"><?php echo $row['filled_percent']; ?>%</span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="report-panel">
                    <div class="panel-header">
                        <div class="panel-title">
                            <span class="section-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 7h-9"/><path d="M14 17H5"/><circle cx="17" cy="17" r="3"/><circle cx="7" cy="7" r="3"/></svg></span>
                            <div><h2>Teacher Workload</h2><p>Assignments grouped by teacher.</p></div>
                        </div>
                    </div>
                    <div class="panel-body workload-stack">
                        <?php if (empty($teacherWorkload)): ?>
                            <div class="table-empty">No teacher workload records found.</div>
                        <?php else: ?>
                            <?php foreach ($teacherWorkload as $row): ?>
                                <div class="workload-row">
                                    <div><strong><?php echo htmlspecialchars($row['name']); ?></strong><span><?php echo (int) $row['subject_count']; ?> subjects assigned</span></div>
                                    <span class="badge info"><?php echo (int) $row['class_count']; ?> classes</span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="report-panel">
                    <div class="panel-header">
                        <div class="panel-title">
                            <span class="section-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></span>
                            <div><h2>Snapshot Insights</h2><p>Operational signals that need attention.</p></div>
                        </div>
                    </div>
                    <div class="panel-body insight-stack">
                        <div class="insight-row"><div><strong><?php echo count($feeDefaulters); ?> priority fee records</strong><span>Top outstanding balances visible below.</span></div><span class="badge danger">Review</span></div>
                        <div class="insight-row"><div><strong><?php echo count($lowAttendance); ?> attendance alerts</strong><span>Students below the attendance threshold.</span></div><span class="badge warning">Watch</span></div>
                        <div class="insight-row"><div><strong><?php echo $activeClasses; ?> active classes</strong><span>Capacity reports are ready for export.</span></div><span class="badge success">Stable</span></div>
                    </div>
                </div>
            </section>

            <section class="report-panel" data-report-section="fees">
                <div class="panel-header">
                    <div class="panel-title">
                        <span class="section-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/></svg></span>
                        <div><h2>Top Fee Defaulters</h2><p>Students with the highest unpaid balances.</p></div>
                    </div>
                    <div class="table-actions hide-print"><button class="btn btn-outline" id="export-fees-table">Export Table</button></div>
                </div>
                <div class="panel-body">
                    <div class="table-wrap">
                        <?php if (empty($feeDefaulters)): ?>
                            <div class="table-empty">No outstanding fee balances found.</div>
                        <?php else: ?>
                            <table class="report-table" id="fee-defaulters-table">
                                <thead><tr><th>Student</th><th>Class</th><th>Phone</th><th>Balance</th></tr></thead>
                                <tbody>
                                    <?php foreach ($feeDefaulters as $row): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                                            <td><?php echo htmlspecialchars(trim(($row['class_name'] ?? '') . ' ' . ($row['section'] ?? '')) ?: 'Unassigned'); ?></td>
                                            <td><?php echo htmlspecialchars($row['phone'] ?? '-'); ?></td>
                                            <td><span class="money"><?php echo reportCurrency($row['balance']); ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <section class="report-panel" data-report-section="attendance">
                <div class="panel-header">
                    <div class="panel-title">
                        <span class="section-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 2v20"/><path d="M14 2v20"/><path d="M4 7h16"/><path d="M4 17h16"/></svg></span>
                        <div><h2>Low Attendance Students</h2><p>Students below 75% attendance with adequate records.</p></div>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="table-wrap">
                        <?php if (empty($lowAttendance)): ?>
                            <div class="table-empty">No students below 75% attendance with enough records.</div>
                        <?php else: ?>
                            <table class="report-table" id="attendance-alert-table">
                                <thead><tr><th>Student</th><th>Class</th><th>Attendance</th><th>Records</th></tr></thead>
                                <tbody>
                                    <?php foreach ($lowAttendance as $row): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                                            <td><?php echo htmlspecialchars(trim(($row['class_name'] ?? '') . ' ' . ($row['section'] ?? '')) ?: 'Unassigned'); ?></td>
                                            <td><span class="badge warning"><?php echo $row['percentage']; ?>%</span></td>
                                            <td><?php echo $row['marked_days']; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        </div>
    </main>
</div>
<script>
    const attendanceTrendData = <?php echo json_encode($attendanceTrend); ?>;
    const feeChartData = <?php echo json_encode($classFeeChart); ?>;

    function formatReportMoney(amount) {
        return `Rs. ${Number(amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    }

    function buildTrendChart(data) {
        const container = document.getElementById('attendance-trend');
        const rangeLabel = document.getElementById('attendance-range-label');
        container.innerHTML = '';
        if (!data.length) {
            container.innerHTML = '<div class="table-empty">Not enough attendance records for the selected period.</div>';
            return;
        }

        data.forEach(item => {
            const marked = Number(item.marked_count) || 0;
            const present = Number(item.present_count) || 0;
            const ratio = marked ? Math.round((present / marked) * 100) : 0;
            const row = document.createElement('div');
            row.className = 'chart-row';
            row.innerHTML = `
                <div class="chart-row-head">
                    <span>${item.date}</span>
                    <span>${ratio}%</span>
                </div>
                <div class="chart-bar-wrap"><div class="chart-bar-inner" style="width: ${Math.max(4, ratio)}%;"></div></div>
                <div class="chart-subtext"><span>${present}/${marked} present</span><span>Student attendance</span></div>
            `;
            container.appendChild(row);
        });

        const firstDate = new Date(data[0].date);
        const lastDate = new Date(data[data.length - 1].date);
        rangeLabel.textContent = `Date range: ${firstDate.toLocaleDateString(undefined, { month: 'short', day: 'numeric' })} - ${lastDate.toLocaleDateString(undefined, { month: 'short', day: 'numeric' })}`;
    }

    function buildFeeChart(data) {
        const container = document.getElementById('fee-due-chart');
        container.innerHTML = '';
        if (!data.length) {
            container.innerHTML = '<div class="table-empty">No fee due data available.</div>';
            return;
        }
        const maxDue = Math.max(...data.map(item => Number(item.due_amount) || 1));
        data.forEach(item => {
            const label = item.section ? `${item.class_name} ${item.section}` : item.class_name;
            const width = maxDue ? Math.max(12, Math.round((Number(item.due_amount) / maxDue) * 100)) : 12;
            const row = document.createElement('div');
            row.className = 'chart-row';
            row.innerHTML = `
                <div class="chart-row-head">
                    <span>${label}</span>
                    <span>${formatReportMoney(item.due_amount)}</span>
                </div>
                <div class="chart-bar-wrap"><div class="chart-bar-inner" style="width:${width}%; background: linear-gradient(90deg, var(--warning), var(--primary));"></div></div>
                <div class="chart-subtext"><span>Outstanding class dues</span><span>${Math.round(width)}% of top due</span></div>
            `;
            container.appendChild(row);
        });
    }

    function exportTableToCSV(tableId, filename) {
        const table = document.getElementById(tableId);
        if (!table) return;
        const rows = Array.from(table.querySelectorAll('tr'));
        const csv = rows.map(row => {
            return Array.from(row.querySelectorAll('th, td')).map(cell => '"' + cell.innerText.replace(/"/g, '""') + '"').join(',');
        }).join('\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    function bindClick(id, handler) {
        const element = document.getElementById(id);
        if (element) element.addEventListener('click', handler);
    }

    function applyReportScope(scope) {
        document.querySelectorAll('[data-report-section]').forEach(section => {
            section.style.display = scope === 'all' || section.dataset.reportSection === scope ? '' : 'none';
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        buildTrendChart(attendanceTrendData);
        buildFeeChart(feeChartData);

        bindClick('export-fees-table', () => exportTableToCSV('fee-defaulters-table', 'fee-defaulters.csv'));
        bindClick('export-fee-defaulters', () => exportTableToCSV('fee-defaulters-table', 'fee-defaulters.csv'));
        bindClick('export-low-attendance', () => exportTableToCSV('attendance-alert-table', 'low-attendance-students.csv'));
        bindClick('download-summary', () => window.print());
        bindClick('print-report', () => window.print());

        const reportType = document.getElementById('report-type');
        if (reportType) {
            reportType.addEventListener('change', event => applyReportScope(event.target.value));
        }
    });
</script>
</body>
</html>

