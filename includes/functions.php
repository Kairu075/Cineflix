<?php
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /cineflix/user/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function requireAdmin() {
    if (!isAdmin()) {
        header('Location: /cineflix/index.php');
        exit;
    }
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function generateBookingCode() {
    return 'CFX-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
}

function formatPrice($amount) {
    return 'P' . number_format($amount, 2);
}

function flashMessage($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlashMessage() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Returns an inline SVG icon by name.
 * Reads from /assets/icons/{name}.svg
 */
function icon(string $name, string $class = '', string $size = '20'): string {
    $path = __DIR__ . "/../assets/icons/{$name}.svg";
    if (!file_exists($path)) return '';
    $svg = file_get_contents($path);
    // Inject width/height/class attributes into the root <svg> tag
    $svg = preg_replace(
        '/<svg([^>]*)width="24"([^>]*)height="24"/',
        "<svg$1width=\"{$size}\"$2height=\"{$size}\"",
        $svg
    );
    if ($class) {
        $svg = preg_replace('/<svg/', "<svg class=\"{$class}\"", $svg, 1);
    }
    return $svg;
}

function getSeatPrice($seatType, $effectivePrice) {
    $price = (float)$effectivePrice;
    if ($seatType === 'premium') $price *= 1.2;
    if ($seatType === 'vip')     $price *= 1.5;
    return round($price, 2);
}
