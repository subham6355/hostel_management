<?php
/**
 * Record New Fee Payment
 */
require_once __DIR__ . '/../config/database.php';
require_admin_login();

$db = get_db();
$errors = [];

// Pre-selected student if any
$preselected_student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;

// Fetch all active students with their room details
$students = $db->query("
    SELECT s.id, s.student_id_no, s.full_name, r.id as room_id, r.room_number, r.fee_per_month 
    FROM students s
    LEFT JOIN allocations a ON s.id = a.student_id AND a.status = 'Active'
    LEFT JOIN rooms r ON a.room_id = r.id
    WHERE s.status = 'Active'
    ORDER BY s.full_name ASC
")->fetchAll();

// Auto-generate Unique Receipt Number
$latest_id = $db->query("SELECT MAX(id) FROM fees")->fetchColumn() + 1;
$suggested_receipt = 'REC-' . date('Y') . '-' . str_pad($latest_id, 3, '0', STR_PAD_LEFT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = (int)($_POST['student_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $payment_date = sanitize($_POST['payment_date'] ?? date('Y-m-d'));
    $payment_method = sanitize($_POST['payment_method'] ?? 'Cash');
    $receipt_no = sanitize($_POST['receipt_no'] ?? '');
    $status = sanitize($_POST['status'] ?? 'Paid');
    $remarks = sanitize($_POST['remarks'] ?? '');

    // Validation
    if (empty($student_id)) $errors[] = 'Please select a student.';
    if ($amount <= 0) $errors[] = 'Payment amount must be greater than zero.';
    if (empty($payment_date)) $errors[] = 'Payment date is required.';
    if (empty($receipt_no)) $errors[] = 'Receipt number is required.';

    // Check unique receipt_no
    if (empty($errors)) {
        $chk = $db->prepare("SELECT id FROM fees WHERE receipt_no = ? LIMIT 1");
        $chk->execute([$receipt_no]);
        if ($chk->fetch()) {
            $errors[] = 'A fee record with receipt number "' . $receipt_no . '" already exists.';
        }
    }

    if (empty($errors)) {
        try {
            // Find student's current active room if any
            $r_stmt = $db->prepare("SELECT room_id FROM allocations WHERE student_id = ? AND status = 'Active' LIMIT 1");
            $r_stmt->execute([$student_id]);
            $room_id = $r_stmt->fetchColumn() ?: null;

            $stmt = $db->prepare("
                INSERT INTO fees (student_id, room_id, amount, payment_date, payment_method, receipt_no, status, remarks)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $student_id, $room_id, $amount, $payment_date, $payment_method, $receipt_no, $status, $remarks
            ]);
            $new_fee_id = $db->lastInsertId();

            set_flash('success', 'Fee payment of ' . format_currency($amount) . ' recorded successfully.');
            header('Location: ' . base_url('admin/fee-receipt.php?id=' . $new_fee_id));
            exit;
        } catch (Exception $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

$page_title = 'Record Fee Payment';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <div class="card-title">💳 Record Fee Payment</div>
        <div class="card-actions">
            <a href="<?php echo base_url('admin/fees.php'); ?>" class="btn btn-secondary btn-sm">
                &larr; Back to Fees
            </a>
        </div>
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

        <form method="POST" action="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>" id="feeForm">
            <div class="form-grid">
                
                <div class="form-group">
                    <label class="form-label" for="student_select">Select Resident Student <span class="required">*</span></label>
                    <select id="student_select" name="student_id" class="form-control" required onchange="autoFillFee(this)">
                        <option value="">-- Choose Resident --</option>
                        <?php foreach ($students as $stu): ?>
                            <?php 
                            $isSelected = (($_POST['student_id'] ?? $preselected_student_id) == $stu['id']);
                            $fee_val = $stu['fee_per_month'] ?? 0;
                            ?>
                            <option value="<?php echo $stu['id']; ?>" 
                                    data-fee="<?php echo $fee_val; ?>"
                                    data-room="<?php echo htmlspecialchars($stu['room_number'] ?? ''); ?>"
                                    <?php echo $isSelected ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($stu['full_name']); ?> (<?php echo htmlspecialchars($stu['student_id_no']); ?>) 
                                <?php if (!empty($stu['room_number'])): ?>
                                    - Room <?php echo htmlspecialchars($stu['room_number']); ?> (<?php echo format_currency($fee_val); ?>/mo)
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="amount_input">Payment Amount (₹) <span class="required">*</span></label>
                    <input type="number" id="amount_input" name="amount" class="form-control" required min="1" step="0.01"
                           placeholder="e.g. 3500.00"
                           value="<?php echo htmlspecialchars($_POST['amount'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="payment_date">Payment Date <span class="required">*</span></label>
                    <input type="date" id="payment_date" name="payment_date" class="form-control" required
                           value="<?php echo htmlspecialchars($_POST['payment_date'] ?? date('Y-m-d')); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="payment_method">Payment Method <span class="required">*</span></label>
                    <?php $pm = $_POST['payment_method'] ?? 'Cash'; ?>
                    <select id="payment_method" name="payment_method" class="form-control" required>
                        <option value="Cash" <?php echo ($pm === 'Cash') ? 'selected' : ''; ?>>Cash</option>
                        <option value="Online / UPI" <?php echo ($pm === 'Online / UPI') ? 'selected' : ''; ?>>Online / UPI</option>
                        <option value="Bank Transfer" <?php echo ($pm === 'Bank Transfer') ? 'selected' : ''; ?>>Bank Transfer</option>
                        <option value="Cheque" <?php echo ($pm === 'Cheque') ? 'selected' : ''; ?>>Cheque</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="receipt_no">Receipt Reference No <span class="required">*</span></label>
                    <input type="text" id="receipt_no" name="receipt_no" class="form-control" required
                           value="<?php echo htmlspecialchars($_POST['receipt_no'] ?? $suggested_receipt); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="status">Payment Status <span class="required">*</span></label>
                    <?php $st = $_POST['status'] ?? 'Paid'; ?>
                    <select id="status" name="status" class="form-control" required>
                        <option value="Paid" <?php echo ($st === 'Paid') ? 'selected' : ''; ?>>Paid</option>
                        <option value="Pending" <?php echo ($st === 'Pending') ? 'selected' : ''; ?>>Pending</option>
                        <option value="Partial" <?php echo ($st === 'Partial') ? 'selected' : ''; ?>>Partial</option>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label class="form-label" for="remarks">Payment Remarks / Description</label>
                    <input type="text" id="remarks" name="remarks" class="form-control"
                           placeholder="e.g. <?php echo date('F Y'); ?> Hostel Accommodation Fee"
                           value="<?php echo htmlspecialchars($_POST['remarks'] ?? (date('F Y') . ' Hostel Accommodation Fee')); ?>">
                </div>

            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    ✓ Record Fee & Generate Receipt
                </button>
                <a href="<?php echo base_url('admin/fees.php'); ?>" class="btn btn-secondary">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script>
function autoFillFee(select) {
    const selectedOpt = select.options[select.selectedIndex];
    const fee = selectedOpt.getAttribute('data-fee');
    const amountInput = document.getElementById('amount_input');
    if (fee && parseFloat(fee) > 0 && amountInput) {
        amountInput.value = fee;
    }
}
// Trigger on page load if preselected
document.addEventListener('DOMContentLoaded', () => {
    const stuSelect = document.getElementById('student_select');
    if (stuSelect && stuSelect.value) {
        autoFillFee(stuSelect);
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
