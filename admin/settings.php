<?php
include '../config/database.php';
include '../includes/functions.php';

requireLogin();

if ($_SESSION['role'] !== 'admin') {
    header("Location: /sch_erp/index.php");
    exit();
}

$page_title = "System Settings";
$message = '';
$messageType = '';

// Handle Settings Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_general'])) {
        foreach ($_POST['settings'] as $key => $value) {
            $stmt = $conn->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->bind_param("sss", $key, $value, $value);
            $stmt->execute();
            $stmt->close();
        }
        
        // Handle Logo Upload
        if (isset($_FILES['school_logo']) && $_FILES['school_logo']['error'] === 0) {
            $uploadDir = '../uploads/system';
            $errors = validateFileUpload($_FILES['school_logo'], ['jpg', 'jpeg', 'png'], 2097152);
            if (empty($errors)) {
                $logoName = saveUploadedFile($_FILES['school_logo'], $uploadDir);
                if ($logoName) {
                    $key = 'school_logo';
                    $stmt = $conn->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                    $stmt->bind_param("sss", $key, $logoName, $logoName);
                    $stmt->execute();
                    $stmt->close();
                }
            } else {
                $message = implode(", ", $errors);
                $messageType = 'error';
            }
        }
        
        if (empty($message)) {
            logActivity($conn, $_SESSION['user_id'], "Updated general system settings");
            $message = "Settings updated successfully!";
            $messageType = 'success';
        }
    }
    
    // Handle Password Change
    if (isset($_POST['change_password'])) {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        
        $user_id = $_SESSION['user_id'];
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if ($user['password'] !== $current) {
            $message = "Current password is incorrect.";
            $messageType = 'error';
        } elseif ($new !== $confirm) {
            $message = "New passwords do not match.";
            $messageType = 'error';
        } else {
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $new, $user_id);
            if ($stmt->execute()) {
                logActivity($conn, $user_id, "Changed admin password", 'security');
                $message = "Password updated successfully!";
                $messageType = 'success';
            } else {
                $message = "Failed to update password.";
                $messageType = 'error';
            }
            $stmt->close();
        }
    }
    
    // Handle Role Permissions Update
    if (isset($_POST['update_permissions'])) {
        $role_id = intval($_POST['role_id']);
        $permissions = $_POST['perms'] ?? [];
        
        // Clear existing permissions for this role
        $conn->query("DELETE FROM permissions WHERE role_id = $role_id");
        
        foreach ($permissions as $module => $actions) {
            $can_view = isset($actions['view']) ? 1 : 0;
            $can_add = isset($actions['add']) ? 1 : 0;
            $can_edit = isset($actions['edit']) ? 1 : 0;
            $can_delete = isset($actions['delete']) ? 1 : 0;
            
            $stmt = $conn->prepare("INSERT INTO permissions (role_id, module, can_view, can_add, can_edit, can_delete) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isiiii", $role_id, $module, $can_view, $can_add, $can_edit, $can_delete);
            $stmt->execute();
            $stmt->close();
        }
        
        logActivity($conn, $_SESSION['user_id'], "Updated permissions for role ID: $role_id");
        $message = "Permissions updated successfully!";
        $messageType = 'success';
    }
}

// Fetch all settings
$settingsResult = $conn->query("SELECT * FROM system_settings");
$settings = [];
while ($row = $settingsResult->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Fetch all roles
$rolesResult = $conn->query("SELECT * FROM roles ORDER BY id");
$roles = [];
while ($row = $rolesResult->fetch_assoc()) {
    $roles[] = $row;
}

// Define modules for permissions
$modules = ['students', 'teachers', 'classes', 'fees', 'attendance', 'exams', 'notifications', 'settings'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | School ERP</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
    <style>
        .settings-container { padding: 1.5rem; max-width: 1200px; margin: 0 auto; }
        
        .settings-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
        }

        .settings-tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            overflow-x: auto;
            padding-bottom: 0.5rem;
            scrollbar-width: none;
        }

        .tab-btn {
            padding: 0.75rem 1.5rem;
            background: white;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            font-weight: 600;
            color: var(--text-muted);
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .tab-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .tab-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
            box-shadow: 0 4px 10px rgba(99, 102, 241, 0.3);
        }

        .settings-content {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-sm);
            padding: 2rem;
        }

        .settings-pane {
            display: none;
        }

        .settings-pane.active {
            display: block;
            animation: fadeIn 0.4s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .settings-group {
            margin-bottom: 2.5rem;
        }

        .settings-group-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .settings-group-title::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border-color);
        }

        .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-group label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
        }

        .input-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            font-family: inherit;
            background: var(--bg-body);
            transition: all 0.2s;
        }

        .input-control:focus {
            outline: none;
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        /* Roles & Permissions Styling */
        .roles-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .role-item {
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            padding: 1rem;
            background: var(--bg-body);
            cursor: pointer;
            transition: all 0.2s;
        }

        .role-item:hover {
            border-color: var(--primary);
        }

        .role-item.selected {
            background: white;
            border-left: 4px solid var(--primary);
            box-shadow: var(--shadow-sm);
        }

        .permissions-grid {
            margin-top: 1.5rem;
            width: 100%;
            border-collapse: collapse;
        }

        .permissions-grid th, .permissions-grid td {
            padding: 0.75rem;
            text-align: center;
            border-bottom: 1px solid var(--border-color);
        }

        .permissions-grid th:first-child, .permissions-grid td:first-child {
            text-align: left;
            font-weight: 600;
        }

        .checkbox-custom {
            width: 18px;
            height: 18px;
            accent-color: var(--primary);
        }

        .btn-save {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 0.75rem 2rem;
            border-radius: var(--radius);
            border: none;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 1rem;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(99, 102, 241, 0.4);
        }

        .logo-preview {
            width: 120px;
            height: 120px;
            border: 2px dashed var(--border-color);
            border-radius: var(--radius);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            overflow: hidden;
            background: #fff;
        }

        .logo-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        /* Alert Styling */
        .alert {
            padding: 1rem;
            border-radius: var(--radius);
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

        @media (max-width: 768px) {
            .settings-grid { grid-template-columns: 1fr; }
            .form-row { flex-direction: column; }
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="app-content">
            <?php include '../includes/topbar.php'; ?>
            
            <div class="settings-container">
                <div class="settings-header">
                    <h1>System Settings</h1>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php if ($messageType === 'success'): ?>
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        <?php else: ?>
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
                        <?php endif; ?>
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <div class="settings-tabs">
                    <button class="tab-btn active" onclick="showTab('general')">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                        General
                    </button>
                    <button class="tab-btn" onclick="showTab('academic')">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                        Academic
                    </button>
                    <button class="tab-btn" onclick="showTab('security')">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        </svg>
                        Security
                    </button>
                    <button class="tab-btn" onclick="showTab('backup')">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
                        Data & Backup
                    </button>
                </div>

                <div class="settings-content">
                    <!-- General Settings Pane -->
                    <div id="general" class="settings-pane active">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="settings-group">
                                <h3 class="settings-group-title">School Information</h3>
                                <div class="settings-grid">
                                    <div class="form-group">
                                        <label>School Name</label>
                                        <input type="text" name="settings[school_name]" value="<?php echo $settings['school_name'] ?? ''; ?>" class="input-control">
                                    </div>
                                    <div class="form-group">
                                        <label>School Email</label>
                                        <input type="email" name="settings[school_email]" value="<?php echo $settings['school_email'] ?? ''; ?>" class="input-control">
                                    </div>
                                    <div class="form-group">
                                        <label>Phone Number</label>
                                        <input type="text" name="settings[school_phone]" value="<?php echo $settings['school_phone'] ?? ''; ?>" class="input-control">
                                    </div>
                                    <div class="form-group">
                                        <label>Address</label>
                                        <input type="text" name="settings[school_address]" value="<?php echo $settings['school_address'] ?? ''; ?>" class="input-control">
                                    </div>
                                </div>
                            </div>

                            <div class="settings-group">
                                <h3 class="settings-group-title">Branding</h3>
                                <div class="form-group">
                                    <label>School Logo</label>
                                    <div class="logo-preview">
                                        <?php if (isset($settings['school_logo'])): ?>
                                            <img src="../uploads/system/<?php echo $settings['school_logo']; ?>" alt="Logo">
                                        <?php else: ?>
                                            <span class="text-muted">No Logo</span>
                                        <?php endif; ?>
                                    </div>
                                    <input type="file" name="school_logo" class="input-control">
                                    <p class="text-muted" style="font-size: 0.75rem; margin-top: 0.5rem;">Recommended size: 200x200px. Max 2MB (JPG, PNG)</p>
                                </div>
                            </div>

                            <div class="settings-group">
                                <h3 class="settings-group-title">Localization</h3>
                                <div class="settings-grid">
                                    <div class="form-group">
                                        <label>Timezone</label>
                                        <select name="settings[timezone]" class="input-control">
                                            <option value="Asia/Kolkata" <?php echo ($settings['timezone'] ?? '') == 'Asia/Kolkata' ? 'selected' : ''; ?>>Asia/Kolkata (India)</option>
                                            <option value="UTC" <?php echo ($settings['timezone'] ?? '') == 'UTC' ? 'selected' : ''; ?>>UTC</option>
                                            <option value="America/New_York" <?php echo ($settings['timezone'] ?? '') == 'America/New_York' ? 'selected' : ''; ?>>Eastern Time (US)</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>Date Format</label>
                                        <select name="settings[date_format]" class="input-control">
                                            <option value="d-m-Y" <?php echo ($settings['date_format'] ?? '') == 'd-m-Y' ? 'selected' : ''; ?>>DD-MM-YYYY</option>
                                            <option value="m/d/Y" <?php echo ($settings['date_format'] ?? '') == 'm/d/Y' ? 'selected' : ''; ?>>MM/DD/YYYY</option>
                                            <option value="Y-m-d" <?php echo ($settings['date_format'] ?? '') == 'Y-m-d' ? 'selected' : ''; ?>>YYYY-MM-DD</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" name="save_general" class="btn-save">Save General Settings</button>
                        </form>
                    </div>

                    <!-- Academic Settings Pane -->
                    <div id="academic" class="settings-pane">
                        <form method="POST">
                            <div class="settings-group">
                                <h3 class="settings-group-title">Session Configuration</h3>
                                <div class="settings-grid">
                                    <div class="form-group">
                                        <label>Current Academic Year</label>
                                        <input type="text" name="settings[academic_year]" value="<?php echo $settings['academic_year'] ?? '2026-27'; ?>" class="input-control" placeholder="e.g., 2026-27">
                                    </div>
                                    <div class="form-group">
                                        <label>Current Term/Session</label>
                                        <select name="settings[current_term]" class="input-control">
                                            <option value="1" <?php echo ($settings['current_term'] ?? '') == '1' ? 'selected' : ''; ?>>First Term</option>
                                            <option value="2" <?php echo ($settings['current_term'] ?? '') == '2' ? 'selected' : ''; ?>>Second Term</option>
                                            <option value="3" <?php echo ($settings['current_term'] ?? '') == '3' ? 'selected' : ''; ?>>Final Term</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="settings-group">
                                <h3 class="settings-group-title">Module Control</h3>
                                <div class="settings-grid">
                                    <div class="form-group" style="display: flex; align-items: center; gap: 1rem;">
                                        <input type="checkbox" name="settings[enable_exams]" value="1" <?php echo ($settings['enable_exams'] ?? '1') == '1' ? 'checked' : ''; ?> class="checkbox-custom">
                                        <label style="margin-bottom: 0;">Enable Examination Module</label>
                                    </div>
                                    <div class="form-group" style="display: flex; align-items: center; gap: 1rem;">
                                        <input type="checkbox" name="settings[enable_library]" value="1" <?php echo ($settings['enable_library'] ?? '0') == '1' ? 'checked' : ''; ?> class="checkbox-custom">
                                        <label style="margin-bottom: 0;">Enable Library Management</label>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" name="save_general" class="btn-save">Save Academic Settings</button>
                        </form>
                    </div>

                    <!-- Security Pane -->
                    <div id="security" class="settings-pane">
                        <div class="settings-group">
                            <h3 class="settings-group-title">Change Administrative Password</h3>
                            <form method="POST" style="max-width: 500px;">
                                <div class="form-group">
                                    <label>Current Password</label>
                                    <input type="password" name="current_password" required class="input-control">
                                </div>
                                <div class="form-group">
                                    <label>New Password</label>
                                    <input type="password" name="new_password" required class="input-control">
                                </div>
                                <div class="form-group">
                                    <label>Confirm New Password</label>
                                    <input type="password" name="confirm_password" required class="input-control">
                                </div>
                                <button type="submit" name="change_password" class="btn-save">Update Password</button>
                            </form>
                        </div>
                    </div>

                    <!-- Backup Pane -->
                    <div id="backup" class="settings-pane">
                        <div class="settings-group">
                            <h3 class="settings-group-title">Database Management</h3>
                            <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                                <div style="flex: 1; min-width: 250px; background: var(--bg-body); padding: 1.5rem; border-radius: var(--radius); border: 1px solid var(--border-color);">
                                    <h4 style="margin-bottom: 0.5rem;">Manual Backup</h4>
                                    <p class="text-muted" style="font-size: 0.85rem; margin-bottom: 1rem;">Generate a full SQL backup of your database. Recommended before updates.</p>
                                    <a href="backup-db.php" class="btn-save" style="display: inline-block; text-decoration: none; font-size: 0.85rem;">Download Backup (.sql)</a>
                                </div>
                                <div style="flex: 1; min-width: 250px; background: var(--bg-body); padding: 1.5rem; border-radius: var(--radius); border: 1px solid var(--border-color);">
                                    <h4 style="margin-bottom: 0.5rem;">Export Data</h4>
                                    <p class="text-muted" style="font-size: 0.85rem; margin-bottom: 1rem;">Export system records to CSV format for external use.</p>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <a href="export-data.php?type=students" class="btn-outline" style="padding: 0.5rem; font-size: 0.75rem;">Students</a>
                                        <a href="export-data.php?type=teachers" class="btn-outline" style="padding: 0.5rem; font-size: 0.75rem;">Teachers</a>
                                        <a href="export-data.php?type=fees" class="btn-outline" style="padding: 0.5rem; font-size: 0.75rem;">Fees</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="settings-group">
                            <h3 class="settings-group-title">System Health</h3>
                            <p class="text-muted">Database Server: MySQL 8.0+</p>
                            <p class="text-muted">PHP Version: <?php echo phpversion(); ?></p>
                            <p class="text-muted">Max Upload Size: <?php echo ini_get('upload_max_filesize'); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        function showTab(tabId) {
            // Update Tab Buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.currentTarget.classList.add('active');

            // Update Tab Panes
            document.querySelectorAll('.settings-pane').forEach(pane => {
                pane.classList.remove('active');
            });
            document.getElementById(tabId).classList.add('active');
        }

        function selectRole(roleId, roleName, element) {
            // Update selection UI
            document.querySelectorAll('.role-item').forEach(item => {
                item.classList.remove('selected');
            });
            element.classList.add('selected');

            document.getElementById('currentRoleName').textContent = roleName.charAt(0).toUpperCase() + roleName.slice(1);
            document.getElementById('permRoleId').value = roleId;

            // Admin role is read-only
            if (roleName === 'admin') {
                document.getElementById('savePermsBtn').disabled = true;
                document.querySelectorAll('.permissions-grid input').forEach(cb => {
                    cb.checked = true;
                    cb.disabled = true;
                });
            } else {
                document.getElementById('savePermsBtn').disabled = false;
                document.querySelectorAll('.permissions-grid input').forEach(cb => {
                    cb.disabled = false;
                    // Logic to fetch actual permissions via AJAX would go here
                    // For now, let's just clear them or set some defaults
                    cb.checked = false;
                });
            }
        }
    </script>
</body>
</html>
