<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'registrar') {
    header("Location: /sch_erp/index.php");
    exit();
}

$classId = $_GET['id'] ?? '';
if (empty($classId) || !is_numeric($classId)) {
    header("Location: /sch_erp/admin/classes.php");
    exit();
}

$page_title = "Class Details";

// Handle bulk actions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add students to class
    if (isset($_POST['add_students']) && !empty($_POST['student_ids'])) {
        $studentIds = $_POST['student_ids'];
        
        // Get class capacity
        $capacityStmt = $conn->prepare("SELECT maximum_capacity, current_student_count FROM classes WHERE class_id = ?");
        $capacityStmt->bind_param("i", $classId);
        $capacityStmt->execute();
        $classCapacity = $capacityStmt->get_result()->fetch_assoc();
        $capacityStmt->close();
        
        $availableSeats = $classCapacity['maximum_capacity'] - $classCapacity['current_student_count'];
        $requestedCount = count($studentIds);
        
        if ($requestedCount > $availableSeats) {
            $message = "Cannot add $requestedCount students. Only $availableSeats seats available.";
            $messageType = 'error';
        } else {
            $successCount = 0;
            $conn->begin_transaction();
            
            try {
                $updateStmt = $conn->prepare("UPDATE students SET class_id = ? WHERE id = ?");
                foreach ($studentIds as $studentId) {
                    $updateStmt->bind_param("ii", $classId, $studentId);
                    if ($updateStmt->execute()) {
                        $successCount++;
                    }
                }
                $updateStmt->close();
                
                // Update student count
                $countStmt = $conn->prepare("UPDATE classes SET current_student_count = 
                    (SELECT COUNT(*) FROM students WHERE class_id = ?) WHERE class_id = ?");
                $countStmt->bind_param("ii", $classId, $classId);
                $countStmt->execute();
                $countStmt->close();
                
                $conn->commit();
                logActivity($conn, $_SESSION['user_id'], "Added $successCount students to class ID: $classId");
                $message = "$successCount student(s) added to class successfully!";
                $messageType = 'success';
            } catch (Exception $e) {
                $conn->rollback();
                $message = "Failed to add students: " . $e->getMessage();
                $messageType = 'error';
            }
        }
    }
    
    // Remove student from class
    if (isset($_POST['remove_student']) && !empty($_POST['student_id'])) {
        $studentId = intval($_POST['student_id']);
        
        $removeStmt = $conn->prepare("UPDATE students SET class_id = NULL WHERE id = ?");
        $removeStmt->bind_param("i", $studentId);
        if ($removeStmt->execute()) {
            // Update student count
            $countStmt = $conn->prepare("UPDATE classes SET current_student_count = 
                (SELECT COUNT(*) FROM students WHERE class_id = ?) WHERE class_id = ?");
            $countStmt->bind_param("ii", $classId, $classId);
            $countStmt->execute();
            $countStmt->close();
            
            logActivity($conn, $_SESSION['user_id'], "Removed student ID: $studentId from class ID: $classId");
            $message = "Student removed from class successfully!";
            $messageType = 'success';
        } else {
            $message = "Failed to remove student.";
            $messageType = 'error';
        }
        $removeStmt->close();
    }
}

$class = getClassInfo($conn, $classId);

if (!$class) {
    header("Location: /sch_erp/admin/classes.php");
    exit();
}

// Get students in class
$studentsStmt = $conn->prepare("SELECT s.id, s.gr_number, s.enrollment_number, u.name, u.email, u.phone 
                                FROM students s 
                                JOIN users u ON s.user_id = u.id 
                                WHERE s.class_id = ? AND u.status = 'active'
                                ORDER BY u.name");
$studentsStmt->bind_param("i", $classId);
$studentsStmt->execute();
$students = $studentsStmt->get_result();
$studentsStmt->close();

// Get available students (not assigned to any class)
$availableStmt = $conn->prepare("SELECT s.id, s.gr_number, u.name, u.email 
                                 FROM students s 
                                 JOIN users u ON s.user_id = u.id 
                                 WHERE s.class_id IS NULL AND u.status = 'active'
                                 ORDER BY u.name");
$availableStmt->execute();
$availableStudents = $availableStmt->get_result();
$availableStmt->close();

// Calculate occupancy
$occupancy = $class['maximum_capacity'] > 0 
    ? round(($class['current_student_count'] / $class['maximum_capacity']) * 100, 1) 
    : 0;
$capacityClass = $occupancy >= 90 ? 'low' : ($occupancy >= 70 ? 'medium' : 'high');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | School ERP</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
    <style>
        .class-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 2rem;
        }
        
        .class-info {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }
        
        .class-icon {
            width: 80px;
            height: 80px;
            border-radius: var(--radius-lg);
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        
        .class-title h1 {
            margin: 0 0 0.5rem 0;
        }
        
        .class-meta {
            display: flex;
            gap: 1.5rem;
            color: var(--text-muted);
            font-size: 0.875rem;
        }
        
        .capacity-overview {
            background: var(--bg-card);
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            min-width: 250px;
        }
        
        .capacity-bar {
            width: 100%;
            height: 12px;
            background: var(--bg-body);
            border-radius: 6px;
            overflow: hidden;
            margin: 1rem 0;
        }
        
        .capacity-fill {
            height: 100%;
            border-radius: 6px;
            transition: width 0.3s ease;
        }
        
        .capacity-fill.high { background: var(--success); }
        .capacity-fill.medium { background: var(--warning); }
        .capacity-fill.low { background: var(--danger); }
        
        .capacity-text {
            font-size: 1.25rem;
            font-weight: 600;
            text-align: center;
        }
        
        .two-column {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.5rem;
        }
        
        .students-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .students-table th,
        .students-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }
        
        .students-table th {
            background: var(--bg-body);
            font-weight: 600;
            color: var(--text-muted);
            font-size: 0.875rem;
            text-transform: uppercase;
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
        
        .available-students {
            max-height: 400px;
            overflow-y: auto;
        }
        
        .student-checkbox {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem;
            border-radius: var(--radius);
            margin-bottom: 0.5rem;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .student-checkbox:hover {
            background: var(--bg-body);
        }
        
        .student-checkbox input {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .status-badge {
            display: inline-flex;
            padding: 0.25rem 0.75rem;
            border-radius: 2rem;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-badge.active {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }
        
        @media (max-width: 768px) {
            .two-column {
                grid-template-columns: 1fr;
            }
            
            .class-header {
                flex-direction: column;
                gap: 1.5rem;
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
            
            <!-- Class Header -->
            <div class="class-header">
                <div class="class-info">
                    <div class="class-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>
                        </svg>
                    </div>
                    <div class="class-title">
                        <h1><?php echo htmlspecialchars($class['class_name']); ?> - Section <?php echo htmlspecialchars($class['section']); ?></h1>
                        <div class="class-meta">
                            <span><strong>Level:</strong> <?php echo htmlspecialchars($class['class_level']); ?></span>
                            <span><strong>Teacher:</strong> <?php echo $class['teacher_name'] ? htmlspecialchars($class['teacher_name']) : 'Not Assigned'; ?></span>
                            <span><strong>Year:</strong> <?php echo htmlspecialchars($class['academic_year']); ?></span>
                            <span class="status-badge <?php echo $class['status']; ?>"><?php echo ucfirst($class['status']); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="capacity-overview">
                    <div style="font-size: 0.875rem; color: var(--text-muted); text-align: center;">Class Capacity</div>
                    <div class="capacity-bar">
                        <div class="capacity-fill <?php echo $capacityClass; ?>" style="width: <?php echo $occupancy; ?>%"></div>
                    </div>
                    <div class="capacity-text">
                        <?php echo $class['current_student_count']; ?> / <?php echo $class['maximum_capacity']; ?>
                    </div>
                    <div style="font-size: 0.75rem; color: var(--text-muted); text-align: center;">
                        <?php echo $occupancy; ?>% filled - <?php echo $class['maximum_capacity'] - $class['current_student_count']; ?> seats available
                    </div>
                </div>
            </div>
            
            <div class="two-column">
                <!-- Students List -->
                <div class="card">
                    <h2 class="card-title" style="margin-bottom: 1.5rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                        </svg>
                        Enrolled Students (<?php echo $students->num_rows; ?>)
                    </h2>
                    
                    <?php if ($students->num_rows > 0): ?>
                        <div style="overflow-x: auto;">
                            <table class="students-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Student</th>
                                        <th>GR Number</th>
                                        <th>Enrollment No.</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $counter = 1; while ($student = $students->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo $counter++; ?></td>
                                            <td>
                                                <div class="student-info">
                                                    <div class="student-avatar">
                                                        <?php echo strtoupper(substr($student['name'], 0, 1)); ?>
                                                    </div>
                                                    <div>
                                                        <div style="font-weight: 600;"><?php echo htmlspecialchars($student['name']); ?></div>
                                                        <div style="font-size: 0.75rem; color: var(--text-muted);"><?php echo htmlspecialchars($student['email']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($student['gr_number']); ?></td>
                                            <td><?php echo htmlspecialchars($student['enrollment_number']); ?></td>
                                            <td>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                                                    <button type="submit" name="remove_student" class="btn btn-outline btn-sm" 
                                                            onclick="return confirm('Remove this student from class?')">
                                                        Remove
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 3rem; color: var(--text-muted);">
                            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 1rem;">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                            </svg>
                            <h3>No Students Enrolled</h3>
                            <p>Add students to this class from the panel on the right.</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Add Students -->
                <div class="card">
                    <h2 class="card-title" style="margin-bottom: 1.5rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/>
                        </svg>
                        Add Students
                    </h2>
                    
                    <?php 
                    $availableSeats = $class['maximum_capacity'] - $class['current_student_count'];
                    if ($availableSeats <= 0): 
                    ?>
                        <div class="alert warning">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                                <line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/>
                            </svg>
                            Class is at full capacity. Cannot add more students.
                        </div>
                    <?php elseif ($availableStudents->num_rows === 0): ?>
                        <div style="text-align: center; padding: 2rem; color: var(--text-muted);">
                            <p>No unassigned students available.</p>
                        </div>
                    <?php else: ?>
                        <form method="POST">
                            <div style="margin-bottom: 1rem; font-size: 0.875rem; color: var(--text-muted);">
                                Available seats: <strong><?php echo $availableSeats; ?></strong> | 
                                Unassigned students: <strong><?php echo $availableStudents->num_rows; ?></strong>
                            </div>
                            
                            <div class="available-students">
                                <?php $availableStudents->data_seek(0); while ($student = $availableStudents->fetch_assoc()): ?>
                                    <label class="student-checkbox">
                                        <input type="checkbox" name="student_ids[]" value="<?php echo $student['id']; ?>">
                                        <div class="student-info" style="flex: 1;">
                                            <div class="student-avatar" style="width: 32px; height: 32px; font-size: 0.75rem;">
                                                <?php echo strtoupper(substr($student['name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div style="font-weight: 500; font-size: 0.875rem;"><?php echo htmlspecialchars($student['name']); ?></div>
                                                <div style="font-size: 0.75rem; color: var(--text-muted);"><?php echo htmlspecialchars($student['gr_number']); ?></div>
                                            </div>
                                        </div>
                                    </label>
                                <?php endwhile; ?>
                            </div>
                            
                            <button type="submit" name="add_students" class="btn btn-primary" style="width: 100%; margin-top: 1rem;" 
                                    onclick="return confirm('Add selected students to this class?')">
                                Add Selected Students
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            
            <div style="margin-top: 1.5rem;">
                <a href="classes.php" class="btn btn-outline">← Back to Classes</a>
            </div>
        </main>
    </div>
</body>
</html>
