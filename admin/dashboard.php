<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/admin-header.php';
$db = getDB();

$stats = [
    'total_revenue'    => $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_status='paid'")->fetch_row()[0],
    'today_revenue'    => $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_status='paid' AND DATE(payment_date)=CURDATE()")->fetch_row()[0],
    'total_bookings'   => $db->query("SELECT COUNT(*) FROM bookings WHERE status!='cancelled'")->fetch_row()[0],
    'today_bookings'   => $db->query("SELECT COUNT(*) FROM bookings WHERE DATE(created_at)=CURDATE() AND status!='cancelled'")->fetch_row()[0],
    'total_movies'     => $db->query("SELECT COUNT(*) FROM movies WHERE is_active=1")->fetch_row()[0],
    'total_users'      => $db->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetch_row()[0],
    'total_branches'   => $db->query("SELECT COUNT(*) FROM branches WHERE is_active=1")->fetch_row()[0],
    'pending_payments' => $db->query("SELECT COUNT(*) FROM payments WHERE payment_status='pending'")->fetch_row()[0],
];

$recentBookings = $db->query("
    SELECT bk.*, m.title, s.show_date, s.show_time, u.name AS user_name,
           p.payment_method, p.payment_status,
           (SELECT COUNT(*) FROM booking_seats bs WHERE bs.booking_id=bk.id) AS seat_count
    FROM bookings bk
    JOIN schedules s ON s.id=bk.schedule_id
    JOIN movies m ON m.id=s.movie_id
    JOIN users u ON u.id=bk.user_id
    LEFT JOIN payments p ON p.booking_id=bk.id
    ORDER BY bk.created_at DESC LIMIT 8
")->fetch_all(MYSQLI_ASSOC);

$paymentStats = $db->query("
    SELECT payment_method, COUNT(*) AS cnt, SUM(amount) AS total
    FROM payments WHERE payment_status='paid'
    GROUP BY payment_method ORDER BY total DESC
")->fetch_all(MYSQLI_ASSOC);

$topMovies = $db->query("
    SELECT m.title, COUNT(DISTINCT bk.id) AS bookings, COALESCE(SUM(bs.price),0) AS revenue
    FROM movies m
    JOIN schedules s ON s.movie_id=m.id
    JOIN bookings bk ON bk.schedule_id=s.id AND bk.status!='cancelled'
    JOIN booking_seats bs ON bs.booking_id=bk.id
    GROUP BY m.id ORDER BY revenue DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

$statusColors = ['confirmed'=>'success','pending'=>'warning','cancelled'=>'error','used'=>'default'];
$pmLabels = ['cash'=>'Cash','gcash'=>'GCash','maya'=>'Maya','credit_card'=>'Credit Card','debit_card'=>'Debit Card'];
?>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-value">P<?= number_format($stats['total_revenue'],0) ?></div>
        <div class="stat-label">Total Revenue</div>
        <div class="stat-sub" style="color:var(--success);">+P<?= number_format($stats['today_revenue'],0) ?> today</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?= number_format($stats['total_bookings']) ?></div>
        <div class="stat-label">Total Bookings</div>
        <div class="stat-sub" style="color:var(--info);">+<?= $stats['today_bookings'] ?> today</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?= $stats['total_movies'] ?></div>
        <div class="stat-label">Active Movies</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?= $stats['total_users'] ?></div>
        <div class="stat-label">Registered Users</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?= $stats['total_branches'] ?></div>
        <div class="stat-label">Branches</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" style="color:var(--warning);"><?= $stats['pending_payments'] ?></div>
        <div class="stat-label">Pending Payments</div>
    </div>
</div>

<!-- Quick Actions -->
<div style="display:flex;gap:10px;margin-bottom:28px;flex-wrap:wrap;">
    <a href="/cineflix/admin/movies.php?action=add" class="btn btn-primary btn-sm"><?= icon('plus','',13) ?> Add Movie</a>
    <a href="/cineflix/admin/schedules.php?action=add" class="btn btn-secondary btn-sm"><?= icon('plus','',13) ?> Add Schedule</a>
    <a href="/cineflix/admin/branches.php?action=add" class="btn btn-secondary btn-sm"><?= icon('plus','',13) ?> Add Branch</a>
    <a href="/cineflix/admin/food.php?action=add" class="btn btn-secondary btn-sm"><?= icon('plus','',13) ?> Add Food Item</a>
</div>

<div class="grid-2" style="gap:24px;">
    <!-- Recent Bookings -->
    <div>
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
            <div style="font-family:var(--font-heading);font-size:16px;font-weight:700;color:white;">Recent Bookings</div>
            <a href="/cineflix/admin/bookings.php" class="btn btn-outline btn-sm">View All</a>
        </div>
        <div class="data-table-wrapper">
            <table class="data-table">
                <thead>
                    <tr><th>Code</th><th>Movie</th><th>User</th><th>Seats</th><th>Amount</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($recentBookings as $b): ?>
                    <tr>
                        <td><span style="font-family:monospace;font-size:11px;color:var(--text-muted);"><?= $b['booking_code'] ?></span></td>
                        <td style="max-width:130px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($b['title']) ?></td>
                        <td><?= htmlspecialchars($b['user_name']) ?></td>
                        <td><?= $b['seat_count'] ?></td>
                        <td style="color:var(--gold-light);font-weight:600;">P<?= number_format($b['total_amount']) ?></td>
                        <td><span class="badge badge-<?= $statusColors[$b['status']] ?? 'default' ?>"><?= ucfirst($b['status']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($recentBookings)): ?>
                    <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:30px;">No bookings yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:20px;">
        <!-- Payment breakdown -->
        <div>
            <div style="font-family:var(--font-heading);font-size:16px;font-weight:700;color:white;margin-bottom:14px;">Revenue by Payment</div>
            <div class="data-table-wrapper">
                <table class="data-table">
                    <thead><tr><th>Method</th><th>Count</th><th>Total</th></tr></thead>
                    <tbody>
                        <?php foreach ($paymentStats as $ps): ?>
                        <tr>
                            <td><?= htmlspecialchars($pmLabels[$ps['payment_method']] ?? $ps['payment_method']) ?></td>
                            <td><?= $ps['cnt'] ?></td>
                            <td style="color:var(--gold-light);font-weight:600;">P<?= number_format($ps['total'],2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($paymentStats)): ?>
                        <tr><td colspan="3" style="text-align:center;color:var(--text-muted);">No data yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Top movies -->
        <div>
            <div style="font-family:var(--font-heading);font-size:16px;font-weight:700;color:white;margin-bottom:14px;">Top Movies by Revenue</div>
            <div class="data-table-wrapper">
                <table class="data-table">
                    <thead><tr><th>#</th><th>Movie</th><th>Bookings</th><th>Revenue</th></tr></thead>
                    <tbody>
                        <?php foreach ($topMovies as $i => $tm): ?>
                        <tr>
                            <td style="color:var(--text-muted);"><?= $i+1 ?></td>
                            <td style="max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($tm['title']) ?></td>
                            <td><?= $tm['bookings'] ?></td>
                            <td style="color:var(--gold-light);font-weight:600;">P<?= number_format($tm['revenue'],0) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($topMovies)): ?>
                        <tr><td colspan="4" style="text-align:center;color:var(--text-muted);">No data yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/admin-footer.php'; ?>
