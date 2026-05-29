<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'admin') {
    header("Location: /sch_erp/index.php");
    exit();
}

$teacher_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$teacher_id) {
    header("Location: teachers.php");
    exit();
}

// Fetch complete teacher data
$query = "SELECT t.*, u.name, u.email, u.phone, u.status as user_status, d.name as department_name 
          FROM teachers t 
          JOIN users u ON t.user_id = u.id 
          LEFT JOIN departments d ON t.department_id = d.id 
          WHERE t.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$teacher = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$teacher) {
    header("Location: teachers.php");
    exit();
}

// Fetch assignments
$assignQuery = "SELECT ta.*, c.class_name, c.section, s.name as subject_name 
                FROM teacher_assignments ta 
                JOIN classes c ON ta.class_id = c.class_id 
                JOIN subjects s ON ta.subject_id = s.id 
                WHERE ta.teacher_id = ?";
$stmt = $conn->prepare($assignQuery);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$assignments = $stmt->get_result();
$stmt->close();

// Fetch workload summary
$workload = getTeacherWorkload($conn, $teacher_id);

// Fetch documents
$docQuery = "SELECT * FROM teacher_documents WHERE teacher_id = ?";
$stmt = $conn->prepare($docQuery);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$documents = $stmt->get_result();
$stmt->close();

$page_title = "Teacher Profile: " . $teacher['name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | School ERP</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
    <style>
        .profile-container {
            padding: 1.5rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Profile Header */
        .profile-header {
            background: var(--bg-card);
            padding: 2.5rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 2rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            border: 1px solid var(--border-color);
        }

        .profile-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 100px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            z-index: 0;
        }

        .profile-img-container {
            width: 150px;
            height: 150px;
            border-radius: 24px;
            border: 5px solid var(--bg-card);
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.1), rgba(139, 92, 246, 0.1));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            font-weight: 800;
            color: var(--primary);
            box-shadow: var(--shadow-lg);
            z-index: 1;
            flex-shrink: 0;
        }

        .profile-info-header {
            z-index: 1;
            margin-top: 40px;
            flex: 1;
        }

        .profile-name-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .profile-name {
            font-size: 2rem;
            font-weight: 800;
            color: var(--text-main);
            margin-bottom: 0.25rem;
        }

        .profile-desig {
            font-size: 1.125rem;
            color: var(--text-muted);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .profile-desig::before {
            content: '';
            display: inline-block;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--success);
        }

        .profile-actions {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.625rem 1.25rem;
            border-radius: var(--radius);
            font-weight: 600;
            font-size: 0.875rem;
            transition: all 0.2s ease;
            cursor: pointer;
            border: none;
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

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(99, 102, 241, 0.4);
        }

        .profile-stats {
            display: flex;
            gap: 2.5rem;
            margin-top: 1.5rem;
            flex-wrap: wrap;
        }

        .p-stat {
            text-align: center;
            padding: 0.5rem 1rem;
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.05), rgba(139, 92, 246, 0.05));
            border-radius: var(--radius);
            min-width: 100px;
        }

        .p-stat-val {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--primary);
            line-height: 1;
        }

        .p-stat-lab {
            font-size: 0.6875rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-top: 0.25rem;
        }

        /* Tabs */
        .profile-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            padding: 0.5rem;
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-color);
        }

        .tab-btn {
            padding: 0.75rem 1.5rem;
            border-radius: var(--radius);
            font-weight: 600;
            font-size: 0.9375rem;
            color: var(--text-muted);
            cursor: pointer;
            transition: all 0.2s ease;
            border: none;
            background: transparent;
            position: relative;
        }

        .tab-btn:hover {
            color: var(--text-main);
            background: rgba(99, 102, 241, 0.05);
        }

        .tab-btn.active {
            background: var(--bg-card);
            color: var(--primary);
            box-shadow: var(--shadow-sm);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
            animation: fadeIn 0.3s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Info Cards */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }

        .info-card {
            background: var(--bg-card);
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-sm);
            transition: all 0.2s ease;
        }

        .info-card:hover {
            box-shadow: var(--shadow);
            transform: translateY(-2px);
        }

        .info-card h4 {
            font-size: 0.8125rem;
            color: var(--primary);
            font-weight: 700;
            margin-bottom: 1.25rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--border-color);
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            color: var(--text-muted);
            font-size: 0.875rem;
        }

        .info-value {
            color: var(--text-main);
            font-weight: 600;
            font-size: 0.875rem;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            padding: 0.375rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-active {
            background: #dcfce7;
            color: #166534;
        }

        .badge-inactive {
            background: #fee2e2;
            color: #991b1b;
        }

        .badge-info {
            background: #dbeafe;
            color: #1e40af;
        }

        /* Assignments Table */
        .table-card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            margin-bottom: 1.5rem;
        }

        .table-card-header {
            padding: 1.25rem 1.5rem;
            background: linear-gradient(180deg, rgba(99, 102, 241, 0.05) 0%, transparent 100%);
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .table-card-title {
            font-size: 1.125rem;
            font-weight: 700;
            color: var(--text-main);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: var(--bg-panel);
            padding: 1rem 1.25rem;
            text-align: left;
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 1px solid var(--border-color);
        }

        .data-table td {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        .data-table tr:hover {
            background: rgba(99, 102, 241, 0.02);
        }

        .data-table tr:last-child td {
            border-bottom: none;
        }

        .class-cell {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .class-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.1), rgba(139, 92, 246, 0.1));
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-weight: 700;
            font-size: 0.875rem;
        }

        .class-info {
            display: flex;
            flex-direction: column;
        }

        .class-name {
            font-weight: 700;
            color: var(--text-main);
        }

        .class-section {
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        .subject-tag {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.5rem 0.75rem;
            background: rgba(139, 92, 246, 0.1);
            color: var(--secondary);
            border-radius: var(--radius);
            font-size: 0.8125rem;
            font-weight: 600;
        }

        .year-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.375rem 0.75rem;
            background: var(--bg-body);
            color: var(--text-muted);
            border-radius: 9999px;
            font-size: 0.8125rem;
            font-weight: 500;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
        }

        .empty-state-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: var(--bg-body);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            color: var(--text-muted);
        }

        .empty-state h4 {
            font-size: 1.125rem;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            color: var(--text-muted);
            margin-bottom: 1.5rem;
        }

        /* Document Cards */
        .doc-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.25rem;
        }

        .doc-card {
            background: var(--bg-card);
            padding: 1.25rem;
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-sm);
            transition: all 0.2s ease;
        }

        .doc-card:hover {
            box-shadow: var(--shadow);
            transform: translateY(-3px);
            border-color: var(--primary);
        }

        .doc-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.1), rgba(139, 92, 246, 0.1));
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            color: var(--primary);
        }

        .doc-name {
            font-size: 0.875rem;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 0.5rem;
            text-transform: capitalize;
        }

        .doc-date {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-bottom: 1rem;
        }

        .doc-link {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            color: var(--primary);
            font-size: 0.8125rem;
            font-weight: 600;
            text-decoration: none;
        }

        .doc-link:hover {
            text-decoration: underline;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .info-grid {
                grid-template-columns: 1fr;
            }
            .doc-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .profile-header {
                flex-direction: column;
                text-align: center;
                padding: 1.5rem;
            }

            .profile-img-container {
                width: 120px;
                height: 120px;
                font-size: 2.5rem;
            }

            .profile-info-header {
                margin-top: 0;
            }

            .profile-name-row {
                flex-direction: column;
                align-items: center;
            }

            .profile-stats {
                justify-content: center;
                gap: 1rem;
            }

            .p-stat {
                min-width: 80px;
            }

            .profile-tabs {
                overflow-x: auto;
                flex-wrap: nowrap;
                -webkit-overflow-scrolling: touch;
            }

            .tab-btn {
                white-space: nowrap;
                padding: 0.625rem 1rem;
            }

            .data-table {
                display: block;
            }

            .data-table thead {
                display: none;
            }

            .data-table tbody {
                display: block;
            }

            .data-table tr {
                display: block;
                margin-bottom: 1rem;
                background: var(--bg-card);
                border-radius: var(--radius);
                border: 1px solid var(--border-color);
                padding: 1rem;
            }

            .data-table td {
                display: flex;
                justify-content: space-between;
                padding: 0.5rem 0;
                border-bottom: 1px solid var(--border-color);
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
            }

            .doc-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <div class="profile-container">
                <div class="profile-header">
                    <div class="profile-img-container">
                        <?php echo strtoupper(substr($teacher['name'], 0, 1)); ?>
                    </div>
                    <div class="profile-info-header">
                        <div class="profile-name-row">
                            <div>
                                <h1 class="profile-name"><?php echo htmlspecialchars($teacher['name']); ?></h1>
                                <p class="profile-desig"><?php echo htmlspecialchars($teacher['designation']); ?> • <?php echo htmlspecialchars($teacher['department_name'] ?? 'General'); ?></p>
                            </div>
                            <div class="profile-actions">
                                <a href="teacher-edit.php?id=<?php echo $teacher['id']; ?>" class="btn btn-outline">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                    Edit Profile
                                </a>
                                <button onclick="window.location.href='teachers.php'" class="btn btn-primary">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/></svg>
                                    Back to List
                                </button>
                            </div>
                        </div>
                        <div class="profile-stats">
                            <div class="p-stat">
                                <div class="p-stat-val"><?php echo $teacher['teacher_id_card'] ?? 'N/A'; ?></div>
                                <div class="p-stat-lab">Employee ID</div>
                            </div>
                            <div class="p-stat">
                                <div class="p-stat-val"><?php echo $workload['class_count']; ?></div>
                                <div class="p-stat-lab">Classes</div>
                            </div>
                            <div class="p-stat">
                                <div class="p-stat-val"><?php echo $workload['subject_count']; ?></div>
                                <div class="p-stat-lab">Subjects</div>
                            </div>
                            <div class="p-stat">
                                <div class="p-stat-val"><?php echo $teacher['experience']; ?> Yrs</div>
                                <div class="p-stat-lab">Experience</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="profile-tabs">
                    <div class="tab-btn active" onclick="showTab('overview', this)">Overview</div>
                    <div class="tab-btn" onclick="showTab('assignments', this)">Assignments</div>
                    <div class="tab-btn" onclick="showTab('workload', this)">Performance</div>
                    <div class="tab-btn" onclick="showTab('documents', this)">Documents</div>
                </div>

                <!-- Overview Tab -->
                <div id="overview" class="tab-content active">
                    <div class="info-grid">
                        <div class="info-card">
                            <h4>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                Personal Information
                            </h4>
                            <div class="info-row">
                                <span class="info-label">Full Name</span>
                                <span class="info-value"><?php echo htmlspecialchars($teacher['name']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Email Address</span>
                                <span class="info-value"><?php echo htmlspecialchars($teacher['email']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Phone Number</span>
                                <span class="info-value"><?php echo htmlspecialchars($teacher['phone']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Date of Birth</span>
                                <span class="info-value"><?php echo $teacher['dob'] ? date('d M, Y', strtotime($teacher['dob'])) : 'N/A'; ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Gender</span>
                                <span class="info-value"><?php echo $teacher['gender']; ?></span>
                            </div>
                        </div>
                        <div class="info-card">
                            <h4>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" x2="12" y1="22.08" y2="12"/></svg>
                                Professional Details
                            </h4>
                            <div class="info-row">
                                <span class="info-label">Qualification</span>
                                <span class="info-value"><?php echo htmlspecialchars($teacher['qualification']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Specialization</span>
                                <span class="info-value"><?php echo htmlspecialchars($teacher['subject_specialization']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Joining Date</span>
                                <span class="info-value"><?php echo $teacher['joining_date'] ? date('d M, Y', strtotime($teacher['joining_date'])) : 'N/A'; ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Current Status</span>
                                <span class="badge badge-<?php echo $teacher['user_status']; ?>"><?php echo ucfirst($teacher['user_status']); ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="info-card" style="margin-top: 1.5rem;">
                        <h4>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            Contact Address
                        </h4>
                        <p style="color: var(--text-muted); font-size: 0.9375rem; line-height: 1.6;"><?php echo nl2br(htmlspecialchars($teacher['address'] ?? 'No address provided.')); ?></p>
                    </div>
                </div>

                <!-- Assignments Tab -->
                <div id="assignments" class="tab-content">
                    <div class="table-card">
                        <div class="table-card-header">
                            <div class="table-card-title">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                Assigned Classes & Subjects
                            </div>
                            <span class="badge badge-info"><?php echo $assignments->num_rows; ?> Assignments</span>
                        </div>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Class</th>
                                    <th>Subject</th>
                                    <th>Academic Year</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($assignments->num_rows > 0):
                                    $assignments->data_seek(0);
                                    while ($assign = $assignments->fetch_assoc()): ?>
                                        <tr>
                                            <td data-label="Class">
                                                <div class="class-cell">
                                                    <div class="class-icon"><?php echo substr($assign['class_name'], 0, 1); ?></div>
                                                    <div class="class-info">
                                                        <span class="class-name"><?php echo htmlspecialchars($assign['class_name']); ?></span>
                                                        <span class="class-section">Section <?php echo htmlspecialchars($assign['section']); ?></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td data-label="Subject">
                                                <span class="subject-tag">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                                    <?php echo htmlspecialchars($assign['subject_name']); ?>
                                                </span>
                                            </td>
                                            <td data-label="Academic Year">
                                                <span class="year-badge"><?php echo htmlspecialchars($assign['academic_year']); ?></span>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3">
                                            <div class="empty-state">
                                                <div class="empty-state-icon">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                                </div>
                                                <h4>No Assignments</h4>
                                                <p>This teacher hasn't been assigned to any classes yet.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <a href="teacher-assign.php?id=<?php echo $teacher['id']; ?>" class="btn btn-primary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        Manage Assignments
                    </a>
                </div>

                <!-- Workload Tab Placeholder -->
                <div id="workload" class="tab-content">
                    <div class="info-card">
                        <h4>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20v-6M6 20V10M18 20V4"/></svg>
                            Performance Summary
                        </h4>
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20v-6M6 20V10M18 20V4"/></svg>
                            </div>
                            <h4>No Reviews</h4>
                            <p>No performance reviews have been recorded yet.</p>
                            <button class="btn btn-outline">Add First Review</button>
                        </div>
                    </div>
                </div>

                <!-- Documents Tab -->
                <div id="documents" class="tab-content">
                    <?php if ($documents->num_rows > 0): ?>
                        <div class="doc-grid">
                            <?php while ($doc = $documents->fetch_assoc()): ?>
                                <div class="doc-card">
                                    <div class="doc-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" x2="8" y1="13" y2="13"/><line x1="16" x2="8" y1="17" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                                    </div>
                                    <div class="doc-name"><?php echo strtoupper(str_replace('_', ' ', $doc['document_name'])); ?></div>
                                    <div class="doc-date">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: inline; margin-right: 4px;"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                                        <?php echo date('d M, Y', strtotime($doc['upload_date'])); ?>
                                    </div>
                                    <a href="/sch_erp/uploads/teachers/documents/<?php echo $doc['file_path']; ?>" target="_blank" class="doc-link">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                                        Download
                                    </a>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                            </div>
                            <h4>No Documents</h4>
                            <p>No documents have been uploaded for this teacher.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script>
        function showTab(tabId, btn) {
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            
            document.getElementById(tabId).classList.add('active');
            btn.classList.add('active');
        }
    </script>
</body>
</html>
