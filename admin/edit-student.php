<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'registrar') {
    header("Location: /sch_erp/index.php");
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: students.php");
    exit();
}

$studentId = intval($_GET['id']);
$message = '';
$messageType = '';

// Get student details
$stmt = $conn->prepare("SELECT s.*, u.name, u.email, u.phone as user_phone, u.status as user_status
                       FROM students s 
                       JOIN users u ON s.user_id = u.id 
                       WHERE s.id = ?");
$stmt->bind_param("i", $studentId);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
    header("Location: students.php");
    exit();
}

// Get all classes for dropdown
$classes = getActiveClasses($conn);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitizeInput($_POST['name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $gender = sanitizeInput($_POST['gender'] ?? 'Other');
    $dob = sanitizeInput($_POST['dob'] ?? '');
    $address = sanitizeInput($_POST['address'] ?? '');
    $father_name = sanitizeInput($_POST['father_name'] ?? '');
    $mother_name = sanitizeInput($_POST['mother_name'] ?? '');
    $class_id = intval($_POST['class_id'] ?? 0);
    $admission_status = sanitizeInput($_POST['admission_status'] ?? 'pending');
    $user_status = sanitizeInput($_POST['user_status'] ?? 'active');
    
    // Validation
    if (empty($name) || empty($email)) {
        $message = "Name and Email are required!";
        $messageType = 'error';
    } elseif (!validateEmail($email)) {
        $message = "Invalid email format!";
        $messageType = 'error';
    } else {
        $conn->begin_transaction();
        
        try {
            // Check if email exists for other users
            $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $checkStmt->bind_param("si", $email, $student['user_id']);
            $checkStmt->execute();
            if ($checkStmt->get_result()->num_rows > 0) {
                throw new Exception("Email already exists for another user!");
            }
            $checkStmt->close();
            
            // Update users table
            $userStmt = $conn->prepare("UPDATE users SET name = ?, email = ?, phone = ?, status = ? WHERE id = ?");
            $userStmt->bind_param("ssssi", $name, $email, $phone, $user_status, $student['user_id']);
            $userStmt->execute();
            $userStmt->close();
            
            // Get old class for count update
            $oldClassStmt = $conn->prepare("SELECT class_id FROM students WHERE id = ?");
            $oldClassStmt->bind_param("i", $studentId);
            $oldClassStmt->execute();
            $oldClassResult = $oldClassStmt->get_result()->fetch_assoc();
            $oldClassId = $oldClassResult['class_id'] ?? null;
            $oldClassStmt->close();
            
            // Update students table
            $studentStmt = $conn->prepare("UPDATE students SET 
                phone = ?, gender = ?, dob = ?, address = ?, 
                father_name = ?, mother_name = ?, class_id = ?, admission_status = ?
                WHERE id = ?");
            $studentStmt->bind_param("ssssssisi", $phone, $gender, $dob, $address, $father_name, $mother_name, $class_id, $admission_status, $studentId);
            $studentStmt->execute();
            $studentStmt->close();
            
            // Update class counts
            if ($oldClassId && $oldClassId != $class_id) {
                updateClassStudentCount($conn, $oldClassId);
            }
            if ($class_id > 0) {
                updateClassStudentCount($conn, $class_id);
            }
            
            $conn->commit();
            logActivity($conn, $_SESSION['user_id'], "Updated student ID: $studentId");
            $message = "Student updated successfully!";
            $messageType = 'success';
            
            // Refresh student data
            $stmt = $conn->prepare("SELECT s.*, u.name, u.email, u.phone as user_phone, u.status as user_status
                                   FROM students s 
                                   JOIN users u ON s.user_id = u.id 
                                   WHERE s.id = ?");
            $stmt->bind_param("i", $studentId);
            $stmt->execute();
            $student = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            
        } catch (Exception $e) {
            $conn->rollback();
            $message = $e->getMessage();
            $messageType = 'error';
        }
    }
}

$page_title = "Edit Student - " . $student['name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | School ERP</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
    <style>
        .edit-container { padding: 1.5rem; max-width: 800px; }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--primary);
            text-decoration: none;
            margin-bottom: 1.5rem;
            font-weight: 500;
        }
        
        .form-card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            padding: 2rem;
            box-shadow: var(--shadow);
        }
        
        .form-header {
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .form-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }
        
        .form-subtitle {
            color: var(--text-muted);
        }
        
        .form-section {
            margin-bottom: 1.5rem;
        }
        
        .section-title {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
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
            margin-bottom: 0.375rem;
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--text-main);
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.625rem;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            background: var(--bg-body);
            color: var(--text-main);
            font-size: 0.875rem;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--border-color);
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
        
        @media (max-width: 768px) {
            .form-row {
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
            
            <div class="edit-container">
                <a href="student-details.php?id=<?php echo $studentId; ?>" class="back-link">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg>
                    Back to Profile
                </a>
                
                <?php if (!empty($message)): ?>
                    <div class="alert <?php echo $messageType; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <?php if ($messageType === 'success'): ?>
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                            <?php else: ?>
                                <circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/>
                            <?php endif; ?>
                        </svg>
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                
                <div class="form-card">
                    <div class="form-header">
                        <h1 class="form-title">Edit Student</h1>
                        <p class="form-subtitle">Update student information and settings</p>
                    </div>
                    
                    <form method="POST">
                        <!-- Personal Information -->
                        <div class="form-section">
                            <h3 class="section-title">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                Personal Information
                            </h3>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Full Name *</label>
                                    <input type="text" name="name" value="<?php echo htmlspecialchars($student['name']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Email *</label>
                                    <input type="email" name="email" value="<?php echo htmlspecialchars($student['email']); ?>" required>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Phone</label>
                                    <input type="tel" name="phone" value="<?php echo htmlspecialchars($student['user_phone']); ?>">
                                </div>
                                <div class="form-group">
                                    <label>Date of Birth</label>
                                    <input type="date" name="dob" value="<?php echo $student['dob']; ?>">
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Gender</label>
                                    <select name="gender">
                                        <option value="Male" <?php echo $student['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                                        <option value="Female" <?php echo $student['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                                        <option value="Other" <?php echo $student['gender'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Address</label>
                                    <textarea name="address" placeholder="Enter full address"><?php echo htmlspecialchars($student['address']); ?></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Parent Information -->
                        <div class="form-section">
                            <h3 class="section-title">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/></svg>
                                Parent Information
                            </h3>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Father's Name</label>
                                    <input type="text" name="father_name" value="<?php echo htmlspecialchars($student['father_name']); ?>">
                                </div>
                                <div class="form-group">
                                    <label>Mother's Name</label>
                                    <input type="text" name="mother_name" value="<?php echo htmlspecialchars($student['mother_name']); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Academic Information -->
                        <div class="form-section">
                            <h3 class="section-title">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                                Academic Information
                            </h3>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Assign Class</label>
                                    <select name="class_id">
                                        <option value="">Not Assigned</option>
                                        <?php foreach ($classes as $cls): ?>
                                            <option value="<?php echo $cls['class_id']; ?>" 
                                                    <?php echo $student['class_id'] == $cls['class_id'] ? 'selected' : ''; ?>>
                                                <?php echo $cls['class_name']; ?> - <?php echo $cls['section']; ?>
                                                (<?php echo $cls['current_student_count']; ?>/<?php echo $cls['maximum_capacity']; ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Admission Status</label>
                                    <select name="admission_status">
                                        <option value="pending" <?php echo $student['admission_status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="approved" <?php echo $student['admission_status'] === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                        <option value="completed" <?php echo $student['admission_status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Account Status -->
                        <div class="form-section">
                            <h3 class="section-title">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                                Account Settings
                            </h3>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Account Status</label>
                                    <select name="user_status">
                                        <option value="active" <?php echo $student['user_status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="inactive" <?php echo $student['user_status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <a href="student-details.php?id=<?php echo $studentId; ?>" class="btn btn-outline">Cancel</a>
                            <button type="submit" class="btn btn-primary">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    <?php $conn->close(); ?>
</body>
</html>
