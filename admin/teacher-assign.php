<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'admin') {
    header("Location: /sch_erp/index.php");
    exit();
}

$teacher_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$teacher_id) {
    header("Location: teachers.php");
    exit();
}

// Fetch teacher basic info
$stmt = $conn->prepare("SELECT t.id, u.name, t.teacher_id_card FROM teachers t JOIN users u ON t.user_id = u.id WHERE t.id = ?");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$teacher = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$teacher) {
    header("Location: teachers.php");
    exit();
}

$message = '';
$messageType = '';

// Handle assignment deletion
if (isset($_GET['delete_assignment']) && is_numeric($_GET['delete_assignment'])) {
    $assignId = intval($_GET['delete_assignment']);
    $stmt = $conn->prepare("DELETE FROM teacher_assignments WHERE id = ? AND teacher_id = ?");
    $stmt->bind_param("ii", $assignId, $teacher_id);
    if ($stmt->execute()) {
        $message = "Assignment removed successfully!";
        $messageType = 'success';
    }
    $stmt->close();
}

// Handle new assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign'])) {
    $class_id = intval($_POST['class_id']);
    $subject_id = intval($_POST['subject_id']);
    $academic_year = sanitizeInput($_POST['academic_year']);
    
    if ($class_id && $subject_id && !empty($academic_year)) {
        $stmt = $conn->prepare("INSERT INTO teacher_assignments (teacher_id, class_id, subject_id, academic_year) VALUES (?, ?, ?, ?) 
                                ON DUPLICATE KEY UPDATE academic_year = VALUES(academic_year)");
        $stmt->bind_param("iiis", $teacher_id, $class_id, $subject_id, $academic_year);
        if ($stmt->execute()) {
            $message = "Subject assigned successfully!";
            $messageType = 'success';
        } else {
            $message = "Error: This combination might already exist.";
            $messageType = 'danger';
        }
        $stmt->close();
    }
}

// Data for form
$classes = getActiveClasses($conn);
$subjects = getSubjects($conn);

// Fetch current assignments
$assignQuery = "SELECT ta.*, c.class_name, c.section, s.name as subject_name 
                FROM teacher_assignments ta 
                JOIN classes c ON ta.class_id = c.class_id 
                JOIN subjects s ON ta.subject_id = s.id 
                WHERE ta.teacher_id = ?
                ORDER BY ta.academic_year DESC, c.class_name";
$stmt = $conn->prepare($assignQuery);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$assignments = $stmt->get_result();
$stmt->close();

$page_title = "Manage Assignments: " . $teacher['name'];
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
        .assign-container {
            padding: 1.5rem;
            max-width: 1000px;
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
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
        }

        .page-title {
            font-size: clamp(1.25rem, 4vw, 1.75rem);
            font-weight: 800;
            color: var(--text-main);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .page-title::before {
            content: '📚';
            font-size: 1.5rem;
        }

        /* Card Design */
        .card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            margin-bottom: 2rem;
            transition: box-shadow 0.3s ease;
        }

        .card:hover {
            box-shadow: var(--shadow);
        }

        .card-header {
            padding: 1.25rem 1.5rem;
            background: linear-gradient(135deg, var(--bg-body) 0%, #f8fafc 100%);
            border-bottom: 1px solid var(--border-color);
            font-weight: 700;
            color: var(--text-main);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .card-header::before {
            content: '';
            width: 4px;
            height: 20px;
            background: linear-gradient(180deg, var(--primary), var(--secondary));
            border-radius: 2px;
        }

        .card-body {
            padding: 1.5rem;
        }

        /* Form Elements */
        .form-group {
            margin-bottom: 0;
        }

        .form-group label {
            display: block;
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            font-family: inherit;
            font-size: 0.9375rem;
            background: var(--bg-body);
            transition: all 0.2s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        select.form-control {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            padding-right: 2.5rem;
        }

        /* Grid Layouts */
        .grid-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            align-items: end;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: var(--radius);
            font-weight: 600;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            box-shadow: 0 4px 14px 0 rgba(99, 102, 241, 0.39);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px 0 rgba(99, 102, 241, 0.23);
        }

        .btn-outline {
            background: transparent;
            border: 1px solid var(--border-color);
            color: var(--text-main);
        }

        .btn-outline:hover {
            background: var(--bg-body);
            border-color: var(--primary);
            color: var(--primary);
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }

        .w-full {
            width: 100%;
        }

        .py-3 {
            padding-top: 0.875rem;
            padding-bottom: 0.875rem;
        }

        /* Table Styles */
        .data-table-container {
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: linear-gradient(180deg, var(--bg-body) 0%, #f1f5f9 100%);
            padding: 1rem 1.25rem;
            text-align: left;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            border-bottom: 2px solid var(--border-color);
            white-space: nowrap;
        }

        .data-table td {
            padding: 1.25rem;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        .data-table tbody tr {
            transition: background-color 0.2s;
        }

        .data-table tbody tr:hover {
            background-color: rgba(99, 102, 241, 0.03);
        }

        .font-bold {
            font-weight: 600;
            color: var(--text-main);
        }

        .text-red-500 {
            color: var(--danger);
        }

        /* Alerts */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: var(--radius);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-success {
            background: linear-gradient(135deg, #dcfce7, #bbf7d0);
            color: #166534;
            border: 1px solid #86efac;
        }

        .alert-danger {
            background: linear-gradient(135deg, #fef2f2, #fecaca);
            color: #991b1b;
            border: 1px solid #fca5a5;
        }

        /* Empty State */
        .text-center {
            text-align: center;
        }

        .py-12 {
            padding-top: 3rem;
            padding-bottom: 3rem;
        }

        .text-muted {
            color: var(--text-muted);
        }

        /* ==================== RESPONSIVE DESIGN ==================== */

        /* Tablet (768px - 1024px) */
        @media (max-width: 1024px) {
            .assign-container {
                padding: 1rem;
            }

            .grid-3 {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }

            .card-body {
                padding: 1.25rem;
            }
        }

        /* Mobile (< 768px) */
        @media (max-width: 768px) {
            .assign-container {
                padding: 0.75rem;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .grid-3 {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .form-control {
                font-size: 16px; /* Prevent zoom on iOS */
            }

            /* Mobile Table - Card View */
            .data-table-container {
                background: transparent;
                border: none;
            }

            .data-table thead {
                display: none;
            }

            .data-table tbody tr {
                display: block;
                background: var(--bg-card);
                border-radius: var(--radius-lg);
                margin-bottom: 1rem;
                padding: 1rem;
                box-shadow: var(--shadow-sm);
                border: 1px solid var(--border-color);
            }

            .data-table td {
                display: flex;
                padding: 0.75rem 0;
                border-bottom: 1px solid var(--border-color);
                align-items: center;
                justify-content: space-between;
            }

            .data-table td:last-child {
                border-bottom: none;
            }

            .data-table td::before {
                content: attr(data-label);
                font-weight: 600;
                color: var(--text-muted);
                font-size: 0.75rem;
                text-transform: uppercase;
                letter-spacing: 0.05em;
            }
        }

        /* Small Mobile (< 480px) */
        @media (max-width: 480px) {
            .page-title {
                font-size: 1.125rem;
            }

            .card-header {
                padding: 1rem;
            }

            .card-body {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <div class="assign-container">
                <div class="page-header">
                    <h1 class="page-title">Class & Subject Assignments</h1>
                    <a href="teacher-details.php?id=<?php echo $teacher_id; ?>" class="btn btn-outline btn-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                        Back to Profile
                    </a>
                </div>

                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?php echo $messageType; ?> mb-6">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header">Assign New Subject</div>
                    <div class="card-body">
                        <form action="" method="POST" class="grid-3">
                            <div class="form-group">
                                <label>Class & Section</label>
                                <select name="class_id" class="form-control" required>
                                    <option value="">Select Class</option>
                                    <?php foreach ($classes as $c): ?>
                                        <option value="<?php echo $c['class_id']; ?>">
                                            <?php echo $c['class_name'] . ' - ' . $c['section']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Subject</label>
                                <select name="subject_id" class="form-control" required>
                                    <option value="">Select Subject</option>
                                    <?php foreach ($subjects as $s): ?>
                                        <option value="<?php echo $s['id']; ?>"><?php echo $s['name']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Academic Year</label>
                                <input type="text" name="academic_year" class="form-control" value="2026-27" placeholder="e.g. 2026-27" required>
                            </div>
                            <div class="form-group" style="grid-column: 1 / -1; margin-top: 1rem;">
                                <button type="submit" name="assign" class="btn btn-primary w-full py-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 0.5rem;"><path d="M12 5v14M5 12h14"/></svg>
                                    Assign to <?php echo $teacher['name']; ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">Current Assignments</div>
                    <div class="data-table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Academic Year</th>
                                    <th>Class</th>
                                    <th>Subject</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($assignments->num_rows > 0): ?>
                                    <?php while ($assign = $assignments->fetch_assoc()): ?>
                                        <tr>
                                            <td data-label="Academic Year"><?php echo $assign['academic_year']; ?></td>
                                            <td data-label="Class" class="font-bold"><?php echo $assign['class_name'] . ' - ' . $assign['section']; ?></td>
                                            <td data-label="Subject"><?php echo $assign['subject_name']; ?></td>
                                            <td data-label="Action">
                                                <a href="?id=<?php echo $teacher_id; ?>&delete_assignment=<?php echo $assign['id']; ?>"
                                                   class="btn btn-sm text-red-500"
                                                   style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2);"
                                                   onclick="return confirm('Remove this assignment?')">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 0.25rem;"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                                                    Remove
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4">
                                            <div class="text-center py-12 text-muted">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 1rem; opacity: 0.5;"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                                                <p>No active assignments.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
