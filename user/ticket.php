<?php
$pageTitle = 'Your Ticket';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$db        = getDB();
$bookingId = (int)($_GET['booking'] ?? 0);

$stmt = $db->prepare("
    SELECT bk.*, m.title AS movie_title, m.duration, m.rating,
           s.show_date, s.show_time,
           r.name AS room_name, r.type AS room_type,
           b.name AS branch_name, b.city, b.address,
           u.name AS user_name, u.email AS user_email,
           p.payment_method, p.payment_status, p.transaction_reference
    FROM bookings bk
    JOIN schedules s ON s.id = bk.schedule_id
    JOIN movies m ON m.id = s.movie_id
    JOIN rooms r ON r.id = s.room_id
    JOIN branches b ON b.id = r.branch_id
    JOIN users u ON u.id = bk.user_id
    LEFT JOIN payments p ON p.booking_id = bk.id
    WHERE bk.id = ? AND bk.user_id = ?
");
$stmt->bind_param('ii', $bookingId, $_SESSION['user_id']);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if (!$booking) {
    flashMessage('error', 'Booking not found.');
    header('Location: /cineflix/user/my-bookings.php');
    exit;
}

$seats = $db->query("
    SELECT se.row_label, se.seat_number, se.seat_type, bs.price
    FROM booking_seats bs
    JOIN seats se ON se.id = bs.seat_id
    WHERE bs.booking_id = $bookingId
    ORDER BY se.row_label, se.seat_number
")->fetch_all(MYSQLI_ASSOC);

$orders = $db->query("
    SELECT o.*, fi.name AS food_name, fi.category
    FROM orders o
    JOIN food_items fi ON fi.id = o.food_item_id
    WHERE o.booking_id = $bookingId
")->fetch_all(MYSQLI_ASSOC);

$seatLabels = array_map(fn($s) => $s['row_label'] . $s['seat_number'], $seats);
$seatTotal  = array_sum(array_column($seats, 'price'));
$foodTotal  = array_sum(array_map(fn($o) => $o['unit_price'] * $o['quantity'], $orders));

$pmLabels = [
    'cash'        => 'Cash (Pay at Counter)',
    'gcash'       => 'GCash',
    'maya'        => 'Maya',
    'credit_card' => 'Credit Card',
    'debit_card'  => 'Debit Card',
];
$pointsEarned = floor($booking['total_amount'] / 10);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-content">
    <div style="padding: calc(var(--nav-h) + 40px) 48px 32px;text-align:center;border-bottom:1px solid var(--border);">
        <div style="width:60px;height:60px;background:rgba(60,207,110,0.12);border:1px solid var(--success);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
            <?= icon('check', '', '28') ?>
        </div>
        <h1 style="font-family:var(--font-display);font-size:48px;letter-spacing:4px;color:var(--success);margin-bottom:8px;">BOOKING CONFIRMED</h1>
        <p style="color:var(--text-gray);">Your tickets are ready. See you at the cinema.</p>
        <div style="display:flex;gap:10px;justify-content:center;margin-top:20px;flex-wrap:wrap;">
            <button onclick="printTicket()" class="btn btn-secondary">
                <?= icon('print', '', '16') ?> Print Ticket
            </button>
            <a href="/cineflix/user/my-bookings.php" class="btn btn-outline">View All Bookings</a>
            <a href="/cineflix/index.php" class="btn btn-primary">Book Another Film</a>
        </div>
    </div>

    <div style="max-width:860px;margin:0 auto;padding:40px 48px 80px;">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;align-items:start;">

            <!-- TICKET -->
            <div class="ticket" id="printTicket">
                <div class="ticket-header">
                    <!--
                        Replace with logo image:
                        <img src="/cineflix/assets/images/logo.svg" alt="Cineflix" class="ticket-logo-img">
                    -->
                    <div class="ticket-logo-text">CINEFLIX</div>
                    <div class="ticket-header-sub">Cinema Ticket</div>
                </div>

                <div class="ticket-body">
                    <div class="ticket-movie-title"><?= htmlspecialchars(strtoupper($booking['movie_title'])) ?></div>

                    <div class="ticket-details">
                        <div>
                            <span class="ticket-detail-label">Date</span>
                            <span class="ticket-detail-value"><?= date('M d, Y', strtotime($booking['show_date'])) ?></span>
                        </div>
                        <div>
                            <span class="ticket-detail-label">Time</span>
                            <span class="ticket-detail-value"><?= date('g:i A', strtotime($booking['show_time'])) ?></span>
                        </div>
                        <div>
                            <span class="ticket-detail-label">Branch</span>
                            <span class="ticket-detail-value"><?= htmlspecialchars($booking['branch_name']) ?></span>
                        </div>
                        <div>
                            <span class="ticket-detail-label">Room</span>
                            <span class="ticket-detail-value"><?= htmlspecialchars($booking['room_name']) ?> (<?= $booking['room_type'] ?>)</span>
                        </div>
                        <div>
                            <span class="ticket-detail-label">Rating</span>
                            <span class="ticket-detail-value"><?= htmlspecialchars($booking['rating']) ?></span>
                        </div>
                        <div>
                            <span class="ticket-detail-label">Duration</span>
                            <span class="ticket-detail-value"><?= $booking['duration'] ?> min</span>
                        </div>
                    </div>

                    <div class="ticket-seats-box">
                        <span class="ticket-detail-label">Seats (<?= count($seats) ?>)</span>
                        <div class="ticket-seat-chips">
                            <?php foreach ($seatLabels as $lbl): ?>
                            <span class="ticket-seat-chip"><?= htmlspecialchars($lbl) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div style="font-size:13px;color:var(--text-gray);">
                        <span class="ticket-detail-label">Guest</span>
                        <div style="font-weight:600;color:white;"><?= htmlspecialchars($booking['user_name']) ?></div>
                    </div>
                </div>

                <hr class="ticket-divider">

                <div class="ticket-qr">
                    <div class="qr-placeholder">
                        <?= icon('qr', '', '80') ?>
                    </div>
                    <div class="booking-code-display"><?= $booking['booking_code'] ?></div>
                    <div class="ticket-code-sub">Present this code at the entrance</div>
                </div>
            </div>

            <!-- RECEIPT -->
            <div style="display:flex;flex-direction:column;gap:16px;">
                <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:22px;">
                    <h3 style="font-family:var(--font-heading);font-size:16px;font-weight:700;color:white;margin-bottom:18px;padding-bottom:14px;border-bottom:1px solid var(--border);">Receipt</h3>

                    <!-- Seats -->
                    <div style="margin-bottom:14px;">
                        <div style="font-size:11px;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:8px;">Tickets</div>
                        <?php foreach ($seats as $seat): ?>
                        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:5px;color:var(--text-gray);">
                            <span>Seat <?= $seat['row_label'] . $seat['seat_number'] ?>
                                <?php if ($seat['seat_type'] !== 'regular'): ?>
                                <span style="font-size:10px;color:var(--gold);margin-left:4px;"><?= ucfirst($seat['seat_type']) ?></span>
                                <?php endif; ?>
                            </span>
                            <span style="color:var(--text-light);">P<?= number_format($seat['price'], 2) ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if (!empty($orders)): ?>
                    <div style="margin-bottom:14px;padding-top:12px;border-top:1px solid var(--border);">
                        <div style="font-size:11px;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:8px;">Food &amp; Drinks</div>
                        <?php foreach ($orders as $o): ?>
                        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:5px;color:var(--text-gray);">
                            <span><?= htmlspecialchars($o['food_name']) ?> &times; <?= $o['quantity'] ?></span>
                            <span style="color:var(--text-light);">P<?= number_format($o['unit_price'] * $o['quantity'], 2) ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <div style="padding-top:12px;border-top:1px solid var(--border);">
                        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:5px;color:var(--text-gray);">
                            <span>Tickets subtotal</span><span>P<?= number_format($seatTotal, 2) ?></span>
                        </div>
                        <?php if ($foodTotal > 0): ?>
                        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:5px;color:var(--text-gray);">
                            <span>Food subtotal</span><span>P<?= number_format($foodTotal, 2) ?></span>
                        </div>
                        <?php endif; ?>
                        <div style="display:flex;justify-content:space-between;font-size:17px;font-weight:700;margin-top:10px;padding-top:10px;border-top:1px solid var(--border);">
                            <span style="color:white;">Total</span>
                            <span style="color:var(--red);">P<?= number_format($booking['total_amount'], 2) ?></span>
                        </div>
                    </div>
                </div>

                <!-- Payment info -->
                <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:20px;">
                    <h3 style="font-family:var(--font-heading);font-size:14px;font-weight:700;color:white;margin-bottom:14px;">Payment</h3>
                    <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:8px;">
                        <span style="color:var(--text-gray);">Method</span>
                        <span style="color:var(--text-light);font-weight:600;"><?= $pmLabels[$booking['payment_method']] ?? $booking['payment_method'] ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:8px;">
                        <span style="color:var(--text-gray);">Status</span>
                        <span class="badge badge-<?= $booking['payment_status']==='paid'?'success':($booking['payment_status']==='refunded'?'info':'warning') ?>">
                            <?= ucfirst($booking['payment_status']) ?>
                        </span>
                    </div>
                    <?php if ($booking['transaction_reference']): ?>
                    <div style="display:flex;justify-content:space-between;font-size:12px;">
                        <span style="color:var(--text-gray);">Reference</span>
                        <span style="font-family:monospace;color:var(--text-muted);"><?= htmlspecialchars($booking['transaction_reference']) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($booking['payment_method'] === 'cash'): ?>
                    <div class="alert alert-warning" style="margin-top:12px;margin-bottom:0;font-size:13px;">
                        <?= icon('warning', '', '14') ?>
                        Pay P<?= number_format($booking['total_amount'], 2) ?> at the counter before showtime.
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Loyalty -->
                <?php if ($pointsEarned > 0): ?>
                <div style="background:rgba(212,160,23,0.08);border:1px solid var(--gold);border-radius:var(--radius-lg);padding:18px;text-align:center;">
                    <?= icon('trophy', '', '28') ?>
                    <div style="color:var(--gold);font-weight:700;font-size:20px;margin-top:8px;">+<?= $pointsEarned ?> Loyalty Points Earned</div>
                    <div style="color:var(--text-gray);font-size:12px;margin-top:4px;">Added to your account automatically</div>
                </div>
                <?php endif; ?>

                <!-- Reminders -->
                <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:20px;">
                    <div style="font-size:13px;font-weight:700;color:var(--text-white);margin-bottom:12px;">Reminders</div>
                    <?php
                    $reminders = [
                        ['clock',    'Arrive 15 minutes before showtime'],
                        ['qr',       'Show booking code at the entrance'],
                        ['popcorn',  'Collect food at the concessions counter'],
                        ['calendar', 'Cancellation allowed up to 2 hours before show'],
                    ];
                    foreach ($reminders as [$ico, $text]):
                    ?>
                    <div style="display:flex;align-items:flex-start;gap:10px;font-size:13px;color:var(--text-gray);margin-bottom:8px;">
                        <span style="flex-shrink:0;margin-top:1px;color:var(--text-muted);"><?= icon($ico, '', '14') ?></span>
                        <span><?= $text ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
