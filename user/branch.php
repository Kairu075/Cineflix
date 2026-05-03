<?php
require_once __DIR__ . '/../includes/functions.php';
$db = getDB();

$branchId = (int)($_GET['id'] ?? 0);
if (!$branchId) { header('Location: /cineflix/user/branches.php'); exit; }

$stmt = $db->prepare("SELECT * FROM branches WHERE id=? AND is_active=1");
$stmt->bind_param('i', $branchId);
$stmt->execute();
$branch = $stmt->get_result()->fetch_assoc();
if (!$branch) { header('Location: /cineflix/user/branches.php'); exit; }

$pageTitle = $branch['name'];
require_once __DIR__ . '/../includes/header.php';

$selectedDate = $_GET['date'] ?? date('Y-m-d');

$movies = $db->query("
    SELECT DISTINCT m.*, MIN(COALESCE(s.price_override, r.base_price)) AS min_price
    FROM movies m
    JOIN schedules s ON s.movie_id = m.id
    JOIN rooms r ON r.id = s.room_id
    WHERE r.branch_id = $branchId AND s.show_date = '$selectedDate'
      AND s.is_active = 1 AND m.is_active = 1
    GROUP BY m.id
    ORDER BY m.title
")->fetch_all(MYSQLI_ASSOC);

$rooms = $db->query("SELECT * FROM rooms WHERE branch_id=$branchId AND is_active=1 ORDER BY type, name")->fetch_all(MYSQLI_ASSOC);

$typeClass  = ['Regular'=>'tag-regular','3D'=>'tag-3d','VIP'=>'tag-vip','IMAX'=>'tag-imax','4DX'=>'tag-4dx'];

$dates = [];
for ($i = 0; $i < 7; $i++) $dates[] = date('Y-m-d', strtotime("+$i days"));
?>

<div class="page-content">
    <div class="page-hero">
        <div class="breadcrumb">
            <a href="/cineflix/user/branches.php">Branches</a>
            <span class="breadcrumb-sep">›</span>
            <span><?= htmlspecialchars($branch['name']) ?></span>
        </div>
        <div class="page-title"><?= htmlspecialchars(strtoupper($branch['name'])) ?></div>
        <p class="page-subtitle" style="display:flex;align-items:center;gap:6px;">
            <?= icon('location', '', '15') ?> <?= htmlspecialchars($branch['address'] ?? $branch['city']) ?>
        </p>
    </div>

    <section class="section">
        <!-- Room chips -->
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:36px;">
            <?php foreach ($rooms as $room): ?>
            <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:10px 16px;display:flex;align-items:center;gap:10px;">
                <?= icon('seat', '', '16') ?>
                <div>
                    <div style="font-weight:600;font-size:13px;color:white;"><?= htmlspecialchars($room['name']) ?></div>
                    <div style="font-size:11px;color:var(--text-muted);"><?= $room['type'] ?> &mdash; From P<?= number_format($room['base_price']) ?> &mdash; <?= $room['total_rows'] * $room['seats_per_row'] ?> seats</div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Date selector -->
        <div class="section-header">
            <h2 class="section-title"><span class="section-title-bar"></span>Now Showing</h2>
            <div style="display:flex;gap:6px;overflow-x:auto;">
                <?php foreach ($dates as $d):
                    $isSel = $d === $selectedDate;
                    $lbl   = $d === date('Y-m-d') ? 'Today' : date('D, M j', strtotime($d));
                ?>
                <a href="?id=<?= $branchId ?>&date=<?= $d ?>"
                   style="flex-shrink:0;padding:8px 14px;border-radius:var(--radius);border:1px solid <?= $isSel?'var(--red)':'var(--border)' ?>;background:<?= $isSel?'rgba(229,9,20,0.1)':'var(--bg-card)' ?>;color:<?= $isSel?'var(--red)':'var(--text-gray)' ?>;font-size:12px;font-weight:600;white-space:nowrap;transition:all 0.2s;">
                   <?= $lbl ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (empty($movies)): ?>
        <div class="empty-state">
            <div class="empty-state-icon"><?= icon('film', '', '48') ?></div>
            <h3>No movies scheduled</h3>
            <p>No screenings on this date at this branch. Try a different date.</p>
        </div>
        <?php else: ?>
        <div class="movies-grid" style="grid-template-columns:repeat(auto-fill,minmax(200px,1fr));">
            <?php foreach ($movies as $m):
                $discounted = $m['min_price'] * (1 - $m['discount_percent'] / 100);
            ?>
            <a href="/cineflix/user/movie.php?id=<?= $m['id'] ?>&branch=<?= $branchId ?>&date=<?= $selectedDate ?>" class="movie-card">
                <div class="movie-poster">
                    <?php if ($m['poster']): ?>
                        <img src="<?= htmlspecialchars($m['poster']) ?>" alt="<?= htmlspecialchars($m['title']) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="movie-poster-placeholder"><?= icon('film', '', '48') ?></div>
                    <?php endif; ?>
                    <?php if ($m['is_classic']): ?>
                        <div class="movie-badge" style="background:transparent;border:1px solid var(--gold);color:var(--gold);">CLASSIC</div>
                    <?php else: ?>
                        <div class="movie-badge"><?= htmlspecialchars($m['rating']) ?></div>
                    <?php endif; ?>
                    <?php if ($m['discount_percent'] > 0): ?>
                        <div class="classic-badge"><?= (int)$m['discount_percent'] ?>% OFF</div>
                    <?php endif; ?>
                    <div class="movie-overlay"><button class="movie-overlay-btn">View Showtimes</button></div>
                </div>
                <div class="movie-info">
                    <div class="movie-title"><?= htmlspecialchars($m['title']) ?></div>
                    <div class="movie-meta">
                        <span class="movie-genre-tag"><?= htmlspecialchars($m['genre']) ?></span>
                        <span style="color:var(--text-muted);"><?= $m['duration'] ?>min</span>
                    </div>
                    <div style="margin-top:8px;font-size:13px;">
                        From <span style="color:var(--gold-light);font-weight:700;">P<?= number_format($discounted) ?></span>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
