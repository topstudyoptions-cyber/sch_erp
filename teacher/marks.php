<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'teacher') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Marks Management";
$user_id = $_SESSION['user_id'];

// Get the real teacher_id for assignments
$teacherQuery = $conn->prepare("SELECT id FROM teachers WHERE user_id = ?");
$teacherQuery->bind_param("i", $user_id);
$teacherQuery->execute();
$teacher_res = $teacherQuery->get_result()->fetch_assoc();
$teacher_id = $teacher_res['id'] ?? 0;

// Get teacher's assigned classes and subjects
$assignmentsQuery = $conn->prepare("SELECT ta.*, c.class_name, c.section, s.name as subject_name
                                   FROM teacher_assignments ta
                                   JOIN classes c ON ta.class_id = c.class_id
                                   JOIN subjects s ON ta.subject_id = s.id
                                   WHERE ta.teacher_id = ?
                                   ORDER BY c.class_name, s.name");
$assignmentsQuery->bind_param("i", $teacher_id);
$assignmentsQuery->execute();
$assignments = $assignmentsQuery->get_result();

// Get selected class and subject
$selected_class = $_GET['class_id'] ?? '';
$selected_subject = $_GET['subject_id'] ?? '';
$selected_exam = $_GET['exam_type'] ?? 'midterm';

$students = null;
$marks_data = [];

if ($selected_class && $selected_subject) {
    // Fetch students in the selected class
    $studentsQuery = $conn->prepare("SELECT s.id, s.gr_number, u.name 
                                    FROM students s
                                    JOIN users u ON s.user_id = u.id
                                    WHERE s.class_id = ?
                                    ORDER BY u.name");
    $studentsQuery->bind_param("i", $selected_class);
    $studentsQuery->execute();
    $students = $studentsQuery->get_result();
    
    // Fetch existing marks
    $marksQuery = $conn->prepare("SELECT student_id, marks, exam_type, remarks 
                                 FROM marks 
                                 WHERE class_id = ? AND subject_id = ? AND teacher_id = ?");
    $marksQuery->bind_param("iii", $selected_class, $selected_subject, $teacher_id);
    $marksQuery->execute();
    $marksResult = $marksQuery->get_result();
    while ($mark = $marksResult->fetch_assoc()) {
        $marks_data[$mark['student_id']] = $mark;
    }
}

// Handle marks submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_marks'])) {
    $class_id = $_POST['class_id'];
    $subject_id = $_POST['subject_id'];
    $exam_type = $_POST['exam_type'];
    
    foreach ($_POST['marks'] as $student_id => $marks) {
        $remarks = $_POST['remarks'][$student_id] ?? '';
        
        // Check if mark already exists
        $checkQuery = $conn->prepare("SELECT id FROM marks WHERE student_id = ? AND class_id = ? AND subject_id = ? AND exam_type = ?");
        $checkQuery->bind_param("iiis", $student_id, $class_id, $subject_id, $exam_type);
        $checkQuery->execute();
        $exists = $checkQuery->get_result()->num_rows > 0;
        
        if ($exists) {
            // Update existing mark
            $updateQuery = $conn->prepare("UPDATE marks SET marks = ?, remarks = ?, updated_at = NOW() 
                                          WHERE student_id = ? AND class_id = ? AND subject_id = ? AND exam_type = ?");
            $updateQuery->bind_param("dsiiis", $marks, $remarks, $student_id, $class_id, $subject_id, $exam_type);
            $updateQuery->execute();
        } else {
            // Insert new mark
            $insertQuery = $conn->prepare("INSERT INTO marks (student_id, class_id, subject_id, teacher_id, exam_type, marks, remarks) 
                                          VALUES (?, ?, ?, ?, ?, ?, ?)");
            $insertQuery->bind_param("iiiisds", $student_id, $class_id, $subject_id, $teacher_id, $exam_type, $marks, $remarks);
            $insertQuery->execute();
        }
    }
    
    $success_message = "Marks saved successfully!";
    
    // Refresh marks data
    $marksQuery = $conn->prepare("SELECT student_id, marks, exam_type, remarks 
                                 FROM marks 
                                 WHERE class_id = ? AND subject_id = ? AND teacher_id = ?");
    $marksQuery->bind_param("iii", $class_id, $subject_id, $teacher_id);
    $marksQuery->execute();
    $marksResult = $marksQuery->get_result();
    $marks_data = [];
    while ($mark = $marksResult->fetch_assoc()) {
        $marks_data[$mark['student_id']] = $mark;
    }
}

// Calculate statistics
$total_students = 0;
$entered_marks = 0;
$class_average = 0;
if ($students instanceof mysqli_result && $students->num_rows > 0) {
    $students->data_seek(0);
    $total_marks = 0;
    while ($student = $students->fetch_assoc()) {
        $total_students++;
        if (isset($marks_data[$student['id']])) {
            $entered_marks++;
            $total_marks += $marks_data[$student['id']]['marks'];
        }
    }
    if ($entered_marks > 0) {
        $class_average = round($total_marks / $entered_marks, 2);
    }
    $students->data_seek(0);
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
        /* Container */
        .marks-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Page Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .page-title {
            font-size: clamp(1.5rem, 4vw, 2rem);
            font-weight: 800;
            color: var(--text-main);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .page-title::before {
            content: '';
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: var(--radius);
            mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z'/%3E%3Cpath d='M14 2v6h6'/%3E%3Cpath d='M16 13H8'/%3E%3Cpath d='M16 17H8'/%3E%3Cpath d='M10 9H8'/%3E%3C/svg%3E") center/20px no-repeat;
            -webkit-mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z'/%3E%3Cpath d='M14 2v6h6'/%3E%3Cpath d='M16 13H8'/%3E%3Cpath d='M16 17H8'/%3E%3Cpath d='M10 9H8'/%3E%3C/svg%3E") center/20px no-repeat;
        }

        /* Filter Card */
        .filter-card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-sm);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .form-group label {
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .input-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            font-family: inherit;
            font-size: 0.9375rem;
            background: var(--bg-body);
            transition: all 0.2s ease;
        }

        .input-control:hover {
            border-color: #cbd5e1;
        }

        .input-control:focus {
            outline: none;
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .btn-filter {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            border-radius: var(--radius);
            font-weight: 600;
            font-size: 0.9375rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-filter:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .stat-mini {
            background: var(--bg-card);
            border-radius: var(--radius);
            padding: 1rem 1.25rem;
            border: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .stat-mini-icon {
            width: 44px;
            height: 44px;
            border-radius: var(--radius);
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.1), rgba(139, 92, 246, 0.1));
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
        }

        .stat-mini-icon svg {
            width: 22px;
            height: 22px;
        }

        .stat-mini-value {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--text-main);
        }

        .stat-mini-label {
            font-size: 0.8125rem;
            color: var(--text-muted);
        }

        /* Marks Table */
        .marks-card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
        }

        .marks-card-header {
            padding: 1.25rem 1.5rem;
            background: linear-gradient(180deg, rgba(99, 102, 241, 0.05) 0%, transparent 100%);
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .marks-card-title {
            font-size: 1.125rem;
            font-weight: 700;
            color: var(--text-main);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .marks-table {
            width: 100%;
            border-collapse: collapse;
        }

        .marks-table th {
            background: #f8fafc;
            padding: 1rem;
            text-align: left;
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            border-bottom: 1px solid var(--border-color);
        }

        .marks-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        .marks-table tr:hover {
            background: rgba(99, 102, 241, 0.02);
        }

        .student-info {
            display: flex;
            align-items: center;
            gap: 0.875rem;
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
            font-weight: 700;
            font-size: 0.875rem;
            flex-shrink: 0;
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
            font-size: 0.8125rem;
            color: var(--text-muted);
        }

        .marks-input {
            width: 80px;
            padding: 0.5rem;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            text-align: center;
            font-size: 1rem;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .marks-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .remarks-input {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            font-size: 0.875rem;
            transition: all 0.2s ease;
        }

        .remarks-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        /* Grade Badge */
        .grade-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .grade-a { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .grade-b { background: #f0fdf4; color: #15803d; border: 1px solid #dcfce7; }
        .grade-c { background: #e0e7ff; color: #3730a3; border: 1px solid #c7d2fe; }
        .grade-d { background: #eef2ff; color: #4338ca; border: 1px solid #e0e7ff; }
        .grade-e { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .grade-f { background: #fff7ed; color: #c2410c; border: 1px solid #ffedd5; }
        .grade-g { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .grade-h { background: #fef2f2; color: #b91c1c; border: 1px solid #fee2e2; }

        /* Save Button */
        .save-section {
            padding: 1.5rem;
            background: #f8fafc;
            border-top: 1px solid var(--border-color);
            display: flex;
            justify-content: flex-end;
        }

        .btn-save {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.875rem 2rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            border-radius: var(--radius);
            font-weight: 600;
            font-size: 0.9375rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
        }

        /* Success Message */
        .alert {
            padding: 1rem 1.25rem;
            border-radius: var(--radius);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .alert-success {
            background: linear-gradient(135deg, #dcfce7, #bbf7d0);
            color: #166534;
            border: 1px solid #86efac;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
        }

        .empty-state-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 1.5rem;
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.1), rgba(139, 92, 246, 0.1));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
        }

        .empty-state-icon svg {
            width: 40px;
            height: 40px;
        }

        .empty-state h3 {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            color: var(--text-muted);
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .filter-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .filter-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .marks-card-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .marks-table {
                display: block;
                overflow-x: auto;
            }

            .marks-input {
                width: 60px;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .student-avatar {
                width: 36px;
                height: 36px;
                font-size: 0.75rem;
            }

            .marks-table th,
            .marks-table td {
                padding: 0.75rem 0.5rem;
                font-size: 0.875rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <div class="marks-container">
                <!-- Page Header -->
                <div class="page-header">
                    <h1 class="page-title">Marks Management</h1>
                </div>

                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>

                <!-- Filter Section -->
                <div class="filter-card">
                    <form method="GET" class="filter-grid">
                        <div class="form-group">
                            <label>Select Class</label>
                            <select name="class_id" class="input-control" required onchange="this.form.submit()">
                                <option value="">-- Select Class --</option>
                                <?php 
                                $assignments->data_seek(0);
                                $unique_classes = [];
                                while ($assignment = $assignments->fetch_assoc()):
                                    $class_key = $assignment['class_id'];
                                    if (!in_array($class_key, $unique_classes)):
                                        $unique_classes[] = $class_key;
                                ?>
                                    <option value="<?php echo $assignment['class_id']; ?>" <?php echo $selected_class == $assignment['class_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($assignment['class_name'] . ' - Section ' . $assignment['section']); ?>
                                    </option>
                                <?php endif; endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Select Subject</label>
                            <select name="subject_id" class="input-control" required onchange="this.form.submit()">
                                <option value="">-- Select Subject --</option>
                                <?php 
                                if ($selected_class):
                                    $assignments->data_seek(0);
                                    while ($assignment = $assignments->fetch_assoc()):
                                        if ($assignment['class_id'] == $selected_class):
                                ?>
                                    <option value="<?php echo $assignment['subject_id']; ?>" <?php echo $selected_subject == $assignment['subject_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($assignment['subject_name']); ?>
                                    </option>
                                <?php endif; endwhile; endif; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Exam Type</label>
                            <select name="exam_type" class="input-control" onchange="this.form.submit()">
                                <option value="midterm" <?php echo $selected_exam == 'midterm' ? 'selected' : ''; ?>>Mid Term</option>
                                <option value="final" <?php echo $selected_exam == 'final' ? 'selected' : ''; ?>>Final Exam</option>
                                <option value="quiz1" <?php echo $selected_exam == 'quiz1' ? 'selected' : ''; ?>>Quiz 1</option>
                                <option value="quiz2" <?php echo $selected_exam == 'quiz2' ? 'selected' : ''; ?>>Quiz 2</option>
                                <option value="assignment" <?php echo $selected_exam == 'assignment' ? 'selected' : ''; ?>>Assignment</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label style="visibility: hidden;">Action</label>
                            <button type="submit" class="btn-filter">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                                Load Students
                            </button>
                        </div>
                    </form>
                </div>

                <?php if ($selected_class && $selected_subject && $students instanceof mysqli_result && $students->num_rows > 0): ?>
                    <!-- Statistics -->
                    <div class="stats-grid">
                        <div class="stat-mini">
                            <div class="stat-mini-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            </div>
                            <div>
                                <div class="stat-mini-value"><?php echo $total_students; ?></div>
                                <div class="stat-mini-label">Total Students</div>
                            </div>
                        </div>
                        <div class="stat-mini">
                            <div class="stat-mini-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                            </div>
                            <div>
                                <div class="stat-mini-value"><?php echo $entered_marks; ?></div>
                                <div class="stat-mini-label">Marks Entered</div>
                            </div>
                        </div>
                        <div class="stat-mini">
                            <div class="stat-mini-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" x2="12" y1="20" y2="10"/><line x1="18" x2="18" y1="20" y2="4"/><line x1="6" x2="6" y1="20" y2="16"/></svg>
                            </div>
                            <div>
                                <div class="stat-mini-value"><?php echo $class_average; ?></div>
                                <div class="stat-mini-label">Class Average</div>
                            </div>
                        </div>
                    </div>

                    <!-- Marks Entry Form -->
                    <form method="POST" class="marks-card">
                        <input type="hidden" name="class_id" value="<?php echo $selected_class; ?>">
                        <input type="hidden" name="subject_id" value="<?php echo $selected_subject; ?>">
                        <input type="hidden" name="exam_type" value="<?php echo $selected_exam; ?>">
                        
                        <div class="marks-card-header">
                            <div class="marks-card-title">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/></svg>
                                Enter Marks - <?php echo ucfirst($selected_exam); ?>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="marks-table">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Marks (Max 100)</th>
                                        <th>Grade</th>
                                        <th>Remarks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($student = $students->fetch_assoc()):
                                        $student_mark = $marks_data[$student['id']]['marks'] ?? '';
                                        $student_remarks = $marks_data[$student['id']]['remarks'] ?? '';
                                        
                                        // Calculate grade
                                        $grade = '';
                                        $grade_class = '';
                                        if ($student_mark !== '') {
                                            if ($student_mark >= 90) { $grade = 'A+'; $grade_class = 'grade-a'; }
                                            elseif ($student_mark >= 80) { $grade = 'A'; $grade_class = 'grade-b'; }
                                            elseif ($student_mark >= 70) { $grade = 'B+'; $grade_class = 'grade-c'; }
                                            elseif ($student_mark >= 60) { $grade = 'B'; $grade_class = 'grade-d'; }
                                            elseif ($student_mark >= 50) { $grade = 'C+'; $grade_class = 'grade-e'; }
                                            elseif ($student_mark >= 40) { $grade = 'C'; $grade_class = 'grade-f'; }
                                            elseif ($student_mark >= 35) { $grade = 'D+'; $grade_class = 'grade-g'; }
                                            else { $grade = 'F'; $grade_class = 'grade-h'; }
                                        }
                                    ?>
                                        <tr>
                                            <td>
                                                <div class="student-info">
                                                    <div class="student-avatar">
                                                        <?php echo strtoupper(substr($student['name'], 0, 1)); ?>
                                                    </div>
                                                    <div class="student-details">
                                                        <div class="student-name"><?php echo htmlspecialchars($student['name']); ?></div>
                                                        <div class="student-gr">GR: <?php echo htmlspecialchars($student['gr_number']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <input type="number" name="marks[<?php echo $student['id']; ?>]" 
                                                       value="<?php echo $student_mark; ?>" 
                                                       class="marks-input" 
                                                       min="0" max="100" step="0.5"
                                                       placeholder="0">
                                            </td>
                                            <td>
                                                <?php if ($grade): ?>
                                                    <span class="grade-badge <?php echo $grade_class; ?>"><?php echo $grade; ?></span>
                                                <?php else: ?>
                                                    <span style="color: var(--text-muted); font-size: 0.875rem;">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <input type="text" name="remarks[<?php echo $student['id']; ?>]" 
                                                       value="<?php echo htmlspecialchars($student_remarks); ?>" 
                                                       class="remarks-input" 
                                                       placeholder="Optional remarks...">
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="save-section">
                            <button type="submit" name="save_marks" class="btn-save">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                Save All Marks
                            </button>
                        </div>
                    </form>
                <?php elseif ($selected_class && $selected_subject): ?>
                    <!-- Empty State -->
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </div>
                        <h3>No Students Found</h3>
                        <p>There are no students enrolled in this class.</p>
                    </div>
                <?php else: ?>
                    <!-- Empty State -->
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/></svg>
                        </div>
                        <h3>Select Class & Subject</h3>
                        <p>Choose a class and subject from the dropdown above to start entering marks.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
