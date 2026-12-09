<?php
/**
 * Room Allocation Management
 * Assign student to room, vacate room, view active/historical allocations
 */
require_once __DIR__ . '/../config/database.php';
require_admin_login();

$db = get_db();
$errors = [];

// Handle New Allocation Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'allocate') {
    $student_id = (int)($_POST['student_id'] ?? 0);
    $room_id = (int)($_POST['room_id'] ?? 0);
    $bed_number = sanitize($_POST['bed_number'] ?? '');
    $allocation_date = sanitize($_POST['allocation_date'] ?? date('Y-m-d'));

    if (empty($student_id)) $errors[] = 'Please select a student.';
    if (empty($room_id)) $errors[] = 'Please select an available room.';
    if (empty($allocation_date)) $errors[] = 'Allocation date is required.';

    // Check if student already has an active allocation
    if (empty($errors)) {
        $chk_stu = $db->prepare("SELECT id FROM allocations WHERE student_id = ? AND status = 'Active' LIMIT 1");
        $chk_stu->execute([$student_id]);
        if ($chk_stu->fetch()) {
            $errors[] = 'This student already has an active room allocation.';
        }
    }

    // Check if room has open capacity
    if (empty($errors)) {
        $chk_rm = $db->prepare("SELECT capacity, current_occupancy, status FROM rooms WHERE id = ?");
        $chk_rm->execute([$room_id]);
        $rm = $chk_rm->fetch();
        if (!$rm || $rm['status'] === 'Under Maintenance' || $rm['current_occupancy'] >= $rm['capacity']) {
            $errors[] = 'The selected room is full or under maintenance.';
        }
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            $stmt = $db->prepare("
                INSERT INTO allocations (student_id, room_id, bed_number, allocation_date, status)
                VALUES (?, ?, ?, ?, 'Active')
            ");
            $stmt->execute([$student_id, $room_id, $bed_number, $allocation_date]);

            // Update room occupancy
            update_room_occupancy($room_id);

            $db->commit();
            set_flash('success', 'Room allocated successfully to student.');
            header('Location: ' . base_url('admin/allocations.php'));
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = 'Error allocating room: ' . $e->getMessage();
        }
    }
}

// Handle Vacate Action
if (isset($_GET['vacate_id'])) {
    $alloc_id = (int)$_GET['vacate_id'];
    $alloc_stmt = $db->prepare("SELECT * FROM allocations WHERE id = ? AND status = 'Active'");
    $alloc_stmt->execute([$alloc_id]);
    $alloc_record = $alloc_stmt->fetch();

    if ($alloc_record) {
        try {
            $db->beginTransaction();

            $vacate_stmt = $db->prepare("
                UPDATE allocations 
                SET status = 'Vacated', vacating_date = CURDATE() 
                WHERE id = ?
            ");
            $vacate_stmt->execute([$alloc_id]);

            // Update room occupancy
            update_room_occupancy($alloc_record['room_id']);

            $db->commit();
            set_flash('success', 'Resident vacated successfully. Room bed is now available.');
        } catch (Exception $e) {
            $db->rollBack();
            set_flash('danger', 'Error vacating resident: ' . $e->getMessage());
        }
    } else {
        set_flash('danger', 'Active allocation record not found.');
    }
    header('Location: ' . base_url('admin/allocations.php'));
    exit;
}

// Fetch Unallocated Active Students for Dropdown
$unallocated_students = $db->query("
    SELECT s.id, s.student_id_no, s.full_name, s.gender 
    FROM students s
    WHERE s.status = 'Active' 
      AND s.id NOT IN (SELECT student_id FROM allocations WHERE status = 'Active')
    ORDER BY s.full_name ASC
")->fetchAll();

// Fetch Available Rooms with space
$available_rooms = $db->query("
    SELECT r.id, r.room_number, r.room_type, r.floor, r.capacity, r.current_occupancy, r.fee_per_month 
    FROM rooms r
    WHERE r.status = 'Available' AND r.current_occupancy < r.capacity
    ORDER BY r.room_number ASC
")->fetchAll();

// Fetch All Active Allocations
$active_allocations = $db->query("
    SELECT a.*, 
           s.student_id_no, s.full_name as student_name, s.phone, s.gender,
           r.room_number, r.room_type, r.floor, r.fee_per_month
    FROM allocations a
    JOIN students s ON a.student_id = s.id
    JOIN rooms r ON a.room_id = r.id
    WHERE a.status = 'Active'
    ORDER BY r.room_number ASC, a.allocation_date DESC
")->fetchAll();

// Fetch Past / Vacated Allocations (Latest 10)
$past_allocations = $db->query("
    SELECT a.*, 
           s.student_id_no, s.full_name as student_name,
           r.room_number, r.room_type
    FROM allocations a
    JOIN students s ON a.student_id = s.id
    JOIN rooms r ON a.room_id = r.id
    WHERE a.status = 'Vacated'
    ORDER BY a.vacating_date DESC, a.id DESC
    LIMIT 20
")->fetchAll();

$page_title = 'Room Allocations';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Allocation Form Card -->
<div class="card" style="margin-bottom: 28px;">
    <div class="card-header">
        <div class="card-title">🛏️ Allocate Student to Room</div>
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

        <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
            <input type="hidden" name="action" value="allocate">
            
            <div class="form-grid">
                
                <div class="form-group">
                    <label class="form-label" for="student_id">Select Unassigned Student <span class="required">*</span></label>
                    <select id="student_id" name="student_id" class="form-control" required>
                        <option value="">-- Choose Student (<?php echo count($unallocated_students); ?> waiting) --</option>
                        <?php foreach ($unallocated_students as $st): ?>
                            <option value="<?php echo $st['id']; ?>">
                                <?php echo htmlspecialchars($st['full_name']); ?> (<?php echo htmlspecialchars($st['student_id_no']); ?>, <?php echo htmlspecialchars($st['gender']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="room_id">Select Available Room <span class="required">*</span></label>
                    <select id="room_id" name="room_id" class="form-control" required>
                        <option value="">-- Choose Room (<?php echo count($available_rooms); ?> available) --</option>
                        <?php foreach ($available_rooms as $rm): ?>
                            <?php $free = $rm['capacity'] - $rm['current_occupancy']; ?>
                            <option value="<?php echo $rm['id']; ?>">
                                Room <?php echo htmlspecialchars($rm['room_number']); ?> - <?php echo htmlspecialchars($rm['room_type']); ?> (<?php echo htmlspecialchars($rm['floor']); ?>, <?php echo $free; ?> free) - <?php echo format_currency($rm['fee_per_month']); ?>/mo
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="bed_number">Bed / Desk Label</label>
                    <input type="text" id="bed_number" name="bed_number" class="form-control" placeholder="e.g. Bed-A, Desk-1">
                </div>

                <div class="form-group">
                    <label class="form-label" for="allocation_date">Allocation Date <span class="required">*</span></label>
                    <input type="date" id="allocation_date" name="allocation_date" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
                </div>

            </div>

            <div class="form-actions" style="margin-top: 10px; padding-top: 15px;">
                <button type="submit" class="btn btn-primary" <?php echo (empty($unallocated_students) || empty($available_rooms)) ? 'disabled' : ''; ?>>
                    ✓ Confirm Room Allocation
                </button>
                <?php if (empty($unallocated_students)): ?>
                    <span style="font-size: 13px; color: var(--text-muted); margin-left: 10px;">All registered students currently have active room assignments.</span>
                <?php elseif (empty($available_rooms)): ?>
                    <span style="font-size: 13px; color: var(--danger); margin-left: 10px;">No rooms currently have available beds.</span>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Active Allocations Table Card -->
<div class="card" style="margin-bottom: 28px;">
    <div class="card-header">
        <div class="card-title">📋 Active Resident Allocations (<?php echo count($active_allocations); ?> Active)</div>
    </div>
    <div class="card-body">
        <div class="search-filter-bar">
            <div class="search-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" placeholder="Search resident, room, ID..." data-table-search="activeAllocTable">
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table" id="activeAllocTable">
                <thead>
                    <tr>
                        <th>Resident</th>
                        <th>Student ID</th>
                        <th>Room Assigned</th>
                        <th>Type & Floor</th>
                        <th>Bed Label</th>
                        <th>Allocated Date</th>
                        <th>Monthly Rent</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($active_allocations)): ?>
                        <tr class="no-filter"><td colspan="8" class="empty-state">No active room allocations currently.</td></tr>
                    <?php else: ?>
                        <?php foreach ($active_allocations as $alloc): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($alloc['student_name']); ?></strong>
                                    <div style="font-size: 11px; color: var(--text-muted);"><?php echo htmlspecialchars($alloc['phone']); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($alloc['student_id_no']); ?></td>
                                <td>
                                    <span class="badge badge-primary" style="font-size: 13px;">
                                        Room <?php echo htmlspecialchars($alloc['room_number']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div><?php echo htmlspecialchars($alloc['room_type']); ?></div>
                                    <div style="font-size: 11px; color: var(--text-muted);"><?php echo htmlspecialchars($alloc['floor']); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($alloc['bed_number'] ?: '—'); ?></td>
                                <td><?php echo format_date($alloc['allocation_date']); ?></td>
                                <td><strong><?php echo format_currency($alloc['fee_per_month']); ?></strong></td>
                                <td>
                                    <div class="action-buttons" style="justify-content: flex-end;">
                                        <a href="<?php echo base_url('admin/student-view.php?id=' . $alloc['student_id']); ?>" class="btn btn-secondary btn-sm" title="View Resident Profile">
                                            Profile
                                        </a>
                                        <a href="<?php echo base_url('admin/allocations.php?vacate_id=' . $alloc['id']); ?>" class="btn btn-danger btn-sm" data-confirm="Are you sure you want to VACATE student <?php echo htmlspecialchars($alloc['student_name']); ?> from Room <?php echo htmlspecialchars($alloc['room_number']); ?>?" title="Vacate Room">
                                            Vacate
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Past / Vacated Allocations History Card -->
<div class="card">
    <div class="card-header">
        <div class="card-title">📜 Past Allocations History (Vacated)</div>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Resident</th>
                    <th>Student ID</th>
                    <th>Room</th>
                    <th>Allocated Date</th>
                    <th>Vacated Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($past_allocations)): ?>
                    <tr><td colspan="6" class="empty-state">No historical vacated allocations recorded.</td></tr>
                <?php else: ?>
                    <?php foreach ($past_allocations as $p): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($p['student_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($p['student_id_no']); ?></td>
                            <td>Room <?php echo htmlspecialchars($p['room_number']); ?> (<?php echo htmlspecialchars($p['room_type']); ?>)</td>
                            <td><?php echo format_date($p['allocation_date']); ?></td>
                            <td><?php echo format_date($p['vacating_date']); ?></td>
                            <td><span class="badge badge-secondary">Vacated</span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
