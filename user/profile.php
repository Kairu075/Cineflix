<?php
$pageTitle = 'My Profile';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$db     = getDB();
$userId = $_SESSION['user_id'];
$error  = '';
$success = '';

// Handle profile update + avatar upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $newPw   = $_POST['new_password'] ?? '';
    $conf    = $_POST['confirm_password'] ?? '';
    $avatarPath = null;

    // Handle avatar upload
    if (!empty($_FILES['avatar']['name'])) {
        $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
        $ftype   = $_FILES['avatar']['type'];
        $fsize   = $_FILES['avatar']['size'];
        if (!in_array($ftype, $allowed)) {
            $error = 'Profile picture must be JPG, PNG, or WebP.';
        } elseif ($fsize > 2 * 1024 * 1024) {
            $error = 'Profile picture must be under 2MB.';
        } else {
            $ext  = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
            $fname = 'avatar_' . $userId . '_' . time() . '.' . strtolower($ext);
            $dest  = __DIR__ . '/../assets/uploads/avatars/' . $fname;
            @mkdir(dirname($dest), 0755, true);
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) {
                $avatarPath = '/cineflix/assets/uploads/avatars/' . $fname;
            }
        }
    }

    if (!$error) {
        if (empty($name)) {
            $error = 'Name is required.';
        } elseif ($newPw && strlen($newPw) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif ($newPw && $newPw !== $conf) {
            $error = 'Passwords do not match.';
        } else {
            if ($avatarPath && $newPw) {
                $hash = password_hash($newPw, PASSWORD_DEFAULT);
                $s = $db->prepare("UPDATE users SET name=?,phone=?,password=?,avatar=? WHERE id=?");
                $s->bind_param('ssssi', $name,$phone,$hash,$avatarPath,$userId);
            } elseif ($avatarPath) {
                $s = $db->prepare("UPDATE users SET name=?,phone=?,avatar=? WHERE id=?");
                $s->bind_param('sssi', $name,$phone,$avatarPath,$userId);
            } elseif ($newPw) {
                $hash = password_hash($newPw, PASSWORD_DEFAULT);
                $s = $db->prepare("UPDATE users SET name=?,phone=?,password=? WHERE id=?");
                $s->bind_param('sssi', $name,$phone,$hash,$userId);
            } else {
                $s = $db->prepare("UPDATE users SET name=?,phone=? WHERE id=?");
                $s->bind_param('ssi', $name,$phone,$userId);
            }
            $s->execute();
            $_SESSION['name'] = $name;
            $success = 'Profile updated successfully.';
        }
    }
}

$user          = getCurrentUser();
$totalBookings = $db->query("SELECT COUNT(*) FROM bookings WHERE user_id=$userId AND status!='cancelled'")->fetch_row()[0];
$totalSpent    = $db->query("SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN bookings bk ON bk.id=p.booking_id WHERE bk.user_id=$userId AND p.payment_status='paid'")->fetch_row()[0];
$totalTickets  = $db->query("SELECT COUNT(*) FROM booking_seats bs JOIN bookings bk ON bk.id=bs.booking_id WHERE bk.user_id=$userId AND bk.status!='cancelled'")->fetch_row()[0];
$totalReviews  = $db->query("SELECT COUNT(*) FROM reviews WHERE user_id=$userId")->fetch_row()[0];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-content">
    <div class="page-hero">
        <div class="page-title">MY PROFILE</div>
        <p class="page-subtitle">Manage your account and preferences</p>
    </div>

    <section class="section" style="max-width:960px;margin:0 auto;">
        <div style="display:grid;grid-template-columns:260px 1fr;gap:28px;align-items:start;">

            <!-- LEFT: Card -->
            <div>
                <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:28px;text-align:center;margin-bottom:16px;">
                    <!-- Avatar upload -->
                    <form method="POST" enctype="multipart/form-data" id="avatarForm">
                        <label class="avatar-upload-wrap" title="Click to change photo">
                            <div class="avatar-lg" id="avatarDisplay">
                                <?php if ($user['avatar']): ?>
                                    <img src="<?= htmlspecialchars($user['avatar']) ?>" alt="" id="avatarPreviewImg">
                                <?php else: ?>
                                    <span id="avatarInitials"><?= strtoupper(substr($user['name'],0,1)) ?></span>
                                    <img src="" alt="" id="avatarPreviewImg" style="display:none;">
                                <?php endif; ?>
                            </div>
                            <div class="avatar-upload-overlay">
                                <?= icon('edit','',16) ?>
                                <span style="font-size:10px;margin-top:2px;">Change</span>
                            </div>
                            <input type="file" name="avatar" accept="image/*" style="display:none;" onchange="previewAvatar(this); this.form.submit();">
                        </label>
                    </form>

                    <div style="font-family:var(--font-heading);font-size:20px;font-weight:700;color:white;margin-top:14px;"><?= htmlspecialchars($user['name']) ?></div>
                    <div style="color:var(--text-gray);font-size:13px;margin-top:4px;"><?= htmlspecialchars($user['email']) ?></div>
                    <?php if ($user['phone']): ?><div style="color:var(--text-muted);font-size:13px;margin-top:3px;"><?= htmlspecialchars($user['phone']) ?></div><?php endif; ?>
                    <div style="color:var(--text-muted);font-size:12px;margin-top:8px;">Member since <?= date('M Y', strtotime($user['created_at'])) ?></div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:20px;padding-top:20px;border-top:1px solid var(--border);">
                        <?php foreach ([[$totalBookings,'Bookings'],[$totalTickets,'Tickets'],[$totalReviews,'Reviews'],['P'.number_format($totalSpent,0),'Spent']] as [$val,$lbl]): ?>
                        <div style="background:var(--bg-hover);border-radius:var(--radius);padding:12px;">
                            <div style="font-family:var(--font-display);font-size:22px;color:var(--red);"><?= $val ?></div>
                            <div style="font-size:11px;color:var(--text-muted);"><?= $lbl ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Loyalty -->
                <div style="background:rgba(212,160,23,0.08);border:1px solid var(--gold);border-radius:var(--radius-lg);padding:20px;text-align:center;">
                    <?= icon('trophy','',28) ?>
                    <div style="font-size:28px;font-weight:700;color:var(--gold);margin-top:8px;"><?= $user['loyalty_points'] ?></div>
                    <div style="font-size:13px;color:var(--text-gray);">Loyalty Points</div>
                    <div style="font-size:12px;color:var(--text-muted);margin-top:4px;">P<?= number_format($user['loyalty_points']/10,2) ?> equivalent &bull; +1pt per P10</div>
                </div>
            </div>

            <!-- RIGHT: Edit form -->
            <div>
                <?php if ($error):   ?><div class="alert alert-error mb-16"><?= icon('warning','',16) ?> <?= htmlspecialchars($error) ?></div><?php endif; ?>
                <?php if ($success): ?><div class="alert alert-success mb-16"><?= icon('check','',16) ?> <?= htmlspecialchars($success) ?></div><?php endif; ?>

                <form method="POST" enctype="multipart/form-data" style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:26px;margin-bottom:16px;">
                    <div style="font-family:var(--font-heading);font-size:16px;font-weight:700;color:white;margin-bottom:18px;">Edit Profile</div>

                    <div class="form-group">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <input type="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" disabled style="opacity:0.5;cursor:not-allowed;">
                        <div style="font-size:11px;color:var(--text-muted);margin-top:4px;">Email cannot be changed.</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                    </div>

                    <div class="divider"></div>
                    <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;color:var(--text-muted);margin-bottom:14px;">Change Password (leave blank to keep current)</div>
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label">New Password</label>
                            <input type="password" name="new_password" class="form-control" placeholder="Min. 6 characters" autocomplete="new-password">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Confirm Password</label>
                            <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password" autocomplete="new-password">
                        </div>
                    </div>

                    <div style="display:flex;gap:10px;">
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                        <a href="/cineflix/user/my-bookings.php" class="btn btn-secondary btn-sm" style="align-self:center;"><?= icon('ticket','',14) ?> My Bookings</a>
                    </div>
                </form>
            </div>
        </div>
    </section>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
