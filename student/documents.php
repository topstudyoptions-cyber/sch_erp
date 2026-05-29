<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'student') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "My Documents";

// Get student information
$userId = $_SESSION['user_id'];
$studentQuery = $conn->prepare("SELECT s.* FROM students s WHERE s.user_id = ?");
$studentQuery->bind_param("i", $userId);
$studentQuery->execute();
$studentResult = $studentQuery->get_result();

if ($studentResult->num_rows == 0) {
    header("Location: /sch_erp/auth/logout.php");
    exit();
}

$student = $studentResult->fetch_assoc();
$studentQuery->close();

// Get documents
$docsQuery = $conn->prepare("SELECT * FROM documents WHERE student_id = ?");
$docsQuery->bind_param("i", $student['id']);
$docsQuery->execute();
$docsResult = $docsQuery->get_result();
$documents = $docsResult->fetch_assoc();
$docsQuery->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | School ERP</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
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
        .stat-card,
        .documents-section,
        .document-item {
            background: rgba(255, 255, 255, 0.45) !important;
            backdrop-filter: blur(20px) !important;
            -webkit-backdrop-filter: blur(20px) !important;
            border: 1px solid rgba(255, 255, 255, 0.55) !important;
            box-shadow: 0 10px 30px -10px rgba(120, 150, 120, 0.08), 
                        0 1px 1px 0 rgba(255, 255, 255, 0.3) inset !important;
            border-radius: 24px !important;
        }

        .document-list {
            display: grid;
            gap: 1.5rem;
            margin-top: 2rem;
        }
        
        .document-item {
            padding: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-left: 4px solid var(--primary) !important;
            transition: all 0.2s ease;
        }

        .document-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 40px -10px rgba(120, 150, 120, 0.12) !important;
        }
        
        .document-info {
            flex: 1;
        }
        
        .document-name {
            font-size: 1.125rem;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 0.25rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .document-meta {
            font-size: 0.875rem;
            color: var(--text-muted);
        }
        
        .document-action {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.625rem 1.25rem;
            border-radius: var(--radius);
            font-weight: 600;
            font-size: 0.875rem;
            transition: all 0.2s ease;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            text-decoration: none;
            box-shadow: 0 4px 15px rgba(34, 197, 94, 0.3);
            margin-left: 1rem;
        }
        
        .document-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(34, 197, 94, 0.4);
            color: white;
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--text-muted);
        }
        
        .empty-state-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 1.5rem;
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.1), rgba(132, 204, 22, 0.1));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
        }

        .empty-state h3 {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 0.5rem;
        }
        
        @media (max-width: 768px) {
            .document-item {
                flex-direction: column;
                gap: 1.5rem;
                align-items: flex-start;
            }
            
            .document-action {
                margin-left: 0;
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <div class="registrar-container" style="max-width: 1000px; margin: 0 auto;">
                <div class="page-header" style="margin-bottom: 2rem;">
                    <h1 class="page-title" style="font-size: 1.5rem; font-weight: 800; display: flex; align-items: center; gap: 0.75rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/></svg>
                        My Uploaded Documents
                    </h1>
                </div>
                
                <?php if ($documents): ?>
                    <div class="document-list">
                        <?php if (!empty($documents['aadhar_file'])): ?>
                            <div class="document-item animate-up">
                                <div class="document-info">
                                    <div class="document-name">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);"><rect width="18" height="14" x="3" y="5" rx="2" ry="2"/><path d="M7 15h4M15 15h2M7 11h2v2H7z"/></svg>
                                        Aadhar Card
                                    </div>
                                    <div class="document-meta">File: <?php echo htmlspecialchars($documents['aadhar_file']); ?></div>
                                </div>
                                <a href="/sch_erp/uploads/aadhar/<?php echo urlencode($documents['aadhar_file']); ?>" class="document-action" download>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                                    Download
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($documents['lc_file'])): ?>
                            <div class="document-item animate-up" style="animation-delay: 0.1s;">
                                <div class="document-info">
                                    <div class="document-name">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><path d="m9 15 2 2 4-4"/></svg>
                                        Leaving Certificate (LC)
                                    </div>
                                    <div class="document-meta">File: <?php echo htmlspecialchars($documents['lc_file']); ?></div>
                                </div>
                                <a href="/sch_erp/uploads/lc/<?php echo urlencode($documents['lc_file']); ?>" class="document-action" download>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                                    Download
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($documents['other_file'])): ?>
                            <div class="document-item animate-up" style="animation-delay: 0.2s;">
                                <div class="document-info">
                                    <div class="document-name">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                                        Other Documents
                                    </div>
                                    <div class="document-meta">File: <?php echo htmlspecialchars($documents['other_file']); ?></div>
                                </div>
                                <a href="/sch_erp/uploads/other/<?php echo urlencode($documents['other_file']); ?>" class="document-action" download>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                                    Download
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="card empty-state animate-up">
                        <div class="empty-state-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
                        </div>
                        <h3>No Documents Uploaded</h3>
                        <p>Your documents will appear here once they are uploaded by the registrar.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
