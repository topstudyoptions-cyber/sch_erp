<?php
include '../config/database.php';
include '../includes/functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];
$response = ['status' => 'success'];

// 1. Student Details
$studentQuery = $conn->prepare("SELECT s.id, s.gr_number, s.enrollment_number, s.dob, s.gender, s.phone, s.address, u.name, u.email, c.class_name, c.section
                               FROM students s 
                               JOIN users u ON s.user_id = u.id 
                               LEFT JOIN classes c ON s.class_id = c.class_id
                               WHERE s.user_id = ?");
$studentQuery->bind_param("i", $user_id);
$studentQuery->execute();
$studentResult = $studentQuery->get_result();
if ($studentResult->num_rows == 0) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Student not found']);
    exit();
}
$student = $studentResult->fetch_assoc();
$student_id = $student['id'];
$response['student'] = $student;
$studentQuery->close();

// 2. Attendance
$attQuery = $conn->prepare("SELECT 
    SUM(CASE WHEN status IN ('present', 'late', 'half_day') THEN 1 ELSE 0 END) as attended,
    COUNT(*) as total 
    FROM attendance 
    WHERE user_id = ? AND user_type = 'student'");
$attQuery->bind_param("i", $user_id);
$attQuery->execute();
$attResult = $attQuery->get_result()->fetch_assoc();
$attended = $attResult['attended'] ?? 0;
$total = $attResult['total'] ?? 0;
$percentage = ($total > 0) ? round(($attended / $total) * 100, 2) : 0;
$response['attendance'] = [
    'attended' => $attended,
    'total' => $total,
    'percentage' => $percentage
];
$attQuery->close();

// 3. Fees
$feesTotals = $conn->query("SELECT SUM(total_amount) as total, SUM(paid_amount) as paid, SUM(balance_amount) as balance 
                        FROM student_fees WHERE student_id = $student_id")->fetch_assoc();
$response['fees'] = [
    'total' => $feesTotals['total'] ?? 0,
    'paid' => $feesTotals['paid'] ?? 0,
    'balance' => $feesTotals['balance'] ?? 0
];

// 4. Academic Records (Marks)
$marksQuery = $conn->prepare("SELECT AVG(marks) as avg_marks FROM marks WHERE student_id = ?");
$marksQuery->bind_param("i", $student_id);
$marksQuery->execute();
$marksResult = $marksQuery->get_result()->fetch_assoc();
$avg_marks = $marksResult['avg_marks'] ? number_format(($marksResult['avg_marks'] / 100) * 10, 2) : 'N/A';
$response['marks'] = [
    'avg_marks' => $avg_marks
];
$marksQuery->close();

header('Content-Type: application/json');
echo json_encode($response);
