<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'registrar') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Assign Fees";
$success = '';
$error = '';

// Handle Assignment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_fee'])) {
    $student_id = (int) $_POST['student_id'];
    $structure_id = (int) $_POST['structure_id'];

    // Fetch student status and structure details
    $checkStmt = $conn->prepare("SELECT s.status, fs.amount FROM students s, fee_structures fs WHERE s.id = ? AND fs.id = ?");
    $checkStmt->bind_param("ii", $student_id, $structure_id);
    $checkStmt->execute();
    $checkRes = $checkStmt->get_result();

    if ($checkRes->num_rows > 0) {
        $data = $checkRes->fetch_assoc();
        if ($data['status'] !== 'active') {
            $error = "Cannot assign fees to a " . $data['status'] . " student.";
        } else {
            $amount = $data['amount'];

            $stmt = $conn->prepare("INSERT INTO student_fees (student_id, fee_structure_id, total_amount, balance_amount) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iidd", $student_id, $structure_id, $amount, $amount);

            if ($stmt->execute()) {
                $success = "Fee assigned successfully!";
            } else {
                $error = "Assignment failed. Already assigned?";
            }
            $stmt->close();
        }
    }
    $checkStmt->close();
}

// Search Students
$search = $_GET['search'] ?? '';
$students = [];
if ($search) {
    $search = "%$search%";
    $stmt = $conn->prepare("SELECT s.id, u.name, s.gr_number, s.course, s.class_level FROM students s JOIN users u ON s.user_id = u.id WHERE (u.name LIKE ? OR s.gr_number LIKE ?) AND s.status = 'active'");
    $stmt->bind_param("ss", $search, $search);
    $stmt->execute();
    $students = $stmt->get_result();
}

$fee_structures_all = [];
$res = $conn->query("SELECT * FROM fee_structures ORDER BY academic_year DESC, class_level ASC");
while ($row = $res->fetch_assoc())
    $fee_structures_all[] = $row;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | School ERP</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
</head>

<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>

        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>

            <div class="card animate-up">
                <h2 class="card-title">Assign Fee to Student</h2>
                <form method="GET" style="display: flex; gap: 1rem; margin-bottom: 2rem;">
                    <input type="text" name="search" class="input-control" placeholder="Search by Name or GR Number"
                        value="<?php echo $_GET['search'] ?? ''; ?>">
                    <button type="submit" class="btn btn-primary">Search</button>
                </form>

                <?php if ($search && $students && $students->num_rows > 0): ?>
                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr style="text-align: left; border-bottom: 2px solid var(--border-color);">
                                    <th style="padding: 1rem;">Student</th>
                                    <th style="padding: 1rem;">Class Level</th>
                                    <th style="padding: 1rem;">Select Eligible Fee</th>
                                    <th style="padding: 1rem;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($s = $students->fetch_assoc()): ?>
                                    <tr style="border-bottom: 1px solid var(--border-color);">
                                        <td style="padding: 1rem;">
                                            <div style="font-weight: 600;"><?php echo $s['name']; ?></div>
                                            <div style="font-size: 0.75rem; color: var(--text-muted);">
                                                <?php echo $s['gr_number']; ?></div>
                                        </td>
                                        <td style="padding: 1rem;"><span
                                                class="status-pill status-completed"><?php echo $s['class_level']; ?></span>
                                        </td>
                                        <form method="POST">
                                            <td style="padding: 1rem;">
                                                <input type="hidden" name="student_id" value="<?php echo $s['id']; ?>">
                                                <select name="structure_id" class="input-control" required>
                                                    <option value="">-- Select Fees --</option>
                                                    <?php
                                                    $found = false;
                                                    foreach ($fee_structures_all as $f):
                                                        if (strtolower($f['class_level']) == strtolower($s['class_level'])):
                                                            $found = true;
                                                            ?>
                                                            <option value="<?php echo $f['id']; ?>"><?php echo $f['fee_type']; ?> -
                                                                <?php echo formatCurrency($f['amount']); ?>
                                                                (<?php echo $f['academic_year']; ?>)</option>
                                                        <?php
                                                        endif;
                                                    endforeach;
                                                    ?>
                                                </select>
                                                <?php if (!$found): ?>
                                                    <div style="font-size: 0.75rem; color: var(--danger); margin-top: 0.25rem;">No
                                                        fee structure found for <?php echo $s['class_level']; ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding: 1rem;">
                                                <button type="submit" name="assign_fee" class="btn btn-outline"
                                                    style="font-size: 0.75rem;" <?php echo !$found ? 'disabled' : ''; ?>>Assign</button>
                                            </td>
                                        </form>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php elseif ($search): ?>
                    <p style="text-align: center; color: var(--text-muted);">No students found.</p>
                <?php endif; ?>
            </div>

            <?php if ($success): ?>
                <div
                    style="background: rgba(16, 185, 129, 0.1); color: var(--success); padding: 1rem; border-radius: var(--radius); margin-top: 1rem;">
                    <?php echo $success; ?></div>
            <?php endif; ?>
        </main>
    </div>
</body>

</html>