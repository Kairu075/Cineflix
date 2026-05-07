<?php
$pageTitle = 'Manage Movies';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$db = getDB();

$action = $_GET['action'] ?? 'list';
$editId = (int)($_GET['id'] ?? 0);
$error  = '';

$genreOptions = ['Action','Animation','Biography','Comedy','Crime','Documentary','Drama','Fantasy','Horror','Musical','Mystery','Romance','Sci-Fi','Thriller','Western'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $genre       = trim($_POST['genre'] ?? '');
    $duration    = (int)($_POST['duration'] ?? 0);
    $rating      = $_POST['rating'] ?? 'PG-13';
    $director    = trim($_POST['director'] ?? '');
    $cast_list   = trim($_POST['cast_list'] ?? '');
    $release_date = $_POST['release_date'] ?? date('Y-m-d');
    $trailer_url = trim($_POST['trailer_url'] ?? '');
    $discount    = (float)($_POST['discount_percent'] ?? 0);
    $is_active   = isset($_POST['is_active'])  ? 1 : 0;
    $is_classic  = isset($_POST['is_classic']) ? 1 : 0;
    $posterPath  = $_POST['existing_poster'] ?? null;

    // Handle poster upload
    if (!empty($_FILES['poster']['name'])) {
        $allowed = ['image/jpeg','image/png','image/webp'];
        $ftype   = $_FILES['poster']['type'];
        $fsize   = $_FILES['poster']['size'];
        if (!in_array($ftype, $allowed)) {
            $error = 'Poster must be JPG, PNG, or WebP.';
        } elseif ($fsize > 5 * 1024 * 1024) {
            $error = 'Poster must be under 5MB.';
        } else {
            $ext   = strtolower(pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION));
            $fname = 'poster_' . time() . '_' . rand(1000,9999) . '.' . $ext;
            $dest  = __DIR__ . '/../assets/uploads/posters/' . $fname;
            @mkdir(dirname($dest), 0755, true);
            if (move_uploaded_file($_FILES['poster']['tmp_name'], $dest)) {
                $posterPath = '/cineflix/assets/uploads/posters/' . $fname;
            } else {
                $error = 'Failed to upload poster.';
            }
        }
    }

    if (empty($title) || $duration <= 0) $error = 'Title and duration are required.';

    if (!$error) {
        if (isset($_POST['movie_id']) && $_POST['movie_id']) {
            $mid  = (int)$_POST['movie_id'];
            $stmt = $db->prepare("UPDATE movies SET title=?,description=?,genre=?,duration=?,rating=?,director=?,cast_list=?,release_date=?,trailer_url=?,discount_percent=?,is_active=?,is_classic=?,poster=? WHERE id=?");
            $stmt->bind_param('sssisssssdiisi', $title,$description,$genre,$duration,$rating,$director,$cast_list,$release_date,$trailer_url,$discount,$is_active,$is_classic,$posterPath,$mid);
        } else {
            $stmt = $db->prepare("INSERT INTO movies (title,description,genre,duration,rating,director,cast_list,release_date,trailer_url,discount_percent,is_active,is_classic,poster) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param('sssisssssdiis', $title,$description,$genre,$duration,$rating,$director,$cast_list,$release_date,$trailer_url,$discount,$is_active,$is_classic,$posterPath);
        }
        if ($stmt->execute()) {
            flashMessage('success', "Movie \"$title\" saved.");
        } else {
            flashMessage('error', 'Save failed: ' . $db->error);
        }
        header('Location: /cineflix/admin/movies.php');
        exit;
    }
}

if ($action === 'delete' && $editId) {
    $s = $db->prepare("UPDATE movies SET is_active=0 WHERE id=?");
    $s->bind_param('i', $editId); $s->execute();
    flashMessage('success', 'Movie deactivated.');
    header('Location: /cineflix/admin/movies.php'); exit;
}

$editMovie = null;
if ($action === 'edit' && $editId) {
    $s = $db->prepare("SELECT * FROM movies WHERE id=?");
    $s->bind_param('i', $editId); $s->execute();
    $editMovie = $s->get_result()->fetch_assoc();
}

$movies = $db->query("
    SELECT m.*, COUNT(DISTINCT s.id) AS schedule_count
    FROM movies m LEFT JOIN schedules s ON s.movie_id=m.id AND s.is_active=1
    GROUP BY m.id ORDER BY m.is_active DESC, m.is_classic ASC, m.title
")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/admin-header.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div style="max-width:740px;">
    <a href="/cineflix/admin/movies.php" style="color:var(--red);font-size:14px;display:inline-flex;align-items:center;gap:6px;margin-bottom:20px;"><?= icon('arrow-left','',14) ?> Back</a>
    <h2 style="font-family:var(--font-heading);font-size:22px;font-weight:800;color:white;margin-bottom:22px;"><?= $action==='edit'?'Edit Movie':'Add New Movie' ?></h2>
    <?php if ($error): ?><div class="alert alert-error"><?= icon('warning','',16) ?> <?= htmlspecialchars($error) ?></div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data" style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:28px;">
        <input type="hidden" name="movie_id" value="<?= $editMovie['id'] ?? '' ?>">
        <input type="hidden" name="existing_poster" value="<?= htmlspecialchars($editMovie['poster'] ?? '') ?>">

        <!-- Poster upload -->
        <div class="form-group">
            <label class="form-label">Movie Poster</label>
            <div style="display:flex;gap:16px;align-items:flex-start;">
                <?php if (!empty($editMovie['poster'])): ?>
                <div style="width:80px;border-radius:var(--radius);overflow:hidden;border:1px solid var(--border);flex-shrink:0;">
                    <img src="<?= htmlspecialchars($editMovie['poster']) ?>" alt="Current poster" style="width:100%;aspect-ratio:2/3;object-fit:cover;">
                </div>
                <?php else: ?>
                <div style="width:80px;aspect-ratio:2/3;background:var(--bg-hover);border:1px solid var(--border);border-radius:var(--radius);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <?= icon('film','',24) ?>
                </div>
                <?php endif; ?>
                <div style="flex:1;">
                    <input type="file" name="poster" accept="image/jpeg,image/png,image/webp" class="form-control" style="padding:8px;">
                    <div style="font-size:11px;color:var(--text-muted);margin-top:6px;">JPG, PNG, or WebP &bull; Max 5MB &bull; Recommended: 400×600px (2:3 ratio)</div>
                </div>
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group" style="grid-column:1/-1;">
                <label class="form-label">Title *</label>
                <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($editMovie['title'] ?? '') ?>" required>
            </div>
            <div class="form-group" style="grid-column:1/-1;">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($editMovie['description'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Genre</label>
                <select name="genre" class="form-control">
                    <?php foreach ($genreOptions as $g): ?>
                    <option value="<?= $g ?>" <?= ($editMovie['genre'] ?? '') === $g ? 'selected' : '' ?>><?= $g ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Duration (minutes) *</label>
                <input type="number" name="duration" class="form-control" min="1" value="<?= $editMovie['duration'] ?? '' ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Age Rating</label>
                <select name="rating" class="form-control">
                    <?php foreach (['G','PG','PG-13','R','NC-17'] as $r): ?>
                    <option value="<?= $r ?>" <?= ($editMovie['rating'] ?? 'PG-13')===$r?'selected':'' ?>><?= $r ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Release Date</label>
                <input type="date" name="release_date" class="form-control" value="<?= $editMovie['release_date'] ?? date('Y-m-d') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Director</label>
                <input type="text" name="director" class="form-control" value="<?= htmlspecialchars($editMovie['director'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Discount %</label>
                <input type="number" name="discount_percent" class="form-control" min="0" max="100" step="0.5" value="<?= $editMovie['discount_percent'] ?? 0 ?>">
            </div>
            <div class="form-group" style="grid-column:1/-1;">
                <label class="form-label">Cast (comma-separated)</label>
                <input type="text" name="cast_list" class="form-control" value="<?= htmlspecialchars($editMovie['cast_list'] ?? '') ?>">
            </div>
            <div class="form-group" style="grid-column:1/-1;">
                <label class="form-label">YouTube Trailer Embed URL</label>
                <input type="text" name="trailer_url" class="form-control"
                       placeholder="https://www.youtube.com/embed/VIDEO_ID"
                       value="<?= htmlspecialchars($editMovie['trailer_url'] ?? '') ?>">
                <div style="font-size:11px;color:var(--text-muted);margin-top:4px;">Use embed format: https://www.youtube.com/embed/VIDEOID</div>
            </div>
            <div class="form-group" style="display:flex;gap:24px;flex-wrap:wrap;">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="is_active" value="1" <?= ($editMovie['is_active'] ?? 1)?'checked':'' ?> style="accent-color:var(--red);width:16px;height:16px;">
                    <span style="font-size:13px;color:var(--text-light);">Active</span>
                </label>
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="is_classic" value="1" <?= ($editMovie['is_classic'] ?? 0)?'checked':'' ?> style="accent-color:var(--gold);width:16px;height:16px;">
                    <span style="font-size:13px;color:var(--text-light);">Classic Film (discounted section)</span>
                </label>
            </div>
        </div>
        <div style="display:flex;gap:10px;margin-top:8px;">
            <button type="submit" class="btn btn-primary"><?= $action==='edit'?'Update Movie':'Add Movie' ?></button>
            <a href="/cineflix/admin/movies.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php else: ?>
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;gap:12px;flex-wrap:wrap;">
    <input type="text" id="movieSearch" class="form-control" placeholder="Search movies..." style="max-width:280px;" oninput="filterTable('movieSearch','moviesTable')">
    <a href="?action=add" class="btn btn-primary"><?= icon('plus','',14) ?> Add Movie</a>
</div>
<div class="data-table-wrapper">
    <table class="data-table" id="moviesTable">
        <thead><tr><th>Poster</th><th>Title</th><th>Genre</th><th>Duration</th><th>Rating</th><th>Discount</th><th>Classic</th><th>Schedules</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
            <?php foreach ($movies as $m): ?>
            <tr>
                <td>
                    <?php if ($m['poster']): ?>
                    <img src="<?= htmlspecialchars($m['poster']) ?>" alt="" style="width:36px;height:54px;object-fit:cover;border-radius:4px;border:1px solid var(--border);">
                    <?php else: ?>
                    <div style="width:36px;height:54px;background:var(--bg-hover);border-radius:4px;display:flex;align-items:center;justify-content:center;"><?= icon('film','',16) ?></div>
                    <?php endif; ?>
                </td>
                <td style="font-weight:600;color:white;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($m['title']) ?></td>
                <td style="color:var(--text-gray);font-size:13px;"><?= htmlspecialchars($m['genre']) ?></td>
                <td><?= $m['duration'] ?>min</td>
                <td><span class="badge badge-default"><?= $m['rating'] ?></span></td>
                <td><?= $m['discount_percent']>0?'<span style="color:var(--gold);font-weight:700;">'.(int)$m['discount_percent'].'%</span>':'—' ?></td>
                <td><?= $m['is_classic']?'<span class="badge badge-warning">Yes</span>':'—' ?></td>
                <td><?= $m['schedule_count'] ?></td>
                <td><span class="badge badge-<?= $m['is_active']?'success':'error' ?>"><?= $m['is_active']?'Active':'Off' ?></span></td>
                <td>
                    <div style="display:flex;gap:6px;">
                        <a href="?action=edit&id=<?= $m['id'] ?>" class="btn btn-secondary btn-sm"><?= icon('edit','',13) ?> Edit</a>
                        <a href="?action=delete&id=<?= $m['id'] ?>" onclick="return confirm('Deactivate this movie?')" class="btn btn-outline-red btn-sm"><?= icon('trash','',13) ?></a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/admin-footer.php'; ?>
