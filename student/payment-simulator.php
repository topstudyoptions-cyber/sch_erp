<?php
include '../config/database.php';
include '../includes/functions.php';
include '../config/payment.php';

requireLogin();

$txnId = sanitizeInput($_GET['txn'] ?? '');
$amount = (float)($_GET['amount'] ?? 0);
$feeId = (int)($_GET['fee_id'] ?? 0);

if (!$txnId || !$amount || !$feeId) {
    header("Location: my-fees.php");
    exit();
}

$page_title = "UPI Payment Submission";

// Handle Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_payment'])) {
    $utr = sanitizeInput($_POST['transaction_id']);
    
    if (empty($utr)) {
        $error = "Transaction ID (UTR) is required.";
    } else {
        $conn->begin_transaction();
        try {
            // 1. Verify log exists and is pending
            $checkLog = $conn->prepare("SELECT id FROM payment_logs WHERE transaction_id = ? AND status = 'pending'");
            $checkLog->bind_param("s", $txnId);
            $checkLog->execute();
            if ($checkLog->get_result()->num_rows === 0) throw new Exception("Invalid or already processed transaction.");

            // 2. Check for duplicate UTR
            $checkUTR = $conn->prepare("SELECT id FROM payments WHERE transaction_id = ?");
            $checkUTR->bind_param("s", $utr);
            $checkUTR->execute();
            if ($checkUTR->get_result()->num_rows > 0) throw new Exception("This Transaction ID has already been submitted.");

            // 3. Create Payment Record (Under Review)
            // Note: student_fees is NOT updated yet. This happens on Registrar approval.
            $paymentMode = $_POST['method'] ?? 'UPI';
            $recordedBy = $_SESSION['user_id'];
            $status = 'under_review';
            $paymentRef = $txnId; // Use the generated txnId as internal reference
            
            $payStmt = $conn->prepare("INSERT INTO payments (student_fee_id, amount_paid, payment_mode, transaction_id, payment_reference, status, recorded_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $payStmt->bind_param("idssssi", $feeId, $amount, $paymentMode, $utr, $paymentRef, $status, $recordedBy);
            if (!$payStmt->execute()) throw new Exception("Failed to submit payment details.");

            // 4. Update Log status to under_review
            $updateLog = $conn->prepare("UPDATE payment_logs SET status = 'under_review' WHERE transaction_id = ?");
            $updateLog->bind_param("s", $txnId);
            $updateLog->execute();

            $conn->commit();
            
            // Notify Student via Email
            $studentEmail = $_SESSION['email'] ?? 'student@example.com';
            sendEmail($studentEmail, "Fee Payment Submitted for Review", "Dear {$_SESSION['name']},\n\nYour payment of " . formatCurrency($amount) . " with Transaction ID $utr has been successfully submitted for review. You will be notified once the Registrar verifies the transaction.\n\nRegards,\nSchool Accounts Team");

            // Redirect with message
            header("Location: my-fees.php?payment=under_review&ref=" . $utr);
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            $error = $e->getMessage();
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
        
        /* Simulator Specific Styles */
        .simulator-card {
            background: white;
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            max-width: 480px;
            margin: 2rem auto;
            border: 1px solid var(--border-color);
        }

        .gateway-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 2.5rem 2rem;
            text-align: center;
            position: relative;
        }

        .gateway-header::after {
            content: '';
            position: absolute;
            bottom: -20px;
            left: 0;
            right: 0;
            height: 40px;
            background: white;
            border-radius: 50% 50% 0 0;
        }

        .amount-display {
            font-size: 2.5rem;
            font-weight: 800;
            margin: 0.5rem 0;
        }

        .txn-id {
            font-size: 0.8125rem;
            opacity: 0.9;
            background: rgba(255,255,255,0.1);
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            display: inline-block;
        }

        .gateway-body {
            padding: 2.5rem 2rem;
        }

        .payment-methods h4 {
            font-size: 1.125rem;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .payment-options {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .payment-option {
            display: flex;
            align-items: center;
            gap: 1.25rem;
            padding: 1.25rem;
            border: 2px solid var(--border-color);
            border-radius: var(--radius-lg);
            cursor: pointer;
            transition: all 0.25s ease;
            position: relative;
        }

        .payment-option:hover {
            border-color: var(--primary);
            background: rgba(99, 102, 241, 0.02);
        }

        .payment-option.selected {
            border-color: var(--primary);
            background: rgba(99, 102, 241, 0.05);
        }

        .payment-radio {
            width: 22px;
            height: 22px;
            border: 2px solid var(--border-color);
            border-radius: 50%;
            position: relative;
            flex-shrink: 0;
        }

        .payment-option.selected .payment-radio {
            border-color: var(--primary);
        }

        .payment-option.selected .payment-radio::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 10px;
            height: 10px;
            background: var(--primary);
            border-radius: 50%;
        }

        .payment-option input[type="radio"] {
            display: none;
        }

        .payment-option i {
            font-size: 1.5rem;
            color: var(--text-muted);
            width: 30px;
            text-align: center;
        }

        .payment-option.selected i {
            color: var(--primary);
        }

        .payment-info strong {
            display: block;
            font-size: 1rem;
            color: var(--text-main);
        }

        .payment-info p {
            font-size: 0.8125rem;
            color: var(--text-muted);
            margin-top: 0.125rem;
        }

        .payment-details-block {
            display: none;
            padding: 1.5rem;
            background: #f8fafc;
            border-radius: var(--radius);
            border: 1px solid var(--border-color);
            margin-top: -0.5rem;
            margin-bottom: 1rem;
            animation: slideDown 0.3s ease;
        }

        .payment-details-block.active {
            display: block;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-group label {
            display: block;
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            font-family: inherit;
            transition: all 0.2s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .btn-pay {
            width: 100%;
            padding: 1.25rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            border-radius: var(--radius-lg);
            font-size: 1.125rem;
            font-weight: 700;
            cursor: pointer;
            margin-top: 1.5rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
        }

        .btn-pay:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(99, 102, 241, 0.4);
        }

        .btn-pay:active {
            transform: translateY(0);
        }

        .secure-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
            color: var(--text-muted);
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .cancel-link {
            display: block;
            text-align: center;
            margin-top: 1.5rem;
            color: var(--danger);
            font-size: 0.875rem;
            text-decoration: none;
            font-weight: 600;
        }

        .cancel-link:hover {
            text-decoration: underline;
        }

        .alert-error {
            background: #fee2e2;
            color: #b91c1c;
            padding: 1rem;
            border-radius: var(--radius);
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            border: 1px solid #fecaca;
        }
    </style>
</head>
<body style="background: #f1f5f9; min-height: 100vh; padding: 2rem 1rem;">
    <div class="gateway-container">
        <div class="gateway-header">
            <div class="txn-id">REF: <?php echo $txnId; ?></div>
            <div class="amount-display"><?php echo formatCurrency($amount); ?></div>
            <p style="opacity: 0.9; font-size: 0.875rem;">Total Payable Amount</p>
        </div>

        <div class="gateway-body">
            <?php if (isset($error)): ?>
                <div class="alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form id="paymentForm" method="POST">
                <input type="hidden" name="payment_status" value="under_review">
                <input type="hidden" id="selectedMethod" name="method" value="UPI">

                <div class="payment-methods">
                    <h4><i class="fas fa-wallet"></i> Step 1: Scan & Pay</h4>
                    <div class="payment-options">

                        <!-- UPI Option -->
                        <label class="payment-option selected" data-target="upi-details">
                            <input type="radio" name="payment_method" value="UPI" checked>
                            <span class="payment-radio"></span>
                            <i class="fas fa-qrcode"></i>
                            <div class="payment-info">
                                <strong>UPI Payment (QR Code)</strong>
                                <p>Scan with GPay, PhonePe, or Paytm</p>
                            </div>
                        </label>

                        <!-- UPI Details Block -->
                        <div id="upi-details" class="payment-details-block active" style="text-align: center;">
                            <p style="font-size: 14px; color: #1e293b; margin-bottom: 15px; font-weight: 600;">Scan to Pay <span id="qrAmount">₹<?php echo number_format($amount, 2); ?></span></p>
                            <img id="upiQrCode"
                                src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=upi://pay?pa=katheriaromit@oksbi&pn=Romit&am=<?php echo $amount; ?>&cu=INR"
                                alt="UPI QR Code"
                                style="border-radius: 10px; border: 4px solid #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.1); margin-bottom: 15px; width: 150px; height: 150px;">
                            <p style="font-size: 0.75rem; color: var(--text-muted); margin-bottom: 1.5rem;">The amount is prefilled and locked for this transaction.</p>
                        </div>

                        <!-- Card/Other Option -->
                        <label class="payment-option" data-target="other-details">
                            <input type="radio" name="payment_method" value="Bank Transfer">
                            <span class="payment-radio"></span>
                            <i class="fas fa-university"></i>
                            <div class="payment-info">
                                <strong>Net Banking / NEFT</strong>
                                <p>Transfer directly to school account</p>
                            </div>
                        </label>

                        <div id="other-details" class="payment-details-block">
                            <div style="font-size: 0.8125rem; line-height: 1.6; color: var(--text-main);">
                                <p><strong>Bank:</strong> HDFC Bank</p>
                                <p><strong>A/C Name:</strong> SARV International School</p>
                                <p><strong>A/C No:</strong> 50100012345678</p>
                                <p><strong>IFSC:</strong> HDFC0001234</p>
                            </div>
                        </div>
                    </div>

                    <h4 style="margin-top: 2rem;"><i class="fas fa-id-card"></i> Step 2: Submit Proof</h4>
                    <div class="form-group">
                        <label>Transaction ID / UTR Number *</label>
                        <input type="text" name="transaction_id" class="form-control" placeholder="12-digit UTR Number" required>
                        <p style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">Mandatory for manual verification.</p>
                    </div>
                </div>

                <button type="submit" name="submit_payment" class="btn-pay">
                    <span>Submit for Verification</span>
                    <i class="fas fa-paper-plane"></i>
                </button>

                <a href="my-fees.php" class="cancel-link">Cancel and Return</a>
            </form>

            <div class="secure-badge">
                <i class="fas fa-shield-alt"></i>
                <span>Secure Manual Verification Workflow</span>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const options = document.querySelectorAll('.payment-option');
            const blocks = document.querySelectorAll('.payment-details-block');
            const selectedMethodInput = document.getElementById('selectedMethod');

            options.forEach(option => {
                option.addEventListener('click', function() {
                    options.forEach(opt => opt.classList.remove('selected'));
                    this.classList.add('selected');
                    
                    blocks.forEach(block => block.classList.remove('active'));
                    const target = this.getAttribute('data-target');
                    document.getElementById(target).classList.add('active');

                    const val = this.querySelector('input').value;
                    selectedMethodInput.value = val;
                });
            });
        });
    </script>
</body>
</html>
