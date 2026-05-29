<?php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Check/Add the sidebar_preferences column only once per session
if (empty($_SESSION['_sidebar_col_checked'])) {
    try {
        $result = $conn->query("SHOW COLUMNS FROM users LIKE 'sidebar_preferences'");
        if ($result && $result->num_rows == 0) {
            $conn->query("ALTER TABLE users ADD COLUMN sidebar_preferences TEXT DEFAULT NULL");
        }
    } catch (Exception $e) {
        // Fail silently
    }
    $_SESSION['_sidebar_col_checked'] = true;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Retrieve preferences
    $stmt = $conn->prepare("SELECT sidebar_preferences FROM users WHERE id = ?");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $stmt->bind_result($prefs_json);
    $stmt->fetch();
    $stmt->close();

    $preferences = [];
    if (!empty($prefs_json)) {
        $preferences = json_decode($prefs_json, true);
    }

    echo json_encode([
        'success' => true,
        'preferences' => $preferences
    ]);
    exit();
}

if ($method === 'POST') {
    // Read JSON input
    $raw_input = file_get_contents('php://input');
    $data = json_decode($raw_input, true);
    
    // Fallback to post form data if not sent via JSON body
    if (!$data) {
        $data = $_POST;
    }

    $preferences = $data['preferences'] ?? null;

    if ($preferences === null) {
        echo json_encode(['success' => false, 'message' => 'No preferences provided']);
        exit();
    }

    // Ensure it is stored as a clean JSON string
    if (is_array($preferences)) {
        // Sanitize keys and values to ensure security
        $clean_prefs = [];
        foreach ($preferences as $key => $val) {
            $clean_key = preg_replace('/[^a-zA-Z0-9\-_]/', '', $key);
            $clean_prefs[$clean_key] = filter_var($val, FILTER_VALIDATE_BOOLEAN);
        }
        $prefs_json = json_encode($clean_prefs);
    } else if (is_string($preferences)) {
        // Try parsing string to validate it's correct JSON
        $parsed = json_decode($preferences, true);
        if (is_array($parsed)) {
            $clean_prefs = [];
            foreach ($parsed as $key => $val) {
                $clean_key = preg_replace('/[^a-zA-Z0-9\-_]/', '', $key);
                $clean_prefs[$clean_key] = filter_var($val, FILTER_VALIDATE_BOOLEAN);
            }
            $prefs_json = json_encode($clean_prefs);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid preferences format']);
            exit();
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid preferences data type']);
        exit();
    }

    // Secure database update
    $stmt = $conn->prepare("UPDATE users SET sidebar_preferences = ? WHERE id = ?");
    $stmt->bind_param('si', $prefs_json, $user_id);
    $success = $stmt->execute();
    $stmt->close();

    if ($success) {
        $_SESSION['sidebar_preferences'] = json_decode($prefs_json, true);
        echo json_encode([
            'success' => true,
            'preferences' => $_SESSION['sidebar_preferences']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to save sidebar preferences']);
    }
    exit();
}

echo json_encode(['success' => false, 'message' => 'Method not allowed']);
?>
