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

$errors = [];
$success = false;
$departments = getDepartments($conn);
$subjects_list = getSubjects($conn);

$stmt = $conn->prepare("SELECT t.*, u.name, u.email, u.phone as user_phone, u.status as user_status
                        FROM teachers t
                        JOIN users u ON t.user_id = u.id
                        WHERE t.id = ?");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$teacher = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$teacher) {
    header("Location: teachers.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitizeInput($_POST['full_name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $dob = sanitizeInput($_POST['dob'] ?? '');
    $gender = sanitizeInput($_POST['gender'] ?? '');
    $address = sanitizeInput($_POST['address'] ?? '');
    $qualification = sanitizeInput($_POST['qualification'] ?? '');
    $subject_specialization = sanitizeInput($_POST['subject_specialization'] ?? '');
    $experience = intval($_POST['experience'] ?? 0);
    $joining_date = sanitizeInput($_POST['joining_date'] ?? '');
    $designation = sanitizeInput($_POST['designation'] ?? '');
    $department_id = !empty($_POST['department_id']) ? intval($_POST['department_id']) : null;
    $salary = floatval($_POST['salary'] ?? 0);
    $status = sanitizeInput($_POST['status'] ?? 'active');
    $user_status = sanitizeInput($_POST['user_status'] ?? $status);

    if (empty($full_name)) $errors[] = "Full Name is required";
    if (empty($email) || !validateEmail($email)) $errors[] = "Valid Email is required";
    if (empty($phone)) $errors[] = "Phone Number is required";
    if (!in_array($gender, ['Male', 'Female', 'Other'], true)) $gender = 'Other';
    if (!in_array($status, ['active', 'inactive'], true)) $status = 'active';
    if (!in_array($user_status, ['active', 'inactive', 'suspended'], true)) $user_status = $status;

    $checkEmail = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $checkEmail->bind_param("si", $email, $teacher['user_id']);
    $checkEmail->execute();
    if ($checkEmail->get_result()->num_rows > 0) {
        $errors[] = "Email already registered";
    }
    $checkEmail->close();

    if (empty($errors)) {
        $conn->begin_transaction();
        try {
            $userStmt = $conn->prepare("UPDATE users SET name = ?, email = ?, phone = ?, status = ? WHERE id = ?");
            $userStmt->bind_param("ssssi", $full_name, $email, $phone, $user_status, $teacher['user_id']);
            $userStmt->execute();
            $userStmt->close();

            $teacherStmt = $conn->prepare("UPDATE teachers SET
                    dob = ?, gender = ?, address = ?, qualification = ?, subject_specialization = ?,
                    experience = ?, joining_date = ?, designation = ?, department_id = ?, salary = ?, status = ?
                WHERE id = ?");
            $teacherStmt->bind_param(
                "sssssissidsi",
                $dob,
                $gender,
                $address,
                $qualification,
                $subject_specialization,
                $experience,
                $joining_date,
                $designation,
                $department_id,
                $salary,
                $status,
                $teacher_id
            );
            $teacherStmt->execute();
            $teacherStmt->close();

            $uploadDir = '../uploads/teachers/documents';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $docs = ['photo', 'id_proof', 'certificates'];
            foreach ($docs as $doc) {
                if (isset($_FILES[$doc]) && $_FILES[$doc]['error'] === UPLOAD_ERR_OK) {
                    $fileName = saveUploadedFile($_FILES[$doc], $uploadDir);
                    if ($fileName) {
                        $docStmt = $conn->prepare("INSERT INTO teacher_documents (teacher_id, document_name, file_path) VALUES (?, ?, ?)");
                        $docStmt->bind_param("iss", $teacher_id, $doc, $fileName);
                        $docStmt->execute();
                        $docStmt->close();
                    }
                }
            }

            $conn->commit();
            $success = true;
            logActivity($conn, $_SESSION['user_id'], "Updated teacher: $full_name ({$teacher['teacher_id_card']})");

            $stmt = $conn->prepare("SELECT t.*, u.name, u.email, u.phone as user_phone, u.status as user_status
                                    FROM teachers t
                                    JOIN users u ON t.user_id = u.id
                                    WHERE t.id = ?");
            $stmt->bind_param("i", $teacher_id);
            $stmt->execute();
            $teacher = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        } catch (Exception $e) {
            $conn->rollback();
            $errors[] = "Error updating teacher data: " . $e->getMessage();
        }
    }
}

$page_title = "Edit Teacher - " . $teacher['name'];

function selectedOption($value, $current) {
    return (string)$value === (string)$current ? 'selected' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> | School ERP</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
    <style>
        .form-container { padding: 1.5rem; max-width: 1100px; margin: 0 auto; }
        .edit-header { display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: 1.5rem; flex-wrap: wrap; }
        .edit-title { font-size: clamp(1.5rem, 3vw, 2rem); font-weight: 850; color: var(--text-main); margin: 0; }
        .edit-subtitle { color: var(--text-muted); margin-top: 0.35rem; font-weight: 600; }
        .card { background: var(--bg-card); border-radius: var(--radius-lg); border: 1px solid var(--border-color); box-shadow: var(--shadow); overflow: hidden; }
        .card-header { padding: 1.35rem 1.75rem; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; background: linear-gradient(180deg, var(--bg-surface) 0%, transparent 100%); }
        .card-title { font-size: 1.25rem; font-weight: 850; color: var(--text-main); margin: 0; display: flex; align-items: center; gap: 0.75rem; }
        .card-title::before { content: ''; width: 4px; height: 26px; border-radius: 99px; background: linear-gradient(180deg, var(--primary), var(--secondary)); }
        .form-body { padding: 2rem; }
        .form-section { margin-bottom: 2.5rem; }
        .form-section:last-of-type { margin-bottom: 1.5rem; }
        .section-title { margin: 0 0 1.25rem; padding-bottom: 0.75rem; color: var(--primary); border-bottom: 1px solid var(--border-color); font-size: 0.85rem; font-weight: 850; letter-spacing: 0.07em; text-transform: uppercase; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1.25rem; }
        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: var(--text-muted); font-size: 0.8rem; font-weight: 750; text-transform: uppercase; letter-spacing: 0.025em; }
        .required { color: var(--danger); }
        .form-control { width: 100%; padding: 0.85rem 1rem; border: 1px solid var(--border-color); border-radius: var(--radius); background: var(--bg-body); color: var(--text-main); font: inherit; transition: var(--transition); }
        .form-control:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.12); background: var(--bg-surface); }
        textarea.form-control { min-height: 100px; resize: vertical; }
        .upload-section { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1.25rem; }
        .upload-box { border: 2px dashed var(--border-color); border-radius: var(--radius-lg); padding: 1.5rem; text-align: center; cursor: pointer; background: var(--bg-body); transition: var(--transition); }
        .upload-box:hover { border-color: var(--primary); transform: translateY(-2px); }
        .upload-text { color: var(--text-main); font-weight: 750; margin-top: 0.65rem; }
        .upload-hint { color: var(--text-muted); font-size: 0.78rem; margin-top: 0.25rem; }
        .upload-preview { display: none; width: 58px; height: 58px; object-fit: cover; border-radius: 999px; margin: 0 auto 0.5rem; }
        .upload-box.has-file .upload-preview { display: block; }
        .upload-box.has-file svg { display: none; }
        .form-actions { display: flex; justify-content: flex-end; align-items: center; gap: 1rem; padding-top: 1rem; border-top: 1px solid var(--border-color); flex-wrap: wrap; }
        .alert { margin-bottom: 1rem; padding: 1rem 1.25rem; border-radius: var(--radius); font-weight: 650; }
        .alert-success { background: var(--bg-success-light); color: var(--text-success-dark); }
        .alert-danger { background: var(--bg-danger-light); color: var(--text-danger-dark); }
        .teacher-id-pill { display: inline-flex; align-items: center; padding: 0.45rem 0.75rem; border-radius: 999px; background: var(--bg-success-light); color: var(--text-success-dark); font-weight: 800; font-size: 0.85rem; }
        @media (max-width: 900px) { .grid-3, .grid-2, .upload-section { grid-template-columns: 1fr; } .form-body { padding: 1.25rem; } }
        @media (max-width: 560px) { .form-container { padding: 1rem; } .card-header, .form-actions { align-items: stretch; flex-direction: column; } .form-actions .btn, .card-header .btn { width: 100%; justify-content: center; } }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>

        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>

            <div class="form-container">
                <div class="edit-header">
                    <div>
                        <h1 class="edit-title">Edit Teacher</h1>
                        <div class="edit-subtitle">Update profile, employment, and account details.</div>
                    </div>
                    <span class="teacher-id-pill"><?php echo htmlspecialchars($teacher['teacher_id_card'] ?: 'No ID Assigned'); ?></span>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success">Teacher profile updated successfully.</div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul style="margin-left: 1rem;">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="card">
                        <div class="card-header">
                            <h2 class="card-title"><?php echo htmlspecialchars($teacher['name']); ?></h2>
                            <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                                <a href="teacher-details.php?id=<?php echo $teacher_id; ?>" class="btn btn-outline btn-sm">Back to Profile</a>
                                <a href="teachers.php" class="btn btn-outline btn-sm">Teacher List</a>
                            </div>
                        </div>

                        <div class="form-body">
                            <div class="form-section">
                                <h3 class="section-title">Personal Information</h3>
                                <div class="grid-3">
                                    <div class="form-group">
                                        <label>Full Name <span class="required">*</span></label>
                                        <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($teacher['name']); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Email Address <span class="required">*</span></label>
                                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($teacher['email']); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Phone Number <span class="required">*</span></label>
                                        <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($teacher['user_phone'] ?? ''); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Date of Birth</label>
                                        <input type="date" name="dob" class="form-control" value="<?php echo htmlspecialchars($teacher['dob'] ?? ''); ?>">
                                    </div>
                                    <div class="form-group">
                                        <label>Gender</label>
                                        <select name="gender" class="form-control">
                                            <option value="Male" <?php echo selectedOption('Male', $teacher['gender']); ?>>Male</option>
                                            <option value="Female" <?php echo selectedOption('Female', $teacher['gender']); ?>>Female</option>
                                            <option value="Other" <?php echo selectedOption('Other', $teacher['gender']); ?>>Other</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>Account Status</label>
                                        <select name="user_status" class="form-control">
                                            <option value="active" <?php echo selectedOption('active', $teacher['user_status']); ?>>Active</option>
                                            <option value="inactive" <?php echo selectedOption('inactive', $teacher['user_status']); ?>>Inactive</option>
                                            <option value="suspended" <?php echo selectedOption('suspended', $teacher['user_status']); ?>>Suspended</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group" style="margin-top: 1.25rem;">
                                    <label>Residential Address</label>
                                    <textarea name="address" class="form-control" rows="3"><?php echo htmlspecialchars($teacher['address'] ?? ''); ?></textarea>
                                </div>
                            </div>

                            <div class="form-section">
                                <h3 class="section-title">Professional Details</h3>
                                <div class="grid-2">
                                    <div class="form-group">
                                        <label>Highest Qualification</label>
                                        <input type="text" name="qualification" class="form-control" value="<?php echo htmlspecialchars($teacher['qualification'] ?? ''); ?>">
                                    </div>
                                    <div class="form-group">
                                        <label>Subject Specialization</label>
                                        <input type="text" name="subject_specialization" class="form-control" value="<?php echo htmlspecialchars($teacher['subject_specialization'] ?? ''); ?>" list="subjects_list">
                                        <datalist id="subjects_list">
                                            <?php foreach ($subjects_list as $subject): ?>
                                                <option value="<?php echo htmlspecialchars($subject['name']); ?>">
                                            <?php endforeach; ?>
                                        </datalist>
                                    </div>
                                    <div class="form-group">
                                        <label>Experience (Years)</label>
                                        <input type="number" name="experience" class="form-control" min="0" value="<?php echo intval($teacher['experience'] ?? 0); ?>">
                                    </div>
                                    <div class="form-group">
                                        <label>Joining Date</label>
                                        <input type="date" name="joining_date" class="form-control" value="<?php echo htmlspecialchars($teacher['joining_date'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="form-section">
                                <h3 class="section-title">Employment Details</h3>
                                <div class="grid-2">
                                    <div class="form-group">
                                        <label>Designation</label>
                                        <input type="text" name="designation" class="form-control" value="<?php echo htmlspecialchars($teacher['designation'] ?? ''); ?>">
                                    </div>
                                    <div class="form-group">
                                        <label>Department</label>
                                        <select name="department_id" class="form-control">
                                            <option value="">Select Department</option>
                                            <?php foreach ($departments as $dept): ?>
                                                <option value="<?php echo $dept['id']; ?>" <?php echo selectedOption($dept['id'], $teacher['department_id']); ?>>
                                                    <?php echo htmlspecialchars($dept['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>Monthly Salary</label>
                                        <input type="number" name="salary" class="form-control" step="0.01" value="<?php echo htmlspecialchars($teacher['salary'] ?? '0.00'); ?>">
                                    </div>
                                    <div class="form-group">
                                        <label>Teacher Status</label>
                                        <select name="status" class="form-control">
                                            <option value="active" <?php echo selectedOption('active', $teacher['status']); ?>>Active</option>
                                            <option value="inactive" <?php echo selectedOption('inactive', $teacher['status']); ?>>Inactive</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="form-section">
                                <h3 class="section-title">Upload New Documents</h3>
                                <div class="upload-section">
                                    <div class="form-group">
                                        <label>Profile Photo</label>
                                        <div class="upload-box" onclick="this.querySelector('input').click()">
                                            <input type="file" name="photo" hidden accept="image/*" onchange="previewFile(this)">
                                            <img class="upload-preview" alt="Preview">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                            <p class="upload-text">Click to upload</p>
                                            <p class="upload-hint">Adds a new document record</p>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label>ID Proof</label>
                                        <div class="upload-box" onclick="this.querySelector('input').click()">
                                            <input type="file" name="id_proof" hidden accept=".pdf,image/*" onchange="previewFile(this)">
                                            <img class="upload-preview" alt="Preview">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                            <p class="upload-text">Click to upload</p>
                                            <p class="upload-hint">PDF or image</p>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label>Certificates</label>
                                        <div class="upload-box" onclick="this.querySelector('input').click()">
                                            <input type="file" name="certificates" hidden accept=".pdf,.zip" onchange="previewFile(this)">
                                            <img class="upload-preview" alt="Preview">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M12 18v-6"/><path d="m9 15 3 3 3-3"/></svg>
                                            <p class="upload-text">Click to upload</p>
                                            <p class="upload-hint">PDF or ZIP</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-actions">
                                <a href="teacher-details.php?id=<?php echo $teacher_id; ?>" class="btn btn-outline">Cancel</a>
                                <button type="submit" class="btn btn-primary">Update Teacher</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        function previewFile(input) {
            const box = input.closest('.upload-box');
            const preview = box.querySelector('.upload-preview');
            const file = input.files && input.files[0];

            if (!file) return;

            box.classList.add('has-file');
            box.querySelector('.upload-text').textContent = file.name;

            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = e => preview.src = e.target.result;
                reader.readAsDataURL(file);
            } else {
                preview.style.display = 'none';
            }
        }
    </script>
</body>
</html>
