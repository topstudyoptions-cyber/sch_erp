<?php
include '../config/database.php';
include '../includes/functions.php';
include '../config/payment.php';

requireLogin();

if ($_SESSION['role'] !== 'student') {
    header("Location: /sch_erp/index.php");
    exit();
}

$feeId = (int)($_GET['fee_id'] ?? 0);
if (!$feeId) {
    header("Location: my-fees.php");
    exit();
}

$userId = $_SESSION['user_id'];

// Get fee details and verify ownership
$query = $conn->prepare("SELECT sf.*, fs.fee_type, s.id as student_id, u.name as student_name, u.email 
                        FROM student_fees sf 
                        JOIN fee_structures fs ON sf.fee_structure_id = fs.id 
                        JOIN students s ON sf.student_id = s.id 
                        JOIN users u ON s.user_id = u.id 
                        WHERE sf.id = ? AND s.user_id = ?");
$query->bind_param("ii", $feeId, $userId);
$query->execute();
$fee = $query->get_result()->fetch_assoc();

if (!$fee || $fee['balance_amount'] <= 0) {
    header("Location: my-fees.php");
    exit();
}

$page_title = "Pay Fee - " . $fee['fee_type'];

// Handle payment submission (Simulated initiation)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['initiate_payment'])) {
    $amount = (float)$_POST['amount'];
    if ($amount <= 0 || $amount > $fee['balance_amount']) {
        $error = "Invalid payment amount.";
    } else {
        // Generate Transaction ID
        $txnId = generateTransactionID();
        
        // Log initiation
        $logStmt = $conn->prepare("INSERT INTO payment_logs (transaction_id, student_id, amount, gateway, status) VALUES (?, ?, ?, ?, 'pending')");
        $gateway = PAYMENT_GATEWAY;
        $logStmt->bind_param("sids", $txnId, $fee['student_id'], $amount, $gateway);
        $logStmt->execute();
        
        // If simulation is on, redirect to a simulator page
        if (PAYMENT_SIMULATION) {
            header("Location: payment-simulator.php?txn=" . $txnId . "&amount=" . $amount . "&fee_id=" . $feeId);
            exit();
        } else {
            // Actual Razorpay integration would go here (rendering the rzp script)
            // For now, we use the simulator logic for this demo
            header("Location: payment-simulator.php?txn=" . $txnId . "&amount=" . $amount . "&fee_id=" . $feeId);
            exit();
        }
    }
}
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
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <div class="registrar-container" style="max-width: 600px; margin: 0 auto;">
                <a href="my-fees.php" class="btn btn-outline btn-sm" style="margin-bottom: 1rem;">← Back to Fees</a>
                
                <div class="card animate-up">
                    <h2 class="card-title">Payment Confirmation</h2>
                    <div style="margin-bottom: 1.5rem; padding: 1.25rem; background: var(--bg-body); border-radius: var(--radius);">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.75rem;">
                            <span style="color: var(--text-muted);">Fee Type:</span>
                            <span style="font-weight: 600;"><?php echo htmlspecialchars($fee['fee_type']); ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.75rem;">
                            <span style="color: var(--text-muted);">Student:</span>
                            <span style="font-weight: 600;"><?php echo htmlspecialchars($fee['student_name']); ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.75rem;">
                            <span style="color: var(--text-muted);">Outstanding Balance:</span>
                            <span style="font-weight: 600; color: var(--danger);"><?php echo formatCurrency($fee['balance_amount']); ?></span>
                        </div>
                    </div>

                    <form method="POST">
                        <div class="form-group" style="margin-bottom: 1.5rem;">
                            <label>Payment Amount (₹)</label>
                            <input type="number" name="amount" class="input-control" value="<?php echo $fee['balance_amount']; ?>" step="0.01" max="<?php echo $fee['balance_amount']; ?>" min="1" required>
                            <p style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.5rem;">* You can make a partial payment by editing the amount above.</p>
                        </div>

                        <?php if (isset($error)): ?>
                            <div style="color: var(--danger); font-size: 0.875rem; margin-bottom: 1rem;"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <button type="submit" name="initiate_payment" class="btn btn-primary" style="width: 100%; padding: 1rem;">
                            Proceed to Payment
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-left: 0.5rem;"><path d="m9 18 6-6-6-6"/></svg>
                        </button>
                    </form>
                </div>

                <div style="text-align: center; margin-top: 2rem;">
                    <img src="https://razorpay.com/assets/razorpay-glyph.svg" alt="Razorpay" style="height: 30px; opacity: 0.5;">
                    <p style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.5rem;">Secure Payment via Razorpay</p>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
