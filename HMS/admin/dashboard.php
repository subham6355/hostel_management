<?php
/**
 * Admin Dashboard
 * Hostel Management System
 */
$page_title = 'Dashboard Overview';
require_once __DIR__ . '/../includes/header.php';

$db = get_db();

// 1. Fetch Key Metrics
$total_students = $db->query("SELECT COUNT(*) FROM students WHERE status = 'Active'")->fetchColumn();
$total_rooms = $db->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
$total_capacity = $db->query("SELECT SUM(capacity) FROM rooms")->fetchColumn() ?: 0;
$total_occupied = $db->query("SELECT COUNT(*) FROM allocations WHERE status = 'Active'")->fetchColumn() ?: 0;
$available_beds = max(0, $total_capacity - $total_occupied);

$total_fees_collected = $db->query("SELECT SUM(amount) FROM fees WHERE status = 'Paid'")->fetchColumn() ?: 0;
$pending_complaints = $db->query("SELECT COUNT(*) FROM complaints WHERE status = 'Pending'")->fetchColumn();
$pending_leaves = $db->query("SELECT COUNT(*) FROM leave_requests WHERE status = 'Pending'")->fetchColumn();

// 2. Fetch Recent Allocations (Latest 5)
$recent_allocations = $db->query("
    SELECT a.*, s.student_id_no, s.full_name as student_name, s.phone as student_phone, r.room_number, r.room_type 
    FROM allocations a
    JOIN students s ON a.student_id = s.id
    JOIN rooms r ON a.room_id = r.id
    ORDER BY a.allocation_date DESC, a.id DESC
    LIMIT 5
")->fetchAll();

// 3. Fetch Recent Complaints (Latest 5)
$recent_complaints = $db->query("
    SELECT c.*, s.student_id_no, s.full_name as student_name, r.room_number
    FROM complaints c
    JOIN students s ON c.student_id = s.id
    LEFT JOIN rooms r ON c.room_id = r.id
    ORDER BY c.complaint_date DESC
    LIMIT 5
")->fetchAll();

// 4. Fetch Recent Fees (Latest 5)
$recent_fees = $db->query("
    SELECT f.*, s.student_id_no, s.full_name as student_name
    FROM fees f
    JOIN students s ON f.student_id = s.id
    ORDER BY f.payment_date DESC, f.id DESC
    LIMIT 5
")->fetchAll();

// 5. Fetch Recent Leave Requests (Latest 5)
$recent_leaves = $db->query("
    SELECT l.*, s.student_id_no, s.full_name as student_name
    FROM leave_requests l
    JOIN students s ON l.student_id = s.id
    ORDER BY l.applied_at DESC
    LIMIT 5
")->fetchAll();
?>

<!-- Statistics Overview Cards -->
<div class="stats-grid">
    <!-- Active Students -->
    <div class="stat-card">
        <div class="stat-info">
            <h4>Total Residents</h4>
            <div class="stat-value"><?php echo $total_students; ?></div>
            <div class="stat-subtitle">Registered Students</div>
        </div>
        <div class="stat-icon blue">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
        </div>
    </div>

    <!-- Room Capacity & Occupancy -->
    <div class="stat-card">
        <div class="stat-info">
            <h4>Occupancy</h4>
            <div class="stat-value"><?php echo $total_occupied; ?> / <?php echo $total_capacity; ?></div>
            <div class="stat-subtitle"><?php echo $available_beds; ?> Beds Available</div>
        </div>
        <div class="stat-icon green">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
        </div>
    </div>

    <!-- Total Rooms -->
    <div class="stat-card">
        <div class="stat-info">
            <h4>Total Rooms</h4>
            <div class="stat-value"><?php echo $total_rooms; ?></div>
            <div class="stat-subtitle">Across All Floors</div>
        </div>
        <div class="stat-icon purple">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="3" width="7" height="7"></rect>
                <rect x="14" y="3" width="7" height="7"></rect>
                <rect x="14" y="14" width="7" height="7"></rect>
                <rect x="3" y="14" width="7" height="7"></rect>
            </svg>
        </div>
    </div>

    <!-- Total Fee Collected -->
    <div class="stat-card">
        <div class="stat-info">
            <h4>Fee Collections</h4>
            <div class="stat-value"><?php echo format_currency($total_fees_collected); ?></div>
            <div class="stat-subtitle">Total Revenue Recorded</div>
        </div>
        <div class="stat-icon amber">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="12" y1="1" x2="12" y2="23"></line>
                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
            </svg>
        </div>
    </div>

    <!-- Pending Complaints -->
    <div class="stat-card">
        <div class="stat-info">
            <h4>Complaints</h4>
            <div class="stat-value"><?php echo $pending_complaints; ?></div>
            <div class="stat-subtitle">Pending Attention</div>
        </div>
        <div class="stat-icon rose">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
            </svg>
        </div>
    </div>

    <!-- Pending Leave Requests -->
    <div class="stat-card">
        <div class="stat-info">
            <h4>Leave Requests</h4>
            <div class="stat-value"><?php echo $pending_leaves; ?></div>
            <div class="stat-subtitle">Awaiting Approval</div>
        </div>
        <div class="stat-icon cyan">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
                <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
        </div>
    </div>
</div>

<!-- Quick Shortcuts -->
<div class="card" style="margin-bottom: 28px;">
    <div class="card-header">
        <div class="card-title">⚡ Quick Management Shortcuts</div>
    </div>
    <div class="card-body" style="display: flex; gap: 12px; flex-wrap: wrap;">
        <a href="<?php echo base_url('admin/student-add.php'); ?>" class="btn btn-primary">
            + Register Student
        </a>
        <a href="<?php echo base_url('admin/room-add.php'); ?>" class="btn btn-secondary">
            + Add New Room
        </a>
        <a href="<?php echo base_url('admin/allocations.php'); ?>" class="btn btn-success">
            🛏️ Allocate Bed
        </a>
        <a href="<?php echo base_url('admin/fee-add.php'); ?>" class="btn btn-warning">
            💳 Collect Fee
        </a>
        <a href="<?php echo base_url('admin/complaints.php'); ?>" class="btn btn-secondary">
            🛠️ Review Complaints (<?php echo $pending_complaints; ?>)
        </a>
        <a href="<?php echo base_url('admin/leaves.php'); ?>" class="btn btn-secondary">
            📋 Review Leaves (<?php echo $pending_leaves; ?>)
        </a>
    </div>
</div>

<!-- Two-Column Layout for Recent Activities -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(450px, 1fr)); gap: 24px;">

    <!-- Recent Allocations -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">🛏️ Active Room Allocations</div>
            <a href="<?php echo base_url('admin/allocations.php'); ?>" class="btn btn-secondary btn-sm">View All</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Room</th>
                        <th>Bed</th>
                        <th>Allocated Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_allocations)): ?>
                        <tr><td colspan="5" class="empty-state">No allocations found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recent_allocations as $alloc): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($alloc['student_name']); ?></strong>
                                    <div style="font-size: 11px; color: var(--text-muted);"><?php echo htmlspecialchars($alloc['student_id_no']); ?></div>
                                </td>
                                <td>Room <?php echo htmlspecialchars($alloc['room_number']); ?></td>
                                <td><?php echo htmlspecialchars($alloc['bed_number'] ?? '—'); ?></td>
                                <td><?php echo format_date($alloc['allocation_date']); ?></td>
                                <td>
                                    <span class="badge <?php echo ($alloc['status'] === 'Active') ? 'badge-success' : 'badge-secondary'; ?>">
                                        <?php echo htmlspecialchars($alloc['status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent Complaints -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">🛠️ Recent Complaints</div>
            <a href="<?php echo base_url('admin/complaints.php'); ?>" class="btn btn-secondary btn-sm">View All</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Issue</th>
                        <th>Category</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_complaints)): ?>
                        <tr><td colspan="5" class="empty-state">No complaints logged.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recent_complaints as $comp): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($comp['student_name']); ?></strong>
                                    <div style="font-size: 11px; color: var(--text-muted);">Rm <?php echo htmlspecialchars($comp['room_number'] ?? '—'); ?></div>
                                </td>
                                <td title="<?php echo htmlspecialchars($comp['description']); ?>">
                                    <?php echo htmlspecialchars(mb_strimwidth($comp['title'], 0, 24, '...')); ?>
                                </td>
                                <td><span class="badge badge-secondary"><?php echo htmlspecialchars($comp['category']); ?></span></td>
                                <td><?php echo format_date($comp['complaint_date']); ?></td>
                                <td>
                                    <?php
                                    $c_badge = 'badge-warning';
                                    if ($comp['status'] === 'Resolved') $c_badge = 'badge-success';
                                    elseif ($comp['status'] === 'In Progress') $c_badge = 'badge-info';
                                    elseif ($comp['status'] === 'Rejected') $c_badge = 'badge-danger';
                                    ?>
                                    <span class="badge <?php echo $c_badge; ?>">
                                        <?php echo htmlspecialchars($comp['status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent Fee Payments -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">💳 Recent Fee Transactions</div>
            <a href="<?php echo base_url('admin/fees.php'); ?>" class="btn btn-secondary btn-sm">View All</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Receipt</th>
                        <th>Student</th>
                        <th>Amount</th>
                        <th>Mode</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_fees)): ?>
                        <tr><td colspan="5" class="empty-state">No fee records found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recent_fees as $fee): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($fee['receipt_no']); ?></strong></td>
                                <td><?php echo htmlspecialchars($fee['student_name']); ?></td>
                                <td><strong><?php echo format_currency($fee['amount']); ?></strong></td>
                                <td><span class="badge badge-primary"><?php echo htmlspecialchars($fee['payment_method']); ?></span></td>
                                <td><?php echo format_date($fee['payment_date']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent Leave Requests -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">📋 Recent Leave Applications</div>
            <a href="<?php echo base_url('admin/leaves.php'); ?>" class="btn btn-secondary btn-sm">View All</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Leave Type</th>
                        <th>Duration</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_leaves)): ?>
                        <tr><td colspan="4" class="empty-state">No leave applications found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recent_leaves as $lv): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($lv['student_name']); ?></strong>
                                    <div style="font-size: 11px; color: var(--text-muted);"><?php echo htmlspecialchars($lv['student_id_no']); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($lv['leave_type']); ?></td>
                                <td><?php echo format_date($lv['start_date']); ?> to <?php echo format_date($lv['end_date']); ?></td>
                                <td>
                                    <?php
                                    $l_badge = 'badge-warning';
                                    if ($lv['status'] === 'Approved') $l_badge = 'badge-success';
                                    elseif ($lv['status'] === 'Rejected') $l_badge = 'badge-danger';
                                    ?>
                                    <span class="badge <?php echo $l_badge; ?>">
                                        <?php echo htmlspecialchars($lv['status']); ?>
                                    </span>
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
