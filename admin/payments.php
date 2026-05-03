<?php
$pageTitle = 'Payments';
require_once __DIR__ . '/admin-header.php';
$db = getDB();

$filterMethod = $_GET['method'] ?? '';
$filterStatus = $_GET['status'] ?? '';

$where = "WHERE 1=1";
if ($filterMethod) $where .= " AND p.payment_method='" . $db->real_escape_string($filterMethod) . "'";
if ($filterStatus) $where .= " AND p.payment_status='" . $db->real_escape_string($filterStatus) . "'";

$payments = $db->query("
    SELECT p.*, bk.booking_code, u.name AS user_name, m.title AS movie_title,
           s.show_date, s.show_time
    FROM payments p
    JOIN bookings bk ON bk.id=p.booking_id
    JOIN users u ON u.id=bk.user_id
    JOIN schedules s ON s.id=bk.schedule_id
    JOIN movies m ON m.id=s.movie_id
    $where
    ORDER BY p.payment_date DESC LIMIT 200
")->fetch_all(MYSQLI_ASSOC);

$totalRevenue   = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_status='paid'")->fetch_row()[0];
$pendingRevenue = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_status='pending'")->fetch_row()[0];
$refundTotal    = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_status='refunded'")->fetch_row()[0];

$byMethod = $db->query("SELECT payment_method, SUM(amount) AS total FROM payments WHERE payment_status='paid' GROUP BY payment_method ORDER BY total DESC")->fetch_all(MYSQLI_ASSOC);

$pmLabels = ['cash'=>'Cash','gcash'=>'GCash','maya'=>'Maya','credit_card'=>'Credit Card','debit_card'=>'Debit Card'];
$methods  = ['cash','gcash','maya','credit_card','debit_card'];
?>

<!-- Summary Stats -->
<div class="stats-grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-value">P<?= number_format($totalRevenue,0) ?></div>
        <div class="stat-label">Total Collected</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" style="color:var(--warning);">P<?= number_format($pendingRevenue,0) ?></div>
        <div class="stat-label">Pending Collection</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" style="color:var(--info);">P<?= number_format($refundTotal,0) ?></div>
        <div class="stat-label">Total Refunded</div>
    </div>
    <?php foreach (array_slice($byMethod,0,3) as $bm): ?>
    <div class="stat-card">
        <div class="stat-value" style="font-size:26px;">P<?= number_format($bm['total'],0) ?></div>
        <div class="stat-label"><?= htmlspecialchars($pmLabels[$bm['payment_method']] ?? $bm['payment_method']) ?></div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Filters -->
<div style="display:flex;gap:8px;margin-bottom:18px;flex-wrap:wrap;">
    <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;">
        <select name="method" class="form-control" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Methods</option>
            <?php foreach ($methods as $m): ?>
            <option value="<?= $m ?>" <?= $filterMethod===$m?'selected':'' ?>><?= $pmLabels[$m] ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="form-control" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Statuses</option>
            <?php foreach (['paid','pending','failed','refunded'] as $s): ?>
            <option value="<?= $s ?>" <?= $filterStatus===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if ($filterMethod || $filterStatus): ?>
        <a href="/cineflix/admin/payments.php" class="btn btn-secondary btn-sm">Clear</a>
        <?php endif; ?>
    </form>
    <div style="color:var(--text-muted);font-size:13px;align-self:center;"><?= count($payments) ?> records</div>
</div>

<div class="data-table-wrapper">
    <table class="data-table">
        <thead>
            <tr><th>Booking</th><th>User</th><th>Movie</th><th>Amount</th><th>Method</th><th>Status</th><th>Reference</th><th>Date</th></tr>
        </thead>
        <tbody>
            <?php foreach ($payments as $p): ?>
            <tr>
                <td><span style="font-family:monospace;font-size:11px;color:var(--red);"><?= $p['booking_code'] ?></span></td>
                <td><?= htmlspecialchars($p['user_name']) ?></td>
                <td style="max-width:130px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($p['movie_title']) ?></td>
                <td style="color:var(--gold-light);font-weight:700;">P<?= number_format($p['amount'],2) ?></td>
                <td><?= htmlspecialchars($pmLabels[$p['payment_method']] ?? $p['payment_method']) ?></td>
                <td>
                    <span class="badge badge-<?= match($p['payment_status']){
                        'paid'=>'success','pending'=>'warning','failed'=>'error','refunded'=>'info',default=>'default'
                    } ?>">
                        <?= ucfirst($p['payment_status']) ?>
                    </span>
                </td>
                <td><span style="font-family:monospace;font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($p['transaction_reference'] ?? '—') ?></span></td>
                <td style="font-size:12px;color:var(--text-gray);"><?= $p['payment_date'] ? date('M d Y g:i A', strtotime($p['payment_date'])) : '—' ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($payments)): ?>
            <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:40px;">No payments found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/admin-footer.php'; ?>
