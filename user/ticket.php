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
           u.name AS user_name, u.email AS user_email, u.avatar AS user_avatar,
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
    FROM booking_seats bs JOIN seats se ON se.id = bs.seat_id
    WHERE bs.booking_id = $bookingId ORDER BY se.row_label, se.seat_number
")->fetch_all(MYSQLI_ASSOC);

$orders = $db->query("
    SELECT o.*, fi.name AS food_name FROM orders o
    JOIN food_items fi ON fi.id = o.food_item_id
    WHERE o.booking_id = $bookingId
")->fetch_all(MYSQLI_ASSOC);

$seatLabels   = array_map(fn($s) => $s['row_label'] . $s['seat_number'], $seats);
$seatTotal    = array_sum(array_column($seats, 'price'));
$foodTotal    = array_sum(array_map(fn($o) => $o['unit_price'] * $o['quantity'], $orders));
$pointsEarned = floor($booking['total_amount'] / 10);

// Cash and pending digital payments show invoice only (no QR ticket)
$isPending = in_array($booking['payment_method'], ['cash']) || $booking['payment_status'] === 'pending';
$isApproved = $booking['payment_status'] === 'paid';

$pmLabels = [
    'cash'=>'Cash (Pay at Counter)','gcash'=>'GCash',
    'maya'=>'Maya','credit_card'=>'Credit Card','debit_card'=>'Debit Card',
];

// Generate QR image path dynamically (one per booking code)
$qrDir  = __DIR__ . '/../assets/uploads/qr/';
$qrFile = $qrDir . $booking['booking_code'] . '.png';
$qrUrl  = '/cineflix/assets/uploads/qr/' . $booking['booking_code'] . '.png';
if (!file_exists($qrFile)) {
    // Try to generate with qrcode lib, fall back to dummy
    @mkdir($qrDir, 0755, true);
    if (class_exists('QRcode')) {
        QRcode::png($booking['booking_code'], $qrFile, 'M', 8, 2);
    } else {
        // Copy dummy QR as fallback
        $dummy = __DIR__ . '/../assets/images/qr-dummy.png';
        if (file_exists($dummy)) copy($dummy, $qrFile);
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-content">
    <!-- Success header -->
    <div style="padding:calc(var(--nav-h) + 40px) 48px 32px;text-align:center;border-bottom:1px solid var(--border);">
        <?php if ($isApproved): ?>
        <div style="width:60px;height:60px;background:rgba(60,207,110,0.12);border:1px solid var(--success);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;color:var(--success);">
            <?= icon('check','',28) ?>
        </div>
        <h1 style="font-family:var(--font-display);font-size:48px;letter-spacing:4px;color:var(--success);margin-bottom:8px;">BOOKING CONFIRMED</h1>
        <p style="color:var(--text-gray);">Your tickets are ready. Enjoy the show.</p>
        <?php else: ?>
        <div style="width:60px;height:60px;background:rgba(229,161,0,0.12);border:1px solid var(--warning);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;color:var(--warning);">
            <?= icon('clock','',28) ?>
        </div>
        <h1 style="font-family:var(--font-display);font-size:48px;letter-spacing:4px;color:var(--warning);margin-bottom:8px;">AWAITING PAYMENT</h1>
        <p style="color:var(--text-gray);">
            <?php if ($booking['payment_method'] === 'cash'): ?>
                Present the invoice below at the counter before showtime.
            <?php else: ?>
                Your payment is being verified by our team. Your ticket will appear once approved.
            <?php endif; ?>
        </p>
        <?php endif; ?>

        <div style="display:flex;gap:10px;justify-content:center;margin-top:20px;flex-wrap:wrap;">
            <?php if ($isApproved): ?>
            <button onclick="printTicket()" class="btn btn-secondary"><?= icon('print','',16) ?> Print Ticket</button>
            <?php else: ?>
            <button onclick="printTicket()" class="btn btn-secondary"><?= icon('print','',16) ?> Print Invoice</button>
            <?php endif; ?>
            <a href="/cineflix/user/my-bookings.php" class="btn btn-outline">View All Bookings</a>
            <a href="/cineflix/index.php" class="btn btn-primary">Book Another Film</a>
        </div>
    </div>

    <div style="max-width:900px;margin:0 auto;padding:40px 48px 80px;">

        <?php if ($isPending && $booking['payment_method'] === 'cash'): ?>
        <!-- CASH INVOICE (no QR, present at counter) -->
        <div class="invoice">
            <div class="invoice-header">
                <div>
                    <div class="invoice-logo">CINEFLIX</div>
                    <div class="invoice-title">Counter Invoice &mdash; Pay on Arrival</div>
                </div>
                <div style="text-align:right;">
                    <div style="font-family:monospace;font-size:18px;font-weight:700;color:var(--red);letter-spacing:2px;"><?= $booking['booking_code'] ?></div>
                    <div style="font-size:12px;color:var(--text-muted);margin-top:4px;">Booking Reference</div>
                </div>
            </div>

            <div class="grid-2" style="margin-bottom:20px;gap:16px;">
                <div><span class="ticket-detail-label">Movie</span><div style="font-weight:600;color:white;"><?= htmlspecialchars($booking['movie_title']) ?></div></div>
                <div><span class="ticket-detail-label">Branch</span><div style="font-weight:600;color:white;"><?= htmlspecialchars($booking['branch_name']) ?></div></div>
                <div><span class="ticket-detail-label">Date</span><div style="font-weight:600;color:white;"><?= date('M d, Y', strtotime($booking['show_date'])) ?></div></div>
                <div><span class="ticket-detail-label">Time</span><div style="font-weight:600;color:var(--red);"><?= date('g:i A', strtotime($booking['show_time'])) ?></div></div>
                <div><span class="ticket-detail-label">Room</span><div style="font-weight:600;color:white;"><?= htmlspecialchars($booking['room_name']) ?></div></div>
                <div><span class="ticket-detail-label">Seats</span><div style="font-weight:600;color:white;"><?= implode(', ', $seatLabels) ?></div></div>
            </div>

            <div style="padding-top:16px;border-top:1px solid var(--border);">
                <?php foreach ($seats as $seat): ?>
                <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:5px;color:var(--text-gray);">
                    <span>Seat <?= $seat['row_label'].$seat['seat_number'] ?></span>
                    <span style="color:var(--text-light);">P<?= number_format($seat['price'],2) ?></span>
                </div>
                <?php endforeach; ?>
                <?php foreach ($orders as $o): ?>
                <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:5px;color:var(--text-gray);">
                    <span><?= htmlspecialchars($o['food_name']) ?> &times; <?= $o['quantity'] ?></span>
                    <span style="color:var(--text-light);">P<?= number_format($o['unit_price']*$o['quantity'],2) ?></span>
                </div>
                <?php endforeach; ?>
                <div style="display:flex;justify-content:space-between;font-size:18px;font-weight:700;margin-top:12px;padding-top:12px;border-top:1px solid var(--border);">
                    <span style="color:white;">AMOUNT DUE</span>
                    <span style="color:var(--red);">P<?= number_format($booking['total_amount'],2) ?></span>
                </div>
            </div>

            <div class="alert alert-warning" style="margin-top:20px;margin-bottom:0;">
                <?= icon('warning','',16) ?>
                Please arrive at least 15 minutes before showtime and present this invoice at the counter.
            </div>
        </div>

        <?php elseif ($isPending): ?>
        <!-- DIGITAL PAYMENT — AWAITING ADMIN APPROVAL -->
        <div style="background:var(--bg-card);border:1px solid var(--warning);border-radius:var(--radius-lg);padding:28px;max-width:500px;margin:0 auto;text-align:center;">
            <div style="color:var(--warning);margin-bottom:16px;"><?= icon('clock','',40) ?></div>
            <h3 style="font-family:var(--font-heading);font-size:20px;font-weight:700;color:white;margin-bottom:10px;">Payment Under Review</h3>
            <p style="color:var(--text-gray);font-size:14px;line-height:1.6;margin-bottom:20px;">
                Your <?= $pmLabels[$booking['payment_method']] ?> payment of
                <strong style="color:white;">P<?= number_format($booking['total_amount'],2) ?></strong>
                is being verified. Your digital ticket and QR code will be available here once approved.
            </p>
            <div style="background:var(--bg-hover);border-radius:var(--radius);padding:14px;font-family:monospace;font-size:18px;font-weight:700;color:var(--red);letter-spacing:3px;">
                <?= $booking['booking_code'] ?>
            </div>
            <div style="font-size:12px;color:var(--text-muted);margin-top:8px;">Keep your booking code safe</div>
        </div>

        <?php else: ?>
        <!-- FULL TICKET (approved / paid) -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;align-items:start;">
            <!-- TICKET -->
            <div class="ticket" id="printTicket">
                <div class="ticket-header">
                    <div class="ticket-logo-text">CINEFLIX</div>
                    <div class="ticket-header-sub">Cinema Ticket</div>
                </div>
                <div class="ticket-body">
                    <div class="ticket-movie-title"><?= htmlspecialchars(strtoupper($booking['movie_title'])) ?></div>
                    <div class="ticket-details">
                        <div><span class="ticket-detail-label">Date</span><span class="ticket-detail-value"><?= date('M d, Y', strtotime($booking['show_date'])) ?></span></div>
                        <div><span class="ticket-detail-label">Time</span><span class="ticket-detail-value"><?= date('g:i A', strtotime($booking['show_time'])) ?></span></div>
                        <div><span class="ticket-detail-label">Branch</span><span class="ticket-detail-value"><?= htmlspecialchars($booking['branch_name']) ?></span></div>
                        <div><span class="ticket-detail-label">Room</span><span class="ticket-detail-value"><?= htmlspecialchars($booking['room_name']) ?> (<?= $booking['room_type'] ?>)</span></div>
                        <div><span class="ticket-detail-label">Rating</span><span class="ticket-detail-value"><?= htmlspecialchars($booking['rating']) ?></span></div>
                        <div><span class="ticket-detail-label">Duration</span><span class="ticket-detail-value"><?= $booking['duration'] ?> min</span></div>
                    </div>
                    <div class="ticket-seats-box">
                        <span class="ticket-detail-label">Seats (<?= count($seats) ?>)</span>
                        <div class="ticket-seat-chips">
                            <?php foreach ($seatLabels as $lbl): ?>
                            <span class="ticket-seat-chip"><?= htmlspecialchars($lbl) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div><span class="ticket-detail-label">Guest</span><div style="font-weight:600;color:white;font-size:14px;"><?= htmlspecialchars($booking['user_name']) ?></div></div>
                </div>
                <hr class="ticket-divider">
                <div class="ticket-qr">
                    <div class="qr-image-wrap">
                        <?php if (file_exists($qrFile)): ?>
                            <img src="<?= $qrUrl ?>?v=<?= filemtime($qrFile) ?>" alt="QR Code">
                        <?php else: ?>
                            <img src="/cineflix/assets/images/qr-dummy.png" alt="QR Code">
                        <?php endif; ?>
                    </div>
                    <div class="booking-code-display"><?= $booking['booking_code'] ?></div>
                    <div class="ticket-code-sub">Show this code at the entrance</div>
                </div>
            </div>

            <!-- RECEIPT -->
            <div style="display:flex;flex-direction:column;gap:16px;">
                <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:22px;">
                    <h3 style="font-family:var(--font-heading);font-size:16px;font-weight:700;color:white;margin-bottom:18px;padding-bottom:14px;border-bottom:1px solid var(--border);">Receipt</h3>
                    <?php foreach ($seats as $seat): ?>
                    <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:5px;color:var(--text-gray);">
                        <span>Seat <?= $seat['row_label'].$seat['seat_number'] ?><?= $seat['seat_type'] !== 'regular' ? ' <span style="color:var(--gold);font-size:10px;">'.ucfirst($seat['seat_type']).'</span>' : '' ?></span>
                        <span style="color:var(--text-light);">P<?= number_format($seat['price'],2) ?></span>
                    </div>
                    <?php endforeach; ?>
                    <?php if (!empty($orders)): ?>
                    <div style="padding-top:10px;border-top:1px solid var(--border);margin-top:8px;">
                        <?php foreach ($orders as $o): ?>
                        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:5px;color:var(--text-gray);">
                            <span><?= htmlspecialchars($o['food_name']) ?> &times; <?= $o['quantity'] ?></span>
                            <span style="color:var(--text-light);">P<?= number_format($o['unit_price']*$o['quantity'],2) ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <div style="padding-top:12px;border-top:1px solid var(--border);margin-top:8px;">
                        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:4px;color:var(--text-gray);"><span>Tickets</span><span>P<?= number_format($seatTotal,2) ?></span></div>
                        <?php if ($foodTotal > 0): ?><div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:4px;color:var(--text-gray);"><span>Food &amp; Drinks</span><span>P<?= number_format($foodTotal,2) ?></span></div><?php endif; ?>
                        <div style="display:flex;justify-content:space-between;font-size:17px;font-weight:700;margin-top:10px;padding-top:10px;border-top:1px solid var(--border);"><span style="color:white;">Total</span><span style="color:var(--red);">P<?= number_format($booking['total_amount'],2) ?></span></div>
                    </div>
                </div>

                <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:20px;">
                    <div style="font-family:var(--font-heading);font-size:14px;font-weight:700;color:white;margin-bottom:14px;">Payment</div>
                    <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:8px;"><span style="color:var(--text-gray);">Method</span><span style="color:var(--text-light);font-weight:600;"><?= $pmLabels[$booking['payment_method']] ?? $booking['payment_method'] ?></span></div>
                    <div style="display:flex;justify-content:space-between;font-size:13px;"><span style="color:var(--text-gray);">Status</span><span class="badge badge-success">Paid</span></div>
                    <?php if ($booking['transaction_reference']): ?>
                    <div style="display:flex;justify-content:space-between;font-size:12px;margin-top:6px;"><span style="color:var(--text-gray);">Reference</span><span style="font-family:monospace;color:var(--text-muted);"><?= htmlspecialchars($booking['transaction_reference']) ?></span></div>
                    <?php endif; ?>
                </div>

                <?php if ($pointsEarned > 0): ?>
                <div style="background:rgba(212,160,23,0.08);border:1px solid var(--gold);border-radius:var(--radius-lg);padding:18px;text-align:center;">
                    <?= icon('trophy','',28) ?>
                    <div style="color:var(--gold);font-weight:700;font-size:20px;margin-top:8px;">+<?= $pointsEarned ?> Loyalty Points</div>
                    <div style="color:var(--text-gray);font-size:12px;margin-top:4px;">Added to your account</div>
                </div>
                <?php endif; ?>

                <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:20px;">
                    <div style="font-size:13px;font-weight:700;color:white;margin-bottom:12px;">Reminders</div>
                    <?php foreach ([['clock','Arrive 15 minutes before showtime'],['qr','Show your QR code at the entrance'],['popcorn','Collect food at the concessions counter'],['calendar','Cancellation allowed up to 2 hours before show']] as [$ico,$txt]): ?>
                    <div style="display:flex;align-items:flex-start;gap:10px;font-size:13px;color:var(--text-gray);margin-bottom:8px;">
                        <span style="flex-shrink:0;color:var(--text-muted);"><?= icon($ico,'',14) ?></span><span><?= $txt ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
