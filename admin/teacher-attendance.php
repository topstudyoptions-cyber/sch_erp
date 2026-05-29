<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'admin') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Teacher Attendance";
$date_filter = $_GET['date'] ?? date('Y-m-d');
$dept_filter = $_GET['department'] ?? '';

// Handle attendance marking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_attendance'])) {
    $attendance_data = $_POST['attendance'] ?? [];
    $marked_by = $_SESSION['user_id'];
    $att_date = $_POST['att_date'];
    
    foreach ($attendance_data as $user_id => $status) {
        $user_id = intval($user_id);
        $remarks = $_POST['remarks'][$user_id] ?? '';
        $stmt = $conn->prepare("INSERT INTO attendance (user_id, user_type, date, status, marked_by, remarks) 
                                VALUES (?, 'teacher', ?, ?, ?, ?) 
                                ON DUPLICATE KEY UPDATE status = VALUES(status), remarks = VALUES(remarks), updated_at = CURRENT_TIMESTAMP");
        $stmt->bind_param("issis", $user_id, $att_date, $status, $marked_by, $remarks);
        $stmt->execute();
        $stmt->close();
    }
    $message = "Attendance marked successfully for $att_date!";
    $messageType = "success";
}

// Fetch departments for filter
$departments = getDepartments($conn);

// Build query to fetch teachers and their attendance for the selected date
$query = "SELECT t.id as teacher_id, u.id as user_id, u.name, t.teacher_id_card, d.name as department_name,
          a.status as att_status, a.remarks as att_remarks
          FROM teachers t
          JOIN users u ON t.user_id = u.id
          LEFT JOIN departments d ON t.department_id = d.id
          LEFT JOIN attendance a ON u.id = a.user_id AND a.date = ? AND a.user_type = 'teacher'
          WHERE u.status = 'active'";

if (!empty($dept_filter)) {
    $query .= " AND t.department_id = " . intval($dept_filter);
}

$query .= " ORDER BY d.name, u.name";

$stmt = $conn->prepare($query);
$stmt->bind_param("s", $date_filter);
$stmt->execute();
$teachers = $stmt->get_result();
$stmt->close();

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
        .att-container {
            padding: 1.5rem;
            max-width: 1400px;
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

        /* Filter Form */
        .filter-form {
            display: flex;
            gap: 1rem;
            align-items: flex-end;
            flex-wrap: wrap;
        }

        .form-group {
            margin-bottom: 0;
        }

        .form-group label {
            display: block;
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .form-control {
            padding: 0.625rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            font-family: inherit;
            font-size: 0.875rem;
            background: white;
            transition: all 0.2s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        select.form-control {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.75rem center;
            padding-right: 2.25rem;
            min-width: 150px;
        }

        /* Attendance Card */
        .att-card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
        }

        /* Table Styles */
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
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        .data-table tbody tr {
            transition: background-color 0.2s;
        }

        .data-table tbody tr:hover {
            background-color: rgba(99, 102, 241, 0.03);
        }

        /* Teacher Info */
        .teacher-name {
            font-weight: 600;
            color: var(--text-main);
            font-size: 0.9375rem;
        }

        .teacher-meta {
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        .dept-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary);
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        /* Status Radio Buttons */
        .status-radio {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .status-option {
            padding: 0.5rem 1rem;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            cursor: pointer;
            font-size: 0.75rem;
            font-weight: 700;
            transition: all 0.2s ease;
            min-width: 44px;
            text-align: center;
        }

        .status-option:hover {
            transform: translateY(-2px);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        input[type="radio"]:checked + .opt-present {
            background: linear-gradient(135deg, #dcfce7, #bbf7d0);
            color: #166534;
            border-color: #22c55e;
            box-shadow: 0 2px 8px rgba(34, 197, 94, 0.2);
        }

        input[type="radio"]:checked + .opt-absent {
            background: linear-gradient(135deg, #fef2f2, #fecaca);
            color: #991b1b;
            border-color: #ef4444;
            box-shadow: 0 2px 8px rgba(239, 68, 68, 0.2);
        }

        input[type="radio"]:checked + .opt-leave {
            background: linear-gradient(135deg, #fef9c3, #fde047);
            color: #854d0e;
            border-color: #eab308;
            box-shadow: 0 2px 8px rgba(234, 179, 8, 0.2);
        }

        input[type="radio"]:checked + .opt-half_day {
            background: linear-gradient(135deg, #e0e7ff, #c7d2fe);
            color: #3730a3;
            border-color: #6366f1;
            box-shadow: 0 2px 8px rgba(99, 102, 241, 0.2);
        }

        /* Remarks Input */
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
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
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
        }

        .footer-note {
            font-size: 0.875rem;
            color: var(--text-muted);
            font-style: italic;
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

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }

        .px-8 {
            padding-left: 2rem;
            padding-right: 2rem;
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

        .font-bold {
            font-weight: 600;
        }

        /* ==================== RESPONSIVE DESIGN ==================== */

        /* Tablet (768px - 1024px) */
        @media (max-width: 1024px) {
            .att-container {
                padding: 1rem;
            }

            .data-table th,
            .data-table td {
                padding: 0.875rem 1rem;
            }

            .remarks-input {
                max-width: 150px;
            }
        }

        /* Mobile (< 768px) */
        @media (max-width: 768px) {
            .att-container {
                padding: 0.75rem;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .filter-form {
                width: 100%;
            }

            .form-control {
                font-size: 16px; /* Prevent zoom on iOS */
                width: 100%;
            }

            /* Mobile Table - Card View */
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

            .remarks-input {
                max-width: none;
                width: 60%;
            }

            .status-radio {
                justify-content: flex-end;
            }

            .card-footer {
                flex-direction: column;
                text-align: center;
            }

            .footer-note {
                order: 2;
            }

            .btn {
                width: 100%;
                order: 1;
            }
        }

        /* Small Mobile (< 480px) */
        @media (max-width: 480px) {
            .page-title {
                font-size: 1.125rem;
            }

            .status-option {
                padding: 0.375rem 0.75rem;
                min-width: 40px;
            }

            .filter-form {
                flex-direction: column;
                align-items: stretch;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <div class="att-container">
                <div class="page-header">
                    <h1 class="page-title">Teacher Attendance</h1>
                    <form action="" method="GET" class="filter-form">
                        <div class="form-group">
                            <label>Selected Date</label>
                            <input type="date" name="date" value="<?php echo $date_filter; ?>" class="form-control" onchange="this.form.submit()">
                        </div>
                        <div class="form-group">
                            <label>Department</label>
                            <select name="department" class="form-control" onchange="this.form.submit()">
                                <option value="">All Departments</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo $dept['id']; ?>" <?php echo $dept_filter == $dept['id'] ? 'selected' : ''; ?>>
                                        <?php echo $dept['name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>
                </div>

                <?php if (isset($message)): ?>
                    <div class="alert alert-<?php echo $messageType; ?> mb-6"><?php echo $message; ?></div>
                <?php endif; ?>

                <form action="" method="POST">
                    <input type="hidden" name="att_date" value="<?php echo $date_filter; ?>">
                    <div class="att-card overflow-hidden">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Teacher</th>
                                    <th>ID Card</th>
                                    <th>Department</th>
                                    <th>Attendance Status</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($teachers->num_rows > 0): ?>
                                    <?php while ($t = $teachers->fetch_assoc()): ?>
                                        <tr>
                                            <td data-label="Teacher">
                                                <div class="teacher-name"><?php echo htmlspecialchars($t['name']); ?></div>
                                                <div class="teacher-meta"><?php echo htmlspecialchars($t['teacher_id_card']); ?></div>
                                            </td>
                                            <td data-label="ID Card">
                                                <span class="teacher-meta"><?php echo htmlspecialchars($t['teacher_id_card']); ?></span>
                                            </td>
                                            <td data-label="Department">
                                                <span class="dept-badge"><?php echo htmlspecialchars($t['department_name'] ?? 'General'); ?></span>
                                            </td>
                                            <td data-label="Status">
                                                <div class="status-radio">
                                                    <?php
                                                    $statuses = ['present' => 'P', 'absent' => 'A', 'leave' => 'L', 'half_day' => 'HD'];
                                                    foreach ($statuses as $key => $label):
                                                        $checked = ($t['att_status'] === $key) ? 'checked' : ($key === 'present' && !$t['att_status'] ? 'checked' : '');
                                                    ?>
                                                        <label>
                                                            <input type="radio" name="attendance[<?php echo $t['user_id']; ?>]" value="<?php echo $key; ?>" <?php echo $checked; ?> hidden>
                                                            <span class="status-option opt-<?php echo $key; ?>"><?php echo $label; ?></span>
                                                        </label>
                                                    <?php endforeach; ?>
                                                </div>
                                            </td>
                                            <td data-label="Remarks">
                                                <input type="text" name="remarks[<?php echo $t['user_id']; ?>]" value="<?php echo htmlspecialchars($t['att_remarks'] ?? ''); ?>" class="remarks-input" placeholder="Optional remarks">
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5">
                                            <div class="text-center py-12 text-muted">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 1rem; opacity: 0.5;"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                                <p>No active teachers found.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <div class="card-footer">
                            <p class="footer-note">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 0.5rem; vertical-align: middle;"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                                Attendance for <strong><?php echo date('d M, Y', strtotime($date_filter)); ?></strong>. Present is selected by default.
                            </p>
                            <button type="submit" name="mark_attendance" class="btn btn-primary px-8">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 0.5rem;"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                Save Attendance
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
