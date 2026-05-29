<?php
include '../config/database.php';
include '../includes/functions.php';
include '../config/payment.php';

requireLogin();

if ($_SESSION['role'] !== 'student') {
    header("Location: /sch_erp/index.php");
    exit();
}

$userId = $_SESSION['user_id'];
$page_title = "My Fees";

// Get student details
$studentQuery = $conn->prepare("SELECT s.id, s.gr_number, u.name FROM students s JOIN users u ON s.user_id = u.id WHERE s.user_id = ?");
$studentQuery->bind_param("i", $userId);
$studentQuery->execute();
$student = $studentQuery->get_result()->fetch_assoc();
$studentId = $student['id'];

// Get fee details
$feeQuery = $conn->prepare("SELECT sf.*, fs.fee_type, fs.class_level, fs.academic_year 
                           FROM student_fees sf 
                           JOIN fee_structures fs ON sf.fee_structure_id = fs.id 
                           WHERE sf.student_id = ?");
$feeQuery->bind_param("i", $studentId);
$feeQuery->execute();
$fees = $feeQuery->get_result();

// Get payment history
$historyQuery = $conn->prepare("SELECT p.*, sf.status as fee_status 
                               FROM payments p 
                               JOIN student_fees sf ON p.student_fee_id = sf.id 
                               WHERE sf.student_id = ? 
                               ORDER BY p.payment_date DESC");
$historyQuery->bind_param("i", $studentId);
$historyQuery->execute();
$history = $historyQuery->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | School ERP</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
    <style>
        .fee-card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            margin-bottom: 1.5rem;
            border-left: 5px solid var(--primary);
        }
        .fee-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        .fee-title {
            font-size: 1.125rem;
            font-weight: 700;
            color: var(--text-main);
        }
        .fee-status {
            padding: 0.25rem 0.75rem;
            border-radius: 2rem;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-pending { background: rgba(239, 68, 68, 0.1); color: var(--danger); }
        .status-partial { background: rgba(245, 158, 11, 0.1); color: var(--warning); }
        .status-paid { background: rgba(16, 185, 129, 0.1); color: var(--success); }
        
        .fee-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        .fee-info-item .label {
            font-size: 0.75rem;
            color: var(--text-muted);
            display: block;
            margin-bottom: 0.25rem;
        }
        .fee-info-item .value {
            font-weight: 600;
            font-size: 1rem;
        }
        
        .history-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        .history-table th, .history-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
            font-size: 0.875rem;
        }
        .history-table th {
            background: var(--bg-body);
            color: var(--text-muted);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <div class="registrar-container" style="max-width: 1000px; margin: 0 auto;">
                <div class="page-header" style="margin-bottom: 2rem;">
                    <h1 class="page-title">
                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                        Fee Management
                    </h1>
                </div>

                <h2 style="font-size: 1.25rem; margin-bottom: 1rem; color: var(--text-main);">Outstanding Fees</h2>
                <?php if ($fees->num_rows > 0): ?>
                    <?php while($fee = $fees->fetch_assoc()): ?>
                        <div class="fee-card animate-up">
                            <div class="fee-header">
                                <div class="fee-title"><?php echo htmlspecialchars($fee['fee_type']); ?> (<?php echo $fee['academic_year']; ?>)</div>
                                <span class="fee-status status-<?php echo $fee['status']; ?>"><?php echo $fee['status']; ?></span>
                            </div>
                            <div class="fee-details">
                                <div class="fee-info-item">
                                    <span class="label">Total Amount</span>
                                    <div class="value"><?php echo formatCurrency($fee['total_amount']); ?></div>
                                </div>
                                <div class="fee-info-item">
                                    <span class="label">Paid Amount</span>
                                    <div class="value" style="color: var(--success);"><?php echo formatCurrency($fee['paid_amount']); ?></div>
                                </div>
                                <div class="fee-info-item">
                                    <span class="label">Balance</span>
                                    <div class="value" style="color: var(--danger);"><?php echo formatCurrency($fee['balance_amount']); ?></div>
                                </div>
                                <div class="fee-info-item" style="display: flex; align-items: flex-end; justify-content: flex-end;">
                                    <?php if ($fee['balance_amount'] > 0): ?>
                                        <a href="pay-now.php?fee_id=<?php echo $fee['id']; ?>" class="btn btn-primary btn-sm">Pay Now</a>
                                    <?php else: ?>
                                        <button class="btn btn-outline btn-sm" disabled>Fully Paid</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="card" style="text-align: center; padding: 3rem;">
                        <p style="color: var(--text-muted);">No fee records found.</p>
                    </div>
                <?php endif; ?>

                <div class="card" style="margin-top: 2rem;">
                    <h2 class="card-title">Payment History</h2>
                    <div style="overflow-x: auto;">
                        <table class="history-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Receipt No</th>
                                    <th>Transaction ID</th>
                                    <th>Method</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($history->num_rows > 0): ?>
                                    <?php while($row = $history->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo date('d M Y, h:i A', strtotime($row['payment_date'])); ?></td>
                                            <td><code style="background: var(--bg-body); padding: 0.2rem 0.4rem; border-radius: 4px;"><?php echo $row['receipt_number']; ?></code></td>
                                            <td><small><?php echo $row['transaction_id'] ?: 'N/A'; ?></small></td>
                                            <td><?php echo $row['payment_mode']; ?></td>
                                            <td style="font-weight: 600;"><?php echo formatCurrency($row['amount_paid']); ?></td>
                                            <td>
                                                <span style="color: <?php echo $row['status'] === 'success' ? 'var(--success)' : 'var(--danger)'; ?>; font-weight: 600; font-size: 0.75rem; text-transform: uppercase;">
                                                    <?php echo $row['status']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($row['status'] === 'success'): ?>
                                                    <a href="../fees/receipt.php?receipt=<?php echo $row['receipt_number']; ?>" target="_blank" style="color: var(--primary); text-decoration: none; font-size: 0.8125rem; font-weight: 600;">Download</a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="7" style="text-align: center; color: var(--text-muted);">No payment history found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
