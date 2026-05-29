<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

// Check if user is registrar
if (!hasAccess('registrar')) {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "New Student Admission";
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize and validate inputs
    $fullName = sanitizeInput($_POST['full_name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $address = sanitizeInput($_POST['address'] ?? '');
    $dob = $_POST['dob'] ?? '';
    $gender = sanitizeInput($_POST['gender'] ?? '');
    $fatherName = sanitizeInput($_POST['father_name'] ?? '');
    $motherName = sanitizeInput($_POST['mother_name'] ?? '');
    $prevSchool = sanitizeInput($_POST['prev_school'] ?? '');
    $prevSchoolDetails = sanitizeInput($_POST['prev_school_details'] ?? '');
    $course = sanitizeInput($_POST['course'] ?? '');
    $classId = (int) ($_POST['class_id'] ?? 0);

    // Get class info for level and name
    $classInfo = null;
    if ($classId > 0) {
        $classStmt = $conn->prepare("SELECT class_name, class_level FROM classes WHERE class_id = ?");
        $classStmt->bind_param("i", $classId);
        $classStmt->execute();
        $classInfo = $classStmt->get_result()->fetch_assoc();
        $classStmt->close();
    }

    // Validation
    $errors = [];
    if (empty($fullName))
        $errors[] = "Full Name is required";
    if (empty($email) || !validateEmail($email))
        $errors[] = "Valid Email is required";
    if (empty($phone))
        $errors[] = "Phone Number is required";
    if (empty($address))
        $errors[] = "Address is required";
    if (empty($dob))
        $errors[] = "Date of Birth is required";
    if (empty($gender))
        $errors[] = "Gender is required";
    if (empty($fatherName))
        $errors[] = "Father's Name is required";
    if (empty($classId))
        $errors[] = "Class selection is required";

    // Check if email already exists
    $emailCheck = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $emailCheck->bind_param("s", $email);
    $emailCheck->execute();
    if ($emailCheck->get_result()->num_rows > 0) {
        $errors[] = "Email already exists in the system";
    }
    $emailCheck->close();

    if (empty($errors)) {
        $conn->begin_transaction();
        try {
            $grNumber = generateGRNumber($conn);
            $enrollmentNumber = generateEnrollmentNumber($conn);
            $generatedPassword = generateRandomPassword();

            // Create user account
            $userStmt = $conn->prepare("INSERT INTO users (name, email, password, phone, role, status) VALUES (?, ?, ?, ?, 'student', 'active')");
            $userStmt->bind_param("ssss", $fullName, $email, $generatedPassword, $phone);
            if (!$userStmt->execute())
                throw new Exception("Failed to create user account");
            $userId = $conn->insert_id;
            $userStmt->close();

            // Insert student record
            $admissionDate = date('Y-m-d');
            $classLevel = $classInfo ? $classInfo['class_name'] : '';
            $studentStmt = $conn->prepare("INSERT INTO students (user_id, gr_number, enrollment_number, phone, address, dob, gender, father_name, mother_name, previous_school, previous_school_details, course, class_level, class_id, admission_date, admission_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
            $studentStmt->bind_param("issssssssssssiss", $userId, $grNumber, $enrollmentNumber, $phone, $address, $dob, $gender, $fatherName, $motherName, $prevSchool, $prevSchoolDetails, $course, $classLevel, $classId, $admissionDate);
            if (!$studentStmt->execute())
                throw new Exception("Failed to create student record");

            // Update class count
            updateClassStudentCount($conn, $classId);

            $studentId = $conn->insert_id;
            $studentStmt->close();

            // Handle file uploads
            $uploadDir = __DIR__ . '/../uploads';
            $aadharFile = !empty($_FILES['aadhar_file']['name']) ? saveUploadedFile($_FILES['aadhar_file'], $uploadDir . '/aadhar') : '';
            $lcFile = !empty($_FILES['lc_file']['name']) ? saveUploadedFile($_FILES['lc_file'], $uploadDir . '/lc') : '';
            $otherFile = !empty($_FILES['other_file']['name']) ? saveUploadedFile($_FILES['other_file'], $uploadDir . '/other') : '';

            // Insert documents record
            if ($aadharFile || $lcFile || $otherFile) {
                $docStmt = $conn->prepare("INSERT INTO documents (student_id, aadhar_file, lc_file, other_file) VALUES (?, ?, ?, ?)");
                $docStmt->bind_param("isss", $studentId, $aadharFile, $lcFile, $otherFile);
                if (!$docStmt->execute())
                    throw new Exception("Failed to save documents");
                $docStmt->close();
            }

            $conn->commit();
            $success = "Student admitted successfully! <br>GR: $grNumber, Enrollment: $enrollmentNumber <br>Password: $generatedPassword";
            logActivity($conn, $_SESSION['user_id'], "New student admission: GR=$grNumber");
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Error: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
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
        .registrar-container {
            padding: 1.2rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
        }

        .card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            margin-bottom: 1.5rem;
        }

        .section-header {
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--border-color);
            color: var(--primary);
            font-weight: 700;
            font-size: 1.125rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .form-group label {
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--text-main);
        }

        .input-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            background: var(--bg-body);
            color: var(--text-main);
            font-size: 0.9375rem;
            transition: var(--transition);
        }

        .input-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .file-upload-box {
            border: 2px dashed var(--border-color);
            padding: 1.25rem;
            border-radius: var(--radius);
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
            background: var(--bg-body);
        }

        .file-upload-box:hover {
            border-color: var(--primary);
            background: rgba(99, 102, 241, 0.05);
        }

        .file-upload-box input {
            display: none;
        }

        .alert {
            padding: 1rem 1.25rem;
            border-radius: var(--radius);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            font-size: 0.9375rem;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border-left: 4px solid var(--success);
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.875rem 1.5rem;
            border-radius: var(--radius);
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            border: none;
            cursor: pointer;
            font-size: 0.9375rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(99, 102, 241, 0.3);
        }

        .btn-outline {
            background: var(--bg-card);
            color: var(--text-main);
            border: 1px solid var(--border-color);
        }

        .btn-outline:hover {
            background: var(--bg-body);
            border-color: var(--primary);
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            margin-bottom: 2rem;
        }

        .form-actions .btn-primary {
            flex: 2;
        }

        .form-actions .btn-outline {
            flex: 1;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .registrar-container {
                padding: 0.75rem;
            }

            .card {
                padding: 1.25rem;
            }

            .form-grid {
                gap: 1rem;
            }

            .section-header {
                font-size: 1rem;
            }

            .form-actions {
                flex-direction: column;
            }

            .form-actions .btn-primary,
            .form-actions .btn-outline {
                flex: none;
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .file-upload-box {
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

            <div class="registrar-container">
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                            <polyline points="22 4 12 14.01 9 11.01" />
                        </svg>
                        <div><strong>Success!</strong><br><?php echo $success; ?></div>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10" />
                            <line x1="12" x2="12" y1="8" y2="12" />
                            <line x1="12" x2="12.01" y1="16" y2="16" />
                        </svg>
                        <div><strong>Error</strong><br><?php echo $error; ?></div>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" class="animate-up">
                    <div class="card">
                        <h3 class="section-header">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                                <circle cx="12" cy="7" r="4" />
                            </svg>
                            Student Personal Details
                        </h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Full Name</label>
                                <input type="text" name="full_name" class="input-control" required
                                    placeholder="John Doe">
                            </div>
                            <div class="form-group">
                                <label>Date of Birth</label>
                                <input type="date" name="dob" class="input-control" required>
                            </div>
                            <div class="form-group">
                                <label>Gender</label>
                                <select name="gender" class="input-control" required>
                                    <option value="">Select Gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Email Address</label>
                                <input type="email" name="email" class="input-control" required
                                    placeholder="john@example.com">
                            </div>
                            <div class="form-group">
                                <label>Phone Number</label>
                                <input type="tel" name="phone" class="input-control" required
                                    placeholder="+91 98765 43210">
                            </div>
                            <div class="form-group">
                                <label>Father's Name</label>
                                <input type="text" name="father_name" class="input-control" required
                                    placeholder="Robert Doe">
                            </div>
                            <div class="form-group">
                                <label>Mother's Name</label>
                                <input type="text" name="mother_name" class="input-control" placeholder="Mary Doe">
                            </div>
                            <div class="form-group">
                                <label>Admission Into Class</label>
                                <select name="class_id" class="input-control" required>
                                    <option value="">Select Class</option>
                                    <?php
                                    $classes = getActiveClasses($conn);
                                    foreach ($classes as $cls) {
                                        echo "<option value='{$cls['class_id']}'>{$cls['class_name']} - {$cls['section']} ({$cls['academic_year']})</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Course / Stream (Optional)</label>
                                <input type="text" name="course" class="input-control"
                                    placeholder="e.g. Science, Commerce">
                            </div>
                        </div>
                        <div class="form-group" style="margin-top: 1.5rem;">
                            <label>Residential Address</label>
                            <textarea name="address" class="input-control" rows="2" required
                                placeholder="Enter full address..."></textarea>
                        </div>
                    </div>

                    <div class="card">
                        <h3 class="section-header">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
                                <path d="M6 12v5c3 3 9 3 12 0v-5" />
                            </svg>
                            Academic History(If done)
                        </h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Previous School Name</label>
                                <input type="text" name="prev_school" class="input-control">
                            </div>
                            <div class="form-group">
                                <label>Previous School Details</label>
                                <input type="text" name="prev_school_details" class="input-control">
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <h3 class="section-header">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                <path d="M14 2v6h6" />
                                <line x1="16" x2="8" y1="13" y2="13" />
                                <line x1="16" x2="8" y1="17" y2="17" />
                                <line x1="10" x2="8" y1="9" y2="9" />
                            </svg>
                            Documents Attachment
                        </h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Aadhar Card</label>
                                <label class="file-upload-box">
                                    <input type="file" name="aadhar_file">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round" style="color: var(--text-muted);">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                        <polyline points="17 8 12 3 7 8" />
                                        <line x1="12" x2="12" y1="3" y2="15" />
                                    </svg>
                                    <span>Upload Aadhar</span>
                                </label>
                            </div>
                            <div class="form-group">
                                <label>Leaving Certificate</label>
                                <label class="file-upload-box">
                                    <input type="file" name="lc_file">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round" style="color: var(--text-muted);">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                        <polyline points="17 8 12 3 7 8" />
                                        <line x1="12" x2="12" y1="3" y2="15" />
                                    </svg>
                                    <span>Upload LC</span>
                                </label>
                            </div>
                            <div class="form-group">
                                <label>Other Documents</label>
                                <label class="file-upload-box">
                                    <input type="file" name="other_file">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round" style="color: var(--text-muted);">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                        <polyline points="17 8 12 3 7 8" />
                                        <line x1="12" x2="12" y1="3" y2="15" />
                                    </svg>
                                    <span>Upload Others</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                                <polyline points="22 4 12 14.01 9 11.01" />
                            </svg>
                            Confirm Admission
                        </button>
                        <button type="reset" class="btn btn-outline">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
                                <path d="M3 3v5h5" />
                            </svg>
                            Reset Form
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>
    <script>
        document.querySelectorAll('input[type="file"]').forEach(input => {
            input.addEventListener('change', function () {
                const span = this.parentElement.querySelector('span');
                if (this.files.length > 0) {
                    span.textContent = this.files[0].name;
                    this.parentElement.style.borderColor = 'var(--success)';
                    this.parentElement.style.background = 'rgba(16, 185, 129, 0.05)';
                    this.parentElement.querySelector('svg').style.color = 'var(--success)';
                }
            });
        });
    </script>
</body>

</html>