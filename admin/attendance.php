<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'admin') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Attendance Reports";

// Get filter parameters
$reportType = $_GET['type'] ?? 'daily';
$selectedClass = $_GET['class'] ?? '';
$selectedDate = $_GET['date'] ?? date('Y-m-d');
$selectedMonth = $_GET['month'] ?? date('Y-m');

// Get all classes
$classesResult = $conn->query("SELECT DISTINCT class_level FROM students WHERE class_level IS NOT NULL AND class_level != '' ORDER BY class_level");
$classes = [];
while ($class = $classesResult->fetch_assoc()) {
    $classes[] = $class['class_level'];
}

// Daily Report Data
$dailyStats = [];
$studentAttendance = [];
if ($reportType === 'daily' && !empty($selectedClass)) {
    // Get attendance stats for the day
    $statsQuery = $conn->prepare("SELECT a.status, COUNT(*) as count 
                                FROM attendance a 
                                JOIN students s ON a.user_id = s.user_id 
                                WHERE a.date = ? AND s.class_level = ? AND a.user_type = 'student'
                                GROUP BY a.status");
    $statsQuery->bind_param("ss", $selectedDate, $selectedClass);
    $statsQuery->execute();
    $statsResult = $statsQuery->get_result();
    while ($row = $statsResult->fetch_assoc()) {
        $dailyStats[$row['status']] = $row['count'];
    }
    $statsQuery->close();
    
    // Get detailed student attendance
    $studentQuery = $conn->prepare("SELECT s.id, s.user_id, s.gr_number, u.name, a.status, a.remarks 
                                   FROM students s 
                                   JOIN users u ON s.user_id = u.id 
                                   LEFT JOIN attendance a ON a.user_id = s.user_id AND a.date = ?
                                   WHERE s.class_level = ? AND u.status = 'active'
                                   ORDER BY u.name");
    $studentQuery->bind_param("ss", $selectedDate, $selectedClass);
    $studentQuery->execute();
    $studentAttendance = $studentQuery->get_result();
    $studentQuery->close();
}

// Monthly Report Data
$monthlyStats = [];
$lowAttendanceStudents = [];
if ($reportType === 'monthly' && !empty($selectedClass)) {
    $startDate = $selectedMonth . '-01';
    $endDate = date('Y-m-t', strtotime($startDate));
    
    // Get monthly summary by status
    $monthlyQuery = $conn->prepare("SELECT a.status, COUNT(*) as count 
                                   FROM attendance a 
                                   JOIN students s ON a.user_id = s.user_id 
                                   WHERE a.date BETWEEN ? AND ? AND s.class_level = ? AND a.user_type = 'student'
                                   GROUP BY a.status");
    $monthlyQuery->bind_param("sss", $startDate, $endDate, $selectedClass);
    $monthlyQuery->execute();
    $monthlyResult = $monthlyQuery->get_result();
    while ($row = $monthlyResult->fetch_assoc()) {
        $monthlyStats[$row['status']] = $row['count'];
    }
    $monthlyQuery->close();
    
    // Get working days count
    $workingDaysQuery = $conn->prepare("SELECT COUNT(DISTINCT date) as working_days 
                                       FROM attendance 
                                       WHERE date BETWEEN ? AND ? AND user_type = 'student'");
    $workingDaysQuery->bind_param("ss", $startDate, $endDate);
    $workingDaysQuery->execute();
    $workingDaysResult = $workingDaysQuery->get_result();
    $workingDays = $workingDaysResult->fetch_assoc()['working_days'] ?? 0;
    $workingDaysQuery->close();
    
    // Get students with low attendance (< 75%)
    $lowAttendanceQuery = $conn->prepare("SELECT s.user_id, u.name, s.gr_number,
                                               COUNT(CASE WHEN a.status = 'present' THEN 1 END) as present_count,
                                               COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent_count,
                                               COUNT(CASE WHEN a.status = 'leave' THEN 1 END) as leave_count,
                                               COUNT(CASE WHEN a.status = 'half_day' THEN 1 END) as half_day_count,
                                               COUNT(a.id) as total_days
                                        FROM students s 
                                        JOIN users u ON s.user_id = u.id 
                                        LEFT JOIN attendance a ON a.user_id = s.user_id 
                                            AND a.date BETWEEN ? AND ? AND a.user_type = 'student'
                                        WHERE s.class_level = ? AND u.status = 'active'
                                        GROUP BY s.user_id
                                        HAVING (COUNT(CASE WHEN a.status = 'present' THEN 1 END) * 100.0 / NULLIF(COUNT(a.id), 0)) < 75
                                           OR COUNT(a.id) = 0
                                        ORDER BY total_days ASC, present_count ASC");
    $lowAttendanceQuery->bind_param("sss", $startDate, $endDate, $selectedClass);
    $lowAttendanceQuery->execute();
    $lowAttendanceStudents = $lowAttendanceQuery->get_result();
    $lowAttendanceQuery->close();
    
    // Get all students for monthly summary
    $allStudentsQuery = $conn->prepare("SELECT s.user_id, u.name, s.gr_number,
                                               COUNT(CASE WHEN a.status = 'present' THEN 1 END) as present_count,
                                               COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent_count,
                                               COUNT(CASE WHEN a.status = 'leave' THEN 1 END) as leave_count,
                                               COUNT(CASE WHEN a.status = 'half_day' THEN 1 END) as half_day_count,
                                               COUNT(a.id) as total_marked
                                        FROM students s 
                                        JOIN users u ON s.user_id = u.id 
                                        LEFT JOIN attendance a ON a.user_id = s.user_id 
                                            AND a.date BETWEEN ? AND ? AND a.user_type = 'student'
                                        WHERE s.class_level = ? AND u.status = 'active'
                                        GROUP BY s.user_id
                                        ORDER BY u.name");
    $allStudentsQuery->bind_param("sss", $startDate, $endDate, $selectedClass);
    $allStudentsQuery->execute();
    $allStudents = $allStudentsQuery->get_result();
    $allStudentsQuery->close();
}

// Calculate percentages for monthly view
function calculatePercentage($count, $total) {
    if ($total == 0) return 0;
    return round(($count / $total) * 100, 1);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | School ERP</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
    <style>
        .report-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
        }
        
        .report-tab {
            padding: 0.75rem 1.5rem;
            border-radius: var(--radius);
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            color: var(--text-muted);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .report-tab:hover {
            background: var(--bg-body);
            color: var(--text-main);
        }
        
        .report-tab.active {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border-color: transparent;
        }
        
        .filters-bar {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            align-items: end;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .filter-group label {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-muted);
        }
        
        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .stat-box {
            background: var(--bg-card);
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .stat-box-icon {
            width: 56px;
            height: 56px;
            border-radius: var(--radius);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .stat-box-icon.present {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }
        
        .stat-box-icon.absent {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }
        
        .stat-box-icon.leave {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }
        
        .stat-box-icon.half_day {
            background: rgba(14, 165, 233, 0.1);
            color: var(--info);
        }
        
        .stat-box-info {
            display: flex;
            flex-direction: column;
        }
        
        .stat-box-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-main);
        }
        
        .stat-box-label {
            font-size: 0.875rem;
            color: var(--text-muted);
        }
        
        .attendance-table {
            width: 100%;
            border-collapse: collapse;
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow);
        }
        
        .attendance-table th,
        .attendance-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }
        
        .attendance-table th {
            background: var(--bg-body);
            font-weight: 600;
            color: var(--text-muted);
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .attendance-table tr:hover {
            background: var(--bg-body);
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.375rem 0.75rem;
            border-radius: 2rem;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-badge.present {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }
        
        .status-badge.absent {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }
        
        .status-badge.leave {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }
        
        .status-badge.half_day {
            background: rgba(14, 165, 233, 0.1);
            color: var(--info);
        }
        
        .status-badge.unmarked {
            background: var(--bg-body);
            color: var(--text-muted);
        }
        
        .progress-bar {
            width: 100%;
            height: 8px;
            background: var(--bg-body);
            border-radius: 4px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 0.3s ease;
        }
        
        .progress-fill.high {
            background: var(--success);
        }
        
        .progress-fill.medium {
            background: var(--warning);
        }
        
        .progress-fill.low {
            background: var(--danger);
        }
        
        .alert-warning {
            background: rgba(245, 158, 11, 0.1);
            border: 1px solid rgba(245, 158, 11, 0.2);
            color: var(--warning);
            padding: 1rem 1.5rem;
            border-radius: var(--radius);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--text-muted);
        }
        
        .percentage-display {
            font-weight: 600;
            font-size: 1rem;
        }
        
        .percentage-display.high {
            color: var(--success);
        }
        
        .percentage-display.medium {
            color: var(--warning);
        }
        
        .percentage-display.low {
            color: var(--danger);
        }
        
        @media (max-width: 768px) {
            .stats-overview {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .stat-box {
                padding: 1rem;
            }
            
            .stat-box-icon {
                width: 40px;
                height: 40px;
            }
            
            .stat-box-value {
                font-size: 1.5rem;
            }
            
            .hide-mobile {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <!-- Report Type Tabs -->
            <div class="report-tabs">
                <a href="?type=daily<?php echo !empty($selectedClass) ? '&class='.urlencode($selectedClass) : ''; ?>" 
                   class="report-tab <?php echo $reportType === 'daily' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                        <line x1="16" x2="16" y1="2" y2="6"/>
                        <line x1="8" x2="8" y1="2" y2="6"/>
                        <line x1="3" x2="21" y1="10" y2="10"/>
                    </svg>
                    Daily Report
                </a>
                <a href="?type=monthly<?php echo !empty($selectedClass) ? '&class='.urlencode($selectedClass) : ''; ?>" 
                   class="report-tab <?php echo $reportType === 'monthly' ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                        <line x1="16" x2="16" y1="2" y2="6"/>
                        <line x1="8" x2="8" y1="2" y2="6"/>
                        <line x1="3" x2="21" y1="10" y2="10"/>
                        <path d="M8 14h.01"/>
                        <path d="M12 14h.01"/>
                        <path d="M16 14h.01"/>
                        <path d="M8 18h.01"/>
                        <path d="M12 18h.01"/>
                        <path d="M16 18h.01"/>
                    </svg>
                    Monthly Report
                </a>
            </div>
            
            <!-- Filters -->
            <div class="card">
                <form method="GET" class="filters-bar">
                    <input type="hidden" name="type" value="<?php echo $reportType; ?>">
                    
                    <div class="filter-group">
                        <label>Select Class</label>
                        <select name="class" class="input-control" onchange="this.form.submit()">
                            <option value="">-- Select Class --</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo htmlspecialchars($class); ?>" <?php echo $selectedClass == $class ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <?php if ($reportType === 'daily'): ?>
                        <div class="filter-group">
                            <label>Select Date</label>
                            <input type="date" name="date" class="input-control" value="<?php echo $selectedDate; ?>" 
                                   max="<?php echo date('Y-m-d'); ?>" onchange="this.form.submit()">
                        </div>
                    <?php else: ?>
                        <div class="filter-group">
                            <label>Select Month</label>
                            <input type="month" name="month" class="input-control" value="<?php echo $selectedMonth; ?>" 
                                   max="<?php echo date('Y-m'); ?>" onchange="this.form.submit()">
                        </div>
                    <?php endif; ?>
                </form>
            </div>
            
            <?php if (empty($selectedClass)): ?>
                <div class="card">
                    <div class="empty-state">
                        <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                        </svg>
                        <h3>Select a Class</h3>
                        <p>Choose a class from the dropdown above to view attendance reports.</p>
                    </div>
                </div>
            <?php elseif ($reportType === 'daily'): ?>
                <!-- Daily Report -->
                <div class="stats-overview">
                    <div class="stat-box">
                        <div class="stat-box-icon present">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                            </svg>
                        </div>
                        <div class="stat-box-info">
                            <span class="stat-box-value"><?php echo $dailyStats['present'] ?? 0; ?></span>
                            <span class="stat-box-label">Present</span>
                        </div>
                    </div>
                    
                    <div class="stat-box">
                        <div class="stat-box-icon absent">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/><line x1="15" x2="9" y1="9" y2="15"/><line x1="9" x2="15" y1="9" y2="15"/>
                            </svg>
                        </div>
                        <div class="stat-box-info">
                            <span class="stat-box-value"><?php echo $dailyStats['absent'] ?? 0; ?></span>
                            <span class="stat-box-label">Absent</span>
                        </div>
                    </div>
                    
                    <div class="stat-box">
                        <div class="stat-box-icon leave">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v15.5a2.5 2.5 0 0 1-2.5 2.5H6.5a2.5 2.5 0 0 1-0-2"/>
                                <path d="M12 6v13"/><path d="M16 6v13"/>
                            </svg>
                        </div>
                        <div class="stat-box-info">
                            <span class="stat-box-value"><?php echo $dailyStats['leave'] ?? 0; ?></span>
                            <span class="stat-box-label">On Leave</span>
                        </div>
                    </div>
                    
                    <div class="stat-box">
                        <div class="stat-box-icon half_day">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                            </svg>
                        </div>
                        <div class="stat-box-info">
                            <span class="stat-box-value"><?php echo $dailyStats['half_day'] ?? 0; ?></span>
                            <span class="stat-box-label">Half Day</span>
                        </div>
                    </div>
                </div>
                
                <!-- Daily Attendance Table -->
                <div class="card" style="padding: 0; overflow: hidden;">
                    <table class="attendance-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Student</th>
                                <th>GR Number</th>
                                <th>Status</th>
                                <th class="hide-mobile">Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $counter = 1;
                            if ($studentAttendance && $studentAttendance->num_rows > 0):
                                $studentAttendance->data_seek(0);
                                while ($student = $studentAttendance->fetch_assoc()):
                                    $status = $student['status'] ?? 'unmarked';
                            ?>
                                <tr>
                                    <td><?php echo $counter++; ?></td>
                                    <td>
                                        <div style="font-weight: 600;"><?php echo htmlspecialchars($student['name']); ?></div>
                                    </td>
                                    <td><?php echo htmlspecialchars($student['gr_number']); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $status; ?>">
                                            <?php echo $status === 'unmarked' ? 'Not Marked' : ucfirst(str_replace('_', ' ', $status)); ?>
                                        </span>
                                    </td>
                                    <td class="hide-mobile">
                                        <?php echo $student['remarks'] ? htmlspecialchars($student['remarks']) : '-'; ?>
                                    </td>
                                </tr>
                            <?php 
                                endwhile;
                            else:
                            ?>
                                <tr>
                                    <td colspan="5">
                                        <div class="empty-state">
                                            <h3>No Students Found</h3>
                                            <p>No active students found in this class.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php else: ?>
                <!-- Monthly Report -->
                <?php if ($lowAttendanceStudents && $lowAttendanceStudents->num_rows > 0): ?>
                    <div class="alert-warning">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                            <line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/>
                        </svg>
                        <div>
                            <strong>Low Attendance Alert:</strong> 
                            <?php echo $lowAttendanceStudents->num_rows; ?> student(s) have attendance below 75% this month.
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="stats-overview">
                    <div class="stat-box">
                        <div class="stat-box-icon present">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                            </svg>
                        </div>
                        <div class="stat-box-info">
                            <span class="stat-box-value"><?php echo $monthlyStats['present'] ?? 0; ?></span>
                            <span class="stat-box-label">Total Present</span>
                        </div>
                    </div>
                    
                    <div class="stat-box">
                        <div class="stat-box-icon absent">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/><line x1="15" x2="9" y1="9" y2="15"/><line x1="9" x2="15" y1="9" y2="15"/>
                            </svg>
                        </div>
                        <div class="stat-box-info">
                            <span class="stat-box-value"><?php echo $monthlyStats['absent'] ?? 0; ?></span>
                            <span class="stat-box-label">Total Absent</span>
                        </div>
                    </div>
                    
                    <div class="stat-box">
                        <div class="stat-box-icon" style="background: rgba(99, 102, 241, 0.1); color: var(--primary);">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                            </svg>
                        </div>
                        <div class="stat-box-info">
                            <span class="stat-box-value"><?php echo isset($allStudents) ? $allStudents->num_rows : 0; ?></span>
                            <span class="stat-box-label">Total Students</span>
                        </div>
                    </div>
                    
                    <div class="stat-box">
                        <div class="stat-box-icon" style="background: rgba(168, 85, 247, 0.1); color: var(--secondary);">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/>
                            </svg>
                        </div>
                        <div class="stat-box-info">
                            <span class="stat-box-value"><?php echo $workingDays; ?></span>
                            <span class="stat-box-label">Working Days</span>
                        </div>
                    </div>
                </div>
                
                <!-- Monthly Attendance Summary -->
                <div class="card" style="padding: 0; overflow: hidden;">
                    <table class="attendance-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Student</th>
                                <th>GR Number</th>
                                <th>Present</th>
                                <th>Absent</th>
                                <th>Leave</th>
                                <th>Half Day</th>
                                <th>Attendance %</th>
                                <th>Progress</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $counter = 1;
                            if (isset($allStudents) && $allStudents->num_rows > 0):
                                $allStudents->data_seek(0);
                                while ($student = $allStudents->fetch_assoc()):
                                    $totalMarked = $student['total_marked'] ?? 0;
                                    $presentCount = $student['present_count'] ?? 0;
                                    $percentage = $totalMarked > 0 ? calculatePercentage($presentCount, $totalMarked) : 0;
                                    $progressClass = $percentage >= 75 ? 'high' : ($percentage >= 50 ? 'medium' : 'low');
                                    $percentageClass = $percentage >= 75 ? 'high' : ($percentage >= 50 ? 'medium' : 'low');
                            ?>
                                <tr>
                                    <td><?php echo $counter++; ?></td>
                                    <td>
                                        <div style="font-weight: 600;"><?php echo htmlspecialchars($student['name']); ?></div>
                                    </td>
                                    <td><?php echo htmlspecialchars($student['gr_number']); ?></td>
                                    <td><?php echo $student['present_count'] ?? 0; ?></td>
                                    <td><?php echo $student['absent_count'] ?? 0; ?></td>
                                    <td><?php echo $student['leave_count'] ?? 0; ?></td>
                                    <td><?php echo $student['half_day_count'] ?? 0; ?></td>
                                    <td class="percentage-display <?php echo $percentageClass; ?>">
                                        <?php echo $percentage; ?>%
                                    </td>
                                    <td>
                                        <div class="progress-bar">
                                            <div class="progress-fill <?php echo $progressClass; ?>" style="width: <?php echo $percentage; ?>%"></div>
                                        </div>
                                    </td>
                                </tr>
                            <?php 
                                endwhile;
                            else:
                            ?>
                                <tr>
                                    <td colspan="9">
                                        <div class="empty-state">
                                            <h3>No Data Available</h3>
                                            <p>No attendance records found for this month and class.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
