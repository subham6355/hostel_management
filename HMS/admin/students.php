<?php
/**
 * Student Management - List View
 */
$page_title = 'Student Management';
require_once __DIR__ . '/../includes/header.php';

$db = get_db();

// Fetch all students with their current active room allocation (if any)
$query = "
    SELECT s.*, 
           r.room_number,
           r.room_type,
           a.bed_number,
           a.allocation_date
    FROM students s
    LEFT JOIN allocations a ON s.id = a.student_id AND a.status = 'Active'
    LEFT JOIN rooms r ON a.room_id = r.id
    ORDER BY s.id DESC
";
$students = $db->query($query)->fetchAll();
?>

<div class="card">
    <div class="card-header">
        <div class="card-title">
            👥 Registered Hostel Residents (<?php echo count($students); ?>)
        </div>
        <div class="card-actions">
            <a href="<?php echo base_url('admin/student-add.php'); ?>" class="btn btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Register New Student
            </a>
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
                <input type="text" placeholder="Search by name, ID, email, phone..." data-table-search="studentsTable">
            </div>
            <div class="filter-group">
                <select class="filter-select" data-table-filter="studentsTable" data-col-index="4">
                    <option value="">All Genders</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                    <option value="Other">Other</option>
                </select>
                <select class="filter-select" data-table-filter="studentsTable" data-col-index="6">
                    <option value="">All Statuses</option>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                    <option value="Graduated">Graduated</option>
                </select>
            </div>
        </div>

        <!-- Students Table -->
        <div class="table-responsive">
            <table class="data-table" id="studentsTable">
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Full Name</th>
                        <th>Contact</th>
                        <th>Allocated Room</th>
                        <th>Gender</th>
                        <th>Registered Date</th>
                        <th>Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr class="no-filter"><td colspan="8" class="empty-state">No student records found. Click "Register New Student" to add one.</td></tr>
                    <?php else: ?>
                        <?php foreach ($students as $stu): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($stu['student_id_no']); ?></strong>
                                </td>
                                <td>
                                    <div style="font-weight: 600; color: var(--text-main);"><?php echo htmlspecialchars($stu['full_name']); ?></div>
                                    <div style="font-size: 12px; color: var(--text-muted);"><?php echo htmlspecialchars($stu['email']); ?></div>
                                </td>
                                <td>
                                    <div><?php echo htmlspecialchars($stu['phone']); ?></div>
                                    <?php if (!empty($stu['emergency_contact'])): ?>
                                        <div style="font-size: 11px; color: var(--text-muted);">Emerg: <?php echo htmlspecialchars($stu['emergency_contact']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($stu['room_number'])): ?>
                                        <span class="badge badge-primary">
                                            Room <?php echo htmlspecialchars($stu['room_number']); ?>
                                            <?php if ($stu['bed_number']): ?>(Bed: <?php echo htmlspecialchars($stu['bed_number']); ?>)<?php endif; ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">Not Allocated</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($stu['gender']); ?></td>
                                <td><?php echo format_date($stu['created_at']); ?></td>
                                <td>
                                    <?php
                                    $s_badge = 'badge-success';
                                    if ($stu['status'] === 'Inactive') $s_badge = 'badge-warning';
                                    elseif ($stu['status'] === 'Graduated') $s_badge = 'badge-secondary';
                                    ?>
                                    <span class="badge <?php echo $s_badge; ?>">
                                        <?php echo htmlspecialchars($stu['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons" style="justify-content: flex-end;">
                                        <a href="<?php echo base_url('admin/student-view.php?id=' . $stu['id']); ?>" class="btn btn-secondary btn-sm" title="View Full Profile">
                                            View
                                        </a>
                                        <a href="<?php echo base_url('admin/student-edit.php?id=' . $stu['id']); ?>" class="btn btn-secondary btn-sm" title="Edit Student">
                                            Edit
                                        </a>
                                        <a href="<?php echo base_url('admin/student-delete.php?id=' . $stu['id']); ?>" class="btn btn-danger btn-sm" data-confirm="Are you sure you want to delete <?php echo htmlspecialchars($stu['full_name']); ?>? This will also remove their room allocation and history." title="Delete Student">
                                            Delete
                                        </a>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
