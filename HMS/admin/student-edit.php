<?php
/**
 * Edit Student Details
 */
require_once __DIR__ . '/../config/database.php';
require_admin_login();

$db = get_db();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $db->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    set_flash('danger', 'Student record not found.');
    header('Location: ' . base_url('admin/students.php'));
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id_no = sanitize($_POST['student_id_no'] ?? '');
    $full_name = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    $phone = sanitize($_POST['phone'] ?? '');
    $gender = sanitize($_POST['gender'] ?? 'Male');
    $dob = sanitize($_POST['dob'] ?? null);
    $guardian_name = sanitize($_POST['guardian_name'] ?? '');
    $emergency_contact = sanitize($_POST['emergency_contact'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $status = sanitize($_POST['status'] ?? 'Active');

    // Validation
    if (empty($student_id_no)) $errors[] = 'Student ID / Registration number is required.';
    if (empty($full_name)) $errors[] = 'Full name is required.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
    if (empty($phone)) $errors[] = 'Phone number is required.';

    // Check unique student_id_no & email excluding this student
    if (empty($errors)) {
        $chk = $db->prepare("SELECT id FROM students WHERE (student_id_no = ? OR email = ?) AND id != ? LIMIT 1");
        $chk->execute([$student_id_no, $email, $id]);
        if ($chk->fetch()) {
            $errors[] = 'Another student with this Student ID or Email already exists.';
        }
    }

    if (empty($errors)) {
        try {
            if (!empty($new_password)) {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $update = $db->prepare("
                    UPDATE students 
                    SET student_id_no = ?, full_name = ?, email = ?, password = ?, phone = ?, gender = ?, dob = ?, guardian_name = ?, emergency_contact = ?, address = ?, status = ?
                    WHERE id = ?
                ");
                $update->execute([
                    $student_id_no, $full_name, $email, $hashed, $phone, $gender, !empty($dob)?$dob:null, $guardian_name, $emergency_contact, $address, $status, $id
                ]);
            } else {
                $update = $db->prepare("
                    UPDATE students 
                    SET student_id_no = ?, full_name = ?, email = ?, phone = ?, gender = ?, dob = ?, guardian_name = ?, emergency_contact = ?, address = ?, status = ?
                    WHERE id = ?
                ");
                $update->execute([
                    $student_id_no, $full_name, $email, $phone, $gender, !empty($dob)?$dob:null, $guardian_name, $emergency_contact, $address, $status, $id
                ]);
            }

            set_flash('success', 'Student details updated successfully.');
            header('Location: ' . base_url('admin/student-view.php?id=' . $id));
            exit;
        } catch (Exception $e) {
            $errors[] = 'Error updating record: ' . $e->getMessage();
        }
    }
}

$page_title = 'Edit Student Resident';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <div class="card-title">✏️ Edit Resident: <?php echo htmlspecialchars($student['full_name']); ?></div>
        <div class="card-actions">
            <a href="<?php echo base_url('admin/student-view.php?id=' . $id); ?>" class="btn btn-secondary btn-sm">
                View Profile
            </a>
            <a href="<?php echo base_url('admin/students.php'); ?>" class="btn btn-secondary btn-sm">
                &larr; Back
            </a>
        </div>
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
                1. Personal Information & Login
            </h4>
            
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="student_id_no">Student ID / Roll No <span class="required">*</span></label>
                    <input type="text" id="student_id_no" name="student_id_no" class="form-control" required
                           value="<?php echo htmlspecialchars($_POST['student_id_no'] ?? $student['student_id_no']); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="full_name">Full Name <span class="required">*</span></label>
                    <input type="text" id="full_name" name="full_name" class="form-control" required
                           value="<?php echo htmlspecialchars($_POST['full_name'] ?? $student['full_name']); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Email Address <span class="required">*</span></label>
                    <input type="email" id="email" name="email" class="form-control" required
                           value="<?php echo htmlspecialchars($_POST['email'] ?? $student['email']); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="new_password">Reset Password</label>
                    <input type="password" id="new_password" name="new_password" class="form-control"
                           placeholder="Leave blank to keep existing password">
                    <div class="form-hint">Only enter if you wish to change their password.</div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="phone">Mobile Phone <span class="required">*</span></label>
                    <input type="tel" id="phone" name="phone" class="form-control" required
                           value="<?php echo htmlspecialchars($_POST['phone'] ?? $student['phone']); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="gender">Gender <span class="required">*</span></label>
                    <?php $g = $_POST['gender'] ?? $student['gender']; ?>
                    <select id="gender" name="gender" class="form-control" required>
                        <option value="Male" <?php echo ($g === 'Male') ? 'selected' : ''; ?>>Male</option>
                        <option value="Female" <?php echo ($g === 'Female') ? 'selected' : ''; ?>>Female</option>
                        <option value="Other" <?php echo ($g === 'Other') ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="dob">Date of Birth</label>
                    <input type="date" id="dob" name="dob" class="form-control"
                           value="<?php echo htmlspecialchars($_POST['dob'] ?? $student['dob']); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="status">Account Status</label>
                    <?php $st = $_POST['status'] ?? $student['status']; ?>
                    <select id="status" name="status" class="form-control">
                        <option value="Active" <?php echo ($st === 'Active') ? 'selected' : ''; ?>>Active</option>
                        <option value="Inactive" <?php echo ($st === 'Inactive') ? 'selected' : ''; ?>>Inactive</option>
                        <option value="Graduated" <?php echo ($st === 'Graduated') ? 'selected' : ''; ?>>Graduated</option>
                    </select>
                </div>
            </div>

            <h4 style="font-size: 15px; margin: 24px 0 16px; color: var(--primary); border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">
                2. Guardian & Address Details
            </h4>

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="guardian_name">Parent / Guardian Name</label>
                    <input type="text" id="guardian_name" name="guardian_name" class="form-control"
                           value="<?php echo htmlspecialchars($_POST['guardian_name'] ?? $student['guardian_name']); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="emergency_contact">Emergency Contact Number</label>
                    <input type="tel" id="emergency_contact" name="emergency_contact" class="form-control"
                           value="<?php echo htmlspecialchars($_POST['emergency_contact'] ?? $student['emergency_contact']); ?>">
                </div>

                <div class="form-group full-width">
                    <label class="form-label" for="address">Permanent Residential Address</label>
                    <textarea id="address" name="address" class="form-control" rows="2"><?php echo htmlspecialchars($_POST['address'] ?? $student['address']); ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    ✓ Update Resident Information
                </button>
                <a href="<?php echo base_url('admin/student-view.php?id=' . $id); ?>" class="btn btn-secondary">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
