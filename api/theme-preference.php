<?php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$theme = $_POST['theme'] ?? '';
$theme = in_array($theme, ['light', 'dark']) ? $theme : 'light';

$stmt = $conn->prepare("UPDATE users SET theme_preference = ? WHERE id = ?");
$stmt->bind_param('si', $theme, $_SESSION['user_id']);
$success = $stmt->execute();
$stmt->close();

if ($success) {
    $_SESSION['theme_preference'] = $theme;
    echo json_encode(['success' => true, 'theme' => $theme]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save theme preference']);
}
