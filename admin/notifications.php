<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'admin') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "Manage Notifications";
$message = '';
$messageType = '';

// Handle Create/Update Notification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['save_notification']) || isset($_POST['update_notification']))) {
    $title = sanitizeInput($_POST['title']);
    $content = $_POST['content']; // Allow HTML if using rich text, but sanitize for safety if needed
    $priority = $_POST['priority'] ?? 'medium';
    $status = $_POST['status'] ?? 'active';
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : date('Y-m-d');
    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
    $target_roles = $_POST['target_roles'] ?? [];
    $target_class = !empty($_POST['target_class']) ? intval($_POST['target_class']) : null;
    $notif_id = isset($_POST['notification_id']) ? intval($_POST['notification_id']) : null;

    $conn->begin_transaction();
    try {
        if ($notif_id) {
            // Update
            $stmt = $conn->prepare("UPDATE notifications SET title = ?, message = ?, priority = ?, status = ?, start_date = ?, end_date = ? WHERE id = ?");
            $stmt->bind_param("ssssssi", $title, $content, $priority, $status, $start_date, $end_date, $notif_id);
            $stmt->execute();
            $stmt->close();

            // Clear old targets
            $conn->query("DELETE FROM notification_targets WHERE notification_id = $notif_id");
        } else {
            // Insert
            $stmt = $conn->prepare("INSERT INTO notifications (title, message, priority, status, start_date, end_date, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $created_by = $_SESSION['user_id'];
            $stmt->bind_param("ssssssi", $title, $content, $priority, $status, $start_date, $end_date, $created_by);
            $stmt->execute();
            $notif_id = $conn->insert_id;
            $stmt->close();
        }

        // Insert targets
        if (empty($target_roles)) {
            $stmt = $conn->prepare("INSERT INTO notification_targets (notification_id, target_role, target_class_id) VALUES (?, 'all', ?)");
            $stmt->bind_param("ii", $notif_id, $target_class);
            $stmt->execute();
            $stmt->close();
        } else {
            $stmt = $conn->prepare("INSERT INTO notification_targets (notification_id, target_role, target_class_id) VALUES (?, ?, ?)");
            foreach ($target_roles as $role) {
                $stmt->bind_param("isi", $notif_id, $role, $target_class);
                $stmt->execute();
            }
            $stmt->close();
        }

        $conn->commit();
        $message = "Notification " . ($notif_id ? "updated" : "created") . " successfully!";
        $messageType = "success";
        logActivity($conn, $_SESSION['user_id'], ($notif_id ? "Updated" : "Created") . " notification: $title", 'notifications');
    } catch (Exception $e) {
        $conn->rollback();
        $message = "Error: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Handle Delete (Soft Delete)
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("UPDATE notifications SET status = 'inactive' WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $message = "Notification deactivated successfully!";
        $messageType = "success";
    }
    $stmt->close();
}

// Filtering and Searching
$where = "WHERE 1=1";
$params = [];
$types = "";

if (!empty($_GET['status'])) {
    $where .= " AND status = ?";
    $params[] = $_GET['status'];
    $types .= "s";
}
if (!empty($_GET['priority'])) {
    $where .= " AND priority = ?";
    $params[] = $_GET['priority'];
    $types .= "s";
}
if (!empty($_GET['search'])) {
    $searchTerm = "%" . $_GET['search'] . "%";
    $where .= " AND (title LIKE ? OR message LIKE ?)";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "ss";
}

// Fetch Classes for targeting
$classes = $conn->query("SELECT class_id, class_name, section FROM classes WHERE status = 'active' ORDER BY class_name");

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

$totalQuery = "SELECT COUNT(*) as total FROM notifications $where";
$stmt = $conn->prepare($totalQuery);
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$totalRows = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();
$totalPages = ceil($totalRows / $limit);

$query = "SELECT n.*, u.name as sender_name, 
          (SELECT GROUP_CONCAT(target_role) FROM notification_targets WHERE notification_id = n.id) as targets
          FROM notifications n 
          JOIN users u ON n.created_by = u.id 
          $where 
          ORDER BY n.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$notifications = $stmt->get_result();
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
        .notif-container { padding: 1.5rem; max-width: 1400px; margin: 0 auto; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
        .btn-new { background: var(--primary); color: white; padding: 0.75rem 1.5rem; border-radius: var(--radius); display: flex; align-items: center; gap: 0.5rem; font-weight: 600; cursor: pointer; border: none; }
        
        .filters-bar { background: var(--bg-card); padding: 1.25rem; border-radius: var(--radius-lg); border: 1px solid var(--border-color); margin-bottom: 1.5rem; display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap; }
        .filter-group { display: flex; flex-direction: column; gap: 0.5rem; }
        .filter-group label { font-size: 0.75rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; }
        
        .notif-table-card { background: var(--bg-card); border-radius: var(--radius-lg); border: 1px solid var(--border-color); overflow: hidden; box-shadow: var(--shadow-sm); }
        .notif-table { width: 100%; border-collapse: collapse; }
        .notif-table th { background: #f8fafc; padding: 1rem; text-align: left; font-size: 0.8125rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; border-bottom: 1px solid var(--border-color); }
        .notif-table td { padding: 1rem; border-bottom: 1px solid var(--border-color); vertical-align: middle; }
        
        .priority-badge { padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
        .priority-low { background: #f1f5f9; color: #64748b; }
        .priority-medium { background: #e0e7ff; color: #4338ca; }
        .priority-high { background: #ffedd5; color: #9a3412; }
        .priority-urgent { background: #fee2e2; color: #991b1b; }
        
        .status-badge { width: 10px; height: 10px; border-radius: 50%; display: inline-block; margin-right: 0.5rem; }
        .status-active { background: #10b981; box-shadow: 0 0 8px rgba(16, 185, 129, 0.5); }
        .status-inactive { background: #94a3b8; }
        
        .action-btns { display: flex; gap: 0.5rem; }
        .btn-icon { width: 32px; height: 32px; border-radius: 6px; display: flex; align-items: center; justify-content: center; border: 1px solid var(--border-color); background: var(--bg-surface); color: var(--text-muted); transition: all 0.2s; cursor: pointer; }
        .btn-icon:hover { background: #f1f5f9; color: var(--primary); border-color: var(--primary); }
        .btn-delete:hover { color: var(--danger); border-color: var(--danger); }

        /* Modal */
        .modal { display: none; position: fixed; z-index: 1001; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); backdrop-filter: blur(4px); }
        .modal-content { background: var(--bg-card); margin: 5vh auto; padding: 2rem; width: 90%; max-width: 800px; border-radius: var(--radius-lg); position: relative; max-height: 90vh; overflow-y: auto; color: var(--text-main); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .close { font-size: 1.5rem; cursor: pointer; color: var(--text-muted); }
        
        .target-roles-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 1rem; margin-top: 0.5rem; }
        .role-check { display: flex; align-items: center; gap: 0.5rem; cursor: pointer; padding: 0.5rem; border: 1px solid var(--border-color); border-radius: var(--radius); transition: all 0.2s; color: var(--text-main); }
        .role-check:hover { background: #f8fafc; }
        .role-check input { width: 16px; height: 16px; }

        .pagination { display: flex; justify-content: center; gap: 0.5rem; margin-top: 2rem; }
        .page-link { padding: 0.5rem 1rem; border: 1px solid var(--border-color); border-radius: var(--radius); text-decoration: none; color: var(--text-main); transition: all 0.2s; }
        .page-link.active { background: var(--primary); color: white; border-color: var(--primary); }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <div class="notif-container">
                <div class="page-header">
                    <div>
                        <h1 style="font-weight: 800; font-size: 1.75rem;">Announcement Center</h1>
                        <p class="text-muted">Create and manage announcements for students, teachers, and staff</p>
                    </div>
                    <button class="btn-new" onclick="openModal()">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                        New Announcement
                    </button>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>"><?php echo $message; ?></div>
                <?php endif; ?>

                <div class="filters-bar">
                    <form method="GET" style="display: flex; gap: 1rem; flex: 1; align-items: flex-end;">
                        <div class="filter-group" style="flex: 1;">
                            <label>Search</label>
                            <input type="text" name="search" value="<?php echo $_GET['search'] ?? ''; ?>" class="input-control" placeholder="Search title or content...">
                        </div>
                        <div class="filter-group">
                            <label>Status</label>
                            <select name="status" class="input-control">
                                <option value="">All Status</option>
                                <option value="active" <?php echo ($_GET['status'] ?? '') == 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo ($_GET['status'] ?? '') == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label>Priority</label>
                            <select name="priority" class="input-control">
                                <option value="">All Priority</option>
                                <option value="low" <?php echo ($_GET['priority'] ?? '') == 'low' ? 'selected' : ''; ?>>Low</option>
                                <option value="medium" <?php echo ($_GET['priority'] ?? '') == 'medium' ? 'selected' : ''; ?>>Medium</option>
                                <option value="high" <?php echo ($_GET['priority'] ?? '') == 'high' ? 'selected' : ''; ?>>High</option>
                                <option value="urgent" <?php echo ($_GET['priority'] ?? '') == 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                            </select>
                        </div>
                        <button type="submit" class="btn-icon" style="height: 45px; width: 45px; background: var(--primary); color: white; border: none;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        </button>
                        <a href="notifications.php" class="btn-icon" style="height: 45px; width: 45px;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                        </a>
                    </form>
                </div>

                <div class="notif-table-card">
                    <table class="notif-table">
                        <thead>
                            <tr>
                                <th>Notification</th>
                                <th>Targets</th>
                                <th>Priority</th>
                                <th>Date Range</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($n = $notifications->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight: 700; color: var(--text-main);"><?php echo htmlspecialchars($n['title']); ?></div>
                                        <div class="text-muted" style="font-size: 0.8rem;"><?php echo date('d M Y', strtotime($n['created_at'])); ?> • By <?php echo $n['sender_name']; ?></div>
                                    </td>
                                    <td>
                                        <?php 
                                        $t = explode(',', $n['targets'] ?? 'all');
                                        foreach ($t as $role) {
                                            echo '<span class="notif-audience" style="margin-right: 4px; padding: 2px 8px; font-size: 0.7rem;">' . ucfirst($role) . '</span>';
                                        }
                                        ?>
                                    </td>
                                    <td><span class="priority-badge priority-<?php echo $n['priority']; ?>"><?php echo ucfirst($n['priority']); ?></span></td>
                                    <td style="font-size: 0.85rem;">
                                        <?php echo date('d M', strtotime($n['start_date'])); ?> 
                                        <?php echo $n['end_date'] ? ' - ' . date('d M Y', strtotime($n['end_date'])) : ' (Always)'; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $n['status']; ?>"></span>
                                        <span style="font-size: 0.85rem; color: var(--text-muted);"><?php echo ucfirst($n['status']); ?></span>
                                    </td>
                                    <td>
                                        <div class="action-btns">
                                            <button class="btn-icon" onclick="editNotification(<?php echo htmlspecialchars(json_encode($n)); ?>)">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
                                            </button>
                                            <a href="?delete=<?php echo $n['id']; ?>" class="btn-icon btn-delete" onclick="return confirm('Deactivate this notification?')">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                            <?php if ($notifications->num_rows == 0): ?>
                                <tr><td colspan="6" style="text-align: center; padding: 3rem; color: var(--text-muted);">No notifications found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?page=<?php echo $i; ?>&search=<?php echo $_GET['search'] ?? ''; ?>&status=<?php echo $_GET['status'] ?? ''; ?>&priority=<?php echo $_GET['priority'] ?? ''; ?>" 
                               class="page-link <?php echo $page == $i ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- New/Edit Notification Modal -->
            <div id="notifModal" class="modal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 id="modalTitle" style="font-weight: 800;">Create Announcement</h2>
                        <span class="close" onclick="closeModal()">&times;</span>
                    </div>
                    <form method="POST">
                        <input type="hidden" name="notification_id" id="notifId">
                        
                        <div class="form-group" style="margin-bottom: 1.5rem; color: var(--text-main);">
                            <label>Title</label>
                            <input type="text" name="title" id="notifTitle" class="input-control" placeholder="Notification Title" required>
                        </div>

                        <div class="form-group" style="margin-bottom: 1.5rem;">
                            <label>Target Roles</label>
                            <div class="target-roles-grid">
                                <label class="role-check"><input type="checkbox" name="target_roles[]" value="admin"> Admin</label>
                                <label class="role-check"><input type="checkbox" name="target_roles[]" value="registrar"> Registrar</label>
                                <label class="role-check"><input type="checkbox" name="target_roles[]" value="teacher"> Teacher</label>
                                <label class="role-check"><input type="checkbox" name="target_roles[]" value="student"> Student</label>
                            </div>
                        </div>

                        <div class="form-row" style="display: flex; gap: 1rem; margin-bottom: 1.5rem;">
                            <div class="form-group" style="flex: 1;">
                                <label>Specific Class (Optional)</label>
                                <select name="target_class" id="notifClass" class="input-control">
                                    <option value="">All Classes</option>
                                    <?php while ($c = $classes->fetch_assoc()): ?>
                                        <option value="<?php echo $c['class_id']; ?>"><?php echo $c['class_name']; ?> - <?php echo $c['section']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group" style="flex: 1;">
                                <label>Priority</label>
                                <select name="priority" id="notifPriority" class="input-control">
                                    <option value="low">Low</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row" style="display: flex; gap: 1rem; margin-bottom: 1.5rem;">
                            <div class="form-group" style="flex: 1;">
                                <label>Start Date</label>
                                <input type="date" name="start_date" id="notifStart" class="input-control" value="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="form-group" style="flex: 1;">
                                <label>End Date (Optional)</label>
                                <input type="date" name="end_date" id="notifEnd" class="input-control">
                            </div>
                            <div class="form-group" style="flex: 1;">
                                <label>Status</label>
                                <select name="status" id="notifStatus" class="input-control">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 2rem;">
                            <label>Message Content</label>
                            <textarea name="content" id="notifContent" class="input-control" rows="6" placeholder="Write your announcement here..."></textarea>
                        </div>

                        <div style="display: flex; justify-content: flex-end; gap: 1rem;">
                            <button type="button" class="btn btn-outline" onclick="closeModal()" style="border: 1px solid var(--border-color); padding: 0.75rem 1.5rem; border-radius: var(--radius); cursor: pointer;">Cancel</button>
                            <button type="submit" name="save_notification" id="submitBtn" class="btn-new" style="padding: 0.75rem 2rem;">Broadcast Announcement</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script>
        function openModal() {
            document.getElementById('notifModal').style.display = 'block';
            document.getElementById('modalTitle').innerText = 'Create Announcement';
            document.getElementById('notifId').value = '';
            document.getElementById('submitBtn').name = 'save_notification';
            document.getElementById('submitBtn').innerText = 'Broadcast Announcement';
            // Reset fields
            document.getElementById('notifTitle').value = '';
            document.querySelectorAll('input[name="target_roles[]"]').forEach(c => c.checked = false);
            document.getElementById('notifContent').value = '';
        }

        function closeModal() {
            document.getElementById('notifModal').style.display = 'none';
        }

        function editNotification(n) {
            openModal();
            document.getElementById('modalTitle').innerText = 'Edit Announcement';
            document.getElementById('notifId').value = n.id;
            document.getElementById('notifTitle').value = n.title;
            document.getElementById('notifPriority').value = n.priority;
            document.getElementById('notifStatus').value = n.status;
            document.getElementById('notifStart').value = n.start_date;
            document.getElementById('notifEnd').value = n.end_date || '';
            document.getElementById('submitBtn').name = 'update_notification';
            document.getElementById('submitBtn').innerText = 'Update Announcement';

            const targets = n.targets ? n.targets.split(',') : [];
            document.querySelectorAll('input[name="target_roles[]"]').forEach(c => {
                c.checked = targets.includes(c.value) || targets.includes('all');
            });

            document.getElementById('notifContent').value = n.message;
        }

        window.onclick = function(event) {
            if (event.target == document.getElementById('notifModal')) closeModal();
        }
    </script>
</body>
</html>
