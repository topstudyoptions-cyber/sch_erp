<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'admin') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Teacher Payroll Management";
$month = $_GET['month'] ?? date('m');
$year = $_GET['year'] ?? date('Y');

// Handle salary generation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_payroll'])) {
    // Basic logic to generate payroll for all active teachers for selected month
    $teachersResult = $conn->query("SELECT id, salary FROM teachers WHERE status = 'active'");
    $count = 0;
    while ($t = $teachersResult->fetch_assoc()) {
        $teacher_id = $t['id'];
        $basic = $t['salary'];
        $net = $basic; // Simple calculation for now
        
        $stmt = $conn->prepare("INSERT INTO teacher_payroll (teacher_id, month, year, basic_salary, net_salary, payment_status) 
                                VALUES (?, ?, ?, ?, ?, 'pending')
                                ON DUPLICATE KEY UPDATE basic_salary = VALUES(basic_salary), net_salary = VALUES(net_salary)");
        $stmt->bind_param("iiidd", $teacher_id, $month, $year, $basic, $net);
        if ($stmt->execute()) $count++;
        $stmt->close();
    }
    $message = "Payroll generated for $count teachers for " . date('F', mktime(0, 0, 0, $month, 1)) . " $year.";
    $messageType = "success";
}

// Handle payment status update
if (isset($_GET['pay']) && is_numeric($_GET['pay'])) {
    $payId = intval($_GET['pay']);
    $today = date('Y-m-d');
    $conn->query("UPDATE teacher_payroll SET payment_status = 'paid', payment_date = '$today', transaction_id = 'TXN" . time() . "' WHERE id = $payId");
    $message = "Salary marked as paid!";
    $messageType = "success";
}

// Fetch payroll data
$query = "SELECT p.*, u.name, t.teacher_id_card, d.name as department_name 
          FROM teacher_payroll p
          JOIN teachers t ON p.teacher_id = t.id
          JOIN users u ON t.user_id = u.id
          LEFT JOIN departments d ON t.department_id = d.id
          WHERE p.month = ? AND p.year = ?
          ORDER BY u.name";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $month, $year);
$stmt->execute();
$payrollList = $stmt->get_result();
$stmt->close();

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
        .payroll-container {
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

        /* Filter & Actions */
        .header-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .filter-form {
            display: flex;
            gap: 0.75rem;
        }

        .form-control {
            padding: 0.625rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            font-family: inherit;
            font-size: 0.875rem;
            background: white;
            transition: all 0.2s ease;
            min-width: 120px;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        select.form-control {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.75rem center;
            padding-right: 2.25rem;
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

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }

        /* Summary Cards */
        .summary-bar {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .summary-card {
            background: var(--bg-card);
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .summary-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .summary-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }

        .summary-card:hover::before {
            transform: scaleX(1);
        }

        .summary-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }

        .summary-icon.total {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary);
        }

        .summary-icon.paid {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
        }

        .summary-icon.pending {
            background: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
        }

        .summary-label {
            font-size: 0.75rem;
            color: var(--text-muted);
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.05em;
            margin-bottom: 0.5rem;
        }

        .summary-value {
            font-size: 1.75rem;
            font-weight: 800;
            color: var(--text-main);
            line-height: 1.2;
        }

        .summary-value.text-green {
            color: #10b981;
        }

        .summary-value.text-amber {
            color: #f59e0b;
        }

        /* Main Card & Table */
        .card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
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

        .data-table td {
            padding: 1.25rem;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        .data-table tbody tr {
            transition: background-color 0.2s;
        }

        .data-table tbody tr:hover {
            background-color: rgba(99, 102, 241, 0.03);
        }

        /* Teacher Info */
        .teacher-info .name {
            font-weight: 600;
            color: var(--text-main);
            font-size: 0.9375rem;
        }

        .teacher-info .meta {
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        /* Badges */
        .badge {
            padding: 0.5rem 1rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
        }

        .badge-active {
            background: linear-gradient(135deg, #dcfce7, #bbf7d0);
            color: #166534;
        }

        .badge-active::before {
            content: '';
            width: 6px;
            height: 6px;
            background: #22c55e;
            border-radius: 50%;
        }

        .badge-inactive {
            background: linear-gradient(135deg, #fef2f2, #fecaca);
            color: #991b1b;
        }

        .badge-inactive::before {
            content: '';
            width: 6px;
            height: 6px;
            background: #ef4444;
            border-radius: 50%;
        }

        /* Amount Styling */
        .amount {
            font-weight: 600;
            font-family: 'Courier New', monospace;
        }

        .amount-total {
            font-weight: 700;
            color: var(--text-main);
            font-size: 1rem;
        }

        /* Alerts */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: var(--radius);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-success {
            background: linear-gradient(135deg, #dcfce7, #bbf7d0);
            color: #166534;
            border: 1px solid #86efac;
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
            .payroll-container {
                padding: 1rem;
            }

            .summary-bar {
                gap: 1rem;
            }

            .summary-card {
                padding: 1.25rem;
            }

            .summary-value {
                font-size: 1.5rem;
            }

            .data-table th,
            .data-table td {
                padding: 1rem;
            }
        }

        /* Mobile (< 768px) */
        @media (max-width: 768px) {
            .payroll-container {
                padding: 0.75rem;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .header-actions {
                width: 100%;
                flex-direction: column;
                align-items: stretch;
            }

            .filter-form {
                width: 100%;
                justify-content: space-between;
            }

            .form-control {
                font-size: 16px; /* Prevent zoom on iOS */
                flex: 1;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }

            /* Summary Cards - Horizontal Scroll */
            .summary-bar {
                display: flex;
                overflow-x: auto;
                gap: 0.75rem;
                padding-bottom: 0.5rem;
                scrollbar-width: none;
                -ms-overflow-style: none;
            }

            .summary-bar::-webkit-scrollbar {
                display: none;
            }

            .summary-card {
                min-width: 200px;
                flex-shrink: 0;
                padding: 1rem;
            }

            .summary-icon {
                width: 40px;
                height: 40px;
                font-size: 1.25rem;
            }

            .summary-value {
                font-size: 1.25rem;
            }

            /* Mobile Table - Card View */
            .data-table thead {
                display: none;
            }

            .data-table tbody tr {
                display: block;
                background: var(--bg-card);
                border-radius: var(--radius-lg);
                margin-bottom: 1rem;
                padding: 1rem;
                box-shadow: var(--shadow-sm);
                border: 1px solid var(--border-color);
            }

            .data-table td {
                display: flex;
                padding: 0.75rem 0;
                border-bottom: 1px solid var(--border-color);
                align-items: center;
                justify-content: space-between;
            }

            .data-table td:last-child {
                border-bottom: none;
            }

            .data-table td::before {
                content: attr(data-label);
                font-weight: 600;
                color: var(--text-muted);
                font-size: 0.75rem;
                text-transform: uppercase;
                letter-spacing: 0.05em;
            }
        }

        /* Small Mobile (< 480px) */
        @media (max-width: 480px) {
            .page-title {
                font-size: 1.125rem;
            }

            .summary-card {
                min-width: 160px;
            }

            .filter-form {
                flex-direction: row;
            }

            .form-control {
                min-width: auto;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <div class="payroll-container">
                <div class="page-header">
                    <h1 class="page-title">Teacher Payroll</h1>
                    <div class="header-actions">
                        <form action="" method="GET" class="filter-form">
                            <select name="month" class="form-control" onchange="this.form.submit()">
                                <?php for($m=1; $m<=12; $m++): ?>
                                    <option value="<?php echo $m; ?>" <?php echo $month == $m ? 'selected' : ''; ?>>
                                        <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                            <select name="year" class="form-control" onchange="this.form.submit()">
                                <?php for($y=date('Y')-1; $y<=date('Y')+1; $y++): ?>
                                    <option value="<?php echo $y; ?>" <?php echo $year == $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                                <?php endfor; ?>
                            </select>
                        </form>
                        <form action="" method="POST">
                            <input type="hidden" name="month" value="<?php echo $month; ?>">
                            <input type="hidden" name="year" value="<?php echo $year; ?>">
                            <button type="submit" name="generate_payroll" class="btn btn-primary btn-sm">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 0.5rem;"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
                                Generate Payroll
                            </button>
                        </form>
                    </div>
                </div>

                <?php if (isset($message)): ?>
                    <div class="alert alert-<?php echo $messageType; ?> mb-6"><?php echo $message; ?></div>
                <?php endif; ?>

                <div class="summary-bar">
                    <div class="summary-card">
                        <div class="summary-icon total">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                        </div>
                        <div class="summary-label">Total Net Salary</div>
                        <div class="summary-value"><?php
                            $totalNet = $conn->query("SELECT SUM(net_salary) as total FROM teacher_payroll WHERE month=$month AND year=$year")->fetch_assoc()['total'];
                            echo formatCurrency($totalNet ?? 0);
                        ?></div>
                    </div>
                    <div class="summary-card">
                        <div class="summary-icon paid">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        </div>
                        <div class="summary-label">Paid</div>
                        <div class="summary-value text-green"><?php
                            $totalPaid = $conn->query("SELECT SUM(net_salary) as total FROM teacher_payroll WHERE month=$month AND year=$year AND payment_status='paid'")->fetch_assoc()['total'];
                            echo formatCurrency($totalPaid ?? 0);
                        ?></div>
                    </div>
                    <div class="summary-card">
                        <div class="summary-icon pending">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        </div>
                        <div class="summary-label">Pending</div>
                        <div class="summary-value text-amber"><?php
                            $totalPending = $conn->query("SELECT SUM(net_salary) as total FROM teacher_payroll WHERE month=$month AND year=$year AND payment_status='pending'")->fetch_assoc()['total'];
                            echo formatCurrency($totalPending ?? 0);
                        ?></div>
                    </div>
                </div>

                <div class="card">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Teacher</th>
                                <th>Basic Salary</th>
                                <th>Net Payable</th>
                                <th>Status</th>
                                <th>Payment Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($payrollList->num_rows > 0): ?>
                                <?php while ($p = $payrollList->fetch_assoc()): ?>
                                    <tr>
                                        <td data-label="Teacher">
                                            <div class="teacher-info">
                                                <div class="name"><?php echo htmlspecialchars($p['name']); ?></div>
                                                <div class="meta"><?php echo htmlspecialchars($p['teacher_id_card']); ?></div>
                                            </div>
                                        </td>
                                        <td data-label="Basic Salary">
                                            <span class="amount"><?php echo formatCurrency($p['basic_salary']); ?></span>
                                        </td>
                                        <td data-label="Net Payable">
                                            <span class="amount amount-total"><?php echo formatCurrency($p['net_salary']); ?></span>
                                        </td>
                                        <td data-label="Status">
                                            <span class="badge badge-<?php echo $p['payment_status'] === 'paid' ? 'active' : 'inactive'; ?>">
                                                <?php echo ucfirst($p['payment_status']); ?>
                                            </span>
                                        </td>
                                        <td data-label="Payment Date">
                                            <span class="text-muted"><?php echo $p['payment_date'] ? date('d M, Y', strtotime($p['payment_date'])) : '-'; ?></span>
                                        </td>
                                        <td data-label="Actions">
                                            <?php if ($p['payment_status'] === 'pending'): ?>
                                                <a href="?month=<?php echo $month; ?>&year=<?php echo $year; ?>&pay=<?php echo $p['id']; ?>"
                                                   class="btn btn-primary btn-sm"
                                                   onclick="return confirm('Confirm payment for <?php echo $p['name']; ?>?')">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 0.25rem;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                                                    Mark Paid
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted" style="font-size: 0.75rem;">ID: <?php echo $p['transaction_id']; ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6">
                                        <div class="empty-state">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
                                            <p>No payroll records for this period.<br>Click 'Generate Payroll' to create.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
