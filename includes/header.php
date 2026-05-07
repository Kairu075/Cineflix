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
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/cineflix/assets/css/main.css">
    <?= $extraHead ?? '' ?>
</head>
<body>

<nav class="navbar" id="navbar">
    <a href="/cineflix/index.php" class="nav-logo">
        <!-- Replace with: <img src="/cineflix/assets/images/logo.svg" alt="Cineflix" class="nav-logo-img"> -->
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
                <div class="user-avatar" id="userAvatarBtn">
                    <?php if ($currentUser['avatar']): ?>
                        <img src="<?= htmlspecialchars($currentUser['avatar']) ?>" alt="">
                    <?php else: ?>
                        <?= strtoupper(substr($currentUser['name'], 0, 1)) ?>
                    <?php endif; ?>
                </div>
                <div class="user-dropdown" id="userDropdown">
                    <a href="/cineflix/user/profile.php">Profile</a>
                    <a href="/cineflix/user/my-bookings.php">My Bookings</a>
                    <a href="#" class="dropdown-logout" onclick="openLogoutModal(event)">Sign Out</a>
                </div>
            </div>
        <?php else: ?>
            <a href="/cineflix/user/login.php" class="btn-nav-login">Sign In</a>
            <a href="/cineflix/user/register.php" class="btn-nav-register">Join Now</a>
        <?php endif; ?>
    </div>

    <button class="nav-toggle" id="navToggle" aria-label="Menu">
        <?= icon('menu', 'icon') ?>
    </button>
</nav>

<?php if ($flash): ?>
<div class="flash-message flash-<?= htmlspecialchars($flash['type']) ?>" id="flashMsg" role="alert">
    <span><?= htmlspecialchars($flash['message']) ?></span>
    <button class="flash-close" onclick="this.parentElement.remove()"><?= icon('close', '', '14') ?></button>
</div>
<?php endif; ?>

<!-- Mobile Nav -->
<div class="mobile-nav" id="mobileNav">
    <div class="mobile-nav-header">
        <span class="nav-logo-text">CINEFLIX</span>
        <button id="mobileNavClose"><?= icon('close', '', '20') ?></button>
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
            <a href="#" class="mobile-signout" onclick="openLogoutModal(event)">Sign Out</a>
        <?php else: ?>
            <a href="/cineflix/user/login.php">Sign In</a>
            <a href="/cineflix/user/register.php" class="mobile-join">Join Now</a>
        <?php endif; ?>
    </nav>
</div>
<div class="mobile-nav-backdrop" id="mobileNavBackdrop"></div>

<!-- Global Confirm Modal -->
<div class="modal-overlay" id="confirmModal">
    <div class="modal" style="max-width:360px;text-align:center;">
        <div class="confirm-icon confirm-icon-warning" id="confirmModalIcon">
            <?= icon('warning', '', '24') ?>
        </div>
        <div class="modal-title" id="confirmModalTitle" style="justify-content:center;margin-bottom:10px;">Are you sure?</div>
        <div class="modal-body" id="confirmModalBody" style="text-align:center;margin-bottom:20px;"></div>
        <div class="modal-actions" style="justify-content:center;">
            <button class="btn btn-secondary" onclick="closeModal('confirmModal')">Cancel</button>
            <button class="btn btn-primary" id="confirmModalBtn">Confirm</button>
        </div>
    </div>
</div>

<!-- Logout Modal -->
<?php if ($currentUser): ?>
<div class="modal-overlay" id="logoutModal">
    <div class="modal" style="max-width:360px;text-align:center;">
        <div class="confirm-icon confirm-icon-danger" style="margin:0 auto 16px;">
            <?= icon('logout', '', '24') ?>
        </div>
        <div style="font-family:var(--font-heading);font-size:18px;font-weight:700;color:white;margin-bottom:10px;">Sign Out</div>
        <div style="color:var(--text-gray);font-size:14px;margin-bottom:22px;">Are you sure you want to sign out of your Cineflix account?</div>
        <div style="display:flex;gap:10px;justify-content:center;">
            <button class="btn btn-secondary" onclick="closeModal('logoutModal')">Cancel</button>
            <a href="/cineflix/user/logout.php" class="btn btn-outline-red">Sign Out</a>
        </div>
    </div>
</div>
<script>
function openLogoutModal(e) { e.preventDefault(); openModal('logoutModal'); }
</script>
<?php endif; ?>
