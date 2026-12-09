<?php
/**
 * Student Portal - My Room & Roommates Details
 */
$page_title = 'My Room & Accommodations';
require_once __DIR__ . '/../includes/student_header.php';

$db = get_db();
$student_id = $_SESSION['student_id'];

// Fetch Active Room Allocation
$alloc_stmt = $db->prepare("
    SELECT a.*, r.room_number, r.room_type, r.capacity, r.current_occupancy, r.floor, r.fee_per_month, r.description as room_description
    FROM allocations a
    JOIN rooms r ON a.room_id = r.id
    WHERE a.student_id = ? AND a.status = 'Active'
    LIMIT 1
");
$alloc_stmt->execute([$student_id]);
$current_alloc = $alloc_stmt->fetch();

// Fetch Roommates
$roommates = [];
if ($current_alloc) {
    $rm_stmt = $db->prepare("
        SELECT s.full_name, s.student_id_no, s.email, s.phone, a.bed_number, a.allocation_date
        FROM allocations a
        JOIN students s ON a.student_id = s.id
        WHERE a.room_id = ? AND a.status = 'Active' AND a.student_id != ?
    ");
    $rm_stmt->execute([$current_alloc['room_id'], $student_id]);
    $roommates = $rm_stmt->fetchAll();
}
?>

<div style="max-width: 900px; margin: 0 auto;">
    <?php if ($current_alloc): ?>
        <div class="card" style="margin-bottom: 24px;">
            <div class="card-header">
                <div class="card-title">
                    🛏️ Assigned Room: Room <?php echo htmlspecialchars($current_alloc['room_number']); ?>
                </div>
                <span class="badge badge-success">Active Resident</span>
            </div>
            <div class="card-body">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 24px;">
                    <div style="background-color: #f8fafc; padding: 16px; border-radius: var(--radius); border: 1px solid var(--border-color);">
                        <div style="font-size: 11px; text-transform: uppercase; color: var(--text-muted); font-weight: 600;">Room Type</div>
                        <div style="font-size: 16px; font-weight: 700; color: var(--primary); margin-top: 4px;">
                            <?php echo htmlspecialchars($current_alloc['room_type']); ?>
                        </div>
                    </div>

                    <div style="background-color: #f8fafc; padding: 16px; border-radius: var(--radius); border: 1px solid var(--border-color);">
                        <div style="font-size: 11px; text-transform: uppercase; color: var(--text-muted); font-weight: 600;">Floor Location</div>
                        <div style="font-size: 16px; font-weight: 700; color: var(--text-main); margin-top: 4px;">
                            <?php echo htmlspecialchars($current_alloc['floor']); ?>
                        </div>
                    </div>

                    <div style="background-color: #f8fafc; padding: 16px; border-radius: var(--radius); border: 1px solid var(--border-color);">
                        <div style="font-size: 11px; text-transform: uppercase; color: var(--text-muted); font-weight: 600;">My Bed Label</div>
                        <div style="font-size: 16px; font-weight: 700; color: var(--text-main); margin-top: 4px;">
                            <?php echo htmlspecialchars($current_alloc['bed_number'] ?: 'Bed 1'); ?>
                        </div>
                    </div>

                    <div style="background-color: #f8fafc; padding: 16px; border-radius: var(--radius); border: 1px solid var(--border-color);">
                        <div style="font-size: 11px; text-transform: uppercase; color: var(--text-muted); font-weight: 600;">Monthly Rent</div>
                        <div style="font-size: 16px; font-weight: 700; color: var(--success-dark); margin-top: 4px;">
                            <?php echo format_currency($current_alloc['fee_per_month']); ?>
                        </div>
                    </div>
                </div>

                <?php if (!empty($current_alloc['room_description'])): ?>
                    <div style="margin-bottom: 24px; padding: 16px; background-color: #eff6ff; border-radius: var(--radius); border: 1px solid #bfdbfe;">
                        <h4 style="font-size: 13px; font-weight: 700; color: #1e3a8a; margin-bottom: 4px;">Amenities & Room Details:</h4>
                        <p style="font-size: 14px; color: #1e40af; margin: 0;">
                            <?php echo nl2br(htmlspecialchars($current_alloc['room_description'])); ?>
                        </p>
                    </div>
                <?php endif; ?>

                <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 14px;">
                    👥 Roommates in Room <?php echo htmlspecialchars($current_alloc['room_number']); ?>
                </h3>

                <?php if (empty($roommates)): ?>
                    <p style="font-size: 14px; color: var(--text-muted);">You are currently the only resident in this room.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Roommate Name</th>
                                    <th>Student ID</th>
                                    <th>Bed Label</th>
                                    <th>Contact Phone</th>
                                    <th>Email</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($roommates as $rm): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($rm['full_name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($rm['student_id_no']); ?></td>
                                        <td><?php echo htmlspecialchars($rm['bed_number'] ?: '—'); ?></td>
                                        <td><?php echo htmlspecialchars($rm['phone']); ?></td>
                                        <td><?php echo htmlspecialchars($rm['email']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="card-body">
                <div class="empty-state">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    </svg>
                    <h4>No Room Allocated Yet</h4>
                    <p style="max-width: 400px; margin: 0 auto 16px;">You have not been assigned to a hostel room. Please approach the hostel warden to complete your room allocation.</p>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/student_footer.php'; ?>
