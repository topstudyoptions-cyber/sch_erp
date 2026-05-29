<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'admin') {
    header("Location: /sch_erp/index.php");
    exit();
}

// Function to generate database backup
function backupDatabase($conn, $dbName) {
    $tables = array();
    $result = $conn->query("SHOW TABLES");
    while ($row = $result->fetch_row()) {
        $tables[] = $row[0];
    }

    $sql = "-- School ERP Database Backup\n";
    $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
    $sql .= "SET FOREIGN_KEY_CHECKS=0;\n";

    foreach ($tables as $table) {
        // Table structure
        $result = $conn->query("SHOW CREATE TABLE $table");
        $row = $result->fetch_row();
        $sql .= "\n\n" . $row[1] . ";\n\n";

        // Table data
        $result = $conn->query("SELECT * FROM $table");
        $numFields = $result->field_count;

        while ($row = $result->fetch_row()) {
            $sql .= "INSERT INTO $table VALUES(";
            for ($j = 0; $j < $numFields; $j++) {
                $row[$j] = $conn->real_escape_string($row[$j]);
                if (isset($row[$j])) {
                    $sql .= '"' . $row[$j] . '"';
                } else {
                    $sql .= 'NULL';
                }
                if ($j < ($numFields - 1)) {
                    $sql .= ',';
                }
            }
            $sql .= ");\n";
        }
    }

    $sql .= "\nSET FOREIGN_KEY_CHECKS=1;";
    return $sql;
}

$dbName = 'school_erp';
$backupSql = backupDatabase($conn, $dbName);

// Set headers for download
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $dbName . '_backup_' . date('Y-m-d_H-i-s') . '.sql"');
header('Content-Length: ' . strlen($backupSql));

echo $backupSql;
logActivity($conn, $_SESSION['user_id'], "Downloaded database backup");
exit();
?>
