<?php
/**
 * Student Portal - Lodge & Track Complaints
 */
require_once __DIR__ . '/../config/database.php';
require_student_login();

$db = get_db();
$student_id = $_SESSION['student_id'];
$errors = [];

// Fetch active room of this student
$alloc_stmt = $db->prepare("SELECT room_id FROM allocations WHERE student_id = ? AND status = 'Active' LIMIT 1");
$alloc_stmt->execute([$student_id]);
$current_room_id = $alloc_stmt->fetchColumn() ?: null;

// Handle Complaint Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_complaint') {
    $title = sanitize($_POST['title'] ?? '');
    $category = sanitize($_POST['category'] ?? 'Maintenance');
    $description = sanitize($_POST['description'] ?? '');

    if (empty($title)) $errors[] = 'Please specify a title or subject for your complaint.';
    if (empty($description)) $errors[] = 'Please provide a detailed description of the issue.';

    if (empty($errors)) {
        try {
            $stmt = $db->prepare("
                INSERT INTO complaints (student_id, room_id, title, category, description, status)
                VALUES (?, ?, ?, ?, ?, 'Pending')
            ");
            $stmt->execute([$student_id, $current_room_id, $title, $category, $description]);

            set_flash('success', 'Your complaint has been submitted successfully to hostel administration.');
            header('Location: ' . base_url('student/complaints.php'));
            exit;
        } catch (Exception $e) {
            $errors[] = 'Error submitting complaint: ' . $e->getMessage();
        }
    }
}

// Fetch All Complaints by this Student
$stmt = $db->prepare("
    SELECT c.*, r.room_number 
    FROM complaints c
    LEFT JOIN rooms r ON c.room_id = r.id
    WHERE c.student_id = ?
    ORDER BY c.complaint_date DESC
");
$stmt->execute([$student_id]);
$complaints = $stmt->fetchAll();

$page_title = 'My Complaints & Maintenance Tickets';
require_once __DIR__ . '/../includes/student_header.php';
?>

<!-- Submit Complaint Card -->
<div class="card" style="margin-bottom: 28px;">
    <div class="card-header">
        <div class="card-title">✍️ Submit New Maintenance Ticket / Complaint</div>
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
            <input type="hidden" name="action" value="submit_complaint">
            
            <div class="form-grid">
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label class="form-label" for="title">Complaint Subject / Title <span class="required">*</span></label>
                    <input type="text" id="title" name="title" class="form-control" required
                           placeholder="e.g. Wi-Fi router disconnection, Leaking bathroom tap, Fan not rotating"
                           value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="category">Category <span class="required">*</span></label>
                    <?php $cat = $_POST['category'] ?? 'Maintenance'; ?>
                    <select id="category" name="category" class="form-control" required>
                        <option value="Maintenance" <?php echo ($cat === 'Maintenance') ? 'selected' : ''; ?>>Maintenance / Furniture</option>
                        <option value="Electricity" <?php echo ($cat === 'Electricity') ? 'selected' : ''; ?>>Electricity / Lights / Fan</option>
                        <option value="Plumbing" <?php echo ($cat === 'Plumbing') ? 'selected' : ''; ?>>Plumbing / Water / Washroom</option>
                        <option value="Cleanliness" <?php echo ($cat === 'Cleanliness') ? 'selected' : ''; ?>>Cleanliness / Housekeeping</option>
                        <option value="Wi-Fi" <?php echo ($cat === 'Wi-Fi') ? 'selected' : ''; ?>>Wi-Fi / Internet</option>
                        <option value="Food / Mess" <?php echo ($cat === 'Food / Mess') ? 'selected' : ''; ?>>Food / Mess</option>
                        <option value="Other" <?php echo ($cat === 'Other') ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label class="form-label" for="description">Detailed Description <span class="required">*</span></label>
                    <textarea id="description" name="description" class="form-control" rows="3" required
                              placeholder="Please explain the exact issue and location inside the room/corridor..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                </div>
            </div>

            <div class="form-actions" style="margin-top: 10px; padding-top: 16px;">
                <button type="submit" class="btn btn-primary">
                    ✓ Submit Ticket
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Complaints History Card -->
<div class="card">
    <div class="card-header">
        <div class="card-title">🛠️ My Submitted Complaints (<?php echo count($complaints); ?>)</div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Ticket ID</th>
                        <th>Subject</th>
                        <th>Category</th>
                        <th>Submitted On</th>
                        <th>Status</th>
                        <th>Warden Notes / Resolution</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($complaints)): ?>
                        <tr><td colspan="6" class="empty-state">You have not submitted any complaints yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($complaints as $c): ?>
                            <tr>
                                <td><strong>#CMP-<?php echo str_pad($c['id'], 3, '0', STR_PAD_LEFT); ?></strong></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($c['title']); ?></strong>
                                    <div style="font-size: 13px; color: var(--text-muted); margin-top: 3px;">
                                        <?php echo nl2br(htmlspecialchars($c['description'])); ?>
                                    </div>
                                </td>
                                <td><span class="badge badge-secondary"><?php echo htmlspecialchars($c['category']); ?></span></td>
                                <td><?php echo format_datetime($c['complaint_date']); ?></td>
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
                                    <?php if (!empty($c['resolution_notes'])): ?>
                                        <div style="font-size: 13px; color: #065f46; background: #ecfdf5; padding: 6px 10px; border-radius: 6px; border-left: 3px solid #10b981;">
                                            <?php echo htmlspecialchars($c['resolution_notes']); ?>
                                        </div>
                                    <?php else: ?>
                                        <span style="font-size: 12px; color: var(--text-muted);">Awaiting inspection</span>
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
