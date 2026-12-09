<?php
/**
 * Register New Student
 */
require_once __DIR__ . '/../config/database.php';
require_admin_login();

$db = get_db();
$errors = [];

// Available rooms for optional direct allocation
$available_rooms = $db->query("SELECT * FROM rooms WHERE status = 'Available' ORDER BY room_number ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id_no = sanitize($_POST['student_id_no'] ?? '');
    $full_name = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $phone = sanitize($_POST['phone'] ?? '');
    $gender = sanitize($_POST['gender'] ?? 'Male');
    $dob = sanitize($_POST['dob'] ?? null);
    $guardian_name = sanitize($_POST['guardian_name'] ?? '');
    $emergency_contact = sanitize($_POST['emergency_contact'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $status = sanitize($_POST['status'] ?? 'Active');
    
    // Optional allocation
    $room_id = !empty($_POST['room_id']) ? (int)$_POST['room_id'] : null;
    $bed_number = sanitize($_POST['bed_number'] ?? '');

    // Validation
    if (empty($student_id_no)) $errors[] = 'Student ID / Registration number is required.';
    if (empty($full_name)) $errors[] = 'Full name is required.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
    if (empty($password) || strlen($password) < 4) $errors[] = 'Password must be at least 4 characters long.';
    if (empty($phone)) $errors[] = 'Phone number is required.';

    // Check unique student_id_no & email
    if (empty($errors)) {
        $chk = $db->prepare("SELECT id FROM students WHERE student_id_no = ? OR email = ? LIMIT 1");
        $chk->execute([$student_id_no, $email]);
        if ($chk->fetch()) {
            $errors[] = 'A student with this Student ID or Email already exists.';
        }
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("
                INSERT INTO students (student_id_no, full_name, email, password, phone, gender, dob, guardian_name, emergency_contact, address, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $student_id_no,
                $full_name,
                $email,
                $hashed_password,
                $phone,
                $gender,
                !empty($dob) ? $dob : null,
                $guardian_name,
                $emergency_contact,
                $address,
                $status
            ]);
            $new_student_id = $db->lastInsertId();

            // If room is selected, create allocation
            if ($room_id) {
                // Check if room has capacity
                $r_stmt = $db->prepare("SELECT capacity, current_occupancy, status FROM rooms WHERE id = ?");
                $r_stmt->execute([$room_id]);
                $rm = $r_stmt->fetch();

                if ($rm && $rm['status'] !== 'Under Maintenance' && $rm['current_occupancy'] < $rm['capacity']) {
                    $alloc_stmt = $db->prepare("
                        INSERT INTO allocations (student_id, room_id, bed_number, allocation_date, status)
                        VALUES (?, ?, ?, CURDATE(), 'Active')
                    ");
                    $alloc_stmt->execute([$new_student_id, $room_id, $bed_number]);

                    // Recalculate room occupancy
                    update_room_occupancy($room_id);
                }
            }

            $db->commit();
            set_flash('success', 'Student resident registered successfully.');
            header('Location: ' . base_url('admin/students.php'));
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

// Auto-generate suggestion for student ID
$next_num = $db->query("SELECT MAX(id) FROM students")->fetchColumn() + 1;
$suggested_id = 'STU-' . date('Y') . '-' . str_pad($next_num, 3, '0', STR_PAD_LEFT);

$page_title = 'Register New Student';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <div class="card-title">📝 Register New Hostel Resident</div>
        <div class="card-actions">
            <a href="<?php echo base_url('admin/students.php'); ?>" class="btn btn-secondary btn-sm">
                &larr; Back to Students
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
                1. Basic Information & Login Credentials
            </h4>
            
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="student_id_no">Student ID / Roll No <span class="required">*</span></label>
                    <input type="text" id="student_id_no" name="student_id_no" class="form-control" required
                           value="<?php echo htmlspecialchars($_POST['student_id_no'] ?? $suggested_id); ?>">
                    <div class="form-hint">Unique identifier for registration & login.</div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="full_name">Full Name <span class="required">*</span></label>
                    <input type="text" id="full_name" name="full_name" class="form-control" required
                           placeholder="e.g. Aryan Sharma"
                           value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Email Address <span class="required">*</span></label>
                    <input type="email" id="email" name="email" class="form-control" required
                           placeholder="e.g. student@hostel.com"
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Account Password <span class="required">*</span></label>
                    <input type="password" id="password" name="password" class="form-control" required
                           placeholder="Default or custom password"
                           value="<?php echo htmlspecialchars($_POST['password'] ?? 'student123'); ?>">
                    <div class="form-hint">Default is <code>student123</code> (student can change later).</div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="phone">Mobile Phone <span class="required">*</span></label>
                    <input type="tel" id="phone" name="phone" class="form-control" required
                           placeholder="e.g. 9876543210"
                           value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="gender">Gender <span class="required">*</span></label>
                    <select id="gender" name="gender" class="form-control" required>
                        <option value="Male" <?php echo (($_POST['gender'] ?? '') === 'Male') ? 'selected' : ''; ?>>Male</option>
                        <option value="Female" <?php echo (($_POST['gender'] ?? '') === 'Female') ? 'selected' : ''; ?>>Female</option>
                        <option value="Other" <?php echo (($_POST['gender'] ?? '') === 'Other') ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="dob">Date of Birth</label>
                    <input type="date" id="dob" name="dob" class="form-control"
                           value="<?php echo htmlspecialchars($_POST['dob'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="status">Account Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="Active" <?php echo (($_POST['status'] ?? 'Active') === 'Active') ? 'selected' : ''; ?>>Active</option>
                        <option value="Inactive" <?php echo (($_POST['status'] ?? '') === 'Inactive') ? 'selected' : ''; ?>>Inactive</option>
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
                           placeholder="e.g. Ramesh Sharma"
                           value="<?php echo htmlspecialchars($_POST['guardian_name'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="emergency_contact">Emergency Contact Number</label>
                    <input type="tel" id="emergency_contact" name="emergency_contact" class="form-control"
                           placeholder="e.g. 9876500000"
                           value="<?php echo htmlspecialchars($_POST['emergency_contact'] ?? ''); ?>">
                </div>

                <div class="form-group full-width">
                    <label class="form-label" for="address">Permanent Residential Address</label>
                    <textarea id="address" name="address" class="form-control" rows="2" placeholder="Street, City, State, Pincode"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                </div>
            </div>

            <h4 style="font-size: 15px; margin: 24px 0 16px; color: var(--primary); border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">
                3. Room Allocation (Optional during registration)
            </h4>

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="room_id">Assign Room Now</label>
                    <select id="room_id" name="room_id" class="form-control">
                        <option value="">-- Do not assign room right now --</option>
                        <?php foreach ($available_rooms as $rm): ?>
                            <?php $free = $rm['capacity'] - $rm['current_occupancy']; ?>
                            <option value="<?php echo $rm['id']; ?>" <?php echo (($_POST['room_id'] ?? '') == $rm['id']) ? 'selected' : ''; ?>>
                                Room <?php echo htmlspecialchars($rm['room_number']); ?> (<?php echo htmlspecialchars($rm['room_type']); ?>, Floor: <?php echo htmlspecialchars($rm['floor']); ?>) - <?php echo $free; ?> bed(s) open
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="bed_number">Bed / Desk Label (Optional)</label>
                    <input type="text" id="bed_number" name="bed_number" class="form-control"
                           placeholder="e.g. Bed-A / Bed-1"
                           value="<?php echo htmlspecialchars($_POST['bed_number'] ?? ''); ?>">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    ✓ Save Student & Create Account
                </button>
                <a href="<?php echo base_url('admin/students.php'); ?>" class="btn btn-secondary">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
