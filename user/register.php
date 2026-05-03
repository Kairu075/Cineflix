<?php
$pageTitle = 'Create Account';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) { header('Location: /cineflix/index.php'); exit; }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $pw      = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (empty($name) || empty($email) || empty($pw)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($pw) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($pw !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $db   = getDB();
        $chk  = $db->prepare("SELECT id FROM users WHERE email = ?");
        $chk->bind_param('s', $email);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $error = 'That email is already registered. Please sign in.';
        } else {
            $hash = password_hash($pw, PASSWORD_DEFAULT);
            $ins  = $db->prepare("INSERT INTO users (name, email, phone, password) VALUES (?, ?, ?, ?)");
            $ins->bind_param('ssss', $name, $email, $phone, $hash);
            if ($ins->execute()) {
                $_SESSION['user_id'] = $db->insert_id;
                $_SESSION['role']    = 'user';
                $_SESSION['name']    = $name;
                flashMessage('success', 'Account created. Welcome to Cineflix, ' . $name . '.');
                header('Location: /cineflix/index.php');
                exit;
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | Cineflix</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/cineflix/assets/css/main.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-card" style="max-width:480px;">
        <div class="auth-logo">
            <a href="/cineflix/index.php" style="text-decoration:none;">
                <div class="auth-logo-text">CINEFLIX</div>
            </a>
        </div>

        <h1 class="auth-title">Create Account</h1>
        <p class="auth-subtitle">Join thousands of movie lovers across the Philippines</p>

        <?php if ($error): ?>
        <div class="alert alert-error">
            <?= icon('warning', '', '16') ?>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <div class="form-group">
                <label class="form-label" for="name">Full Name *</label>
                <input type="text" id="name" name="name" class="form-control"
                       placeholder="Juan dela Cruz"
                       value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required autocomplete="name">
            </div>
            <div class="form-group">
                <label class="form-label" for="email">Email Address *</label>
                <input type="email" id="email" name="email" class="form-control"
                       placeholder="your@email.com"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autocomplete="email">
            </div>
            <div class="form-group">
                <label class="form-label" for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" class="form-control"
                       placeholder="09171234567"
                       value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" autocomplete="tel">
            </div>
            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label" for="password">Password *</label>
                    <input type="password" id="password" name="password" class="form-control"
                           placeholder="Min. 6 characters" required autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label class="form-label" for="confirm_password">Confirm *</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                           placeholder="Repeat password" required autocomplete="new-password">
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-full">Create Account</button>
        </form>

        <div style="text-align:center;margin-top:22px;font-size:14px;color:var(--text-gray);">
            Already have an account?
            <a href="/cineflix/user/login.php" style="color:var(--red);font-weight:600;">Sign In</a>
        </div>
    </div>
</div>
<script src="/cineflix/assets/js/main.js"></script>
</body>
</html>
