<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'registrar' && $_SESSION['role'] !== 'admin') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Transaction History";

// Filters
$status = sanitizeInput($_GET['status'] ?? '');
$mode = sanitizeInput($_GET['mode'] ?? '');
$date_from = sanitizeInput($_GET['date_from'] ?? '');
$date_to = sanitizeInput($_GET['date_to'] ?? '');

// Build Query
$where = ["1=1"];
$params = [];
$types = "";

if ($status) {
    $where[] = "p.status = ?";
    $params[] = $status;
    $types .= "s";
}
if ($mode) {
    $where[] = "p.payment_mode = ?";
    $params[] = $mode;
    $types .= "s";
}
if ($date_from) {
    $where[] = "DATE(p.payment_date) >= ?";
    $params[] = $date_from;
    $types .= "s";
}
if ($date_to) {
    $where[] = "DATE(p.payment_date) <= ?";
    $params[] = $date_to;
    $types .= "s";
}

$where_clause = implode(" AND ", $where);

$query = "SELECT p.*, u.name as student_name, s.gr_number, fs.fee_type, recorder.name as recorder_name
          FROM payments p
          JOIN student_fees sf ON p.student_fee_id = sf.id
          JOIN students s ON sf.student_id = s.id
          JOIN users u ON s.user_id = u.id
          JOIN fee_structures fs ON sf.fee_structure_id = fs.id
          LEFT JOIN users recorder ON p.recorded_by = recorder.id
          WHERE $where_clause
          ORDER BY p.payment_date DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$transactions = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | School ERP</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
    <style>
        /* Container */
        .registrar-container {
            padding: 1.5rem;
            max-width: 1400px;
            margin: 0 auto;
        }

        /* Page Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
        }

        .page-title {
            font-size: clamp(1.25rem, 4vw, 1.75rem);
            font-weight: 800;
            color: var(--text-main);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .page-title svg {
            color: var(--primary);
        }

        /* Filter Section */
        .filter-section {
            background: var(--bg-card);
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            margin-bottom: 2rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            align-items: flex-end;
        }

        .form-group {
            margin-bottom: 0;
        }

        .form-group label {
            display: block;
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .input-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            font-family: inherit;
            font-size: 0.9375rem;
            background: var(--bg-body);
            transition: all 0.2s ease;
        }

        .input-control:hover {
            border-color: #cbd5e1;
        }

        .input-control:focus {
            outline: none;
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        select.input-control {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            padding-right: 2.5rem;
        }

        .filter-actions {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .filter-actions .btn {
            flex: 1;
            white-space: nowrap;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .btn-filter {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
        }

        .btn-filter:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(99, 102, 241, 0.4);
        }

        .btn-reset {
            background: white;
            border: 1px solid var(--border-color);
            color: var(--text-muted);
        }

        .btn-reset:hover {
            background: #f1f5f9;
            color: var(--text-main);
            border-color: var(--text-muted);
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: var(--radius);
            font-weight: 600;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            box-shadow: 0 4px 14px 0 rgba(99, 102, 241, 0.39);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px 0 rgba(99, 102, 241, 0.23);
        }

        .btn-outline {
            background: transparent;
            border: 1px solid var(--border-color);
            color: var(--text-main);
        }

        .btn-outline:hover {
            background: var(--bg-body);
            border-color: var(--primary);
            color: var(--primary);
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }

        /* Card & Table */
        .card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
        }

        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: linear-gradient(180deg, var(--bg-body) 0%, #f1f5f9 100%);
            padding: 1rem 1.25rem;
            text-align: left;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            border-bottom: 2px solid var(--border-color);
            white-space: nowrap;
        }

        td {
            padding: 1.25rem;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        tbody tr {
            transition: background-color 0.2s;
        }

        tbody tr:hover {
            background-color: rgba(99, 102, 241, 0.03);
        }

        /* Transaction Data Styling */
        .date-primary {
            font-weight: 600;
            color: var(--text-main);
        }

        .date-secondary {
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        .student-name {
            font-weight: 600;
            color: var(--text-main);
        }

        .student-meta {
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        .amount {
            font-weight: 700;
            color: var(--text-main);
            font-family: 'Courier New', monospace;
            font-size: 1rem;
        }

        .payment-mode {
            font-size: 0.875rem;
            color: var(--text-main);
        }

        .transaction-id {
            font-size: 0.7rem;
            color: var(--text-muted);
        }

        /* Status Badges */
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            text-transform: capitalize;
        }

        .status-badge::before {
            content: '';
            width: 6px;
            height: 6px;
            border-radius: 50%;
        }

        .status-success {
            background: linear-gradient(135deg, #dcfce7, #bbf7d0);
            color: #166534;
        }

        .status-success::before {
            background: #22c55e;
        }

        .status-failed {
            background: linear-gradient(135deg, #fef2f2, #fecaca);
            color: #991b1b;
        }

        .status-failed::before {
            background: #ef4444;
        }

        .status-pending {
            background: linear-gradient(135deg, #fef9c3, #fde047);
            color: #854d0e;
        }

        .status-pending::before {
            background: #eab308;
        }

        /* Receipt Button */
        .btn-receipt {
            padding: 0.375rem 0.75rem;
            font-size: 0.75rem;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--text-muted);
        }

        .empty-state svg {
            width: 64px;
            height: 64px;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        /* ==================== RESPONSIVE DESIGN ==================== */

        /* Tablet (768px - 1024px) */
        @media (max-width: 1024px) {
            .registrar-container {
                padding: 1rem;
            }

            .filter-section {
                padding: 1.25rem;
                gap: 1rem;
            }

            th, td {
                padding: 1rem;
            }
        }

        /* Mobile (< 768px) */
        @media (max-width: 768px) {
            .registrar-container {
                padding: 0.75rem;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .filter-section {
                grid-template-columns: 1fr;
                padding: 1rem;
            }

            .input-control {
                font-size: 16px; /* Prevent zoom on iOS */
            }

            .filter-actions {
                flex-direction: column;
            }

            .filter-actions .btn {
                width: 100%;
            }

            /* Mobile Table - Card View */
            .table-responsive {
                background: transparent;
            }

            thead {
                display: none;
            }

            tbody tr {
                display: block;
                background: var(--bg-card);
                border-radius: var(--radius-lg);
                margin-bottom: 1rem;
                padding: 1rem;
                box-shadow: var(--shadow-sm);
                border: 1px solid var(--border-color);
            }

            td {
                display: flex;
                padding: 0.75rem 0;
                border-bottom: 1px solid var(--border-color);
                align-items: center;
                justify-content: space-between;
            }

            td:last-child {
                border-bottom: none;
            }

            td::before {
                content: attr(data-label);
                font-weight: 600;
                color: var(--text-muted);
                font-size: 0.75rem;
                text-transform: uppercase;
                letter-spacing: 0.05em;
            }

            /* Hide transaction ID row on mobile (already shown in payment mode) */
            td[data-label="Transaction ID"] {
                display: none;
            }
        }

        /* Small Mobile (< 480px) */
        @media (max-width: 480px) {
            .page-title {
                font-size: 1.125rem;
            }

            .status-badge {
                padding: 0.375rem 0.75rem;
            }

            .amount {
                font-size: 0.9375rem;
            }
        }

        /* Print Styles */
        @media print {
            .filter-section,
            .btn {
                display: none !important;
            }

            .card {
                box-shadow: none;
                border: 1px solid #ccc;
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
                <div class="page-header">
                    <h1 class="page-title">
                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                        Transaction Monitoring
                    </h1>
                </div>

                <form class="filter-section">
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="input-control">
                            <option value="">All Status</option>
                            <option value="success" <?php echo $status == 'success' ? 'selected' : ''; ?>>Success</option>
                            <option value="failed" <?php echo $status == 'failed' ? 'selected' : ''; ?>>Failed</option>
                            <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Payment Mode</label>
                        <select name="mode" class="input-control">
                            <option value="">All Modes</option>
                            <option value="Cash" <?php echo $mode == 'Cash' ? 'selected' : ''; ?>>Cash</option>
                            <option value="UPI" <?php echo $mode == 'UPI' ? 'selected' : ''; ?>>UPI</option>
                            <option value="Card" <?php echo $mode == 'Card' ? 'selected' : ''; ?>>Card</option>
                            <option value="Bank Transfer" <?php echo $mode == 'Bank Transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>From Date</label>
                        <input type="date" name="date_from" class="input-control" value="<?php echo $date_from; ?>">
                    </div>
                    <div class="form-group">
                        <label>To Date</label>
                        <input type="date" name="date_to" class="input-control" value="<?php echo $date_to; ?>">
                    </div>
                    <div class="form-group">
                        <label style="visibility: hidden;">Actions</label>
                        <div class="filter-actions">
                            <button type="submit" class="btn btn-filter">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                                Filter
                            </button>
                            <a href="transaction-history.php" class="btn btn-reset">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 4v6h-6"></path><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path></svg>
                                Reset
                            </a>
                        </div>
                    </div>
                </form>

                <div class="card">
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Date & Time</th>
                                    <th>Student</th>
                                    <th>Fee Type</th>
                                    <th>Amount</th>
                                    <th>Method</th>
                                    <th>Status</th>
                                    <th>Receipt</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($transactions->num_rows > 0): ?>
                                    <?php while($row = $transactions->fetch_assoc()): ?>
                                        <tr>
                                            <td data-label="Date & Time">
                                                <div class="date-primary"><?php echo date('d M, Y', strtotime($row['payment_date'])); ?></div>
                                                <div class="date-secondary"><?php echo date('h:i A', strtotime($row['payment_date'])); ?></div>
                                            </td>
                                            <td data-label="Student">
                                                <div class="student-name"><?php echo htmlspecialchars($row['student_name']); ?></div>
                                                <div class="student-meta">GR: <?php echo $row['gr_number']; ?></div>
                                            </td>
                                            <td data-label="Fee Type"><?php echo $row['fee_type']; ?></td>
                                            <td data-label="Amount">
                                                <span class="amount"><?php echo formatCurrency($row['amount_paid']); ?></span>
                                            </td>
                                            <td data-label="Method">
                                                <div class="payment-mode"><?php echo $row['payment_mode']; ?></div>
                                                <div class="transaction-id"><?php echo $row['transaction_id'] ?: 'N/A'; ?></div>
                                            </td>
                                            <td data-label="Transaction ID" style="display: none;">
                                                <?php echo $row['transaction_id'] ?: 'N/A'; ?>
                                            </td>
                                            <td data-label="Status">
                                                <span class="status-badge status-<?php echo $row['status']; ?>">
                                                    <?php echo $row['status']; ?>
                                                </span>
                                            </td>
                                            <td data-label="Receipt">
                                                <?php if ($row['status'] === 'success'): ?>
                                                    <a href="../fees/receipt.php?receipt=<?php echo $row['receipt_number']; ?>" target="_blank" class="btn btn-outline btn-sm btn-receipt">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 0.25rem;"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/></svg>
                                                        View
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7">
                                            <div class="empty-state">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                                                <p>No transactions found matching your filters.</p>
                                            </div>
                                        </td>
                                    </tr>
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
