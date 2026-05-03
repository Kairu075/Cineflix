<?php
require_once __DIR__ . '/functions.php';
$currentUser = getCurrentUser();
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Cineflix') ?> | Cineflix</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/cineflix/assets/css/main.css">
    <?= $extraHead ?? '' ?>
</head>
<body>

<nav class="navbar" id="navbar">
    <a href="/cineflix/index.php" class="nav-logo">
        <!--
            LOGO: Replace this <span> with your own logo image.
            Example: <img src="/cineflix/assets/images/logo.svg" alt="Cineflix" height="36" class="nav-logo-img">
        -->
        <span class="nav-logo-text">CINEFLIX</span>
    </a>

    <div class="nav-links">
        <a href="/cineflix/index.php">Home</a>
        <a href="/cineflix/user/branches.php">Branches</a>
        <a href="/cineflix/user/movies.php">Movies</a>

        <?php if ($currentUser): ?>
            <a href="/cineflix/user/my-bookings.php">My Tickets</a>
            <?php if ($currentUser['role'] === 'admin'): ?>
                <a href="/cineflix/admin/dashboard.php" class="btn-admin-nav">Admin</a>
            <?php endif; ?>
            <div class="nav-user">
                <div class="user-avatar"><?= strtoupper(substr($currentUser['name'], 0, 1)) ?></div>
                <div class="user-dropdown">
                    <a href="/cineflix/user/profile.php">Profile</a>
                    <a href="/cineflix/user/my-bookings.php">My Bookings</a>
                    <a href="/cineflix/user/logout.php" class="dropdown-logout">Sign Out</a>
                </div>
            </div>
        <?php else: ?>
            <a href="/cineflix/user/login.php" class="btn-nav-login">Sign In</a>
            <a href="/cineflix/user/register.php" class="btn-nav-register">Join Now</a>
        <?php endif; ?>
    </div>

    <button class="nav-toggle" id="navToggle" aria-label="Open navigation">
        <?= icon('menu', 'icon') ?>
    </button>
</nav>

<?php if ($flash): ?>
<div class="flash-message flash-<?= htmlspecialchars($flash['type']) ?>" id="flashMsg" role="alert">
    <span class="flash-icon">
        <?php if ($flash['type'] === 'success'): ?>
            <?= icon('check', 'icon', '18') ?>
        <?php elseif ($flash['type'] === 'error'): ?>
            <?= icon('warning', 'icon', '18') ?>
        <?php else: ?>
            <?= icon('info', 'icon', '18') ?>
        <?php endif; ?>
    </span>
    <span><?= htmlspecialchars($flash['message']) ?></span>
    <button class="flash-close" onclick="this.parentElement.remove()" aria-label="Dismiss">
        <?= icon('close', 'icon', '16') ?>
    </button>
</div>
<?php endif; ?>

<div class="mobile-nav" id="mobileNav">
    <div class="mobile-nav-header">
        <span class="nav-logo-text">CINEFLIX</span>
        <button id="mobileNavClose" aria-label="Close"><?= icon('close', 'icon', '20') ?></button>
    </div>
    <nav class="mobile-nav-links">
        <a href="/cineflix/index.php">Home</a>
        <a href="/cineflix/user/branches.php">Branches</a>
        <a href="/cineflix/user/movies.php">Movies</a>
        <?php if ($currentUser): ?>
            <a href="/cineflix/user/my-bookings.php">My Tickets</a>
            <a href="/cineflix/user/profile.php">Profile</a>
            <?php if ($currentUser['role'] === 'admin'): ?>
                <a href="/cineflix/admin/dashboard.php">Admin Panel</a>
            <?php endif; ?>
            <a href="/cineflix/user/logout.php" class="mobile-signout">Sign Out</a>
        <?php else: ?>
            <a href="/cineflix/user/login.php">Sign In</a>
            <a href="/cineflix/user/register.php" class="mobile-join">Join Now</a>
        <?php endif; ?>
    </nav>
</div>
<div class="mobile-nav-backdrop" id="mobileNavBackdrop"></div>
