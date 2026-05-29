<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'registrar') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Student Management";
$message = '';
$messageType = '';

// Pagination
$records_per_page = 15;
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $records_per_page;

// Filters
$class_filter = $_GET['class'] ?? '';
$section_filter = $_GET['section'] ?? '';
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$sort_by = $_GET['sort'] ?? 'name';
$sort_order = $_GET['order'] ?? 'ASC';

// Soft delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $studentId = intval($_GET['delete']);
    $stmt = $conn->prepare("UPDATE users u JOIN students s ON u.id = s.user_id SET u.status = 'inactive' WHERE s.id = ?");
    $stmt->bind_param("i", $studentId);
    if ($stmt->execute()) {
        logActivity($conn, $_SESSION['user_id'], "Deactivated student ID: $studentId");
        $message = "Student deactivated successfully!";
        $messageType = 'success';
    }
    $stmt->close();
}

// Bulk operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $studentIds = $_POST['student_ids'] ?? [];
    
    if (isset($_POST['bulk_delete']) && !empty($studentIds)) {
        $placeholders = implode(',', array_fill(0, count($studentIds), '?'));
        $types = str_repeat('i', count($studentIds));
        $stmt = $conn->prepare("UPDATE users u JOIN students s ON u.id = s.user_id SET u.status = 'inactive' WHERE s.id IN ($placeholders)");
        $stmt->bind_param($types, ...$studentIds);
        $stmt->execute();
        $stmt->close();
        $message = count($studentIds) . " students deactivated!";
        $messageType = 'success';
    }
}

// Build query
$query = "SELECT s.id, s.gr_number, s.enrollment_number, s.gender, s.dob, s.admission_status, 
          s.father_name, s.mother_name, s.class_id,
          u.id as user_id, u.name, u.email, u.phone as user_phone, u.status,
          c.class_name, c.section, c.class_level
          FROM students s 
          JOIN users u ON s.user_id = u.id 
          LEFT JOIN classes c ON s.class_id = c.class_id 
          WHERE 1=1";

$countQuery = "SELECT COUNT(*) as total FROM students s JOIN users u ON s.user_id = u.id LEFT JOIN classes c ON s.class_id = c.class_id WHERE 1=1";

$params = [];
$types = "";

if (!empty($class_filter)) {
    $query .= " AND c.class_name = ?";
    $countQuery .= " AND c.class_name = ?";
    $params[] = $class_filter;
    $types .= "s";
}

if (!empty($section_filter)) {
    $query .= " AND c.section = ?";
    $countQuery .= " AND c.section = ?";
    $params[] = $section_filter;
    $types .= "s";
}

if (!empty($status_filter)) {
    $query .= " AND u.status = ?";
    $countQuery .= " AND u.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($search)) {
    $query .= " AND (u.name LIKE ? OR s.gr_number LIKE ? OR s.enrollment_number LIKE ? OR u.phone LIKE ?)";
    $countQuery .= " AND (u.name LIKE ? OR s.gr_number LIKE ? OR s.enrollment_number LIKE ? OR u.phone LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "ssss";
}

// Get total count
$countStmt = $conn->prepare($countQuery);
if (!empty($params)) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$totalRecords = (int) $countStmt->get_result()->fetch_assoc()['total'];
$countStmt->close();
$total_pages = (int) ceil($totalRecords / $records_per_page);

// Sorting
$allowed_sort = ['name', 'gr_number', 'enrollment_number', 'class_name', 'admission_status', 'status'];
if (!in_array($sort_by, $allowed_sort)) $sort_by = 'name';
$sort_order = ($sort_order === 'DESC') ? 'DESC' : 'ASC';

$query .= ($sort_by === 'name') ? " ORDER BY u.name $sort_order" : " ORDER BY $sort_by $sort_order";
$query .= " LIMIT ? OFFSET ?";
$types .= "ii";
$params[] = $records_per_page;
$params[] = $offset;

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$students = $stmt->get_result();
$stmt->close();

// Get classes for filter dropdown
$classesResult = $conn->query("SELECT DISTINCT class_name FROM classes WHERE status = 'active' ORDER BY class_name");
$sectionsResult = $conn->query("SELECT DISTINCT section FROM classes WHERE status = 'active' ORDER BY section");

// Get all classes for bulk operations
$allClasses = getActiveClasses($conn);

// Calculate attendance for each student
$attendanceData = [];
$attendanceQuery = "SELECT user_id, 
    SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
    COUNT(*) as total
    FROM attendance 
    WHERE user_type = 'student' 
    GROUP BY user_id";
$attResult = $conn->query($attendanceQuery);
while ($row = $attResult->fetch_assoc()) {
    $attendanceData[$row['user_id']] = [
        'present' => $row['present'],
        'total' => $row['total'],
        'percentage' => $row['total'] > 0 ? round(($row['present'] / $row['total']) * 100, 1) : 0
    ];
}

// Calculate fee status for each student
$feeData = [];
$feeQuery = "SELECT student_id,
    SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_count,
    COUNT(*) as total_count,
    SUM(balance_amount) as total_balance
    FROM student_fees 
    GROUP BY student_id";
$feeResult = $conn->query($feeQuery);
while ($row = $feeResult->fetch_assoc()) {
    $feeData[$row['student_id']] = [
        'status' => ($row['paid_count'] == $row['total_count']) ? 'paid' : (($row['paid_count'] > 0) ? 'partial' : 'pending'),
        'balance' => $row['total_balance']
    ];
}

// Get stats for display
$activeStudents = (int) $conn->query("SELECT COUNT(*) as count FROM students s JOIN users u ON s.user_id = u.id WHERE u.status = 'active'")->fetch_assoc()['count'];
$pendingAdmission = (int) $conn->query("SELECT COUNT(*) as count FROM students WHERE admission_status = 'pending'")->fetch_assoc()['count'];
$feeDue = (int) $conn->query("SELECT COUNT(DISTINCT student_id) as count FROM student_fees WHERE status != 'paid'")->fetch_assoc()['count'];

function getSortUrl($field, $current_sort, $current_order) {
    $new_order = ($current_sort === $field && $current_order === 'ASC') ? 'DESC' : 'ASC';
    $params = $_GET;
    $params['sort'] = $field;
    $params['order'] = $new_order;
    return '?' . http_build_query($params);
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
        .students-container { padding: 0.2rem; }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .page-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text-main);
        }
        
        .header-actions {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        
        .stats-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .stat-card {
            background: var(--bg-card);
            padding: 1.25rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            text-align: center;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .stat-label {
            font-size: 0.875rem;
            color: var(--text-muted);
            margin-top: 0.25rem;
        }
        
        .filters-bar {
            background: var(--bg-card);
            padding: 1.25rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            margin-bottom: 1.5rem;
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            align-items: end;
        }
        
        .filter-group {
            flex: 1;
            min-width: 150px;
        }
        
        .filter-group label {
            display: block;
            font-size: 0.875rem;
            color: var(--text-muted);
            margin-bottom: 0.375rem;
        }
        
        .filter-group select,
        .filter-group input {
            width: 100%;
            padding: 0.625rem;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            background: var(--bg-body);
            color: var(--text-main);
        }
        
        .bulk-actions {
            background: var(--bg-card);
            padding: 1rem 1.25rem;
            border-radius: var(--radius-lg);
            margin-bottom: 1rem;
            display: none;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .bulk-actions.active {
            display: flex;
        }
        
        .selected-count {
            font-weight: 600;
            color: var(--primary);
        }
        
        .students-table-container {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        .students-table {
            width: 100%;
            min-width: 900px;
            border-collapse: collapse;
        }
        
        .students-table th {
            background: var(--bg-body);
            padding: 1rem;
            text-align: left;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            border-bottom: 1px solid var(--border-color);
            cursor: pointer;
            user-select: none;
        }
        
        .students-table th:hover {
            color: var(--text-main);
        }
        
        .students-table th a {
            color: inherit;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .students-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
            font-size: 0.875rem;
        }
        
        .students-table tr:hover {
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
        
        .student-id {
            font-size: 0.75rem;
            color: var(--text-muted);
        }
        
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 2rem;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .badge-success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }
        
        .badge-warning {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }
        
        .badge-danger {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }
        
        .badge-info {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary);
        }
        
        .badge-secondary {
            background: rgba(100, 116, 139, 0.1);
            color: var(--text-muted);
        }
        
        .attendance-bar {
            width: 60px;
            height: 6px;
            background: var(--border-color);
            border-radius: 3px;
            overflow: hidden;
        }
        
        .attendance-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--success), var(--primary));
            border-radius: 3px;
        }
        
        .action-btns {
            display: flex;
            gap: 0.375rem;
        }
        
        .action-btn {
            width: 32px;
            height: 32px;
            border-radius: var(--radius);
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }
        
        .action-btn:hover {
            transform: scale(1.05);
        }
        
        .action-btn.view {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary);
        }
        
        .action-btn.view:hover {
            background: var(--primary);
            color: white;
        }
        
        .action-btn.edit {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }
        
        .action-btn.edit:hover {
            background: var(--success);
            color: white;
        }
        
        .action-btn.delete {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }
        
        .action-btn.delete:hover {
            background: var(--danger);
            color: white;
        }
        
        .pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 1.25rem;
            border-top: 1px solid var(--border-color);
        }
        
        .pagination-info {
            font-size: 0.875rem;
            color: var(--text-muted);
        }
        
        .pagination-links {
            display: flex;
            gap: 0.375rem;
        }
        
        .pagination-link {
            padding: 0.5rem 0.75rem;
            border-radius: var(--radius);
            text-decoration: none;
            color: var(--text-main);
            font-size: 0.875rem;
            transition: var(--transition);
        }
        
        .pagination-link:hover {
            background: var(--bg-body);
        }
        
        .pagination-link.active {
            background: var(--primary);
            color: white;
        }
        
        .pagination-link.disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--text-muted);
        }
        
        .empty-state svg {
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        .alert {
            padding: 1rem 1.25rem;
            border-radius: var(--radius);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .alert.success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.2);
        }
        
        .alert.error {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.2);
        }
        
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            backdrop-filter: blur(4px);
        }
        
        .modal-overlay.active {
            display: flex;
        }
        
        .modal {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            width: 100%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: var(--shadow-lg);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .modal-title {
            font-size: 1.25rem;
            font-weight: 700;
        }
        
        .modal-close {
            background: none;
            border: none;
            cursor: pointer;
            padding: 0.5rem;
            color: var(--text-muted);
        }
        
        @media (max-width: 1024px) {
            .students-container {
                padding: 1rem;
            }
            
            .stats-bar {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .students-table th,
            .students-table td {
                padding: 0.75rem 0.5rem;
            }
            
            .student-avatar {
                width: 32px;
                height: 32px;
                font-size: 0.75rem;
            }
        }
        
        @media (max-width: 768px) {
            .students-container {
                padding: 0.75rem;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .page-title {
                font-size: 1.5rem;
            }
            
            .header-actions {
                width: 100%;
                display: grid;
                grid-template-columns: 1fr 1fr;
            }
            
            .header-actions .btn {
                justify-content: center;
                padding: 0.75rem 0.5rem;
                font-size: 0.8125rem;
            }
            
            .stats-bar {
                grid-template-columns: repeat(2, 1fr);
                gap: 0.75rem;
            }
            
            .stat-card {
                padding: 1rem;
            }
            
            .stat-value {
                font-size: 1.5rem;
            }
            
            .filters-bar {
                flex-direction: column;
                padding: 1rem;
                gap: 0.75rem;
            }
            
            .filter-group {
                width: 100%;
                min-width: unset;
            }
            
            .filters-bar button, .filters-bar a {
                width: 100%;
                justify-content: center;
            }
            
            .bulk-actions {
                flex-direction: column;
                align-items: stretch;
                gap: 0.75rem;
                padding: 1rem;
            }
            
            .bulk-actions .btn {
                width: 100%;
            }

            /* Table Responsiveness */
            .students-table th:nth-child(3), 
            .students-table td:nth-child(3), /* GR/Enrollment */
            .students-table th:nth-child(5), 
            .students-table td:nth-child(5) { /* Attendance */
                display: none;
            }
            
            .students-table {
                min-width: 600px;
            }
            
            .action-btns {
                gap: 0.25rem;
            }
            
            .action-btn {
                width: 32px;
                height: 32px;
            }
            
            .pagination {
                flex-direction: column;
                gap: 1rem;
                padding: 1.25rem 1rem;
                text-align: center;
            }
            
            .pagination-links {
                flex-wrap: wrap;
                justify-content: center;
            }
        }
        
        @media (max-width: 480px) {
            .header-actions {
                grid-template-columns: 1fr;
            }
            
            .stats-bar {
                grid-template-columns: 1fr;
            }
            
            .stat-card {
                display: flex;
                align-items: center;
                justify-content: space-between;
                text-align: left;
                padding: 0.75rem 1rem;
            }
            
            .stat-value {
                font-size: 1.25rem;
                margin-top: 0;
            }

            .students-table th:nth-child(6), 
            .students-table td:nth-child(6) { /* Fee Status */
                display: none;
            }
            
            .students-table {
                min-width: 450px;
            }

            .student-info {
                gap: 0.5rem;
            }

            .student-name {
                font-size: 0.8125rem;
                max-width: 120px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <div class="students-container">
                <?php if (!empty($message)): ?>
                    <div class="alert <?php echo $messageType; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <?php if ($messageType === 'success'): ?>
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                            <?php else: ?>
                                <circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/>
                            <?php endif; ?>
                        </svg>
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Page Header -->
                <div class="page-header">
                    <h1 class="page-title">Student Management</h1>
                    <div class="header-actions">
                        <button onclick="openModal('importModal')" class="btn btn-outline">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
                            Import CSV
                        </button>
                        <a href="/sch_erp/registrar/admission-form.php" class="btn btn-primary">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="16" x2="22" y1="11" y2="11"/></svg>
                            Add Student
                        </a>
                    </div>
                </div>
                
                <!-- Stats Bar -->
                <div class="stats-bar">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $totalRecords; ?></div>
                        <div class="stat-label">Total Students</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value" style="color: var(--success);">
                            <?php echo $activeStudents; ?>
                        </div>
                        <div class="stat-label">Active</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value" style="color: var(--warning);">
                            <?php echo $pendingAdmission; ?>
                        </div>
                        <div class="stat-label">Pending Admission</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value" style="color: var(--danger);">
                            <?php echo $feeDue; ?>
                        </div>
                        <div class="stat-label">Fee Due</div>
                    </div>
                </div>
                
                <!-- Filters -->
                <form method="GET" class="filters-bar">
                    <div class="filter-group">
                        <label>Search</label>
                        <input type="text" name="search" placeholder="Name, ID, phone..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="filter-group">
                        <label>Class</label>
                        <select name="class">
                            <option value="">All Classes</option>
                            <?php while ($cls = $classesResult->fetch_assoc()): ?>
                                <option value="<?php echo $cls['class_name']; ?>" <?php echo $class_filter === $cls['class_name'] ? 'selected' : ''; ?>>
                                    <?php echo $cls['class_name']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Section</label>
                        <select name="section">
                            <option value="">All Sections</option>
                            <?php while ($sec = $sectionsResult->fetch_assoc()): ?>
                                <option value="<?php echo $sec['section']; ?>" <?php echo $section_filter === $sec['section'] ? 'selected' : ''; ?>>
                                    <?php echo $sec['section']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="">All Status</option>
                            <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="?" class="btn btn-outline">Reset</a>
                </form>
                
                <!-- Students Table -->
                <form id="bulkForm" method="POST">
                    <div class="students-table-container">
                        <table class="students-table">
                            <thead>
                                <tr>
                                    <th>
                                        <a href="<?php echo getSortUrl('name', $sort_by, $sort_order); ?>">
                                            Student
                                            <?php if ($sort_by === 'name'): ?>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="m6 9 6 6 6-6"/>
                                                </svg>
                                            <?php endif; ?>
                                        </a>
                                    </th>
                                    <th>
                                        <a href="<?php echo getSortUrl('gr_number', $sort_by, $sort_order); ?>">
                                            GR/Enrollment
                                        </a>
                                    </th>
                                    <th>
                                        <a href="<?php echo getSortUrl('class_name', $sort_by, $sort_order); ?>">
                                            Class
                                        </a>
                                    </th>
                                    <th>Attendance</th>
                                    <th>Fee Status</th>
                                    <th>
                                        <a href="<?php echo getSortUrl('status', $sort_by, $sort_order); ?>">
                                            Status
                                        </a>
                                    </th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($students->num_rows > 0): ?>
                                    <?php while ($student = $students->fetch_assoc()): 
                                        $attendance = $attendanceData[$student['user_id']] ?? ['present' => 0, 'total' => 0, 'percentage' => 0];
                                        $fee = $feeData[$student['id']] ?? ['status' => 'pending', 'balance' => 0];
                                    ?>
                                        <tr>
                                            <td>
                                                <div class="student-info">
                                                    <div class="student-avatar">
                                                        <?php echo strtoupper(substr($student['name'], 0, 1)); ?>
                                                    </div>
                                                    <div class="student-details">
                                                        <span class="student-name"><?php echo htmlspecialchars($student['name']); ?></span>
                                                        <span class="student-id"><?php echo htmlspecialchars($student['email']); ?></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div style="display: flex; flex-direction: column; gap: 0.25rem;">
                                                    <span class="badge badge-info"><?php echo $student['gr_number']; ?></span>
                                                    <span style="font-size: 0.75rem; color: var(--text-muted);"><?php echo $student['enrollment_number']; ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($student['class_name']): ?>
                                                    <span class="badge badge-secondary"><?php echo $student['class_name']; ?> - <?php echo $student['section']; ?></span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning">Not Assigned</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div style="display: flex; align-items: center; gap: 0.75rem;">
                                                    <div class="attendance-bar">
                                                        <div class="attendance-fill" style="width: <?php echo $attendance['percentage']; ?>%"></div>
                                                    </div>
                                                    <span style="font-size: 0.75rem; color: var(--text-muted);">
                                                        <?php echo $attendance['percentage']; ?>%
                                                    </span>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($fee['status'] === 'paid'): ?>
                                                    <span class="badge badge-success">Paid</span>
                                                <?php elseif ($fee['status'] === 'partial'): ?>
                                                    <span class="badge badge-warning">Partial</span>
                                                <?php else: ?>
                                                    <span class="badge badge-danger">Pending</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($student['status'] === 'active'): ?>
                                                    <span class="badge badge-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge badge-secondary">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="action-btns">
                                                    <a href="student-details.php?id=<?php echo $student['id']; ?>" class="action-btn view" title="View Profile">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                                    </a>
                                                    <a href="edit-student.php?id=<?php echo $student['id']; ?>" class="action-btn edit" title="Edit">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/></svg>
                                                    </a>
                                                    <a href="?delete=<?php echo $student['id']; ?>&<?php echo http_build_query($_GET); ?>" 
                                                       class="action-btn delete" title="Deactivate"
                                                       onclick="return confirm('Deactivate this student?')">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8">
                                            <div class="empty-state">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                                                <h3>No students found</h3>
                                                <p>Try adjusting your search or filters</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        
                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <div class="pagination">
                                <div class="pagination-info">
                                    Showing <?php echo ((intval($current_page) - 1) * intval($records_per_page)) + 1; ?> - 
                                    <?php echo min(intval($current_page) * intval($records_per_page), intval($totalRecords)); ?> 
                                    of <?php echo intval($totalRecords); ?> students
                                </div>
                                <div class="pagination-links">
                                    <?php if ($current_page > 1): ?>
                                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page - 1])); ?>" class="pagination-link">← Prev</a>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = max(1, $current_page - 2); $i <= min($total_pages, $current_page + 2); $i++): ?>
                                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                                           class="pagination-link <?php echo $i === $current_page ? 'active' : ''; ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    <?php endfor; ?>
                                    
                                    <?php if ($current_page < $total_pages): ?>
                                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page + 1])); ?>" class="pagination-link">Next →</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </main>
    </div>
    
    <!-- Import CSV Modal -->
    <div id="importModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Import Students from CSV</h3>
                <button class="modal-close" onclick="closeModal('importModal')">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>CSV File</label>
                    <input type="file" name="csv_file" accept=".csv" class="input-control" required>
                    <small style="color: var(--text-muted); display: block; margin-top: 0.5rem;">
                        Format: name, email, phone, gender, dob (YYYY-MM-DD), class_id, father_name, mother_name
                    </small>
                </div>
                <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                    <button type="button" onclick="closeModal('importModal')" class="btn btn-outline" style="flex: 1;">Cancel</button>
                    <button type="submit" name="import_csv" class="btn btn-primary" style="flex: 1;">Import</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Bulk Class Assignment Modal -->
    <div id="bulkClassModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Assign Class to Selected Students</h3>
                <button class="modal-close" onclick="closeModal('bulkClassModal')">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>
            <form method="POST" id="bulkClassForm">
                <div class="form-group">
                    <label>Select Class</label>
                    <select name="new_class_id" class="input-control" required>
                        <option value="">Choose a class...</option>
                        <?php foreach ($allClasses as $cls): ?>
                            <option value="<?php echo $cls['class_id']; ?>">
                                <?php echo $cls['class_name']; ?> - <?php echo $cls['section']; ?> 
                                (<?php echo $cls['current_student_count']; ?>/<?php echo $cls['maximum_capacity']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                    <button type="button" onclick="closeModal('bulkClassModal')" class="btn btn-outline" style="flex: 1;">Cancel</button>
                    <button type="submit" name="bulk_assign_class" class="btn btn-primary" style="flex: 1;">Assign Class</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openModal(id) {
            document.getElementById(id).classList.add('active');
        }
        
        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
        }
        
        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.student-checkbox');
            checkboxes.forEach(cb => cb.checked = selectAll.checked);
            updateBulkActions();
        }
        
        function updateBulkActions() {
            const checked = document.querySelectorAll('.student-checkbox:checked');
            const bulkActions = document.getElementById('bulkActions');
            const selectedCount = document.getElementById('selectedCount');
            
            selectedCount.textContent = checked.length;
            bulkActions.classList.toggle('active', checked.length > 0);
            
            // Update hidden inputs in bulk forms
            const forms = ['bulkForm', 'bulkClassForm'];
            forms.forEach(formId => {
                const form = document.getElementById(formId);
                if (form) {
                    // Remove old hidden inputs
                    form.querySelectorAll('input[type="hidden"].student-id-input').forEach(input => input.remove());
                    // Add new hidden inputs
                    checked.forEach(cb => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'student_ids[]';
                        input.value = cb.value;
                        input.className = 'student-id-input';
                        form.appendChild(input);
                    });
                }
            });
        }
        
        function confirmBulkDelete() {
            if (confirm('Are you sure you want to deactivate the selected students?')) {
                const form = document.getElementById('bulkForm');
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'bulk_delete';
                input.value = '1';
                form.appendChild(input);
                form.submit();
            }
        }
        
        // Close modals on outside click
        document.querySelectorAll('.modal-overlay').forEach(modal => {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.classList.remove('active');
                }
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
