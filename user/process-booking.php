<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /cineflix/index.php');
    exit;
}

$db = getDB();
$userId = $_SESSION['user_id'];

$scheduleId    = (int)($_POST['schedule_id'] ?? 0);
$seatIdsRaw    = trim($_POST['selected_seat_ids'] ?? '');
$foodOrdersRaw = $_POST['food_orders'] ?? '{}';
$paymentMethod = $_POST['payment_method'] ?? '';
$totalAmount   = (float)($_POST['total_amount'] ?? 0);

// ── Validate inputs ──
$errors = [];

if (!$scheduleId) $errors[] = 'Invalid schedule.';
if (empty($seatIdsRaw)) $errors[] = 'Please select at least one seat.';
if (empty($paymentMethod)) $errors[] = 'Please select a payment method.';
if ($totalAmount <= 0) $errors[] = 'Invalid total amount.';

$validMethods = ['cash', 'gcash', 'maya', 'credit_card', 'debit_card'];
if (!in_array($paymentMethod, $validMethods)) $errors[] = 'Invalid payment method.';

if (!empty($errors)) {
    flashMessage('error', implode(' ', $errors));
    header("Location: /cineflix/user/book.php?schedule=$scheduleId");
    exit;
}

// Parse seat IDs
$seatIds = array_filter(array_map('intval', explode(',', $seatIdsRaw)));
if (empty($seatIds)) {
    flashMessage('error', 'No valid seats selected.');
    header("Location: /cineflix/user/book.php?schedule=$scheduleId");
    exit;
}

// Parse food orders
$foodOrders = json_decode($foodOrdersRaw, true) ?? [];

// ── Load schedule ──
$stmt = $db->prepare("
    SELECT s.*, r.base_price, r.id AS room_id, m.discount_percent,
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
    header('Location: /cineflix/user/movies.php');
    exit;
}

// ── Check seats not already booked ──
$placeholders = implode(',', array_fill(0, count($seatIds), '?'));
$types = str_repeat('i', count($seatIds));

$checkStmt = $db->prepare("
    SELECT bs.seat_id FROM booking_seats bs
    JOIN bookings bk ON bk.id = bs.booking_id
    WHERE bk.schedule_id = ? AND bk.status NOT IN ('cancelled')
    AND bs.seat_id IN ($placeholders)
");
$params = array_merge([$scheduleId], $seatIds);
$checkStmt->bind_param('i' . $types, ...$params);
$checkStmt->execute();
$alreadyBooked = $checkStmt->get_result()->fetch_all(MYSQLI_ASSOC);

if (!empty($alreadyBooked)) {
    flashMessage('error', 'One or more selected seats have already been booked. Please re-select.');
    header("Location: /cineflix/user/book.php?schedule=$scheduleId");
    exit;
}

// ── Calculate totals server-side ──
$basePrice = $schedule['effective_price'];
$discount  = $schedule['discount_percent'];
$finalBase = $basePrice * (1 - $discount / 100);

// Load seat types
$seatStmt = $db->prepare("SELECT id, seat_type FROM seats WHERE id IN ($placeholders)");
$seatStmt->bind_param($types, ...$seatIds);
$seatStmt->execute();
$seatData = [];
foreach ($seatStmt->get_result()->fetch_all(MYSQLI_ASSOC) as $s) {
    $seatData[$s['id']] = $s['seat_type'];
}

$seatTotal = 0;
$seatPrices = [];
foreach ($seatIds as $sid) {
    $type = $seatData[$sid] ?? 'regular';
    $price = $finalBase;
    if ($type === 'premium') $price *= 1.2;
    if ($type === 'vip')     $price *= 1.5;
    $price = round($price, 2);
    $seatPrices[$sid] = $price;
    $seatTotal += $price;
}

// Food total
$foodTotal = 0;
$validatedFoods = [];
if (!empty($foodOrders)) {
    $foodIds = array_map('intval', array_keys($foodOrders));
    $fp = implode(',', array_fill(0, count($foodIds), '?'));
    $ft = str_repeat('i', count($foodIds));
    $fStmt = $db->prepare("SELECT id, price FROM food_items WHERE id IN ($fp) AND is_available = 1");
    $fStmt->bind_param($ft, ...$foodIds);
    $fStmt->execute();
    foreach ($fStmt->get_result()->fetch_all(MYSQLI_ASSOC) as $fi) {
        $qty = (int)($foodOrders[$fi['id']]['qty'] ?? 0);
        if ($qty > 0) {
            $validatedFoods[] = ['food_id' => $fi['id'], 'qty' => $qty, 'price' => $fi['price']];
            $foodTotal += $fi['price'] * $qty;
        }
    }
}

$grandTotal = round($seatTotal + $foodTotal, 2);

// ── Begin transaction ──
$db->begin_transaction();

try {
    $bookingCode = generateBookingCode();

    // Insert booking
    $bStmt = $db->prepare("
        INSERT INTO bookings (user_id, schedule_id, booking_code, total_amount, status)
        VALUES (?, ?, ?, ?, 'confirmed')
    ");
    $bStmt->bind_param('iisd', $userId, $scheduleId, $bookingCode, $grandTotal);
    $bStmt->execute();
    $bookingId = $db->insert_id;

    // Insert booking_seats
    foreach ($seatIds as $sid) {
        $p = $seatPrices[$sid];
        $bsStmt = $db->prepare("INSERT INTO booking_seats (booking_id, seat_id, price) VALUES (?, ?, ?)");
        $bsStmt->bind_param('iid', $bookingId, $sid, $p);
        $bsStmt->execute();
    }

    // Insert food orders
    foreach ($validatedFoods as $fo) {
        $oStmt = $db->prepare("INSERT INTO orders (booking_id, food_item_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
        $oStmt->bind_param('iiid', $bookingId, $fo['food_id'], $fo['qty'], $fo['price']);
        $oStmt->execute();
    }

    // Generate transaction reference
    $txRef = strtoupper($paymentMethod) . '-' . strtoupper(substr(md5(uniqid()), 0, 10));
    $payStatus = ($paymentMethod === 'cash') ? 'pending' : 'paid';

    // Insert payment
    $pStmt = $db->prepare("
        INSERT INTO payments (booking_id, amount, payment_method, payment_status, transaction_reference, payment_date)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $pStmt->bind_param('idsss', $bookingId, $grandTotal, $paymentMethod, $payStatus, $txRef);
    $pStmt->execute();

    // Award loyalty points (1 pt per ₱10 spent)
    $points = floor($grandTotal / 10);
    if ($points > 0) {
        $lpStmt = $db->prepare("UPDATE users SET loyalty_points = loyalty_points + ? WHERE id = ?");
        $lpStmt->bind_param('ii', $points, $userId);
        $lpStmt->execute();
    }

    $db->commit();

    flashMessage('success', "Booking confirmed. Your code is $bookingCode.");
    header("Location: /cineflix/user/ticket.php?booking=$bookingId");
    exit;

} catch (Exception $e) {
    $db->rollback();
    flashMessage('error', 'Booking failed. Please try again. ' . $e->getMessage());
    header("Location: /cineflix/user/book.php?schedule=$scheduleId");
    exit;
}
