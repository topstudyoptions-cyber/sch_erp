<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'student') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Academic Profile";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | School ERP</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
    <style>
        :root {
            --academic-border: rgba(148, 163, 184, 0.22);
            --academic-shadow: 0 18px 45px -26px rgba(15, 23, 42, 0.28);
            --academic-soft: rgba(255, 255, 255, 0.62);
            --academic-soft-strong: rgba(255, 255, 255, 0.82);
            --academic-ring: rgba(34, 197, 94, 0.16);
            --radius: 16px;
            --radius-lg: 24px;
        }

        body {
            color: var(--text-main);
        }

        .academic-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1.25rem;
        }

        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding: 1.5rem;
            background: var(--bg-surface);
            border: 1px solid var(--academic-border);
            border-radius: var(--radius-lg);
            box-shadow: var(--academic-shadow);
        }

        .page-heading {
            min-width: 0;
        }

        .page-title {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin: 0;
            color: var(--text-main);
            font-size: clamp(1.45rem, 3vw, 2rem);
            font-weight: 850;
            line-height: 1.15;
        }

        .page-title-icon,
        .card-icon {
            width: 42px;
            height: 42px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            box-shadow: 0 12px 24px -14px rgba(34, 197, 94, 0.7);
            flex-shrink: 0;
        }

        .page-subtitle {
            margin: 0.5rem 0 0 3.4rem;
            color: var(--text-muted);
            font-weight: 600;
            line-height: 1.5;
        }

        .page-header .btn {
            min-height: 42px;
            white-space: nowrap;
        }

        .profile-overview {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .overview-tile,
        .profile-card {
            background: var(--bg-card);
            border: 1px solid var(--academic-border);
            box-shadow: var(--academic-shadow);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
        }

        .overview-tile {
            border-radius: 18px;
            padding: 1rem;
            min-width: 0;
        }

        .overview-label {
            display: block;
            margin-bottom: 0.45rem;
            color: var(--text-muted);
            font-size: 0.73rem;
            font-weight: 800;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        .overview-value {
            color: var(--text-main);
            font-size: 1.25rem;
            font-weight: 900;
            line-height: 1.2;
            overflow-wrap: anywhere;
        }

        .overview-note {
            margin-top: 0.35rem;
            color: var(--text-muted);
            font-size: 0.82rem;
            font-weight: 650;
        }

        .academic-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
        }

        .profile-card {
            border-radius: var(--radius-lg);
            overflow: hidden;
        }

        .profile-card-header {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            padding: 1.15rem 1.25rem;
            border-bottom: 1px solid var(--academic-border);
            background: linear-gradient(180deg, rgba(34, 197, 94, 0.08), transparent);
        }

        .card-icon {
            width: 38px;
            height: 38px;
            border-radius: 12px;
        }

        .profile-card-title {
            margin: 0;
            color: var(--text-main);
            font-size: 1rem;
            font-weight: 850;
        }

        .profile-card-caption {
            margin: 0.2rem 0 0;
            color: var(--text-muted);
            font-size: 0.82rem;
            font-weight: 600;
        }

        .profile-card-body {
            padding: 1.25rem;
        }

        .detail-table {
            display: grid;
            gap: 0.75rem;
        }

        .detail-row {
            display: grid;
            grid-template-columns: minmax(120px, 0.42fr) minmax(0, 1fr);
            gap: 1rem;
            align-items: center;
            min-height: 48px;
            padding: 0.78rem 0.9rem;
            border: 1px solid rgba(148, 163, 184, 0.16);
            border-radius: 14px;
            background: var(--academic-soft);
        }

        .detail-label {
            color: var(--text-muted);
            font-size: 0.76rem;
            font-weight: 850;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .detail-value {
            min-width: 0;
            color: var(--text-main);
            font-size: 0.98rem;
            font-weight: 750;
            line-height: 1.35;
            overflow-wrap: anywhere;
            text-align: right;
        }

        .metric-stack {
            display: grid;
            gap: 1rem;
        }

        .metric-panel {
            border: 1px solid rgba(148, 163, 184, 0.16);
            border-radius: 18px;
            background: var(--academic-soft);
            padding: 1rem;
        }

        .metric-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 0.85rem;
        }

        .metric-label {
            color: var(--text-muted);
            font-size: 0.76rem;
            font-weight: 850;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .metric-value {
            color: var(--text-main);
            font-size: 1.65rem;
            font-weight: 900;
            line-height: 1;
        }

        .metric-value.success {
            color: var(--success);
        }

        .metric-value.info {
            color: var(--info);
        }

        .metric-value.danger {
            color: var(--danger);
        }

        .metric-note {
            color: var(--text-muted);
            font-size: 0.86rem;
            font-weight: 650;
        }

        .progress-track {
            width: 100%;
            height: 10px;
            overflow: hidden;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.22);
        }

        .progress-fill {
            width: 0%;
            height: 100%;
            border-radius: inherit;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            transition: width 0.35s ease;
        }

        .status-chip {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 30px;
            padding: 0.35rem 0.7rem;
            border-radius: 999px;
            background: var(--bg-success-light);
            color: var(--text-success-dark);
            font-size: 0.8rem;
            font-weight: 850;
        }

        .status-chip.warning {
            background: var(--bg-warning-light);
            color: var(--text-warning-dark);
        }

        .status-chip.danger {
            background: var(--bg-danger-light);
            color: var(--text-danger-dark);
        }

        .loader {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 280px;
            background: var(--bg-card);
            border: 1px solid var(--academic-border);
            border-radius: var(--radius-lg);
            box-shadow: var(--academic-shadow);
        }
        
        .spinner {
            width: 42px;
            height: 42px;
            border: 4px solid rgba(34, 197, 94, 0.18);
            border-radius: 50%;
            border-top-color: var(--primary);
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .error-message {
            background: var(--bg-danger-light);
            color: var(--text-danger-dark);
            padding: 1rem;
            border-radius: var(--radius);
            border: 1px solid rgba(239, 68, 68, 0.24);
            text-align: center;
            font-weight: 750;
        }

        body.dark-mode {
            --academic-border: rgba(148, 163, 184, 0.18);
            --academic-shadow: 0 18px 45px -28px rgba(0, 0, 0, 0.75);
            --academic-soft: rgba(15, 23, 42, 0.48);
            --academic-soft-strong: rgba(15, 23, 42, 0.76);
            --academic-ring: rgba(74, 222, 128, 0.13);
        }

        body.dark-mode .page-header,
        body.dark-mode .overview-tile,
        body.dark-mode .profile-card,
        body.dark-mode .loader {
            background: var(--bg-card);
            border-color: var(--academic-border);
        }

        body.dark-mode .detail-row,
        body.dark-mode .metric-panel {
            background: var(--academic-soft);
            border-color: rgba(148, 163, 184, 0.18);
        }

        @media (max-width: 1100px) {
            .profile-overview {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 900px) {
            .academic-container {
                padding: 1.5rem 1rem;
            }

            .page-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .page-subtitle {
                margin-left: 0;
            }

            .academic-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 640px) {
            .profile-overview {
                grid-template-columns: 1fr;
            }

            .page-header,
            .profile-card-body {
                padding: 1rem;
            }

            .profile-card-header {
                padding: 1rem;
            }

            .detail-row {
                grid-template-columns: 1fr;
                gap: 0.3rem;
                align-items: flex-start;
            }

            .detail-value {
                text-align: left;
            }

            .metric-head {
                flex-direction: column;
                gap: 0.45rem;
            }

            .page-title {
                font-size: 1.35rem;
            }

            .page-title-icon {
                width: 38px;
                height: 38px;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <div class="academic-container">
                <div class="page-header">
                    <div class="page-heading">
                        <h1 class="page-title">
                            <span class="page-title-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                            </span>
                            Academic Profile
                        </h1>
                        <p class="page-subtitle">A consolidated view of your personal, academic, attendance and fee information.</p>
                    </div>
                    <button id="refreshDataBtn" class="btn btn-primary" style="display: none;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 0.5rem;"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                        Refresh Data
                    </button>
                </div>

                <div id="loader" class="loader">
                    <div class="spinner"></div>
                </div>

                <div id="errorMessage" style="display: none;" class="error-message"></div>

                <div id="academicContent" style="display: none;">
                    <div class="profile-overview">
                        <div class="overview-tile">
                            <span class="overview-label">Student</span>
                            <div class="overview-value" id="summary_name">N/A</div>
                            <div class="overview-note" id="summary_enrollment">Enrollment: N/A</div>
                        </div>
                        <div class="overview-tile">
                            <span class="overview-label">Class</span>
                            <div class="overview-value" id="summary_class">N/A</div>
                            <div class="overview-note" id="summary_section">Section: N/A</div>
                        </div>
                        <div class="overview-tile">
                            <span class="overview-label">Attendance</span>
                            <div class="overview-value" id="summary_attendance" style="color: var(--primary);">0%</div>
                            <div class="overview-note" id="summary_attendance_note">0 of 0 days</div>
                        </div>
                        <div class="overview-tile">
                            <span class="overview-label">Fees</span>
                            <div class="overview-value" id="summary_fees_balance">Rs. 0.00</div>
                            <div class="overview-note"><span id="summary_fees_status" class="status-chip">Paid</span></div>
                        </div>
                    </div>

                    <div class="academic-grid">
                        <section class="profile-card">
                            <div class="profile-card-header">
                                <span class="card-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                </span>
                                <div>
                                    <h2 class="profile-card-title">Personal Details</h2>
                                    <p class="profile-card-caption">Identity and contact information</p>
                                </div>
                            </div>
                            <div class="profile-card-body">
                                <div class="detail-table">
                                    <div class="detail-row"><span class="detail-label">Full Name</span><span class="detail-value" id="val_name"></span></div>
                                    <div class="detail-row"><span class="detail-label">Gender</span><span class="detail-value" id="val_gender"></span></div>
                                    <div class="detail-row"><span class="detail-label">Date of Birth</span><span class="detail-value" id="val_dob"></span></div>
                                    <div class="detail-row"><span class="detail-label">Email</span><span class="detail-value" id="val_email"></span></div>
                                    <div class="detail-row"><span class="detail-label">Phone</span><span class="detail-value" id="val_phone"></span></div>
                                    <div class="detail-row"><span class="detail-label">Address</span><span class="detail-value" id="val_address"></span></div>
                                </div>
                            </div>
                        </section>

                        <section class="profile-card">
                            <div class="profile-card-header">
                                <span class="card-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                                </span>
                                <div>
                                    <h2 class="profile-card-title">Academic Details</h2>
                                    <p class="profile-card-caption">Enrollment and class placement</p>
                                </div>
                            </div>
                            <div class="profile-card-body">
                                <div class="detail-table">
                                    <div class="detail-row"><span class="detail-label">GR Number</span><span class="detail-value" id="val_gr_number"></span></div>
                                    <div class="detail-row"><span class="detail-label">Enrollment No.</span><span class="detail-value" id="val_enrollment"></span></div>
                                    <div class="detail-row"><span class="detail-label">Class</span><span class="detail-value" id="val_class"></span></div>
                                    <div class="detail-row"><span class="detail-label">Section</span><span class="detail-value" id="val_section"></span></div>
                                    <div class="detail-row"><span class="detail-label">Roll Number</span><span class="detail-value" id="val_roll"></span></div>
                                </div>
                            </div>
                        </section>

                        <section class="profile-card">
                            <div class="profile-card-header">
                                <span class="card-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                                </span>
                                <div>
                                    <h2 class="profile-card-title">Attendance & Results</h2>
                                    <p class="profile-card-caption">Current attendance and academic average</p>
                                </div>
                            </div>
                            <div class="profile-card-body">
                                <div class="metric-stack">
                                    <div class="metric-panel">
                                        <div class="metric-head">
                                            <div>
                                                <div class="metric-label">Overall Attendance</div>
                                                <div class="metric-note" id="val_att_detail">0/0 days</div>
                                            </div>
                                            <div class="metric-value success" id="val_att_percent">0%</div>
                                        </div>
                                        <div class="progress-track"><div class="progress-fill" id="attendanceProgress"></div></div>
                                    </div>
                                    <div class="metric-panel">
                                        <div class="metric-head">
                                            <div>
                                                <div class="metric-label">Average Result Grade</div>
                                                <div class="metric-note">Calculated from assigned marks</div>
                                            </div>
                                            <div class="metric-value info" id="val_cgpa">N/A</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="profile-card">
                            <div class="profile-card-header">
                                <span class="card-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                                </span>
                                <div>
                                    <h2 class="profile-card-title">Financial Summary</h2>
                                    <p class="profile-card-caption">Fee totals and outstanding balance</p>
                                </div>
                            </div>
                            <div class="profile-card-body">
                                <div class="metric-stack">
                                    <div class="metric-panel">
                                        <div class="metric-head">
                                            <div class="metric-label">Total Fees Payable</div>
                                            <div class="metric-value" id="val_fees_total">Rs. 0.00</div>
                                        </div>
                                    </div>
                                    <div class="metric-panel">
                                        <div class="metric-head">
                                            <div class="metric-label">Amount Paid</div>
                                            <div class="metric-value success" id="val_fees_paid">Rs. 0.00</div>
                                        </div>
                                    </div>
                                    <div class="metric-panel">
                                        <div class="metric-head">
                                            <div>
                                                <div class="metric-label">Outstanding Balance</div>
                                                <div class="metric-note"><span id="val_fees_status" class="status-chip">Paid</span></div>
                                            </div>
                                            <div class="metric-value danger" id="val_fees_balance">Rs. 0.00</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const loader = document.getElementById('loader');
            const content = document.getElementById('academicContent');
            const errorMsg = document.getElementById('errorMessage');
            const refreshBtn = document.getElementById('refreshDataBtn');

            function formatCurrency(amount) {
                return 'Rs. ' + parseFloat(amount || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
            }

            function setText(id, value) {
                const el = document.getElementById(id);
                if (el) {
                    el.textContent = value || 'N/A';
                }
            }

            function setFeeStatus(balance, paid) {
                const status = balance <= 0 ? 'Paid' : (paid > 0 ? 'Partial' : 'Pending');
                const statusClass = balance <= 0 ? '' : (paid > 0 ? 'warning' : 'danger');

                ['val_fees_status', 'summary_fees_status'].forEach(id => {
                    const el = document.getElementById(id);
                    if (el) {
                        el.textContent = status;
                        el.className = 'status-chip' + (statusClass ? ' ' + statusClass : '');
                    }
                });
            }

            function loadData() {
                loader.style.display = 'flex';
                content.style.display = 'none';
                errorMsg.style.display = 'none';
                refreshBtn.style.display = 'none';

                fetch('api-academic-data.php')
                    .then(response => response.json())
                    .then(data => {
                        loader.style.display = 'none';
                        if (data.status === 'success') {
                            content.style.display = 'block';
                            refreshBtn.style.display = 'inline-flex';

                            // Populate Personal
                            setText('val_name', data.student.name);
                            setText('val_gender', data.student.gender);
                            setText('val_dob', data.student.dob ? new Date(data.student.dob).toLocaleDateString() : 'N/A');
                            setText('val_email', data.student.email);
                            setText('val_phone', data.student.phone);
                            setText('val_address', data.student.address);

                            // Populate Academic
                            setText('val_gr_number', data.student.gr_number);
                            setText('val_enrollment', data.student.enrollment_number);
                            setText('val_class', data.student.class_name);
                            setText('val_section', data.student.section);
                            setText('val_roll', data.student.roll_number);

                            // Populate Attendance & Results
                            const attendancePercent = Number(data.attendance.percentage || 0);
                            setText('val_att_percent', attendancePercent + '%');
                            setText('val_att_detail', `${data.attendance.attended || 0} of ${data.attendance.total || 0} days`);
                            setText('val_cgpa', data.marks.avg_marks);
                            const attendanceProgress = document.getElementById('attendanceProgress');
                            if (attendanceProgress) {
                                attendanceProgress.style.width = Math.max(0, Math.min(100, attendancePercent)) + '%';
                            }

                            // Populate Fees
                            const totalFees = Number(data.fees.total || 0);
                            const paidFees = Number(data.fees.paid || 0);
                            const balanceFees = Number(data.fees.balance || 0);
                            setText('val_fees_total', formatCurrency(totalFees));
                            setText('val_fees_paid', formatCurrency(paidFees));
                            setText('val_fees_balance', formatCurrency(balanceFees));
                            setFeeStatus(balanceFees, paidFees);

                            // Populate summary tiles
                            setText('summary_name', data.student.name);
                            setText('summary_enrollment', 'Enrollment: ' + (data.student.enrollment_number || 'N/A'));
                            setText('summary_class', data.student.class_name);
                            setText('summary_section', 'Section: ' + (data.student.section || 'N/A'));
                            setText('summary_attendance', attendancePercent + '%');
                            setText('summary_attendance_note', `${data.attendance.attended || 0} of ${data.attendance.total || 0} days`);
                            setText('summary_fees_balance', formatCurrency(balanceFees));
                            
                        } else {
                            errorMsg.style.display = 'block';
                            errorMsg.textContent = data.message || 'Error fetching data';
                        }
                    })
                    .catch(err => {
                        loader.style.display = 'none';
                        errorMsg.style.display = 'block';
                        errorMsg.textContent = 'Network error while fetching details.';
                        console.error('Fetch error:', err);
                    });
            }

            refreshBtn.addEventListener('click', loadData);
            
            // Initial load
            loadData();
        });
    </script>
</body>
</html>
