<?php
$pageTitle = 'Payments';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$db = getDB();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payment'])) {
    $pid    = (int)$_POST['payment_id'];
    $status = $_POST['new_status'];
    $valid  = ['pending','paid','failed','refunded'];
    if (in_array($status, $valid)) {
        $s = $db->prepare("UPDATE payments SET payment_status=?, payment_date=NOW() WHERE id=?");
        $s->bind_param('si', $status, $pid);
        $s->execute();
        // If marking as paid, also confirm the booking
        if ($status === 'paid') {
            $s2 = $db->prepare("UPDATE bookings SET status='confirmed' WHERE id=(SELECT booking_id FROM payments WHERE id=?)");
            $s2->bind_param('i', $pid);
            $s2->execute();
        }
        flashMessage('success', 'Payment status updated to ' . ucfirst($status) . '.');
    }
    header('Location: /cineflix/admin/payments.php');
    exit;
}

$filterMethod = $_GET['method'] ?? '';
$filterStatus = $_GET['status'] ?? '';

$where = "WHERE 1=1";
if ($filterMethod) $where .= " AND p.payment_method='" . $db->real_escape_string($filterMethod) . "'";
if ($filterStatus) $where .= " AND p.payment_status='" . $db->real_escape_string($filterStatus) . "'";

$payments = $db->query("
    SELECT p.*, bk.booking_code, bk.total_amount AS booking_total, bk.id AS booking_id,
           u.name AS user_name, m.title AS movie_title, s.show_date, s.show_time
    FROM payments p
    JOIN bookings bk ON bk.id = p.booking_id
    JOIN users u ON u.id = bk.user_id
    JOIN schedules s ON s.id = bk.schedule_id
    JOIN movies m ON m.id = s.movie_id
    $where
    ORDER BY FIELD(p.payment_status,'pending','paid','failed','refunded'), p.payment_date DESC
    LIMIT 200
")->fetch_all(MYSQLI_ASSOC);

$totalRevenue   = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_status='paid'")->fetch_row()[0];
$pendingRevenue = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_status='pending'")->fetch_row()[0];
$pendingCount   = $db->query("SELECT COUNT(*) FROM payments WHERE payment_status='pending'")->fetch_row()[0];

$byMethod = $db->query("SELECT payment_method, SUM(amount) AS total FROM payments WHERE payment_status='paid' GROUP BY payment_method ORDER BY total DESC")->fetch_all(MYSQLI_ASSOC);

$pmLabels = ['cash'=>'Cash','gcash'=>'GCash','maya'=>'Maya','credit_card'=>'Credit Card','debit_card'=>'Debit Card'];
$methods  = array_keys($pmLabels);

require_once __DIR__ . '/admin-header.php';
?>

<?php if ($pendingCount > 0): ?>
<div class="alert alert-warning" style="margin-bottom:24px;">
    <?= icon('warning','',16) ?>
    <strong><?= $pendingCount ?> payment<?= $pendingCount > 1 ? 's' : '' ?> pending approval.</strong>
    Review and approve digital payments below so guests receive their tickets.
</div>
<?php endif; ?>

<!-- Summary -->
<div class="stats-grid" style="margin-bottom:24px;">
    <div class="stat-card"><div class="stat-value">P<?= number_format($totalRevenue,0) ?></div><div class="stat-label">Total Collected</div></div>
    <div class="stat-card"><div class="stat-value" style="color:var(--warning);">P<?= number_format($pendingRevenue,0) ?></div><div class="stat-label">Pending</div></div>
    <?php foreach (array_slice($byMethod,0,4) as $bm): ?>
    <div class="stat-card"><div class="stat-value" style="font-size:26px;">P<?= number_format($bm['total'],0) ?></div><div class="stat-label"><?= htmlspecialchars($pmLabels[$bm['payment_method']] ?? $bm['payment_method']) ?></div></div>
    <?php endforeach; ?>
</div>

<!-- Filters -->
<div style="display:flex;gap:8px;margin-bottom:18px;flex-wrap:wrap;">
    <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;">
        <select name="method" class="form-control" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Methods</option>
            <?php foreach ($methods as $m): ?><option value="<?= $m ?>" <?= $filterMethod===$m?'selected':'' ?>><?= $pmLabels[$m] ?></option><?php endforeach; ?>
        </select>
        <select name="status" class="form-control" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Statuses</option>
            <?php foreach (['pending','paid','failed','refunded'] as $st): ?><option value="<?= $st ?>" <?= $filterStatus===$st?'selected':'' ?>><?= ucfirst($st) ?></option><?php endforeach; ?>
        </select>
        <?php if ($filterMethod || $filterStatus): ?><a href="/cineflix/admin/payments.php" class="btn btn-secondary btn-sm">Clear</a><?php endif; ?>
    </form>
    <div style="color:var(--text-muted);font-size:13px;align-self:center;"><?= count($payments) ?> records</div>
</div>

<!-- Update status modal -->
<div class="modal-overlay" id="updatePaymentModal">
    <div class="modal" style="max-width:380px;">
        <div class="modal-header">
            <div class="modal-title">Update Payment Status</div>
            <button class="modal-close" onclick="closeModal('updatePaymentModal')"><?= icon('close','',14) ?></button>
        </div>
        <form method="POST">
            <input type="hidden" name="update_payment" value="1">
            <input type="hidden" name="payment_id" id="updatePaymentId">
            <div class="form-group">
                <label class="form-label">Booking</label>
                <div id="updatePaymentInfo" style="color:var(--text-light);font-size:14px;padding:10px;background:var(--bg-hover);border-radius:var(--radius);font-family:monospace;"></div>
            </div>
            <div class="form-group">
                <label class="form-label">New Status</label>
                <select name="new_status" id="updatePaymentStatus" class="form-control">
                    <option value="pending">Pending</option>
                    <option value="paid">Paid — Approve &amp; Release Ticket</option>
                    <option value="failed">Failed</option>
                    <option value="refunded">Refunded</option>
                </select>
            </div>
            <div class="alert alert-info" style="font-size:13px;"><?= icon('info','',14) ?> Setting to <strong>Paid</strong> will confirm the booking and release the digital ticket to the guest.</div>
            <div style="display:flex;gap:10px;justify-content:flex-end;">
                <button type="button" class="btn btn-secondary" onclick="closeModal('updatePaymentModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Status</button>
            </div>
        </form>
    </div>
</div>

<div class="data-table-wrapper">
    <table class="data-table">
        <thead>
            <tr><th>Status</th><th>Booking</th><th>User</th><th>Movie</th><th>Amount</th><th>Method</th><th>Reference</th><th>Date</th><th>Action</th></tr>
        </thead>
        <tbody>
            <?php foreach ($payments as $p): ?>
            <tr>
                <td>
                    <span class="badge badge-<?= match($p['payment_status']){
                        'paid'=>'success','pending'=>'warning','failed'=>'error','refunded'=>'info',default=>'default'
                    } ?>"><?= ucfirst($p['payment_status']) ?></span>
                </td>
                <td><span style="font-family:monospace;font-size:11px;color:var(--red);"><?= $p['booking_code'] ?></span></td>
                <td><?= htmlspecialchars($p['user_name']) ?></td>
                <td style="max-width:130px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($p['movie_title']) ?></td>
                <td style="color:var(--gold-light);font-weight:700;">P<?= number_format($p['amount'],2) ?></td>
                <td><?= htmlspecialchars($pmLabels[$p['payment_method']] ?? $p['payment_method']) ?></td>
                <td><span style="font-family:monospace;font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($p['transaction_reference'] ?? '—') ?></span></td>
                <td style="font-size:12px;color:var(--text-gray);"><?= $p['payment_date'] ? date('M d Y g:i A', strtotime($p['payment_date'])) : '—' ?></td>
                <td>
                    <button class="btn btn-secondary btn-sm"
                        onclick="openUpdatePayment(<?= $p['id'] ?>,'<?= htmlspecialchars($p['booking_code']) ?>','<?= $p['payment_status'] ?>')">
                        <?= icon('edit','',13) ?> Update
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($payments)): ?>
            <tr><td colspan="9" style="text-align:center;color:var(--text-muted);padding:40px;">No payments found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
function openUpdatePayment(paymentId, bookingCode, currentStatus) {
    document.getElementById('updatePaymentId').value    = paymentId;
    document.getElementById('updatePaymentInfo').textContent = bookingCode;
    document.getElementById('updatePaymentStatus').value = currentStatus;
    openModal('updatePaymentModal');
}
</script>

<?php require_once __DIR__ . '/admin-footer.php'; ?>
