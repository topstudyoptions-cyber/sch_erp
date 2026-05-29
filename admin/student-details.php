<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'registrar') {
    header("Location: /sch_erp/index.php");
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: students.php");
    exit();
}

$studentId = intval($_GET['id']);

// Get student details with all related info
$stmt = $conn->prepare("SELECT s.*, u.name, u.email, u.phone as user_phone, u.status as user_status, u.created_at as user_created,
                       c.class_name, c.section, c.class_level, c.academic_year,
                       t.id as teacher_id, tu.name as class_teacher_name
                       FROM students s 
                       JOIN users u ON s.user_id = u.id 
                       LEFT JOIN classes c ON s.class_id = c.class_id
                       LEFT JOIN teachers t ON c.class_teacher_id = t.id
                       LEFT JOIN users tu ON t.user_id = tu.id
                       WHERE s.id = ?");
$stmt->bind_param("i", $studentId);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
    header("Location: students.php");
    exit();
}

// Get attendance summary
$attendanceStmt = $conn->prepare("SELECT 
    COUNT(*) as total_days,
    SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
    SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
    SUM(CASE WHEN status = 'leave' THEN 1 ELSE 0 END) as leave_days
    FROM attendance WHERE user_id = ? AND user_type = 'student'");
$attendanceStmt->bind_param("i", $student['user_id']);
$attendanceStmt->execute();
$attendance = $attendanceStmt->get_result()->fetch_assoc();
$attendanceStmt->close();

// Guard against missing attendance rows
if (!$attendance) {
    $attendance = [
        'total_days' => 0,
        'present_days' => 0,
        'absent_days' => 0,
        'leave_days' => 0
    ];
}

$attendance['percentage'] = ($attendance['total_days'] ?? 0) > 0
    ? round((($attendance['present_days'] ?? 0) / ($attendance['total_days'] ?? 1)) * 100, 1)
    : 0;


// Get fee details
$feeStmt = $conn->prepare("SELECT sf.*, fs.fee_type, fs.amount as original_amount
                          FROM student_fees sf
                          JOIN fee_structures fs ON sf.fee_structure_id = fs.id
                          WHERE sf.student_id = ?
                          ORDER BY fs.fee_type");
$feeStmt->bind_param("i", $studentId);
$feeStmt->execute();
$fees = $feeStmt->get_result();
$feeStmt->close();

// Calculate fee totals
$feeTotal = 0;
$feePaid = 0;
$feeBalance = 0;

$fees->data_seek(0);
while ($fee = $fees->fetch_assoc()) {
    $feeTotal += $fee['total_amount'];
    $feePaid += $fee['paid_amount'];
    $feeBalance += $fee['balance_amount'];
}
$fees->data_seek(0);

// Get documents
$docStmt = $conn->prepare("SELECT * FROM documents WHERE student_id = ?");
$docStmt->bind_param("i", $studentId);
$docStmt->execute();
$documents = $docStmt->get_result();
$docStmt->close();


$page_title = "Student Profile - " . $student['name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | School ERP</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
    <style>
        .profile-container { padding: 1.5rem; max-width: none; width: 100%; margin: 0; box-sizing: border-box; min-width: 0; }
        .dashboard-layout,
        .app-content { overflow-x: hidden; min-width: 0; }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--primary);
            text-decoration: none;
            margin-bottom: 1.5rem;
            font-weight: 500;
        }
        
        .profile-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            border-radius: var(--radius-lg);
            padding: 2rem;
            color: white;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
            flex-wrap: wrap;
            max-width: 100%;
            min-width: 0;
            box-sizing: border-box;
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary);
            flex-shrink: 0;
        }
        
        .profile-info { flex: 1; min-width: 0; }
        
        .profile-name {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            overflow-wrap: anywhere;
        }
        
        .profile-meta {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            opacity: 0.9;
            min-width: 0;
        }

        .profile-meta span {
            min-width: 0;
            word-break: break-word;
        }
        
        .profile-actions {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
            min-width: 0;
        }
        
        .profile-actions .btn {
            background: white;
            color: var(--primary);
            border: none;
            white-space: nowrap;
            min-width: 0;
        }
        
        .profile-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.5rem;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }
        
        .info-card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
            min-width: 0;
            overflow: hidden;
        }
        
        .info-card-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1.25rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid var(--border-color);
            min-width: 0;
        }
        
        .info-card-icon {
            width: 40px;
            height: 40px;
            border-radius: var(--radius);
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .info-card-title {
            font-size: 1.125rem;
            font-weight: 600;
            min-width: 0;
            overflow-wrap: anywhere;
        }
        
        .info-list {
            display: flex;
            flex-direction: column;
            gap: 0.875rem;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.35rem;
            min-width: 0;
            width: 100%;
        }
        
        .info-item span {
            min-width: 0;
            word-break: break-word;
        }
        
        .info-label {
            color: var(--text-muted);
            font-size: 0.875rem;
            flex: 0 0 auto;
        }
        
        .info-value {
            font-weight: 500;
            color: var(--text-main);
            min-width: 0;
            max-width: 100%;
            overflow-wrap: anywhere;
            word-break: break-word;
            text-align: right;
        }
        
        .attendance-chart {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .attendance-stat {
            text-align: center;
            flex: 1;
            min-width: 0;
        }
        
        .attendance-number {
            font-size: 1.5rem;
            font-weight: 700;
        }
        
        .attendance-label {
            font-size: 0.75rem;
            color: var(--text-muted);
        }
        
        .fee-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.875rem;
            min-width: 560px;
        }
        
        .fee-table th,
        .fee-table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
            white-space: nowrap;
        }
        
        .fee-table th {
            font-weight: 600;
            color: var(--text-muted);
        }
        
        .status-badge {
            display: inline-flex;
            padding: 0.25rem 0.75rem;
            border-radius: 2rem;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-badge.paid { background: rgba(16, 185, 129, 0.1); color: var(--success); }
        .status-badge.partial { background: rgba(245, 158, 11, 0.1); color: var(--warning); }
        .status-badge.pending { background: rgba(239, 68, 68, 0.1); color: var(--danger); }
        .status-badge.active { background: rgba(16, 185, 129, 0.1); color: var(--success); }
        .status-badge.inactive { background: rgba(100, 116, 139, 0.1); color: var(--text-muted); }
        
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            max-width: 100%;
            width: 100%;
            min-width: 0;
        }
        
        @media (max-width: 1024px) {
            .profile-container {
                padding: 1rem;
                margin: 0 auto;
            }

            .app-content {
                width: 100% !important;
                margin-left: 0 !important;
            }

            .profile-grid {
                grid-template-columns: 1fr !important;
                gap: 1rem;
            }

            .profile-grid > .info-card,
            .info-card {
                grid-column: 1 / -1 !important;
                width: 100% !important;
                max-width: 100% !important;
                min-width: 0 !important;
            }

            .profile-header {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
            }

            .profile-meta {
                justify-content: center;
                width: 100%;
            }

            .profile-actions {
                width: 100%;
                justify-content: center;
            }

            .profile-avatar {
                margin: 0 auto;
            }
        }

        @media (min-width: 1025px) {
            .dashboard-layout {
                display: block !important;
                width: 100%;
                min-height: 100vh;
            }

            .app-sidebar {
                width: 280px !important;
                flex: 0 0 280px !important;
                position: fixed !important;
                left: 0 !important;
                top: 0 !important;
                height: 100vh !important;
                transform: translateX(0) !important;
                margin-right: 0 !important;
                z-index: 1001 !important;
            }

            .app-sidebar.closed {
                transform: translateX(-100%) !important;
            }

            .app-sidebar.open {
                transform: translateX(0) !important;
            }

            .app-content {
                display: block !important;
                margin-left: 280px !important;
                width: calc(100vw - 280px) !important;
                max-width: calc(100vw - 280px) !important;
                min-height: 100vh;
                padding: 1rem 1rem 2rem !important;
                flex: none !important;
            }

            .app-content.expanded {
                margin-left: 0 !important;
                width: 100vw !important;
                max-width: 100vw !important;
            }

            .profile-container {
                max-width: none;
                width: 100%;
                padding: 0 0 2rem;
                margin-left: 0;
                margin-right: auto;
            }

            .profile-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 1.25rem;
                align-items: start;
            }

            .profile-grid > .info-card[style*="grid-column"] {
                grid-column: 1 / -1 !important;
            }
        }

        @media (max-width: 768px) {
            .profile-grid {
                grid-template-columns: 1fr !important;
                gap: 1rem;
            }

            .profile-meta {
                justify-content: center;
            }

            .info-card {
                min-width: 0;
                width: 100%;
                padding: 1.25rem;
                grid-column: 1 / -1 !important;
            }
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            
            .profile-avatar {
                width: 80px;
                height: 80px;
                font-size: 2rem;
            }
            
            .profile-actions {
                width: 100%;
                justify-content: center;
            }

            .profile-actions .btn {
                flex: 1 1 140px;
                justify-content: center;
            }
            
            .info-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.35rem;
                padding: 0.15rem 0;
            }

            .info-label {
                font-size: 0.78rem;
            }

            .info-value {
                width: 100%;
                text-align: left;
                line-height: 1.45;
            }
            
            .attendance-chart {
                flex-direction: column;
                gap: 0.75rem;
            }
            
            .attendance-stat {
                width: 100%;
                padding: 0.75rem;
                border: 1px solid var(--border-color);
                border-radius: var(--radius);
                background: var(--bg-body);
            }
            
            .info-card {
                padding: 1.25rem;
            }
        }
        
        @media (max-width: 540px) {
            .profile-container {
                padding: 0.75rem;
            }

            .profile-header {
                padding: 1.25rem;
                border-radius: var(--radius);
            }

            .profile-name {
                font-size: 1.35rem;
            }

            .profile-meta {
                gap: 0.4rem;
                flex-direction: column;
            }
            
            .profile-meta {
                justify-content: center;
            }
            
            .info-card {
                padding: 1rem;
                border-radius: var(--radius);
            }

            .info-card-header {
                align-items: flex-start;
                gap: 0.65rem;
                margin-bottom: 1rem;
            }

            .info-card-icon {
                width: 34px;
                height: 34px;
                border-radius: 10px;
                flex-shrink: 0;
            }

            .info-card-title {
                font-size: 1rem;
            }

            .fee-table {
                min-width: 100%;
                font-size: 0.8rem;
            }

            .table-responsive {
                overflow-x: visible;
            }

            .fee-table,
            .fee-table thead,
            .fee-table tbody,
            .fee-table tr,
            .fee-table th,
            .fee-table td {
                display: block;
                width: 100%;
            }

            .fee-table thead {
                display: none;
            }

            .fee-table tr {
                width: 100%;
                max-width: 320px;
                margin: 0 auto 0.85rem;
                padding: 1rem;
                border: 1px solid var(--border-color);
                border-radius: var(--radius);
                background: var(--bg-body);
            }

            .fee-table tr:last-child {
                margin-bottom: 0;
            }

            .fee-table td {
                display: flex;
                flex-direction: column;
                justify-content: center;
                align-items: center;
                gap: 0.25rem;
                padding: 0.65rem 0;
                border-bottom: 1px solid var(--border-color);
                white-space: normal;
                overflow-wrap: anywhere;
                text-align: center;
            }

            .fee-table td:last-child {
                border-bottom: 0;
            }

            .fee-table td::before {
                color: var(--text-muted);
                font-weight: 600;
                text-align: center;
                flex: none;
                width: 100%;
                font-size: 0.72rem;
                letter-spacing: 0.03em;
                text-transform: uppercase;
            }

            .fee-table td:nth-child(1)::before { content: "Fee Type"; }
            .fee-table td:nth-child(2)::before { content: "Total Amount"; }
            .fee-table td:nth-child(3)::before { content: "Paid"; }
            .fee-table td:nth-child(4)::before { content: "Balance"; }
            .fee-table td:nth-child(5)::before { content: "Status"; }

            .fee-table td[colspan] {
                display: block;
                text-align: center !important;
            }

            .fee-table td[colspan]::before {
                content: none;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <div class="profile-container">
                <a href="students.php" class="back-link">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg>
                    Back to Students
                </a>
                
                <!-- Profile Header -->
                <div class="profile-header">
                    <div class="profile-avatar">
                        <?php echo strtoupper(substr($student['name'], 0, 1)); ?>
                    </div>
                    <div class="profile-info">
                        <div class="profile-name"><?php echo htmlspecialchars($student['name']); ?></div>
                        <div class="profile-meta">
                            <span><?php echo $student['gr_number']; ?></span>
                            <span>•</span>
                            <span><?php echo $student['enrollment_number']; ?></span>
                            <span>•</span>
                            <span><?php echo $student['email']; ?></span>
                        </div>
                    </div>
                    <div class="profile-actions">
                        <a href="edit-student.php?id=<?php echo $studentId; ?>" class="btn btn-primary">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/></svg>
                            Edit
                        </a>
                    </div>
                </div>
                
                <!-- Profile Grid -->
                <div class="profile-grid">
                    <!-- Personal Information -->
                    <div class="info-card">
                        <div class="info-card-header">
                            <div class="info-card-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            </div>
                            <h3 class="info-card-title">Personal Information</h3>
                        </div>
                        <div class="info-list">
                            <div class="info-item">
                                <span class="info-label">Gender</span>
                                <span class="info-value"><?php echo $student['gender']; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Date of Birth</span>
                                <span class="info-value"><?php echo $student['dob'] ? date('M d, Y', strtotime($student['dob'])) : 'Not set'; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Phone</span>
                                <span class="info-value"><?php echo $student['user_phone'] ?: 'Not set'; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Address</span>
                                <span class="info-value"><?php echo $student['address'] ? htmlspecialchars($student['address']) : 'Not set'; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Academic Information -->
                    <div class="info-card">
                        <div class="info-card-header">
                            <div class="info-card-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                            </div>
                            <h3 class="info-card-title">Academic Information</h3>
                        </div>
                        <div class="info-list">
                            <div class="info-item">
                                <span class="info-label">Current Class</span>
                                <span class="info-value">
                                    <?php if ($student['class_name']): ?>
                                        <?php echo $student['class_name']; ?> - <?php echo $student['section']; ?>
                                    <?php else: ?>
                                        Not Assigned
                                    <?php endif; ?>
                                </span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Class Level</span>
                                <span class="info-value"><?php echo $student['class_level'] ?: 'Not set'; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Academic Year</span>
                                <span class="info-value"><?php echo $student['academic_year'] ?: 'Not set'; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Class Teacher</span>
                                <span class="info-value"><?php echo $student['class_teacher_name'] ?: 'Not assigned'; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Previous School</span>
                                <span class="info-value"><?php echo $student['previous_school'] ?: 'Not set'; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Parent Information -->
                    <div class="info-card">
                        <div class="info-card-header">
                            <div class="info-card-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            </div>
                            <h3 class="info-card-title">Parent Information</h3>
                        </div>
                        <div class="info-list">
                            <div class="info-item">
                                <span class="info-label">Father's Name</span>
                                <span class="info-value"><?php echo $student['father_name'] ?: 'Not set'; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Mother's Name</span>
                                <span class="info-value"><?php echo $student['mother_name'] ?: 'Not set'; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Attendance Summary -->
                    <div class="info-card">
                        <div class="info-card-header">
                            <div class="info-card-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                            </div>
                            <h3 class="info-card-title">Attendance Summary</h3>
                        </div>
                        <div class="info-list">
                            <div class="info-item">
                                <span class="info-label">Attendance Rate</span>
                                <span class="info-value" style="color: var(--<?php echo $attendance['percentage'] >= 75 ? 'success' : ($attendance['percentage'] >= 60 ? 'warning' : 'danger'); ?>);">
                                    <?php echo $attendance['percentage']; ?>%
                                </span>
                            </div>
                        </div>
                        <div class="attendance-chart">
                            <div class="attendance-stat">
                                <div class="attendance-number" style="color: var(--success);"><?php echo $attendance['present_days']; ?></div>
                                <div class="attendance-label">Present</div>
                            </div>
                            <div class="attendance-stat">
                                <div class="attendance-number" style="color: var(--danger);"><?php echo $attendance['absent_days']; ?></div>
                                <div class="attendance-label">Absent</div>
                            </div>
                            <div class="attendance-stat">
                                <div class="attendance-number" style="color: var(--warning);"><?php echo $attendance['leave_days']; ?></div>
                                <div class="attendance-label">Leave</div>
                            </div>
                            <div class="attendance-stat">
                                <div class="attendance-number"><?php echo $attendance['total_days']; ?></div>
                                <div class="attendance-label">Total</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Fee Status -->
                    <div class="info-card" style="grid-column: span 2;">
                        <div class="info-card-header">
                            <div class="info-card-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                            </div>
                            <h3 class="info-card-title">Fee Details</h3>
                        </div>
                        <div class="table-responsive">
                            <table class="fee-table">
                                <thead>
                                    <tr>
                                        <th>Fee Type</th>
                                        <th>Total Amount</th>
                                        <th>Paid</th>
                                        <th>Balance</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if ($fees->num_rows > 0): ?>
                                    <?php while ($fee = $fees->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo $fee['fee_type']; ?></td>
                                            <td>₹<?php echo number_format($fee['total_amount'], 2); ?></td>
                                            <td>₹<?php echo number_format($fee['paid_amount'], 2); ?></td>
                                            <td>₹<?php echo number_format($fee['balance_amount'], 2); ?></td>
                                            <td>
                                                <span class="status-badge <?php echo $fee['status']; ?>">
                                                    <?php echo ucfirst($fee['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                    <tr style="font-weight: 600; background: var(--bg-body);">
                                        <td>Total</td>
                                        <td>₹<?php echo number_format($feeTotal, 2); ?></td>
                                        <td>₹<?php echo number_format($feePaid, 2); ?></td>
                                        <td>₹<?php echo number_format($feeBalance, 2); ?></td>
                                        <td></td>
                                    </tr>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center; color: var(--text-muted);">No fee records found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        </div>
                    </div>
                    
                    <!-- Account Status -->
                    <div class="info-card">
                        <div class="info-card-header">
                            <div class="info-card-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            </div>
                            <h3 class="info-card-title">Account Status</h3>
                        </div>
                        <div class="info-list">
                            <div class="info-item">
                                <span class="info-label">Admission Status</span>
                                <span class="status-badge <?php echo $student['admission_status']; ?>">
                                    <?php echo ucfirst($student['admission_status']); ?>
                                </span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Account Status</span>
                                <span class="status-badge <?php echo $student['user_status']; ?>">
                                    <?php echo ucfirst($student['user_status']); ?>
                                </span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Member Since</span>
                                <span class="info-value"><?php echo date('M d, Y', strtotime($student['user_created'])); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
<?php $conn->close(); ?>
    </body>
</html>
