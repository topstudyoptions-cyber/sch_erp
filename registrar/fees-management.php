<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if (!hasAccess('registrar')) {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Fees Management";
$success = '';
$error = '';

// Handle Payment Recording
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['record_payment'])) {
    $student_fee_id = (int) $_POST['student_fee_id'];
    $amount_paid = (float) $_POST['amount_paid'];
    $payment_mode = sanitizeInput($_POST['payment_mode']);
    $recorded_by = $_SESSION['user_id'];
    $receipt_number = 'REC-' . time() . rand(10, 99);

    $conn->begin_transaction();
    try {
        // Update student_fees
        $updateStmt = $conn->prepare("UPDATE student_fees SET paid_amount = paid_amount + ?, balance_amount = balance_amount - ? WHERE id = ?");
        $updateStmt->bind_param("ddi", $amount_paid, $amount_paid, $student_fee_id);
        if (!$updateStmt->execute())
            throw new Exception("Update failed");

        // Update Status
        $checkStmt = $conn->query("SELECT total_amount, paid_amount FROM student_fees WHERE id = $student_fee_id");
        $feeData = $checkStmt->fetch_assoc();
        $newStatus = ($feeData['paid_amount'] >= $feeData['total_amount']) ? 'paid' : (($feeData['paid_amount'] > 0) ? 'partial' : 'pending');

        $conn->query("UPDATE student_fees SET status = '$newStatus' WHERE id = $student_fee_id");

        // Insert Payment Record
        $payStmt = $conn->prepare("INSERT INTO payments (student_fee_id, amount_paid, payment_mode, recorded_by, receipt_number) VALUES (?, ?, ?, ?, ?)");
        $payStmt->bind_param("iddis", $student_fee_id, $amount_paid, $payment_mode, $recorded_by, $receipt_number);
        if (!$payStmt->execute())
            throw new Exception("Payment record failed");

        $conn->commit();
        $success = "Payment recorded successfully! Receipt: $receipt_number";
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error: " . $e->getMessage();
    }
}

// Fetch Fees with Student Details
$query = "SELECT sf.*, s.gr_number, u.name, fs.fee_type, fs.class_level 
          FROM student_fees sf 
          JOIN students s ON sf.student_id = s.id 
          JOIN users u ON s.user_id = u.id 
          JOIN fee_structures fs ON sf.fee_structure_id = fs.id 
          ORDER BY sf.assigned_at DESC";
$feesResult = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | School ERP</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
    <style>
        .registrar-container {
            padding: 1.2rem;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .page-title {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-main);
        }

        .card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow);
        }

        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        table {
            width: 100%;
            min-width: 750px;
            border-collapse: collapse;
            text-align: left;
        }

        th {
            padding: 1rem;
            color: var(--text-muted);
            font-weight: 600;
            border-bottom: 2px solid var(--border-color);
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            background: var(--bg-body);
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
            font-size: 0.875rem;
            vertical-align: middle;
        }

        tr:hover td {
            background: var(--bg-body);
        }

        tr:last-child td {
            border-bottom: none;
        }

        .student-info {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .student-name {
            font-weight: 600;
            color: var(--text-main);
        }

        .student-id {
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        .amount-total {
            font-weight: 600;
            color: var(--text-main);
        }

        .amount-paid {
            font-weight: 600;
            color: var(--success);
        }

        .amount-balance {
            font-weight: 600;
            color: var(--danger);
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            padding: 0.375rem 0.875rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-paid {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .status-partial {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .status-pending {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.625rem 1rem;
            border-radius: var(--radius);
            font-weight: 500;
            text-decoration: none;
            transition: var(--transition);
            border: none;
            cursor: pointer;
            font-size: 0.875rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(99, 102, 241, 0.3);
        }

        .btn-outline {
            background: transparent;
            color: var(--primary);
            border: 1px solid var(--primary);
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }

        .btn-sm {
            padding: 0.5rem 0.75rem;
            font-size: 0.75rem;
        }

        .alert {
            padding: 1rem 1.25rem;
            border-radius: var(--radius);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border-left: 4px solid var(--success);
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(4px);
            padding: 1rem;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: var(--bg-card);
            padding: 2rem;
            border-radius: var(--radius-lg);
            width: 100%;
            max-width: 450px;
            box-shadow: var(--shadow-lg);
        }

        .modal-title {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: var(--text-main);
        }

        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-main);
            font-size: 0.875rem;
        }

        .input-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            background: var(--bg-body);
            color: var(--text-main);
            font-size: 0.9375rem;
            transition: var(--transition);
        }

        .input-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .modal-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .modal-actions .btn {
            flex: 1;
        }

        /* Filters Bar */
        .filters-bar {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            padding: 1.25rem;
            background: var(--bg-body);
            border-radius: var(--radius);
            border: 1px solid var(--border-color);
        }

        .search-box {
            position: relative;
            flex: 1;
            min-width: 250px;
        }

        .search-box svg {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            pointer-events: none;
        }

        .search-box input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 2.75rem;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            background: var(--bg-card);
            color: var(--text-main);
            transition: var(--transition);
        }

        .search-box input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
            outline: none;
        }

        .filter-select {
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            background: var(--bg-card);
            color: var(--text-main);
            min-width: 150px;
            cursor: pointer;
        }

        .results-count {
            font-size: 0.875rem;
            color: var(--text-muted);
            margin-left: auto;
        }

        .hidden {
            display: none !important;
        }

        .no-results {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--text-muted);
            background: var(--bg-card);
            border-radius: var(--radius-lg);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .registrar-container {
                padding: 0.75rem;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.75rem;
            }

            .page-header .btn {
                width: 100%;
            }

            table {
                min-width: 600px;
            }

            .card {
                padding: 1.25rem;
            }

            .modal-content {
                padding: 1.5rem;
            }

            .filters-bar {
                padding: 1rem;
                gap: 0.75rem;
            }

            .search-box {
                min-width: 100%;
            }

            .filter-select {
                flex: 1;
                min-width: calc(50% - 0.375rem);
            }

            .results-count {
                width: 100%;
                margin-left: 0;
                order: 4;
            }
        }

        @media (max-width: 480px) {
            .modal-actions {
                flex-direction: column;
            }

            .filter-select {
                min-width: 100%;
            }
        }
    </style>
</head>

<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>

        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>

            <div class="registrar-container">
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                            <polyline points="22 4 12 14.01 9 11.01" />
                        </svg>
                        <?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <div class="card animate-up">
                    <div class="page-header">
                        <h2 class="page-title">
                            Student Fee Balances
                        </h2>
                        <a href="assign-fees.php" class="btn btn-primary">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="M12 5v14M5 12h14" />
                            </svg>
                            Assign Fees
                        </a>
                    </div>

                    <div class="filters-bar">
                        <div class="search-box">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <circle cx="11" cy="11" r="8" />
                                <path d="m21 21-4.3-4.3" />
                            </svg>
                            <input type="text" id="searchInput"
                                placeholder="Search by student name, GR number, or fee type...">
                        </div>
                        <select id="statusFilter" class="filter-select">
                            <option value="">All Status</option>
                            <option value="paid">Paid</option>
                            <option value="partial">Partial</option>
                            <option value="pending">Pending</option>
                        </select>
                        <select id="classFilter" class="filter-select">
                            <option value="">All Classes</option>
                            <?php
                            $classQuery = $conn->query("SELECT DISTINCT class_level FROM fee_structures ORDER BY class_level");
                            while ($class = $classQuery->fetch_assoc()):
                                ?>
                                <option value="<?php echo htmlspecialchars($class['class_level']); ?>">
                                    <?php echo htmlspecialchars($class['class_level']); ?></option>
                            <?php endwhile; ?>
                        </select>
                        <span id="resultsCount" class="results-count"></span>
                    </div>

                    <div class="table-responsive">
                        <table id="feesTable">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Fee Type</th>
                                    <th>Total</th>
                                    <th>Paid</th>
                                    <th>Balance</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $feesResult = $conn->query($query);
                                while ($row = $feesResult->fetch_assoc()):
                                    ?>
                                    <tr data-status="<?php echo $row['status']; ?>"
                                        data-class="<?php echo htmlspecialchars($row['class_level']); ?>"
                                        data-search="<?php echo strtolower($row['name'] . ' ' . $row['gr_number'] . ' ' . $row['fee_type']); ?>">
                                        <td>
                                            <div class="student-info">
                                                <span class="student-name"><?php echo $row['name']; ?></span>
                                                <span class="student-id"><?php echo $row['gr_number']; ?></span>
                                            </div>
                                        </td>
                                        <td><?php echo $row['fee_type']; ?> (<?php echo $row['class_level']; ?>)</td>
                                        <td class="amount-total"><?php echo formatCurrency($row['total_amount']); ?></td>
                                        <td class="amount-paid"><?php echo formatCurrency($row['paid_amount']); ?></td>
                                        <td class="amount-balance"><?php echo formatCurrency($row['balance_amount']); ?>
                                        </td>
                                        <td>
                                            <span class="status-pill status-<?php echo $row['status']; ?>">
                                                <?php echo strtoupper($row['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($row['status'] !== 'paid'): ?>
                                                <button
                                                    onclick="openPaymentModal(<?php echo $row['id']; ?>, '<?php echo $row['name']; ?>', <?php echo $row['balance_amount']; ?>)"
                                                    class="btn btn-outline btn-sm">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14"
                                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                                        stroke-linecap="round" stroke-linejoin="round">
                                                        <rect width="20" height="14" x="2" y="5" rx="2" />
                                                        <line x1="2" x2="22" y1="10" y2="10" />
                                                    </svg>
                                                    Pay
                                                </button>
                                            <?php else: ?>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                                                    viewBox="0 0 24 24" fill="none" stroke="var(--success)" stroke-width="2"
                                                    stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                                                    <polyline points="22 4 12 14.01 9 11.01" />
                                                </svg>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                        <div id="noResults" class="no-results" style="display: none;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round"
                                stroke-linejoin="round" style="margin-bottom: 1rem; opacity: 0.5;">
                                <circle cx="11" cy="11" r="8" />
                                <path d="m21 21-4.3-4.3" />
                            </svg>
                            <p>No matching records found</p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Payment Modal -->
    <div id="paymentModal" class="modal">
        <div class="modal-content">
            <h2 class="modal-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    style="color: var(--primary);">
                    <rect width="20" height="14" x="2" y="5" rx="2" />
                    <line x1="2" x2="22" y1="10" y2="10" />
                </svg>
                Record Payment
            </h2>
            <form method="POST">
                <input type="hidden" name="student_fee_id" id="modal_fee_id">
                <div class="form-group">
                    <label>Student Name</label>
                    <input type="text" id="modal_student_name" class="input-control" readonly>
                </div>
                <div class="form-group">
                    <label>Amount to Pay (Balance: <span id="modal_balance"
                            style="color: var(--danger); font-weight: 600;"></span>)</label>
                    <input type="number" name="amount_paid" id="modal_amount_paid" class="input-control" step="0.01"
                        required>
                </div>
                <div class="form-group">
                    <label>Payment Mode</label>
                    <select name="payment_mode" class="input-control" required>
                        <option value="Cash">Cash</option>
                        <option value="UPI">UPI</option>
                        <option value="Card">Card</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                    </select>
                </div>
                <div class="modal-actions">
                    <button type="submit" name="record_payment" class="btn btn-primary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 6 9 17l-5-5" />
                        </svg>
                        Record Payment
                    </button>
                    <button type="button" onclick="closePaymentModal()" class="btn btn-outline">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openPaymentModal(id, name, balance) {
            document.getElementById('modal_fee_id').value = id;
            document.getElementById('modal_student_name').value = name;
            document.getElementById('modal_balance').innerText = '₹' + balance;
            document.getElementById('modal_amount_paid').max = balance;
            document.getElementById('modal_amount_paid').value = balance;
            document.getElementById('paymentModal').classList.add('active');
        }
        function closePaymentModal() {
            document.getElementById('paymentModal').classList.remove('active');
        }

        // Live Search and Filter
        const searchInput = document.getElementById('searchInput');
        const statusFilter = document.getElementById('statusFilter');
        const classFilter = document.getElementById('classFilter');
        const table = document.getElementById('feesTable');
        const rows = table.querySelectorAll('tbody tr');
        const noResults = document.getElementById('noResults');
        const resultsCount = document.getElementById('resultsCount');

        function filterTable() {
            const searchTerm = searchInput.value.toLowerCase();
            const statusValue = statusFilter.value;
            const classValue = classFilter.value;
            let visibleCount = 0;

            rows.forEach(row => {
                const searchData = row.getAttribute('data-search');
                const status = row.getAttribute('data-status');
                const classLevel = row.getAttribute('data-class');

                const matchesSearch = !searchTerm || searchData.includes(searchTerm);
                const matchesStatus = !statusValue || status === statusValue;
                const matchesClass = !classValue || classLevel === classValue;

                if (matchesSearch && matchesStatus && matchesClass) {
                    row.classList.remove('hidden');
                    visibleCount++;
                } else {
                    row.classList.add('hidden');
                }
            });

            noResults.style.display = visibleCount === 0 ? 'block' : 'none';
            resultsCount.textContent = visibleCount + ' record(s) found';
        }

        searchInput.addEventListener('input', filterTable);
        statusFilter.addEventListener('change', filterTable);
        classFilter.addEventListener('change', filterTable);

        // Initialize count
        filterTable();
    </script>

</body>

</html>