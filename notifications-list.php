<?php
include 'config/database.php';
include 'includes/functions.php';

requireLogin();

$page_title = "Notifications List";
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Get student class if applicable
$class_id = null;
if ($role === 'student') {
    $stmt = $conn->prepare("SELECT class_id FROM students WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $class_id = $res['class_id'] ?? null;
    $stmt->close();
}

// Mark as read if ID provided
if (isset($_GET['id'])) {
    $notif_id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT notification_id FROM notification_reads WHERE notification_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notif_id, $user_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        $stmt->close();
        $stmt = $conn->prepare("INSERT INTO notification_reads (notification_id, user_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $notif_id, $user_id);
        $stmt->execute();
    }
    $stmt->close();
}

// Fetch all applicable notifications
$query = "SELECT n.*, u.name as sender_name,
          (SELECT COUNT(*) FROM notification_reads WHERE notification_id = n.id AND user_id = ?) as is_read
          FROM notifications n
          JOIN notification_targets nt ON n.id = nt.notification_id
          JOIN users u ON n.created_by = u.id
          WHERE n.status = 'active'
          AND (n.start_date <= CURDATE() OR n.start_date IS NULL)
          AND (n.end_date >= CURDATE() OR n.end_date IS NULL)
          AND (nt.target_role = ? OR nt.target_role = 'all')
          AND (nt.target_class_id = ? OR nt.target_class_id IS NULL)
          ORDER BY n.priority = 'urgent' DESC, n.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("isi", $user_id, $role, $class_id);
$stmt->execute();
$notifications = $stmt->get_result();
$stmt->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Notifications | School ERP</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
    <style>
        .notif-container { padding: 2rem; max-width: 1000px; margin: 0 auto; }
        .notif-card { background: var(--bg-card); border-radius: var(--radius-lg); border: 1px solid var(--border-color); box-shadow: var(--shadow-sm); overflow: hidden; margin-bottom: 2rem; }
        .notif-list-item { padding: 1.5rem; border-bottom: 1px solid var(--border-color); transition: all 0.2s; position: relative; cursor: pointer; text-decoration: none; display: block; }
        .notif-list-item:last-child { border-bottom: none; }
        .notif-list-item:hover { background: var(--bg-surface-strong); }
        .notif-list-item.unread { border-left: 4px solid var(--primary); background: rgba(34, 197, 94, 0.05); }
        
        .notif-meta { display: flex; justify-content: space-between; margin-bottom: 0.5rem; }
        .notif-badge { padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; }
        .notif-msg { color: var(--text-muted); font-size: 0.95rem; line-height: 1.6; margin-top: 1rem; display: none; }
        .notif-list-item.active .notif-msg { display: block; }
        
        .priority-urgent { color: var(--text-danger-dark); border: 1px solid var(--border-color); background: var(--bg-danger-light); }
        .priority-high { color: var(--text-warning-dark); border: 1px solid var(--border-color); background: var(--bg-warning-light); }
        .priority-medium { color: var(--text-success-dark); border: 1px solid var(--border-color); background: var(--bg-success-light); }
        
        .unread-dot { width: 8px; height: 8px; background: var(--primary); border-radius: 50%; display: inline-block; margin-right: 0.5rem; }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include 'includes/sidebar.php'; ?>
        <main class="app-content">
            <?php include 'includes/topbar.php'; ?>
            
            <div class="notif-container">
                <div style="margin-bottom: 2rem;">
                    <h1 style="font-weight: 800;">My Notifications</h1>
                    <p class="text-muted">Stay updated with the latest school announcements</p>
                </div>

                <div class="notif-card">
                    <?php if ($notifications->num_rows > 0): ?>
                        <?php while ($n = $notifications->fetch_assoc()): ?>
                            <div class="notif-list-item <?php echo $n['is_read'] == 0 ? 'unread' : ''; ?> <?php echo (isset($_GET['id']) && $_GET['id'] == $n['id']) ? 'active' : ''; ?>" id="notif-<?php echo $n['id']; ?>" onclick="viewNotif(<?php echo $n['id']; ?>)">
                                <div class="notif-meta">
                                    <div style="display: flex; align-items: center;">
                                        <?php if ($n['is_read'] == 0): ?><span class="unread-dot"></span><?php endif; ?>
                                        <span class="notif-badge priority-<?php echo $n['priority']; ?>"><?php echo $n['priority']; ?></span>
                                    </div>
                                    <span style="font-size: 0.75rem; color: var(--text-muted);"><?php echo date('d M Y, H:i', strtotime($n['created_at'])); ?></span>
                                </div>
                                <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--text-main);"><?php echo htmlspecialchars($n['title']); ?></h3>
                                <div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem;">By <?php echo $n['sender_name']; ?></div>
                                <div class="notif-msg">
                                    <?php echo nl2br(htmlspecialchars($n['message'])); ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div style="padding: 4rem; text-align: center; color: var(--text-muted);">
                            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 1rem; opacity: 0.3;"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                            <p>You have no notifications at the moment.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script>
        function viewNotif(id) {
            const item = document.getElementById('notif-' + id);
            item.classList.toggle('active');
            
            if (item.classList.contains('unread')) {
                // Mark as read via AJAX
                fetch('/sch_erp/api/notifications-api.php?action=mark_read', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'notification_id=' + id
                }).then(() => {
                    item.classList.remove('unread');
                    const dot = item.querySelector('.unread-dot');
                    if (dot) dot.remove();
                    // Update topbar count
                    if (typeof updateUnreadCount === 'function') updateUnreadCount();
                });
            }
        }
    </script>
</body>
</html>
