<?php
$pageTitle = 'Manage Schedules';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$db = getDB();

$action = $_GET['action'] ?? 'list';
$editId = (int)($_GET['id'] ?? 0);
$error  = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $movieId    = (int)($_POST['movie_id'] ?? 0);
    $roomId     = (int)($_POST['room_id'] ?? 0);
    $showDate   = $_POST['show_date'] ?? '';
    $showTime   = $_POST['show_time'] ?? '';
    $priceOver  = $_POST['price_override'] !== '' ? (float)$_POST['price_override'] : null;
    $isActive   = isset($_POST['is_active']) ? 1 : 0;

    if (!$movieId || !$roomId || !$showDate || !$showTime) {
        $error = 'Please fill in all required fields.';
    } else {
        if (isset($_POST['schedule_id']) && $_POST['schedule_id']) {
            $sid = (int)$_POST['schedule_id'];
            $stmt = $db->prepare("UPDATE schedules SET movie_id=?,room_id=?,show_date=?,show_time=?,price_override=?,is_active=? WHERE id=?");
            $stmt->bind_param('iissdii', $movieId,$roomId,$showDate,$showTime,$priceOver,$isActive,$sid);
            $stmt->execute();
            flashMessage('success', 'Schedule updated.');
        } else {
            $stmt = $db->prepare("INSERT INTO schedules (movie_id,room_id,show_date,show_time,price_override,is_active) VALUES(?,?,?,?,?,?)");
            $stmt->bind_param('iissdi', $movieId,$roomId,$showDate,$showTime,$priceOver,$isActive);
            $stmt->execute();
            flashMessage('success', 'Schedule added.');
        }
        header('Location: /cineflix/admin/schedules.php');
        exit;
    }
}

// Handle delete
if ($action === 'delete' && $editId) {
    $stmt = $db->prepare("UPDATE schedules SET is_active = 0 WHERE id = ?");
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    flashMessage('success', 'Schedule deactivated.');
    header('Location: /cineflix/admin/schedules.php');
    exit;
}

require_once __DIR__ . '/admin-header.php';

// Load for editing
$editSchedule = null;
if ($action === 'edit' && $editId) {
    $stmt = $db->prepare("SELECT * FROM schedules WHERE id = ?");
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $editSchedule = $stmt->get_result()->fetch_assoc();
}

$movies   = $db->query("SELECT id, title FROM movies WHERE is_active = 1 ORDER BY title")->fetch_all(MYSQLI_ASSOC);
$branches = $db->query("SELECT id, name FROM branches WHERE is_active = 1")->fetch_all(MYSQLI_ASSOC);
$rooms    = $db->query("SELECT r.*, b.name AS branch_name FROM rooms r JOIN branches b ON b.id = r.branch_id WHERE r.is_active = 1 ORDER BY b.name, r.name")->fetch_all(MYSQLI_ASSOC);

// Filter
$filterBranch = (int)($_GET['branch'] ?? 0);
$filterMovie  = (int)($_GET['movie'] ?? 0);
$filterDate   = $_GET['date'] ?? '';

$where = "WHERE s.is_active = 1";
if ($filterBranch) $where .= " AND r.branch_id = $filterBranch";
if ($filterMovie)  $where .= " AND s.movie_id = $filterMovie";
if ($filterDate)   $where .= " AND s.show_date = '" . $db->real_escape_string($filterDate) . "'";

$schedules = $db->query("
    SELECT s.*, m.title AS movie_title, r.name AS room_name, r.type AS room_type,
           r.base_price, b.name AS branch_name,
           (SELECT COUNT(DISTINCT bk.id) FROM bookings bk WHERE bk.schedule_id = s.id AND bk.status != 'cancelled') AS booking_count,
           COALESCE(s.price_override, r.base_price) AS effective_price
    FROM schedules s
    JOIN movies m ON m.id = s.movie_id
    JOIN rooms r ON r.id = s.room_id
    JOIN branches b ON b.id = r.branch_id
    $where
    ORDER BY s.show_date DESC, s.show_time
    LIMIT 100
")->fetch_all(MYSQLI_ASSOC);
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div style="max-width:600px;">
    <div style="margin-bottom:24px;">
        <a href="/cineflix/admin/schedules.php" style="color:var(--red);text-decoration:none;font-size:14px;">← Back to Schedules</a>
    </div>
    <h2 style="font-family:var(--font-heading);font-size:24px;font-weight:800;color:white;margin-bottom:24px;">
        <?= $action === 'edit' ? 'Edit Schedule' : 'Add New Schedule' ?>
    </h2>

    <?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:32px;">
        <input type="hidden" name="schedule_id" value="<?= $editSchedule['id'] ?? '' ?>">
        <div class="grid-2">
            <div class="form-group" style="grid-column:1/-1;">
                <label class="form-label">Movie *</label>
                <select name="movie_id" class="form-control" required>
                    <option value="">Select Movie</option>
                    <?php foreach ($movies as $mv): ?>
                    <option value="<?= $mv['id'] ?>" <?= ($editSchedule['movie_id'] ?? '') == $mv['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($mv['title']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="grid-column:1/-1;">
                <label class="form-label">Room *</label>
                <select name="room_id" class="form-control" required>
                    <option value="">Select Room</option>
                    <?php foreach ($rooms as $rm): ?>
                    <option value="<?= $rm['id'] ?>" <?= ($editSchedule['room_id'] ?? '') == $rm['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($rm['branch_name']) ?> — <?= htmlspecialchars($rm['name']) ?> (<?= $rm['type'] ?>) — Base ₱<?= number_format($rm['base_price']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Show Date *</label>
                <input type="date" name="show_date" class="form-control"
                       value="<?= $editSchedule['show_date'] ?? date('Y-m-d') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Show Time *</label>
                <input type="time" name="show_time" class="form-control"
                       value="<?= $editSchedule['show_time'] ?? '14:00' ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Price Override (₱)</label>
                <input type="number" name="price_override" class="form-control" min="0" step="0.01"
                       placeholder="Leave blank to use room price"
                       value="<?= $editSchedule['price_override'] ?? '' ?>">
            </div>
            <div class="form-group">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin-top:28px;">
                    <input type="checkbox" name="is_active" value="1"
                           <?= ($editSchedule['is_active'] ?? 1) ? 'checked' : '' ?>
                           style="accent-color:var(--red);width:18px;height:18px;">
                    <span class="form-label" style="margin:0;">Active</span>
                </label>
            </div>
        </div>
        <div style="display:flex;gap:12px;margin-top:8px;">
            <button type="submit" class="btn btn-primary"><?= $action === 'edit' ? 'Update' : 'Add Schedule' ?></button>
            <a href="/cineflix/admin/schedules.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php else: ?>
<!-- Filter + List -->
<div style="display:flex;gap:12px;align-items:center;margin-bottom:24px;flex-wrap:wrap;">
    <form method="GET" style="display:flex;gap:8px;flex:1;flex-wrap:wrap;">
        <select name="branch" class="form-control" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Branches</option>
            <?php foreach ($branches as $br): ?>
            <option value="<?= $br['id'] ?>" <?= $filterBranch == $br['id'] ? 'selected' : '' ?>><?= htmlspecialchars($br['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="movie" class="form-control" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Movies</option>
            <?php foreach ($movies as $mv): ?>
            <option value="<?= $mv['id'] ?>" <?= $filterMovie == $mv['id'] ? 'selected' : '' ?>><?= htmlspecialchars($mv['title']) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="date" class="form-control" style="width:auto;"
               value="<?= $filterDate ?>" onchange="this.form.submit()">
        <?php if ($filterBranch || $filterMovie || $filterDate): ?>
        <a href="/cineflix/admin/schedules.php" class="btn btn-secondary">Clear</a>
        <?php endif; ?>
    </form>
    <a href="?action=add" class="btn btn-primary">+ Add Schedule</a>
</div>

<div class="data-table-wrapper">
    <table class="data-table">
        <thead>
            <tr>
                <th>Movie</th>
                <th>Branch</th>
                <th>Room</th>
                <th>Date</th>
                <th>Time</th>
                <th>Price</th>
                <th>Bookings</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($schedules as $s): ?>
            <tr>
                <td style="font-weight:600;max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($s['movie_title']) ?></td>
                <td style="font-size:13px;color:var(--text-gray);"><?= htmlspecialchars($s['branch_name']) ?></td>
                <td><?= htmlspecialchars($s['room_name']) ?> <span style="color:var(--text-muted);font-size:11px;">(<?= $s['room_type'] ?>)</span></td>
                <td><?= date('M d, Y', strtotime($s['show_date'])) ?></td>
                <td style="color:var(--red);font-weight:600;"><?= date('g:i A', strtotime($s['show_time'])) ?></td>
                <td style="color:var(--gold);">₱<?= number_format($s['effective_price']) ?></td>
                <td><?= $s['booking_count'] ?></td>
                <td><span class="badge badge-<?= $s['is_active'] ? 'success' : 'error' ?>"><?= $s['is_active'] ? 'Active' : 'Off' ?></span></td>
                <td>
                    <div style="display:flex;gap:6px;">
                        <a href="?action=edit&id=<?= $s['id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                        <a href="?action=delete&id=<?= $s['id'] ?>" onclick="return confirm('Deactivate this schedule?')" class="btn btn-outline btn-sm" style="color:var(--red);border-color:var(--red);">Off</a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($schedules)): ?>
            <tr><td colspan="9" style="text-align:center;color:var(--text-muted);padding:40px;">No schedules found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/admin-footer.php'; ?>
