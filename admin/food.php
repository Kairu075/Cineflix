<?php
$pageTitle = 'Food Menu';
require_once __DIR__ . '/admin-header.php';
$db = getDB();

$action = $_GET['action'] ?? 'list';
$editId = (int)($_GET['id'] ?? 0);
$error  = '';

$categoryLabels = ['snack'=>'Snack','drink'=>'Drink','combo'=>'Combo','meal'=>'Meal'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $desc     = trim($_POST['description'] ?? '');
    $price    = (float)($_POST['price'] ?? 0);
    $category = $_POST['category'] ?? 'snack';
    $avail    = isset($_POST['is_available']) ? 1 : 0;
    $imgPath  = $_POST['existing_image'] ?? null;

    if (!empty($_FILES['image']['name'])) {
        $allowed = ['image/jpeg','image/png','image/webp'];
        if (!in_array($_FILES['image']['type'], $allowed)) {
            $error = 'Image must be JPG, PNG, or WebP.';
        } elseif ($_FILES['image']['size'] > 3 * 1024 * 1024) {
            $error = 'Image must be under 3MB.';
        } else {
            $ext   = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $fname = 'food_' . time() . '_' . rand(1000,9999) . '.' . $ext;
            $dest  = __DIR__ . '/../assets/uploads/food/' . $fname;
            @mkdir(dirname($dest), 0755, true);
            if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                $imgPath = '/cineflix/assets/uploads/food/' . $fname;
            } else {
                $error = 'Failed to upload image.';
            }
        }
    }

    if (!$error) {
        if (empty($name) || $price <= 0) {
            $error = 'Name and valid price are required.';
        } else {
            if (isset($_POST['food_id']) && $_POST['food_id']) {
                $fid  = (int)$_POST['food_id'];
                $stmt = $db->prepare("UPDATE food_items SET name=?,description=?,price=?,category=?,is_available=?,image=? WHERE id=?");
                $stmt->bind_param('ssdssii', $name,$desc,$price,$category,$avail,$imgPath,$fid);
            } else {
                $stmt = $db->prepare("INSERT INTO food_items (name,description,price,category,is_available,image) VALUES(?,?,?,?,?,?)");
                $stmt->bind_param('ssdssi', $name,$desc,$price,$category,$avail,$imgPath);
            }
            $stmt->execute();
            flashMessage('success', 'Food item saved.');
            header('Location: /cineflix/admin/food.php'); exit;
        }
    }
}

if ($action === 'delete' && $editId) {
    $s = $db->prepare("UPDATE food_items SET is_available=0 WHERE id=?");
    $s->bind_param('i', $editId); $s->execute();
    flashMessage('success', 'Item removed from menu.');
    header('Location: /cineflix/admin/food.php'); exit;
}

$editItem = null;
if ($action === 'edit' && $editId) {
    $s = $db->prepare("SELECT * FROM food_items WHERE id=?");
    $s->bind_param('i', $editId); $s->execute();
    $editItem = $s->get_result()->fetch_assoc();
}

$foods = $db->query("SELECT * FROM food_items ORDER BY is_available DESC, category, name")->fetch_all(MYSQLI_ASSOC);
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div style="max-width:520px;">
    <a href="/cineflix/admin/food.php" style="color:var(--red);font-size:14px;display:inline-flex;align-items:center;gap:6px;margin-bottom:20px;"><?= icon('arrow-left','',14) ?> Back</a>
    <h2 style="font-family:var(--font-heading);font-size:22px;font-weight:800;color:white;margin-bottom:22px;"><?= $action==='edit'?'Edit Food Item':'Add Food Item' ?></h2>
    <?php if ($error): ?><div class="alert alert-error"><?= icon('warning','',16) ?> <?= htmlspecialchars($error) ?></div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data" style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:26px;">
        <input type="hidden" name="food_id" value="<?= $editItem['id'] ?? '' ?>">
        <input type="hidden" name="existing_image" value="<?= htmlspecialchars($editItem['image'] ?? '') ?>">

        <!-- Image upload -->
        <div class="form-group">
            <label class="form-label">Product Image</label>
            <div style="display:flex;gap:16px;align-items:flex-start;">
                <?php if (!empty($editItem['image'])): ?>
                <div style="width:80px;height:60px;border-radius:var(--radius);overflow:hidden;border:1px solid var(--border);flex-shrink:0;">
                    <img src="<?= htmlspecialchars($editItem['image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                </div>
                <?php else: ?>
                <div style="width:80px;height:60px;background:var(--bg-hover);border:1px solid var(--border);border-radius:var(--radius);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <?= icon('popcorn','',22) ?>
                </div>
                <?php endif; ?>
                <div style="flex:1;">
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-control" style="padding:8px;">
                    <div style="font-size:11px;color:var(--text-muted);margin-top:5px;">JPG, PNG, WebP &bull; Max 3MB</div>
                </div>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Name *</label>
            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($editItem['name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="2"><?= htmlspecialchars($editItem['description'] ?? '') ?></textarea>
        </div>
        <div class="grid-2">
            <div class="form-group">
                <label class="form-label">Price (P) *</label>
                <input type="number" name="price" class="form-control" min="0" step="0.01" value="<?= $editItem['price'] ?? '' ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Category</label>
                <select name="category" class="form-control">
                    <?php foreach ($categoryLabels as $val=>$lbl): ?>
                    <option value="<?= $val ?>" <?= ($editItem['category'] ?? 'snack')===$val?'selected':'' ?>><?= $lbl ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                <input type="checkbox" name="is_available" value="1" <?= ($editItem['is_available'] ?? 1)?'checked':'' ?> style="accent-color:var(--red);width:16px;height:16px;">
                <span style="font-size:13px;color:var(--text-light);">Available on menu</span>
            </label>
        </div>
        <div style="display:flex;gap:10px;">
            <button type="submit" class="btn btn-primary"><?= $action==='edit'?'Update':'Add Item' ?></button>
            <a href="/cineflix/admin/food.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php else: ?>
<div style="display:flex;justify-content:flex-end;margin-bottom:18px;">
    <a href="?action=add" class="btn btn-primary"><?= icon('plus','',14) ?> Add Item</a>
</div>
<div class="data-table-wrapper">
    <table class="data-table">
        <thead><tr><th>Image</th><th>Name</th><th>Category</th><th>Description</th><th>Price</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
            <?php foreach ($foods as $f): ?>
            <tr>
                <td>
                    <?php if ($f['image']): ?>
                    <img src="<?= htmlspecialchars($f['image']) ?>" alt="" style="width:48px;height:36px;object-fit:cover;border-radius:4px;border:1px solid var(--border);">
                    <?php else: ?>
                    <div style="width:48px;height:36px;background:var(--bg-hover);border-radius:4px;display:flex;align-items:center;justify-content:center;"><?= icon('popcorn','',14) ?></div>
                    <?php endif; ?>
                </td>
                <td style="font-weight:600;color:white;"><?= htmlspecialchars($f['name']) ?></td>
                <td><span class="badge badge-default"><?= $categoryLabels[$f['category']] ?? ucfirst($f['category']) ?></span></td>
                <td style="font-size:12px;color:var(--text-gray);max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($f['description'] ?? '') ?></td>
                <td style="color:var(--gold-light);font-weight:700;">P<?= number_format($f['price'],2) ?></td>
                <td><span class="badge badge-<?= $f['is_available']?'success':'error' ?>"><?= $f['is_available']?'Available':'Off' ?></span></td>
                <td>
                    <div style="display:flex;gap:6px;">
                        <a href="?action=edit&id=<?= $f['id'] ?>" class="btn btn-secondary btn-sm"><?= icon('edit','',13) ?> Edit</a>
                        <a href="?action=delete&id=<?= $f['id'] ?>" onclick="return confirm('Remove this item?')" class="btn btn-outline-red btn-sm"><?= icon('trash','',13) ?></a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/admin-footer.php'; ?>
