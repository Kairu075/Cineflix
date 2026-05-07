<?php
require_once __DIR__ . '/../includes/functions.php';
$db = getDB();

$movieId  = (int)($_GET['id']     ?? 0);
$branchId = (int)($_GET['branch'] ?? 0);

$stmt = $db->prepare("SELECT * FROM movies WHERE id = ? AND is_active = 1");
$stmt->bind_param('i', $movieId);
$stmt->execute();
$movie = $stmt->get_result()->fetch_assoc();
if (!$movie) { header('Location: /cineflix/user/movies.php'); exit; }

$pageTitle = $movie['title'];
require_once __DIR__ . '/../includes/header.php';

// Dates that have shows for this movie (for calendar highlighting)
$showDates = $db->query("
    SELECT DISTINCT s.show_date FROM schedules s
    JOIN rooms r ON r.id = s.room_id
    WHERE s.movie_id = $movieId AND s.show_date >= CURDATE() AND s.is_active = 1
    " . ($branchId ? "AND r.branch_id = $branchId" : "") . "
    ORDER BY s.show_date
    LIMIT 60
")->fetch_all(MYSQLI_ASSOC);
$availableDates = array_column($showDates, 'show_date');
$defaultDate    = $availableDates[0] ?? date('Y-m-d');

// Reviews
$reviews    = $db->query("SELECT rv.*, u.name AS user_name, u.avatar AS user_avatar FROM reviews rv JOIN users u ON u.id = rv.user_id WHERE rv.movie_id = $movieId ORDER BY rv.created_at DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);
$ratingRow  = $db->query("SELECT AVG(rating), COUNT(*) FROM reviews WHERE movie_id = $movieId")->fetch_row();
$avgScore   = $ratingRow[0];
$reviewCount = $ratingRow[1];

// Can current user review?
$canReview  = false;
$userReview = null;
$currentUser = getCurrentUser();
if ($currentUser) {
    $ur = $db->prepare("SELECT * FROM reviews WHERE user_id=? AND movie_id=?");
    $ur->bind_param('ii', $currentUser['id'], $movieId);
    $ur->execute();
    $userReview = $ur->get_result()->fetch_assoc();
    $wb = $db->prepare("SELECT bk.id FROM bookings bk JOIN schedules s ON s.id=bk.schedule_id WHERE bk.user_id=? AND s.movie_id=? AND bk.status='confirmed' LIMIT 1");
    $wb->bind_param('ii', $currentUser['id'], $movieId);
    $wb->execute();
    $canReview = !empty($wb->get_result()->fetch_assoc());
}

// Handle review submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    requireLogin();
    $rating  = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    if ($rating >= 1 && $rating <= 5) {
        $uid = $currentUser['id'];
        if ($userReview) {
            $rs = $db->prepare("UPDATE reviews SET rating=?, comment=? WHERE user_id=? AND movie_id=?");
            $rs->bind_param('isii', $rating, $comment, $uid, $movieId);
        } else {
            $rs = $db->prepare("INSERT INTO reviews (user_id, movie_id, rating, comment) VALUES (?,?,?,?)");
            $rs->bind_param('iiis', $uid, $movieId, $rating, $comment);
        }
        $rs->execute();
        flashMessage('success', 'Your review has been saved.');
        header("Location: /cineflix/user/movie.php?id=$movieId" . ($branchId ? "&branch=$branchId" : ''));
        exit;
    }
}
?>

<div class="page-content">
    <!-- MOVIE DETAIL HEADER -->
    <div class="movie-detail-grid">
        <!-- Poster -->
        <div class="movie-detail-poster">
            <?php if ($movie['poster']): ?>
                <img src="<?= htmlspecialchars($movie['poster']) ?>" alt="<?= htmlspecialchars($movie['title']) ?>">
            <?php else: ?>
                <div class="movie-detail-poster-placeholder" style="min-height:360px;">
                    <?= icon('film', '', '64') ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Info -->
        <div style="padding-bottom:40px;">
            <div class="breadcrumb">
                <a href="/cineflix/user/movies.php">Movies</a>
                <span class="breadcrumb-sep">›</span>
                <span><?= htmlspecialchars($movie['title']) ?></span>
            </div>

            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;">
                <span class="badge badge-default"><?= htmlspecialchars($movie['rating']) ?></span>
                <span class="badge badge-default"><?= htmlspecialchars($movie['genre']) ?></span>
                <?php if ($movie['is_classic']): ?><span class="badge" style="background:rgba(212,160,23,0.12);color:var(--gold);">Classic</span><?php endif; ?>
                <?php if ($movie['discount_percent'] > 0): ?><span class="badge badge-warning"><?= (int)$movie['discount_percent'] ?>% OFF</span><?php endif; ?>
            </div>

            <h1 style="font-family:var(--font-display);font-size:clamp(40px,5vw,68px);letter-spacing:3px;color:white;line-height:0.95;margin-bottom:16px;">
                <?= htmlspecialchars(strtoupper($movie['title'])) ?>
            </h1>

            <div style="display:flex;gap:20px;flex-wrap:wrap;font-size:13px;color:var(--text-gray);margin-bottom:18px;align-items:center;">
                <span style="display:flex;align-items:center;gap:6px;"><?= icon('clock','',14) ?> <?= $movie['duration'] ?> min</span>
                <span style="display:flex;align-items:center;gap:6px;"><?= icon('film','',14) ?> <?= htmlspecialchars($movie['director']) ?></span>
                <span style="display:flex;align-items:center;gap:6px;"><?= icon('calendar','',14) ?> <?= date('Y', strtotime($movie['release_date'])) ?></span>
                <?php if ($avgScore): ?>
                <span style="display:flex;align-items:center;gap:6px;color:var(--gold);">
                    <?= icon('star','',14) ?> <?= number_format($avgScore, 1) ?>/5
                    <span style="color:var(--text-muted);">(<?= $reviewCount ?> review<?= $reviewCount != 1 ? 's' : '' ?>)</span>
                </span>
                <?php endif; ?>
            </div>

            <p style="color:var(--text-gray);line-height:1.7;max-width:640px;font-size:15px;margin-bottom:18px;">
                <?= htmlspecialchars($movie['description']) ?>
            </p>

            <?php if ($movie['cast_list']): ?>
            <div style="font-size:13px;color:var(--text-muted);margin-bottom:24px;">
                <strong style="color:var(--text-gray);">Cast:</strong> <?= htmlspecialchars($movie['cast_list']) ?>
            </div>
            <?php endif; ?>

            <a href="#showtimes" class="btn btn-primary">Book Tickets</a>
        </div>
    </div>

    <!-- TRAILER — increased gap, centred -->
    <?php if ($movie['trailer_url']): ?>
    <div class="trailer-section" id="trailer">
        <div class="trailer-section-inner">
            <h2 class="section-title" style="margin-bottom:24px;"><span class="section-title-bar"></span>Official Trailer</h2>
            <div class="trailer-wrapper">
                <iframe src="<?= htmlspecialchars($movie['trailer_url']) ?>?rel=0&modestbranding=1"
                        title="<?= htmlspecialchars($movie['title']) ?> Trailer"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowfullscreen loading="lazy"></iframe>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- SHOWTIMES — calendar + AJAX -->
    <section class="section" id="showtimes">
        <div style="max-width:1000px;">
            <div class="section-header">
                <h2 class="section-title"><span class="section-title-bar"></span>Choose Showtime</h2>
            </div>

            <div class="grid-2" style="gap:24px;align-items:start;">
                <!-- Calendar -->
                <div>
                    <div class="showtime-calendar-wrap" id="calendarWrap"></div>
                    <?php if (empty($availableDates)): ?>
                    <div class="alert alert-info"><?= icon('info','',16) ?> No upcoming shows scheduled.</div>
                    <?php endif; ?>
                </div>

                <!-- Showtimes panel -->
                <div class="showtimes-panel" id="showtimesPanel">
                    <div class="showtimes-loading"><div class="loader-ring"></div></div>
                </div>
            </div>
        </div>
    </section>

    <!-- REVIEWS -->
    <section class="section" style="border-top:1px solid var(--border);">
        <div style="max-width:800px;">
            <div class="section-header">
                <div>
                    <h2 class="section-title"><span class="section-title-bar"></span>Audience Reviews</h2>
                    <?php if ($avgScore): ?>
                    <div style="display:flex;align-items:center;gap:8px;margin-top:8px;">
                        <div style="display:flex;gap:2px;">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="<?= $i <= round($avgScore) ? 'var(--gold)' : 'none' ?>" stroke="var(--gold)" stroke-width="1.5">
                                <polygon points="12,2 15.09,8.26 22,9.27 17,14.14 18.18,21.02 12,17.77 5.82,21.02 7,14.14 2,9.27 8.91,8.26"/>
                            </svg>
                            <?php endfor; ?>
                        </div>
                        <span style="font-size:20px;font-weight:700;color:var(--gold);"><?= number_format($avgScore, 1) ?></span>
                        <span style="color:var(--text-muted);font-size:13px;"><?= $reviewCount ?> review<?= $reviewCount != 1 ? 's' : '' ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Write review -->
            <?php if ($currentUser && $canReview): ?>
            <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:24px;margin-bottom:24px;">
                <h3 style="font-family:var(--font-heading);font-size:16px;font-weight:700;color:white;margin-bottom:16px;">
                    <?= $userReview ? 'Edit Your Review' : 'Write a Review' ?>
                </h3>
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label">Your Rating</label>
                        <div class="star-rating-input" id="starRatingWidget">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                            <svg class="star-input" width="28" height="28" viewBox="0 0 24 24"
                                 fill="<?= ($userReview && $userReview['rating'] >= $i) ? 'var(--gold)' : 'none' ?>"
                                 stroke="var(--gold)" stroke-width="1.5">
                                <polygon points="12,2 15.09,8.26 22,9.27 17,14.14 18.18,21.02 12,17.77 5.82,21.02 7,14.14 2,9.27 8.91,8.26"/>
                            </svg>
                            <?php endfor; ?>
                            <input type="hidden" name="rating" id="ratingInput" value="<?= $userReview['rating'] ?? 0 ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Comment (optional)</label>
                        <textarea name="comment" class="form-control" rows="3" placeholder="Share your thoughts..."><?= htmlspecialchars($userReview['comment'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" name="submit_review" class="btn btn-primary">
                        <?= $userReview ? 'Update Review' : 'Submit Review' ?>
                    </button>
                </form>
            </div>
            <?php elseif ($currentUser && !$canReview && !$userReview): ?>
            <div class="alert alert-info" style="margin-bottom:24px;">
                <?= icon('info','',16) ?> Book and watch this film to leave a review.
            </div>
            <?php elseif (!$currentUser): ?>
            <div class="alert alert-info" style="margin-bottom:24px;">
                <?= icon('info','',16) ?> <a href="/cineflix/user/login.php" style="color:var(--info);font-weight:600;">Sign in</a> and watch this film to leave a review.
            </div>
            <?php endif; ?>

            <!-- Reviews list -->
            <?php if (empty($reviews)): ?>
            <div class="empty-state" style="padding:40px 0;">
                <div class="empty-state-icon"><?= icon('star-outline','',48) ?></div>
                <h3>No reviews yet</h3>
                <p>Be the first to review after watching.</p>
            </div>
            <?php else: ?>
            <div style="display:flex;flex-direction:column;gap:12px;">
                <?php foreach ($reviews as $r): ?>
                <div class="review-card">
                    <div class="review-header">
                        <div class="reviewer-info">
                            <div class="reviewer-avatar">
                                <?php if ($r['user_avatar']): ?>
                                    <img src="<?= htmlspecialchars($r['user_avatar']) ?>" alt="">
                                <?php else: ?>
                                    <?= strtoupper(substr($r['user_name'], 0, 1)) ?>
                                <?php endif; ?>
                            </div>
                            <div>
                                <div class="reviewer-name"><?= htmlspecialchars($r['user_name']) ?></div>
                                <div class="review-date"><?= date('M d, Y', strtotime($r['created_at'])) ?></div>
                            </div>
                        </div>
                        <div style="display:flex;gap:2px;">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="<?= $i <= $r['rating'] ? 'var(--gold)' : 'none' ?>" stroke="var(--gold)" stroke-width="1.5">
                                <polygon points="12,2 15.09,8.26 22,9.27 17,14.14 18.18,21.02 12,17.77 5.82,21.02 7,14.14 2,9.27 8.91,8.26"/>
                            </svg>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <?php if ($r['comment']): ?>
                    <p class="review-text">"<?= htmlspecialchars($r['comment']) ?>"</p>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<script>
// Init calendar + AJAX showtimes
document.addEventListener('DOMContentLoaded', function() {
    const movieId  = <?= $movieId ?>;
    const branchId = <?= $branchId ?>;
    const dates    = <?= json_encode($availableDates) ?>;
    const defaultDate = <?= json_encode($defaultDate) ?>;

    if (dates.length > 0) {
        const cal = new MiniCalendar('calendarWrap', dates, function(date) {
            loadShowtimes(movieId, branchId, date);
        });
        cal.selected = defaultDate;
        cal.render();
        loadShowtimes(movieId, branchId, defaultDate);
    }

    // Star rating widget
    const widget = document.getElementById('starRatingWidget');
    if (widget) {
        const stars  = widget.querySelectorAll('.star-input');
        const input  = document.getElementById('ratingInput');
        let current  = parseInt(input.value) || 0;
        function setStars(n) { stars.forEach((s,i) => s.setAttribute('fill', i < n ? 'var(--gold)' : 'none')); }
        setStars(current);
        stars.forEach((star, i) => {
            star.addEventListener('mouseenter', () => setStars(i+1));
            star.addEventListener('click', () => { current = i+1; input.value = current; setStars(current); });
        });
        widget.addEventListener('mouseleave', () => setStars(current));
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
