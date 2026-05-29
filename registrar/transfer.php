<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if (!checkRole(['registrar', 'admin'])) {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Student Transfer Management";

// Handle Transfer Initiation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['initiate_transfer'])) {
    $studentId = (int)$_POST['student_id'];
    $leavingDate = sanitizeInput($_POST['leaving_date']);
    $reason = sanitizeInput($_POST['reason']);
    $remarks = sanitizeInput($_POST['remarks']);
    $adminId = $_SESSION['user_id'];

    $conn->begin_transaction();
    try {
        // 1. Check for pending dues
        $duesQuery = $conn->query("SELECT SUM(balance_amount) as total_dues FROM student_fees WHERE student_id = $studentId");
        $dues = $duesQuery->fetch_assoc();
        
        if ($dues['total_dues'] > 0) {
            throw new Exception("Cannot process transfer. Student has pending dues of " . formatCurrency($dues['total_dues']));
        }

        // 2. Create Transfer Record
        $stmt = $conn->prepare("INSERT INTO student_transfers (student_id, leaving_date, reason_for_leaving, remarks, status, created_by) VALUES (?, ?, ?, ?, 'completed', ?)");
        $stmt->bind_param("isssi", $studentId, $leavingDate, $reason, $remarks, $adminId);
        $stmt->execute();
        $transferId = $conn->insert_id;

        // 3. Mark Student as Transferred and Deactivate User Account
        $updateStudent = $conn->prepare("UPDATE students SET status = 'transferred', archive_date = ? WHERE id = ?");
        $updateStudent->bind_param("si", $leavingDate, $studentId);
        $updateStudent->execute();

        $deactivateUser = $conn->prepare("UPDATE users SET status = 'inactive' WHERE id = (SELECT user_id FROM students WHERE id = ?)");
        $deactivateUser->bind_param("i", $studentId);
        $deactivateUser->execute();

        // 4. Generate TC Reference
        $tcNumber = "TC/" . date('Y') . "/" . str_pad($transferId, 4, '0', STR_PAD_LEFT);
        $issueDate = date('Y-m-d');
        
        // Fetch student details for JSON snapshot
        $studentInfo = $conn->query("SELECT s.*, u.name, c.class_name FROM students s JOIN users u ON s.user_id = u.id JOIN classes c ON s.class_id = c.class_id WHERE s.id = $studentId")->fetch_assoc();
        $detailsJson = json_encode($studentInfo);

        $tcStmt = $conn->prepare("INSERT INTO transfer_certificates (transfer_id, certificate_number, issue_date, details, created_by) VALUES (?, ?, ?, ?, ?)");
        $tcStmt->bind_param("isssi", $transferId, $tcNumber, $issueDate, $detailsJson, $adminId);
        $tcStmt->execute();

        $conn->commit();
        $success_message = "Student transfer processed successfully. TC Number: $tcNumber";
    } catch (Exception $e) {
        $conn->rollback();
        $error_message = $e->getMessage();
    }
}

// Fetch Active Students
$search = sanitizeInput($_GET['search'] ?? '');
$classFilter = (int)($_GET['class_id'] ?? 0);

$queryStr = "SELECT s.*, u.name, u.email, c.class_name, c.section 
            FROM students s 
            JOIN users u ON s.user_id = u.id 
            LEFT JOIN classes c ON s.class_id = c.class_id 
            WHERE s.status = 'active'";

if ($search) {
    $queryStr .= " AND (u.name LIKE '%$search%' OR s.gr_number LIKE '%$search%')";
}
if ($classFilter) {
    $queryStr .= " AND s.class_id = $classFilter";
}

$queryStr .= " ORDER BY c.class_level, u.name";
$students = $conn->query($queryStr);

$classes = $conn->query("SELECT * FROM classes WHERE status = 'active' ORDER BY class_level");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | School ERP</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
    <style>
        .student-row:hover { background: var(--bg-body); }
        .due-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-weight: 600;
        }
        .due-clear { background: #dcfce7; color: #166534; }
        .due-pending { background: #fee2e2; color: #991b1b; }
        
        .modal {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center; justify-content: center;
        }
        .modal.active { display: flex; }
        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: var(--radius-lg);
            width: 100%;
            max-width: 500px;
            box-shadow: var(--shadow-lg);
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <div class="registrar-container">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                    <div>
                        <h1 style="font-size: 1.75rem; font-weight: 800; color: var(--text-main);">Initiate Student Transfer</h1>
                        <p style="color: var(--text-muted);">Process leaving certificates and archive student records.</p>
                    </div>
                    <a href="transferred-students.php" class="btn btn-outline">
                        View Exit Records
                    </a>
                </div>

                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success animate-up"><?php echo $success_message; ?></div>
                <?php endif; ?>
                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger animate-up"><?php echo $error_message; ?></div>
                <?php endif; ?>

                <div class="card" style="margin-bottom: 2rem;">
                    <form method="GET" style="display: grid; grid-template-columns: 2fr 1fr auto; gap: 1rem; align-items: end;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>Search Student</label>
                            <input type="text" name="search" class="input-control" placeholder="Name or GR Number..." value="<?php echo $search; ?>">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>Filter by Class</label>
                            <select name="class_id" class="input-control">
                                <option value="">All Classes</option>
                                <?php while($c = $classes->fetch_assoc()): ?>
                                    <option value="<?php echo $c['class_id']; ?>" <?php echo $classFilter == $c['class_id'] ? 'selected' : ''; ?>>
                                        <?php echo $c['class_name']; ?> (<?php echo $c['section']; ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Filter</button>
                    </form>
                </div>

                <div class="card">
                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr style="text-align: left; border-bottom: 2px solid var(--border-color);">
                                    <th style="padding: 1rem;">Student Details</th>
                                    <th style="padding: 1rem;">Class</th>
                                    <th style="padding: 1rem;">Financial Dues</th>
                                    <th style="padding: 1rem;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($students->num_rows > 0): ?>
                                    <?php while($s = $students->fetch_assoc()): 
                                        $duesCheck = $conn->query("SELECT SUM(balance_amount) as dues FROM student_fees WHERE student_id = {$s['id']}")->fetch_assoc();
                                        $hasDues = $duesCheck['dues'] > 0;
                                    ?>
                                        <tr class="student-row" style="border-bottom: 1px solid var(--border-color);">
                                            <td style="padding: 1rem;">
                                                <div style="font-weight: 700;"><?php echo $s['name']; ?></div>
                                                <div style="font-size: 0.75rem; color: var(--text-muted);">GR: <?php echo $s['gr_number']; ?></div>
                                            </td>
                                            <td style="padding: 1rem;">
                                                <?php echo $s['class_name']; ?> (<?php echo $s['section']; ?>)
                                            </td>
                                            <td style="padding: 1rem;">
                                                <?php if ($hasDues): ?>
                                                    <span class="due-badge due-pending">Pending: <?php echo formatCurrency($duesCheck['dues']); ?></span>
                                                <?php else: ?>
                                                    <span class="due-badge due-clear">All Dues Cleared</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding: 1rem;">
                                                <button onclick="openTransferModal(<?php echo $s['id']; ?>, '<?php echo addslashes($s['name']); ?>', <?php echo $hasDues ? 'true' : 'false'; ?>)" 
                                                        class="btn btn-primary btn-sm" 
                                                        <?php echo $hasDues ? 'disabled style="opacity: 0.5; cursor: not-allowed;"' : ''; ?>>
                                                    Initiate Exit
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" style="padding: 2rem; text-align: center; color: var(--text-muted);">No active students found matching criteria.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Transfer Modal -->
    <div id="transferModal" class="modal">
        <div class="modal-content">
            <h2 style="margin-bottom: 1rem; font-size: 1.25rem; font-weight: 700;">Process Student Exit</h2>
            <p id="modalStudentName" style="color: var(--primary); font-weight: 600; margin-bottom: 1.5rem;"></p>
            
            <form method="POST">
                <input type="hidden" name="student_id" id="modalStudentId">
                
                <div class="form-group">
                    <label>Leaving Date</label>
                    <input type="date" name="leaving_date" class="input-control" required value="<?php echo date('Y-m-d'); ?>">
                </div>

                <div class="form-group">
                    <label>Reason for Leaving</label>
                    <select name="reason" class="input-control" required>
                        <option value="">Select Reason</option>
                        <option value="Completed Course">Completed Course</option>
                        <option value="Personal Reasons">Personal Reasons</option>
                        <option value="Family Relocation">Family Relocation</option>
                        <option value="Better Opportunities">Better Opportunities</option>
                        <option value="Withdrawal">Withdrawal</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Remarks</label>
                    <textarea name="remarks" class="input-control" rows="3" placeholder="Additional notes..."></textarea>
                </div>

                <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                    <button type="submit" name="initiate_transfer" class="btn btn-primary" style="flex: 1;">Finalize & Issue TC</button>
                    <button type="button" onclick="closeTransferModal()" class="btn btn-outline" style="flex: 1;">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openTransferModal(id, name, hasDues) {
            if (hasDues) {
                alert("This student has pending dues. Transfer cannot be initiated until all dues are cleared.");
                return;
            }
            document.getElementById('modalStudentId').value = id;
            document.getElementById('modalStudentName').innerText = "Student: " + name;
            document.getElementById('transferModal').classList.add('active');
        }

        function closeTransferModal() {
            document.getElementById('transferModal').classList.remove('active');
        }
    </script>
</body>
</html>
