<?php
$pageTitle = 'Movies';
require_once __DIR__ . '/../includes/header.php';
$db = getDB();

$search = trim($_GET['q'] ?? '');
$genre  = $_GET['genre'] ?? '';
$type   = $_GET['type'] ?? 'all';

$where = "WHERE m.is_active = 1 AND s.show_date >= CURDATE() AND s.is_active = 1";
if ($search) $where .= " AND m.title LIKE '%" . $db->real_escape_string($search) . "%'";
if ($genre)  $where .= " AND m.genre = '" . $db->real_escape_string($genre) . "'";
if ($type === 'classic') $where .= " AND m.is_classic = 1";
elseif ($type === 'current') $where .= " AND m.is_classic = 0";

$movies = $db->query("
    SELECT DISTINCT m.*, MIN(r.base_price) AS min_price
    FROM movies m
    JOIN schedules s ON s.movie_id = m.id
    JOIN rooms r ON r.id = s.room_id
    $where
    GROUP BY m.id
    ORDER BY m.is_classic ASC, m.release_date DESC
")->fetch_all(MYSQLI_ASSOC);

$genres = $db->query("SELECT DISTINCT genre FROM movies WHERE is_active=1 ORDER BY genre")->fetch_all(MYSQLI_ASSOC);
?>

<div class="page-content">
    <div class="page-hero">
        <div class="page-title">MOVIES</div>
        <p class="page-subtitle">All films currently scheduled across our branches</p>
    </div>

    <section class="section">
        <!-- Filters -->
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:28px;">
            <div style="position:relative;flex:1;min-width:220px;">
                <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-muted);line-height:0;">
                    <?= icon('search', '', '16') ?>
                </span>
                <input type="text" name="q" class="form-control" placeholder="Search movies..."
                       value="<?= htmlspecialchars($search) ?>" style="padding-left:38px;">
            </div>
            <select name="genre" class="form-control" style="width:auto;" onchange="this.form.submit()">
                <option value="">All Genres</option>
                <?php foreach ($genres as $g): ?>
                <option value="<?= htmlspecialchars($g['genre']) ?>" <?= $genre === $g['genre'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($g['genre']) ?>
                </option>
                <?php endforeach; ?>
            </select>
            <div style="display:flex;background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;">
                <?php foreach (['all'=>'All','current'=>'Now Showing','classic'=>'Classics'] as $k=>$l): ?>
                <a href="?type=<?= $k ?>&q=<?= urlencode($search) ?>&genre=<?= urlencode($genre) ?>"
                   style="padding:10px 16px;font-size:13px;font-weight:600;white-space:nowrap;color:<?= $type===$k?'white':'var(--text-gray)' ?>;background:<?= $type===$k?'var(--red)':'transparent' ?>;border:none;cursor:pointer;text-decoration:none;transition:all 0.2s;">
                   <?= $l ?>
                </a>
                <?php endforeach; ?>
            </div>
            <button type="submit" class="btn btn-primary">Search</button>
            <?php if ($search || $genre): ?>
            <a href="/cineflix/user/movies.php?type=<?= $type ?>" class="btn btn-outline">Clear</a>
            <?php endif; ?>
        </form>

        <div style="color:var(--text-muted);font-size:13px;margin-bottom:20px;"><?= count($movies) ?> film<?= count($movies) !== 1 ? 's' : '' ?> found</div>

        <?php if (empty($movies)): ?>
        <div class="empty-state">
            <div class="empty-state-icon"><?= icon('film', '', '56') ?></div>
            <h3>No movies found</h3>
            <p>Try adjusting your search or check back soon.</p>
            <a href="/cineflix/user/movies.php" class="btn btn-primary">View All Movies</a>
        </div>
        <?php else: ?>
        <div class="movies-grid" style="grid-template-columns:repeat(auto-fill,minmax(190px,1fr));">
            <?php foreach ($movies as $m):
                $discounted = $m['min_price'] * (1 - $m['discount_percent'] / 100);
            ?>
            <a href="/cineflix/user/movie.php?id=<?= $m['id'] ?>" class="movie-card">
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
                    <div class="movie-overlay"><button class="movie-overlay-btn">Book Now</button></div>
                </div>
                <div class="movie-info">
                    <div class="movie-title"><?= htmlspecialchars($m['title']) ?></div>
                    <div class="movie-meta">
                        <span class="movie-genre-tag"><?= htmlspecialchars($m['genre']) ?></span>
                        <span style="color:var(--text-muted);"><?= $m['duration'] ?>min</span>
                    </div>
                    <div style="margin-top:8px;font-size:13px;">
                        <?php if ($m['discount_percent'] > 0): ?>
                            <span style="text-decoration:line-through;color:var(--text-muted);font-size:11px;">P<?= number_format($m['min_price']) ?></span>
                        <?php endif; ?>
                        <span style="color:var(--gold-light);font-weight:700;margin-left:<?= $m['discount_percent']>0?'6':'0' ?>px;">P<?= number_format($discounted) ?></span>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
