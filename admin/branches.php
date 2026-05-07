<?php
$pageTitle = 'Manage Branches';
require_once __DIR__ . '/admin-header.php';
$db = getDB();

$action = $_GET['action'] ?? 'list';
$editId = (int)($_GET['id'] ?? 0);
$error  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $city     = trim($_POST['city'] ?? '');
    $address  = trim($_POST['address'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $active   = isset($_POST['is_active']) ? 1 : 0;
    $imgPath  = $_POST['existing_image'] ?? null;

    // Handle branch image upload
    if (!empty($_FILES['image']['name'])) {
        $allowed = ['image/jpeg','image/png','image/webp'];
        if (!in_array($_FILES['image']['type'], $allowed)) {
            $error = 'Image must be JPG, PNG, or WebP.';
        } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
            $error = 'Image must be under 5MB.';
        } else {
            $ext   = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $fname = 'branch_' . time() . '_' . rand(1000,9999) . '.' . $ext;
            $dest  = __DIR__ . '/../assets/uploads/branches/' . $fname;
            @mkdir(dirname($dest), 0755, true);
            if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                $imgPath = '/cineflix/assets/uploads/branches/' . $fname;
            } else {
                $error = 'Failed to upload image.';
            }
        }
    }

    if (!$error) {
        if (empty($name) || empty($city)) {
            $error = 'Name and city are required.';
        } else {
            if (isset($_POST['branch_id']) && $_POST['branch_id']) {
                $bid  = (int)$_POST['branch_id'];
                $stmt = $db->prepare("UPDATE branches SET name=?,location=?,city=?,address=?,phone=?,email=?,is_active=?,image=? WHERE id=?");
                $stmt->bind_param('ssssssiси', $name,$location,$city,$address,$phone,$email,$active,$imgPath,$bid);
                // fix bind
                $stmt = $db->prepare("UPDATE branches SET name=?,location=?,city=?,address=?,phone=?,email=?,is_active=?,image=? WHERE id=?");
                $stmt->bind_param('ssssssisi', $name,$location,$city,$address,$phone,$email,$active,$imgPath,$bid);
                $stmt->execute();
            } else {
                $stmt = $db->prepare("INSERT INTO branches (name,location,city,address,phone,email,is_active,image) VALUES(?,?,?,?,?,?,?,?)");
                $stmt->bind_param('ssssssis', $name,$location,$city,$address,$phone,$email,$active,$imgPath);
                $stmt->execute();
            }
            flashMessage('success', 'Branch saved.');
            header('Location: /cineflix/admin/branches.php');
            exit;
        }
    }
}

if ($action === 'delete' && $editId) {
    $s = $db->prepare("UPDATE branches SET is_active=0 WHERE id=?");
    $s->bind_param('i', $editId); $s->execute();
    flashMessage('success', 'Branch deactivated.');
    header('Location: /cineflix/admin/branches.php'); exit;
}

$editBranch = null;
if ($action === 'edit' && $editId) {
    $s = $db->prepare("SELECT * FROM branches WHERE id=?");
    $s->bind_param('i', $editId); $s->execute();
    $editBranch = $s->get_result()->fetch_assoc();
}

$branches = $db->query("
    SELECT b.*, COUNT(DISTINCT r.id) AS room_count,
           COUNT(DISTINCT s.id) AS schedule_count
    FROM branches b
    LEFT JOIN rooms r ON r.branch_id=b.id AND r.is_active=1
    LEFT JOIN schedules s ON s.room_id=r.id AND s.show_date>=CURDATE()
    GROUP BY b.id ORDER BY b.is_active DESC, b.name
")->fetch_all(MYSQLI_ASSOC);
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div style="max-width:640px;">
    <a href="/cineflix/admin/branches.php" style="color:var(--red);font-size:14px;display:inline-flex;align-items:center;gap:6px;margin-bottom:20px;"><?= icon('arrow-left','',14) ?> Back</a>
    <h2 style="font-family:var(--font-heading);font-size:22px;font-weight:800;color:white;margin-bottom:22px;"><?= $action==='edit'?'Edit Branch':'Add New Branch' ?></h2>
    <?php if ($error): ?><div class="alert alert-error"><?= icon('warning','',16) ?> <?= htmlspecialchars($error) ?></div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data" style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:28px;">
        <input type="hidden" name="branch_id" value="<?= $editBranch['id'] ?? '' ?>">
        <input type="hidden" name="existing_image" value="<?= htmlspecialchars($editBranch['image'] ?? '') ?>">

        <!-- Branch image upload -->
        <div class="form-group">
            <label class="form-label">Branch Photo</label>
            <div style="display:flex;gap:16px;align-items:flex-start;">
                <?php if (!empty($editBranch['image'])): ?>
                <div style="width:120px;height:80px;border-radius:var(--radius);overflow:hidden;border:1px solid var(--border);flex-shrink:0;">
                    <img src="<?= htmlspecialchars($editBranch['image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                </div>
                <?php else: ?>
                <div style="width:120px;height:80px;background:var(--bg-hover);border:1px solid var(--border);border-radius:var(--radius);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <?= icon('building','',24) ?>
                </div>
                <?php endif; ?>
                <div style="flex:1;">
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-control" style="padding:8px;">
                    <div style="font-size:11px;color:var(--text-muted);margin-top:6px;">JPG, PNG, or WebP &bull; Max 5MB &bull; Recommended: 800×400px</div>
                </div>
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group" style="grid-column:1/-1;">
                <label class="form-label">Branch Name *</label>
                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($editBranch['name'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Location / Area</label>
                <input type="text" name="location" class="form-control" value="<?= htmlspecialchars($editBranch['location'] ?? '') ?>" placeholder="e.g. Ortigas Center">
            </div>
            <div class="form-group">
                <label class="form-label">City *</label>
                <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($editBranch['city'] ?? '') ?>" required>
            </div>
            <div class="form-group" style="grid-column:1/-1;">
                <label class="form-label">Full Address</label>
                <textarea name="address" class="form-control" rows="2"><?= htmlspecialchars($editBranch['address'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Phone</label>
                <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($editBranch['phone'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($editBranch['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="is_active" value="1" <?= ($editBranch['is_active'] ?? 1)?'checked':'' ?> style="accent-color:var(--red);width:16px;height:16px;">
                    <span style="font-size:13px;color:var(--text-light);">Active</span>
                </label>
            </div>
        </div>
        <div style="display:flex;gap:10px;">
            <button type="submit" class="btn btn-primary"><?= $action==='edit'?'Update Branch':'Add Branch' ?></button>
            <a href="/cineflix/admin/branches.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php else: ?>
<div style="display:flex;justify-content:flex-end;margin-bottom:20px;">
    <a href="?action=add" class="btn btn-primary"><?= icon('plus','',14) ?> Add Branch</a>
</div>
<div class="data-table-wrapper">
    <table class="data-table">
        <thead><tr><th>Photo</th><th>Name</th><th>City</th><th>Phone</th><th>Rooms</th><th>Schedules</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
            <?php foreach ($branches as $b): ?>
            <tr>
                <td>
                    <?php if ($b['image']): ?>
                    <img src="<?= htmlspecialchars($b['image']) ?>" alt="" style="width:64px;height:40px;object-fit:cover;border-radius:4px;border:1px solid var(--border);">
                    <?php else: ?>
                    <div style="width:64px;height:40px;background:var(--bg-hover);border-radius:4px;display:flex;align-items:center;justify-content:center;"><?= icon('building','',16) ?></div>
                    <?php endif; ?>
                </td>
                <td style="font-weight:600;color:white;"><?= htmlspecialchars($b['name']) ?></td>
                <td style="color:var(--text-gray);"><?= htmlspecialchars($b['city']) ?></td>
                <td style="font-size:13px;color:var(--text-muted);"><?= htmlspecialchars($b['phone'] ?? '—') ?></td>
                <td><?= $b['room_count'] ?></td>
                <td><?= $b['schedule_count'] ?></td>
                <td><span class="badge badge-<?= $b['is_active']?'success':'error' ?>"><?= $b['is_active']?'Active':'Off' ?></span></td>
                <td>
                    <div style="display:flex;gap:6px;">
                        <a href="?action=edit&id=<?= $b['id'] ?>" class="btn btn-secondary btn-sm"><?= icon('edit','',13) ?> Edit</a>
                        <a href="/cineflix/admin/rooms.php?branch=<?= $b['id'] ?>" class="btn btn-outline btn-sm">Rooms</a>
                        <a href="?action=delete&id=<?= $b['id'] ?>" onclick="return confirm('Deactivate?')" class="btn btn-outline-red btn-sm"><?= icon('trash','',13) ?></a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/admin-footer.php'; ?>
