<?php
/**
 * Student Portal - Apply for Leave & Track Requests
 */
require_once __DIR__ . '/../config/database.php';
require_student_login();

$db = get_db();
$student_id = $_SESSION['student_id'];
$errors = [];

// Handle Leave Application Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'apply_leave') {
    $leave_type = sanitize($_POST['leave_type'] ?? 'Home Visit');
    $start_date = sanitize($_POST['start_date'] ?? '');
    $end_date = sanitize($_POST['end_date'] ?? '');
    $reason = sanitize($_POST['reason'] ?? '');

    if (empty($start_date)) $errors[] = 'Start date is required.';
    if (empty($end_date)) $errors[] = 'End date is required.';
    if ($end_date < $start_date) $errors[] = 'End date cannot be earlier than start date.';
    if (empty($reason)) $errors[] = 'Please specify a valid reason for your leave request.';

    if (empty($errors)) {
        try {
            $stmt = $db->prepare("
                INSERT INTO leave_requests (student_id, leave_type, start_date, end_date, reason, status)
                VALUES (?, ?, ?, ?, ?, 'Pending')
            ");
            $stmt->execute([$student_id, $leave_type, $start_date, $end_date, $reason]);

            set_flash('success', 'Leave application submitted successfully. Awaiting warden approval.');
            header('Location: ' . base_url('student/leave-requests.php'));
            exit;
        } catch (Exception $e) {
            $errors[] = 'Error submitting leave request: ' . $e->getMessage();
        }
    }
}

// Fetch All Leave Requests by this Student
$stmt = $db->prepare("
    SELECT * FROM leave_requests 
    WHERE student_id = ? 
    ORDER BY applied_at DESC
");
$stmt->execute([$student_id]);
$leaves = $stmt->fetchAll();

$page_title = 'Leave Applications & Out-Pass';
require_once __DIR__ . '/../includes/student_header.php';
?>

<!-- Apply for Leave Form -->
<div class="card" style="margin-bottom: 28px;">
    <div class="card-header">
        <div class="card-title">📝 Apply for Hostel Gate Pass / Leave</div>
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
            <input type="hidden" name="action" value="apply_leave">
            
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="leave_type">Leave Category <span class="required">*</span></label>
                    <?php $lt = $_POST['leave_type'] ?? 'Home Visit'; ?>
                    <select id="leave_type" name="leave_type" class="form-control" required>
                        <option value="Home Visit" <?php echo ($lt === 'Home Visit') ? 'selected' : ''; ?>>Home Visit</option>
                        <option value="Medical" <?php echo ($lt === 'Medical') ? 'selected' : ''; ?>>Medical / Doctor Visit</option>
                        <option value="Academic" <?php echo ($lt === 'Academic') ? 'selected' : ''; ?>>Academic / Conference / Exam</option>
                        <option value="Emergency" <?php echo ($lt === 'Emergency') ? 'selected' : ''; ?>>Family Emergency</option>
                        <option value="Vacation" <?php echo ($lt === 'Vacation') ? 'selected' : ''; ?>>Semester Break / Vacation</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="start_date">Departure Date <span class="required">*</span></label>
                    <input type="date" id="start_date" name="start_date" class="form-control" required min="<?php echo date('Y-m-d'); ?>"
                           value="<?php echo htmlspecialchars($_POST['start_date'] ?? date('Y-m-d')); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="end_date">Return Date <span class="required">*</span></label>
                    <input type="date" id="end_date" name="end_date" class="form-control" required min="<?php echo date('Y-m-d'); ?>"
                           value="<?php echo htmlspecialchars($_POST['end_date'] ?? date('Y-m-d', strtotime('+3 days'))); ?>">
                </div>

                <div class="form-group full-width">
                    <label class="form-label" for="reason">Reason for Leave & Destination <span class="required">*</span></label>
                    <textarea id="reason" name="reason" class="form-control" rows="3" required
                              placeholder="Describe purpose of visit, destination city, emergency contact details during leave..."><?php echo htmlspecialchars($_POST['reason'] ?? ''); ?></textarea>
                </div>
            </div>

            <div class="form-actions" style="margin-top: 10px; padding-top: 16px;">
                <button type="submit" class="btn btn-primary">
                    ✓ Submit Leave Application
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Leave Requests History -->
<div class="card">
    <div class="card-header">
        <div class="card-title">📋 My Leave History (<?php echo count($leaves); ?>)</div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Leave ID</th>
                        <th>Type</th>
                        <th>From Date</th>
                        <th>To Date</th>
                        <th>Reason</th>
                        <th>Applied On</th>
                        <th>Status</th>
                        <th>Warden Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($leaves)): ?>
                        <tr><td colspan="8" class="empty-state">No leave applications submitted yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($leaves as $l): ?>
                            <tr>
                                <td><strong>#LV-<?php echo str_pad($l['id'], 3, '0', STR_PAD_LEFT); ?></strong></td>
                                <td><span class="badge badge-secondary"><?php echo htmlspecialchars($l['leave_type']); ?></span></td>
                                <td><strong><?php echo format_date($l['start_date']); ?></strong></td>
                                <td><strong><?php echo format_date($l['end_date']); ?></strong></td>
                                <td style="max-width: 250px;"><?php echo nl2br(htmlspecialchars($l['reason'])); ?></td>
                                <td><?php echo format_datetime($l['applied_at']); ?></td>
                                <td>
                                    <?php
                                    $lb = 'badge-warning';
                                    if ($l['status'] === 'Approved') $lb = 'badge-success';
                                    elseif ($l['status'] === 'Rejected') $lb = 'badge-danger';
                                    ?>
                                    <span class="badge <?php echo $lb; ?>"><?php echo htmlspecialchars($l['status']); ?></span>
                                </td>
                                <td>
                                    <?php if (!empty($l['admin_remarks'])): ?>
                                        <div style="font-size: 13px; color: #0369a1; background: #f0f9ff; padding: 6px 10px; border-radius: 6px; border-left: 3px solid #0284c7;">
                                            <?php echo htmlspecialchars($l['admin_remarks']); ?>
                                        </div>
                                    <?php else: ?>
                                        <span style="font-size: 12px; color: var(--text-muted);">Awaiting decision</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/student_footer.php'; ?>
