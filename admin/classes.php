<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'admin') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Class Management";

// Handle form submissions
$message = '';
$messageType = '';

// Delete class
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $classId = intval($_GET['delete']);
    
    // Check if class has students
    $checkStmt = $conn->prepare("SELECT COUNT(*) as count FROM students WHERE class_id = ?");
    $checkStmt->bind_param("i", $classId);
    $checkStmt->execute();
    $result = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();
    
    if ($result['count'] > 0) {
        $message = "Cannot delete class with assigned students. Reassign students first.";
        $messageType = 'error';
    } else {
        $deleteStmt = $conn->prepare("DELETE FROM classes WHERE class_id = ?");
        $deleteStmt->bind_param("i", $classId);
        if ($deleteStmt->execute()) {
            logActivity($conn, $_SESSION['user_id'], "Deleted class ID: $classId");
            $message = "Class deleted successfully!";
            $messageType = 'success';
        } else {
            $message = "Failed to delete class.";
            $messageType = 'error';
        }
        $deleteStmt->close();
    }
}

// Add/Update class
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_class'])) {
        $classId = $_POST['class_id'] ?? '';
        $className = sanitizeInput($_POST['class_name'] ?? '');
        $classLevel = sanitizeInput($_POST['class_level'] ?? '');
        $section = sanitizeInput($_POST['section'] ?? '');
        $classTeacherId = !empty($_POST['class_teacher_id']) ? intval($_POST['class_teacher_id']) : null;
        $maxCapacity = intval($_POST['maximum_capacity'] ?? 40);
        $academicYear = sanitizeInput($_POST['academic_year'] ?? '');
        $status = sanitizeInput($_POST['status'] ?? 'active');
        
        // Validation
        if (empty($className) || empty($classLevel) || empty($section) || empty($academicYear)) {
            $message = "Please fill all required fields.";
            $messageType = 'error';
        } else {
            if (!empty($classId)) {
                // Update existing class
                $updateStmt = $conn->prepare("UPDATE classes SET class_name = ?, class_level = ?, section = ?, 
                                              class_teacher_id = ?, maximum_capacity = ?, academic_year = ?, status = ? 
                                              WHERE class_id = ?");
                $updateStmt->bind_param("sssiissi", $className, $classLevel, $section, $classTeacherId, 
                                       $maxCapacity, $academicYear, $status, $classId);
                if ($updateStmt->execute()) {
                    logActivity($conn, $_SESSION['user_id'], "Updated class: $className $section");
                    $message = "Class updated successfully!";
                    $messageType = 'success';
                } else {
                    $message = "Failed to update class.";
                    $messageType = 'error';
                }
                $updateStmt->close();
            } else {
                // Insert new class
                $insertStmt = $conn->prepare("INSERT INTO classes (class_name, class_level, section, class_teacher_id, 
                                              maximum_capacity, academic_year, status) 
                                              VALUES (?, ?, ?, ?, ?, ?, ?)");
                $insertStmt->bind_param("sssiiss", $className, $classLevel, $section, $classTeacherId, 
                                       $maxCapacity, $academicYear, $status);
                if ($insertStmt->execute()) {
                    logActivity($conn, $_SESSION['user_id'], "Created class: $className $section");
                    $message = "Class created successfully!";
                    $messageType = 'success';
                } else {
                    $message = "Failed to create class. " . $conn->error;
                    $messageType = 'error';
                }
                $insertStmt->close();
            }
        }
    }
}

// Get available teachers for dropdown
$teachersQuery = $conn->query("SELECT t.id as teacher_id, u.name, t.class_assigned 
                               FROM teachers t 
                               JOIN users u ON t.user_id = u.id 
                               WHERE u.status = 'active' 
                               ORDER BY u.name");
$teachers = [];
while ($teacher = $teachersQuery->fetch_assoc()) {
    $teachers[] = $teacher;
}

// Get unique academic years first to set default filter
$yearsQuery = $conn->query("SELECT DISTINCT academic_year FROM classes ORDER BY academic_year DESC");
$academicYears = [];
while ($year = $yearsQuery->fetch_assoc()) {
    $academicYears[] = $year['academic_year'];
}

// Set default academic year if not in database
if (empty($academicYears)) {
    $currentYear = date('Y');
    $academicYears = ["$currentYear-" . substr($currentYear + 1, 2)];
}

// Get filter parameters
$filterYear = $_GET['academic_year'] ?? $academicYears[0];
$filterStatus = $_GET['status'] ?? 'all';

// Get classes with teacher names
$query = "SELECT c.*, u.name as teacher_name 
          FROM classes c 
          LEFT JOIN teachers t ON c.class_teacher_id = t.id 
          LEFT JOIN users u ON t.user_id = u.id 
          WHERE c.academic_year = ?";
$params = [$filterYear];
$types = "s";

if ($filterStatus !== 'all') {
    $query .= " AND c.status = ?";
    $params[] = $filterStatus;
    $types .= "s";
}

$query .= " ORDER BY c.class_level, c.class_name, c.section";

$classesStmt = $conn->prepare($query);
$classesStmt->bind_param($types, ...$params);
$classesStmt->execute();
$classes = $classesStmt->get_result();

// Get class statistics
$statsQuery = $conn->prepare("SELECT 
    COUNT(*) as total_classes,
    SUM(current_student_count) as total_students,
    SUM(maximum_capacity) as total_capacity,
    ROUND(AVG(CASE WHEN maximum_capacity > 0 THEN (current_student_count * 100.0 / maximum_capacity) ELSE 0 END), 1) as avg_occupancy
    FROM classes WHERE academic_year = ? AND status = 'active'");
$statsQuery->bind_param("s", $filterYear);
$statsQuery->execute();
$stats = $statsQuery->get_result()->fetch_assoc();
$statsQuery->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | School ERP</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
    <style>
        .filters-bar {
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
        
        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .stat-box {
            background: var(--bg-card);
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .stat-box-icon {
            width: 56px;
            height: 56px;
            border-radius: var(--radius);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .stat-box-icon.primary {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary);
        }
        
        .stat-box-icon.success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }
        
        .stat-box-icon.secondary {
            background: rgba(168, 85, 247, 0.1);
            color: var(--secondary);
        }
        
        .stat-box-icon.warning {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }
        
        .stat-box-info {
            display: flex;
            flex-direction: column;
        }
        
        .stat-box-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-main);
        }
        
        .stat-box-label {
            font-size: 0.875rem;
            color: var(--text-muted);
        }
        
        .classes-table {
            width: 100%;
            border-collapse: collapse;
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow);
        }
        
        .classes-table th,
        .classes-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }
        
        .classes-table th {
            background: var(--bg-body);
            font-weight: 600;
            color: var(--text-muted);
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .classes-table tr:hover {
            background: var(--bg-body);
        }
        
        .class-name {
            font-weight: 600;
            color: var(--text-main);
        }
        
        .class-section {
            font-size: 0.75rem;
            color: var(--text-muted);
        }
        
        .capacity-bar {
            width: 100%;
            height: 8px;
            background: var(--bg-body);
            border-radius: 4px;
            overflow: hidden;
        }
        
        .capacity-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 0.3s ease;
        }
        
        .capacity-fill.high { background: var(--success); }
        .capacity-fill.medium { background: var(--warning); }
        .capacity-fill.low { background: var(--danger); }
        
        .capacity-text {
            font-size: 0.875rem;
            font-weight: 500;
            margin-top: 0.25rem;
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
        
        .status-badge.inactive {
            background: rgba(107, 114, 128, 0.1);
            color: var(--text-muted);
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.show {
            display: flex;
        }
        
        .modal-content {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            width: 100%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            margin: 1rem;
        }
        
        .modal-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-body {
            padding: 1.5rem;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-main);
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            font-size: 0.875rem;
            background: var(--bg-body);
            color: var(--text-main);
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        .close-btn {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-muted);
        }
        
        .close-btn:hover {
            color: var(--text-main);
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-icon {
            width: 36px;
            height: 36px;
            border-radius: var(--radius);
            border: 1px solid var(--border-color);
            background: var(--bg-card);
            color: var(--text-muted);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }
        
        .btn-icon:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .btn-icon.delete:hover {
            background: var(--danger);
            border-color: var(--danger);
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .stats-overview {
                grid-template-columns: repeat(2, 1fr);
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
            
            <!-- Statistics Overview -->
            <div class="stats-overview">
                <div class="stat-box">
                    <div class="stat-box-icon primary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                        </svg>
                    </div>
                    <div class="stat-box-info">
                        <span class="stat-box-value"><?php echo $stats['total_classes'] ?? 0; ?></span>
                        <span class="stat-box-label">Total Classes</span>
                    </div>
                </div>
                
                <div class="stat-box">
                    <div class="stat-box-icon success">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                        </svg>
                    </div>
                    <div class="stat-box-info">
                        <span class="stat-box-value"><?php echo $stats['total_students'] ?? 0; ?></span>
                        <span class="stat-box-label">Total Students</span>
                    </div>
                </div>
                
                <div class="stat-box">
                    <div class="stat-box-icon secondary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/>
                        </svg>
                    </div>
                    <div class="stat-box-info">
                        <span class="stat-box-value"><?php echo $stats['total_capacity'] ?? 0; ?></span>
                        <span class="stat-box-label">Total Capacity</span>
                    </div>
                </div>
                
                <div class="stat-box">
                    <div class="stat-box-icon warning">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>
                        </svg>
                    </div>
                    <div class="stat-box-info">
                        <span class="stat-box-value"><?php echo $stats['avg_occupancy'] ?? 0; ?>%</span>
                        <span class="stat-box-label">Avg Occupancy</span>
                    </div>
                </div>
            </div>
            
            <!-- Filters and Actions -->
            <div class="card">
                <form method="GET" class="filters-bar">
                    <div class="filter-group">
                        <label>Academic Year</label>
                        <select name="academic_year" class="input-control" onchange="this.form.submit()">
                            <?php foreach ($academicYears as $year): ?>
                                <option value="<?php echo $year; ?>" <?php echo $filterYear == $year ? 'selected' : ''; ?>>
                                    <?php echo $year; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Status</label>
                        <select name="status" class="input-control" onchange="this.form.submit()">
                            <option value="all">All</option>
                            <option value="active" <?php echo $filterStatus == 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $filterStatus == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <button type="button" onclick="openModal()" class="btn btn-primary" style="height: fit-content; margin-left: auto;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/>
                        </svg>
                        Add Class
                    </button>
                </form>
            </div>
            
            <!-- Classes Table -->
            <div class="card" style="padding: 0; overflow: hidden;">
                <table class="classes-table">
                    <thead>
                        <tr>
                            <th>Class</th>
                            <th>Level</th>
                            <th>Teacher</th>
                            <th>Capacity</th>
                            <th>Students</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($classes->num_rows > 0): 
                            while ($class = $classes->fetch_assoc()):
                                $occupancy = $class['maximum_capacity'] > 0 
                                    ? round(($class['current_student_count'] / $class['maximum_capacity']) * 100, 1) 
                                    : 0;
                                $capacityClass = $occupancy >= 90 ? 'low' : ($occupancy >= 70 ? 'medium' : 'high');
                        ?>
                            <tr>
                                <td>
                                    <div class="class-name"><?php echo htmlspecialchars($class['class_name']); ?></div>
                                    <div class="class-section">Section: <?php echo htmlspecialchars($class['section']); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($class['class_level']); ?></td>
                                <td><?php echo $class['teacher_name'] ? htmlspecialchars($class['teacher_name']) : '<span style="color: var(--text-muted)">Not Assigned</span>'; ?></td>
                                <td><?php echo $class['maximum_capacity']; ?></td>
                                <td>
                                    <div class="capacity-bar">
                                        <div class="capacity-fill <?php echo $capacityClass; ?>" style="width: <?php echo $occupancy; ?>%"></div>
                                    </div>
                                    <div class="capacity-text">
                                        <?php echo $class['current_student_count']; ?> / <?php echo $class['maximum_capacity']; ?> (<?php echo $occupancy; ?>%)
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $class['status']; ?>">
                                        <?php echo ucfirst($class['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="class-details.php?id=<?php echo $class['class_id']; ?>" class="btn-icon" title="View Details">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>
                                            </svg>
                                        </a>
                                        <button onclick="editClass(<?php echo htmlspecialchars(json_encode($class)); ?>)" class="btn-icon" title="Edit">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/>
                                            </svg>
                                        </button>
                                        <a href="?delete=<?php echo $class['class_id']; ?>&academic_year=<?php echo $filterYear; ?>&status=<?php echo $filterStatus; ?>" 
                                           class="btn-icon delete" title="Delete" 
                                           onclick="return confirm('Are you sure you want to delete this class?')">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                                            </svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 3rem;">
                                    <div style="color: var(--text-muted);">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 1rem;">
                                            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                                        </svg>
                                        <h3>No Classes Found</h3>
                                        <p>Click "Add Class" to create your first class.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    
    <!-- Add/Edit Modal -->
    <div id="classModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Add New Class</h3>
                <button class="close-btn" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST" class="modal-body">
                <input type="hidden" name="class_id" id="classId">
                <div class="form-row">
                    <div class="form-group">
                        <label>Class Name *</label>
                        <input type="text" name="class_name" id="className" required placeholder="e.g., 10th Grade">
                    </div>
                    <div class="form-group">
                        <label>Class Level *</label>
                        <input type="text" name="class_level" id="classLevel" required placeholder="e.g., Secondary">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Section *</label>
                        <input type="text" name="section" id="section" required placeholder="e.g., A, B, C">
                    </div>
                    <div class="form-group">
                        <label>Academic Year *</label>
                        <input type="text" name="academic_year" id="academicYear" required 
                               value="<?php echo date('Y') . '-' . (date('Y') + 1); ?>" 
                               placeholder="e.g., 2026-27">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Class Teacher</label>
                        <select name="class_teacher_id" id="classTeacherId">
                            <option value="">-- Select Teacher --</option>
                            <?php foreach ($teachers as $teacher): ?>
                                <option value="<?php echo $teacher['teacher_id']; ?>">
                                    <?php echo htmlspecialchars($teacher['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Maximum Capacity</label>
                        <input type="number" name="maximum_capacity" id="maxCapacity" min="1" max="100" value="40">
                    </div>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                    <button type="button" onclick="closeModal()" class="btn btn-outline" style="flex: 1;">Cancel</button>
                    <button type="submit" name="save_class" class="btn btn-primary" style="flex: 1;">Save Class</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openModal() {
            document.getElementById('classModal').classList.add('show');
            document.getElementById('modalTitle').textContent = 'Add New Class';
            document.getElementById('classId').value = '';
            document.getElementById('className').value = '';
            document.getElementById('classLevel').value = '';
            document.getElementById('section').value = '';
            document.getElementById('academicYear').value = '<?php echo date('Y') . '-' . (date('Y') + 1); ?>';
            document.getElementById('classTeacherId').value = '';
            document.getElementById('maxCapacity').value = '40';
            document.getElementById('status').value = 'active';
        }
        
        function editClass(classData) {
            document.getElementById('classModal').classList.add('show');
            document.getElementById('modalTitle').textContent = 'Edit Class';
            document.getElementById('classId').value = classData.class_id;
            document.getElementById('className').value = classData.class_name;
            document.getElementById('classLevel').value = classData.class_level;
            document.getElementById('section').value = classData.section;
            document.getElementById('academicYear').value = classData.academic_year;
            document.getElementById('classTeacherId').value = classData.class_teacher_id || '';
            document.getElementById('maxCapacity').value = classData.maximum_capacity;
            document.getElementById('status').value = classData.status;
        }
        
        function closeModal() {
            document.getElementById('classModal').classList.remove('show');
        }
        
        // Close modal on outside click
        document.getElementById('classModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
    </script>
</body>
</html>
