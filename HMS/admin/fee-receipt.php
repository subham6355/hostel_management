<?php
/**
 * Official Fee Payment Receipt / Invoice
 * Printable, Clean, Professional
 */
require_once __DIR__ . '/../config/database.php';

// Allow both admin and the specific student to view this receipt
if (!is_admin_logged_in() && !is_student_logged_in()) {
    header('Location: ' . base_url('login.php'));
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$db = get_db();

// Fetch Fee details with Student & Room info
$stmt = $db->prepare("
    SELECT f.*, 
           s.student_id_no, s.full_name as student_name, s.email as student_email, s.phone as student_phone, s.address as student_address,
           r.room_number, r.room_type, r.floor,
           a.bed_number
    FROM fees f
    JOIN students s ON f.student_id = s.id
    LEFT JOIN rooms r ON f.room_id = r.id
    LEFT JOIN allocations a ON s.id = a.student_id AND a.status = 'Active'
    WHERE f.id = ?
");
$stmt->execute([$id]);
$fee = $stmt->fetch();

if (!$fee) {
    die("<div style='font-family:sans-serif;padding:20px;text-align:center;'>Fee receipt not found.</div>");
}

// If logged in as student, ensure student can only view their own receipt
if (is_student_logged_in() && $_SESSION['student_id'] != $fee['student_id']) {
    die("<div style='font-family:sans-serif;padding:20px;text-align:center;'>Access Denied.</div>");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fee Receipt - <?php echo htmlspecialchars($fee['receipt_no']); ?></title>
    <link rel="stylesheet" href="<?php echo base_url('css/style.css'); ?>">
    <style>
        body {
            background-color: #f1f5f9;
            padding: 20px 10px;
        }
        @media print {
            body {
                background-color: #ffffff;
                padding: 0;
            }
        }
    </style>
</head>
<body>

    <div style="max-width: 680px; margin: 0 auto 16px; display: flex; justify-content: space-between; align-items: center;" class="no-print">
        <?php if (is_admin_logged_in()): ?>
            <a href="<?php echo base_url('admin/fees.php'); ?>" class="btn btn-secondary btn-sm">
                &larr; Back to Fee List
            </a>
        <?php else: ?>
            <a href="<?php echo base_url('student/my-fees.php'); ?>" class="btn btn-secondary btn-sm">
                &larr; Back to Fee History
            </a>
        <?php endif; ?>

        <button onclick="window.print()" class="btn btn-primary btn-sm">
            🖨️ Print Official Receipt
        </button>
    </div>

    <!-- Official Receipt Box -->
    <div class="receipt-container">
        
        <!-- Header -->
        <div class="receipt-header">
            <div class="receipt-title">
                <h2>HOSTEL RESIDENCE</h2>
                <p>University Campus Hostel Accommodation</p>
                <p style="font-size: 11px; color: #94a3b8; margin-top: 2px;">Official Fee Payment Receipt</p>
            </div>
            <div class="receipt-number">
                <div style="font-size: 11px; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.5px;">Receipt No</div>
                <h3 style="color: var(--primary);"><?php echo htmlspecialchars($fee['receipt_no']); ?></h3>
                <div style="margin-top: 4px;">
                    <span class="badge <?php echo ($fee['status'] === 'Paid') ? 'badge-success' : 'badge-warning'; ?>">
                        <?php echo htmlspecialchars($fee['status']); ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Meta Information -->
        <div class="receipt-meta-grid">
            <div>
                <div style="font-size: 11px; text-transform: uppercase; color: var(--text-muted); font-weight: 600;">Resident Details</div>
                <div style="font-size: 15px; font-weight: 700; color: var(--text-main); margin-top: 2px;">
                    <?php echo htmlspecialchars($fee['student_name']); ?>
                </div>
                <div style="font-size: 13px; color: var(--text-muted);">
                    ID: <strong><?php echo htmlspecialchars($fee['student_id_no']); ?></strong>
                </div>
                <div style="font-size: 13px; color: var(--text-muted);">
                    Phone: <?php echo htmlspecialchars($fee['student_phone']); ?>
                </div>
            </div>

            <div>
                <div style="font-size: 11px; text-transform: uppercase; color: var(--text-muted); font-weight: 600;">Payment & Room Info</div>
                <div style="font-size: 13px; margin-top: 2px;">
                    <strong>Date:</strong> <?php echo format_date($fee['payment_date'], 'd F Y'); ?>
                </div>
                <div style="font-size: 13px;">
                    <strong>Payment Mode:</strong> <?php echo htmlspecialchars($fee['payment_method']); ?>
                </div>
                <div style="font-size: 13px;">
                    <strong>Room:</strong> 
                    <?php if (!empty($fee['room_number'])): ?>
                        Room <?php echo htmlspecialchars($fee['room_number']); ?> (<?php echo htmlspecialchars($fee['room_type'] ?? ''); ?>)
                    <?php else: ?>
                        Not Assigned
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Itemized Breakdown -->
        <table class="receipt-table">
            <thead>
                <tr>
                    <th>Item Description</th>
                    <th>Period / Remarks</th>
                    <th style="text-align: right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong>Hostel Accommodation & Maintenance Fee</strong>
                        <div style="font-size: 12px; color: var(--text-muted);">Resident Room Rent & Utilities</div>
                    </td>
                    <td><?php echo htmlspecialchars($fee['remarks'] ?: 'Hostel Dues'); ?></td>
                    <td style="text-align: right; font-weight: 700; font-size: 15px;">
                        <?php echo format_currency($fee['amount']); ?>
                    </td>
                </tr>
                <tr style="background-color: #f8fafc; font-weight: 700;">
                    <td colspan="2" style="text-align: right; text-transform: uppercase; font-size: 12px; letter-spacing: 0.5px;">
                        Total Amount Received:
                    </td>
                    <td style="text-align: right; font-size: 17px; color: var(--primary);">
                        <?php echo format_currency($fee['amount']); ?>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Footer / Signature -->
        <div class="receipt-footer">
            <div style="font-size: 12px; color: var(--text-muted); max-width: 320px;">
                <p><strong>Note:</strong> This is a computer-generated official payment receipt issued by Hostel Administration. Keep safe for hostel records & viva evaluation.</p>
            </div>
            <div class="receipt-signature">
                <div class="receipt-signature-line">
                    Authorized Warden Signature
                </div>
            </div>
        </div>

    </div>

</body>
</html>
