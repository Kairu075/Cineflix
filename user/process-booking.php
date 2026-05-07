<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: /cineflix/index.php'); exit; }

$db            = getDB();
$userId        = $_SESSION['user_id'];
$scheduleId    = (int)($_POST['schedule_id'] ?? 0);
$seatIdsRaw    = trim($_POST['selected_seat_ids'] ?? '');
$foodOrdersRaw = $_POST['food_orders'] ?? '{}';
$paymentMethod = $_POST['payment_method'] ?? '';
$totalAmount   = (float)($_POST['total_amount'] ?? 0);

$validMethods = ['cash','gcash','maya','credit_card','debit_card'];

if (!$scheduleId || empty($seatIdsRaw) || empty($paymentMethod) || !in_array($paymentMethod, $validMethods)) {
    flashMessage('error', 'Invalid booking request. Please try again.');
    header("Location: /cineflix/user/book.php?schedule=$scheduleId");
    exit;
}

$seatIds = array_filter(array_map('intval', explode(',', $seatIdsRaw)));
if (empty($seatIds)) {
    flashMessage('error', 'No valid seats selected.');
    header("Location: /cineflix/user/book.php?schedule=$scheduleId");
    exit;
}

$foodOrders = json_decode($foodOrdersRaw, true) ?? [];

// Load schedule
$stmt = $db->prepare("
    SELECT s.*, r.base_price, s.room_id, m.discount_percent,
           COALESCE(s.price_override, r.base_price) AS effective_price
    FROM schedules s
    JOIN rooms r ON r.id = s.room_id
    JOIN movies m ON m.id = s.movie_id
    WHERE s.id = ? AND s.is_active = 1
");
$stmt->bind_param('i', $scheduleId);
$stmt->execute();
$schedule = $stmt->get_result()->fetch_assoc();

if (!$schedule) {
    flashMessage('error', 'Schedule not found.');
    header('Location: /cineflix/user/movies.php'); exit;
}

// Check seats not already booked
$placeholders = implode(',', array_fill(0, count($seatIds), '?'));
$types = str_repeat('i', count($seatIds));
$chk = $db->prepare("
    SELECT bs.seat_id FROM booking_seats bs
    JOIN bookings bk ON bk.id = bs.booking_id
    WHERE bk.schedule_id = ? AND bk.status NOT IN ('cancelled')
    AND bs.seat_id IN ($placeholders)
");
$params = array_merge([$scheduleId], $seatIds);
$chk->bind_param('i' . $types, ...$params);
$chk->execute();
if ($chk->get_result()->num_rows > 0) {
    flashMessage('error', 'One or more seats were just booked. Please re-select.');
    header("Location: /cineflix/user/book.php?schedule=$scheduleId"); exit;
}

// Calculate prices server-side
$basePrice = (float)$schedule['effective_price'];
$discount  = (float)$schedule['discount_percent'];
$finalBase = round($basePrice * (1 - $discount / 100), 2);

$seatStmt = $db->prepare("SELECT id, seat_type FROM seats WHERE id IN ($placeholders)");
$seatStmt->bind_param($types, ...$seatIds);
$seatStmt->execute();
$seatData = [];
foreach ($seatStmt->get_result()->fetch_all(MYSQLI_ASSOC) as $s) {
    $seatData[$s['id']] = $s['seat_type'];
}

$seatTotal  = 0;
$seatPrices = [];
foreach ($seatIds as $sid) {
    $type  = $seatData[$sid] ?? 'regular';
    $price = $finalBase;
    if ($type === 'vip') $price *= 1.5;
    $price = round($price, 2);
    $seatPrices[$sid] = $price;
    $seatTotal += $price;
}

// Validate food
$foodTotal      = 0;
$validatedFoods = [];
if (!empty($foodOrders)) {
    $foodIds = array_map('intval', array_keys($foodOrders));
    $fp      = implode(',', array_fill(0, count($foodIds), '?'));
    $ft      = str_repeat('i', count($foodIds));
    $fs      = $db->prepare("SELECT id, price FROM food_items WHERE id IN ($fp) AND is_available=1");
    $fs->bind_param($ft, ...$foodIds);
    $fs->execute();
    foreach ($fs->get_result()->fetch_all(MYSQLI_ASSOC) as $fi) {
        $qty = (int)($foodOrders[$fi['id']]['qty'] ?? 0);
        if ($qty > 0) {
            $validatedFoods[] = ['food_id' => $fi['id'], 'qty' => $qty, 'price' => $fi['price']];
            $foodTotal += $fi['price'] * $qty;
        }
    }
}

$grandTotal = round($seatTotal + $foodTotal, 2);

// Payment status: cash = pending, digital = pending (admin must approve)
$payStatus = 'pending';

// Begin transaction
$db->begin_transaction();
try {
    $bookingCode = generateBookingCode();

    $b = $db->prepare("INSERT INTO bookings (user_id, schedule_id, booking_code, total_amount, status) VALUES (?,?,?,?,'confirmed')");
    $b->bind_param('iisd', $userId, $scheduleId, $bookingCode, $grandTotal);
    $b->execute();
    $bookingId = $db->insert_id;

    foreach ($seatIds as $sid) {
        $p = $seatPrices[$sid];
        $bs = $db->prepare("INSERT INTO booking_seats (booking_id, seat_id, price) VALUES (?,?,?)");
        $bs->bind_param('iid', $bookingId, $sid, $p);
        $bs->execute();
    }

    foreach ($validatedFoods as $fo) {
        $os = $db->prepare("INSERT INTO orders (booking_id, food_item_id, quantity, unit_price) VALUES (?,?,?,?)");
        $os->bind_param('iiid', $bookingId, $fo['food_id'], $fo['qty'], $fo['price']);
        $os->execute();
    }

    $txRef = strtoupper($paymentMethod) . '-' . strtoupper(substr(md5(uniqid()), 0, 10));

    // Cash = pending. Digital payments also start as pending (admin approves)
    $ps = $db->prepare("INSERT INTO payments (booking_id, amount, payment_method, payment_status, transaction_reference, payment_date) VALUES (?,?,?,?,?,NOW())");
    $ps->bind_param('idsss', $bookingId, $grandTotal, $paymentMethod, $payStatus, $txRef);
    $ps->execute();

    // Loyalty points (only when payment is approved — award on confirmation)
    // For cash bookings, award immediately since they're confirmed at counter
    if ($paymentMethod === 'cash') {
        $pts = floor($grandTotal / 10);
        if ($pts > 0) {
            $lp = $db->prepare("UPDATE users SET loyalty_points = loyalty_points + ? WHERE id = ?");
            $lp->bind_param('ii', $pts, $userId);
            $lp->execute();
        }
    }

    $db->commit();

    flashMessage('success', "Booking confirmed. Code: $bookingCode");
    header("Location: /cineflix/user/ticket.php?booking=$bookingId");
    exit;

} catch (Exception $e) {
    $db->rollback();
    flashMessage('error', 'Booking failed. Please try again.');
    header("Location: /cineflix/user/book.php?schedule=$scheduleId");
    exit;
}
