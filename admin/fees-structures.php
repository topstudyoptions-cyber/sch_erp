<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'admin') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Fee Structures";
$success = '';
$error = '';

// Handle Fee Structure Creation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_fee'])) {
    $class_level = sanitizeInput($_POST['class_level']);
    $academic_year = sanitizeInput($_POST['academic_year']);
    $fee_type = sanitizeInput($_POST['fee_type']);
    $amount = (float)$_POST['amount'];

    $stmt = $conn->prepare("INSERT INTO fee_structures (class_level, academic_year, fee_type, amount) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sssd", $class_level, $academic_year, $fee_type, $amount);
    
    try {
        if ($stmt->execute()) {
            $success = "Fee structure added successfully!";
        } else {
            $error = "Failed to add fee structure.";
        }
    } catch (Exception $e) {
        $error = "Entry already exists for this Class, Year and Fee Type.";
    }
    $stmt->close();
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM fee_structures WHERE id = $id");
    $success = "Fee structure deleted.";
}

$structures = $conn->query("SELECT * FROM fee_structures ORDER BY academic_year DESC, class_level ASC");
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
        .fees-container {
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

        /* Alert Messages */
        .alert {
            padding: 1.25rem 1.5rem;
            border-radius: var(--radius-lg);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            font-weight: 500;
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
            border-left: 4px solid var(--success);
        }

        .alert-error {
            background: linear-gradient(135deg, #fef2f2, #fecaca);
            color: #991b1b;
            border-left: 4px solid var(--danger);
        }

        .alert-icon {
            flex-shrink: 0;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .alert-success .alert-icon {
            background: rgba(34, 197, 94, 0.2);
        }

        .alert-error .alert-icon {
            background: rgba(239, 68, 68, 0.2);
        }

        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 1.5rem;
            align-items: start;
        }

        /* Sticky Form Card */
        .dashboard-card.sticky {
            position: sticky;
            top: 1.5rem;
            align-self: start;
        }

        /* Scrollable Table Card */
        .dashboard-card.scrollable {
            max-height: calc(100vh - 200px);
            overflow-y: auto;
        }

        /* Custom scrollbar for webkit browsers */
        .dashboard-card.scrollable::-webkit-scrollbar {
            width: 8px;
        }

        .dashboard-card.scrollable::-webkit-scrollbar-track {
            background: var(--bg-body);
            border-radius: 4px;
        }

        .dashboard-card.scrollable::-webkit-scrollbar-thumb {
            background: var(--border-color);
            border-radius: 4px;
        }

        .dashboard-card.scrollable::-webkit-scrollbar-thumb:hover {
            background: var(--text-muted);
        }

        /* Card Styling */
        .dashboard-card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            transition: all 0.3s ease;
            position: relative;
        }

        .dashboard-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .dashboard-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow);
        }

        .dashboard-card:hover::before {
            opacity: 1;
        }

        .dashboard-card-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-color);
            background: linear-gradient(180deg, rgba(99, 102, 241, 0.03) 0%, transparent 100%);
        }

        .dashboard-card-header svg {
            width: 24px;
            height: 24px;
            color: var(--primary);
            flex-shrink: 0;
        }

        .dashboard-card-header h2 {
            font-size: 1.125rem;
            font-weight: 700;
            color: var(--text-main);
            margin: 0;
        }

        .dashboard-card-body {
            padding: 1.5rem;
        }

        /* Form Styling */
        .form-group {
            margin-bottom: 1.25rem;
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
            padding: 0.875rem 1rem;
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

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.875rem 1.5rem;
            border-radius: var(--radius);
            font-weight: 600;
            font-size: 0.9375rem;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            box-shadow: 0 4px 14px 0 rgba(99, 102, 241, 0.39);
            width: 100%;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px 0 rgba(99, 102, 241, 0.23);
        }

        /* Table Styling */
        .table-responsive {
            overflow-x: auto;
        }

        .fees-table {
            width: 100%;
            border-collapse: collapse;
        }

        .fees-table thead {
            background: linear-gradient(180deg, var(--bg-body) 0%, #f1f5f9 100%);
        }

        .fees-table th {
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

        .fees-table td {
            padding: 1.25rem;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        .fees-table tbody tr {
            transition: background-color 0.2s;
        }

        .fees-table tbody tr:hover {
            background-color: rgba(99, 102, 241, 0.03);
        }

        /* Data Styling */
        .class-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.375rem 0.875rem;
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.1), rgba(99, 102, 241, 0.2));
            color: var(--primary);
            border-radius: var(--radius);
            font-weight: 600;
            font-size: 0.875rem;
        }

        .fee-type {
            font-weight: 500;
            color: var(--text-main);
        }

        .amount {
            font-weight: 700;
            color: var(--text-main);
            font-family: 'Courier New', monospace;
            font-size: 1rem;
        }

        /* Action Buttons */
        .btn-delete {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: var(--radius);
            background: transparent;
            border: 1px solid var(--border-color);
            color: var(--danger);
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-delete:hover {
            background: var(--danger);
            border-color: var(--danger);
            color: white;
            transform: scale(1.05);
        }

        .btn-delete svg {
            width: 18px;
            height: 18px;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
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
            .fees-container {
                padding: 1rem;
            }

            .dashboard-grid {
                grid-template-columns: 1fr;
            }

            .dashboard-card-header,
            .dashboard-card-body {
                padding: 1.25rem;
            }

            .fees-table th,
            .fees-table td {
                padding: 1rem;
            }
        }

        /* Mobile (< 768px) */
        @media (max-width: 768px) {
            .fees-container {
                padding: 0.75rem;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .input-control {
                font-size: 16px; /* Prevent zoom on iOS */
            }

            /* Mobile Table - Card View */
            .table-responsive {
                background: transparent;
            }

            .fees-table thead {
                display: none;
            }

            .fees-table tbody tr {
                display: block;
                background: var(--bg-card);
                border-radius: var(--radius-lg);
                margin-bottom: 1rem;
                padding: 1rem;
                box-shadow: var(--shadow-sm);
                border: 1px solid var(--border-color);
            }

            .fees-table td {
                display: flex;
                padding: 0.75rem 0;
                border-bottom: 1px solid var(--border-color);
                align-items: center;
                justify-content: space-between;
            }

            .fees-table td:last-child {
                border-bottom: none;
                justify-content: flex-end;
            }

            .fees-table td::before {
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

            .dashboard-card-header,
            .dashboard-card-body {
                padding: 1rem;
            }

            .alert {
                padding: 1rem;
                font-size: 0.875rem;
            }

            .alert-icon {
                width: 32px;
                height: 32px;
            }

            .amount {
                font-size: 0.9375rem;
            }

            .class-badge {
                padding: 0.25rem 0.625rem;
                font-size: 0.8125rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <div class="alert-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </div>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <div class="alert-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
                    </div>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="dashboard-grid">
                <!-- Define New Fee Card (Fixed) -->
                <div class="dashboard-card sticky">
                    <div class="dashboard-card-header">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V9"/><path d="m17 10-6.5 6.5a2.121 2.121 0 0 1-3-3L14 7"/><path d="m14 7 3 3"/></svg>
                        <h2>Define New Fee</h2>
                    </div>
                    <div class="dashboard-card-body">
                        <form method="POST">
                            <div class="form-group">
                                <label>Class Level</label>
                                <select name="class_level" class="input-control" required>
                                    <?php for($i=1; $i<=12; $i++) echo "<option value='Class $i'>Class $i</option>"; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Academic Year</label>
                                <select name="academic_year" class="input-control" required>
                                    <option value="2026-27">2026-27</option>
                                    <option value="2027-28">2027-28</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Fee Type</label>
                                <input type="text" name="fee_type" class="input-control" placeholder="e.g. Tuition Fee" required>
                            </div>
                            <div class="form-group">
                                <label>Amount (INR)</label>
                                <input type="number" name="amount" class="input-control" step="0.01" placeholder="0.00" required>
                            </div>
                            <button type="submit" name="add_fee" class="btn btn-primary">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 0.25rem;"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                                Create Structure
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Existing Structures Card (Scrollable) -->
                <div class="dashboard-card scrollable">
                    <div class="dashboard-card-header">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/></svg>
                        <h2>Existing Structures</h2>
                    </div>
                    <div class="dashboard-card-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="fees-table">
                                <thead>
                                    <tr>
                                        <th>Class</th>
                                        <th>Fee Type</th>
                                        <th>Amount</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($structures->num_rows > 0): ?>
                                        <?php while($row = $structures->fetch_assoc()): ?>
                                            <tr>
                                                <td data-label="Class">
                                                    <span class="class-badge"><?php echo $row['class_level']; ?></span>
                                                </td>
                                                <td data-label="Fee Type">
                                                    <span class="fee-type"><?php echo $row['fee_type']; ?></span>
                                                </td>
                                                <td data-label="Amount">
                                                    <span class="amount"><?php echo formatCurrency($row['amount']); ?></span>
                                                </td>
                                                <td data-label="Actions">
                                                    <a href="?delete=<?php echo $row['id']; ?>" onclick="return confirm('Delete this structure?')" class="btn-delete" title="Delete">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4">
                                                <div class="empty-state">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/></svg>
                                                    <p>No fee structures defined yet.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
