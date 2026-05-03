<?php
$pageTitle = 'Manage Branches';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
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

    if (empty($name) || empty($city)) {
        $error = 'Name and city are required.';
    } else {
        if (isset($_POST['branch_id']) && $_POST['branch_id']) {
            $bid = (int)$_POST['branch_id'];
            $stmt = $db->prepare("UPDATE branches SET name=?,location=?,city=?,address=?,phone=?,email=?,is_active=? WHERE id=?");
            $stmt->bind_param('ssssssii', $name,$location,$city,$address,$phone,$email,$active,$bid);
            $stmt->execute();
            flashMessage('success', 'Branch updated.');
        } else {
            $stmt = $db->prepare("INSERT INTO branches (name,location,city,address,phone,email,is_active) VALUES(?,?,?,?,?,?,?)");
            $stmt->bind_param('ssssssi', $name,$location,$city,$address,$phone,$email,$active);
            $stmt->execute();
            flashMessage('success', 'Branch added.');
        }
        header('Location: /cineflix/admin/branches.php');
        exit;
    }
}

if ($action === 'delete' && $editId) {
    $stmt = $db->prepare("UPDATE branches SET is_active = 0 WHERE id = ?");
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    flashMessage('success', 'Branch deactivated.');
    header('Location: /cineflix/admin/branches.php');
    exit;
}

require_once __DIR__ . '/admin-header.php';

$editBranch = null;
if ($action === 'edit' && $editId) {
    $stmt = $db->prepare("SELECT * FROM branches WHERE id = ?");
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $editBranch = $stmt->get_result()->fetch_assoc();
}

$branches = $db->query("
    SELECT b.*, COUNT(DISTINCT r.id) AS room_count,
           COUNT(DISTINCT s.id) AS schedule_count
    FROM branches b
    LEFT JOIN rooms r ON r.branch_id = b.id AND r.is_active = 1
    LEFT JOIN schedules s ON s.room_id = r.id AND s.show_date >= CURDATE()
    GROUP BY b.id
    ORDER BY b.is_active DESC, b.name
")->fetch_all(MYSQLI_ASSOC);
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div style="max-width:600px;">
    <div style="margin-bottom:24px;">
        <a href="/cineflix/admin/branches.php" style="color:var(--red);text-decoration:none;font-size:14px;">← Back to Branches</a>
    </div>
    <h2 style="font-family:var(--font-heading);font-size:24px;font-weight:800;color:white;margin-bottom:24px;">
        <?= $action === 'edit' ? 'Edit Branch' : 'Add New Branch' ?>
    </h2>

    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <form method="POST" style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:32px;">
        <input type="hidden" name="branch_id" value="<?= $editBranch['id'] ?? '' ?>">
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
                    <input type="checkbox" name="is_active" value="1" <?= ($editBranch['is_active'] ?? 1) ? 'checked' : '' ?> style="accent-color:var(--red);width:18px;height:18px;">
                    <span class="form-label" style="margin:0;">Active</span>
                </label>
            </div>
        </div>
        <div style="display:flex;gap:12px;">
            <button type="submit" class="btn btn-primary"><?= $action === 'edit' ? 'Update Branch' : 'Add Branch' ?></button>
            <a href="/cineflix/admin/branches.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php else: ?>
<div style="display:flex;justify-content:flex-end;margin-bottom:20px;">
    <a href="?action=add" class="btn btn-primary">+ Add Branch</a>
</div>
<div class="data-table-wrapper">
    <table class="data-table">
        <thead>
            <tr><th>Name</th><th>City</th><th>Phone</th><th>Rooms</th><th>Schedules</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
            <?php foreach ($branches as $b): ?>
            <tr>
                <td style="font-weight:600;color:white;"><?= htmlspecialchars($b['name']) ?></td>
                <td style="color:var(--text-gray);"><?= htmlspecialchars($b['city']) ?></td>
                <td style="font-size:13px;color:var(--text-muted);"><?= htmlspecialchars($b['phone'] ?? '—') ?></td>
                <td><?= $b['room_count'] ?></td>
                <td><?= $b['schedule_count'] ?></td>
                <td><span class="badge badge-<?= $b['is_active'] ? 'success' : 'error' ?>"><?= $b['is_active'] ? 'Active' : 'Off' ?></span></td>
                <td>
                    <div style="display:flex;gap:6px;">
                        <a href="?action=edit&id=<?= $b['id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                        <a href="/cineflix/admin/rooms.php?branch=<?= $b['id'] ?>" class="btn btn-outline btn-sm">Rooms</a>
                        <a href="?action=delete&id=<?= $b['id'] ?>" onclick="return confirm('Deactivate?')" class="btn btn-outline btn-sm" style="color:var(--red);border-color:var(--red);">Off</a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/admin-footer.php'; ?>
