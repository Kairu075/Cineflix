<?php
$pageTitle = 'Manage Bookings';
require_once __DIR__ . '/admin-header.php';
$db = getDB();

// Handle cancel action
if (isset($_GET['action']) && $_GET['action'] === 'cancel' && isset($_GET['id'])) {
    $bid = (int)$_GET['id'];
    $s1  = $db->prepare("UPDATE bookings SET status='cancelled' WHERE id=?");
    $s1->bind_param('i', $bid);
    $s1->execute();
    $s2  = $db->prepare("UPDATE payments SET payment_status='refunded' WHERE booking_id=?");
    $s2->bind_param('i', $bid);
    $s2->execute();
    flashMessage('success', 'Booking cancelled and refund issued.');
    header('Location: /cineflix/admin/bookings.php');
    exit;
}

$filter = $_GET['filter'] ?? 'all';
$search = trim($_GET['q'] ?? '');

$where = "WHERE 1=1";
if ($filter === 'confirmed')  $where .= " AND bk.status='confirmed'";
if ($filter === 'pending')    $where .= " AND bk.status='pending'";
if ($filter === 'cancelled')  $where .= " AND bk.status='cancelled'";
if ($filter === 'today')      $where .= " AND DATE(bk.created_at)=CURDATE()";
if ($search) $where .= " AND (bk.booking_code LIKE '%" . $db->real_escape_string($search) . "%' OR m.title LIKE '%" . $db->real_escape_string($search) . "%' OR u.name LIKE '%" . $db->real_escape_string($search) . "%')";

$bookings = $db->query("
    SELECT bk.*, m.title AS movie_title, s.show_date, s.show_time,
           r.name AS room_name, r.type AS room_type, b.name AS branch_name,
           u.name AS user_name, u.email AS user_email,
           p.payment_method, p.payment_status,
           (SELECT COUNT(*) FROM booking_seats bs WHERE bs.booking_id=bk.id) AS seat_count,
           (SELECT GROUP_CONCAT(CONCAT(se.row_label, se.seat_number)) FROM booking_seats bs2 JOIN seats se ON se.id=bs2.seat_id WHERE bs2.booking_id=bk.id) AS seat_labels
    FROM bookings bk
    JOIN schedules s ON s.id=bk.schedule_id
    JOIN movies m ON m.id=s.movie_id
    JOIN rooms r ON r.id=s.room_id
    JOIN branches b ON b.id=r.branch_id
    JOIN users u ON u.id=bk.user_id
    LEFT JOIN payments p ON p.booking_id=bk.id
    $where
    ORDER BY bk.created_at DESC LIMIT 200
")->fetch_all(MYSQLI_ASSOC);

// Tab counts
$counts = [];
foreach (['all','confirmed','pending','cancelled','today'] as $tab) {
    $w = $tab === 'confirmed' ? "status='confirmed'" : ($tab === 'pending' ? "status='pending'" : ($tab === 'cancelled' ? "status='cancelled'" : ($tab === 'today' ? "DATE(created_at)=CURDATE()" : "1=1")));
    $counts[$tab] = $db->query("SELECT COUNT(*) FROM bookings WHERE $w")->fetch_row()[0];
}

$statusColors = ['confirmed'=>'success','pending'=>'warning','cancelled'=>'error','used'=>'default'];
$pmLabels     = ['cash'=>'Cash','gcash'=>'GCash','maya'=>'Maya','credit_card'=>'Credit Card','debit_card'=>'Debit Card'];
?>

<!-- Tabs -->
<div style="display:flex;border-bottom:1px solid var(--border);margin-bottom:20px;overflow-x:auto;">
    <?php foreach (['all'=>'All','today'=>'Today','confirmed'=>'Confirmed','pending'=>'Pending','cancelled'=>'Cancelled'] as $k=>$l): ?>
    <a href="?filter=<?= $k ?>"
       style="padding:10px 18px;font-size:13px;font-weight:600;white-space:nowrap;border-bottom:2px solid <?= $filter===$k?'var(--red)':'transparent' ?>;color:<?= $filter===$k?'var(--red)':'var(--text-gray)' ?>;transition:all 0.2s;">
       <?= $l ?> <span style="opacity:0.6;">(<?= $counts[$k] ?>)</span>
    </a>
    <?php endforeach; ?>
</div>

<!-- Search -->
<div style="display:flex;gap:10px;margin-bottom:18px;flex-wrap:wrap;">
    <form method="GET" style="display:flex;gap:8px;flex:1;">
        <input type="hidden" name="filter" value="<?= $filter ?>">
        <div style="position:relative;flex:1;max-width:360px;">
            <span style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--text-muted);line-height:0;">
                <?= icon('search','',15) ?>
            </span>
            <input type="text" name="q" class="form-control" placeholder="Search code, movie or user..."
                   value="<?= htmlspecialchars($search) ?>" style="padding-left:34px;">
        </div>
        <button type="submit" class="btn btn-secondary btn-sm">Search</button>
        <?php if ($search): ?><a href="?filter=<?= $filter ?>" class="btn btn-outline btn-sm">Clear</a><?php endif; ?>
    </form>
    <div style="color:var(--text-muted);font-size:13px;align-self:center;"><?= count($bookings) ?> result<?= count($bookings)!=1?'s':'' ?></div>
</div>

<div class="data-table-wrapper">
    <table class="data-table">
        <thead>
            <tr>
                <th>Code</th><th>Movie</th><th>User</th><th>Branch</th>
                <th>Show Date</th><th>Seats</th><th>Total</th><th>Payment</th><th>Status</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($bookings as $b): ?>
            <tr>
                <td><span style="font-family:monospace;font-size:11px;color:var(--red);"><?= $b['booking_code'] ?></span></td>
                <td style="max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:600;"><?= htmlspecialchars($b['movie_title']) ?></td>
                <td>
                    <div style="font-weight:500;"><?= htmlspecialchars($b['user_name']) ?></div>
                    <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($b['user_email']) ?></div>
                </td>
                <td style="font-size:12px;color:var(--text-gray);"><?= htmlspecialchars($b['branch_name']) ?></td>
                <td style="font-size:12px;">
                    <div><?= date('M d', strtotime($b['show_date'])) ?></div>
                    <div style="color:var(--red);"><?= date('g:i A', strtotime($b['show_time'])) ?></div>
                </td>
                <td>
                    <span style="font-weight:700;"><?= $b['seat_count'] ?></span>
                    <span style="font-size:11px;color:var(--text-muted);"> (<?= htmlspecialchars($b['seat_labels'] ?? '') ?>)</span>
                </td>
                <td style="color:var(--gold-light);font-weight:700;">P<?= number_format($b['total_amount'],2) ?></td>
                <td>
                    <div style="font-size:12px;"><?= htmlspecialchars($pmLabels[$b['payment_method']] ?? '') ?></div>
                    <span class="badge badge-<?= $b['payment_status']==='paid'?'success':($b['payment_status']==='refunded'?'info':'warning') ?>">
                        <?= ucfirst($b['payment_status'] ?? 'pending') ?>
                    </span>
                </td>
                <td><span class="badge badge-<?= $statusColors[$b['status']] ?? 'default' ?>"><?= ucfirst($b['status']) ?></span></td>
                <td>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        <a href="/cineflix/user/ticket.php?booking=<?= $b['id'] ?>" class="btn btn-secondary btn-sm" target="_blank">
                            <?= icon('eye','',13) ?>
                        </a>
                        <?php if ($b['status'] !== 'cancelled'): ?>
                        <a href="?action=cancel&id=<?= $b['id'] ?>"
                           onclick="return confirm('Cancel booking <?= $b['booking_code'] ?>?')"
                           class="btn btn-outline-red btn-sm"><?= icon('close','',13) ?></a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($bookings)): ?>
            <tr><td colspan="10" style="text-align:center;color:var(--text-muted);padding:40px;">No bookings found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/admin-footer.php'; ?>
