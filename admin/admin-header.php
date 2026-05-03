<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Admin') ?> | Cineflix Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/cineflix/assets/css/main.css">
    <?= $extraHead ?? '' ?>
</head>
<body>

<?php $flash = getFlashMessage(); if ($flash): ?>
<div class="flash-message flash-<?= $flash['type'] ?>" id="flashMsg" role="alert">
    <span class="flash-icon">
        <?= icon($flash['type']==='success'?'check':($flash['type']==='error'?'warning':'info'), '', '16') ?>
    </span>
    <span><?= htmlspecialchars($flash['message']) ?></span>
    <button class="flash-close" onclick="this.parentElement.remove()">
        <?= icon('close', '', '14') ?>
    </button>
</div>
<?php endif; ?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="admin-sidebar-logo">
            <a href="/cineflix/index.php">
                <div class="nav-logo-text">CINEFLIX</div>
            </a>
            <div class="admin-sidebar-sub">Admin Panel</div>
        </div>

        <nav class="admin-sidebar-nav">
            <div class="admin-nav-section">Overview</div>
            <a href="/cineflix/admin/dashboard.php" class="admin-nav-link <?= basename($_SERVER['PHP_SELF'])==='dashboard.php'?'active':'' ?>">
                <?= icon('chart', 'admin-nav-icon', '16') ?> Dashboard
            </a>

            <div class="admin-nav-section">Content</div>
            <a href="/cineflix/admin/movies.php" class="admin-nav-link <?= basename($_SERVER['PHP_SELF'])==='movies.php'?'active':'' ?>">
                <?= icon('film', 'admin-nav-icon', '16') ?> Movies
            </a>
            <a href="/cineflix/admin/branches.php" class="admin-nav-link <?= basename($_SERVER['PHP_SELF'])==='branches.php'?'active':'' ?>">
                <?= icon('building', 'admin-nav-icon', '16') ?> Branches
            </a>
            <a href="/cineflix/admin/rooms.php" class="admin-nav-link <?= basename($_SERVER['PHP_SELF'])==='rooms.php'?'active':'' ?>">
                <?= icon('grid', 'admin-nav-icon', '16') ?> Rooms
            </a>
            <a href="/cineflix/admin/schedules.php" class="admin-nav-link <?= basename($_SERVER['PHP_SELF'])==='schedules.php'?'active':'' ?>">
                <?= icon('calendar', 'admin-nav-icon', '16') ?> Schedules
            </a>
            <a href="/cineflix/admin/food.php" class="admin-nav-link <?= basename($_SERVER['PHP_SELF'])==='food.php'?'active':'' ?>">
                <?= icon('popcorn', 'admin-nav-icon', '16') ?> Food Menu
            </a>

            <div class="admin-nav-section">Operations</div>
            <a href="/cineflix/admin/bookings.php" class="admin-nav-link <?= basename($_SERVER['PHP_SELF'])==='bookings.php'?'active':'' ?>">
                <?= icon('ticket', 'admin-nav-icon', '16') ?> Bookings
            </a>
            <a href="/cineflix/admin/payments.php" class="admin-nav-link <?= basename($_SERVER['PHP_SELF'])==='payments.php'?'active':'' ?>">
                <?= icon('card', 'admin-nav-icon', '16') ?> Payments
            </a>
            <a href="/cineflix/admin/revenue.php" class="admin-nav-link <?= basename($_SERVER['PHP_SELF'])==='revenue.php'?'active':'' ?>">
                <?= icon('chart', 'admin-nav-icon', '16') ?> Revenue
            </a>

            <div class="admin-nav-section">Account</div>
            <a href="/cineflix/index.php" class="admin-nav-link">
                <?= icon('globe', 'admin-nav-icon', '16') ?> View Site
            </a>
            <a href="/cineflix/user/logout.php" class="admin-nav-link" style="color:var(--red);">
                <?= icon('logout', 'admin-nav-icon', '16') ?> Sign Out
            </a>
        </nav>
    </aside>

    <main class="admin-main">
        <div class="admin-topbar">
            <div class="admin-topbar-title"><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></div>
            <div style="display:flex;align-items:center;gap:14px;">
                <span style="font-size:13px;color:var(--text-gray);"><?= htmlspecialchars($_SESSION['name'] ?? 'Admin') ?></span>
                <a href="/cineflix/user/logout.php" class="btn btn-outline btn-sm">Sign Out</a>
            </div>
        </div>
        <div class="admin-content">
