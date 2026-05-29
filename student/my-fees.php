<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'student') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "My Fees & Payments";
$userId = $_SESSION['user_id'];

// Get Student ID
$studentData = $conn->query("SELECT id FROM students WHERE user_id = $userId")->fetch_assoc();
$studentId = $studentData['id'];

// Fetch Assigned Fees
$feesQuery = "SELECT sf.*, fs.fee_type, fs.academic_year 
              FROM student_fees sf 
              JOIN fee_structures fs ON sf.fee_structure_id = fs.id 
              WHERE sf.student_id = $studentId";
$feesResult = $conn->query($feesQuery);

// Fetch Payment History
$paymentsQuery = "SELECT p.*, fs.fee_type 
                  FROM payments p 
                  JOIN student_fees sf ON p.student_fee_id = sf.id 
                  JOIN fee_structures fs ON sf.fee_structure_id = fs.id 
                  WHERE sf.student_id = $studentId 
                  ORDER BY p.payment_date DESC";
$paymentsResult = $conn->query($paymentsQuery);

// Calculate Totals
$totals = $conn->query("SELECT SUM(total_amount) as total, SUM(paid_amount) as paid, SUM(balance_amount) as balance 
                        FROM student_fees WHERE student_id = $studentId")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | School ERP</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
    <style>
        /* Pastel Green & Glassmorphism Theme Overrides */
        :root {
            --primary: #22c55e;
            --primary-hover: #16a34a;
            --secondary: #84cc16;
            --accent: #facc15;
            --success: #22c55e;
            --warning: #eab308;
            --danger: #ef4444;
            --info: #0ea5e9;
            --bg-body: #f0fdf4;
            --bg-card: rgba(255, 255, 255, 0.45);
            --border-color: rgba(255, 255, 255, 0.5);


            --radius-sm: 8px;
            --radius: 16px;
            --radius-lg: 24px;
        }

        body {
            background: radial-gradient(circle at 5% 5%, rgba(220, 252, 231, 0.9) 0%, rgba(240, 253, 244, 0.95) 40%, rgba(236, 254, 255, 0.7) 70%, rgba(247, 254, 231, 0.85) 100%) !important;
            background-attachment: fixed !important;
            color: var(--text-main) !important;
        }

        /* Glassmorphism Overrides for All Primary Elements */
        .card,
        .dashboard-card,
        .stat-card {
            background: rgba(255, 255, 255, 0.45) !important;
            backdrop-filter: blur(20px) !important;
            -webkit-backdrop-filter: blur(20px) !important;
            border: 1px solid rgba(255, 255, 255, 0.55) !important;
            box-shadow: 0 10px 30px -10px rgba(120, 150, 120, 0.08), 
                        0 1px 1px 0 rgba(255, 255, 255, 0.3) inset !important;
            border-radius: 24px !important;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 40px -10px rgba(120, 150, 120, 0.12) !important;
        }

        .stat-info .label {
            font-size: 0.875rem;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .stat-info .value {
            font-size: 2rem;
            font-weight: 800;
            color: var(--text-main);
        }

        .stat-icon {
            width: 56px;
            height: 56px;
            border-radius: var(--radius);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .stat-icon.primary { background: rgba(34, 197, 94, 0.1); color: #15803d; }
        .stat-icon.secondary { background: rgba(132, 204, 22, 0.1); color: #4d7c0f; }
        .stat-icon.success { background: rgba(34, 197, 94, 0.1); color: #15803d; }
        .stat-icon.warning { background: rgba(250, 204, 21, 0.1); color: #a16207; }

        .card-title {
            font-weight: 800;
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <span class="label">Total Fees Payable</span>
                        <div class="value"><?php echo formatCurrency($totals['total'] ?? 0); ?></div>
                    </div>
                    <div class="stat-icon primary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <span class="label">Total Amount Paid</span>
                        <div class="value"><?php echo formatCurrency($totals['paid'] ?? 0); ?></div>
                    </div>
                    <div class="stat-icon success">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <span class="label">Outstanding Balance</span>
                        <div class="value" style="color: var(--danger);"><?php echo formatCurrency($totals['balance'] ?? 0); ?></div>
                    </div>
                    <div class="stat-icon warning">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/></svg>
                    </div>
                </div>
            </div>

            <?php 
            if (isset($_GET['payment']) && $_GET['payment'] === 'under_review'): 
                $ref = sanitizeInput($_GET['ref'] ?? '');
                $checkStatus = $conn->query("SELECT status, receipt_number FROM payments WHERE transaction_id = '$ref' OR payment_reference = '$ref'")->fetch_assoc();
                $currentStatus = $checkStatus['status'] ?? 'under_review';
                
                if ($currentStatus === 'success'): ?>
                    <div class="alert alert-success animate-up" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        <div>
                            <strong>Payment Verified!</strong> Your payment (Ref: <?php echo htmlspecialchars($ref); ?>) has been <strong>Approved</strong>. 
                            Receipt: <?php echo htmlspecialchars($checkStatus['receipt_number']); ?>
                        </div>
                    </div>
                <?php elseif ($currentStatus === 'failed'): ?>
                    <div class="alert alert-danger animate-up" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" x2="9" y1="9" y2="15"/><line x1="9" x2="15" y1="9" y2="15"/></svg>
                        <div>
                            <strong>Payment Rejected!</strong> Your payment (Ref: <?php echo htmlspecialchars($ref); ?>) was not approved. Please check with the Registrar.
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning animate-up" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" y2="12"/><line x1="12" y1="16" y2="16"/></svg>
                        <div>
                            <strong>Payment Submitted!</strong> Your transaction (Ref: <?php echo htmlspecialchars($ref); ?>) is now <strong>Under Review</strong>. 
                            Fees will be updated once verified by the Registrar.
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if (isset($_GET['payment']) && $_GET['payment'] === 'success'): ?>
                <div class="alert alert-success animate-up" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <div>
                        <strong>Payment Successful!</strong> Your payment has been processed. Receipt: <?php echo htmlspecialchars($_GET['receipt'] ?? ''); ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="grid grid-2">
                <div class="card animate-up">
                    <h2 class="card-title">Fee Summary</h2>
                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr style="text-align: left; border-bottom: 2px solid var(--border-color);">
                                    <th style="padding: 1rem;">Fee Type</th>
                                    <th style="padding: 1rem;">Total</th>
                                    <th style="padding: 1rem;">Balance</th>
                                    <th style="padding: 1rem;">Status</th>
                                    <th style="padding: 1rem;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($feesResult->num_rows > 0): ?>
                                    <?php while($f = $feesResult->fetch_assoc()): 
                                        // Check if there is any pending verification for this fee
                                        $checkPending = $conn->query("SELECT id FROM payments WHERE student_fee_id = {$f['id']} AND status = 'under_review'");
                                        $isUnderReview = ($checkPending->num_rows > 0);
                                    ?>
                                        <tr style="border-bottom: 1px solid var(--border-color);">
                                            <td style="padding: 1rem;">
                                                <div style="font-weight: 600;"><?php echo $f['fee_type']; ?></div>
                                                <div style="font-size: 0.75rem; color: var(--text-muted);">Year: <?php echo $f['academic_year']; ?></div>
                                            </td>
                                            <td style="padding: 1rem; font-weight: 600;"><?php echo formatCurrency($f['total_amount']); ?></td>
                                            <td style="padding: 1rem; font-weight: 600; color: var(--danger);"><?php echo formatCurrency($f['balance_amount']); ?></td>
                                            <td style="padding: 1rem;">
                                                <span class="status-pill <?php echo getPaymentStatusClass($isUnderReview ? 'under_review' : $f['status']); ?>">
                                                    <?php echo strtoupper($isUnderReview ? 'under_review' : $f['status']); ?>
                                                </span>
                                            </td>
                                            <td style="padding: 1rem;">
                                                <?php if ($isUnderReview): ?>
                                                    <span style="color: var(--warning); font-size: 0.75rem; font-weight: 600;">Verification Pending</span>
                                                <?php elseif ($f['status'] !== 'paid' && $f['balance_amount'] > 0): ?>
                                                    <a href="pay-now.php?fee_id=<?php echo $f['id']; ?>" class="btn btn-primary btn-sm" style="padding: 0.4rem 0.8rem; font-size: 0.75rem; white-space: nowrap;">
                                                        Pay Now
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-left: 0.25rem;"><path d="m9 18 6-6-6-6"/></svg>
                                                    </a>
                                                <?php else: ?>
                                                    <span style="color: var(--success); font-size: 0.75rem; font-weight: 600;">Completed</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="3" style="padding: 2rem; text-align: center; color: var(--text-muted);">No fees assigned yet.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card animate-up" style="animation-delay: 0.1s;">
                    <h2 class="card-title">Recent Payments</h2>
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <?php if ($paymentsResult->num_rows > 0): ?>
                            <?php while($p = $paymentsResult->fetch_assoc()): ?>
                                <div style="display: flex; justify-content: space-between; align-items: center; padding: 1rem; background: var(--bg-body); border-radius: var(--radius); border-left: 4px solid var(--success);">
                                    <div>
                                        <div style="font-weight: 700;"><?php echo formatCurrency($p['amount_paid']); ?></div>
                                        <div style="font-size: 0.75rem; color: var(--text-muted);"><?php echo $p['fee_type']; ?> | <?php echo date('d M Y', strtotime($p['payment_date'])); ?></div>
                                    </div>
                                    <a href="/sch_erp/fees/receipt.php?id=<?php echo $p['id']; ?>" class="btn btn-outline" style="padding: 0.4rem 0.8rem; font-size: 0.75rem; gap: 0.5rem;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                                        Receipt
                                    </a>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p style="text-align: center; color: var(--text-muted); padding: 2rem;">No payment history found.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
