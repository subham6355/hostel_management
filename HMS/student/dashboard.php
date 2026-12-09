<?php
/**
 * Student Resident Dashboard
 */
$page_title = 'Resident Dashboard';
require_once __DIR__ . '/../includes/student_header.php';

$db = get_db();
$student_id = $_SESSION['student_id'];

// 1. Fetch Current Room Allocation & Roommates
$alloc_stmt = $db->prepare("
    SELECT a.*, r.room_number, r.room_type, r.floor, r.fee_per_month, r.description as room_description
    FROM allocations a
    JOIN rooms r ON a.room_id = r.id
    WHERE a.student_id = ? AND a.status = 'Active'
    LIMIT 1
");
$alloc_stmt->execute([$student_id]);
$current_alloc = $alloc_stmt->fetch();

$roommates = [];
if ($current_alloc) {
    $rm_stmt = $db->prepare("
        SELECT s.full_name, s.student_id_no, s.phone, a.bed_number, a.allocation_date
        FROM allocations a
        JOIN students s ON a.student_id = s.id
        WHERE a.room_id = ? AND a.status = 'Active' AND a.student_id != ?
    ");
    $rm_stmt->execute([$current_alloc['room_id'], $student_id]);
    $roommates = $rm_stmt->fetchAll();
}

// 2. Fetch Total Fees Paid
$fee_stmt = $db->prepare("SELECT SUM(amount) FROM fees WHERE student_id = ? AND status = 'Paid'");
$fee_stmt->execute([$student_id]);
$total_fees_paid = $fee_stmt->fetchColumn() ?: 0;

// 3. Fetch Complaints count & latest
$comp_stmt = $db->prepare("SELECT COUNT(*) FROM complaints WHERE student_id = ? AND status IN ('Pending', 'In Progress')");
$comp_stmt->execute([$student_id]);
$active_complaints_count = $comp_stmt->fetchColumn() ?: 0;

$latest_complaints_stmt = $db->prepare("SELECT * FROM complaints WHERE student_id = ? ORDER BY complaint_date DESC LIMIT 3");
$latest_complaints_stmt->execute([$student_id]);
$latest_complaints = $latest_complaints_stmt->fetchAll();

// 4. Fetch Leave requests count & latest
$leave_stmt = $db->prepare("SELECT COUNT(*) FROM leave_requests WHERE student_id = ? AND status = 'Pending'");
$leave_stmt->execute([$student_id]);
$pending_leaves_count = $leave_stmt->fetchColumn() ?: 0;

$latest_leaves_stmt = $db->prepare("SELECT * FROM leave_requests WHERE student_id = ? ORDER BY applied_at DESC LIMIT 3");
$latest_leaves_stmt->execute([$student_id]);
$latest_leaves = $latest_leaves_stmt->fetchAll();
?>

<!-- Welcome Banner -->
<div class="card" style="margin-bottom: 24px; background: linear-gradient(135deg, #1e3a8a, #3b82f6); color: #ffffff;">
    <div class="card-body" style="padding: 28px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
            <div>
                <h2 style="font-size: 24px; font-weight: 800; margin-bottom: 6px;">
                    Welcome back, <?php echo htmlspecialchars($student_name); ?>! 👋
                </h2>
                <p style="color: #bfdbfe; font-size: 14px; margin: 0;">
                    Resident Student Portal • Roll No: <strong><?php echo htmlspecialchars($student_roll); ?></strong>
                </p>
            </div>
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <a href="<?php echo base_url('student/complaints.php'); ?>" class="btn btn-warning btn-sm" style="background-color: #f59e0b; color: #fff;">
                    🛠️ Submit Complaint
                </a>
                <a href="<?php echo base_url('student/leave-requests.php'); ?>" class="btn btn-success btn-sm" style="background-color: #10b981; color: #fff;">
                    📋 Request Leave
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Stats Grid -->
<div class="stats-grid" style="margin-bottom: 28px;">
    <!-- Room Status -->
    <div class="stat-card">
        <div class="stat-info">
            <h4>Assigned Room</h4>
            <div class="stat-value" style="color: var(--primary);">
                <?php echo $current_alloc ? ('Room ' . htmlspecialchars($current_alloc['room_number'])) : 'None'; ?>
            </div>
            <div class="stat-subtitle">
                <?php echo $current_alloc ? (htmlspecialchars($current_alloc['room_type']) . ' (' . htmlspecialchars($current_alloc['floor']) . ')') : 'Contact Warden'; ?>
            </div>
        </div>
        <div class="stat-icon blue">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
        </div>
    </div>

    <!-- Total Fees Paid -->
    <div class="stat-card">
        <div class="stat-info">
            <h4>Total Fees Paid</h4>
            <div class="stat-value" style="color: var(--success-dark);"><?php echo format_currency($total_fees_paid); ?></div>
            <div class="stat-subtitle">Hostel Dues Cleared</div>
        </div>
        <div class="stat-icon green">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="12" y1="1" x2="12" y2="23"></line>
                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
            </svg>
        </div>
    </div>

    <!-- Open Complaints -->
    <div class="stat-card">
        <div class="stat-info">
            <h4>Active Complaints</h4>
            <div class="stat-value"><?php echo $active_complaints_count; ?></div>
            <div class="stat-subtitle">In Review / In Progress</div>
        </div>
        <div class="stat-icon rose">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
            </svg>
        </div>
    </div>

    <!-- Leave Requests -->
    <div class="stat-card">
        <div class="stat-info">
            <h4>Pending Leaves</h4>
            <div class="stat-value"><?php echo $pending_leaves_count; ?></div>
            <div class="stat-subtitle">Gate Pass Approvals</div>
        </div>
        <div class="stat-icon amber">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
                <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
        </div>
    </div>
</div>

<!-- 2-Column Section: Room & Roommates + Recent Tickets -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;" class="form-grid-2">

    <!-- Room Details & Roommates -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">🛏️ My Accommodation Details</div>
            <a href="<?php echo base_url('student/my-room.php'); ?>" class="btn btn-secondary btn-sm">View Full Details</a>
        </div>
        <div class="card-body">
            <?php if ($current_alloc): ?>
                <div style="background-color: #f8fafc; padding: 16px; border-radius: var(--radius); margin-bottom: 20px; border: 1px solid var(--border-color);">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; font-size: 14px;">
                        <div><strong>Room Number:</strong> Room <?php echo htmlspecialchars($current_alloc['room_number']); ?></div>
                        <div><strong>Room Type:</strong> <?php echo htmlspecialchars($current_alloc['room_type']); ?></div>
                        <div><strong>Floor:</strong> <?php echo htmlspecialchars($current_alloc['floor']); ?></div>
                        <div><strong>My Bed:</strong> <?php echo htmlspecialchars($current_alloc['bed_number'] ?: 'Standard Bed'); ?></div>
                        <div><strong>Monthly Rent:</strong> <?php echo format_currency($current_alloc['fee_per_month']); ?></div>
                        <div><strong>Allocated Since:</strong> <?php echo format_date($current_alloc['allocation_date']); ?></div>
                    </div>
                </div>

                <h4 style="font-size: 14px; font-weight: 700; margin-bottom: 10px; color: var(--text-main);">
                    👥 Roommates in Room <?php echo htmlspecialchars($current_alloc['room_number']); ?> (<?php echo count($roommates); ?>)
                </h4>
                <?php if (empty($roommates)): ?>
                    <p style="font-size: 13px; color: var(--text-muted);">No other roommates currently allocated in this room.</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <?php foreach ($roommates as $rm): ?>
                            <div style="display: flex; align-items: center; justify-content: space-between; padding: 8px 12px; background-color: #f8fafc; border-radius: var(--radius); border: 1px solid var(--border-color); font-size: 13px;">
                                <div>
                                    <strong><?php echo htmlspecialchars($rm['full_name']); ?></strong>
                                    <span style="color: var(--text-muted); margin-left: 6px;">(<?php echo htmlspecialchars($rm['student_id_no']); ?>)</span>
                                </div>
                                <div style="color: var(--text-muted); font-size: 12px;">
                                    Bed: <?php echo htmlspecialchars($rm['bed_number'] ?: '—'); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div class="empty-state">
                    <p>You have not been assigned to a hostel room yet.</p>
                    <p style="font-size: 12px; color: var(--text-muted);">Please contact the hostel administration / warden office.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Complaints & Leaves -->
    <div>
        <!-- Recent Complaints Card -->
        <div class="card" style="margin-bottom: 24px;">
            <div class="card-header">
                <div class="card-title">🛠️ Recent Complaints Lodged</div>
                <a href="<?php echo base_url('student/complaints.php'); ?>" class="btn btn-secondary btn-sm">View All</a>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($latest_complaints)): ?>
                            <tr><td colspan="3" class="empty-state">No complaints logged.</td></tr>
                        <?php else: ?>
                            <?php foreach ($latest_complaints as $c): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($c['title']); ?></strong>
                                        <div style="font-size: 11px; color: var(--text-muted);"><?php echo htmlspecialchars($c['category']); ?></div>
                                    </td>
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

        <!-- Recent Leave Requests Card -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">📋 Leave Applications</div>
                <a href="<?php echo base_url('student/leave-requests.php'); ?>" class="btn btn-secondary btn-sm">View All</a>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Dates</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($latest_leaves)): ?>
                            <tr><td colspan="3" class="empty-state">No leave requests made yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($latest_leaves as $l): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($l['leave_type']); ?></strong></td>
                                    <td><?php echo format_date($l['start_date']); ?> to <?php echo format_date($l['end_date']); ?></td>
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

</div>

<?php require_once __DIR__ . '/../includes/student_footer.php'; ?>
