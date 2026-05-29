<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'student') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "My Marks";
$user_id = $_SESSION['user_id'];

// Get student_id from the students table
$studentQuery = $conn->prepare("SELECT id, class_id FROM students WHERE user_id = ?");
$studentQuery->bind_param("i", $user_id);
$studentQuery->execute();
$student_res = $studentQuery->get_result()->fetch_assoc();
$student_id = $student_res['id'] ?? 0;
$student_class_id = $student_res['class_id'] ?? 0;

// Fetch marks with subject and teacher details
$marksQuery = $conn->prepare("SELECT m.*, s.name as subject_name, u.name as teacher_name 
                             FROM marks m 
                             JOIN subjects s ON m.subject_id = s.id 
                             JOIN teachers t ON m.teacher_id = t.id 
                             JOIN users u ON t.user_id = u.id 
                             WHERE m.student_id = ? 
                             ORDER BY m.exam_type, s.name");
$marksQuery->bind_param("i", $student_id);
$marksQuery->execute();
$marksResult = $marksQuery->get_result();

// Group marks by exam type for better display
$exam_marks = [];
while ($row = $marksResult->fetch_assoc()) {
    $exam_marks[$row['exam_type']][] = $row;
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
        .stat-card,
        .exam-section {
            background: rgba(255, 255, 255, 0.45) !important;
            backdrop-filter: blur(20px) !important;
            -webkit-backdrop-filter: blur(20px) !important;
            border: 1px solid rgba(255, 255, 255, 0.55) !important;
            box-shadow: 0 10px 30px -10px rgba(120, 150, 120, 0.08), 
                        0 1px 1px 0 rgba(255, 255, 255, 0.3) inset !important;
            border-radius: 24px !important;
        }

        .marks-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .page-header {
            margin-bottom: 2rem;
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
            background: linear-gradient(135deg, #22c55e, #84cc16);
            border-radius: var(--radius);
            mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M12 20V10'/%3E%3Cpath d='M18 20V4'/%3E%3Cpath d='M6 20v-4'/%3E%3C/svg%3E") center/20px no-repeat;
            -webkit-mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M12 20V10'/%3E%3Cpath d='M18 20V4'/%3E%3Cpath d='M6 20v-4'/%3E%3C/svg%3E") center/20px no-repeat;
        }

        /* Exam Section */
        .exam-section {
            margin-bottom: 3rem;
            animation: fadeIn 0.5s ease;
            padding: 2rem;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .exam-type-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--border-color);
        }

        .exam-type-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-main);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .exam-badge {
            padding: 0.25rem 0.75rem;
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary);
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 700;
        }

        /* Marks Table */
        .marks-card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
        }

        .marks-table {
            width: 100%;
            border-collapse: collapse;
        }

        .marks-table th {
            background: #f8fafc;
            padding: 1rem 1.5rem;
            text-align: left;
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            border-bottom: 1px solid var(--border-color);
        }

        .marks-table td {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        .marks-table tr:last-child td {
            border-bottom: none;
        }

        .subject-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .subject-icon {
            width: 36px;
            height: 36px;
            border-radius: var(--radius);
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.1), rgba(139, 92, 246, 0.1));
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            flex-shrink: 0;
        }

        .subject-name {
            font-weight: 700;
            color: var(--text-main);
            font-size: 1rem;
        }

        .teacher-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-muted);
            font-size: 0.875rem;
        }

        .teacher-info svg {
            width: 14px;
            height: 14px;
        }

        .marks-display {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--text-main);
        }

        .max-marks {
            font-size: 0.875rem;
            color: var(--text-muted);
            font-weight: 400;
        }

        /* Grade Badge */
        .grade-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            font-size: 0.875rem;
            font-weight: 800;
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

        .remarks-text {
            font-size: 0.875rem;
            color: var(--text-muted);
            font-style: italic;
            max-width: 250px;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 5rem 2rem;
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            border: 1px dashed var(--border-color);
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

        .empty-state h3 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 0.75rem;
        }

        .empty-state p {
            color: var(--text-muted);
            max-width: 400px;
            margin: 0 auto;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .marks-table th:nth-child(4),
            .marks-table td:nth-child(4) {
                display: none;
            }
        }

        @media (max-width: 480px) {
            .marks-table th:nth-child(3),
            .marks-table td:nth-child(3) {
                display: none;
            }
            .marks-display {
                font-size: 1rem;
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
                <div class="page-header">
                    <h1 class="page-title">Academic Marks</h1>
                    <p style="color: var(--text-muted); margin-top: 0.5rem;">View your performance across all subjects and exams.</p>
                </div>

                <?php if (empty($exam_marks)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20V10"/><path d="M18 20V4"/><path d="M6 20v-4"/></svg>
                        </div>
                        <h3>No Marks Found</h3>
                        <p>Your marks haven't been assigned by teachers yet. Please check back later or contact your class teacher.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($exam_marks as $exam_type => $marks): ?>
                        <div class="exam-section">
                            <div class="exam-type-header">
                                <span class="exam-type-title"><?php echo ucfirst(str_replace('_', ' ', $exam_type)); ?></span>
                                <span class="exam-badge"><?php echo count($marks); ?> Subjects</span>
                            </div>

                            <div class="marks-card">
                                <table class="marks-table">
                                    <thead>
                                        <tr>
                                            <th>Subject & Teacher</th>
                                            <th>Marks Obtained</th>
                                            <th>Grade</th>
                                            <th>Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($marks as $mark): 
                                            $score = (float)$mark['marks'];
                                            $grade = '';
                                            $grade_class = '';
                                            if ($score >= 90) { $grade = 'A+'; $grade_class = 'grade-a'; }
                                            elseif ($score >= 80) { $grade = 'A'; $grade_class = 'grade-b'; }
                                            elseif ($score >= 70) { $grade = 'B+'; $grade_class = 'grade-c'; }
                                            elseif ($score >= 60) { $grade = 'B'; $grade_class = 'grade-d'; }
                                            elseif ($score >= 50) { $grade = 'C+'; $grade_class = 'grade-e'; }
                                            elseif ($score >= 40) { $grade = 'C'; $grade_class = 'grade-f'; }
                                            elseif ($score >= 35) { $grade = 'D+'; $grade_class = 'grade-g'; }
                                            else { $grade = 'F'; $grade_class = 'grade-h'; }
                                        ?>
                                            <tr>
                                                <td>
                                                    <div class="subject-info">
                                                        <div class="subject-icon">
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v15.5a2.5 2.5 0 0 1-2.5 2.5H6.5a2.5 2.5 0 0 1-2.5-2.5z"/><path d="M8 7h6"/><path d="M8 11h8"/></svg>
                                                        </div>
                                                        <div>
                                                            <div class="subject-name"><?php echo htmlspecialchars($mark['subject_name']); ?></div>
                                                            <div class="teacher-info">
                                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                                                <span><?php echo htmlspecialchars($mark['teacher_name']); ?></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="marks-display">
                                                        <?php echo number_format($score, 1); ?>
                                                        <span class="max-marks">/ 100</span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="grade-badge <?php echo $grade_class; ?>"><?php echo $grade; ?></span>
                                                </td>
                                                <td>
                                                    <div class="remarks-text">
                                                        <?php echo !empty($mark['remarks']) ? htmlspecialchars($mark['remarks']) : '<span style="opacity: 0.5;">No remarks</span>'; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
