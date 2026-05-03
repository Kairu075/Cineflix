<?php
$pageTitle = 'Sign In';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) { header('Location: /cineflix/index.php'); exit; }

$error    = '';
$redirect = $_GET['redirect'] ?? '/cineflix/index.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['name']    = $user['name'];
            flashMessage('success', 'Welcome back, ' . $user['name'] . '.');
            header('Location: ' . $redirect);
            exit;
        } else {
            $error = 'Incorrect email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | Cineflix</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/cineflix/assets/css/main.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-logo">
            <!--
                LOGO: Replace with your own image.
                <img src="/cineflix/assets/images/logo.svg" alt="Cineflix" height="36" class="nav-logo-img">
            -->
            <a href="/cineflix/index.php" style="text-decoration:none;">
                <div class="auth-logo-text">CINEFLIX</div>
            </a>
        </div>

        <h1 class="auth-title">Welcome Back</h1>
        <p class="auth-subtitle">Sign in to book your next cinematic experience</p>

        <?php if ($error): ?>
        <div class="alert alert-error">
            <?= icon('warning', '', '16') ?>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
            <div class="form-group">
                <label class="form-label" for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control"
                       placeholder="your@email.com"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autocomplete="email">
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control"
                       placeholder="Enter your password" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn-primary btn-full" style="margin-top:4px;">
                Sign In
            </button>
        </form>

        <div style="text-align:center;margin-top:22px;font-size:14px;color:var(--text-gray);">
            Don't have an account?
            <a href="/cineflix/user/register.php" style="color:var(--red);font-weight:600;">Join Cineflix</a>
        </div>

        <div class="divider"></div>

        <div style="background:var(--bg-hover);border-radius:var(--radius);padding:14px;font-size:13px;color:var(--text-gray);line-height:1.8;">
            <strong style="color:var(--text-light);display:block;margin-bottom:4px;">Demo accounts</strong>
            Admin: admin@cineflix.ph &nbsp;/&nbsp; admin123<br>
            User:&nbsp; juan@email.com &nbsp;/&nbsp; user123
        </div>
    </div>
</div>
<script src="/cineflix/assets/js/main.js"></script>
</body>
</html>
