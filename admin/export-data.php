<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'admin') {
    header("Location: /sch_erp/index.php");
    exit();
}

$type = $_GET['type'] ?? '';

switch ($type) {
    case 'students':
        $query = "SELECT s.enrollment_id, u.name, s.class_id, c.class_name, s.gender, s.date_of_birth, u.email, u.status 
                  FROM students s 
                  JOIN users u ON s.user_id = u.id 
                  LEFT JOIN classes c ON s.class_id = c.class_id";
        $filename = "students_export_" . date('Y-m-d') . ".csv";
        break;
        
    case 'teachers':
        $query = "SELECT t.id, u.name, d.dept_name, t.qualification, t.experience_years, t.salary, u.status 
                  FROM teachers t 
                  JOIN users u ON t.user_id = u.id 
                  LEFT JOIN departments d ON t.department_id = d.id";
        $filename = "teachers_export_" . date('Y-m-d') . ".csv";
        break;
        
    case 'fees':
        $query = "SELECT sf.id, u.name as student_name, fs.name as fee_type, sf.total_amount, sf.paid_amount, sf.status, sf.due_date 
                  FROM student_fees sf 
                  JOIN students s ON sf.student_id = s.id 
                  JOIN users u ON s.user_id = u.id 
                  JOIN fee_structures fs ON sf.fee_structure_id = fs.id";
        $filename = "fees_export_" . date('Y-m-d') . ".csv";
        break;
        
    default:
        die("Invalid export type.");
}

$result = $conn->query($query);
if (!$result) die("Export failed: " . $conn->error);

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// Output column headers
if ($row = $result->fetch_assoc()) {
    fputcsv($output, array_keys($row));
    fputcsv($output, $row); // Write first row
}

// Output remaining rows
while ($row = $result->fetch_assoc()) {
    fputcsv($output, $row);
}

fclose($output);
logActivity($conn, $_SESSION['user_id'], "Exported $type data to CSV");
exit();
?>
