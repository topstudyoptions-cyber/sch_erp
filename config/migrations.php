<?php
include 'database.php';

$queries = [
    "CREATE TABLE IF NOT EXISTS payment_logs (
        id INT PRIMARY KEY AUTO_INCREMENT,
        transaction_id VARCHAR(100),
        student_id INT,
        amount DECIMAL(10,2),
        gateway VARCHAR(50),
        status VARCHAR(20),
        raw_response TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "ALTER TABLE payments ADD COLUMN transaction_id VARCHAR(100) NULL AFTER receipt_number",
    "ALTER TABLE payments ADD COLUMN status ENUM('success', 'failed', 'pending') DEFAULT 'success' AFTER transaction_id",
    "ALTER TABLE payments ADD COLUMN gateway_id VARCHAR(100) NULL AFTER status",
    "ALTER TABLE student_fees ADD INDEX idx_status (status)"
];

echo "Running migrations...<br>";
foreach ($queries as $sql) {
    try {
        if ($conn->query($sql)) {
            echo "SUCCESS: $sql <br>";
        } else {
            echo "INFO/ALREADY DONE: " . $conn->error . " for query: $sql <br>";
        }
    } catch (Exception $e) {
        echo "ERROR: " . $e->getMessage() . " <br>";
    }
}
$conn->close();
echo "Done.";
