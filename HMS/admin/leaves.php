<?php
/**
 * Leave Requests Management - Admin View & Approval
 */
require_once __DIR__ . '/../config/database.php';
require_admin_login();

$db = get_db();

// Handle Approval / Rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'review_leave') {
    $leave_id = (int)($_POST['leave_id'] ?? $_POST['id'] ?? 0);
    $decision = sanitize($_POST['decision'] ?? 'Pending');
    $admin_remarks = sanitize($_POST['admin_remarks'] ?? '');

    if ($leave_id > 0 && in_array($decision, ['Approved', 'Rejected', 'Pending'])) {
        try {
            $stmt = $db->prepare("
                UPDATE leave_requests 
                SET status = ?, admin_remarks = ? 
                WHERE id = ?
            ");
            $stmt->execute([$decision, $admin_remarks, $leave_id]);
            set_flash('success', 'Leave application marked as "' . htmlspecialchars($decision) . '".');
            header('Location: ' . base_url('admin/leaves.php'));
            exit;
        } catch (Exception $e) {
            set_flash('danger', 'Error updating leave application: ' . $e->getMessage());
        }
    } else {
        set_flash('danger', 'Invalid leave request selected.');
        header('Location: ' . base_url('admin/leaves.php'));
        exit;
    }
}

// Fetch All Leave Requests
$query = "
    SELECT l.*, 
           s.student_id_no, s.full_name as student_name, s.phone as student_phone, s.emergency_contact,
           r.room_number
    FROM leave_requests l
    JOIN students s ON l.student_id = s.id
    LEFT JOIN allocations a ON s.id = a.student_id AND a.status = 'Active'
    LEFT JOIN rooms r ON a.room_id = r.id
    ORDER BY 
        CASE l.status 
            WHEN 'Pending' THEN 1 
            WHEN 'Approved' THEN 2 
            ELSE 3 
        END,
        l.applied_at DESC
";
$leaves = $db->query($query)->fetchAll();

$pending_count = 0;
$approved_count = 0;
$rejected_count = 0;

foreach ($leaves as $lv) {
    if ($lv['status'] === 'Pending') $pending_count++;
    elseif ($lv['status'] === 'Approved') $approved_count++;
    elseif ($lv['status'] === 'Rejected') $rejected_count++;
}

$page_title = 'Leave Applications';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Leave Summary Cards -->
<div class="stats-grid" style="margin-bottom: 24px;">
    <div class="stat-card">
        <div class="stat-info">
            <h4>Pending Approvals</h4>
            <div class="stat-value" style="color: var(--warning-dark);"><?php echo $pending_count; ?></div>
            <div class="stat-subtitle">Awaiting Warden Decision</div>
        </div>
        <div class="stat-icon amber">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <h4>Approved Leaves</h4>
            <div class="stat-value" style="color: var(--success-dark);"><?php echo $approved_count; ?></div>
            <div class="stat-subtitle">Gate Pass Granted</div>
        </div>
        <div class="stat-icon green">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <h4>Rejected Requests</h4>
            <div class="stat-value" style="color: var(--danger);"><?php echo $rejected_count; ?></div>
            <div class="stat-subtitle">Declined Requests</div>
        </div>
        <div class="stat-icon rose">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="15" y1="9" x2="9" y2="15"></line>
                <line x1="9" y1="9" x2="15" y2="15"></line>
            </svg>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">
            📋 Resident Leave Applications (<?php echo count($leaves); ?> Total)
        </div>
    </div>
    <div class="card-body">
        <!-- Search and Filter Bar -->
        <div class="search-filter-bar">
            <div class="search-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" placeholder="Search leave, resident, ID..." data-table-search="leavesTable">
            </div>
            <div class="filter-group">
                <select class="filter-select" data-table-filter="leavesTable" data-col-index="2">
                    <option value="">All Leave Types</option>
                    <option value="Home Visit">Home Visit</option>
                    <option value="Medical">Medical</option>
                    <option value="Academic">Academic</option>
                    <option value="Emergency">Emergency</option>
                    <option value="Vacation">Vacation</option>
                </select>
                <select class="filter-select" data-table-filter="leavesTable" data-col-index="5">
                    <option value="">All Statuses</option>
                    <option value="Pending">Pending</option>
                    <option value="Approved">Approved</option>
                    <option value="Rejected">Rejected</option>
                </select>
            </div>
        </div>

        <!-- Leaves Table -->
        <div class="table-responsive">
            <table class="data-table" id="leavesTable">
                <thead>
                    <tr>
                        <th>Leave ID</th>
                        <th>Resident</th>
                        <th>Type</th>
                        <th>Dates & Duration</th>
                        <th>Reason for Leave</th>
                        <th>Status</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($leaves)): ?>
                        <tr class="no-filter"><td colspan="7" class="empty-state">No leave applications found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($leaves as $lv): ?>
                            <?php 
                                $start = strtotime($lv['start_date']);
                                $end = strtotime($lv['end_date']);
                                $days = ($end >= $start) ? round(($end - $start) / 86400) + 1 : 1;
                            ?>
                            <tr>
                                <td><strong>#LV-<?php echo str_pad($lv['id'], 3, '0', STR_PAD_LEFT); ?></strong></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($lv['student_name']); ?></strong>
                                    <div style="font-size: 11px; color: var(--text-muted);">
                                        <?php echo htmlspecialchars($lv['student_id_no']); ?>
                                        <?php if (!empty($lv['room_number'])): ?> • Rm <?php echo htmlspecialchars($lv['room_number']); ?><?php endif; ?>
                                    </div>
                                </td>
                                <td><span class="badge badge-secondary"><?php echo htmlspecialchars($lv['leave_type']); ?></span></td>
                                <td>
                                    <div><strong><?php echo format_date($lv['start_date']); ?></strong> to <strong><?php echo format_date($lv['end_date']); ?></strong></div>
                                    <div style="font-size: 11px; color: var(--text-muted);"><?php echo $days; ?> day(s) duration</div>
                                </td>
                                <td style="max-width: 280px;">
                                    <div><?php echo nl2br(htmlspecialchars($lv['reason'])); ?></div>
                                    <?php if (!empty($lv['admin_remarks'])): ?>
                                        <div style="font-size: 11px; color: #0369a1; background: #f0f9ff; padding: 4px 8px; border-radius: 4px; margin-top: 4px; border-left: 3px solid #0284c7;">
                                            <strong>Warden Remark:</strong> <?php echo htmlspecialchars($lv['admin_remarks']); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $lb = 'badge-warning';
                                    if ($lv['status'] === 'Approved') $lb = 'badge-success';
                                    elseif ($lv['status'] === 'Rejected') $lb = 'badge-danger';
                                    ?>
                                    <span class="badge <?php echo $lb; ?>"><?php echo htmlspecialchars($lv['status']); ?></span>
                                </td>
                                <td>
                                    <div class="action-buttons" style="justify-content: flex-end;">
                                        <button type="button" 
                                                class="btn btn-primary btn-sm"
                                                data-open-modal="reviewLeaveModal"
                                                data-id="<?php echo $lv['id']; ?>"
                                                data-title="Review: <?php echo htmlspecialchars($lv['student_name']) . ' (' . htmlspecialchars($lv['leave_type']) . ')'; ?>"
                                                data-status="<?php echo $lv['status']; ?>"
                                                data-notes="<?php echo htmlspecialchars($lv['admin_remarks'] ?? ''); ?>">
                                            Review
                                        </button>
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

<!-- Modal for Reviewing Leave Request -->
<div class="modal-overlay" id="reviewLeaveModal">
    <div class="modal-container">
        <div class="modal-header">
            <h3>Review Leave Application</h3>
            <button type="button" class="modal-close" data-close-modal>&times;</button>
        </div>
        <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
            <input type="hidden" name="action" value="review_leave">
            <input type="hidden" name="leave_id" id="modal_leave_id">
            
            <div class="modal-body">
                <div style="font-weight: 600; margin-bottom: 16px; color: var(--primary);" class="modal-dynamic-title">
                    Resident Leave Request
                </div>

                <div class="form-group">
                    <label class="form-label" for="decision_select">Decision <span class="required">*</span></label>
                    <select name="decision" id="decision_select" class="form-control" required>
                        <option value="Approved">✓ Approve Leave (Grant Gate Pass)</option>
                        <option value="Rejected">✗ Reject Application</option>
                        <option value="Pending">⌛ Keep Pending</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="admin_remarks">Warden Remarks / Instructions</label>
                    <textarea name="admin_remarks" id="admin_remarks" class="form-control" rows="3" placeholder="e.g. Approved. Must report back to hostel warden by 8:00 PM on return date."></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
                <button type="submit" class="btn btn-primary">✓ Confirm Decision</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
