<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

$userId = $_SESSION['user_id'];

// Log logout activity
logActivity($conn, $userId, "User logged out");

// Destroy session
session_destroy();

header("Location: /sch_erp/index.php?message=logged_out");
exit();
?>
