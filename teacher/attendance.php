<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'teacher') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Take Attendance";

// Get teacher information
$userId = $_SESSION['user_id'];
$teacherQuery = $conn->prepare("SELECT t.*, u.name FROM teachers t 
                               JOIN users u ON t.user_id = u.id 
                               WHERE t.user_id = ?");
$teacherQuery->bind_param("i", $userId);
$teacherQuery->execute();
$teacherResult = $teacherQuery->get_result();
$teacher = $teacherResult->fetch_assoc();
$teacherQuery->close();

$assignedClass = $teacher['class_assigned'] ?? '';

// Handle attendance submission
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_attendance'])) {
    $date = $_POST['attendance_date'] ?? date('Y-m-d');
    $attendanceData = $_POST['attendance'] ?? [];
    $remarks = $_POST['remarks'] ?? [];
    
    $successCount = 0;
    $errorCount = 0;
    
    foreach ($attendanceData as $studentId => $status) {
        $remark = sanitizeInput($remarks[$studentId] ?? '');
        
        // Check if attendance already exists for this date
        $checkStmt = $conn->prepare("SELECT id FROM attendance WHERE user_id = ? AND date = ?");
        $checkStmt->bind_param("is", $studentId, $date);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows > 0) {
            // Update existing attendance
            $updateStmt = $conn->prepare("UPDATE attendance SET status = ?, remarks = ?, marked_by = ? WHERE user_id = ? AND date = ?");
            $updateStmt->bind_param("sssis", $status, $remark, $userId, $studentId, $date);
            if ($updateStmt->execute()) {
                $successCount++;
            } else {
                $errorCount++;
            }
            $updateStmt->close();
        } else {
            // Insert new attendance
            $insertStmt = $conn->prepare("INSERT INTO attendance (user_id, user_type, date, status, marked_by, remarks) VALUES (?, 'student', ?, ?, ?, ?)");
            $insertStmt->bind_param("issss", $studentId, $date, $status, $userId, $remark);
            if ($insertStmt->execute()) {
                $successCount++;
            } else {
                $errorCount++;
            }
            $insertStmt->close();
        }
        $checkStmt->close();
    }
    
    if ($successCount > 0) {
        logActivity($conn, $userId, "Marked attendance for $successCount students on $date");
        $message = "Attendance saved successfully for $successCount students!";
        $messageType = 'success';
    }
    if ($errorCount > 0) {
        $message = ($message ? $message . " " : "") . "Failed to save $errorCount records.";
        $messageType = 'error';
    }
}

// Get selected date (default today)
$selectedDate = $_GET['date'] ?? date('Y-m-d');
$selectedClass = $_GET['class_id'] ?? '';

// Get all active classes for the dropdown
$classesResult = $conn->query("SELECT class_id, class_name, section FROM classes WHERE status = 'active' ORDER BY class_name, section");
$classes = [];
while ($class = $classesResult->fetch_assoc()) {
    $classes[] = $class;
}

// Get students for selected class
$students = [];
if (!empty($selectedClass)) {
    $studentQuery = $conn->prepare("SELECT s.id, s.user_id, s.gr_number, u.name, u.email 
                                   FROM students s 
                                   JOIN users u ON s.user_id = u.id 
                                   WHERE s.class_id = ? AND u.status = 'active'
                                   ORDER BY u.name");
    $studentQuery->bind_param("i", $selectedClass);
    $studentQuery->execute();
    $students = $studentQuery->get_result();
    $studentQuery->close();
}

// Get existing attendance for the selected date
$existingAttendance = [];
if (!empty($selectedClass) && !empty($selectedDate)) {
    $attendanceQuery = $conn->prepare("SELECT a.user_id, a.status, a.remarks 
                                      FROM attendance a 
                                      JOIN students s ON a.user_id = s.user_id 
                                      WHERE a.date = ? AND s.class_id = ?");
    $attendanceQuery->bind_param("si", $selectedDate, $selectedClass);
    $attendanceQuery->execute();
    $attendanceResult = $attendanceQuery->get_result();
    while ($row = $attendanceResult->fetch_assoc()) {
        $existingAttendance[$row['user_id']] = $row;
    }
    $attendanceQuery->close();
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

        .card-title {
            font-weight: 800;
        }

        .attendance-filters {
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
        
        .student-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .student-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.875rem;
        }
        
        .student-details {
            display: flex;
            flex-direction: column;
        }
        
        .student-name {
            font-weight: 600;
            color: var(--text-main);
        }
        
        .student-gr {
            font-size: 0.75rem;
            color: var(--text-muted);
        }
        
        .status-options {
            display: flex;
            gap: 0.5rem;
        }
        
        .status-radio {
            display: none;
        }
        /* Footer Actions */
        .card-footer {
            padding: 1.25rem 1.5rem;
            background: linear-gradient(180deg, var(--bg-surface) 0%, var(--bg-panel) 100%);
            border-top: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }.status-label:hover {
            background: var(--bg-body);
        }
        
        .status-radio:checked + .status-label.present {
            background: rgba(16, 185, 129, 0.1);
            border-color: var(--success);
            color: var(--success);
        }
        
        .status-radio:checked + .status-label.absent {
            background: rgba(239, 68, 68, 0.1);
            border-color: var(--danger);
            color: var(--danger);
        }
        
        .status-radio:checked + .status-label.leave {
            background: rgba(245, 158, 11, 0.1);
            border-color: var(--warning);
            color: var(--warning);
        }
        
        .status-radio:checked + .status-label.half_day {
            background: rgba(14, 165, 233, 0.1);
            border-color: var(--info);
            color: var(--info);
        }
        
        .remarks-input {
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            padding: 0.625rem 0.875rem;
            font-size: 0.875rem;
            width: 100%;
            max-width: 200px;
            transition: all 0.2s ease;
            font-family: inherit;
            background: var(--bg-surface-strong);
            color: var(--text-main);
        }
        
        .remarks-input:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        .stats-bar {
            display: flex;
            gap: 2rem;
            margin-bottom: 1.5rem;
            padding: 1rem 1.5rem;
            background: var(--bg-card);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        
        .stat-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .stat-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
        }
        
        .stat-dot.present { background: var(--success); }
        .stat-dot.absent { background: var(--danger); }
        .stat-dot.leave { background: var(--warning); }
        .stat-dot.half_day { background: var(--info); }
        
        .stat-count {
            font-weight: 600;
            font-size: 1.25rem;
        }
        
        .stat-label {
            font-size: 0.875rem;
            color: var(--text-muted);
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--text-muted);
        }
        
        .bulk-actions {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            padding: 1rem;
            background: var(--bg-body);
            border-radius: var(--radius);
        }
        
        @media (max-width: 768px) {
            .status-options {
                flex-direction: column;
                gap: 0.25rem;
            }
            
            .status-label {
                padding: 0.375rem 0.75rem;
                font-size: 0.75rem;
            }
            
            .attendance-table th,
            .attendance-table td {
                padding: 0.75rem 0.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <?php if (!empty($message)): ?>
                <div class="alert <?php echo $messageType; ?>" style="margin-bottom: 1.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <?php if ($messageType === 'success'): ?>
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                            <polyline points="22 4 12 14.01 9 11.01"/>
                        <?php else: ?>
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" x2="12" y1="8" y2="12"/>
                            <line x1="12" x2="12.01" y1="16" y2="16"/>
                        <?php endif; ?>
                    </svg>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <!-- Filters -->
            <div class="card">
                <div class="attendance-filters">
                    <div class="filter-group">
                        <label>Select Date</label>
                        <input type="date" id="datePicker" class="input-control" value="<?php echo $selectedDate; ?>" max="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="filter-group">
                        <label>Select Class</label>
                        <select id="classSelect" class="input-control">
                            <option value="">-- Select Class --</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['class_id']; ?>" <?php echo $selectedClass == $class['class_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['class_name'] . ' - Section ' . $class['section']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button onclick="loadAttendance()" class="btn btn-primary" style="height: fit-content;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                        </svg>
                        Load Students
                    </button>
                </div>
            </div>
            
            <?php if (!empty($selectedClass) && $students && $students->num_rows > 0): ?>
                <!-- Live Statistics -->
                <div class="stats-bar" id="statsBar">
                    <div class="stat-item">
                        <div class="stat-dot present"></div>
                        <span class="stat-count" id="countPresent">0</span>
                        <span class="stat-label">Present</span>
                    </div>
                    <div class="stat-item">
                        <div class="stat-dot absent"></div>
                        <span class="stat-count" id="countAbsent">0</span>
                        <span class="stat-label">Absent</span>
                    </div>
                    <div class="stat-item">
                        <div class="stat-dot leave"></div>
                        <span class="stat-count" id="countLeave">0</span>
                        <span class="stat-label">Leave</span>
                    </div>
                    <div class="stat-item">
                        <div class="stat-dot half_day"></div>
                        <span class="stat-count" id="countHalfDay">0</span>
                        <span class="stat-label">Half Day</span>
                    </div>
                    <div class="stat-item" style="margin-left: auto;">
                        <span class="stat-count" id="countTotal"><?php echo $students->num_rows; ?></span>
                        <span class="stat-label">Total Students</span>
                    </div>
                </div>
                
                <!-- Bulk Actions -->
                <div class="bulk-actions">
                    <span style="font-weight: 600;">Mark All As:</span>
                    <button type="button" onclick="markAll('present')" class="btn btn-outline" style="padding: 0.5rem 1rem;">Present</button>
                    <button type="button" onclick="markAll('absent')" class="btn btn-outline" style="padding: 0.5rem 1rem;">Absent</button>
                    <button type="button" onclick="markAll('leave')" class="btn btn-outline" style="padding: 0.5rem 1rem;">Leave</button>
                </div>
                
                <!-- Attendance Form -->
                <form method="POST" id="attendanceForm">
                    <input type="hidden" name="attendance_date" value="<?php echo $selectedDate; ?>">
                    
                    <div class="card" style="padding: 0; overflow: hidden;">
                        <table class="attendance-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Student</th>
                                    <th>GR Number</th>
                                    <th>Status</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $counter = 1;
                                $students->data_seek(0);
                                while ($student = $students->fetch_assoc()): 
                                    $existingStatus = $existingAttendance[$student['user_id']]['status'] ?? 'present';
                                    $existingRemarks = $existingAttendance[$student['user_id']]['remarks'] ?? '';
                                ?>
                                    <tr>
                                        <td><?php echo $counter++; ?></td>
                                        <td>
                                            <div class="student-info">
                                                <div class="student-avatar">
                                                    <?php echo strtoupper(substr($student['name'], 0, 1)); ?>
                                                </div>
                                                <div class="student-details">
                                                    <span class="student-name"><?php echo htmlspecialchars($student['name']); ?></span>
                                                    <span class="student-gr"><?php echo htmlspecialchars($student['email']); ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($student['gr_number']); ?></td>
                                        <td>
                                            <div class="status-options">
                                                <input type="radio" name="attendance[<?php echo $student['user_id']; ?>]" 
                                                       id="present_<?php echo $student['user_id']; ?>" 
                                                       value="present" class="status-radio"
                                                       <?php echo $existingStatus === 'present' ? 'checked' : ''; ?>>
                                                <label for="present_<?php echo $student['user_id']; ?>" class="status-label present">Present</label>
                                                
                                                <input type="radio" name="attendance[<?php echo $student['user_id']; ?>]" 
                                                       id="absent_<?php echo $student['user_id']; ?>" 
                                                       value="absent" class="status-radio"
                                                       <?php echo $existingStatus === 'absent' ? 'checked' : ''; ?>>
                                                <label for="absent_<?php echo $student['user_id']; ?>" class="status-label absent">Absent</label>
                                                
                                                <input type="radio" name="attendance[<?php echo $student['user_id']; ?>]" 
                                                       id="leave_<?php echo $student['user_id']; ?>" 
                                                       value="leave" class="status-radio"
                                                       <?php echo $existingStatus === 'leave' ? 'checked' : ''; ?>>
                                                <label for="leave_<?php echo $student['user_id']; ?>" class="status-label leave">Leave</label>
                                                
                                                <input type="radio" name="attendance[<?php echo $student['user_id']; ?>]" 
                                                       id="halfday_<?php echo $student['user_id']; ?>" 
                                                       value="half_day" class="status-radio"
                                                       <?php echo $existingStatus === 'half_day' ? 'checked' : ''; ?>>
                                                <label for="halfday_<?php echo $student['user_id']; ?>" class="status-label half_day">Half Day</label>
                                            </div>
                                        </td>
                                        <td>
                                            <input type="text" name="remarks[<?php echo $student['user_id']; ?>]" 
                                                   class="remarks-input" placeholder="Optional remarks"
                                                   value="<?php echo htmlspecialchars($existingRemarks); ?>">
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                        <a href="dashboard.php" class="btn btn-outline" style="flex: 1; text-align: center;">Cancel</a>
                        <button type="submit" name="submit_attendance" class="btn btn-primary" style="flex: 1;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                                <polyline points="17 21 17 13 7 13 7 21"/>
                                <polyline points="7 3 7 8 15 8"/>
                            </svg>
                            Save Attendance
                        </button>
                    </div>
                </form>
            <?php elseif (!empty($selectedClass)): ?>
                <div class="card">
                    <div class="empty-state">
                        <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                            <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                        </svg>
                        <h3>No Students Found</h3>
                        <p>There are no active students in <?php echo htmlspecialchars($selectedClass); ?>.</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="empty-state">
                        <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                            <line x1="16" x2="16" y1="2" y2="6"/>
                            <line x1="8" x2="8" y1="2" y2="6"/>
                            <line x1="3" x2="21" y1="10" y2="10"/>
                        </svg>
                        <h3>Select Date and Class</h3>
                        <p>Choose a date and class to load the student list for attendance marking.</p>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>
    
    <script>
        function loadAttendance() {
            const date = document.getElementById('datePicker').value;
            const classLevel = document.getElementById('classSelect').value;
            
            if (!date || !classLevel) {
                alert('Please select both date and class');
                return;
            }
            
            window.location.href = '?date=' + date + '&class_id=' + classId;
        }
        
        function markAll(status) {
            const radios = document.querySelectorAll('.status-radio[value="' + status + '"');
            radios.forEach(radio => radio.checked = true);
            updateStats();
        }
        
        function updateStats() {
            const present = document.querySelectorAll('.status-radio[value="present"]:checked').length;
            const absent = document.querySelectorAll('.status-radio[value="absent"]:checked').length;
            const leave = document.querySelectorAll('.status-radio[value="leave"]:checked').length;
            const halfDay = document.querySelectorAll('.status-radio[value="half_day"]:checked').length;
            
            document.getElementById('countPresent').textContent = present;
            document.getElementById('countAbsent').textContent = absent;
            document.getElementById('countLeave').textContent = leave;
            document.getElementById('countHalfDay').textContent = halfDay;
        }
        
        // Update stats when radio buttons change
        document.querySelectorAll('.status-radio').forEach(radio => {
            radio.addEventListener('change', updateStats);
        });
        
        // Initial stats update
        updateStats();
    </script>
</body>
</html>
