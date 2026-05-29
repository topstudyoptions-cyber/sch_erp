<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'admin') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Teacher Management";
$message = '';
$messageType = '';

// Pagination
$records_per_page = 15;
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $records_per_page;

// Filters
$dept_filter = $_GET['department'] ?? '';
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$subject_filter = $_GET['subject'] ?? '';
$sort_by = $_GET['sort'] ?? 'name';
$sort_order = $_GET['order'] ?? 'ASC';

// Soft delete / Deactivate
if (isset($_GET['deactivate']) && is_numeric($_GET['deactivate'])) {
    $teacherId = intval($_GET['deactivate']);
    $stmt = $conn->prepare("UPDATE users u JOIN teachers t ON u.id = t.user_id SET u.status = 'inactive' WHERE t.id = ?");
    $stmt->bind_param("i", $teacherId);
    if ($stmt->execute()) {
        logActivity($conn, $_SESSION['user_id'], "Deactivated teacher ID: $teacherId");
        $message = "Teacher deactivated successfully!";
        $messageType = 'success';
    }
    $stmt->close();
}

// Bulk operations
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_action'])) {
    $teacherIds = $_POST['teacher_ids'] ?? [];
    $action = $_POST['bulk_action'];
    
    if (!empty($teacherIds)) {
        $placeholders = implode(',', array_fill(0, count($teacherIds), '?'));
        $types = str_repeat('i', count($teacherIds));
        
        if ($action === 'deactivate') {
            $stmt = $conn->prepare("UPDATE users u JOIN teachers t ON u.id = t.user_id SET u.status = 'inactive' WHERE t.id IN ($placeholders)");
            $stmt->bind_param($types, ...$teacherIds);
            $stmt->execute();
            $stmt->close();
            $message = count($teacherIds) . " teachers deactivated!";
            $messageType = 'success';
        } elseif ($action === 'activate') {
            $stmt = $conn->prepare("UPDATE users u JOIN teachers t ON u.id = t.user_id SET u.status = 'active' WHERE t.id IN ($placeholders)");
            $stmt->bind_param($types, ...$teacherIds);
            $stmt->execute();
            $stmt->close();
            $message = count($teacherIds) . " teachers activated!";
            $messageType = 'success';
        }
    }
}

// Build query
$query = "SELECT t.*, u.name, u.email, u.phone, u.status as user_status, d.name as department_name 
          FROM teachers t 
          JOIN users u ON t.user_id = u.id 
          LEFT JOIN departments d ON t.department_id = d.id 
          WHERE 1=1";

$countQuery = "SELECT COUNT(*) as total FROM teachers t JOIN users u ON t.user_id = u.id WHERE 1=1";

$params = [];
$types = "";

if (!empty($dept_filter)) {
    $query .= " AND t.department_id = ?";
    $countQuery .= " AND t.department_id = ?";
    $params[] = $dept_filter;
    $types .= "i";
}

if (!empty($status_filter)) {
    $query .= " AND u.status = ?";
    $countQuery .= " AND u.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($subject_filter)) {
    $query .= " AND t.subject_specialization LIKE ?";
    $countQuery .= " AND t.subject_specialization LIKE ?";
    $params[] = "%$subject_filter%";
    $types .= "s";
}

if (!empty($search)) {
    $query .= " AND (u.name LIKE ? OR t.teacher_id_card LIKE ? OR u.phone LIKE ? OR u.email LIKE ?)";
    $countQuery .= " AND (u.name LIKE ? OR t.teacher_id_card LIKE ? OR u.phone LIKE ? OR u.email LIKE ?)";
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
$allowed_sort = ['name', 'teacher_id_card', 'department_name', 'designation', 'status'];
if (!in_array($sort_by, $allowed_sort)) $sort_by = 'name';
$sort_order = ($sort_order === 'DESC') ? 'DESC' : 'ASC';

if ($sort_by === 'name') {
    $query .= " ORDER BY u.name $sort_order";
} else {
    $query .= " ORDER BY $sort_by $sort_order";
}

$query .= " LIMIT ? OFFSET ?";
$types .= "ii";
$params[] = $records_per_page;
$params[] = $offset;

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$teachers = $stmt->get_result();
$stmt->close();

// Get departments for filter
$departments = getDepartments($conn);

// Stats
$totalTeachers = (int) $conn->query("SELECT COUNT(*) as count FROM teachers")->fetch_assoc()['count'];
$activeTeachers = (int) $conn->query("SELECT COUNT(*) as count FROM teachers t JOIN users u ON t.user_id = u.id WHERE u.status = 'active'")->fetch_assoc()['count'];
$totalDepts = count($departments);
$totalSubjects = (int) $conn->query("SELECT COUNT(*) as count FROM subjects")->fetch_assoc()['count'];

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
        .teachers-container { padding: 1.5rem; max-width: 100%; }

        /* Page Header - Modern & Responsive */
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
            font-size: clamp(1.5rem, 4vw, 1.875rem);
            font-weight: 800;
            color: var(--text-main);
            letter-spacing: -0.025em;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .header-actions {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .header-actions .btn {
            white-space: nowrap;
        }

        /* Stats Grid - Attractive Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.25rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--bg-card);
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }

        .stat-card:hover::before {
            transform: scaleX(1);
        }

        .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            transition: transform 0.3s ease;
        }

        .stat-card:hover .stat-icon {
            transform: scale(1.1) rotate(5deg);
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 800;
            color: var(--text-main);
            line-height: 1;
            margin-bottom: 0.25rem;
        }

        .stat-label {
            font-size: 0.875rem;
            color: var(--text-muted);
            font-weight: 500;
        }

        /* Filters Section - Modern Design */
        .filters-section {
            background: var(--bg-card);
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-color);
            margin-bottom: 2rem;
            box-shadow: var(--shadow-sm);
        }

        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            align-items: end;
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
            transition: all 0.2s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        /* Data Table Container */
        .data-table-container {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
        }

        /* Modern Data Table */
        .data-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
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

        .data-table th a {
            color: var(--text-muted);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: color 0.2s;
        }

        .data-table th a:hover {
            color: var(--primary);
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

        /* Teacher Info - Enhanced */
        .form-actions {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .form-actions .btn {
            flex: 1;
            white-space: nowrap;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .btn-filter {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
        }

        .btn-filter:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(99, 102, 241, 0.4);
        }

        .btn-clear {
            background: white;
            border: 1px solid var(--border-color);
            color: var(--text-muted);
        }

        .btn-clear:hover {
            background: #f1f5f9;
            color: var(--text-main);
            border-color: var(--text-muted);
        }

        .teacher-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .teacher-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.125rem;
            box-shadow: 0 4px 10px rgba(99, 102, 241, 0.3);
            flex-shrink: 0;
        }

        .teacher-name {
            font-weight: 600;
            color: var(--text-main);
            display: block;
            font-size: 0.9375rem;
        }

        .teacher-id {
            font-size: 0.75rem;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        /* Modern Badges */
        .badge {
            padding: 0.5rem 1rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
        }

        .badge-active {
            background: linear-gradient(135deg, #dcfce7, #bbf7d0);
            color: #166534;
        }

        .badge-active::before {
            content: '';
            width: 6px;
            height: 6px;
            background: #22c55e;
            border-radius: 50%;
        }

        .badge-inactive {
            background: linear-gradient(135deg, #fef2f2, #fecaca);
            color: #991b1b;
        }

        .badge-inactive::before {
            content: '';
            width: 6px;
            height: 6px;
            background: #ef4444;
            border-radius: 50%;
        }

        /* Action Buttons - Modern */
        .action-btns {
            display: flex;
            gap: 0.5rem;
        }

        .btn-icon {
            width: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            background: white;
            color: var(--text-muted);
            transition: all 0.2s;
            cursor: pointer;
        }

        .btn-icon:hover {
            border-color: var(--primary);
            color: var(--primary);
            background: rgba(99, 102, 241, 0.1);
            transform: translateY(-2px);
        }

        .btn-icon.text-red-500:hover {
            border-color: var(--danger);
            color: var(--danger);
            background: rgba(239, 68, 68, 0.1);
        }

        /* Pagination - Enhanced */
        .pagination {
            padding: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--bg-surface);
            border-top: 1px solid var(--border-color);
            flex-wrap: wrap;
            gap: 1rem;
        }

        .pagination-info {
            font-size: 0.875rem;
            color: var(--text-main);
            font-weight: 500;
        }

        .pagination-info strong {
            color: var(--text-main);
            font-weight: 700;
        }

        body.dark-mode .pagination {
            background: rgba(30, 41, 59, 0.5);
        }

        body.dark-mode .pagination-info {
            color: #cbd5e1;
        }

        .pagination .flex {
            display: flex;
            gap: 0.5rem;
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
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

        /* Bulk Actions Bar - Modern Floating */
        .bulk-actions-bar {
            display: none;
            position: fixed;
            bottom: 2rem;
            left: 50%;
            transform: translateX(-50%);
            background: linear-gradient(135deg, #1e293b, #334155);
            color: white;
            padding: 1rem 1.5rem;
            border-radius: 16px;
            box-shadow: 0 20px 40px -10px rgba(0,0,0,0.4);
            z-index: 1000;
            align-items: center;
            gap: 1rem;
            border: 1px solid rgba(255,255,255,0.1);
        }

        .bulk-actions-bar.active {
            display: flex;
            animation: slideUp 0.3s ease;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateX(-50%) translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateX(-50%) translateY(0);
            }
        }

        #selectedCount {
            font-weight: 600;
            white-space: nowrap;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--text-muted);
        }

        .empty-state svg {
            width: 64px;
            height: 64px;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        /* Checkbox Styling */
        input[type="checkbox"] {
            width: 18px;
            height: 18px;
            border-radius: 4px;
            border: 2px solid var(--border-color);
            cursor: pointer;
            accent-color: var(--primary);
        }

        /* ==================== RESPONSIVE DESIGN ==================== */

        /* Tablet (768px - 1024px) */
        @media (max-width: 1024px) {
            .teachers-container {
                padding: 1rem;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }

            .filters-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .data-table th,
            .data-table td {
                padding: 1rem;
            }
        }

        /* Mobile (< 768px) */
        @media (max-width: 768px) {
            .teachers-container {
                padding: 0.75rem;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .header-actions {
                width: 100%;
                justify-content: stretch;
            }

            .header-actions .btn {
                flex: 1;
                justify-content: center;
            }

            /* Mobile Stats - Horizontal Scroll */
            .stats-grid {
                display: flex;
                overflow-x: auto;
                gap: 0.75rem;
                padding-bottom: 0.5rem;
                scrollbar-width: none;
                -ms-overflow-style: none;
            }

            .stats-grid::-webkit-scrollbar {
                display: none;
            }

            .stat-card {
                min-width: 160px;
                flex-shrink: 0;
                padding: 1rem;
            }

            .stat-icon {
                width: 44px;
                height: 44px;
            }

            .stat-value {
                font-size: 1.5rem;
            }

            /* Mobile Filters - Stacked */
            .filters-section {
                padding: 1rem;
            }

            .filters-grid {
                grid-template-columns: 1fr;
                gap: 0.75rem;
            }

            /* Mobile Table - Card View */
            .data-table-container {
                background: transparent;
                border: none;
                box-shadow: none;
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
                padding: 0.5rem 0;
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

            .data-table td:first-child {
                justify-content: flex-start;
                gap: 0.75rem;
            }

            .data-table td:first-child::before {
                display: none;
            }

            .teacher-info {
                flex-direction: row;
                align-items: center;
            }

            .action-btns {
                justify-content: flex-end;
            }

            /* Mobile Pagination */
            .pagination {
                flex-direction: column;
                text-align: center;
                padding: 1rem;
            }

            .pagination .flex {
                width: 100%;
                justify-content: center;
            }

            /* Mobile Bulk Actions */
            .bulk-actions-bar {
                bottom: 1rem;
                left: 1rem;
                right: 1rem;
                transform: none;
                border-radius: 12px;
                flex-wrap: wrap;
                justify-content: center;
                padding: 0.75rem 1rem;
            }

            .bulk-actions-bar.active {
                animation: slideUpMobile 0.3s ease;
            }

            @keyframes slideUpMobile {
                from {
                    opacity: 0;
                    transform: translateY(20px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
        }

        /* Small Mobile (< 480px) */
        @media (max-width: 480px) {
            .page-title {
                font-size: 1.25rem;
            }

            .header-actions {
                flex-direction: column;
            }

            .stat-card {
                min-width: 140px;
            }

            .teacher-avatar {
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }

            .btn-icon {
                width: 34px;
                height: 34px;
            }
        }

        /* Print Styles */
        @media print {
            .app-sidebar,
            .app-topbar,
            .header-actions,
            .filters-section,
            .bulk-actions-bar,
            .action-btns,
            .pagination {
                display: none !important;
            }

            .app-content {
                margin-left: 0;
                padding: 0;
            }

            .data-table-container {
                box-shadow: none;
                border: 1px solid #ccc;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <div class="teachers-container">
                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?php echo $messageType; ?> mb-4">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                
                <div class="page-header">
                    <h1 class="page-title">Teacher Directory</h1>
                    <div class="header-actions">
                        <button onclick="window.location.href='teacher-add.php'" class="btn btn-primary">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mr-2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="16" x2="22" y1="11" y2="11"/></svg>
                            Add New Teacher
                        </button>
                        <button onclick="document.getElementById('importFile').click()" class="btn btn-outline">
                            Bulk Import
                        </button>
                        <input type="file" id="importFile" hidden accept=".csv">
                    </div>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: #e0e7ff; color: #4338ca;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </div>
                        <div class="stat-value"><?php echo $totalTeachers; ?></div>
                        <div class="stat-label">Total Teachers</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: #dcfce7; color: #15803d;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        </div>
                        <div class="stat-value"><?php echo $activeTeachers; ?></div>
                        <div class="stat-label">Active Staff</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: #fef9c3; color: #a16207;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                        </div>
                        <div class="stat-value"><?php echo $totalDepts; ?></div>
                        <div class="stat-label">Departments</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: #fee2e2; color: #b91c1c;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                        </div>
                        <div class="stat-value"><?php echo $totalSubjects; ?></div>
                        <div class="stat-label">Subjects</div>
                    </div>
                </div>
                
                <div class="filters-section">
                    <form action="" method="GET" class="filters-grid">
                        <div class="form-group">
                            <label>Search</label>
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" class="form-control" placeholder="Name, ID, or Email...">
                        </div>
                        <div class="form-group">
                            <label>Department</label>
                            <select name="department" class="form-control">
                                <option value="">All Departments</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo $dept['id']; ?>" <?php echo $dept_filter == $dept['id'] ? 'selected' : ''; ?>>
                                        <?php echo $dept['name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status" class="form-control">
                                <option value="">All Status</option>
                                <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Subject</label>
                            <select name="subject" class="form-control">
                                <option value="">All Subjects</option>
                                <?php 
                                $all_subjects = getSubjects($conn);
                                foreach ($all_subjects as $sub): ?>
                                    <option value="<?php echo $sub['name']; ?>" <?php echo $subject_filter == $sub['name'] ? 'selected' : ''; ?>>
                                        <?php echo $sub['name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label style="visibility: hidden;">Actions</label>
                            <div class="form-actions">
                                <button type="submit" class="btn btn-filter">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                                    Filter
                                </button>
                                <a href="teachers.php" class="btn btn-clear">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 4v6h-6"></path><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path></svg>
                                    Clear
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
                
                <form id="bulkForm" action="" method="POST">
                    <div class="data-table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th><a href="<?php echo getSortUrl('name', $sort_by, $sort_order); ?>">Teacher Name</a></th>
                                    <th><a href="<?php echo getSortUrl('teacher_id_card', $sort_by, $sort_order); ?>">Teacher ID</a></th>
                                    <th><a href="<?php echo getSortUrl('department_name', $sort_by, $sort_order); ?>">Department</a></th>
                                    <th>Subject</th>
                                    <th><a href="<?php echo getSortUrl('designation', $sort_by, $sort_order); ?>">Designation</a></th>
                                    <th><a href="<?php echo getSortUrl('status', $sort_by, $sort_order); ?>">Status</a></th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($teachers->num_rows > 0): ?>
                                    <?php while ($teacher = $teachers->fetch_assoc()): ?>
                                        <tr>
                                            <td data-label="Teacher Name">
                                                <div class="teacher-info">
                                                    <div class="teacher-avatar">
                                                        <?php echo strtoupper(substr($teacher['name'], 0, 1)); ?>
                                                    </div>
                                                    <div>
                                                        <span class="teacher-name"><?php echo htmlspecialchars($teacher['name']); ?></span>
                                                        <span class="teacher-id"><?php echo htmlspecialchars($teacher['email']); ?></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td data-label="Teacher ID"><span class="font-mono text-sm"><?php echo htmlspecialchars($teacher['teacher_id_card'] ?? 'N/A'); ?></span></td>
                                            <td data-label="Department"><?php echo htmlspecialchars($teacher['department_name'] ?? 'Unassigned'); ?></td>
                                            <td data-label="Subject">
                                                <span class="text-xs font-semibold px-2 py-1 bg-indigo-50 text-indigo-700 rounded-md">
                                                    <?php echo htmlspecialchars($teacher['subject_specialization'] ?? 'N/A'); ?>
                                                </span>
                                            </td>
                                            <td data-label="Designation"><?php echo htmlspecialchars($teacher['designation'] ?? 'N/A'); ?></td>
                                            <td data-label="Status">
                                                <span class="badge badge-<?php echo $teacher['user_status']; ?>">
                                                    <?php echo ucfirst($teacher['user_status']); ?>
                                                </span>
                                            </td>
                                            <td data-label="Actions">
                                                <div class="action-btns">
                                                    <a href="teacher-details.php?id=<?php echo $teacher['id']; ?>" class="btn-icon" title="View Profile">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                                    </a>
                                                    <a href="teacher-edit.php?id=<?php echo $teacher['id']; ?>" class="btn-icon" title="Edit">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                    </a>
                                                    <a href="?deactivate=<?php echo $teacher['id']; ?>" class="btn-icon text-red-500" title="Deactivate" onclick="return confirm('Are you sure you want to deactivate this teacher?')">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7">
                                            <div class="empty-state">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                                </svg>
                                                <p>No teachers found matching your criteria.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        
                        <div class="pagination">
                            <div class="pagination-info">
                                Showing <strong><?php echo $offset + 1; ?></strong> to <strong><?php echo min($offset + $records_per_page, $totalRecords); ?></strong> of <strong><?php echo $totalRecords; ?></strong> entries
                            </div>
                            <div class="flex gap-2">
                                <?php if ($current_page > 1): ?>
                                    <a href="?page=<?php echo $current_page - 1; ?>&<?php echo http_build_query(array_diff_key($_GET, ['page' => ''])); ?>" class="btn btn-outline btn-sm">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                                        Previous
                                    </a>
                                <?php endif; ?>

                                <?php if ($current_page < $total_pages): ?>
                                    <a href="?page=<?php echo $current_page + 1; ?>&<?php echo http_build_query(array_diff_key($_GET, ['page' => ''])); ?>" class="btn btn-outline btn-sm">
                                        Next
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
