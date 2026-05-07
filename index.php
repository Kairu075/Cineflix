<?php
$pageTitle = 'Home';
require_once __DIR__ . '/includes/header.php';
$db = getDB();

$movies = $db->query("
    SELECT DISTINCT m.*, MIN(r.base_price) AS min_price
    FROM movies m JOIN schedules s ON s.movie_id=m.id JOIN rooms r ON r.id=s.room_id
    WHERE m.is_active=1 AND m.is_classic=0 AND s.show_date>=CURDATE() AND s.is_active=1
    GROUP BY m.id ORDER BY m.release_date DESC LIMIT 8
")->fetch_all(MYSQLI_ASSOC);

$classics = $db->query("
    SELECT DISTINCT m.*, MIN(r.base_price) AS min_price
    FROM movies m JOIN schedules s ON s.movie_id=m.id JOIN rooms r ON r.id=s.room_id
    WHERE m.is_active=1 AND m.is_classic=1 AND s.show_date>=CURDATE() AND s.is_active=1
    GROUP BY m.id ORDER BY m.discount_percent DESC LIMIT 8
")->fetch_all(MYSQLI_ASSOC);

// Coming soon — movies with future release dates not yet scheduled
$comingSoon = $db->query("
    SELECT * FROM movies
    WHERE is_active=1 AND release_date > CURDATE()
    ORDER BY release_date ASC LIMIT 8
")->fetch_all(MYSQLI_ASSOC);

// If no future-release movies, show some without schedules
if (empty($comingSoon)) {
    $comingSoon = $db->query("
        SELECT * FROM movies m
        WHERE m.is_active=1
          AND NOT EXISTS (SELECT 1 FROM schedules s WHERE s.movie_id=m.id AND s.show_date>=CURDATE() AND s.is_active=1)
        ORDER BY m.release_date DESC LIMIT 8
    ")->fetch_all(MYSQLI_ASSOC);
}

$branches  = $db->query("SELECT * FROM branches WHERE is_active=1 ORDER BY city LIMIT 6")->fetch_all(MYSQLI_ASSOC);
$totalMovies   = $db->query("SELECT COUNT(DISTINCT movie_id) FROM schedules s JOIN movies m ON m.id=s.movie_id WHERE s.show_date>=CURDATE() AND m.is_active=1")->fetch_row()[0];
$totalBranches = $db->query("SELECT COUNT(*) FROM branches WHERE is_active=1")->fetch_row()[0];
$totalBookings = $db->query("SELECT COUNT(*) FROM bookings WHERE status!='cancelled'")->fetch_row()[0];
?>

<!-- HERO -->
<section class="hero">
    <div class="hero-bg"></div>
    <video class="hero-video-bg" autoplay muted loop playsinline>
        <source src="/cineflix/assets/videos/hero-reel.mp4" type="video/mp4">
    </video>
    <div class="hero-overlay"></div>
    <div class="hero-content">
        <div class="hero-label"><span class="hero-label-dot"></span>Now Showing in Cinemas</div>
        <h1 class="hero-title">YOUR NEXT<br><span class="hero-title-accent">BIG SCREEN</span><br>MOMENT</h1>
        <p class="hero-subtitle"><strong>The ultimate cinema experience</strong> across <?= $totalBranches ?> branches in Metro Manila.</p>
        <div class="hero-actions">
            <a href="/cineflix/user/branches.php" class="btn btn-primary btn-lg">Book Tickets</a>
            <a href="/cineflix/user/movies.php"   class="btn btn-secondary btn-lg">Now Showing</a>
        </div>
        <div class="hero-stats">
            <div><div class="hero-stat-value"><?= $totalMovies ?>+</div><div class="hero-stat-label">Movies</div></div>
            <div><div class="hero-stat-value"><?= $totalBranches ?></div><div class="hero-stat-label">Branches</div></div>
            <div><div class="hero-stat-value"><?= number_format($totalBookings) ?>+</div><div class="hero-stat-label">Bookings</div></div>
        </div>
    </div>
</section>

<!-- NOW SHOWING -->
<?php if (!empty($movies)): ?>
<section class="section">
    <div class="section-header">
        <h2 class="section-title"><span class="section-title-bar"></span>Now Showing</h2>
        <a href="/cineflix/user/movies.php" class="btn btn-outline btn-sm">View All</a>
    </div>
    <div class="movies-grid">
        <?php foreach ($movies as $movie):
            $dp = $movie['min_price'] * (1 - $movie['discount_percent'] / 100);
        ?>
        <a href="/cineflix/user/movie.php?id=<?= $movie['id'] ?>" class="movie-card">
            <div class="movie-poster">
                <?php if ($movie['poster']): ?>
                    <img src="<?= htmlspecialchars($movie['poster']) ?>" alt="<?= htmlspecialchars($movie['title']) ?>" loading="lazy">
                <?php else: ?>
                    <div class="movie-poster-placeholder"><?= icon('film','',48) ?></div>
                <?php endif; ?>
                <div class="movie-badge"><?= htmlspecialchars($movie['rating']) ?></div>
                <div class="movie-overlay"><button class="movie-overlay-btn">Book Now</button></div>
            </div>
            <div class="movie-info">
                <div class="movie-title"><?= htmlspecialchars($movie['title']) ?></div>
                <div class="movie-meta">
                    <span class="movie-genre-tag"><?= htmlspecialchars($movie['genre']) ?></span>
                    <span style="color:var(--text-muted);"><?= $movie['duration'] ?>min</span>
                </div>
                <div style="margin-top:8px;font-size:13px;">From <span style="color:var(--gold-light);font-weight:700;">P<?= number_format($dp) ?></span></div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- CLASSIC CINEMA -->
<?php if (!empty($classics)): ?>
<section class="section" style="background:var(--bg-card);border-top:1px solid var(--border);border-bottom:1px solid var(--border);">
    <div class="section-header">
        <div>
            <h2 class="section-title"><span class="section-title-bar"></span>Classic Cinema</h2>
            <p style="color:var(--text-gray);font-size:14px;margin-top:6px;">Timeless films back on the big screen at discounted prices.</p>
        </div>
        <a href="/cineflix/user/movies.php?type=classic" class="btn btn-outline btn-sm">View All Classics</a>
    </div>
    <div class="movies-grid">
        <?php foreach ($classics as $movie):
            $original   = $movie['min_price'];
            $discounted = $original * (1 - $movie['discount_percent'] / 100);
        ?>
        <a href="/cineflix/user/movie.php?id=<?= $movie['id'] ?>" class="movie-card">
            <div class="movie-poster">
                <?php if ($movie['poster']): ?>
                    <img src="<?= htmlspecialchars($movie['poster']) ?>" alt="<?= htmlspecialchars($movie['title']) ?>" loading="lazy">
                <?php else: ?>
                    <div class="movie-poster-placeholder"><?= icon('film','',48) ?></div>
                <?php endif; ?>
                <div class="movie-badge" style="background:transparent;border:1px solid var(--gold);color:var(--gold);">CLASSIC</div>
                <?php if ($movie['discount_percent'] > 0): ?><div class="classic-badge"><?= (int)$movie['discount_percent'] ?>% OFF</div><?php endif; ?>
                <div class="movie-overlay"><button class="movie-overlay-btn">Book Now</button></div>
            </div>
            <div class="movie-info">
                <div class="movie-title"><?= htmlspecialchars($movie['title']) ?></div>
                <div class="movie-meta">
                    <span class="movie-genre-tag"><?= htmlspecialchars($movie['genre']) ?></span>
                    <span style="color:var(--text-muted);"><?= date('Y', strtotime($movie['release_date'])) ?></span>
                </div>
                <div style="margin-top:8px;font-size:13px;">
                    <span style="text-decoration:line-through;color:var(--text-muted);font-size:11px;">P<?= number_format($original) ?></span>
                    <span style="color:var(--gold-light);font-weight:700;margin-left:6px;">P<?= number_format($discounted) ?></span>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- COMING SOON 2026 -->
<?php if (!empty($comingSoon)): ?>
<section class="section">
    <div class="section-header">
        <div>
            <h2 class="section-title"><span class="section-title-bar"></span>Coming Soon</h2>
            <p style="color:var(--text-gray);font-size:14px;margin-top:6px;">Highly anticipated films arriving in 2026.</p>
        </div>
    </div>
    <div class="coming-soon-grid">
        <?php foreach ($comingSoon as $movie): ?>
        <div class="coming-soon-card">
            <div class="coming-soon-poster">
                <?php if ($movie['poster']): ?>
                    <img src="<?= htmlspecialchars($movie['poster']) ?>" alt="<?= htmlspecialchars($movie['title']) ?>" loading="lazy">
                <?php else: ?>
                    <div style="width:100%;height:100%;background:linear-gradient(135deg,#1a0808,#0d0d0d);display:flex;align-items:center;justify-content:center;"><?= icon('film','',48) ?></div>
                <?php endif; ?>
                <div class="coming-soon-overlay">
                    <span class="coming-soon-badge">Coming Soon</span>
                    <div class="coming-soon-title"><?= htmlspecialchars($movie['title']) ?></div>
                    <?php if ($movie['release_date'] > date('Y-m-d')): ?>
                    <div class="coming-soon-date"><?= date('F Y', strtotime($movie['release_date'])) ?></div>
                    <?php else: ?>
                    <div class="coming-soon-date">2026</div>
                    <?php endif; ?>
                    <div class="coming-soon-genre"><?= htmlspecialchars($movie['genre']) ?></div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- BRANCHES -->
<section class="section" style="background:var(--bg-card);border-top:1px solid var(--border);border-bottom:1px solid var(--border);">
    <div class="section-header">
        <h2 class="section-title"><span class="section-title-bar"></span>Our Branches</h2>
        <a href="/cineflix/user/branches.php" class="btn btn-outline btn-sm">All Branches</a>
    </div>
    <div class="branches-grid">
        <?php foreach ($branches as $branch):
            $rooms = $db->query("SELECT DISTINCT type FROM rooms WHERE branch_id={$branch['id']} AND is_active=1")->fetch_all(MYSQLI_ASSOC);
            $mc    = $db->query("SELECT COUNT(DISTINCT s.movie_id) FROM schedules s JOIN rooms r ON r.id=s.room_id WHERE r.branch_id={$branch['id']} AND s.show_date>=CURDATE() AND s.is_active=1")->fetch_row()[0];
        ?>
        <a href="/cineflix/user/branch.php?id=<?= $branch['id'] ?>" class="branch-card">
            <div class="branch-image">
                <?php if ($branch['image']): ?>
                    <img src="<?= htmlspecialchars($branch['image']) ?>" alt="<?= htmlspecialchars($branch['name']) ?>">
                <?php else: ?>
                    <div class="branch-image-placeholder"><?= icon('building','',52) ?></div>
                <?php endif; ?>
                <div style="position:absolute;top:10px;right:10px;background:var(--red);color:white;font-size:11px;font-weight:700;padding:4px 10px;border-radius:var(--radius-sm);"><?= $mc ?> Films</div>
            </div>
            <div class="branch-body">
                <div class="branch-name"><?= htmlspecialchars($branch['name']) ?></div>
                <div class="branch-city"><?= icon('location','icon',14) ?> <?= htmlspecialchars($branch['city']) ?></div>
                <div class="branch-tags">
                    <?php foreach ($rooms as $r): ?><span class="branch-tag"><?= htmlspecialchars($r['type']) ?></span><?php endforeach; ?>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- PAYMENT METHODS -->
<div class="payment-strip">
    <div class="payment-strip-label">Accepted Payment Methods</div>
    <div class="payment-strip-icons">
        <div class="payment-strip-item"><img src="/cineflix/assets/icons/pm-cash.svg" alt="Cash"> Cash</div>
        <div class="payment-strip-item"><img src="/cineflix/assets/icons/pm-gcash.svg" alt="GCash"></div>
        <div class="payment-strip-item"><img src="/cineflix/assets/icons/pm-maya.svg" alt="Maya"></div>
        <div class="payment-strip-item"><img src="/cineflix/assets/icons/pm-visa.svg" alt="Visa"></div>
        <div class="payment-strip-item"><img src="/cineflix/assets/icons/pm-mastercard.svg" alt="Mastercard"></div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
