<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if (!checkRole(['registrar', 'admin'])) {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Verify Fee Payments";

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_payment'])) {
    $paymentId = (int)$_POST['payment_id'];
    $action = $_POST['action']; // 'approve' or 'reject'
    $remarks = sanitizeInput($_POST['remarks'] ?? '');
    $reviewerId = $_SESSION['user_id'];

    $conn->begin_transaction();
    try {
        // 1. Fetch payment details
        $stmt = $conn->prepare("SELECT p.*, sf.id as fee_id, sf.student_id, u.email as student_email, u.name as student_name, fs.fee_type 
                               FROM payments p 
                               JOIN student_fees sf ON p.student_fee_id = sf.id 
                               JOIN students s ON sf.student_id = s.id 
                               JOIN users u ON s.user_id = u.id 
                               JOIN fee_structures fs ON sf.fee_structure_id = fs.id
                               WHERE p.id = ? AND p.status = 'under_review'");
        $stmt->bind_param("i", $paymentId);
        $stmt->execute();
        $payment = $stmt->get_result()->fetch_assoc();

        if (!$payment) throw new Exception("Payment record not found or already processed.");

        if ($action === 'approve') {
            $amount = $payment['amount_paid'];
            $feeId = $payment['fee_id'];

            // 2. Update student_fees (Balance and Paid Amount)
            $updateFee = $conn->prepare("UPDATE student_fees SET paid_amount = paid_amount + ?, balance_amount = balance_amount - ? WHERE id = ?");
            $updateFee->bind_param("ddi", $amount, $amount, $feeId);
            $updateFee->execute();

            // 3. Update Fee Status
            $feeData = $conn->query("SELECT total_amount, paid_amount FROM student_fees WHERE id = $feeId")->fetch_assoc();
            $newStatus = ($feeData['paid_amount'] >= $feeData['total_amount']) ? 'paid' : (($feeData['paid_amount'] > 0) ? 'partial' : 'pending');
            $conn->query("UPDATE student_fees SET status = '$newStatus' WHERE id = $feeId");

            // 4. Generate Receipt Number
            $receiptNo = 'REC-' . strtoupper(bin2hex(random_bytes(4)));

            // 5. Update Payment Record to 'success'
            $updatePay = $conn->prepare("UPDATE payments SET status = 'success', receipt_number = ?, recorded_by = ?, remarks = ? WHERE id = ?");
            $updatePay->bind_param("sisi", $receiptNo, $reviewerId, $remarks, $paymentId);
            $updatePay->execute();

            // 6. Update Log
            $updateLog = $conn->prepare("UPDATE payment_logs SET status = 'success', action_by = ? WHERE transaction_id = ?");
            $updateLog->bind_param("is", $reviewerId, $payment['payment_reference']);
            $updateLog->execute();

            // Notify Student
            sendEmail($payment['student_email'], "Fee Payment Approved", "Dear {$payment['student_name']},\n\nYour payment of " . formatCurrency($amount) . " for {$payment['fee_type']} (UTR: {$payment['transaction_id']}) has been approved.\nReceipt Number: $receiptNo\n\nRegards,\nAccounts Department");

            $success_message = "Payment approved successfully. Receipt generated: $receiptNo";
        } else {
            // REJECT Logic
            $updatePay = $conn->prepare("UPDATE payments SET status = 'failed', remarks = ?, recorded_by = ? WHERE id = ?");
            $updatePay->bind_param("sii", $remarks, $reviewerId, $paymentId);
            $updatePay->execute();

            $updateLog = $conn->prepare("UPDATE payment_logs SET status = 'failed', action_by = ? WHERE transaction_id = ?");
            $updateLog->bind_param("is", $reviewerId, $payment['payment_reference']);
            $updateLog->execute();

            // Notify Student
            sendEmail($payment['student_email'], "Fee Payment Rejected", "Dear {$payment['student_name']},\n\nYour payment of " . formatCurrency($payment['amount_paid']) . " for {$payment['fee_type']} (UTR: {$payment['transaction_id']}) has been rejected.\nReason: $remarks\n\nPlease resubmit with correct details.\n\nRegards,\nAccounts Department");

            $warning_message = "Payment rejected and student notified.";
        }

        $conn->commit();
    } catch (Exception $e) {
        $conn->rollback();
        $error_message = $e->getMessage();
    }
}

// Fetch Pending Payments
$pendingQuery = "SELECT p.*, u.name as student_name, u.email as student_email, fs.fee_type, fs.academic_year 
                FROM payments p 
                JOIN student_fees sf ON p.student_fee_id = sf.id 
                JOIN students s ON sf.student_id = s.id 
                JOIN users u ON s.user_id = u.id 
                JOIN fee_structures fs ON sf.fee_structure_id = fs.id
                WHERE p.status = 'under_review' 
                ORDER BY p.payment_date ASC";
$pendingResult = $conn->query($pendingQuery);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | School ERP</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
    <style>
        .verify-container {
            padding: 1.5rem;
            max-width: 1400px;
            margin: 0 auto;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .page-title {
            font-size: clamp(1.5rem, 4vw, 2rem);
            font-weight: 800;
            color: var(--text-main);
            margin: 0;
        }

        .page-subtitle {
            color: var(--text-muted);
            font-size: 0.9375rem;
            margin-top: 0.25rem;
        }

        .pending-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.625rem 1.25rem;
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            color: #92400e;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-weight: 700;
        }

        .pending-badge::before {
            content: '';
            display: inline-block;
            width: 8px;
            height: 8px;
            background: #f59e0b;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        /* Alert Messages */
        .alert {
            padding: 1rem 1.25rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.9375rem;
            font-weight: 500;
        }

        .alert-success {
            background: linear-gradient(135deg, #dcfce7, #f0fdf4);
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .alert-warning {
            background: linear-gradient(135deg, #fef3c7, #fef9c3);
            color: #92400e;
            border: 1px solid #fde68a;
        }

        .alert-danger {
            background: linear-gradient(135deg, #fee2e2, #fef2f2);
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        /* Cards Grid */
        .payments-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }

        @media (max-width: 1024px) {
            .payments-grid {
                grid-template-columns: 1fr;
            }
        }

        .payment-card {
            background: white;
            border-radius: 16px;
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .payment-card:hover {
            box-shadow: var(--shadow);
            transform: translateY(-4px);
        }

        .payment-card-header {
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.05), rgba(139, 92, 246, 0.05));
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 1rem;
        }

        .student-info h3 {
            font-size: 1.125rem;
            font-weight: 700;
            color: var(--text-main);
            margin: 0 0 0.25rem 0;
        }

        .student-info .email {
            font-size: 0.8125rem;
            color: var(--text-muted);
        }

        .amount-section {
            text-align: right;
        }

        .amount-value {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--primary);
        }

        .amount-date {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-top: 0.25rem;
        }

        .payment-card-body {
            padding: 1.5rem;
        }

        .details-box {
            background: #f8fafc;
            border-radius: 12px;
            padding: 1.25rem;
            margin-bottom: 1.5rem;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
            font-size: 0.875rem;
        }

        .detail-row:last-child {
            margin-bottom: 0;
        }

        .detail-label {
            color: var(--text-muted);
            font-weight: 500;
        }

        .detail-value {
            color: var(--text-main);
            font-weight: 600;
        }

        .utr-section {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px dashed #cbd5e1;
        }

        .utr-label {
            font-size: 0.75rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.5rem;
            display: block;
        }

        .utr-badge {
            display: inline-block;
            background: linear-gradient(135deg, #e0e7ff, #c7d2fe);
            color: var(--primary);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-family: 'SF Mono', Monaco, monospace;
            font-size: 1rem;
            font-weight: 700;
            letter-spacing: 0.05em;
        }

        .form-section {
            margin-top: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-label {
            display: block;
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.5rem;
        }

        .form-input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            font-size: 0.9375rem;
            transition: all 0.2s ease;
            background: white;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .form-input::placeholder {
            color: #94a3b8;
        }

        .action-buttons {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 0.75rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.875rem 1.5rem;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.9375rem;
            cursor: pointer;
            border: none;
            transition: all 0.2s ease;
        }

        .btn-approve {
            background: linear-gradient(135deg, #10b981, #34d399);
            color: white;
        }

        .btn-approve:hover {
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
            transform: translateY(-1px);
        }

        .btn-reject {
            background: white;
            color: #ef4444;
            border: 2px solid #fee2e2;
        }

        .btn-reject:hover {
            background: #fee2e2;
            border-color: #ef4444;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 5rem 2rem;
            background: white;
            border-radius: 16px;
            border: 1px solid var(--border-color);
        }

        .empty-icon {
            width: 100px;
            height: 100px;
            margin: 0 auto 1.5rem;
            background: linear-gradient(135deg, #dcfce7, #f0fdf4);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .empty-icon svg {
            width: 48px;
            height: 48px;
            color: #22c55e;
        }

        .empty-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 0.5rem;
        }

        .empty-text {
            color: var(--text-muted);
            font-size: 1rem;
        }

        /* Responsive */
        @media (max-width: 640px) {
            .verify-container {
                padding: 1rem;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .payment-card-header {
                flex-direction: column;
                gap: 1rem;
            }

            .amount-section {
                text-align: left;
            }

            .detail-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.25rem;
            }

            .action-buttons {
                grid-template-columns: 1fr;
            }

            .btn {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <div class="verify-container">
                <!-- Page Header -->
                <div class="page-header">
                    <div>
                        <h1 class="page-title">Payment Verification Queue</h1>
                        <p class="page-subtitle">Verify and approve student fee payments submitted via UPI/Bank Transfer</p>
                    </div>
                    <div class="pending-badge">
                        <?php echo $pendingResult->num_rows; ?> Pending
                    </div>
                </div>

                <!-- Alert Messages -->
                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>
                <?php if (isset($warning_message)): ?>
                    <div class="alert alert-warning">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/></svg>
                        <?php echo $warning_message; ?>
                    </div>
                <?php endif; ?>
                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" x2="9" y1="9" y2="15"/><line x1="9" x2="15" y1="9" y2="15"/></svg>
                        <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <!-- Payments Grid -->
                <?php if ($pendingResult->num_rows > 0): ?>
                    <div class="payments-grid">
                        <?php while($p = $pendingResult->fetch_assoc()): ?>
                            <div class="payment-card">
                                <div class="payment-card-header">
                                    <div class="student-info">
                                        <h3><?php echo htmlspecialchars($p['student_name']); ?></h3>
                                        <span class="email"><?php echo htmlspecialchars($p['student_email']); ?></span>
                                    </div>
                                    <div class="amount-section">
                                        <div class="amount-value"><?php echo formatCurrency($p['amount_paid']); ?></div>
                                        <div class="amount-date"><?php echo date('d M Y, h:i A', strtotime($p['payment_date'])); ?></div>
                                    </div>
                                </div>

                                <div class="payment-card-body">
                                    <div class="details-box">
                                        <div class="detail-row">
                                            <span class="detail-label">Fee Type</span>
                                            <span class="detail-value"><?php echo $p['fee_type']; ?> (<?php echo $p['academic_year']; ?>)</span>
                                        </div>
                                        <div class="detail-row">
                                            <span class="detail-label">Payment Mode</span>
                                            <span class="detail-value"><?php echo ucfirst($p['payment_mode']); ?></span>
                                        </div>
                                        <div class="utr-section">
                                            <span class="utr-label">Transaction ID / UTR</span>
                                            <span class="utr-badge"><?php echo htmlspecialchars($p['transaction_id']); ?></span>
                                        </div>
                                    </div>

                                    <form method="POST" class="form-section">
                                        <input type="hidden" name="payment_id" value="<?php echo $p['id']; ?>">
                                        
                                        <div class="form-group">
                                            <label class="form-label">Remarks / Verification Notes (Optional)</label>
                                            <input type="text" name="remarks" class="form-input" placeholder="e.g. Verified with bank statement, UTR matches">
                                        </div>

                                        <div class="action-buttons">
                                            <button type="submit" name="process_payment" value="1" onclick="this.form.action.value='approve'" class="btn btn-approve">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                                Approve Payment
                                            </button>
                                            <button type="submit" name="process_payment" value="1" onclick="this.form.action.value='reject'" class="btn btn-reject">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
                                                Reject
                                            </button>
                                            <input type="hidden" name="action" value="">
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        </div>
                        <h2 class="empty-title">All Caught Up!</h2>
                        <p class="empty-text">No pending payment verifications. All submissions have been processed.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
