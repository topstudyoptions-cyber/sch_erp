<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if (!hasAccess('registrar')) {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Students Directory";

// Pagination
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Get total count
$totalResult = $conn->query("SELECT COUNT(*) as count FROM students");
$totalStudents = (int) $totalResult->fetch_assoc()['count'];
$totalPages = (int) ceil($totalStudents / $perPage);

// Get distinct class/course values for filters
$courseResult = $conn->query("SELECT DISTINCT course FROM students WHERE course IS NOT NULL AND course <> '' ORDER BY course");
$courses = [];
if ($courseResult) {
    while ($row = $courseResult->fetch_assoc()) {
        $courses[] = $row['course'];
    }
}

// Get students list
$studentsQuery = "SELECT s.*, u.name, u.email, u.status as user_status FROM students s 
                  JOIN users u ON s.user_id = u.id 
                  ORDER BY s.status ASC, s.admission_date DESC 
                  LIMIT $offset, $perPage";
$studentsResult = $conn->query($studentsQuery);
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
            margin-bottom: 1rem;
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

        .search-filter-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1.25rem;
            padding: 1.25rem;
            background: rgba(255, 255, 255, 0.45);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            box-shadow: 0 10px 30px -20px rgba(0,0,0,0.05);
            backdrop-filter: blur(10px);
        }

        body.dark-mode .search-filter-bar {
            background: rgba(15, 23, 42, 0.4);
            box-shadow: 0 10px 30px -20px rgba(0,0,0,0.3);
        }

        .search-filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .search-filter-group label {
            font-size: 0.8rem;
            color: var(--text-muted);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .search-filter-group input,
        .search-filter-group select {
            width: 100%;
            min-height: 42px;
            padding: 0.75rem 1rem;
            border-radius: var(--radius);
            border: 1px solid var(--border-color);
            background: rgba(255, 255, 255, 0.75);
            color: var(--text-main);
            font-size: 0.95rem;
            outline: none;
            transition: all 0.2s ease;
        }

        body.dark-mode .search-filter-group input,
        body.dark-mode .search-filter-group select {
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.1);
            color: var(--text-main);
        }

        body.dark-mode .search-filter-group select option {
            background: var(--bg-body);
            color: var(--text-main);
        }

        .search-filter-group input:focus,
        .search-filter-group select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.15);
            background: rgba(255, 255, 255, 0.9);
        }

        body.dark-mode .search-filter-group input:focus,
        body.dark-mode .search-filter-group select:focus {
            background: rgba(255, 255, 255, 0.08);
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.25);
        }

        .search-info {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.95rem;
            color: var(--text-muted);
        }

        .search-results-count {
            font-weight: 700;
            color: var(--text-main);
        }

        .hidden {
            display: none !important;
        }

        .table-responsive {
            overflow-x: auto;
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            -webkit-overflow-scrolling: touch;
        }

        table {
            width: 100%;
            min-width: 700px;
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

        .gr-number {
            font-weight: 700;
            color: var(--primary);
            font-family: monospace;
            font-size: 0.9375rem;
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

        .student-email {
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            padding: 0.375rem 0.875rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .status-pending {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .status-approved {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .status-completed {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary);
        }

        .action-btns {
            display: flex;
            gap: 0.5rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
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
            color: var(--text-main);
            border: 1px solid var(--border-color);
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.75rem;
        }

        .pagination-container {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.375rem;
            margin-top: 1.5rem;
            flex-wrap: wrap;
        }

        .page-btn {
            padding: 0.5rem 0.875rem;
            border-radius: var(--radius);
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            text-decoration: none;
            color: var(--text-main);
            font-size: 0.875rem;
            font-weight: 500;
            transition: var(--transition);
        }

        .page-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .page-btn:hover:not(.active) {
            background: var(--bg-body);
            border-color: var(--primary);
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-muted);
        }

        .empty-state svg {
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .registrar-container {
                padding: 0.75rem;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .page-header .btn {
                width: 100%;
            }

            table {
                min-width: 600px;
            }

            th,
            td {
                padding: 0.75rem 0.5rem;
            }
        }

        @media (max-width: 480px) {
            .action-btns {
                flex-direction: column;
            }

            .action-btns .btn {
                width: 100%;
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
                <div class="card animate-up">
                    <div class="page-header">
                        <div>
                            <h2 class="page-title">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round" style="color: var(--primary);">
                                    <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
                                    <path d="M6 12v5c3 3 9 3 12 0v-5" />
                                </svg>
                                Enrollment Records
                            </h2>
                            <p style="color: var(--text-muted); font-size: 0.875rem; margin-top: 0.25rem;">Viewing all
                                registered students in the system</p>
                        </div>
                        <a href="admission-form.php" class="btn btn-primary">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                                <line x1="19" x2="19" y1="8" y2="14" />
                                <line x1="16" x2="22" y1="11" y2="11" />
                            </svg>
                            New Student
                        </a>
                    </div>

                    <div class="search-filter-bar">
                        <div class="search-filter-group">
                            <label for="studentSearchInput">Search students</label>
                            <input type="search" id="studentSearchInput" placeholder="Search by name, GR number, email, class, status...">
                        </div>
                        <div class="search-filter-group">
                            <label for="admissionStatusFilter">Admission Status</label>
                            <select id="admissionStatusFilter">
                                <option value="">All Admission Status</option>
                                <option value="pending">Pending</option>
                                <option value="approved">Approved</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                        <div class="search-filter-group">
                            <label for="accountStatusFilter">Account Status</label>
                            <select id="accountStatusFilter">
                                <option value="">All Account Status</option>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="transferred">Transferred</option>
                            </select>
                        </div>
                        <div class="search-filter-group">
                            <label for="courseFilter">Class / Course</label>
                            <select id="courseFilter">
                                <option value="">All Classes</option>
                                <?php foreach ($courses as $courseOption): ?>
                                    <option value="<?php echo htmlspecialchars($courseOption); ?>"><?php echo htmlspecialchars($courseOption); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="search-info">
                            <span id="searchResultsCount" class="search-results-count"></span>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table id="studentsTable">
                            <thead>
                                <tr>
                                    <th>GR Number</th>
                                    <th>Student Name</th>
                                    <th>Course / Class</th>
                                    <th>Admission Date</th>
                                    <th>Admission Status</th>
                                    <th>Account Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($studentsResult->num_rows > 0): ?>
                                    <?php while ($student = $studentsResult->fetch_assoc()): ?>
                                        <?php
                                            $searchString = strtolower($student['gr_number'] . ' ' . $student['name'] . ' ' . $student['email'] . ' ' . $student['course'] . ' ' . $student['admission_status'] . ' ' . $student['status']);
                                        ?>
                                        <tr data-search="<?php echo htmlspecialchars($searchString); ?>"
                                            data-admission-status="<?php echo htmlspecialchars($student['admission_status']); ?>"
                                            data-account-status="<?php echo htmlspecialchars($student['status']); ?>"
                                            data-course="<?php echo htmlspecialchars($student['course']); ?>">
                                            <td><span class="gr-number"><?php echo $student['gr_number']; ?></span></td>
                                            <td>
                                                <div class="student-info">
                                                    <span class="student-name"><?php echo $student['name']; ?></span>
                                                    <span class="student-email"><?php echo $student['email']; ?></span>
                                                </div>
                                            </td>
                                            <td><?php echo $student['course']; ?></td>
                                            <td><?php echo date('M d, Y', strtotime($student['admission_date'])); ?></td>
                                            <td>
                                                <span class="status-pill status-<?php echo $student['admission_status']; ?>">
                                                    Adm: <?php echo strtoupper($student['admission_status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span
                                                    class="status-pill <?php echo $student['status'] === 'transferred' ? 'status-pending' : 'status-approved'; ?>">
                                                    <?php echo strtoupper($student['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="action-btns">
                                                    <a href="view-student.php?id=<?php echo $student['id']; ?>"
                                                        class="btn btn-outline btn-sm">View</a>
                                                    <a href="edit-student.php?id=<?php echo $student['id']; ?>"
                                                        class="btn btn-outline btn-sm">Edit</a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr class="empty-state-row">
                                        <td colspan="7" class="empty-state">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48"
                                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1"
                                                stroke-linecap="round" stroke-linejoin="round">
                                                <rect width="18" height="18" x="3" y="3" rx="2" ry="2" />
                                                <line x1="3" x2="21" y1="9" y2="9" />
                                                <line x1="9" x2="9" y1="21" y2="9" />
                                            </svg>
                                            <p>No student records found.</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                <tr id="noResults" class="hidden">
                                    <td colspan="7" class="empty-state">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1"
                                            stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="11" cy="11" r="8" />
                                            <line x1="21" x2="16.65" y1="21" y2="16.65" />
                                        </svg>
                                        <p>No matching students found.</p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($totalPages > 1): ?>
                        <div class="pagination-container">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?>" class="page-btn">Previous</a>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <a href="?page=<?php echo $i; ?>" class="page-btn <?php echo $i == $page ? 'active' : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>

                            <?php if ($page < $totalPages): ?>
                                <a href="?page=<?php echo $page + 1; ?>" class="page-btn">Next</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script>
        const studentSearchInput = document.getElementById('studentSearchInput');
        const admissionStatusFilter = document.getElementById('admissionStatusFilter');
        const accountStatusFilter = document.getElementById('accountStatusFilter');
        const courseFilter = document.getElementById('courseFilter');
        const studentsTable = document.getElementById('studentsTable');
        const studentRows = studentsTable.querySelectorAll('tbody tr[data-search]');
        const noResultsRow = document.getElementById('noResults');
        const resultsCount = document.getElementById('searchResultsCount');

        function filterStudents() {
            const searchTerm = studentSearchInput.value.toLowerCase().trim();
            const admissionValue = admissionStatusFilter.value;
            const accountValue = accountStatusFilter.value;
            const courseValue = courseFilter.value;
            let visibleCount = 0;

            studentRows.forEach(row => {
                const searchData = row.getAttribute('data-search') || '';
                const admissionStatus = row.getAttribute('data-admission-status') || '';
                const accountStatus = row.getAttribute('data-account-status') || '';
                const course = row.getAttribute('data-course') || '';

                const matchesSearch = !searchTerm || searchData.includes(searchTerm);
                const matchesAdmission = !admissionValue || admissionStatus === admissionValue;
                const matchesAccount = !accountValue || accountStatus === accountValue;
                const matchesCourse = !courseValue || course === courseValue;

                if (matchesSearch && matchesAdmission && matchesAccount && matchesCourse) {
                    row.classList.remove('hidden');
                    visibleCount++;
                } else {
                    row.classList.add('hidden');
                }
            });

            if (visibleCount === 0) {
                noResultsRow.classList.remove('hidden');
            } else {
                noResultsRow.classList.add('hidden');
            }

            resultsCount.textContent = visibleCount + ' record' + (visibleCount === 1 ? '' : 's') + ' found';
        }

        studentSearchInput.addEventListener('input', filterStudents);
        admissionStatusFilter.addEventListener('change', filterStudents);
        accountStatusFilter.addEventListener('change', filterStudents);
        courseFilter.addEventListener('change', filterStudents);

        document.addEventListener('DOMContentLoaded', filterStudents);
    </script>
</body>

</html>