<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if (!checkRole(['registrar', 'admin'])) {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Transferred Students Records";

$search = sanitizeInput($_GET['search'] ?? '');

$queryStr = "SELECT st.*, u.name as student_name, tc.certificate_number, tc.id as tc_id, s.gr_number, st.reason_for_leaving
            FROM student_transfers st
            JOIN students s ON st.student_id = s.id
            JOIN users u ON s.user_id = u.id
            LEFT JOIN transfer_certificates tc ON tc.transfer_id = st.id
            WHERE 1=1";

if ($search) {
    $queryStr .= " AND (u.name LIKE '%$search%' OR s.gr_number LIKE '%$search%' OR tc.certificate_number LIKE '%$search%')";
}

$queryStr .= " ORDER BY st.leaving_date DESC";
$transfers = $conn->query($queryStr);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | School ERP</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <div class="registrar-container">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                    <div>
                        <h1 style="font-size: 1.75rem; font-weight: 800; color: var(--text-main);">Exit Records & Archive</h1>
                        <p style="color: var(--text-muted);">Historical records of students who have left the institution.</p>
                    </div>
                    <a href="transfer.php" class="btn btn-primary">
                        Initiate New Transfer
                    </a>
                </div>

                <div class="card" style="margin-bottom: 2rem;">
                    <form method="GET" style="display: flex; gap: 1rem;">
                        <input type="text" name="search" class="input-control" placeholder="Search by Name, GR No, or TC No..." value="<?php echo $search; ?>">
                        <button type="submit" class="btn btn-primary">Search</button>
                    </form>
                </div>

                <div class="card">
                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr style="text-align: left; border-bottom: 2px solid var(--border-color);">
                                    <th style="padding: 1rem;">Student Details</th>
                                    <th style="padding: 1rem;">TC Number</th>
                                    <th style="padding: 1rem;">Exit Date</th>
                                    <th style="padding: 1rem;">Reason</th>
                                    <th style="padding: 1rem;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($transfers->num_rows > 0): ?>
                                    <?php while($t = $transfers->fetch_assoc()): ?>
                                        <tr style="border-bottom: 1px solid var(--border-color);">
                                            <td style="padding: 1rem;">
                                                <div style="font-weight: 700;"><?php echo $t['student_name']; ?></div>
                                                <div style="font-size: 0.75rem; color: var(--text-muted);">GR: <?php echo $t['gr_number']; ?></div>
                                            </td>
                                            <td style="padding: 1rem;">
                                                <span style="font-family: monospace; font-weight: 600;"><?php echo $t['certificate_number']; ?></span>
                                            </td>
                                            <td style="padding: 1rem;">
                                                <?php echo date('d M Y', strtotime($t['leaving_date'])); ?>
                                            </td>
                                            <td style="padding: 1rem;">
                                                <span class="status-pill status-pending"><?php echo $t['reason_for_leaving']; ?></span>
                                            </td>
                                            <td style="padding: 1rem;">
                                                <div style="display: flex; gap: 0.5rem;">
                                                    <a href="view-tc.php?id=<?php echo $t['tc_id']; ?>" class="btn btn-outline btn-sm">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                                                        View TC
                                                    </a>
                                                    <a href="student-profile.php?id=<?php echo $t['student_id']; ?>" class="btn btn-outline btn-sm">Archive</a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" style="padding: 2rem; text-align: center; color: var(--text-muted);">No exit records found.</td></tr>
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
