<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

$payment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$receipt_no = isset($_GET['receipt']) ? sanitizeInput($_GET['receipt']) : '';

if (!$payment_id && !$receipt_no) {
    die("Invalid Receipt");
}

// Build WHERE clause
$where = $payment_id ? "p.id = $payment_id" : "p.receipt_number = '$receipt_no'";

// Fetch Payment Details with all relations
$query = "SELECT p.*, sf.total_amount, sf.paid_amount as total_paid, sf.balance_amount, 
          s.gr_number, u.name as student_name, fs.fee_type, fs.class_level, 
          recorder.name as recorded_by_name
          FROM payments p
          JOIN student_fees sf ON p.student_fee_id = sf.id
          JOIN students s ON sf.student_id = s.id
          JOIN users u ON s.user_id = u.id
          JOIN fee_structures fs ON sf.fee_structure_id = fs.id
          JOIN users recorder ON p.recorded_by = recorder.id
          WHERE $where";

$result = $conn->query($query);
if ($result->num_rows == 0) {
    die("Receipt not found");
}

$p = $result->fetch_assoc();

if ($p['status'] !== 'success' && $p['status'] !== 'paid') {
    die("Receipt is only available for successful payments. Current status: " . $p['status']);
}

// Role Check: Only Admin, Registrar, or the Student themselves can view the receipt
if ($_SESSION['role'] === 'student') {
    // Check if this receipt belongs to the logged-in student
    $checkStudent = $conn->query("SELECT user_id FROM students WHERE gr_number = '{$p['gr_number']}'")->fetch_assoc();
    if ($checkStudent['user_id'] != $_SESSION['user_id']) {
        die("Unauthorized access");
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fee Receipt - <?php echo $p['receipt_number']; ?></title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
    <script>(function(){var stored=localStorage.getItem('erp_theme'); if(stored==='dark'){document.body.classList.add('dark-mode');} else {document.body.classList.remove('dark-mode');}})();</script>
    <script defer src="/sch_erp/assets/js/theme.js"></script>
    <style>
        body { background: var(--bg-body); color: var(--text-main); padding: 2rem; }
        .receipt-container {
            max-width: 800px;
            margin: 0 auto;
            border: 2px solid var(--border-color);
            padding: 3rem;
            border-radius: var(--radius-lg);
        }
        .receipt-header {
            text-align: center;
            border-bottom: 2px solid var(--primary);
            padding-bottom: 1.5rem;
            margin-bottom: 2rem;
        }
        .receipt-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 3rem;
        }
        .receipt-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 3rem;
        }
        .receipt-table th, .receipt-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
            text-align: left;
        }
        .receipt-footer {
            display: flex;
            justify-content: space-between;
            margin-top: 5rem;
            border-top: 1px dashed var(--text-muted);
            padding-top: 1rem;
        }
        @media print {
            .no-print { display: none; }
            body { padding: 0; }
            .receipt-container { border: none; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="max-width: 800px; margin: 0 auto 1rem; display: flex; justify-content: space-between;">
        <button onclick="window.print()" class="btn btn-primary">Print Receipt</button>
    </div>

    <div class="receipt-container">
        <div class="receipt-header">
            <h1 style="color: var(--primary); margin-bottom: 0.5rem;">ABC INTERNATIONAL SCHOOL</h1>
            <p style="color: var(--text-muted);">123, KIM</p>
            <h2 style="margin-top: 1.5rem; letter-spacing: 2px; text-transform: uppercase; font-size: 1rem;">Official Fee Receipt</h2>
        </div>

        <div class="receipt-details">
            <div>
                <p style="color: var(--text-muted); font-size: 0.875rem;">Receipt Number</p>
                <p style="font-weight: 700;"><?php echo $p['receipt_number']; ?></p>
                <p style="color: var(--text-muted); font-size: 0.875rem; margin-top: 1rem;">Payment Date</p>
                <p style="font-weight: 600;"><?php echo date('d M Y, H:i', strtotime($p['payment_date'])); ?></p>
            </div>
            <div style="text-align: right;">
                <p style="color: var(--text-muted); font-size: 0.875rem;">Student Details</p>
                <p style="font-weight: 700;"><?php echo $p['student_name']; ?></p>
                <p>GR No: <?php echo $p['gr_number']; ?></p>
                <p><?php echo $p['class_level']; ?></p>
            </div>
        </div>

        <table class="receipt-table">
            <thead>
                <tr>
                    <th>Description</th>
                    <th style="text-align: right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div style="font-weight: 600;"><?php echo $p['fee_type']; ?></div>
                        <div style="font-size: 0.75rem; color: var(--text-muted);">Payment Mode: <?php echo $p['payment_mode']; ?></div>
                    </td>
                    <td style="text-align: right; font-weight: 700;"><?php echo formatCurrency($p['amount_paid']); ?></td>
                </tr>
            </tbody>
            <tfoot>
                <tr>
                    <td style="text-align: right; padding-top: 2rem;">Total Paid:</td>
                    <td style="text-align: right; padding-top: 2rem; font-size: 1.25rem; color: var(--primary); font-weight: 800;"><?php echo formatCurrency($p['amount_paid']); ?></td>
                </tr>
                <tr>
                    <td style="text-align: right; color: var(--danger);">Remaining Balance:</td>
                    <td style="text-align: right; color: var(--danger); font-weight: 600;"><?php echo formatCurrency($p['balance_amount']); ?></td>
                </tr>
            </tfoot>
        </table>

        <div class="receipt-footer">
            <div>
                <p style="font-size: 0.75rem; color: var(--text-muted);">Recorded By</p>
                <p style="font-weight: 600;"><?php echo $p['recorded_by_name']; ?></p>
            </div>
            <div style="text-align: right;">
                <p style="font-size: 0.75rem; color: var(--text-muted);">Principal / Authorized Signatory</p>
                <div style="height: 40px;"></div>
                <p style="border-top: 1px solid black; display: inline-block; padding-top: 0.25rem; width: 150px;">Seal & Signature</p>
            </div>
        </div>
        
        <p style="text-align: center; margin-top: 4rem; font-size: 0.75rem; color: var(--text-muted);">This is a computer-generated receipt and does not require a physical signature for digital validation.</p>
    </div>
</body>
</html>
