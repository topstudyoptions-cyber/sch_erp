<?php
// Session Management and Helper Functions
session_start();

// Early Theme Initialization to eliminate light-mode flash
ob_start(function($buffer) {
    if (stripos($buffer, '<head>') !== false) {
        $theme = isset($_SESSION['theme_preference']) ? $_SESSION['theme_preference'] : 'light';
        
        $script = "\n    <!-- Early Theme Initialization to prevent flicker -->\n" .
                  "    <script>\n" .
                  "    (function() {\n" .
                  "        var stored = localStorage.getItem('erp_theme');\n" .
                  "        var isDark = stored === 'dark';\n" .
                  "        if (stored === null) {\n" .
                  "            isDark = " . json_encode($theme === 'dark') . ";\n" .
                  "        }\n" .
                  "        if (isDark) {\n" .
                  "            document.documentElement.classList.add('dark-mode');\n" .
                  "            var observer = new MutationObserver(function(mutations, obs) {\n" .
                  "                if (document.body) {\n" .
                  "                    document.body.classList.add('dark-mode');\n" .
                  "                    obs.disconnect();\n" .
                  "                }\n" .
                  "            });\n" .
                  "            observer.observe(document.documentElement, { childList: true, subtree: true });\n" .
                  "        } else {\n" .
                  "            document.documentElement.classList.remove('dark-mode');\n" .
                  "        }\n" .
                  "    })();\n" .
                  "    </script>\n";
        
        $buffer = preg_replace('/<head>/i', '<head>' . $script, $buffer, 1);
    }
    return $buffer;
});

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

// Check user role
function checkRole($requiredRole) {
    if (!isLoggedIn()) {
        return false;
    }
    
    if (is_array($requiredRole)) {
        return in_array($_SESSION['role'], $requiredRole);
    }
    
    return $_SESSION['role'] === $requiredRole;
}

/**
 * Check if the current user has access based on role
 * Admins always have access.
 */
function hasAccess($allowedRoles = []) {
    if (!isLoggedIn()) return false;
    if ($_SESSION['role'] === 'admin') return true; // Global admin bypass
    if (empty($allowedRoles)) return true;
    return in_array($_SESSION['role'], (array)$allowedRoles);
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: /sch_erp/index.php");
        exit();
    }
}

// Redirect based on role if already logged in
function redirectIfLoggedIn() {
    if (isLoggedIn()) {
        switch ($_SESSION['role']) {
            case 'admin':
                header("Location: /sch_erp/admin/dashboard.php");
                break;
            case 'registrar':
                header("Location: /sch_erp/registrar/dashboard.php");
                break;
            case 'teacher':
                header("Location: /sch_erp/teacher/dashboard.php");
                break;
            case 'student':
                header("Location: /sch_erp/student/dashboard.php");
                break;
        }
        exit();
    }
}

// Note: Plain text passwords (no hashing) - for development only
// In production, always use bcrypt or similar secure hashing

// Generate GR Number (GR2026XXXX format)
function generateGRNumber($conn) {
    $currentYear = date('Y');
    $nextNumber = 1001; // Starting number
    
    $result = $conn->query("SELECT MAX(CAST(SUBSTRING(gr_number, -4) AS UNSIGNED)) as max_num FROM students WHERE gr_number LIKE 'GR{$currentYear}%'");
    $row = $result->fetch_assoc();
    
    if ($row['max_num']) {
        $nextNumber = $row['max_num'] + 1;
    }
    
    return 'GR' . $currentYear . $nextNumber;
}

// Generate Enrollment Number (ENR2026XXXX format)
function generateEnrollmentNumber($conn) {
    $currentYear = date('Y');
    $nextNumber = 5001; // Starting number
    
    $result = $conn->query("SELECT MAX(CAST(SUBSTRING(enrollment_number, -4) AS UNSIGNED)) as max_num FROM students WHERE enrollment_number LIKE 'ENR{$currentYear}%'");
    $row = $result->fetch_assoc();
    
    if ($row['max_num']) {
        $nextNumber = $row['max_num'] + 1;
    }
    
    return 'ENR' . $currentYear . $nextNumber;
}

// Generate random password
function generateRandomPassword($length = 12) {
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%^&*';
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[rand(0, strlen($chars) - 1)];
    }
    return $password;
}

// Sanitize input
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Password strength validation removed (plain text mode)

// Send email (simulated - configure with actual SMTP if needed)
function sendEmail($toEmail, $subject, $message) {
    // For XAMPP local testing, use this simulated version
    // In production, implement proper SMTP configuration
    
    $emailFile = 'emails_log.txt';
    $emailContent = "TO: $toEmail\n";
    $emailContent .= "SUBJECT: $subject\n";
    $emailContent .= "DATE: " . date('Y-m-d H:i:s') . "\n";
    $emailContent .= "MESSAGE:\n$message\n";
    $emailContent .= str_repeat("-", 80) . "\n\n";
    
    file_put_contents($emailFile, $emailContent, FILE_APPEND);
    
    return true;
}

// Generate email for new student admission
function generateAdmissionEmail($name, $email, $password, $grNumber, $enrollmentNumber) {
    $message = "Dear $name,\n\n";
    $message .= "Welcome to our School! Your admission has been successfully processed.\n\n";
    $message .= "Your login credentials are:\n";
    $message .= "Email: $email\n";
    $message .= "Password: $password\n";
    $message .= "GR Number: $grNumber\n";
    $message .= "Enrollment Number: $enrollmentNumber\n\n";
    $message .= "Please change your password after your first login.\n\n";
    $message .= "Best Regards,\n";
    $message .= "School Administration\n";
    
    return $message;
}

// Log activity
function logActivity($conn, $userId, $activity, $module = 'general', $details = '') {
    // 1. File Logging (Existing)
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] User ID: $userId - Module: $module - Activity: $activity\n";
    file_put_contents($logDir . '/activity.log', $logMessage, FILE_APPEND);

    // 2. Database Logging
    if ($conn) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $stmt = $conn->prepare("INSERT INTO system_logs (user_id, action, module, details, ip_address) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issss", $userId, $activity, $module, $details, $ip);
        $stmt->execute();
        $stmt->close();
    }
}

// Get file upload errors
function validateFileUpload($file, $allowedTypes = ['pdf', 'jpg', 'jpeg', 'png'], $maxSize = 5242880) {
    $errors = [];
    
    if ($file['error'] != UPLOAD_ERR_OK) {
        $errors[] = "File upload error: " . $file['error'];
        return $errors;
    }
    
    $fileSize = $file['size'];
    if ($fileSize > $maxSize) {
        $errors[] = "File size exceeds maximum limit of " . ($maxSize / 1024 / 1024) . "MB";
    }
    
    $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($fileExt, $allowedTypes)) {
        $errors[] = "File type not allowed. Allowed types: " . implode(', ', $allowedTypes);
    }
    
    return $errors;
}

// Save uploaded file
function saveUploadedFile($file, $uploadDir) {
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $fileName = uniqid() . '_' . time() . '.' . $fileExt;
    $targetPath = $uploadDir . '/' . $fileName;
    
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return $fileName;
    }
    
    return false;
}

// Format currency
function formatCurrency($amount) {
    $amount = (float) $amount;
    $negative = $amount < 0;
    $amount = abs($amount);
    $formatted = number_format($amount, 2, '.', '');
    [$integer, $decimal] = explode('.', $formatted);

    $lastThree = substr($integer, -3);
    $rest = substr($integer, 0, -3);

    if ($rest !== '') {
        $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
        $integer = $rest . ',' . $lastThree;
    }

    return ($negative ? '-₹' : '₹') . $integer . '.' . $decimal;
}

// Get payment status class for styling
function getPaymentStatusClass($status) {
    switch ($status) {
        case 'paid': 
        case 'success': return 'status-approved';
        case 'partial': return 'status-pending';
        case 'pending': return 'status-pending';
        case 'under_review': return 'status-warning';
        case 'failed': return 'status-rejected';
        default: return '';
    }
}

// Update class student count
function updateClassStudentCount($conn, $classId) {
    if (empty($classId)) return false;
    
    $stmt = $conn->prepare("UPDATE classes SET current_student_count = 
        (SELECT COUNT(*) FROM students WHERE class_id = ?) WHERE class_id = ?");
    $stmt->bind_param("ii", $classId, $classId);
    $result = $stmt->execute();
    $stmt->close();
    return $result;
}

// Check class capacity availability
function getClassAvailability($conn, $classId) {
    if (empty($classId)) return 0;
    
    $stmt = $conn->prepare("SELECT maximum_capacity, current_student_count FROM classes WHERE class_id = ?");
    $stmt->bind_param("i", $classId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($result) {
        return $result['maximum_capacity'] - $result['current_student_count'];
    }
    return 0;
}

// Get class info by ID
function getClassInfo($conn, $classId) {
    if (empty($classId)) return null;
    
    $stmt = $conn->prepare("SELECT c.*, u.name as teacher_name 
                           FROM classes c 
                           LEFT JOIN teachers t ON c.class_teacher_id = t.id 
                           LEFT JOIN users u ON t.user_id = u.id 
                           WHERE c.class_id = ?");
    $stmt->bind_param("i", $classId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $result;
}

// Get all active classes for dropdown
function getActiveClasses($conn, $academicYear = null) {
    if ($academicYear === null) {
        $res = $conn->query("SELECT setting_value FROM system_settings WHERE setting_key = 'academic_year'");
        if ($res && $row = $res->fetch_assoc()) {
            $academicYear = $row['setting_value'];
        } else {
            // Fallback to current year format (e.g., 2026-27)
            $academicYear = date('Y') . '-' . substr(date('Y') + 1, 2);
        }
    }
    
    $stmt = $conn->prepare("SELECT class_id, class_name, section, class_level, 
                           maximum_capacity, current_student_count 
                           FROM classes 
                           WHERE academic_year = ? AND status = 'active' 
                           ORDER BY class_level, class_name, section");
    $stmt->bind_param("s", $academicYear);
    $stmt->execute();
    $result = $stmt->get_result();
    $classes = [];
    while ($row = $result->fetch_assoc()) {
        $classes[] = $row;
    }
    $stmt->close();
    return $classes;
}

// Bulk promote students to next class
function promoteStudents($conn, $fromClassId, $toClassId, $studentIds = []) {
    if (empty($fromClassId) || empty($toClassId)) {
        return ['success' => false, 'message' => 'Invalid class IDs'];
    }
    
    // Check capacity of destination class
    $availability = getClassAvailability($conn, $toClassId);
    $studentCount = count($studentIds);
    
    if ($studentCount > $availability) {
        return ['success' => false, 'message' => "Insufficient capacity. Only $availability seats available."];
    }
    
    $conn->begin_transaction();
    
    try {
        $updateStmt = $conn->prepare("UPDATE students SET class_id = ? WHERE id = ? AND class_id = ?");
        $successCount = 0;
        
        foreach ($studentIds as $studentId) {
            $updateStmt->bind_param("iii", $toClassId, $studentId, $fromClassId);
            if ($updateStmt->execute()) {
                $successCount++;
            }
        }
        $updateStmt->close();
        
        // Update student counts for both classes
        updateClassStudentCount($conn, $fromClassId);
        updateClassStudentCount($conn, $toClassId);
        
        $conn->commit();
        
        return ['success' => true, 'message' => "$successCount student(s) promoted successfully."];
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => "Promotion failed: " . $e->getMessage()];
    }
}
// Generate Teacher ID (TCH2026XXXX format)
function generateTeacherID($conn) {
    $currentYear = date('Y');
    $nextNumber = 1001; // Starting number
    
    $result = $conn->query("SELECT MAX(CAST(SUBSTRING(teacher_id_card, -4) AS UNSIGNED)) as max_num FROM teachers WHERE teacher_id_card LIKE 'TCH{$currentYear}%'");
    $row = $result->fetch_assoc();
    
    if ($row['max_num']) {
        $nextNumber = $row['max_num'] + 1;
    }
    
    return 'TCH' . $currentYear . $nextNumber;
}

// Get all departments
function getDepartments($conn) {
    $result = $conn->query("SELECT * FROM departments ORDER BY name");
    $departments = [];
    while ($row = $result->fetch_assoc()) {
        $departments[] = $row;
    }
    return $departments;
}

// Get all subjects
function getSubjects($conn) {
    $result = $conn->query("SELECT * FROM subjects ORDER BY name");
    $subjects = [];
    while ($row = $result->fetch_assoc()) {
        $subjects[] = $row;
    }
    return $subjects;
}

// Get teacher workload summary
function getTeacherWorkload($conn, $teacherId) {
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT class_id) as class_count, COUNT(DISTINCT subject_id) as subject_count FROM teacher_assignments WHERE teacher_id = ?");
    $stmt->bind_param("i", $teacherId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $result;
}

// Get system setting
function getSetting($conn, $key, $default = '') {
    static $settings_cache = null;
    
    // Cache settings for the current request to avoid repeated queries
    if ($settings_cache === null && $conn) {
        $settings_cache = [];
        $result = $conn->query("SELECT setting_key, setting_value FROM system_settings");
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $settings_cache[$row['setting_key']] = $row['setting_value'];
            }
        }
    }
    
    return $settings_cache[$key] ?? $default;
}
?>
