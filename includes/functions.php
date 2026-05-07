<?php
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() { return isset($_SESSION['user_id']); }
function isAdmin()    { return isset($_SESSION['role']) && $_SESSION['role'] === 'admin'; }

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /cineflix/user/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function requireAdmin() {
    if (!isAdmin()) { header('Location: /cineflix/index.php'); exit; }
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    $db   = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function generateBookingCode() {
    return 'CFX-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
}

function flashMessage($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlashMessage() {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

/**
 * Returns an inline SVG icon by name from /assets/icons/{name}.svg
 */
function icon(string $name, string $class = '', string $size = '20'): string {
    static $cache = [];
    if (!isset($cache[$name])) {
        $path = __DIR__ . "/../assets/icons/{$name}.svg";
        $cache[$name] = file_exists($path) ? file_get_contents($path) : '';
    }
    if (!$cache[$name]) return '';
    $svg = $cache[$name];
    // Replace width/height="24" with requested size
    $svg = preg_replace('/width="24"/', "width=\"{$size}\"", $svg, 1);
    $svg = preg_replace('/height="24"/', "height=\"{$size}\"", $svg, 1);
    if ($class) {
        $svg = preg_replace('/<svg/', "<svg class=\"{$class}\"", $svg, 1);
    }
    return $svg;
}
