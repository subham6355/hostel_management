<?php
/**
 * View Detailed Student Profile
 */
$page_title = 'Resident Profile Dossier';
require_once __DIR__ . '/../includes/header.php';

$db = get_db();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch Student Data
$stmt = $db->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    set_flash('danger', 'Student not found.');
    header('Location: ' . base_url('admin/students.php'));
    exit;
}

// Fetch Current Active Allocation
$alloc_stmt = $db->prepare("
    SELECT a.*, r.room_number, r.room_type, r.floor, r.fee_per_month 
    FROM allocations a
    JOIN rooms r ON a.room_id = r.id
    WHERE a.student_id = ? AND a.status = 'Active'
    LIMIT 1
");
$alloc_stmt->execute([$id]);
$current_alloc = $alloc_stmt->fetch();

// Fetch All Past Allocations
$past_alloc_stmt = $db->prepare("
    SELECT a.*, r.room_number, r.room_type 
    FROM allocations a
    JOIN rooms r ON a.room_id = r.id
    WHERE a.student_id = ?
    ORDER BY a.allocation_date DESC
");
$past_alloc_stmt->execute([$id]);
$all_allocations = $past_alloc_stmt->fetchAll();

// Fetch Fee Records
$fees_stmt = $db->prepare("
    SELECT * FROM fees WHERE student_id = ? ORDER BY payment_date DESC, id DESC
");
$fees_stmt->execute([$id]);
$fees = $fees_stmt->fetchAll();
$total_paid = 0;
foreach ($fees as $f) {
    if ($f['status'] === 'Paid') $total_paid += (float)$f['amount'];
}

// Fetch Complaints
$comp_stmt = $db->prepare("
    SELECT * FROM complaints WHERE student_id = ? ORDER BY complaint_date DESC
");
$comp_stmt->execute([$id]);
$complaints = $comp_stmt->fetchAll();

// Fetch Leave Requests
$leave_stmt = $db->prepare("
    SELECT * FROM leave_requests WHERE student_id = ? ORDER BY applied_at DESC
");
$leave_stmt->execute([$id]);
$leaves = $leave_stmt->fetchAll();
?>

<!-- Action Bar -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;" class="no-print">
    <div>
        <a href="<?php echo base_url('admin/students.php'); ?>" class="btn btn-secondary btn-sm">
            &larr; Back to Students
        </a>
    </div>
    <div style="display: flex; gap: 10px;">
        <button onclick="printPage()" class="btn btn-secondary btn-sm">
            🖨️ Print Profile
        </button>
        <a href="<?php echo base_url('admin/student-edit.php?id=' . $id); ?>" class="btn btn-primary btn-sm">
            ✏️ Edit Profile
        </a>
        <a href="<?php echo base_url('admin/fee-add.php?student_id=' . $id); ?>" class="btn btn-warning btn-sm">
            💳 Collect Fee
        </a>
    </div>
</div>

<!-- Student Header Card -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-body" style="display: flex; align-items: center; gap: 24px; flex-wrap: wrap;">
        <div style="width: 80px; height: 80px; border-radius: 50%; background: linear-gradient(135deg, #2563eb, #3b82f6); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 32px; font-weight: 700; flex-shrink: 0;">
            <?php echo strtoupper(substr($student['full_name'], 0, 1)); ?>
        </div>
        <div style="flex: 1;">
            <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                <h2 style="font-size: 22px; font-weight: 800; color: var(--text-main); margin: 0;">
                    <?php echo htmlspecialchars($student['full_name']); ?>
                </h2>
                <span class="badge <?php echo ($student['status'] === 'Active') ? 'badge-success' : 'badge-secondary'; ?>">
                    <?php echo htmlspecialchars($student['status']); ?> Resident
                </span>
            </div>
            <div style="display: flex; gap: 18px; margin-top: 8px; color: var(--text-muted); font-size: 13px; flex-wrap: wrap;">
                <div><strong>ID:</strong> <?php echo htmlspecialchars($student['student_id_no']); ?></div>
                <div><strong>Email:</strong> <?php echo htmlspecialchars($student['email']); ?></div>
                <div><strong>Phone:</strong> <?php echo htmlspecialchars($student['phone']); ?></div>
                <div><strong>Gender:</strong> <?php echo htmlspecialchars($student['gender']); ?></div>
                <div><strong>Joined:</strong> <?php echo format_date($student['created_at']); ?></div>
            </div>
        </div>
    </div>
</div>

<!-- 2-Column Info Grid -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px;" class="form-grid-2">
    
    <!-- Accommodation Details Card -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">🛏️ Current Room & Accommodation</div>
            <?php if ($current_alloc): ?>
                <a href="<?php echo base_url('admin/allocations.php'); ?>" class="btn btn-secondary btn-sm no-print">Manage</a>
            <?php else: ?>
                <a href="<?php echo base_url('admin/allocations.php'); ?>" class="btn btn-primary btn-sm no-print">+ Allocate Room</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if ($current_alloc): ?>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <div>
                        <div style="font-size: 12px; color: var(--text-muted); text-transform: uppercase;">Room Number</div>
                        <div style="font-size: 18px; font-weight: 700; color: var(--primary);">
                            Room <?php echo htmlspecialchars($current_alloc['room_number']); ?>
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 12px; color: var(--text-muted); text-transform: uppercase;">Room Type</div>
                        <div style="font-size: 15px; font-weight: 600;">
                            <?php echo htmlspecialchars($current_alloc['room_type']); ?>
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 12px; color: var(--text-muted); text-transform: uppercase;">Floor Location</div>
                        <div style="font-size: 15px; font-weight: 600;">
                            <?php echo htmlspecialchars($current_alloc['floor']); ?>
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 12px; color: var(--text-muted); text-transform: uppercase;">Bed / Desk No</div>
                        <div style="font-size: 15px; font-weight: 600;">
                            <?php echo htmlspecialchars($current_alloc['bed_number'] ?: 'Unspecified'); ?>
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 12px; color: var(--text-muted); text-transform: uppercase;">Allocated On</div>
                        <div style="font-size: 15px; font-weight: 600;">
                            <?php echo format_date($current_alloc['allocation_date']); ?>
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 12px; color: var(--text-muted); text-transform: uppercase;">Standard Fee / Month</div>
                        <div style="font-size: 15px; font-weight: 600; color: var(--success-dark);">
                            <?php echo format_currency($current_alloc['fee_per_month']); ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="empty-state" style="padding: 24px 0;">
                    <p>No room is currently allocated to this student.</p>
                    <a href="<?php echo base_url('admin/allocations.php'); ?>" class="btn btn-primary btn-sm" style="margin-top: 10px;">
                        Assign Room Now
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Guardian & Contact Details -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">👨‍👩‍👧 Guardian & Address Information</div>
        </div>
        <div class="card-body">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div>
                    <div style="font-size: 12px; color: var(--text-muted); text-transform: uppercase;">Guardian Name</div>
                    <div style="font-size: 15px; font-weight: 600;">
                        <?php echo htmlspecialchars($student['guardian_name'] ?: '—'); ?>
                    </div>
                </div>
                <div>
                    <div style="font-size: 12px; color: var(--text-muted); text-transform: uppercase;">Emergency Contact</div>
                    <div style="font-size: 15px; font-weight: 600; color: var(--danger);">
                        <?php echo htmlspecialchars($student['emergency_contact'] ?: '—'); ?>
                    </div>
                </div>
                <div>
                    <div style="font-size: 12px; color: var(--text-muted); text-transform: uppercase;">Date of Birth</div>
                    <div style="font-size: 15px; font-weight: 600;">
                        <?php echo format_date($student['dob']); ?>
                    </div>
                </div>
                <div>
                    <div style="font-size: 12px; color: var(--text-muted); text-transform: uppercase;">Account Status</div>
                    <div style="font-size: 15px; font-weight: 600;">
                        <?php echo htmlspecialchars($student['status']); ?>
                    </div>
                </div>
                <div style="grid-column: 1 / -1;">
                    <div style="font-size: 12px; color: var(--text-muted); text-transform: uppercase;">Permanent Address</div>
                    <div style="font-size: 14px; margin-top: 2px;">
                        <?php echo nl2br(htmlspecialchars($student['address'] ?: 'No address specified.')); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Fee Payment History -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <div class="card-title">💳 Fee Payment Records (Total Paid: <?php echo format_currency($total_paid); ?>)</div>
        <a href="<?php echo base_url('admin/fee-add.php?student_id=' . $id); ?>" class="btn btn-primary btn-sm no-print">
            + Record Payment
        </a>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Receipt No</th>
                    <th>Payment Date</th>
                    <th>Amount</th>
                    <th>Payment Method</th>
                    <th>Status</th>
                    <th>Remarks</th>
                    <th style="text-align: right;" class="no-print">Receipt</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($fees)): ?>
                    <tr><td colspan="7" class="empty-state">No payment records found for this student.</td></tr>
                <?php else: ?>
                    <?php foreach ($fees as $fee): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($fee['receipt_no']); ?></strong></td>
                            <td><?php echo format_date($fee['payment_date']); ?></td>
                            <td><strong><?php echo format_currency($fee['amount']); ?></strong></td>
                            <td><span class="badge badge-secondary"><?php echo htmlspecialchars($fee['payment_method']); ?></span></td>
                            <td>
                                <span class="badge <?php echo ($fee['status'] === 'Paid') ? 'badge-success' : 'badge-warning'; ?>">
                                    <?php echo htmlspecialchars($fee['status']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($fee['remarks'] ?: '—'); ?></td>
                            <td style="text-align: right;" class="no-print">
                                <a href="<?php echo base_url('admin/fee-receipt.php?id=' . $fee['id']); ?>" class="btn btn-secondary btn-sm" target="_blank">
                                    🖨️ View Receipt
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- 2-Column: Complaints & Leave Requests -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;" class="form-grid-2">
    
    <!-- Complaints History -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">🛠️ Complaints Lodged</div>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($complaints)): ?>
                        <tr><td colspan="4" class="empty-state">No complaints logged by this resident.</td></tr>
                    <?php else: ?>
                        <?php foreach ($complaints as $c): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($c['title']); ?></strong>
                                    <?php if (!empty($c['resolution_notes'])): ?>
                                        <div style="font-size: 11px; color: var(--success-dark); margin-top: 2px;">
                                            Note: <?php echo htmlspecialchars($c['resolution_notes']); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge badge-secondary"><?php echo htmlspecialchars($c['category']); ?></span></td>
                                <td><?php echo format_date($c['complaint_date']); ?></td>
                                <td>
                                    <?php
                                    $cb = 'badge-warning';
                                    if ($c['status'] === 'Resolved') $cb = 'badge-success';
                                    elseif ($c['status'] === 'In Progress') $cb = 'badge-info';
                                    elseif ($c['status'] === 'Rejected') $cb = 'badge-danger';
                                    ?>
                                    <span class="badge <?php echo $cb; ?>"><?php echo htmlspecialchars($c['status']); ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Leave Requests History -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">📋 Leave Applications</div>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Leave Type</th>
                        <th>Dates</th>
                        <th>Reason</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($leaves)): ?>
                        <tr><td colspan="4" class="empty-state">No leave applications found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($leaves as $l): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($l['leave_type']); ?></strong></td>
                                <td><?php echo format_date($l['start_date']); ?> to <?php echo format_date($l['end_date']); ?></td>
                                <td title="<?php echo htmlspecialchars($l['reason']); ?>">
                                    <?php echo htmlspecialchars(mb_strimwidth($l['reason'], 0, 30, '...')); ?>
                                </td>
                                <td>
                                    <?php
                                    $lb = 'badge-warning';
                                    if ($l['status'] === 'Approved') $lb = 'badge-success';
                                    elseif ($l['status'] === 'Rejected') $lb = 'badge-danger';
                                    ?>
                                    <span class="badge <?php echo $lb; ?>"><?php echo htmlspecialchars($l['status']); ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
