<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'registrar') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Bulk Student Promotion";

$message = '';
$messageType = '';

// Handle promotion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['promote_students'])) {
    $fromClassId = intval($_POST['from_class'] ?? 0);
    $toClassId = intval($_POST['to_class'] ?? 0);
    $studentIds = $_POST['student_ids'] ?? [];
    
    if (empty($fromClassId) || empty($toClassId)) {
        $message = "Please select both source and destination classes.";
        $messageType = 'error';
    } elseif ($fromClassId === $toClassId) {
        $message = "Source and destination classes cannot be the same.";
        $messageType = 'error';
    } elseif (empty($studentIds)) {
        $message = "Please select at least one student to promote.";
        $messageType = 'error';
    } else {
        $result = promoteStudents($conn, $fromClassId, $toClassId, $studentIds);
        $message = $result['message'];
        $messageType = $result['success'] ? 'success' : 'error';
    }
}

// Get academic year filter
$academicYear = $_GET['year'] ?? date('Y') . '-' . (date('Y') + 1);

// Get all active classes
$classes = getActiveClasses($conn, $academicYear);

// Get source class students if selected
$sourceClassId = $_POST['from_class'] ?? $_GET['from_class'] ?? '';
$sourceStudents = [];
$sourceClassInfo = null;

if (!empty($sourceClassId)) {
    $sourceClassInfo = getClassInfo($conn, $sourceClassId);
    
    $stmt = $conn->prepare("SELECT s.id, s.gr_number, s.enrollment_number, u.name, u.email 
                          FROM students s 
                          JOIN users u ON s.user_id = u.id 
                          WHERE s.class_id = ? AND u.status = 'active'
                          ORDER BY u.name");
    $stmt->bind_param("i", $sourceClassId);
    $stmt->execute();
    $sourceStudents = $stmt->get_result();
    $stmt->close();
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
        .promotion-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .class-select-card {
            background: var(--bg-card);
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
        }
        
        .class-select-card h3 {
            margin-top: 0;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .student-list {
            max-height: 400px;
            overflow-y: auto;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            padding: 1rem;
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
        
        .student-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex: 1;
        }
        
        .student-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.75rem;
        }
        
        .destination-info {
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.1), rgba(168, 85, 247, 0.1));
            padding: 1rem;
            border-radius: var(--radius);
            margin-top: 1rem;
        }
        
        .capacity-indicator {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-top: 0.5rem;
        }
        
        .capacity-bar {
            flex: 1;
            height: 8px;
            background: var(--bg-body);
            border-radius: 4px;
            overflow: hidden;
        }
        
        .capacity-fill {
            height: 100%;
            border-radius: 4px;
        }
        
        .capacity-fill.available { background: var(--success); }
        .capacity-fill.full { background: var(--danger); }
        
        .select-all-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 1rem;
            background: var(--bg-body);
            border-radius: var(--radius);
            margin-bottom: 1rem;
        }
        
        @media (max-width: 768px) {
            .promotion-form {
                grid-template-columns: 1fr;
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
            
            <div class="card" style="margin-bottom: 1.5rem;">
                <h2 class="card-title" style="margin-bottom: 1rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                    </svg>
                    Bulk Student Promotion
                </h2>
                <p style="color: var(--text-muted); margin: 0;">
                    Select a source class and destination class to promote students to the next grade level.
                    System will validate capacity before promotion.
                </p>
            </div>
            
            <form method="POST">
                <div class="promotion-form">
                    <!-- Source Class -->
                    <div class="class-select-card">
                        <h3>
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/><path d="M16 12l-4-4-4 4"/><path d="M12 16V8"/>
                            </svg>
                            Source Class (Current)
                        </h3>
                        <div class="form-group">
                            <label>Select Class</label>
                            <select name="from_class" class="input-control" onchange="this.form.submit()" required>
                                <option value="">-- Select Source Class --</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?php echo $class['class_id']; ?>" 
                                            <?php echo $sourceClassId == $class['class_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($class['class_name'] . ' - Section ' . $class['section']); ?> 
                                        (<?php echo $class['current_student_count']; ?> students)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <?php if (!empty($sourceClassInfo)): ?>
                            <div class="destination-info">
                                <strong><?php echo htmlspecialchars($sourceClassInfo['class_name']); ?> - Section <?php echo htmlspecialchars($sourceClassInfo['section']); ?></strong>
                                <div style="font-size: 0.875rem; color: var(--text-muted);">
                                    Current enrollment: <?php echo $sourceClassInfo['current_student_count']; ?> / <?php echo $sourceClassInfo['maximum_capacity']; ?> students
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($sourceStudents) && $sourceStudents->num_rows > 0): ?>
                            <div style="margin-top: 1.5rem;">
                                <div class="select-all-bar">
                                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                        <input type="checkbox" id="selectAll" onchange="toggleAll(this)">
                                        <strong>Select All Students</strong>
                                    </label>
                                    <span id="selectedCount" style="font-size: 0.875rem; color: var(--text-muted);">0 selected</span>
                                </div>
                                <div class="student-list">
                                    <?php while ($student = $sourceStudents->fetch_assoc()): ?>
                                        <label class="student-checkbox">
                                            <input type="checkbox" name="student_ids[]" value="<?php echo $student['id']; ?>" class="student-check" onchange="updateCount()">
                                            <div class="student-info">
                                                <div class="student-avatar">
                                                    <?php echo strtoupper(substr($student['name'], 0, 1)); ?>
                                                </div>
                                                <div>
                                                    <div style="font-weight: 500; font-size: 0.875rem;"><?php echo htmlspecialchars($student['name']); ?></div>
                                                    <div style="font-size: 0.75rem; color: var(--text-muted);">
                                                        GR: <?php echo htmlspecialchars($student['gr_number']); ?> | 
                                                        Enroll: <?php echo htmlspecialchars($student['enrollment_number']); ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </label>
                                    <?php endwhile; ?>
                                </div>
                            </div>
                        <?php elseif (!empty($sourceClassId)): ?>
                            <div style="text-align: center; padding: 2rem; color: var(--text-muted); margin-top: 1rem;">
                                <p>No students enrolled in this class.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Destination Class -->
                    <div class="class-select-card">
                        <h3>
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/><path d="M16 12l-4 4-4-4"/><path d="M12 8v8"/>
                            </svg>
                            Destination Class (Next)
                        </h3>
                        <div class="form-group">
                            <label>Select Class</label>
                            <select name="to_class" class="input-control" required>
                                <option value="">-- Select Destination Class --</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?php echo $class['class_id']; ?>">
                                        <?php echo htmlspecialchars($class['class_name'] . ' - Section ' . $class['section']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <?php 
                        $totalSeats = 0;
                        foreach ($classes as $class) {
                            $totalSeats += ($class['maximum_capacity'] - $class['current_student_count']);
                        }
                        ?>
                        <div class="destination-info">
                            <div style="font-size: 0.875rem; margin-bottom: 0.5rem;">Available Seats Summary</div>
                            <div class="capacity-indicator">
                                <div class="capacity-bar">
                                    <div class="capacity-fill available" style="width: 100%"></div>
                                </div>
                                <span style="font-weight: 600;"><?php echo $totalSeats; ?> seats</span>
                            </div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.5rem;">
                                Total available across all classes this year
                            </div>
                        </div>
                        
                        <div style="margin-top: 2rem; padding: 1rem; background: var(--bg-body); border-radius: var(--radius);">
                            <h4 style="margin-top: 0; margin-bottom: 0.5rem; font-size: 0.875rem;">Promotion Guidelines:</h4>
                            <ul style="font-size: 0.75rem; color: var(--text-muted); margin: 0; padding-left: 1.25rem;">
                                <li>Select students from source class</li>
                                <li>Choose destination class with sufficient capacity</li>
                                <li>System validates before promotion</li>
                                <li>Student counts update automatically</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <div style="display: flex; gap: 1rem;">
                    <a href="classes.php" class="btn btn-outline">← Back to Classes</a>
                    <button type="submit" name="promote_students" class="btn btn-primary" 
                            onclick="return confirm('Are you sure you want to promote the selected students?')">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                        </svg>
                        Promote Selected Students
                    </button>
                </div>
            </form>
        </main>
    </div>
    
    <script>
        function toggleAll(checkbox) {
            const checkboxes = document.querySelectorAll('.student-check');
            checkboxes.forEach(cb => cb.checked = checkbox.checked);
            updateCount();
        }
        
        function updateCount() {
            const checked = document.querySelectorAll('.student-check:checked').length;
            document.getElementById('selectedCount').textContent = checked + ' selected';
        }
    </script>
</body>
</html>
