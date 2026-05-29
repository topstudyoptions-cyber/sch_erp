<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'admin') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Add New Teacher";
$errors = [];
$success = false;

// Get data for dropdowns
$departments = getDepartments($conn);
$subjects_list = getSubjects($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize inputs
    $full_name = sanitizeInput($_POST['full_name']);
    $email = sanitizeInput($_POST['email']);
    $phone = sanitizeInput($_POST['phone']);
    $dob = sanitizeInput($_POST['dob']);
    $gender = $_POST['gender'];
    $address = sanitizeInput($_POST['address']);
    
    $qualification = sanitizeInput($_POST['qualification']);
    $subject_specialization = sanitizeInput($_POST['subject_specialization']);
    $experience = intval($_POST['experience']);
    $joining_date = sanitizeInput($_POST['joining_date']);
    
    $designation = sanitizeInput($_POST['designation']);
    $department_id = !empty($_POST['department_id']) ? intval($_POST['department_id']) : null;
    $salary = floatval($_POST['salary']);
    $status = $_POST['status'];
    
    // Validation
    if (empty($full_name)) $errors[] = "Full Name is required";
    if (empty($email) || !validateEmail($email)) $errors[] = "Valid Email is required";
    if (empty($phone)) $errors[] = "Phone Number is required";
    
    // Check if email already exists
    $checkEmail = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $checkEmail->bind_param("s", $email);
    $checkEmail->execute();
    if ($checkEmail->get_result()->num_rows > 0) {
        $errors[] = "Email already registered";
    }
    $checkEmail->close();

    if (empty($errors)) {
        $conn->begin_transaction();
        try {
            // 1. Create User Account
            // For now using plain text password as per project pattern, but should be hashed
            $password = 'Teacher@123'; 
            $role = 'teacher';
            
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, phone, role, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $full_name, $email, $password, $phone, $role, $status);
            $stmt->execute();
            $user_id = $conn->insert_id;
            $stmt->close();
            
            // 2. Generate Teacher ID Card
            $teacher_id_card = generateTeacherID($conn);
            
            // 3. Create Teacher Profile
            $stmt = $conn->prepare("INSERT INTO teachers (user_id, teacher_id_card, dob, gender, address, qualification, subject_specialization, experience, joining_date, designation, department_id, salary, status) 
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issssssissids", $user_id, $teacher_id_card, $dob, $gender, $address, $qualification, $subject_specialization, $experience, $joining_date, $designation, $department_id, $salary, $status);
            $stmt->execute();
            $teacher_id = $conn->insert_id;
            $stmt->close();
            
            // 4. Handle Document Uploads
            $uploadDir = '../uploads/teachers/documents';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            
            $docs = ['photo', 'id_proof', 'certificates'];
            foreach ($docs as $doc) {
                if (isset($_FILES[$doc]) && $_FILES[$doc]['error'] == UPLOAD_ERR_OK) {
                    $fileName = saveUploadedFile($_FILES[$doc], $uploadDir);
                    if ($fileName) {
                        $stmt = $conn->prepare("INSERT INTO teacher_documents (teacher_id, document_name, file_path) VALUES (?, ?, ?)");
                        $stmt->bind_param("iss", $teacher_id, $doc, $fileName);
                        $stmt->execute();
                        $stmt->close();
                    }
                }
            }
            
            $conn->commit();
            $success = true;
            logActivity($conn, $_SESSION['user_id'], "Added new teacher: $full_name ($teacher_id_card)");
            
        } catch (Exception $e) {
            $conn->rollback();
            $errors[] = "Error saving teacher data: " . $e->getMessage();
        }
    }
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
        /* Container & Layout */
        .form-container {
            padding: 1.5rem;
            max-width: 1100px;
            margin: 0 auto;
        }

        /* Enhanced Card Design */
        .card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            transition: box-shadow 0.3s ease;
        }

        .card:hover {
            box-shadow: var(--shadow);
        }

        .card-header {
            padding: 1.5rem 2rem;
            background: linear-gradient(135deg, var(--bg-body) 0%, #f8fafc 100%);
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .card-title {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--text-main);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .card-title::before {
            content: '';
            width: 4px;
            height: 28px;
            background: linear-gradient(180deg, var(--primary), var(--secondary));
            border-radius: 2px;
        }

        .form-body {
            padding: 2.5rem;
        }

        /* Form Sections - Modern Design */
        .form-section {
            margin-bottom: 3rem;
            position: relative;
        }

        .form-section:last-of-type {
            margin-bottom: 2rem;
        }

        .section-title {
            font-size: 0.875rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--primary);
            margin-bottom: 1.75rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid transparent;
            position: relative;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 60px;
            height: 2px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            border-radius: 1px;
        }

        .section-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.1), rgba(168, 85, 247, 0.1));
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
        }

        /* Grid Systems */
        .grid-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }

        /* Enhanced Form Controls */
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

        .form-group label .required {
            color: var(--danger);
            margin-left: 2px;
        }

        .form-control {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            font-family: inherit;
            font-size: 0.9375rem;
            background: var(--bg-body);
            transition: all 0.2s ease;
        }

        .form-control:hover {
            border-color: #cbd5e1;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
        }

        .form-control::placeholder {
            color: #94a3b8;
        }

        select.form-control {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            padding-right: 2.5rem;
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        /* Enhanced Upload Boxes */
        .upload-section {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
        }

        .upload-box {
            border: 2px dashed var(--border-color);
            border-radius: var(--radius-lg);
            padding: 2rem 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: var(--bg-body);
            position: relative;
            overflow: hidden;
        }

        .upload-box::before {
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

        .upload-box:hover {
            border-color: var(--primary);
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.05), rgba(168, 85, 247, 0.05));
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.1);
        }

        .upload-box:hover::before {
            transform: scaleX(1);
        }

        .upload-box.has-file {
            border-color: var(--success);
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.05), rgba(5, 150, 105, 0.05));
        }

        .upload-box svg {
            color: var(--text-muted);
            transition: all 0.3s ease;
        }

        .upload-box:hover svg {
            color: var(--primary);
            transform: scale(1.1);
        }

        .upload-box .upload-text {
            font-size: 0.875rem;
            color: var(--text-main);
            font-weight: 500;
            margin-top: 0.75rem;
        }

        .upload-box .upload-hint {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-top: 0.25rem;
        }

        .upload-preview {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 0.75rem;
            display: none;
            border: 2px solid var(--border-color);
        }

        .upload-box.has-file .upload-preview {
            display: block;
        }

        .upload-box.has-file svg,
        .upload-box.has-file .upload-text,
        .upload-box.has-file .upload-hint {
            display: none;
        }

        /* Form Actions */
        .form-actions {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding-top: 2rem;
            border-top: 1px solid var(--border-color);
            margin-top: 2rem;
        }

        .btn-submit {
            padding: 1rem 3rem;
            font-size: 1rem;
            font-weight: 600;
            min-width: 250px;
            position: relative;
            overflow: hidden;
        }

        .btn-submit::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .btn-submit:hover::after {
            width: 300px;
            height: 300px;
        }

        .form-note {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-top: 1rem;
            text-align: center;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            justify-content: center;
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

        .alert ul {
            margin: 0;
            padding-left: 1.25rem;
        }

        .alert a {
            color: inherit;
            text-decoration: underline;
            font-weight: 600;
        }

        /* Progress Indicator */
        .form-progress {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-bottom: 2rem;
        }

        .progress-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: var(--border-color);
            transition: all 0.3s ease;
        }

        .progress-dot.active {
            background: var(--primary);
            width: 24px;
            border-radius: 5px;
        }

        /* ==================== RESPONSIVE DESIGN ==================== */

        /* Tablet (768px - 1024px) */
        @media (max-width: 1024px) {
            .form-container {
                padding: 1rem;
                max-width: 100%;
            }

            .form-body {
                padding: 1.5rem;
            }

            .grid-3 {
                grid-template-columns: repeat(2, 1fr);
            }

            .card-header {
                padding: 1.25rem 1.5rem;
            }

            .card-title {
                font-size: 1.25rem;
            }
        }

        /* Mobile (< 768px) */
        @media (max-width: 768px) {
            .form-container {
                padding: 0.75rem;
            }

            .card-header {
                flex-direction: column;
                align-items: flex-start;
                padding: 1rem;
            }

            .form-body {
                padding: 1.25rem;
            }

            .grid-3,
            .grid-2,
            .upload-section {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .form-section {
                margin-bottom: 2rem;
            }

            .section-title {
                font-size: 0.8125rem;
                margin-bottom: 1.25rem;
            }

            .upload-box {
                padding: 1.5rem;
                display: flex;
                align-items: center;
                gap: 1rem;
                text-align: left;
            }

            .upload-box svg {
                width: 40px;
                height: 40px;
                flex-shrink: 0;
            }

            .upload-box .upload-text {
                margin-top: 0;
            }

            .upload-preview {
                width: 50px;
                height: 50px;
            }

            .btn-submit {
                width: 100%;
                min-width: auto;
            }

            .form-actions {
                padding-top: 1.5rem;
            }
        }

        /* Small Mobile (< 480px) */
        @media (max-width: 480px) {
            .card-title {
                font-size: 1.125rem;
            }

            .form-control {
                padding: 0.75rem;
                font-size: 16px; /* Prevent zoom on iOS */
            }

            .section-icon {
                width: 32px;
                height: 32px;
            }

            .form-note {
                flex-direction: column;
                text-align: center;
            }
        }

        /* Print Styles */
        @media print {
            .app-sidebar,
            .app-topbar,
            .form-actions .btn-outline,
            .upload-box {
                display: none !important;
            }

            .card {
                box-shadow: none;
                border: 1px solid #ccc;
            }

            .form-body {
                padding: 1rem;
            }

            .form-control {
                border: none;
                background: transparent;
                padding: 0.25rem 0;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <div class="form-container">
                <?php if ($success): ?>
                    <div class="alert alert-success mb-6">
                        Teacher registered successfully! <a href="teachers.php" class="font-bold underline">Go to Directory</a>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger mb-6">
                        <ul class="list-disc ml-4">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="card">
                        <div class="card-header">
                            <h2 class="card-title">Registration Form</h2>
                            <a href="teachers.php" class="btn btn-outline btn-sm">Cancel</a>
                        </div>
                        <div class="form-body">
                            <!-- Personal Information -->
                            <div class="form-section">
                                <h3 class="section-title">
                                    <span class="section-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                    </span>
                                    Personal Information
                                </h3>
                                <div class="grid-3">
                                    <div class="form-group">
                                        <label>Full Name <span class="required">*</span></label>
                                        <input type="text" name="full_name" class="form-control" required placeholder="Enter full name">
                                    </div>
                                    <div class="form-group">
                                        <label>Email Address <span class="required">*</span></label>
                                        <input type="email" name="email" class="form-control" required placeholder="email@example.com">
                                    </div>
                                    <div class="form-group">
                                        <label>Phone Number <span class="required">*</span></label>
                                        <input type="text" name="phone" class="form-control" required placeholder="+91 XXXXX XXXXX">
                                    </div>
                                    <div class="form-group">
                                        <label>Date of Birth</label>
                                        <input type="date" name="dob" class="form-control">
                                    </div>
                                    <div class="form-group">
                                        <label>Gender</label>
                                        <select name="gender" class="form-control">
                                            <option value="Male">Male</option>
                                            <option value="Female">Female</option>
                                            <option value="Other">Other</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group" style="margin-top: 1.5rem;">
                                    <label>Residential Address</label>
                                    <textarea name="address" class="form-control" rows="3" placeholder="Street, City, State, ZIP"></textarea>
                                </div>
                            </div>

                            <!-- Professional Details -->
                            <div class="form-section">
                                <h3 class="section-title">
                                    <span class="section-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                                    </span>
                                    Professional Details
                                </h3>
                                <div class="grid-2">
                                    <div class="form-group">
                                        <label>Highest Qualification</label>
                                        <input type="text" name="qualification" class="form-control" placeholder="e.g. M.Sc Physics, B.Ed">
                                    </div>
                                    <div class="form-group">
                                        <label>Subject Specialization</label>
                                        <input type="text" name="subject_specialization" class="form-control" placeholder="e.g. Mathematics, Quantum Mechanics" list="subjects_list">
                                        <datalist id="subjects_list">
                                            <?php foreach ($subjects_list as $s): ?>
                                                <option value="<?php echo $s['name']; ?>">
                                            <?php endforeach; ?>
                                        </datalist>
                                    </div>
                                    <div class="form-group">
                                        <label>Experience (Years)</label>
                                        <input type="number" name="experience" class="form-control" min="0" value="0">
                                    </div>
                                    <div class="form-group">
                                        <label>Joining Date</label>
                                        <input type="date" name="joining_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                            </div>

                            <!-- Employment Details -->
                            <div class="form-section">
                                <h3 class="section-title">
                                    <span class="section-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="7" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                                    </span>
                                    Employment Details
                                </h3>
                                <div class="grid-2">
                                    <div class="form-group">
                                        <label>Designation</label>
                                        <input type="text" name="designation" class="form-control" placeholder="e.g. Senior Teacher, HOD">
                                    </div>
                                    <div class="form-group">
                                        <label>Department</label>
                                        <select name="department_id" class="form-control">
                                            <option value="">Select Department</option>
                                            <?php foreach ($departments as $dept): ?>
                                                <option value="<?php echo $dept['id']; ?>"><?php echo $dept['name']; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>Monthly Salary (₹)</label>
                                        <input type="number" name="salary" class="form-control" step="0.01" value="0.00">
                                    </div>
                                    <div class="form-group">
                                        <label>Initial Status</label>
                                        <select name="status" class="form-control">
                                            <option value="active">Active</option>
                                            <option value="inactive">Inactive</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- Document Uploads -->
                            <div class="form-section">
                                <h3 class="section-title">
                                    <span class="section-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/></svg>
                                    </span>
                                    Documents
                                </h3>
                                <div class="upload-section">
                                    <div class="form-group">
                                        <label>Profile Photo</label>
                                        <div class="upload-box" onclick="this.querySelector('input').click()">
                                            <input type="file" name="photo" hidden accept="image/*" onchange="previewFile(this)">
                                            <img class="upload-preview" alt="Preview">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                            <p class="upload-text">Click to upload</p>
                                            <p class="upload-hint">JPG, PNG up to 2MB</p>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label>ID Proof (Aadhar/PAN)</label>
                                        <div class="upload-box" onclick="this.querySelector('input').click()">
                                            <input type="file" name="id_proof" hidden accept=".pdf,image/*" onchange="previewFile(this)">
                                            <img class="upload-preview" alt="Preview">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                            <p class="upload-text">Click to upload</p>
                                            <p class="upload-hint">PDF or Images</p>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label>Certificates</label>
                                        <div class="upload-box" onclick="this.querySelector('input').click()">
                                            <input type="file" name="certificates" hidden accept=".pdf,.zip" onchange="previewFile(this)">
                                            <img class="upload-preview" alt="Preview">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M12 18v-6"/><path d="m9 15 3 3 3-3"/></svg>
                                            <p class="upload-text">Click to upload</p>
                                            <p class="upload-hint">ZIP or Combined PDF</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary btn-submit">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 0.5rem;"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="16" x2="22" y1="11" y2="11"/></svg>
                                    Register Teacher
                                </button>
                                <p class="form-note">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                                    Default password 'Teacher@123' will be assigned. Teacher should change it on first login.
                                </p>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        // File upload preview functionality
        function previewFile(input) {
            const box = input.closest('.upload-box');
            const preview = box.querySelector('.upload-preview');

            if (input.files && input.files[0]) {
                const file = input.files[0];

                // Check if file is an image
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        preview.src = e.target.result;
                        box.classList.add('has-file');
                    };
                    reader.readAsDataURL(file);
                } else {
                    // For non-image files (PDF, ZIP)
                    preview.src = '';
                    box.classList.add('has-file');
                    // Show file name
                    const hint = box.querySelector('.upload-hint');
                    if (hint) {
                        hint.textContent = file.name;
                        hint.style.display = 'block';
                    }
                }
            }
        }

        // Form validation enhancement
        document.querySelector('form').addEventListener('submit', function(e) {
            const requiredFields = document.querySelectorAll('[required]');
            let isValid = true;

            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = 'var(--danger)';
                    field.style.boxShadow = '0 0 0 3px rgba(239, 68, 68, 0.1)';
                } else {
                    field.style.borderColor = '';
                    field.style.boxShadow = '';
                }
            });

            if (!isValid) {
                e.preventDefault();
                // Focus first invalid field
                const firstInvalid = document.querySelector('[required]:invalid, [style*="border-color: var(--danger)"]');
                if (firstInvalid) {
                    firstInvalid.focus();
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        });

        // Clear validation styling on input
        document.querySelectorAll('input, select, textarea').forEach(field => {
            field.addEventListener('input', function() {
                this.style.borderColor = '';
                this.style.boxShadow = '';
            });
        });
    </script>
</body>
</html>
