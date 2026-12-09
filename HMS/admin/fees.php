<?php
/**
 * Fee Management - List View & Metrics
 */
$page_title = 'Fee Management';
require_once __DIR__ . '/../includes/header.php';

$db = get_db();

// Fetch Fee Records with Student & Room Details
$query = "
    SELECT f.*, 
           s.student_id_no, s.full_name as student_name, s.phone as student_phone,
           r.room_number
    FROM fees f
    JOIN students s ON f.student_id = s.id
    LEFT JOIN rooms r ON f.room_id = r.id
    ORDER BY f.payment_date DESC, f.id DESC
";
$fees = $db->query($query)->fetchAll();

// Metrics
$total_revenue = 0;
$total_paid_count = 0;
$cash_total = 0;
$online_total = 0;

foreach ($fees as $fee) {
    if ($fee['status'] === 'Paid') {
        $amt = (float)$fee['amount'];
        $total_revenue += $amt;
        $total_paid_count++;
        if ($fee['payment_method'] === 'Cash') {
            $cash_total += $amt;
        } else {
            $online_total += $amt;
        }
    }
}
?>

<!-- Fee Metrics Grid -->
<div class="stats-grid" style="margin-bottom: 24px;">
    <div class="stat-card">
        <div class="stat-info">
            <h4>Total Fees Collected</h4>
            <div class="stat-value" style="color: var(--success-dark);"><?php echo format_currency($total_revenue); ?></div>
            <div class="stat-subtitle"><?php echo $total_paid_count; ?> Paid Receipts</div>
        </div>
        <div class="stat-icon green">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="12" y1="1" x2="12" y2="23"></line>
                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
            </svg>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <h4>Digital / Bank Mode</h4>
            <div class="stat-value"><?php echo format_currency($online_total); ?></div>
            <div class="stat-subtitle">UPI & Bank Transfers</div>
        </div>
        <div class="stat-icon blue">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect>
                <line x1="1" y1="10" x2="23" y2="10"></line>
            </svg>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <h4>Cash Mode</h4>
            <div class="stat-value"><?php echo format_currency($cash_total); ?></div>
            <div class="stat-subtitle">Cash Collections</div>
        </div>
        <div class="stat-icon amber">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"></path>
                <path d="M12 6v2"></path>
                <path d="M12 16v2"></path>
            </svg>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">
            💳 Fee Payment Transactions (<?php echo count($fees); ?> Records)
        </div>
        <div class="card-actions">
            <a href="<?php echo base_url('admin/fee-add.php'); ?>" class="btn btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Record New Fee Payment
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
                <input type="text" placeholder="Search by receipt no, resident, ID..." data-table-search="feesTable">
            </div>
            <div class="filter-group">
                <select class="filter-select" data-table-filter="feesTable" data-col-index="3">
                    <option value="">All Payment Modes</option>
                    <option value="Cash">Cash</option>
                    <option value="Online">Online / UPI</option>
                    <option value="Bank Transfer">Bank Transfer</option>
                    <option value="Cheque">Cheque</option>
                </select>
                <select class="filter-select" data-table-filter="feesTable" data-col-index="5">
                    <option value="">All Statuses</option>
                    <option value="Paid">Paid</option>
                    <option value="Pending">Pending</option>
                    <option value="Partial">Partial</option>
                </select>
            </div>
        </div>

        <!-- Fees Table -->
        <div class="table-responsive">
            <table class="data-table" id="feesTable">
                <thead>
                    <tr>
                        <th>Receipt No</th>
                        <th>Resident</th>
                        <th>Amount Paid</th>
                        <th>Payment Mode</th>
                        <th>Payment Date</th>
                        <th>Status</th>
                        <th>Remarks</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($fees)): ?>
                        <tr class="no-filter"><td colspan="8" class="empty-state">No fee records found. Click "Record New Fee Payment" to create one.</td></tr>
                    <?php else: ?>
                        <?php foreach ($fees as $fee): ?>
                            <tr>
                                <td>
                                    <strong style="color: var(--primary);"><?php echo htmlspecialchars($fee['receipt_no']); ?></strong>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($fee['student_name']); ?></strong>
                                    <div style="font-size: 11px; color: var(--text-muted);">
                                        <?php echo htmlspecialchars($fee['student_id_no']); ?>
                                        <?php if (!empty($fee['room_number'])): ?> • Rm <?php echo htmlspecialchars($fee['room_number']); ?><?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <strong style="font-size: 15px;"><?php echo format_currency($fee['amount']); ?></strong>
                                </td>
                                <td>
                                    <span class="badge badge-secondary"><?php echo htmlspecialchars($fee['payment_method']); ?></span>
                                </td>
                                <td><?php echo format_date($fee['payment_date']); ?></td>
                                <td>
                                    <?php
                                    $fb = 'badge-success';
                                    if ($fee['status'] === 'Pending') $fb = 'badge-warning';
                                    elseif ($fee['status'] === 'Partial') $fb = 'badge-info';
                                    ?>
                                    <span class="badge <?php echo $fb; ?>"><?php echo htmlspecialchars($fee['status']); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($fee['remarks'] ?: '—'); ?></td>
                                <td>
                                    <div class="action-buttons" style="justify-content: flex-end;">
                                        <a href="<?php echo base_url('admin/fee-receipt.php?id=' . $fee['id']); ?>" class="btn btn-secondary btn-sm" target="_blank" title="View & Print Receipt">
                                            🖨️ Receipt
                                        </a>
                                        <a href="<?php echo base_url('admin/student-view.php?id=' . $fee['student_id']); ?>" class="btn btn-secondary btn-sm" title="Resident Details">
                                            Profile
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
