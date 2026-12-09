<?php
/**
 * Complaint Management - Admin View & Status Updater
 */
require_once __DIR__ . '/../config/database.php';
require_admin_login();

$db = get_db();

// Handle Status Update Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $complaint_id = (int)($_POST['complaint_id'] ?? $_POST['id'] ?? 0);
    $status = sanitize($_POST['status'] ?? 'Pending');
    $resolution_notes = sanitize($_POST['resolution_notes'] ?? '');

    if ($complaint_id > 0) {
        try {
            $stmt = $db->prepare("
                UPDATE complaints 
                SET status = ?, resolution_notes = ? 
                WHERE id = ?
            ");
            $stmt->execute([$status, $resolution_notes, $complaint_id]);
            set_flash('success', 'Complaint status updated to "' . htmlspecialchars($status) . '".');
            header('Location: ' . base_url('admin/complaints.php'));
            exit;
        } catch (Exception $e) {
            set_flash('danger', 'Error updating complaint: ' . $e->getMessage());
        }
    } else {
        set_flash('danger', 'Invalid complaint ID selected.');
        header('Location: ' . base_url('admin/complaints.php'));
        exit;
    }
}

// Fetch All Complaints
$query = "
    SELECT c.*, 
           s.student_id_no, s.full_name as student_name, s.phone as student_phone,
           r.room_number
    FROM complaints c
    JOIN students s ON c.student_id = s.id
    LEFT JOIN rooms r ON c.room_id = r.id
    ORDER BY 
        CASE c.status 
            WHEN 'Pending' THEN 1 
            WHEN 'In Progress' THEN 2 
            WHEN 'Resolved' THEN 3 
            ELSE 4 
        END,
        c.complaint_date DESC
";
$complaints = $db->query($query)->fetchAll();

// Count stats
$pending_count = 0;
$in_prog_count = 0;
$resolved_count = 0;

foreach ($complaints as $c) {
    if ($c['status'] === 'Pending') $pending_count++;
    elseif ($c['status'] === 'In Progress') $in_prog_count++;
    elseif ($c['status'] === 'Resolved') $resolved_count++;
}

$page_title = 'Hostel Complaints';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Complaint Summary Cards -->
<div class="stats-grid" style="margin-bottom: 24px;">
    <div class="stat-card">
        <div class="stat-info">
            <h4>Pending Issues</h4>
            <div class="stat-value" style="color: var(--danger);"><?php echo $pending_count; ?></div>
            <div class="stat-subtitle">Requires Attention</div>
        </div>
        <div class="stat-icon rose">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <h4>In Progress</h4>
            <div class="stat-value" style="color: var(--info-dark);"><?php echo $in_prog_count; ?></div>
            <div class="stat-subtitle">Technicians Assigned</div>
        </div>
        <div class="stat-icon cyan">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 2v4m0 12v4M4.93 4.93l2.83 2.83m8.48 8.48l2.83 2.83M2 12h4m12 0h4M4.93 19.07l2.83-2.83m8.48-8.48l2.83-2.83"></path>
            </svg>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <h4>Resolved Tickets</h4>
            <div class="stat-value" style="color: var(--success-dark);"><?php echo $resolved_count; ?></div>
            <div class="stat-subtitle">Successfully Closed</div>
        </div>
        <div class="stat-icon green">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">
            🛠️ Resident Complaint Tickets (<?php echo count($complaints); ?> Total)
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
                <input type="text" placeholder="Search complaints, resident, room..." data-table-search="complaintsTable">
            </div>
            <div class="filter-group">
                <select class="filter-select" data-table-filter="complaintsTable" data-col-index="3">
                    <option value="">All Categories</option>
                    <option value="Maintenance">Maintenance</option>
                    <option value="Electricity">Electricity</option>
                    <option value="Plumbing">Plumbing</option>
                    <option value="Cleanliness">Cleanliness</option>
                    <option value="Wi-Fi">Wi-Fi</option>
                    <option value="Food / Mess">Food / Mess</option>
                </select>
                <select class="filter-select" data-table-filter="complaintsTable" data-col-index="5">
                    <option value="">All Statuses</option>
                    <option value="Pending">Pending</option>
                    <option value="In Progress">In Progress</option>
                    <option value="Resolved">Resolved</option>
                    <option value="Rejected">Rejected</option>
                </select>
            </div>
        </div>

        <!-- Complaints Table -->
        <div class="table-responsive">
            <table class="data-table" id="complaintsTable">
                <thead>
                    <tr>
                        <th>Ticket #</th>
                        <th>Resident</th>
                        <th>Complaint Details</th>
                        <th>Category</th>
                        <th>Lodged Date</th>
                        <th>Status</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($complaints)): ?>
                        <tr class="no-filter"><td colspan="7" class="empty-state">No complaints lodged yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($complaints as $c): ?>
                            <tr>
                                <td><strong>#CMP-<?php echo str_pad($c['id'], 3, '0', STR_PAD_LEFT); ?></strong></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($c['student_name']); ?></strong>
                                    <div style="font-size: 11px; color: var(--text-muted);">
                                        <?php echo htmlspecialchars($c['student_id_no']); ?> 
                                        <?php if (!empty($c['room_number'])): ?> • Rm <?php echo htmlspecialchars($c['room_number']); ?><?php endif; ?>
                                    </div>
                                </td>
                                <td style="max-width: 300px;">
                                    <div style="font-weight: 600; color: var(--text-main);"><?php echo htmlspecialchars($c['title']); ?></div>
                                    <div style="font-size: 13px; color: var(--text-muted); margin-top: 2px;">
                                        <?php echo nl2br(htmlspecialchars($c['description'])); ?>
                                    </div>
                                    <?php if (!empty($c['resolution_notes'])): ?>
                                        <div style="font-size: 11px; color: #065f46; background: #ecfdf5; padding: 4px 8px; border-radius: 4px; margin-top: 6px; border-left: 3px solid #10b981;">
                                            <strong>Admin Note:</strong> <?php echo htmlspecialchars($c['resolution_notes']); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge badge-secondary"><?php echo htmlspecialchars($c['category']); ?></span></td>
                                <td>
                                    <div><?php echo format_date($c['complaint_date']); ?></div>
                                    <div style="font-size: 11px; color: var(--text-muted);"><?php echo format_datetime($c['complaint_date'], 'h:i A'); ?></div>
                                </td>
                                <td>
                                    <?php
                                    $cb = 'badge-warning';
                                    if ($c['status'] === 'Resolved') $cb = 'badge-success';
                                    elseif ($c['status'] === 'In Progress') $cb = 'badge-info';
                                    elseif ($c['status'] === 'Rejected') $cb = 'badge-danger';
                                    ?>
                                    <span class="badge <?php echo $cb; ?>"><?php echo htmlspecialchars($c['status']); ?></span>
                                </td>
                                <td>
                                    <div class="action-buttons" style="justify-content: flex-end;">
                                        <button type="button" 
                                                class="btn btn-primary btn-sm"
                                                data-open-modal="updateComplaintModal"
                                                data-id="<?php echo $c['id']; ?>"
                                                data-title="<?php echo htmlspecialchars($c['title']); ?>"
                                                data-status="<?php echo $c['status']; ?>"
                                                data-notes="<?php echo htmlspecialchars($c['resolution_notes'] ?? ''); ?>">
                                            Update Status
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

<!-- Modal for Updating Complaint Status -->
<div class="modal-overlay" id="updateComplaintModal">
    <div class="modal-container">
        <div class="modal-header">
            <h3>Update Complaint Status</h3>
            <button type="button" class="modal-close" data-close-modal>&times;</button>
        </div>
        <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="complaint_id" id="modal_complaint_id">
            
            <div class="modal-body">
                <div style="font-weight: 600; margin-bottom: 16px; color: var(--primary);" class="modal-dynamic-title">
                    Complaint Title
                </div>

                <div class="form-group">
                    <label class="form-label" for="status_select">New Status <span class="required">*</span></label>
                    <select name="status" id="status_select" class="form-control" required>
                        <option value="Pending">Pending</option>
                        <option value="In Progress">In Progress (Work Assigned)</option>
                        <option value="Resolved">Resolved (Work Completed)</option>
                        <option value="Rejected">Rejected</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="resolution_notes">Resolution Notes / Warden Remarks</label>
                    <textarea name="resolution_notes" id="resolution_notes" class="form-control" rows="3" placeholder="e.g. Plumber replaced tap washer on 16-Aug; issue resolved."></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
                <button type="submit" class="btn btn-primary">✓ Save Status Update</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
