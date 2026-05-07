<?php
/**
 * AJAX endpoint — returns showtime cards HTML for a movie+date combo
 */
require_once __DIR__ . '/../includes/functions.php';
$db = getDB();

$movieId  = (int)($_GET['movie']  ?? 0);
$date     = $_GET['date']  ?? date('Y-m-d');
$branchId = (int)($_GET['branch'] ?? 0);

if (!$movieId) { echo '<div class="empty-state" style="padding:32px"><p>Invalid request.</p></div>'; exit; }

// Validate date
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = date('Y-m-d');

$bWhere = $branchId ? "AND r.branch_id = $branchId" : "";

$schedules = $db->query("
    SELECT s.*, r.name AS room_name, r.type AS room_type, r.base_price,
           b.name AS branch_name, b.id AS branch_id, b.city,
           COALESCE(s.price_override, r.base_price) AS effective_price,
           (SELECT COUNT(*) FROM booking_seats bs
            JOIN bookings bk ON bk.id = bs.booking_id
            WHERE bk.schedule_id = s.id AND bk.status NOT IN ('cancelled')) AS booked_count,
           (r.total_rows * r.seats_per_row) AS total_seats,
           m.discount_percent
    FROM schedules s
    JOIN rooms r ON r.id = s.room_id
    JOIN branches b ON b.id = r.branch_id
    JOIN movies m ON m.id = s.movie_id
    WHERE s.movie_id = $movieId AND s.show_date = '$date' AND s.is_active = 1 $bWhere
    ORDER BY b.id, s.show_time
")->fetch_all(MYSQLI_ASSOC);

$byBranch = [];
foreach ($schedules as $s) $byBranch[$s['branch_id']][] = $s;

$typeClass = ['Regular'=>'tag-regular','3D'=>'tag-3d','VIP'=>'tag-vip','IMAX'=>'tag-imax','4DX'=>'tag-4dx'];

if (empty($byBranch)) {
    echo '<div class="empty-state" style="padding:40px 24px;">
        <div class="empty-state-icon">' . icon('calendar', '', '48') . '</div>
        <h3>No shows on this date</h3>
        <p>Please select another date.</p>
    </div>';
    exit;
}

foreach ($byBranch as $bid => $shows):
    $available_any = array_filter($shows, fn($s) => ($s['total_seats'] - $s['booked_count']) > 0);
?>
<div style="margin-bottom:32px;">
    <h3 style="font-family:var(--font-heading);font-size:18px;font-weight:700;color:white;margin-bottom:16px;display:flex;align-items:center;gap:10px;">
        <?= icon('building', '', '18') ?>
        <?= htmlspecialchars($shows[0]['branch_name']) ?>
        <span style="font-size:13px;font-weight:400;color:var(--text-gray);display:flex;align-items:center;gap:4px;">
            <?= icon('location', '', '13') ?><?= htmlspecialchars($shows[0]['city']) ?>
        </span>
    </h3>
    <div class="schedules-grid">
        <?php foreach ($shows as $s):
            $available  = $s['total_seats'] - $s['booked_count'];
            $isFull     = $available <= 0;
            $almostFull = !$isFull && $available < ($s['total_seats'] * 0.2);
            $finalPrice = round($s['effective_price'] * (1 - $s['discount_percent'] / 100), 2);
        ?>
        <?php if (!$isFull): ?>
        <a href="/cineflix/user/book.php?schedule=<?= $s['id'] ?>" class="schedule-card">
            <div class="schedule-time"><?= date('g:i A', strtotime($s['show_time'])) ?></div>
            <div class="schedule-room-name"><?= htmlspecialchars($s['room_name']) ?></div>
            <div class="schedule-tags">
                <span class="schedule-type-tag <?= $typeClass[$s['room_type']] ?? 'tag-regular' ?>"><?= $s['room_type'] ?></span>
                <span class="schedule-price">P<?= number_format($finalPrice) ?></span>
                <?php if ($s['discount_percent'] > 0): ?>
                <span class="discount-pill"><?= (int)$s['discount_percent'] ?>% OFF</span>
                <?php endif; ?>
            </div>
            <div style="margin-top:10px;font-size:12px;color:<?= $almostFull ? 'var(--warning)' : 'var(--text-muted)' ?>;">
                <?= $available ?> / <?= $s['total_seats'] ?> seats available<?= $almostFull ? ' — Almost Full' : '' ?>
            </div>
        </a>
        <?php else: ?>
        <div class="schedule-card" style="opacity:0.45;cursor:not-allowed;">
            <div class="schedule-time"><?= date('g:i A', strtotime($s['show_time'])) ?></div>
            <div class="schedule-room-name"><?= htmlspecialchars($s['room_name']) ?></div>
            <div style="background:rgba(229,9,20,0.08);border:1px solid rgba(229,9,20,0.3);color:var(--red);border-radius:var(--radius);padding:7px;text-align:center;font-size:11px;font-weight:700;margin-top:10px;letter-spacing:0.5px;">
                FULLY BOOKED
            </div>
        </div>
        <?php endif; ?>
        <?php endforeach; ?>
    </div>
</div>
<?php endforeach; ?>
