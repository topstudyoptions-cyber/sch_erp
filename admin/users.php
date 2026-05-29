<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'admin') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "User Management";

// Handle form submissions
$message = '';
$messageType = '';

// Delete user
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $userId = intval($_GET['delete']);
    
    // Prevent deleting own account
    if ($userId == $_SESSION['user_id']) {
        $message = "You cannot delete your own account!";
        $messageType = 'error';
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
        $stmt->bind_param("i", $userId);
        if ($stmt->execute()) {
            logActivity($conn, $_SESSION['user_id'], "Deleted user ID: $userId");
            $message = "User deleted successfully!";
            $messageType = 'success';
        } else {
            $message = "Error deleting user. Cannot delete admins or users with related records.";
            $messageType = 'error';
        }
        $stmt->close();
    }
}

// Toggle user status
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $userId = intval($_GET['toggle']);
    $newStatus = $_GET['status'] ?? 'active';
    
    if ($userId == $_SESSION['user_id']) {
        $message = "You cannot change your own status!";
        $messageType = 'error';
    } else {
        $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $newStatus, $userId);
        if ($stmt->execute()) {
            logActivity($conn, $_SESSION['user_id'], "Changed user ID: $userId status to $newStatus");
            $message = "User status updated to " . ucfirst($newStatus) . "!";
            $messageType = 'success';
        }
        $stmt->close();
    }
}

// Add new user
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    $name = sanitizeInput($_POST['name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $role = sanitizeInput($_POST['role'] ?? 'student');
    $password = $_POST['password'] ?? '';
    
    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        $message = "Name, Email, and Password are required!";
        $messageType = 'error';
    } elseif (!validateEmail($email)) {
        $message = "Invalid email format!";
        $messageType = 'error';
    } else {
        // Check if email exists
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $checkStmt->bind_param("s", $email);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows > 0) {
            $message = "Email already exists!";
            $messageType = 'error';
        } else {
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, phone, role, status) VALUES (?, ?, ?, ?, ?, 'active')");
            $stmt->bind_param("sssss", $name, $email, $password, $phone, $role);
            
            if ($stmt->execute()) {
                $newUserId = $stmt->insert_id;
                
                // Create role-specific records
                if ($role == 'student') {
                    $grNumber = generateGRNumber($conn);
                    $enrollmentNumber = generateEnrollmentNumber($conn);
                    $studentStmt = $conn->prepare("INSERT INTO students (user_id, gr_number, enrollment_number, gender) VALUES (?, ?, ?, 'Other')");
                    $studentStmt->bind_param("iss", $newUserId, $grNumber, $enrollmentNumber);
                    $studentStmt->execute();
                    $studentStmt->close();
                } elseif ($role == 'teacher') {
                    $teacherStmt = $conn->prepare("INSERT INTO teachers (user_id, subject) VALUES (?, 'Not Assigned')");
                    $teacherStmt->bind_param("i", $newUserId);
                    $teacherStmt->execute();
                    $teacherStmt->close();
                } elseif ($role == 'registrar') {
                    $registrarStmt = $conn->prepare("INSERT INTO registrars (user_id, department) VALUES (?, 'Administration')");
                    $registrarStmt->bind_param("i", $newUserId);
                    $registrarStmt->execute();
                    $registrarStmt->close();
                }
                
                logActivity($conn, $_SESSION['user_id'], "Created new user: $name ($role)");
                $message = "User created successfully!";
                $messageType = 'success';
            } else {
                $message = "Error creating user!";
                $messageType = 'error';
            }
            $stmt->close();
        }
        $checkStmt->close();
    }
}

// Edit user
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'edit') {
    $userId = intval($_POST['user_id'] ?? 0);
    $name = sanitizeInput($_POST['name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $role = sanitizeInput($_POST['role'] ?? '');
    
    if (empty($name) || empty($email)) {
        $message = "Name and Email are required!";
        $messageType = 'error';
    } elseif (!validateEmail($email)) {
        $message = "Invalid email format!";
        $messageType = 'error';
    } else {
        // Check if email exists for other users
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $checkStmt->bind_param("si", $email, $userId);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows > 0) {
            $message = "Email already exists for another user!";
            $messageType = 'error';
        } else {
            $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?");
            $stmt->bind_param("sssi", $name, $email, $phone, $userId);
            
            if ($stmt->execute()) {
                logActivity($conn, $_SESSION['user_id'], "Updated user ID: $userId");
                $message = "User updated successfully!";
                $messageType = 'success';
            } else {
                $message = "Error updating user!";
                $messageType = 'error';
            }
            $stmt->close();
        }
        $checkStmt->close();
    }
}

// Get filter parameters
$category = $_GET['category'] ?? 'all';
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? 'all';

// Build query
$query = "SELECT u.* FROM users u 
          LEFT JOIN students s ON u.id = s.user_id 
          LEFT JOIN teachers t ON u.id = t.user_id 
          WHERE 1=1";
$params = [];
$types = "";

if ($category !== 'all') {
    $query .= " AND u.role = ?";
    $params[] = $category;
    $types .= "s";
}

if ($status !== 'all') {
    $query .= " AND u.status = ?";
    $params[] = $status;
    $types .= "s";
}

if (!empty($search)) {
    $query .= " AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR s.gr_number LIKE ? OR s.enrollment_number LIKE ? OR t.teacher_id_card LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "ssssss";
}

$query .= " ORDER BY u.created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$users = $stmt->get_result();

// Get counts for each category
$counts = [];
$countResult = $conn->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
while ($row = $countResult->fetch_assoc()) {
    $counts[$row['role']] = $row['count'];
}
$totalCount = array_sum($counts);

// Get user to edit
$editUser = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editId = intval($_GET['edit']);
    $editStmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $editStmt->bind_param("i", $editId);
    $editStmt->execute();
    $editResult = $editStmt->get_result();
    $editUser = $editResult->fetch_assoc();
    $editStmt->close();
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
        /* Additional styles for user management */
        .category-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }
        
        .category-tab {
            padding: 0.75rem 1.25rem;
            border-radius: var(--radius);
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            color: var(--text-muted);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .category-tab:hover {
            background: var(--bg-body);
            color: var(--text-main);
        }
        
        .category-tab.active {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border-color: transparent;
        }
        
        .category-tab .count {
            background: rgba(255,255,255,0.2);
            padding: 0.125rem 0.5rem;
            border-radius: 1rem;
            font-size: 0.75rem;
        }
        
        .category-tab.active .count {
            background: rgba(255,255,255,0.3);
        }
        
        .search-bar {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }
        
        .search-input {
            flex: 1;
            min-width: 250px;
        }
        
        .users-table {
            width: 100%;
            border-collapse: collapse;
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow);
        }
        
        .users-table th,
        .users-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }
        
        .users-table th {
            background: var(--bg-body);
            font-weight: 600;
            color: var(--text-muted);
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .users-table tr:hover {
            background: var(--bg-body);
        }
        
        .users-table tr:last-child td {
            border-bottom: none;
        }
        
        .role-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.375rem 0.75rem;
            border-radius: 2rem;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .role-badge.student {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary);
        }
        
        .role-badge.teacher {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }
        
        .role-badge.registrar {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }
        
        .role-badge.admin {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.375rem 0.75rem;
            border-radius: 2rem;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-badge.active {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }
        
        .status-badge.inactive {
            background: rgba(100, 116, 139, 0.1);
            color: var(--text-muted);
        }
        
        .status-badge.suspended {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }
        
        .action-btns {
            display: flex;
            gap: 0.5rem;
        }
        
        .action-btn {
            padding: 0.5rem;
            border-radius: var(--radius);
            border: none;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .action-btn.edit {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary);
        }
        
        .action-btn.edit:hover {
            background: var(--primary);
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
        
        .action-btn.toggle {
            background: rgba(100, 116, 139, 0.1);
            color: var(--text-muted);
        }
        
        .action-btn.toggle:hover {
            background: var(--text-muted);
            color: white;
        }
        
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            backdrop-filter: blur(4px);
        }
        
        .modal {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            padding: 2rem;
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
            transition: var(--transition);
        }
        
        .modal-close:hover {
            color: var(--text-main);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .users-table {
                font-size: 0.875rem;
            }
            
            .users-table th,
            .users-table td {
                padding: 0.75rem 0.5rem;
            }
            
            .hide-mobile {
                display: none;
            }
        }
        
        .alert {
            padding: 1rem 1.5rem;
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
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--text-muted);
        }
        
        .empty-state svg {
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        .user-avatar {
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
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .user-details {
            display: flex;
            flex-direction: column;
        }
        
        .user-name {
            font-weight: 600;
            color: var(--text-main);
        }
        
        .user-email {
            font-size: 0.75rem;
            color: var(--text-muted);
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <?php if (!empty($message)): ?>
                <div class="alert <?php echo $messageType; ?>">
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
            
            <!-- Category Tabs -->
            <div class="category-tabs">
                <a href="?category=all<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
                   class="category-tab <?php echo $category === 'all' ? 'active' : ''; ?>">
                    All Users
                    <span class="count"><?php echo $totalCount; ?></span>
                </a>
                <a href="?category=student<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
                   class="category-tab <?php echo $category === 'student' ? 'active' : ''; ?>">
                    Students
                    <span class="count"><?php echo $counts['student'] ?? 0; ?></span>
                </a>
                <a href="?category=teacher<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
                   class="category-tab <?php echo $category === 'teacher' ? 'active' : ''; ?>">
                    Teachers
                    <span class="count"><?php echo $counts['teacher'] ?? 0; ?></span>
                </a>
                <a href="?category=registrar<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
                   class="category-tab <?php echo $category === 'registrar' ? 'active' : ''; ?>">
                    Registrars
                    <span class="count"><?php echo $counts['registrar'] ?? 0; ?></span>
                </a>
                <a href="?category=admin<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
                   class="category-tab <?php echo $category === 'admin' ? 'active' : ''; ?>">
                    Admins
                    <span class="count"><?php echo $counts['admin'] ?? 0; ?></span>
                </a>
            </div>
            
            <!-- Search and Add User -->
            <div class="search-bar">
                <form method="GET" class="search-input" style="display: flex; gap: 0.5rem;">
                    <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
                    <input type="text" name="search" class="input-control" placeholder="Search by name, email, phone, or unique ID..." 
                           value="<?php echo htmlspecialchars($search); ?>" style="flex: 1;">
                    <button type="submit" class="btn btn-primary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"/>
                            <path d="m21 21-4.3-4.3"/>
                        </svg>
                        Search
                    </button>
                    <?php if (!empty($search)): ?>
                        <a href="?category=<?php echo $category; ?>" class="btn btn-outline">Clear</a>
                    <?php endif; ?>
                </form>
                <button onclick="openModal('addUserModal')" class="btn btn-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <line x1="19" x2="19" y1="8" y2="14"/>
                        <line x1="16" x2="22" y1="11" y2="11"/>
                    </svg>
                    Add User
                </button>
            </div>
            
            <!-- Users Table -->
            <div class="card" style="padding: 0; overflow: hidden;">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Role</th>
                            <th class="hide-mobile">Phone</th>
                            <th>Status</th>
                            <th class="hide-mobile">Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($users->num_rows > 0): ?>
                            <?php while ($user = $users->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div class="user-info">
                                            <div class="user-avatar">
                                                <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                            </div>
                                            <div class="user-details">
                                                <span class="user-name"><?php echo htmlspecialchars($user['name']); ?></span>
                                                <span class="user-email"><?php echo htmlspecialchars($user['email']); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="role-badge <?php echo $user['role']; ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td class="hide-mobile">
                                        <?php echo $user['phone'] ? htmlspecialchars($user['phone']) : '<em style="color: var(--text-muted);">Not set</em>'; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo $user['status']; ?>">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="currentColor">
                                                <circle cx="12" cy="12" r="10"/>
                                            </svg>
                                            <?php echo ucfirst($user['status']); ?>
                                        </span>
                                    </td>
                                    <td class="hide-mobile">
                                        <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                                    </td>
                                    <td>
                                        <div class="action-btns">
                                            <a href="?edit=<?php echo $user['id']; ?>&category=<?php echo $category; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
                                               class="action-btn edit" title="Edit">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/>
                                                </svg>
                                            </a>
                                            <?php if ($user['status'] === 'active'): ?>
                                                <a href="?toggle=<?php echo $user['id']; ?>&status=inactive&category=<?php echo $category; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
                                                   class="action-btn toggle" title="Deactivate"
                                                   onclick="return confirm('Deactivate this user?')">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                        <path d="M18 6 6 18"/>
                                                        <path d="m6 6 12 12"/>
                                                    </svg>
                                                </a>
                                            <?php else: ?>
                                                <a href="?toggle=<?php echo $user['id']; ?>&status=active&category=<?php echo $category; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
                                                   class="action-btn toggle" title="Activate"
                                                   onclick="return confirm('Activate this user?')">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                        <path d="M20 6 9 17l-5-5"/>
                                                    </svg>
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($user['id'] != $_SESSION['user_id'] && $user['role'] !== 'admin'): ?>
                                                <a href="?delete=<?php echo $user['id']; ?>&category=<?php echo $category; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
                                                   class="action-btn delete" title="Delete"
                                                   onclick="return confirm('Delete this user permanently?')">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                        <path d="M3 6h18"/>
                                                        <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                                                        <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                                                    </svg>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                            <circle cx="9" cy="7" r="4"/>
                                            <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                        </svg>
                                        <h3>No users found</h3>
                                        <p>Try adjusting your search or add a new user.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    
    <!-- Add User Modal -->
    <div id="addUserModal" class="modal-overlay" style="display: none;">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Add New User</h3>
                <button class="modal-close" onclick="closeModal('addUserModal')">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 6 6 18"/>
                        <path d="m6 6 12 12"/>
                    </svg>
                </button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="name" class="input-control" required placeholder="Enter full name">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" class="input-control" required placeholder="user@example.com">
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="tel" name="phone" class="input-control" placeholder="+91 98765 43210">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Role *</label>
                        <select name="role" class="input-control" required>
                            <option value="student">Student</option>
                            <option value="teacher">Teacher</option>
                            <option value="registrar">Registrar</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Password *</label>
                        <input type="text" name="password" class="input-control" required 
                               value="<?php echo generateRandomPassword(10); ?>" 
                               placeholder="Auto-generated or enter manually">
                    </div>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                    <button type="button" class="btn btn-outline" onclick="closeModal('addUserModal')" style="flex: 1;">Cancel</button>
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Create User</button>
                </div>
            </form>
        </div>
    </div>
    
    <?php if ($editUser): ?>
    <!-- Edit User Modal -->
    <div id="editUserModal" class="modal-overlay" style="display: flex;">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Edit User</h3>
                <a href="?category=<?php echo $category; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" class="modal-close">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 6 6 18"/>
                        <path d="m6 6 12 12"/>
                    </svg>
                </a>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="user_id" value="<?php echo $editUser['id']; ?>">
                
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="name" class="input-control" required 
                           value="<?php echo htmlspecialchars($editUser['name']); ?>">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" class="input-control" required 
                               value="<?php echo htmlspecialchars($editUser['email']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="tel" name="phone" class="input-control" 
                               value="<?php echo htmlspecialchars($editUser['phone'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Role</label>
                    <input type="text" class="input-control" value="<?php echo ucfirst($editUser['role']); ?>" disabled 
                           style="background: var(--bg-body); color: var(--text-muted);">
                    <small style="color: var(--text-muted); font-size: 0.75rem;">Role cannot be changed. Create a new user with the desired role.</small>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                    <a href="?category=<?php echo $category; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
                       class="btn btn-outline" style="flex: 1; text-align: center;">Cancel</a>
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <script>
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'flex';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Close modal when clicking outside
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>
<?php
$stmt->close();
?>
