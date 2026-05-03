<?php
$pageTitle = 'Book Tickets';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$db = getDB();
$scheduleId = (int)($_GET['schedule'] ?? 0);

$stmt = $db->prepare("
    SELECT s.*, m.title AS movie_title, m.duration, m.genre, m.discount_percent, m.rating,
           r.name AS room_name, r.type AS room_type, r.base_price, r.total_rows, r.seats_per_row,
           b.name AS branch_name, b.city,
           COALESCE(s.price_override, r.base_price) AS effective_price
    FROM schedules s
    JOIN movies m ON m.id = s.movie_id
    JOIN rooms r ON r.id = s.room_id
    JOIN branches b ON b.id = r.branch_id
    WHERE s.id = ? AND s.is_active = 1
");
$stmt->bind_param('i', $scheduleId);
$stmt->execute();
$schedule = $stmt->get_result()->fetch_assoc();

if (!$schedule) {
    flashMessage('error', 'Invalid schedule.');
    header('Location: /cineflix/user/movies.php');
    exit;
}

// All seats with booking status
$seats = $db->query("
    SELECT se.*,
           CASE WHEN bk_active.id IS NOT NULL THEN 1 ELSE 0 END AS is_booked
    FROM seats se
    LEFT JOIN (
        SELECT bs.seat_id, bs.booking_id AS id
        FROM booking_seats bs
        JOIN bookings bk ON bk.id = bs.booking_id
        WHERE bk.schedule_id = $scheduleId AND bk.status NOT IN ('cancelled')
    ) bk_active ON bk_active.seat_id = se.id
    WHERE se.room_id = {$schedule['room_id']} AND se.is_active = 1
    ORDER BY se.row_label, se.seat_number
")->fetch_all(MYSQLI_ASSOC);

// Group by row
$seatsByRow = [];
foreach ($seats as $s) $seatsByRow[$s['row_label']][] = $s;

$basePrice   = (float)$schedule['effective_price'];
$discount    = (float)$schedule['discount_percent'];
$finalBase   = round($basePrice * (1 - $discount / 100), 2);
$totalSeats  = count($seats);
$bookedCount = count(array_filter($seats, fn($s) => $s['is_booked']));

$foods = $db->query("SELECT * FROM food_items WHERE is_available=1 ORDER BY category, name")->fetch_all(MYSQLI_ASSOC);
$foodByCategory = [];
foreach ($foods as $f) $foodByCategory[$f['category']][] = $f;

$categoryLabels = ['snack'=>'Snacks','drink'=>'Drinks','combo'=>'Combos','meal'=>'Meals'];
$categoryIcons  = ['snack'=>'popcorn','drink'=>'cup','combo'=>'gift','meal'=>'gift'];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-content">
    <!-- Header info -->
    <div style="padding: calc(var(--nav-h) + 28px) 40px 28px;background:linear-gradient(to bottom, rgba(229,9,20,0.04) 0%, transparent 100%);border-bottom:1px solid var(--border);">

        <!-- Breadcrumb -->
        <div class="breadcrumb" style="margin-bottom:14px;">
            <a href="/cineflix/user/movies.php">Movies</a>
            <span class="breadcrumb-sep">›</span>
            <a href="/cineflix/user/movie.php?id=<?= $schedule['movie_id'] ?>"><?= htmlspecialchars($schedule['movie_title']) ?></a>
            <span class="breadcrumb-sep">›</span>
            <span>Book</span>
        </div>

        <!-- Steps -->
        <div class="booking-steps">
            <?php $steps = ['Select Show','Pick Seats','Add Food','Payment','Confirm']; ?>
            <?php foreach ($steps as $i => $label): ?>
                <?php if ($i > 0): ?><div class="step-line"></div><?php endif; ?>
                <div class="step <?= $i===0?'done':($i===1?'active':'') ?>">
                    <div class="step-circle"><?= $i===0?'&#10003;':($i+1) ?></div>
                    <div class="step-label"><?= $label ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Show summary bar -->
        <div style="display:flex;gap:24px;flex-wrap:wrap;background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:16px 20px;">
            <div>
                <div style="font-size:11px;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:3px;">Movie</div>
                <div style="font-weight:700;color:white;font-size:15px;"><?= htmlspecialchars($schedule['movie_title']) ?></div>
            </div>
            <div>
                <div style="font-size:11px;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:3px;">Branch</div>
                <div style="font-weight:600;color:var(--text-light);"><?= htmlspecialchars($schedule['branch_name']) ?></div>
            </div>
            <div>
                <div style="font-size:11px;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:3px;">Room</div>
                <div style="font-weight:600;color:var(--text-light);"><?= htmlspecialchars($schedule['room_name']) ?> &mdash; <?= $schedule['room_type'] ?></div>
            </div>
            <div>
                <div style="font-size:11px;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:3px;">Date &amp; Time</div>
                <div style="font-weight:700;color:var(--red);"><?= date('D, M d Y', strtotime($schedule['show_date'])) ?> &bull; <?= date('g:i A', strtotime($schedule['show_time'])) ?></div>
            </div>
            <div>
                <div style="font-size:11px;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:3px;">Capacity</div>
                <div style="font-weight:600;color:var(--text-light);"><?= $totalSeats - $bookedCount ?> of <?= $totalSeats ?> available</div>
            </div>
            <?php if ($discount > 0): ?>
            <div>
                <div style="font-size:11px;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:3px;">Discount</div>
                <div style="font-weight:700;color:var(--gold);"><?= (int)$discount ?>% OFF</div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- MAIN BOOKING GRID -->
    <form method="POST" action="/cineflix/user/process-booking.php" id="bookingForm" onsubmit="return validateBookingForm()">
        <input type="hidden" name="schedule_id" value="<?= $scheduleId ?>">
        <input type="hidden" name="selected_seat_ids" id="selectedSeatIds">
        <input type="hidden" name="food_orders" id="foodOrdersInput" value="{}">
        <input type="hidden" name="payment_method" id="paymentMethodInput">
        <input type="hidden" name="total_amount" id="grandTotalInput" value="0">

        <div style="display:grid;grid-template-columns:1fr 300px;gap:20px;padding:24px 40px 60px;align-items:start;">

            <!-- LEFT -->
            <div>
                <!-- Countdown -->
                <div class="countdown-timer">
                    <?= icon('clock', '', '18') ?>
                    Reservation expires in: <strong><span id="reserveTimer">10:00</span></strong>
                </div>

                <!-- SEAT MAP -->
                <div class="seat-map-container" style="margin-bottom:28px;">
                    <div style="font-family:var(--font-heading);font-size:18px;font-weight:700;color:white;margin-bottom:20px;display:flex;align-items:center;gap:10px;">
                        <?= icon('seat', '', '20') ?>
                        Select Your Seats
                        <span style="font-size:13px;font-weight:400;color:var(--text-muted);margin-left:4px;">(max 10 per booking)</span>
                    </div>

                    <!-- Screen -->
                    <div class="screen-wrapper">
                        <div class="screen-bar"></div>
                        <div class="screen-label">Screen</div>
                    </div>

                    <!-- Legend -->
                    <div class="seat-legend">
                        <div class="legend-item"><div class="legend-swatch ls-available"></div> Available</div>
                        <div class="legend-item"><div class="legend-swatch ls-premium"></div> Premium (+20%)</div>
                        <div class="legend-item"><div class="legend-swatch ls-selected"></div> Selected</div>
                        <div class="legend-item"><div class="legend-swatch ls-booked"></div> Booked</div>
                    </div>

                    <!-- Seats -->
                    <div class="seats-wrapper">
                        <div class="seats-grid">
                            <?php foreach ($seatsByRow as $rowLabel => $rowSeats):
                                $half = (int)ceil(count($rowSeats) / 2);
                            ?>
                            <div class="seat-row">
                                <div class="row-label"><?= $rowLabel ?></div>
                                <?php foreach ($rowSeats as $idx => $seat):
                                    if ($idx === $half) echo '<div class="seat-gap"></div>';
                                    $seatPrice = $finalBase;
                                    if ($seat['seat_type'] === 'premium') $seatPrice = round($finalBase * 1.2, 2);
                                    if ($seat['seat_type'] === 'vip')     $seatPrice = round($finalBase * 1.5, 2);
                                    $classes = ['seat'];
                                    if ($seat['is_booked']) {
                                        $classes[] = 'seat-booked';
                                    } else {
                                        $classes[] = 'seat-available';
                                        if ($seat['seat_type'] !== 'regular') $classes[] = 'seat-' . $seat['seat_type'];
                                    }
                                    $seatLabel = $rowLabel . $seat['seat_number'];
                                ?>
                                <div class="<?= implode(' ', $classes) ?>"
                                     data-seat-id="<?= $seat['id'] ?>"
                                     data-label="<?= $seatLabel ?>"
                                     data-type="<?= $seat['seat_type'] ?>"
                                     data-price="<?= $seatPrice ?>"
                                     title="<?= $seatLabel ?> — P<?= number_format($seatPrice) ?><?= $seat['seat_type']!=='regular'?' ('.ucfirst($seat['seat_type']).')':'' ?><?= $seat['is_booked']?' (Booked)':'' ?>">
                                    <?= $seat['seat_number'] ?>
                                </div>
                                <?php endforeach; ?>
                                <div class="row-label"><?= $rowLabel ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div style="text-align:center;margin-top:16px;font-size:12px;color:var(--text-muted);">
                        Base price: P<?= number_format($finalBase) ?>/seat
                        <?php if ($discount > 0): ?>
                        &mdash; <span style="color:var(--gold);"><?= (int)$discount ?>% discount applied</span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- FOOD -->
                <div style="margin-bottom:28px;">
                    <h3 style="font-family:var(--font-heading);font-size:18px;font-weight:700;color:white;margin-bottom:6px;display:flex;align-items:center;gap:10px;">
                        <?= icon('popcorn', '', '20') ?>
                        Food &amp; Drinks
                        <span style="font-size:13px;font-weight:400;color:var(--text-muted);">— Optional</span>
                    </h3>
                    <p style="font-size:13px;color:var(--text-muted);margin-bottom:20px;">Pre-order and collect at the concessions counter.</p>

                    <?php foreach ($foodByCategory as $cat => $items): ?>
                    <div style="margin-bottom:20px;">
                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px;">
                            <?= icon($categoryIcons[$cat] ?? 'gift', '', '16') ?>
                            <span style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--text-gray);"><?= $categoryLabels[$cat] ?? ucfirst($cat) ?></span>
                        </div>
                        <div class="food-grid">
                            <?php foreach ($items as $food): ?>
                            <div class="food-card">
                                <div class="food-icon"><?= icon($categoryIcons[$cat] ?? 'gift', '', '28') ?></div>
                                <div class="food-name"><?= htmlspecialchars($food['name']) ?></div>
                                <?php if ($food['description']): ?>
                                <div class="food-desc"><?= htmlspecialchars($food['description']) ?></div>
                                <?php endif; ?>
                                <div class="food-footer">
                                    <div class="food-price">P<?= number_format($food['price']) ?></div>
                                    <div class="qty-control">
                                        <button type="button" class="qty-btn" onclick="updateQty(<?= $food['id'] ?>, -1, <?= $food['price'] ?>)">
                                            <?= icon('minus', '', '12') ?>
                                        </button>
                                        <div class="qty-display" id="qty-<?= $food['id'] ?>">0</div>
                                        <button type="button" class="qty-btn" onclick="updateQty(<?= $food['id'] ?>, 1, <?= $food['price'] ?>)">
                                            <?= icon('plus', '', '12') ?>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- PAYMENT -->
                <div>
                    <h3 style="font-family:var(--font-heading);font-size:18px;font-weight:700;color:white;margin-bottom:20px;display:flex;align-items:center;gap:10px;">
                        <?= icon('card', '', '20') ?>
                        Payment Method
                    </h3>

                    <div class="payment-options">
                        <?php
                        $pmethods = [
                            'cash'        => ['Cash',        'Pay at counter',    'cash'],
                            'gcash'       => ['GCash',       'Mobile wallet',     'mobile'],
                            'maya'        => ['Maya',        'PayMaya / Maya',    'mobile'],
                            'credit_card' => ['Credit Card', 'Visa / Mastercard', 'card'],
                            'debit_card'  => ['Debit Card',  'ATM / Debit',       'card'],
                        ];
                        foreach ($pmethods as $method => [$name, $desc, $ico]):
                        ?>
                        <div class="payment-option" data-method="<?= $method ?>" onclick="selectPayment('<?= $method ?>')">
                            <input type="radio" name="payment_display" value="<?= $method ?>">
                            <div class="payment-icon"><?= icon($ico, '', '28') ?></div>
                            <div class="payment-name"><?= $name ?></div>
                            <div class="payment-desc"><?= $desc ?></div>
                            <div class="payment-check"><?= icon('check', '', '10') ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Payment detail panels -->
                    <div id="pay-cash" class="payment-detail" style="display:none;">
                        <div class="alert alert-info">
                            <?= icon('info', '', '16') ?>
                            Present your booking code at the counter at least 15 minutes before showtime.
                        </div>
                    </div>

                    <div id="pay-gcash" class="payment-detail" style="display:none;">
                        <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:20px;margin-top:8px;">
                            <div class="form-group" style="margin-bottom:12px;">
                                <label class="form-label">GCash Mobile Number</label>
                                <input type="text" name="gcash_number" class="form-control" placeholder="09XX XXX XXXX">
                            </div>
                            <div class="alert alert-info" style="margin-bottom:0;">
                                <?= icon('info', '', '16') ?>
                                You will receive a GCash payment request after confirmation.
                            </div>
                        </div>
                    </div>

                    <div id="pay-maya" class="payment-detail" style="display:none;">
                        <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:20px;margin-top:8px;">
                            <div class="form-group" style="margin-bottom:12px;">
                                <label class="form-label">Maya Mobile Number</label>
                                <input type="text" name="maya_number" class="form-control" placeholder="09XX XXX XXXX">
                            </div>
                            <div class="alert alert-info" style="margin-bottom:0;">
                                <?= icon('info', '', '16') ?>
                                A Maya payment link will be sent to your number.
                            </div>
                        </div>
                    </div>

                    <div id="pay-credit_card" class="payment-detail" style="display:none;">
                        <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:20px;margin-top:8px;">
                            <div class="grid-2">
                                <div class="form-group" style="grid-column:1/-1;">
                                    <label class="form-label">Card Number</label>
                                    <input type="text" name="card_number" class="form-control card-number-input" placeholder="0000 0000 0000 0000">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Name on Card</label>
                                    <input type="text" name="card_name" class="form-control" placeholder="JUAN DELA CRUZ">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Expiry</label>
                                    <input type="text" name="card_expiry" class="form-control" placeholder="MM/YY" maxlength="5">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">CVV</label>
                                    <input type="password" name="card_cvv" class="form-control" placeholder="---" maxlength="4">
                                </div>
                            </div>
                            <div class="alert alert-warning" style="margin-bottom:0;">
                                <?= icon('warning', '', '16') ?>
                                Simulation only. No real charge will be made.
                            </div>
                        </div>
                    </div>

                    <div id="pay-debit_card" class="payment-detail" style="display:none;">
                        <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:20px;margin-top:8px;">
                            <div class="grid-2">
                                <div class="form-group" style="grid-column:1/-1;">
                                    <label class="form-label">Card Number</label>
                                    <input type="text" name="debit_number" class="form-control card-number-input" placeholder="0000 0000 0000 0000">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">PIN</label>
                                    <input type="password" name="debit_pin" class="form-control" placeholder="------" maxlength="6">
                                </div>
                            </div>
                            <div class="alert alert-warning" style="margin-bottom:0;">
                                <?= icon('warning', '', '16') ?>
                                Simulation only. No real charge will be made.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT: SUMMARY -->
            <div>
                <div class="booking-summary">
                    <div class="summary-title">Booking Summary</div>

                    <div class="summary-row"><span class="summary-label">Movie</span><span class="summary-value"><?= htmlspecialchars($schedule['movie_title']) ?></span></div>
                    <div class="summary-row"><span class="summary-label">Date</span><span class="summary-value"><?= date('M d, Y', strtotime($schedule['show_date'])) ?></span></div>
                    <div class="summary-row"><span class="summary-label">Time</span><span class="summary-value"><?= date('g:i A', strtotime($schedule['show_time'])) ?></span></div>
                    <div class="summary-row"><span class="summary-label">Room</span><span class="summary-value"><?= htmlspecialchars($schedule['room_name']) ?></span></div>

                    <div class="divider"></div>

                    <div style="font-size:12px;text-transform:uppercase;letter-spacing:1px;color:var(--text-muted);margin-bottom:8px;">
                        Seats (<span id="seatCount">0</span>)
                    </div>
                    <div class="selected-seats-area" id="selectedSeatsDisplay">
                        <span style="color:var(--text-muted);font-size:13px;">No seats selected</span>
                    </div>

                    <div class="summary-row" style="margin-top:14px;">
                        <span class="summary-label">Seats</span>
                        <span class="summary-value" style="color:var(--gold-light);font-weight:700;" id="seatTotal">P0.00</span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Food &amp; Drinks</span>
                        <span class="summary-value" style="color:var(--gold-light);font-weight:700;" id="foodTotal">P0.00</span>
                    </div>

                    <div class="summary-total-row">
                        <span>Total</span>
                        <span class="summary-total-amount" id="grandTotal">P0.00</span>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full" style="margin-top:18px;font-size:15px;padding:14px;">
                        Confirm Booking
                    </button>
                    <p style="text-align:center;margin-top:10px;font-size:12px;color:var(--text-muted);">By booking, you agree to our terms and cancellation policy.</p>
                </div>

                <?php $user = getCurrentUser(); if ($user && $user['loyalty_points'] > 0): ?>
                <div style="background:rgba(212,160,23,0.08);border:1px solid var(--gold);border-radius:var(--radius-lg);padding:16px;margin-top:14px;text-align:center;">
                    <?= icon('trophy', '', '24') ?>
                    <div style="font-size:22px;font-weight:700;color:var(--gold);margin-top:8px;"><?= $user['loyalty_points'] ?> pts</div>
                    <div style="font-size:12px;color:var(--text-gray);margin-top:2px;">Your loyalty points</div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof initSeatMap === 'function') {
        initSeatMap({ scheduleId: <?= $scheduleId ?>, basePrice: <?= $finalBase ?>, maxSeats: 10 });
    }
    if (typeof startCountdown === 'function') {
        startCountdown(600, function() {
            showToast('Your reservation time has expired. Please start over.', 'error');
            setTimeout(() => window.location.href = '/cineflix/user/movie.php?id=<?= $schedule['movie_id'] ?>', 2500);
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
