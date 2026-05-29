<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'registrar') {
    header("Location: /sch_erp/index.php");
    exit();
}

$studentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($studentId == 0) {
    header("Location: students-list.php");
    exit();
}

// Get student details
$studentQuery = $conn->prepare("SELECT s.*, u.name, u.email FROM students s 
                               JOIN users u ON s.user_id = u.id 
                               WHERE s.id = ?");
$studentQuery->bind_param("i", $studentId);
$studentQuery->execute();
$studentResult = $studentQuery->get_result();

if ($studentResult->num_rows == 0) {
    header("Location: students-list.php");
    exit();
}

$student = $studentResult->fetch_assoc();
$studentQuery->close();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fullName = sanitizeInput($_POST['full_name'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $address = sanitizeInput($_POST['address'] ?? '');
    $dob = $_POST['dob'] ?? '';
    $gender = sanitizeInput($_POST['gender'] ?? '');
    $course = sanitizeInput($_POST['course'] ?? '');
    $admissionStatus = sanitizeInput($_POST['admission_status'] ?? '');
    
    $errors = [];
    
    if (empty($fullName)) $errors[] = "Full Name is required";
    if (empty($phone)) $errors[] = "Phone Number is required";
    if (empty($address)) $errors[] = "Address is required";
    if (empty($dob)) $errors[] = "Date of Birth is required";
    if (empty($gender)) $errors[] = "Gender is required";
    if (empty($course)) $errors[] = "Course is required";
    
    if (empty($errors)) {
        $updateStmt = $conn->prepare("UPDATE students SET phone = ?, address = ?, dob = ?, gender = ?, course = ?, admission_status = ? WHERE id = ?");
        $updateStmt->bind_param("sssssssi", $phone, $address, $dob, $gender, $course, $admissionStatus, $studentId);
        
        if ($updateStmt->execute()) {
            $student['phone'] = $phone;
            $student['address'] = $address;
            $student['dob'] = $dob;
            $student['gender'] = $gender;
            $student['course'] = $course;
            $student['admission_status'] = $admissionStatus;
            $success = "Student information updated successfully!";
        } else {
            $error = "Failed to update student information";
        }
        $updateStmt->close();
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
    <title>Edit Student - School ERP</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
        }
        
        .container {
            max-width: 800px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        .form-title {
            font-size: 24px;
            color: #333;
            margin-bottom: 20px;
        }
        
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #721c24;
        }
        
        .success-message {
            background-color: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #155724;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
        }
        
        .form-buttons {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }
        
        .btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
        }
        
        .btn-cancel {
            background: #e9ecef;
            color: #333;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .form-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="students-list.php" class="back-link">← Back to Students List</a>
        
        <div class="form-container">
            <h1 class="form-title">✏️ Edit Student Information</h1>
            
            <?php if (!empty($error)): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="success-message"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input type="text" id="full_name" name="full_name" value="<?php echo $student['name']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="dob">Date of Birth</label>
                        <input type="date" id="dob" name="dob" value="<?php echo $student['dob']; ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo $student['phone']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="gender">Gender</label>
                        <select id="gender" name="gender" required>
                            <option value="Male" <?php echo ($student['gender'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo ($student['gender'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                            <option value="Other" <?php echo ($student['gender'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" required><?php echo $student['address']; ?></textarea>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="course">Course / Class</label>
                        <select id="course" name="course" required>
                            <?php for ($i = 1; $i <= 12; $i++): ?>
                                <option value="Class <?php echo $i; ?>" <?php echo ($student['course'] == "Class $i") ? 'selected' : ''; ?>>Class <?php echo $i; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="admission_status">Admission Status</label>
                        <select id="admission_status" name="admission_status" required>
                            <option value="pending" <?php echo ($student['admission_status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo ($student['admission_status'] == 'approved') ? 'selected' : ''; ?>>Approved</option>
                            <option value="completed" <?php echo ($student['admission_status'] == 'completed') ? 'selected' : ''; ?>>Completed</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-buttons">
                    <a href="view-student.php?id=<?php echo $studentId; ?>" class="btn btn-cancel">← Cancel</a>
                    <button type="submit" class="btn btn-submit">✓ Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
