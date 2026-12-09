<?php
/**
 * Unified Login Page for Admin & Student
 * Uses PHP Sessions and Prepared Statements with Password Hashing
 */
require_once __DIR__ . '/config/database.php';

// If already logged in, redirect
if (is_admin_logged_in()) {
    header('Location: ' . base_url('admin/dashboard.php'));
    exit;
} elseif (is_student_logged_in()) {
    header('Location: ' . base_url('student/dashboard.php'));
    exit;
}

$error = '';
$selected_role = isset($_GET['role']) && $_GET['role'] === 'student' ? 'student' : 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = sanitize($_POST['role'] ?? 'admin');
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $selected_role = ($role === 'student') ? 'student' : 'admin';

    if (empty($username) || empty($password)) {
        $error = 'Please enter both your identifier and password.';
    } else {
        $db = get_db();

        if ($role === 'admin') {
            // Check Admin Login (by username OR email)
            $stmt = $db->prepare("SELECT * FROM admins WHERE username = ? OR email = ? LIMIT 1");
            $stmt->execute([$username, $username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                // Set Admin Session
                $_SESSION['user_type'] = 'admin';
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['admin_name'] = $admin['full_name'];
                $_SESSION['admin_email'] = $admin['email'];

                set_flash('success', 'Welcome back, ' . htmlspecialchars($admin['full_name']) . '!');
                header('Location: ' . base_url('admin/dashboard.php'));
                exit;
            } else {
                $error = 'Invalid admin username/email or password.';
            }
        } else {
            // Check Student Login (by student_id_no OR email)
            $stmt = $db->prepare("SELECT * FROM students WHERE (student_id_no = ? OR email = ?) AND status = 'Active' LIMIT 1");
            $stmt->execute([$username, $username]);
            $student = $stmt->fetch();

            if ($student && password_verify($password, $student['password'])) {
                // Set Student Session
                $_SESSION['user_type'] = 'student';
                $_SESSION['student_id'] = $student['id'];
                $_SESSION['student_id_no'] = $student['student_id_no'];
                $_SESSION['student_name'] = $student['full_name'];
                $_SESSION['student_email'] = $student['email'];

                set_flash('success', 'Welcome, ' . htmlspecialchars($student['full_name']) . '!');
                header('Location: ' . base_url('student/dashboard.php'));
                exit;
            } else {
                $error = 'Invalid Student ID/email or password, or account is inactive.';
            }
        }
    }
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Hostel Management System</title>
    <link rel="stylesheet" href="<?php echo base_url('css/style.css'); ?>">
</head>
<body class="login-body">

    <div class="login-card">
        <div class="login-header">
            <div class="login-brand-icon">🏠</div>
            <h2 id="login-role-title"><?php echo ($selected_role === 'student') ? 'Student Login' : 'Admin Login'; ?></h2>
            <p>Hostel Management System</p>
        </div>

        <!-- Role Switcher Tabs -->
        <div class="login-tabs">
            <div class="login-tab <?php echo ($selected_role === 'admin') ? 'active' : ''; ?>" id="tab-admin" onclick="switchLoginRole('admin')">
                🛡️ Admin Portal
            </div>
            <div class="login-tab <?php echo ($selected_role === 'student') ? 'active' : ''; ?>" id="tab-student" onclick="switchLoginRole('student')">
                🎓 Student Portal
            </div>
        </div>

        <div class="login-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?php echo htmlspecialchars($flash['type']); ?>">
                    <span><?php echo htmlspecialchars($flash['message']); ?></span>
                    <button type="button" class="alert-close">&times;</button>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <span><?php echo htmlspecialchars($error); ?></span>
                    <button type="button" class="alert-close">&times;</button>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" id="loginForm">
                <input type="hidden" name="role" id="user_role" value="<?php echo htmlspecialchars($selected_role); ?>">

                <div class="form-group">
                    <label class="form-label" id="user-input-label" for="username">
                        <?php echo ($selected_role === 'student') ? 'Student ID or Email' : 'Username or Email'; ?>
                    </label>
                    <input type="text" 
                           id="username" 
                           name="username" 
                           class="form-control" 
                           placeholder="<?php echo ($selected_role === 'student') ? 'e.g. STU-2024-001 or rahul@hostel.com' : 'e.g. admin or admin@hostel.com'; ?>"
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                           required 
                           autofocus>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           class="form-control" 
                           placeholder="Enter your password" 
                           required>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px; padding: 12px;">
                    Log In to Account
                </button>
            </form>

            <div style="text-align: center; margin-top: 24px; font-size: 13px;">
                <a href="<?php echo base_url('index.php'); ?>" style="color: var(--text-muted);">
                    &larr; Back to Home
                </a>
            </div>
        </div>
    </div>

    <script src="<?php echo base_url('js/script.js'); ?>"></script>
</body>
</html>
