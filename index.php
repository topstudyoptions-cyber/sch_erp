<?php
include 'config/database.php';
include 'includes/functions.php';

// Redirect if already logged in
redirectIfLoggedIn();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $emailOrUsername = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Validation
    if (empty($emailOrUsername) || empty($password)) {
        $error = "Email/Username and Password are required";
    } else {
        // Query user from database (Allowing active and inactive for now, will verify student status below)
        $stmt = $conn->prepare("SELECT id, name, email, password, role, status, theme_preference FROM users WHERE email = ? OR name = ?");
        $stmt->bind_param("ss", $emailOrUsername, $emailOrUsername);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // Verify password
            if ($password === $user['password']) {
                // Check account status (Only active users can login, except students who might be inactive if transferred)
                if ($user['status'] !== 'active' && $user['role'] !== 'student') {
                    $error = "This account has been deactivated.";
                } else {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['name'] = $user['name'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['theme_preference'] = $user['theme_preference'] ?? 'light';
                    $_SESSION['login_time'] = time();
                    
                    logActivity($conn, $user['id'], "User logged in");
                    
                    $redirects = [
                        'admin' => '/sch_erp/admin/dashboard.php',
                        'registrar' => '/sch_erp/registrar/dashboard.php',
                        'teacher' => '/sch_erp/teacher/dashboard.php',
                        'student' => '/sch_erp/student/dashboard.php'
                    ];
                    
                    header("Location: " . ($redirects[$user['role']] ?? '/sch_erp/index.php'));
                    exit();
                }
            } else {
                $error = "Invalid email/username or password";
            }
        } else {
            $error = "Invalid email/username or password";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | School ERP Premium</title>
    <link rel="stylesheet" href="/sch_erp/assets/css/style.css">
    <script defer src="/sch_erp/assets/js/theme.js"></script>
</head>
<body class="login-page">
    <div class="login-box animate-up">
        <div class="login-header">
            <div class="brand-logo" style="margin: 0 auto 1.5rem; width: 64px; height: 64px; background: linear-gradient(135deg, var(--primary), var(--secondary)); display: flex; align-items: center; justify-content: center; border-radius: 1.25rem; box-shadow: 0 8px 16px rgba(99, 102, 241, 0.3);">
                <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: white;"><path d="m4 6 8-4 8 4v10l-8 4-8-4V6Z"/><path d="m12 10 4 2v4l-4 2-4-2v-4l4-2Z"/><path d="M12 22v-6"/><path d="M12 2v4"/></svg>
            </div>
            <h1>Welcome Back</h1>
            <p>Enter your credentials to access the portal</p>
        </div>
        
        <?php if (!empty($error)): ?>
            <div style="background: rgba(239, 68, 68, 0.1); color: #ef4444; padding: 1rem; border-radius: 0.5rem; margin-bottom: 1.5rem; font-size: 0.875rem; border: 1px solid rgba(239, 68, 68, 0.2); text-align: center; display: flex; align-items: center; justify-content: center; gap: 0.5rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Email or Username</label>
                <input type="text" name="email" class="input-control" placeholder="admin@school.com" required autofocus>
            </div>
            
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="input-control" placeholder="••••••••" required>
            </div>



            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 1rem; font-size: 1rem;">
                Sign In to Portal
            </button>
        </form>

        <div style="margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid var(--border-color); font-size: 0.75rem; color: var(--text-muted); text-align: center;">
            <p>Demo Password: <strong>Admin@123</strong></p>
        </div>
    </div>
</body>
</html>
