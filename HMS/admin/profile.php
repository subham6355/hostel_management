<?php
/**
 * Admin Profile & Password Management
 */
require_once __DIR__ . '/../config/database.php';
require_admin_login();

$db = get_db();
$admin_id = $_SESSION['admin_id'];
$errors = [];
$success = false;

$stmt = $db->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($full_name)) $errors[] = 'Full name is required.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email address is required.';

    // If changing password
    if (!empty($new_password)) {
        if (empty($current_password)) {
            $errors[] = 'Please enter your current password to set a new password.';
        } elseif (!password_verify($current_password, $admin['password'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($new_password) < 4) {
            $errors[] = 'New password must be at least 4 characters long.';
        } elseif ($new_password !== $confirm_password) {
            $errors[] = 'New password and confirmation do not match.';
        }
    }

    if (empty($errors)) {
        try {
            if (!empty($new_password)) {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $upd = $db->prepare("UPDATE admins SET full_name = ?, email = ?, phone = ?, password = ? WHERE id = ?");
                $upd->execute([$full_name, $email, $phone, $hashed, $admin_id]);
            } else {
                $upd = $db->prepare("UPDATE admins SET full_name = ?, email = ?, phone = ? WHERE id = ?");
                $upd->execute([$full_name, $email, $phone, $admin_id]);
            }

            $_SESSION['admin_name'] = $full_name;
            $_SESSION['admin_email'] = $email;

            set_flash('success', 'Profile and account settings updated successfully.');
            header('Location: ' . base_url('admin/profile.php'));
            exit;
        } catch (Exception $e) {
            $errors[] = 'Error updating profile: ' . $e->getMessage();
        }
    }
}

$page_title = 'Admin Profile Settings';
require_once __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 720px; margin: 0 auto;">
    <div class="card">
        <div class="card-header">
            <div class="card-title">🛡️ Administrator Profile & Security</div>
        </div>
        <div class="card-body">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul style="margin-left: 20px;">
                        <?php foreach ($errors as $err): ?>
                            <li><?php echo htmlspecialchars($err); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>">
                <h4 style="font-size: 15px; margin-bottom: 16px; color: var(--primary); border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">
                    Personal Profile
                </h4>

                <div class="form-group">
                    <label class="form-label" for="username">Username (Login Handle)</label>
                    <input type="text" id="username" class="form-control" value="<?php echo htmlspecialchars($admin['username']); ?>" disabled style="background-color: #f1f5f9; cursor: not-allowed;">
                    <div class="form-hint">Username cannot be changed.</div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="full_name">Full Name <span class="required">*</span></label>
                    <input type="text" id="full_name" name="full_name" class="form-control" required
                           value="<?php echo htmlspecialchars($_POST['full_name'] ?? $admin['full_name']); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Email Address <span class="required">*</span></label>
                    <input type="email" id="email" name="email" class="form-control" required
                           value="<?php echo htmlspecialchars($_POST['email'] ?? $admin['email']); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="phone">Contact Phone</label>
                    <input type="tel" id="phone" name="phone" class="form-control"
                           value="<?php echo htmlspecialchars($_POST['phone'] ?? $admin['phone']); ?>">
                </div>

                <h4 style="font-size: 15px; margin: 28px 0 16px; color: var(--primary); border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">
                    Change Admin Password (Optional)
                </h4>

                <div class="form-group">
                    <label class="form-label" for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" class="form-control" placeholder="Enter current password if changing">
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label" for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" class="form-control" placeholder="Enter new password">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Re-type new password">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        ✓ Save Changes
                    </button>
                    <a href="<?php echo base_url('admin/dashboard.php'); ?>" class="btn btn-secondary">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
