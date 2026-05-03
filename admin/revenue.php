<?php
$pageTitle = 'Revenue Report';
require_once __DIR__ . '/admin-header.php';
$db = getDB();

$period      = $_GET['period'] ?? 'month';
$branchFilter = (int)($_GET['branch'] ?? 0);

switch ($period) {
    case 'today': $dateFrom = $dateTo = date('Y-m-d'); break;
    case 'week':  $dateFrom = date('Y-m-d', strtotime('-7 days')); $dateTo = date('Y-m-d'); break;
    case 'year':  $dateFrom = date('Y-01-01'); $dateTo = date('Y-12-31'); break;
    default:      $dateFrom = date('Y-m-01'); $dateTo = date('Y-m-t');
}

$bw = $branchFilter ? "AND r.branch_id=$branchFilter" : "";

$kpi = $db->query("
    SELECT COALESCE(SUM(p.amount),0) AS revenue, COUNT(DISTINCT bk.id) AS bookings,
           COUNT(bs.id) AS tickets, COALESCE(AVG(p.amount),0) AS avg_booking
    FROM bookings bk
    JOIN payments p ON p.booking_id=bk.id AND p.payment_status='paid'
    JOIN schedules s ON s.id=bk.schedule_id
    JOIN rooms r ON r.id=s.room_id
    JOIN booking_seats bs ON bs.booking_id=bk.id
    WHERE bk.status!='cancelled' AND DATE(bk.created_at) BETWEEN '$dateFrom' AND '$dateTo' $bw
")->fetch_assoc();

$ticketRevenue = $db->query("
    SELECT COALESCE(SUM(bs.price),0) FROM booking_seats bs
    JOIN bookings bk ON bk.id=bs.booking_id
    JOIN schedules s ON s.id=bk.schedule_id
    JOIN rooms r ON r.id=s.room_id
    WHERE bk.status!='cancelled' AND DATE(bk.created_at) BETWEEN '$dateFrom' AND '$dateTo' $bw
")->fetch_row()[0];

$foodRevenue = $db->query("
    SELECT COALESCE(SUM(o.unit_price*o.quantity),0) FROM orders o
    JOIN bookings bk ON bk.id=o.booking_id
    JOIN schedules s ON s.id=bk.schedule_id
    JOIN rooms r ON r.id=s.room_id
    WHERE bk.status!='cancelled' AND DATE(bk.created_at) BETWEEN '$dateFrom' AND '$dateTo' $bw
")->fetch_row()[0];

$byBranch = $db->query("
    SELECT b.name, COUNT(DISTINCT bk.id) AS bookings, COUNT(bs.id) AS tickets, COALESCE(SUM(p.amount),0) AS revenue
    FROM branches b JOIN rooms r ON r.branch_id=b.id JOIN schedules s ON s.room_id=r.id
    JOIN bookings bk ON bk.schedule_id=s.id AND bk.status!='cancelled'
    JOIN payments p ON p.booking_id=bk.id AND p.payment_status='paid'
    JOIN booking_seats bs ON bs.booking_id=bk.id
    WHERE DATE(bk.created_at) BETWEEN '$dateFrom' AND '$dateTo'
    GROUP BY b.id ORDER BY revenue DESC
")->fetch_all(MYSQLI_ASSOC);

$byMovie = $db->query("
    SELECT m.title, COUNT(DISTINCT bk.id) AS bookings, COUNT(bs.id) AS tickets, COALESCE(SUM(p.amount),0) AS revenue
    FROM movies m JOIN schedules s ON s.movie_id=m.id JOIN rooms r ON r.id=s.room_id
    JOIN bookings bk ON bk.schedule_id=s.id AND bk.status!='cancelled'
    JOIN payments p ON p.booking_id=bk.id AND p.payment_status='paid'
    JOIN booking_seats bs ON bs.booking_id=bk.id
    WHERE DATE(bk.created_at) BETWEEN '$dateFrom' AND '$dateTo' $bw
    GROUP BY m.id ORDER BY revenue DESC LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

$byDay = $db->query("
    SELECT DATE(bk.created_at) AS day, COALESCE(SUM(p.amount),0) AS revenue, COUNT(DISTINCT bk.id) AS bookings
    FROM bookings bk JOIN payments p ON p.booking_id=bk.id AND p.payment_status='paid'
    JOIN schedules s ON s.id=bk.schedule_id JOIN rooms r ON r.id=s.room_id
    WHERE bk.status!='cancelled' AND DATE(bk.created_at) BETWEEN '$dateFrom' AND '$dateTo' $bw
    GROUP BY DATE(bk.created_at) ORDER BY day
")->fetch_all(MYSQLI_ASSOC);

$byPayment = $db->query("
    SELECT p.payment_method, COUNT(*) AS cnt, SUM(p.amount) AS total
    FROM payments p JOIN bookings bk ON bk.id=p.booking_id
    JOIN schedules s ON s.id=bk.schedule_id JOIN rooms r ON r.id=s.room_id
    WHERE p.payment_status='paid' AND DATE(bk.created_at) BETWEEN '$dateFrom' AND '$dateTo' $bw
    GROUP BY p.payment_method ORDER BY total DESC
")->fetch_all(MYSQLI_ASSOC);

$branches = $db->query("SELECT id, name FROM branches WHERE is_active=1")->fetch_all(MYSQLI_ASSOC);
$pmLabels = ['cash'=>'Cash','gcash'=>'GCash','maya'=>'Maya','credit_card'=>'Credit Card','debit_card'=>'Debit Card'];
?>

<!-- Period Filters -->
<div style="display:flex;gap:12px;margin-bottom:24px;flex-wrap:wrap;align-items:center;">
    <div style="display:flex;background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;">
        <?php foreach (['today'=>'Today','week'=>'7 Days','month'=>'This Month','year'=>'This Year'] as $k=>$l): ?>
        <a href="?period=<?= $k ?>&branch=<?= $branchFilter ?>"
           style="padding:9px 16px;font-size:13px;font-weight:600;color:<?= $period===$k?'white':'var(--text-gray)' ?>;background:<?= $period===$k?'var(--red)':'transparent' ?>;transition:all 0.2s;">
            <?= $l ?>
        </a>
        <?php endforeach; ?>
    </div>
    <form method="GET" style="display:flex;gap:8px;">
        <input type="hidden" name="period" value="<?= $period ?>">
        <select name="branch" class="form-control" style="width:auto;" onchange="this.form.submit()">
            <option value="0">All Branches</option>
            <?php foreach ($branches as $br): ?>
            <option value="<?= $br['id'] ?>" <?= $branchFilter==$br['id']?'selected':'' ?>><?= htmlspecialchars($br['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <span style="color:var(--text-muted);font-size:13px;"><?= date('M d', strtotime($dateFrom)) ?> – <?= date('M d, Y', strtotime($dateTo)) ?></span>
</div>

<!-- KPIs -->
<div class="stats-grid" style="margin-bottom:28px;">
    <div class="stat-card">
        <div class="stat-value">P<?= number_format($kpi['revenue'],0) ?></div>
        <div class="stat-label">Total Revenue</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" style="color:var(--info);"><?= number_format($kpi['bookings']) ?></div>
        <div class="stat-label">Bookings</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" style="color:var(--success);"><?= number_format($kpi['tickets']) ?></div>
        <div class="stat-label">Tickets Sold</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" style="color:var(--warning);">P<?= number_format($kpi['avg_booking'],0) ?></div>
        <div class="stat-label">Avg. Booking</div>
    </div>
</div>

<!-- Revenue Split + Payment Method -->
<div class="grid-2" style="gap:20px;margin-bottom:28px;">
    <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:22px;">
        <div style="font-family:var(--font-heading);font-size:16px;font-weight:700;color:white;margin-bottom:16px;">Revenue Split</div>
        <?php
        $total = ($ticketRevenue + $foodRevenue) ?: 1;
        $tPct  = round($ticketRevenue / $total * 100);
        $fPct  = round($foodRevenue  / $total * 100);
        ?>
        <div style="margin-bottom:14px;">
            <div style="display:flex;justify-content:space-between;margin-bottom:6px;font-size:13px;">
                <span style="color:var(--text-gray);">Ticket Sales</span>
                <span style="color:var(--red);font-weight:700;">P<?= number_format($ticketRevenue,0) ?> (<?= $tPct ?>%)</span>
            </div>
            <div style="height:7px;background:var(--bg-hover);border-radius:4px;">
                <div style="height:100%;width:<?= $tPct ?>%;background:var(--red);border-radius:4px;"></div>
            </div>
        </div>
        <div>
            <div style="display:flex;justify-content:space-between;margin-bottom:6px;font-size:13px;">
                <span style="color:var(--text-gray);">Food &amp; Drinks</span>
                <span style="color:var(--gold-light);font-weight:700;">P<?= number_format($foodRevenue,0) ?> (<?= $fPct ?>%)</span>
            </div>
            <div style="height:7px;background:var(--bg-hover);border-radius:4px;">
                <div style="height:100%;width:<?= $fPct ?>%;background:var(--gold);border-radius:4px;"></div>
            </div>
        </div>
    </div>

    <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:22px;">
        <div style="font-family:var(--font-heading);font-size:16px;font-weight:700;color:white;margin-bottom:16px;">By Payment Method</div>
        <?php foreach ($byPayment as $bp):
            $pct = $kpi['revenue'] > 0 ? round($bp['total'] / $kpi['revenue'] * 100) : 0;
        ?>
        <div style="margin-bottom:10px;">
            <div style="display:flex;justify-content:space-between;margin-bottom:4px;font-size:13px;">
                <span style="color:var(--text-gray);"><?= htmlspecialchars($pmLabels[$bp['payment_method']] ?? $bp['payment_method']) ?></span>
                <span style="color:var(--text-light);font-weight:600;">P<?= number_format($bp['total'],0) ?> <span style="color:var(--text-muted);">(<?= $pct ?>%)</span></span>
            </div>
            <div style="height:5px;background:var(--bg-hover);border-radius:3px;">
                <div style="height:100%;width:<?= $pct ?>%;background:var(--info);border-radius:3px;"></div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($byPayment)): ?>
        <p style="color:var(--text-muted);font-size:14px;text-align:center;padding:16px 0;">No payment data for this period.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Daily Bar Chart -->
<?php if (!empty($byDay)): ?>
<div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:22px;margin-bottom:28px;">
    <div style="font-family:var(--font-heading);font-size:16px;font-weight:700;color:white;margin-bottom:20px;">Daily Revenue</div>
    <div style="overflow-x:auto;">
        <?php $maxRev = max(array_column($byDay,'revenue')) ?: 1; ?>
        <div style="display:flex;align-items:flex-end;gap:6px;min-height:120px;min-width:<?= max(400,count($byDay)*44) ?>px;padding-bottom:28px;position:relative;">
            <?php foreach ($byDay as $d):
                $h = max(4, round($d['revenue']/$maxRev * 100));
            ?>
            <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:3px;position:relative;">
                <div style="font-size:9px;color:var(--text-muted);">P<?= number_format($d['revenue'],0) ?></div>
                <div style="width:100%;height:<?= $h ?>px;background:linear-gradient(to top,var(--red-dark),var(--red));border-radius:3px 3px 0 0;min-height:4px;" title="<?= $d['day'] ?>"></div>
                <div style="font-size:9px;color:var(--text-muted);position:absolute;bottom:-20px;white-space:nowrap;"><?= date('M d', strtotime($d['day'])) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Tables -->
<div class="grid-2" style="gap:24px;">
    <div>
        <div style="font-family:var(--font-heading);font-size:16px;font-weight:700;color:white;margin-bottom:14px;">Top Movies</div>
        <div class="data-table-wrapper">
            <table class="data-table">
                <thead><tr><th>#</th><th>Movie</th><th>Bookings</th><th>Tickets</th><th>Revenue</th></tr></thead>
                <tbody>
                    <?php foreach ($byMovie as $i=>$m): ?>
                    <tr>
                        <td style="color:var(--text-muted);"><?= $i+1 ?></td>
                        <td style="max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($m['title']) ?></td>
                        <td><?= $m['bookings'] ?></td>
                        <td><?= $m['tickets'] ?></td>
                        <td style="color:var(--gold-light);font-weight:700;">P<?= number_format($m['revenue'],0) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($byMovie)): ?>
                    <tr><td colspan="5" style="text-align:center;color:var(--text-muted);">No data.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div>
        <div style="font-family:var(--font-heading);font-size:16px;font-weight:700;color:white;margin-bottom:14px;">Revenue by Branch</div>
        <div class="data-table-wrapper">
            <table class="data-table">
                <thead><tr><th>Branch</th><th>Bookings</th><th>Tickets</th><th>Revenue</th></tr></thead>
                <tbody>
                    <?php foreach ($byBranch as $b): ?>
                    <tr>
                        <td style="max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($b['name']) ?></td>
                        <td><?= $b['bookings'] ?></td>
                        <td><?= $b['tickets'] ?></td>
                        <td style="color:var(--gold-light);font-weight:700;">P<?= number_format($b['revenue'],0) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($byBranch)): ?>
                    <tr><td colspan="4" style="text-align:center;color:var(--text-muted);">No data.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/admin-footer.php'; ?>
