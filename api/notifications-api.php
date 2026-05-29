<?php
// Prevent any accidental output before JSON
ob_start();

include '../config/database.php';
include '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$action = $_GET['action'] ?? '';
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// For students, get their class ID
$class_id = null;
if ($role === 'student') {
    $stmt = $conn->prepare("SELECT class_id FROM students WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $class_id = $res['class_id'] ?? null;
    $stmt->close();
}

try {
    switch ($action) {
        case 'get_unread_count':
            $query = "SELECT COUNT(*) as unread 
                      FROM notifications n
                      JOIN notification_targets nt ON n.id = nt.notification_id
                      WHERE n.status = 'active'
                      AND (n.start_date <= CURDATE() OR n.start_date IS NULL)
                      AND (n.end_date >= CURDATE() OR n.end_date IS NULL)
                      AND (nt.target_role = ? OR nt.target_role = 'all')
                      AND (nt.target_class_id = ? OR nt.target_class_id IS NULL)
                      AND n.id NOT IN (SELECT notification_id FROM notification_reads WHERE user_id = ?)";
            
            $stmt = $conn->prepare($query);
            $stmt->bind_param("sii", $role, $class_id, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $count = $result->fetch_assoc()['unread'];
            echo json_encode(['success' => true, 'unread' => $count]);
            break;

        case 'get_latest':
            $query = "SELECT n.id, n.title, n.priority, n.created_at,
                      (SELECT COUNT(*) FROM notification_reads WHERE notification_id = n.id AND user_id = ?) as is_read
                      FROM notifications n
                      JOIN notification_targets nt ON n.id = nt.notification_id
                      WHERE n.status = 'active'
                      AND (n.start_date <= CURDATE() OR n.start_date IS NULL)
                      AND (n.end_date >= CURDATE() OR n.end_date IS NULL)
                      AND (nt.target_role = ? OR nt.target_role = 'all')
                      AND (nt.target_class_id = ? OR nt.target_class_id IS NULL)
                      ORDER BY n.created_at DESC LIMIT 5";
            
            $stmt = $conn->prepare($query);
            $stmt->bind_param("isi", $user_id, $role, $class_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $rows = [];
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
            echo json_encode(['success' => true, 'notifications' => $rows]);
            break;

        case 'mark_read':
            $notif_id = intval($_POST['notification_id'] ?? 0);
            if ($notif_id) {
                // Check if already read
                $stmt = $conn->prepare("SELECT notification_id FROM notification_reads WHERE notification_id = ? AND user_id = ?");
                $stmt->bind_param("ii", $notif_id, $user_id);
                $stmt->execute();
                if ($stmt->get_result()->num_rows === 0) {
                    $stmt->close();
                    $stmt = $conn->prepare("INSERT INTO notification_reads (notification_id, user_id) VALUES (?, ?)");
                    $stmt->bind_param("ii", $notif_id, $user_id);
                    $stmt->execute();
                }
                echo json_encode(['success' => true]);
            }
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

// Clear buffer to ensure only JSON is sent
ob_end_flush();
?>
