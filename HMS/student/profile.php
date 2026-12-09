<?php
/**
 * Student Profile & Password Settings
 */
require_once __DIR__ . '/../config/database.php';
require_student_login();

$db = get_db();
$student_id = $_SESSION['student_id'];
$errors = [];

$stmt = $db->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = sanitize($_POST['phone'] ?? '');
    $emergency_contact = sanitize($_POST['emergency_contact'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($phone)) $errors[] = 'Contact phone number is required.';

    // If changing password
    if (!empty($new_password)) {
        if (empty($current_password)) {
            $errors[] = 'Please provide your current password to set a new password.';
        } elseif (!password_verify($current_password, $student['password'])) {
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
                $upd = $db->prepare("
                    UPDATE students 
                    SET phone = ?, emergency_contact = ?, address = ?, password = ? 
                    WHERE id = ?
                ");
                $upd->execute([$phone, $emergency_contact, $address, $hashed, $student_id]);
            } else {
                $upd = $db->prepare("
                    UPDATE students 
                    SET phone = ?, emergency_contact = ?, address = ? 
                    WHERE id = ?
                ");
                $upd->execute([$phone, $emergency_contact, $address, $student_id]);
            }

            set_flash('success', 'Profile and contact information updated successfully.');
            header('Location: ' . base_url('student/profile.php'));
            exit;
        } catch (Exception $e) {
            $errors[] = 'Error updating profile: ' . $e->getMessage();
        }
    }
}

$page_title = 'My Profile Settings';
require_once __DIR__ . '/../includes/student_header.php';
?>

<div style="max-width: 760px; margin: 0 auto;">
    <div class="card">
        <div class="card-header">
            <div class="card-title">🎓 Student Resident Profile & Security</div>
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

            <!-- Non-editable academic info box -->
            <div style="background-color: #f8fafc; padding: 18px; border-radius: var(--radius); margin-bottom: 24px; border: 1px solid var(--border-color);">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; font-size: 13px;">
                    <div>
                        <div style="color: var(--text-muted); text-transform: uppercase; font-size: 11px;">Student Roll / ID</div>
                        <strong style="font-size: 15px; color: var(--primary);"><?php echo htmlspecialchars($student['student_id_no']); ?></strong>
                    </div>
                    <div>
                        <div style="color: var(--text-muted); text-transform: uppercase; font-size: 11px;">Full Name</div>
                        <strong style="font-size: 15px;"><?php echo htmlspecialchars($student['full_name']); ?></strong>
                    </div>
                    <div>
                        <div style="color: var(--text-muted); text-transform: uppercase; font-size: 11px;">Registered Email</div>
                        <strong><?php echo htmlspecialchars($student['email']); ?></strong>
                    </div>
                    <div>
                        <div style="color: var(--text-muted); text-transform: uppercase; font-size: 11px;">Gender & DOB</div>
                        <strong><?php echo htmlspecialchars($student['gender']); ?>, <?php echo format_date($student['dob']); ?></strong>
                    </div>
                </div>
            </div>

            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>">
                <h4 style="font-size: 15px; margin-bottom: 16px; color: var(--primary); border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">
                    1. Contact Details
                </h4>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label" for="phone">My Phone Number <span class="required">*</span></label>
                        <input type="tel" id="phone" name="phone" class="form-control" required
                               value="<?php echo htmlspecialchars($_POST['phone'] ?? $student['phone']); ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="emergency_contact">Emergency Contact Number</label>
                        <input type="tel" id="emergency_contact" name="emergency_contact" class="form-control"
                               value="<?php echo htmlspecialchars($_POST['emergency_contact'] ?? $student['emergency_contact']); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="guardian_name">Parent / Guardian Name</label>
                    <input type="text" id="guardian_name" class="form-control" value="<?php echo htmlspecialchars($student['guardian_name'] ?? ''); ?>" disabled style="background-color: #f1f5f9; cursor: not-allowed;">
                    <div class="form-hint">Contact warden office to modify registered guardian name.</div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="address">Permanent Address</label>
                    <textarea id="address" name="address" class="form-control" rows="2"><?php echo htmlspecialchars($_POST['address'] ?? $student['address']); ?></textarea>
                </div>

                <h4 style="font-size: 15px; margin: 28px 0 16px; color: var(--primary); border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">
                    2. Change Account Password (Optional)
                </h4>

                <div class="form-group">
                    <label class="form-label" for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" class="form-control" placeholder="Enter current password if changing">
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label" for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" class="form-control" placeholder="Enter new password (min 4 chars)">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Re-type new password">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        ✓ Save Profile Information
                    </button>
                    <a href="<?php echo base_url('student/dashboard.php'); ?>" class="btn btn-secondary">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/student_footer.php'; ?>
