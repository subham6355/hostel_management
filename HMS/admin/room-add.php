<?php
/**
 * Add New Room
 */
require_once __DIR__ . '/../config/database.php';
require_admin_login();

$db = get_db();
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
    if ($fee_per_month < 0) $errors[] = 'Fee amount cannot be negative.';

    // Check unique room number
    if (empty($errors)) {
        $chk = $db->prepare("SELECT id FROM rooms WHERE room_number = ? LIMIT 1");
        $chk->execute([$room_number]);
        if ($chk->fetch()) {
            $errors[] = 'A room with number "' . $room_number . '" already exists.';
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $db->prepare("
                INSERT INTO rooms (room_number, room_type, capacity, current_occupancy, fee_per_month, floor, status, description)
                VALUES (?, ?, ?, 0, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $room_number,
                $room_type,
                $capacity,
                $fee_per_month,
                $floor,
                $status,
                $description
            ]);

            set_flash('success', 'Room ' . htmlspecialchars($room_number) . ' created successfully.');
            header('Location: ' . base_url('admin/rooms.php'));
            exit;
        } catch (Exception $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

$page_title = 'Add New Hostel Room';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <div class="card-title">🚪 Add New Hostel Room</div>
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
                    <label class="form-label" for="room_number">Room Number / Identifier <span class="required">*</span></label>
                    <input type="text" id="room_number" name="room_number" class="form-control" required
                           placeholder="e.g. 105, 204-B"
                           value="<?php echo htmlspecialchars($_POST['room_number'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="room_type">Room Type <span class="required">*</span></label>
                    <select id="room_type" name="room_type" class="form-control" required onchange="adjustDefaultCapacity(this.value)">
                        <option value="Single Seater">Single Seater</option>
                        <option value="Double Seater" selected>Double Seater</option>
                        <option value="Triple Seater">Triple Seater</option>
                        <option value="Four Seater">Four Seater</option>
                        <option value="Dormitory">Dormitory</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="capacity">Total Bed Capacity <span class="required">*</span></label>
                    <input type="number" id="capacity" name="capacity" class="form-control" required min="1" max="20"
                           value="<?php echo htmlspecialchars($_POST['capacity'] ?? '2'); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="floor">Floor Level <span class="required">*</span></label>
                    <select id="floor" name="floor" class="form-control" required>
                        <option value="Ground Floor">Ground Floor</option>
                        <option value="1st Floor" selected>1st Floor</option>
                        <option value="2nd Floor">2nd Floor</option>
                        <option value="3rd Floor">3rd Floor</option>
                        <option value="4th Floor">4th Floor</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="fee_per_month">Monthly Fee (₹) <span class="required">*</span></label>
                    <input type="number" id="fee_per_month" name="fee_per_month" class="form-control" required min="0" step="0.01"
                           placeholder="e.g. 3500.00"
                           value="<?php echo htmlspecialchars($_POST['fee_per_month'] ?? '3500.00'); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="status">Initial Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="Available">Available</option>
                        <option value="Under Maintenance">Under Maintenance</option>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label class="form-label" for="description">Amenities / Room Description</label>
                    <textarea id="description" name="description" class="form-control" rows="3"
                              placeholder="e.g. Air-conditioned, study tables, attached bathroom, balcony facing courtyard"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                </div>

            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    ✓ Create Room
                </button>
                <a href="<?php echo base_url('admin/rooms.php'); ?>" class="btn btn-secondary">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script>
function adjustDefaultCapacity(type) {
    const capInput = document.getElementById('capacity');
    if (!capInput) return;
    if (type === 'Single Seater') capInput.value = 1;
    else if (type === 'Double Seater') capInput.value = 2;
    else if (type === 'Triple Seater') capInput.value = 3;
    else if (type === 'Four Seater') capInput.value = 4;
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
