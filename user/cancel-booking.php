<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$db = getDB();
$bookingId = (int)($_GET['id'] ?? 0);
$userId    = $_SESSION['user_id'];

if (!$bookingId) { header('Location: /cineflix/user/my-bookings.php'); exit; }

$stmt = $db->prepare("SELECT bk.*, s.show_date, s.show_time FROM bookings bk JOIN schedules s ON s.id=bk.schedule_id WHERE bk.id=? AND bk.user_id=?");
$stmt->bind_param('ii', $bookingId, $userId);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if (!$booking || in_array($booking['status'], ['cancelled','used'])) {
    flashMessage('error', 'Cannot cancel this booking.');
    header('Location: /cineflix/user/my-bookings.php'); exit;
}

$showTime = strtotime($booking['show_date'] . ' ' . $booking['show_time']);
if ($showTime < time() + 7200) {
    flashMessage('error', 'Cancellation is only allowed more than 2 hours before the show.');
    header('Location: /cineflix/user/my-bookings.php'); exit;
}

$s1 = $db->prepare("UPDATE bookings SET status='cancelled' WHERE id=?");
$s1->bind_param('i', $bookingId); $s1->execute();

$s2 = $db->prepare("UPDATE payments SET payment_status='refunded' WHERE booking_id=?");
$s2->bind_param('i', $bookingId); $s2->execute();

flashMessage('success', 'Booking ' . $booking['booking_code'] . ' cancelled and refund issued.');
header('Location: /cineflix/user/my-bookings.php');
exit;
