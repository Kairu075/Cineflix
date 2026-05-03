<?php
$pageTitle = 'Manage Rooms';
require_once __DIR__ . '/admin-header.php';
$db = getDB();

$action   = $_GET['action'] ?? 'list';
$editId   = (int)($_GET['id'] ?? 0);
$branchFilter = (int)($_GET['branch'] ?? 0);
$error    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $branchId    = (int)($_POST['branch_id'] ?? 0);
    $name        = trim($_POST['name'] ?? '');
    $type        = $_POST['type'] ?? 'Regular';
    $totalRows   = (int)($_POST['total_rows'] ?? 8);
    $seatsPerRow = (int)($_POST['seats_per_row'] ?? 10);
    $basePrice   = (float)($_POST['base_price'] ?? 250);
    $isActive    = isset($_POST['is_active']) ? 1 : 0;

    if (!$branchId || empty($name)) {
        $error = 'Branch and name are required.';
    } else {
        if (isset($_POST['room_id']) && $_POST['room_id']) {
            $rid = (int)$_POST['room_id'];
            $stmt = $db->prepare("UPDATE rooms SET branch_id=?,name=?,type=?,total_rows=?,seats_per_row=?,base_price=?,is_active=? WHERE id=?");
            $stmt->bind_param('issiiidi', $branchId,$name,$type,$totalRows,$seatsPerRow,$basePrice,$isActive,$rid);
            $stmt->execute();
            flashMessage('success', 'Room updated.');
        } else {
            $stmt = $db->prepare("INSERT INTO rooms (branch_id,name,type,total_rows,seats_per_row,base_price,is_active) VALUES(?,?,?,?,?,?,?)");
            $stmt->bind_param('issii di', $branchId,$name,$type,$totalRows,$seatsPerRow,$basePrice,$isActive);
            // Correct bind
            $stmt = $db->prepare("INSERT INTO rooms (branch_id,name,type,total_rows,seats_per_row,base_price,is_active) VALUES(?,?,?,?,?,?,?)");
            $stmt->bind_param('issiidi', $branchId,$name,$type,$totalRows,$seatsPerRow,$basePrice,$isActive);
            $stmt->execute();
            $newRoomId = $db->insert_id;

            // Auto-generate seats for new room
            for ($r = 0; $r < $totalRows; $r++) {
                $rowLabel = chr(65 + $r);
                for ($c = 1; $c <= $seatsPerRow; $c++) {
                    $seatType = ($r < 2) ? 'premium' : 'regular';
                    $insStmt = $db->prepare("INSERT IGNORE INTO seats (room_id,row_label,seat_number,seat_type) VALUES(?,?,?,?)");
                    $insStmt->bind_param('isis', $newRoomId, $rowLabel, $c, $seatType);
                    $insStmt->execute();
                }
            }
            flashMessage('success', 'Room added with seats auto-generated.');
        }
        header('Location: /cineflix/admin/rooms.php');
        exit;
    }
}

if ($action === 'delete' && $editId) {
    $stmt = $db->prepare("UPDATE rooms SET is_active = 0 WHERE id = ?");
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    flashMessage('success', 'Room deactivated.');
    header('Location: /cineflix/admin/rooms.php');
    exit;
}

$editRoom = null;
if ($action === 'edit' && $editId) {
    $stmt = $db->prepare("SELECT * FROM rooms WHERE id = ?");
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $editRoom = $stmt->get_result()->fetch_assoc();
}

$branches = $db->query("SELECT id, name FROM branches WHERE is_active = 1 ORDER BY name")->fetch_all(MYSQLI_ASSOC);

$where = $branchFilter ? "WHERE r.branch_id = $branchFilter" : "WHERE 1=1";
$rooms = $db->query("
    SELECT r.*, b.name AS branch_name,
           (SELECT COUNT(*) FROM seats WHERE room_id = r.id AND is_active = 1) AS seat_count
    FROM rooms r
    JOIN branches b ON b.id = r.branch_id
    $where
    ORDER BY b.name, r.name
")->fetch_all(MYSQLI_ASSOC);
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div style="max-width:600px;">
    <a href="/cineflix/admin/rooms.php" style="color:var(--red);text-decoration:none;font-size:14px;display:block;margin-bottom:24px;">← Back to Rooms</a>
    <h2 style="font-family:var(--font-heading);font-size:24px;font-weight:800;color:white;margin-bottom:24px;">
        <?= $action === 'edit' ? 'Edit Room' : 'Add New Room' ?>
    </h2>
    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST" style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:32px;">
        <input type="hidden" name="room_id" value="<?= $editRoom['id'] ?? '' ?>">
        <div class="grid-2">
            <div class="form-group" style="grid-column:1/-1;">
                <label class="form-label">Branch *</label>
                <select name="branch_id" class="form-control" required>
                    <option value="">Select Branch</option>
                    <?php foreach ($branches as $br): ?>
                    <option value="<?= $br['id'] ?>" <?= ($editRoom['branch_id'] ?? $branchFilter) == $br['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($br['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Room Name *</label>
                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($editRoom['name'] ?? '') ?>" placeholder="e.g. Cinema 1" required>
            </div>
            <div class="form-group">
                <label class="form-label">Room Type</label>
                <select name="type" class="form-control">
                    <?php foreach (['Regular','3D','VIP','IMAX','4DX'] as $t): ?>
                    <option value="<?= $t ?>" <?= ($editRoom['type'] ?? 'Regular') === $t ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Total Rows</label>
                <input type="number" name="total_rows" class="form-control" min="1" max="20"
                       value="<?= $editRoom['total_rows'] ?? 8 ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Seats per Row</label>
                <input type="number" name="seats_per_row" class="form-control" min="1" max="20"
                       value="<?= $editRoom['seats_per_row'] ?? 10 ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Base Price (₱)</label>
                <input type="number" name="base_price" class="form-control" min="0" step="0.01"
                       value="<?= $editRoom['base_price'] ?? 250 ?>">
            </div>
            <div class="form-group">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin-top:28px;">
                    <input type="checkbox" name="is_active" value="1" <?= ($editRoom['is_active'] ?? 1) ? 'checked' : '' ?> style="accent-color:var(--red);width:18px;height:18px;">
                    <span class="form-label" style="margin:0;">Active</span>
                </label>
            </div>
        </div>
        <?php if (!$editRoom): ?>
        <div class="alert alert-info">Seats will be auto-generated based on rows × seats per row. First 2 rows will be Premium (+20%).</div>
        <?php endif; ?>
        <div style="display:flex;gap:12px;">
            <button type="submit" class="btn btn-primary"><?= $action === 'edit' ? 'Update Room' : 'Add Room' ?></button>
            <a href="/cineflix/admin/rooms.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php else: ?>
<div style="display:flex;gap:12px;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;">
    <form method="GET">
        <select name="branch" class="form-control" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Branches</option>
            <?php foreach ($branches as $br): ?>
            <option value="<?= $br['id'] ?>" <?= $branchFilter == $br['id'] ? 'selected' : '' ?>><?= htmlspecialchars($br['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <a href="?action=add<?= $branchFilter ? "&branch=$branchFilter" : '' ?>" class="btn btn-primary">+ Add Room</a>
</div>
<div class="data-table-wrapper">
    <table class="data-table">
        <thead>
            <tr><th>Name</th><th>Branch</th><th>Type</th><th>Rows</th><th>Seats/Row</th><th>Total Seats</th><th>Base Price</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
            <?php foreach ($rooms as $r): ?>
            <tr>
                <td style="font-weight:600;color:white;"><?= htmlspecialchars($r['name']) ?></td>
                <td style="font-size:13px;color:var(--text-gray);"><?= htmlspecialchars($r['branch_name']) ?></td>
                <td>
                    <span class="badge badge-<?= match($r['type']) { 'VIP' => 'warning', '3D' => 'info', 'IMAX' => 'default', '4DX' => 'success', default => 'default' } ?>">
                        <?= $r['type'] ?>
                    </span>
                </td>
                <td><?= $r['total_rows'] ?></td>
                <td><?= $r['seats_per_row'] ?></td>
                <td><?= $r['seat_count'] ?></td>
                <td style="color:var(--gold);font-weight:600;">₱<?= number_format($r['base_price']) ?></td>
                <td><span class="badge badge-<?= $r['is_active'] ? 'success' : 'error' ?>"><?= $r['is_active'] ? 'Active' : 'Off' ?></span></td>
                <td>
                    <div style="display:flex;gap:6px;">
                        <a href="?action=edit&id=<?= $r['id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                        <a href="?action=delete&id=<?= $r['id'] ?>" onclick="return confirm('Deactivate?')" class="btn btn-outline btn-sm" style="color:var(--red);border-color:var(--red);">Off</a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/admin-footer.php'; ?>
