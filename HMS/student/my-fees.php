<?php
/**
 * Student Portal - Fee Payment Records
 */
$page_title = 'My Fee History';
require_once __DIR__ . '/../includes/student_header.php';

$db = get_db();
$student_id = $_SESSION['student_id'];

// Fetch all fee records for this student
$stmt = $db->prepare("
    SELECT f.*, r.room_number 
    FROM fees f 
    LEFT JOIN rooms r ON f.room_id = r.id 
    WHERE f.student_id = ? 
    ORDER BY f.payment_date DESC, f.id DESC
");
$stmt->execute([$student_id]);
$fees = $stmt->fetchAll();

$total_paid = 0;
foreach ($fees as $fee) {
    if ($fee['status'] === 'Paid') $total_paid += (float)$fee['amount'];
}
?>

<!-- Total Paid Summary -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-body" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
        <div>
            <div style="font-size: 13px; color: var(--text-muted); text-transform: uppercase; font-weight: 600;">Total Fee Amount Paid</div>
            <div style="font-size: 28px; font-weight: 800; color: var(--success-dark); margin-top: 4px;">
                <?php echo format_currency($total_paid); ?>
            </div>
        </div>
        <div>
            <span class="badge badge-success" style="font-size: 13px; padding: 6px 14px;">
                ✓ <?php echo count($fees); ?> Transactions Recorded
            </span>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">💳 My Fee Receipts & Invoices</div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Receipt No</th>
                        <th>Payment Date</th>
                        <th>Amount Paid</th>
                        <th>Payment Mode</th>
                        <th>Room</th>
                        <th>Status</th>
                        <th>Remarks</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($fees)): ?>
                        <tr><td colspan="8" class="empty-state">No fee payment records found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($fees as $fee): ?>
                            <tr>
                                <td><strong style="color: var(--primary);"><?php echo htmlspecialchars($fee['receipt_no']); ?></strong></td>
                                <td><?php echo format_date($fee['payment_date']); ?></td>
                                <td><strong><?php echo format_currency($fee['amount']); ?></strong></td>
                                <td><span class="badge badge-secondary"><?php echo htmlspecialchars($fee['payment_method']); ?></span></td>
                                <td><?php echo !empty($fee['room_number']) ? ('Room ' . htmlspecialchars($fee['room_number'])) : '—'; ?></td>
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
                                        <a href="<?php echo base_url('admin/fee-receipt.php?id=' . $fee['id']); ?>" class="btn btn-secondary btn-sm" target="_blank">
                                            🖨️ View Receipt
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

<?php require_once __DIR__ . '/../includes/student_footer.php'; ?>
