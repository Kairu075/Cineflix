<?php
$pageTitle = 'My Bookings';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$db     = getDB();
$userId = $_SESSION['user_id'];
$filter = $_GET['filter'] ?? 'all';
$user   = getCurrentUser();

$whereStatus = '';
if ($filter === 'upcoming')  $whereStatus = "AND s.show_date >= CURDATE() AND bk.status = 'confirmed'";
if ($filter === 'past')      $whereStatus = "AND (s.show_date < CURDATE() OR bk.status = 'used')";
if ($filter === 'cancelled') $whereStatus = "AND bk.status = 'cancelled'";

$bookings = $db->query("
    SELECT bk.*, m.title AS movie_title, m.duration, m.rating, m.id AS movie_id,
           s.show_date, s.show_time,
           r.name AS room_name, r.type AS room_type,
           b.name AS branch_name, b.city,
           p.payment_method, p.payment_status,
           (SELECT COUNT(*) FROM booking_seats bs WHERE bs.booking_id = bk.id) AS seat_count,
           (SELECT GROUP_CONCAT(CONCAT(se.row_label, se.seat_number) ORDER BY se.row_label, se.seat_number)
            FROM booking_seats bs2 JOIN seats se ON se.id = bs2.seat_id WHERE bs2.booking_id = bk.id) AS seat_labels
    FROM bookings bk
    JOIN schedules s ON s.id = bk.schedule_id
    JOIN movies m ON m.id = s.movie_id
    JOIN rooms r ON r.id = s.room_id
    JOIN branches b ON b.id = r.branch_id
    LEFT JOIN payments p ON p.booking_id = bk.id
    WHERE bk.user_id = $userId $whereStatus
    ORDER BY s.show_date DESC, s.show_time DESC
")->fetch_all(MYSQLI_ASSOC);

// Check which movies user can review (watched but no review yet)
$watchedMovieIds = $db->query("
    SELECT DISTINCT m.id FROM bookings bk
    JOIN schedules s ON s.id = bk.schedule_id
    JOIN movies m ON m.id = s.movie_id
    WHERE bk.user_id = $userId AND bk.status = 'confirmed' AND s.show_date < CURDATE()
")->fetch_all(MYSQLI_ASSOC);
$watchedIds = array_column($watchedMovieIds, 'id');

$reviewedIds = $db->query("SELECT movie_id FROM reviews WHERE user_id = $userId")->fetch_all(MYSQLI_ASSOC);
$reviewedIds = array_column($reviewedIds, 'movie_id');

$statusColors = ['confirmed'=>'success','pending'=>'warning','cancelled'=>'error','used'=>'default'];
$pmLabels     = ['cash'=>'Cash','gcash'=>'GCash','maya'=>'Maya','credit_card'=>'Credit Card','debit_card'=>'Debit Card'];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-content">
    <div class="page-hero">
        <div class="page-title">MY TICKETS</div>
        <?php if ($user): ?>
        <p class="page-subtitle" style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
            <span><?= htmlspecialchars($user['name']) ?></span>
            <span style="display:flex;align-items:center;gap:6px;color:var(--gold);">
                <?= icon('trophy', '', '14') ?> <?= $user['loyalty_points'] ?> loyalty points
            </span>
        </p>
        <?php endif; ?>
    </div>

    <section class="section">
        <!-- Filter tabs -->
        <div style="display:flex;border-bottom:1px solid var(--border);margin-bottom:28px;overflow-x:auto;">
            <?php foreach (['all'=>'All','upcoming'=>'Upcoming','past'=>'Past','cancelled'=>'Cancelled'] as $k=>$l): ?>
            <a href="?filter=<?= $k ?>"
               style="padding:12px 20px;font-size:13px;font-weight:600;white-space:nowrap;border-bottom:2px solid <?= $filter===$k?'var(--red)':'transparent' ?>;color:<?= $filter===$k?'var(--red)':'var(--text-gray)' ?>;transition:all 0.2s;">
               <?= $l ?>
            </a>
            <?php endforeach; ?>
        </div>

        <?php if (empty($bookings)): ?>
        <div class="empty-state">
            <div class="empty-state-icon"><?= icon('ticket', '', '56') ?></div>
            <h3>No bookings found</h3>
            <p>Start exploring and book your first cinema experience.</p>
            <a href="/cineflix/user/movies.php" class="btn btn-primary">Browse Movies</a>
        </div>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:14px;">
            <?php foreach ($bookings as $b):
                $isPast      = strtotime($b['show_date']) < strtotime('today');
                $isCancelled = $b['status'] === 'cancelled';
                $canCancel   = !$isPast && !$isCancelled && $b['status'] !== 'used';
                $canReview   = $isPast && in_array($b['movie_id'], $watchedIds) && !in_array($b['movie_id'], $reviewedIds);
                $seatArr     = $b['seat_labels'] ? explode(',', $b['seat_labels']) : [];
            ?>
            <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);overflow:hidden;opacity:<?= $isCancelled?'0.6':'1' ?>;">
                <div style="display:flex;gap:16px;padding:20px;align-items:start;flex-wrap:wrap;">
                    <div style="flex:1;min-width:240px;">
                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;flex-wrap:wrap;">
                            <span class="badge badge-<?= $statusColors[$b['status']] ?? 'default' ?>"><?= ucfirst($b['status']) ?></span>
                            <?php if ($b['payment_status']): ?>
                            <span class="badge badge-<?= $b['payment_status']==='paid'?'success':($b['payment_status']==='refunded'?'info':'warning') ?>">
                                <?= $pmLabels[$b['payment_method']] ?? '' ?> &mdash; <?= ucfirst($b['payment_status']) ?>
                            </span>
                            <?php endif; ?>
                            <span style="font-family:monospace;font-size:12px;color:var(--text-muted);"><?= $b['booking_code'] ?></span>
                        </div>

                        <h3 style="font-family:var(--font-heading);font-size:20px;font-weight:700;color:white;margin-bottom:8px;">
                            <?= htmlspecialchars($b['movie_title']) ?>
                        </h3>

                        <div style="display:flex;gap:16px;flex-wrap:wrap;font-size:13px;color:var(--text-gray);margin-bottom:10px;">
                            <span style="display:flex;align-items:center;gap:5px;"><?= icon('calendar', '', '13') ?> <?= date('D, M d Y', strtotime($b['show_date'])) ?></span>
                            <span style="display:flex;align-items:center;gap:5px;"><?= icon('clock', '', '13') ?> <?= date('g:i A', strtotime($b['show_time'])) ?></span>
                            <span style="display:flex;align-items:center;gap:5px;"><?= icon('building', '', '13') ?> <?= htmlspecialchars($b['branch_name']) ?></span>
                            <span style="display:flex;align-items:center;gap:5px;"><?= icon('film', '', '13') ?> <?= htmlspecialchars($b['room_name']) ?></span>
                        </div>

                        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                            <?= icon('seat', '', '13') ?>
                            <span style="font-size:13px;color:var(--text-gray);"><?= $b['seat_count'] ?> seat<?= $b['seat_count']>1?'s':'' ?>:</span>
                            <?php foreach ($seatArr as $sl): ?>
                            <span style="background:var(--bg-hover);border:1px solid var(--border);border-radius:3px;font-size:11px;font-weight:600;padding:2px 6px;color:var(--text-light);">
                                <?= htmlspecialchars($sl) ?>
                            </span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div style="text-align:right;flex-shrink:0;">
                        <div style="font-family:var(--font-display);font-size:26px;color:var(--red);margin-bottom:14px;">
                            P<?= number_format($b['total_amount'], 2) ?>
                        </div>
                        <div style="display:flex;flex-direction:column;gap:7px;align-items:flex-end;">
                            <a href="/cineflix/user/ticket.php?booking=<?= $b['id'] ?>" class="btn btn-primary btn-sm">
                                <?= icon('ticket', '', '14') ?> View Ticket
                            </a>
                            <?php if ($canReview): ?>
                            <a href="/cineflix/user/movie.php?id=<?= $b['movie_id'] ?>#showtimes" class="btn btn-secondary btn-sm">
                                <?= icon('star-outline', '', '14') ?> Leave Review
                            </a>
                            <?php endif; ?>
                            <?php if ($canCancel): ?>
                            <a href="/cineflix/user/cancel-booking.php?id=<?= $b['id'] ?>"
                               onclick="return confirm('Cancel booking <?= $b['booking_code'] ?>? This cannot be undone.')"
                               class="btn btn-outline btn-sm" style="color:var(--red);border-color:var(--red);">
                                Cancel
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
