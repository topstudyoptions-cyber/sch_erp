<?php
// Notification Panel Component
// Reusable across all role dashboards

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

// Fetch 5 latest active notifications for this user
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
          ORDER BY n.priority = 'urgent' DESC, n.created_at DESC LIMIT 5";

$stmt = $conn->prepare($query);
$stmt->bind_param("isi", $user_id, $role, $class_id);
$stmt->execute();
$panel_notifications = $stmt->get_result();
$stmt->close();
?>

<div class="dashboard-card">
    <div class="dashboard-card-header">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
        <h2>Latest Announcements</h2>
    </div>
    <div class="dashboard-card-body" style="padding: 0;">
        <div class="panel-notif-list">
            <?php if ($panel_notifications->num_rows > 0): ?>
                <?php while ($n = $panel_notifications->fetch_assoc()): ?>
                    <a href="/sch_erp/notifications-list.php?id=<?php echo $n['id']; ?>" class="panel-notif-item <?php echo $n['is_read'] == 0 ? 'unread' : ''; ?>">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.25rem;">
                            <span class="panel-notif-title"><?php echo htmlspecialchars($n['title']); ?></span>
                            <span class="panel-notif-time"><?php echo date('d M', strtotime($n['created_at'])); ?></span>
                        </div>
                        <div style="font-size: 0.75rem; color: var(--text-muted);">
                            <span class="priority-dot priority-<?php echo $n['priority']; ?>"></span>
                            <?php echo ucfirst($n['priority']); ?> • From <?php echo $n['sender_name']; ?>
                        </div>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="padding: 2rem; text-align: center; color: var(--text-muted); font-size: 0.85rem;">
                    No active announcements.
                </div>
            <?php endif; ?>
        </div>
        <a href="/sch_erp/notifications-list.php" class="panel-view-all">View All Notifications</a>
    </div>
</div>

<style>
    .panel-notif-list { display: flex; flex-direction: column; }
    .panel-notif-item { padding: 1rem 1.5rem; border-bottom: 1px solid var(--border-color); text-decoration: none; transition: background 0.2s; border-left: 3px solid transparent; }
    .panel-notif-item:hover { background: #f8fafc; }
    .panel-notif-item.unread { border-left-color: var(--primary); background: rgba(99, 102, 241, 0.02); }
    .panel-notif-title { font-weight: 600; color: var(--text-main); font-size: 0.9rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 200px; }
    .panel-notif-time { font-size: 0.75rem; color: var(--text-muted); }
    .panel-view-all { display: block; padding: 0.875rem; text-align: center; font-size: 0.85rem; font-weight: 600; color: var(--primary); text-decoration: none; background: #f8fafc; transition: background 0.2s; }
    .panel-view-all:hover { background: #f1f5f9; }
    .priority-dot { width: 6px; height: 6px; border-radius: 50%; display: inline-block; margin-right: 4px; }
    .priority-urgent .priority-dot { background: #ef4444; }
    .priority-high .priority-dot { background: #f59e0b; }
    .priority-medium .priority-dot { background: #6366f1; }
    .priority-low .priority-dot { background: #94a3b8; }
</style>
