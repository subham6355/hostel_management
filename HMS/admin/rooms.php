<?php
/**
 * Room Management - List View
 */
$page_title = 'Room Management';
require_once __DIR__ . '/../includes/header.php';

$db = get_db();

// Fetch rooms with currently allocated students aggregated
$query = "
    SELECT r.*, 
           GROUP_CONCAT(CONCAT(s.full_name, ' (Bed: ', IFNULL(a.bed_number, 'N/A'), ')') SEPARATOR ', ') as allocated_students
    FROM rooms r
    LEFT JOIN allocations a ON r.id = a.room_id AND a.status = 'Active'
    LEFT JOIN students s ON a.student_id = s.id
    GROUP BY r.id
    ORDER BY r.room_number ASC
";
$rooms = $db->query($query)->fetchAll();

// Calculate total metrics
$total_rooms = count($rooms);
$available_count = 0;
$full_count = 0;
$maintenance_count = 0;

foreach ($rooms as $r) {
    if ($r['status'] === 'Available') $available_count++;
    elseif ($r['status'] === 'Full') $full_count++;
    elseif ($r['status'] === 'Under Maintenance') $maintenance_count++;
}
?>

<div class="card">
    <div class="card-header">
        <div class="card-title">
            🛏️ Hostel Rooms (<?php echo $total_rooms; ?> Total | <?php echo $available_count; ?> Available | <?php echo $full_count; ?> Full | <?php echo $maintenance_count; ?> Maintenance)
        </div>
        <div class="card-actions">
            <a href="<?php echo base_url('admin/room-add.php'); ?>" class="btn btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Add New Room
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
                <input type="text" placeholder="Search by room no, type, floor..." data-table-search="roomsTable">
            </div>
            <div class="filter-group">
                <select class="filter-select" data-table-filter="roomsTable" data-col-index="1">
                    <option value="">All Room Types</option>
                    <option value="Single">Single Seater</option>
                    <option value="Double">Double Seater</option>
                    <option value="Triple">Triple Seater</option>
                    <option value="Four">Four Seater</option>
                </select>
                <select class="filter-select" data-table-filter="roomsTable" data-col-index="2">
                    <option value="">All Floors</option>
                    <option value="Ground">Ground Floor</option>
                    <option value="1st">1st Floor</option>
                    <option value="2nd">2nd Floor</option>
                    <option value="3rd">3rd Floor</option>
                </select>
                <select class="filter-select" data-table-filter="roomsTable" data-col-index="5">
                    <option value="">All Statuses</option>
                    <option value="Available">Available</option>
                    <option value="Full">Full</option>
                    <option value="Under Maintenance">Under Maintenance</option>
                </select>
            </div>
        </div>

        <!-- Rooms Table -->
        <div class="table-responsive">
            <table class="data-table" id="roomsTable">
                <thead>
                    <tr>
                        <th>Room Number</th>
                        <th>Type / Seater</th>
                        <th>Floor</th>
                        <th>Occupancy & Beds</th>
                        <th>Monthly Fee</th>
                        <th>Status</th>
                        <th>Current Occupants</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rooms)): ?>
                        <tr class="no-filter"><td colspan="8" class="empty-state">No rooms configured. Click "Add New Room" to create one.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rooms as $rm): ?>
                            <?php 
                                $pct = ($rm['capacity'] > 0) ? round(($rm['current_occupancy'] / $rm['capacity']) * 100) : 0;
                                $bar_color = 'fill-green';
                                if ($pct >= 100) $bar_color = 'fill-red';
                                elseif ($pct >= 50) $bar_color = 'fill-amber';
                            ?>
                            <tr>
                                <td>
                                    <strong style="font-size: 16px; color: var(--primary);">
                                        Room <?php echo htmlspecialchars($rm['room_number']); ?>
                                    </strong>
                                </td>
                                <td><?php echo htmlspecialchars($rm['room_type']); ?></td>
                                <td><?php echo htmlspecialchars($rm['floor']); ?></td>
                                <td style="min-width: 140px;">
                                    <div class="occupancy-bar-wrapper">
                                        <div class="occupancy-bar">
                                            <div class="occupancy-fill <?php echo $bar_color; ?>" style="width: <?php echo $pct; ?>%;"></div>
                                        </div>
                                        <span style="font-size: 12px; font-weight: 600; white-space: nowrap;">
                                            <?php echo $rm['current_occupancy']; ?> / <?php echo $rm['capacity']; ?>
                                        </span>
                                    </div>
                                </td>
                                <td><strong><?php echo format_currency($rm['fee_per_month']); ?></strong></td>
                                <td>
                                    <?php
                                    $rm_badge = 'badge-success';
                                    if ($rm['status'] === 'Full') $rm_badge = 'badge-danger';
                                    elseif ($rm['status'] === 'Under Maintenance') $rm_badge = 'badge-warning';
                                    ?>
                                    <span class="badge <?php echo $rm_badge; ?>">
                                        <?php echo htmlspecialchars($rm['status']); ?>
                                    </span>
                                </td>
                                <td style="max-width: 220px; font-size: 12px; color: var(--text-muted);">
                                    <?php echo !empty($rm['allocated_students']) ? htmlspecialchars($rm['allocated_students']) : '<em>No residents</em>'; ?>
                                </td>
                                <td>
                                    <div class="action-buttons" style="justify-content: flex-end;">
                                        <a href="<?php echo base_url('admin/room-edit.php?id=' . $rm['id']); ?>" class="btn btn-secondary btn-sm" title="Edit Room">
                                            Edit
                                        </a>
                                        <a href="<?php echo base_url('admin/room-delete.php?id=' . $rm['id']); ?>" class="btn btn-danger btn-sm" data-confirm="Are you sure you want to delete Room <?php echo htmlspecialchars($rm['room_number']); ?>?" title="Delete Room">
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
