<?php
/**
 * Edit Room Details
 */
require_once __DIR__ . '/../config/database.php';
require_admin_login();

$db = get_db();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $db->prepare("SELECT * FROM rooms WHERE id = ?");
$stmt->execute([$id]);
$room = $stmt->fetch();

if (!$room) {
    set_flash('danger', 'Room record not found.');
    header('Location: ' . base_url('admin/rooms.php'));
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room_number = sanitize($_POST['room_number'] ?? '');
    $room_type = sanitize($_POST['room_type'] ?? 'Double Seater');
    $capacity = (int)($_POST['capacity'] ?? 2);
    $floor = sanitize($_POST['floor'] ?? '1st Floor');
    $fee_per_month = (float)($_POST['fee_per_month'] ?? 0);
    $status = sanitize($_POST['status'] ?? 'Available');
    $description = sanitize($_POST['description'] ?? '');

    // Validation
    if (empty($room_number)) $errors[] = 'Room number is required.';
    if ($capacity <= 0) $errors[] = 'Room capacity must be at least 1.';
    if ($capacity < $room['current_occupancy']) {
        $errors[] = 'Capacity cannot be less than current occupancy (' . $room['current_occupancy'] . ' residents).';
    }

    // Check unique room number excluding this one
    if (empty($errors)) {
        $chk = $db->prepare("SELECT id FROM rooms WHERE room_number = ? AND id != ? LIMIT 1");
        $chk->execute([$room_number, $id]);
        if ($chk->fetch()) {
            $errors[] = 'Another room with number "' . $room_number . '" already exists.';
        }
    }

    if (empty($errors)) {
        try {
            // Auto update status based on capacity if not Under Maintenance
            $final_status = $status;
            if ($status !== 'Under Maintenance') {
                $final_status = ($room['current_occupancy'] >= $capacity) ? 'Full' : 'Available';
            }

            $update = $db->prepare("
                UPDATE rooms 
                SET room_number = ?, room_type = ?, capacity = ?, fee_per_month = ?, floor = ?, status = ?, description = ?
                WHERE id = ?
            ");
            $update->execute([
                $room_number, $room_type, $capacity, $fee_per_month, $floor, $final_status, $description, $id
            ]);

            set_flash('success', 'Room details updated successfully.');
            header('Location: ' . base_url('admin/rooms.php'));
            exit;
        } catch (Exception $e) {
            $errors[] = 'Error updating room: ' . $e->getMessage();
        }
    }
}

$page_title = 'Edit Hostel Room';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <div class="card-title">✏️ Edit Room <?php echo htmlspecialchars($room['room_number']); ?></div>
        <div class="card-actions">
            <a href="<?php echo base_url('admin/rooms.php'); ?>" class="btn btn-secondary btn-sm">
                &larr; Back to Rooms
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
            <div class="form-grid">
                
                <div class="form-group">
                    <label class="form-label" for="room_number">Room Number <span class="required">*</span></label>
                    <input type="text" id="room_number" name="room_number" class="form-control" required
                           value="<?php echo htmlspecialchars($_POST['room_number'] ?? $room['room_number']); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="room_type">Room Type <span class="required">*</span></label>
                    <?php $rt = $_POST['room_type'] ?? $room['room_type']; ?>
                    <select id="room_type" name="room_type" class="form-control" required>
                        <option value="Single Seater" <?php echo ($rt === 'Single Seater') ? 'selected' : ''; ?>>Single Seater</option>
                        <option value="Double Seater" <?php echo ($rt === 'Double Seater') ? 'selected' : ''; ?>>Double Seater</option>
                        <option value="Triple Seater" <?php echo ($rt === 'Triple Seater') ? 'selected' : ''; ?>>Triple Seater</option>
                        <option value="Four Seater" <?php echo ($rt === 'Four Seater') ? 'selected' : ''; ?>>Four Seater</option>
                        <option value="Dormitory" <?php echo ($rt === 'Dormitory') ? 'selected' : ''; ?>>Dormitory</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="capacity">Total Capacity <span class="required">*</span></label>
                    <input type="number" id="capacity" name="capacity" class="form-control" required min="1" max="20"
                           value="<?php echo htmlspecialchars($_POST['capacity'] ?? $room['capacity']); ?>">
                    <div class="form-hint">Current Occupancy: <strong><?php echo $room['current_occupancy']; ?></strong> resident(s).</div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="floor">Floor Level <span class="required">*</span></label>
                    <?php $fl = $_POST['floor'] ?? $room['floor']; ?>
                    <select id="floor" name="floor" class="form-control" required>
                        <option value="Ground Floor" <?php echo ($fl === 'Ground Floor') ? 'selected' : ''; ?>>Ground Floor</option>
                        <option value="1st Floor" <?php echo ($fl === '1st Floor') ? 'selected' : ''; ?>>1st Floor</option>
                        <option value="2nd Floor" <?php echo ($fl === '2nd Floor') ? 'selected' : ''; ?>>2nd Floor</option>
                        <option value="3rd Floor" <?php echo ($fl === '3rd Floor') ? 'selected' : ''; ?>>3rd Floor</option>
                        <option value="4th Floor" <?php echo ($fl === '4th Floor') ? 'selected' : ''; ?>>4th Floor</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="fee_per_month">Monthly Fee (₹) <span class="required">*</span></label>
                    <input type="number" id="fee_per_month" name="fee_per_month" class="form-control" required min="0" step="0.01"
                           value="<?php echo htmlspecialchars($_POST['fee_per_month'] ?? $room['fee_per_month']); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="status">Room Status</label>
                    <?php $st = $_POST['status'] ?? $room['status']; ?>
                    <select id="status" name="status" class="form-control">
                        <option value="Available" <?php echo ($st === 'Available') ? 'selected' : ''; ?>>Available</option>
                        <option value="Full" <?php echo ($st === 'Full') ? 'selected' : ''; ?>>Full</option>
                        <option value="Under Maintenance" <?php echo ($st === 'Under Maintenance') ? 'selected' : ''; ?>>Under Maintenance</option>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label class="form-label" for="description">Amenities / Room Description</label>
                    <textarea id="description" name="description" class="form-control" rows="3"><?php echo htmlspecialchars($_POST['description'] ?? $room['description']); ?></textarea>
                </div>

            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    ✓ Update Room Details
                </button>
                <a href="<?php echo base_url('admin/rooms.php'); ?>" class="btn btn-secondary">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
