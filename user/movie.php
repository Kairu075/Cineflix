<?php
require_once __DIR__ . '/../includes/functions.php';
$db = getDB();

$movieId    = (int)($_GET['id'] ?? 0);
$branchId   = (int)($_GET['branch'] ?? 0);
$selectedDate = $_GET['date'] ?? date('Y-m-d');

$stmt = $db->prepare("SELECT * FROM movies WHERE id = ? AND is_active = 1");
$stmt->bind_param('i', $movieId);
$stmt->execute();
$movie = $stmt->get_result()->fetch_assoc();

if (!$movie) { header('Location: /cineflix/user/movies.php'); exit; }

$pageTitle = $movie['title'];
require_once __DIR__ . '/../includes/header.php';

$branchFilter = $branchId ? "AND r.branch_id = $branchId" : "";
$schedules = $db->query("
    SELECT s.*, r.name AS room_name, r.type AS room_type, r.base_price,
           b.name AS branch_name, b.id AS branch_id, b.city,
           COALESCE(s.price_override, r.base_price) AS effective_price,
           (SELECT COUNT(*) FROM booking_seats bs JOIN bookings bk ON bk.id=bs.booking_id WHERE bk.schedule_id=s.id AND bk.status NOT IN ('cancelled')) AS booked_count,
           (r.total_rows * r.seats_per_row) AS total_seats
    FROM schedules s
    JOIN rooms r ON r.id = s.room_id
    JOIN branches b ON b.id = r.branch_id
    WHERE s.movie_id=$movieId AND s.show_date='$selectedDate' AND s.is_active=1 $branchFilter
    ORDER BY b.id, s.show_time
")->fetch_all(MYSQLI_ASSOC);

$byBranch = [];
foreach ($schedules as $s) $byBranch[$s['branch_id']][] = $s;

// Reviews
$reviews = $db->query("
    SELECT rv.*, u.name AS user_name FROM reviews rv
    JOIN users u ON u.id = rv.user_id
    WHERE rv.movie_id = $movieId ORDER BY rv.created_at DESC LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

$avgRating = $db->query("SELECT AVG(rating), COUNT(*) FROM reviews WHERE movie_id=$movieId")->fetch_row();
$avgScore  = $avgRating[0];
$reviewCount = $avgRating[1];

// Check if logged-in user has watched and not yet reviewed
$canReview = false;
$userReview = null;
$currentUser = getCurrentUser();
if ($currentUser) {
    $ur = $db->prepare("SELECT * FROM reviews WHERE user_id=? AND movie_id=?");
    $ur->bind_param('ii', $currentUser['id'], $movieId);
    $ur->execute();
    $userReview = $ur->get_result()->fetch_assoc();

    // Has the user watched this movie (has a confirmed booking)?
    $wb = $db->prepare("
        SELECT bk.id FROM bookings bk
        JOIN schedules s ON s.id = bk.schedule_id
        WHERE bk.user_id=? AND s.movie_id=? AND bk.status='confirmed'
        LIMIT 1
    ");
    $wb->bind_param('ii', $currentUser['id'], $movieId);
    $wb->execute();
    $watched = $wb->get_result()->fetch_assoc();
    $canReview = !empty($watched);
}

// Handle review submission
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
        header("Location: /cineflix/user/movie.php?id=$movieId");
        exit;
    }
}

$dates = [];
for ($i = 0; $i < 7; $i++) $dates[] = date('Y-m-d', strtotime("+$i days"));

$typeClass = ['Regular'=>'tag-regular','3D'=>'tag-3d','VIP'=>'tag-vip','IMAX'=>'tag-imax','4DX'=>'tag-4dx'];
$discountedBase = $movie['discount_percent'] > 0;
?>

<div class="page-content">
    <!-- MOVIE DETAIL HEADER -->
    <div class="movie-detail-grid">
        <!-- Poster -->
        <div class="movie-detail-poster">
            <?php if ($movie['poster']): ?>
                <img src="<?= htmlspecialchars($movie['poster']) ?>" alt="<?= htmlspecialchars($movie['title']) ?>">
            <?php else: ?>
                <div class="movie-detail-poster-placeholder" style="height:100%;min-height:360px;">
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
                <?php if ($movie['is_classic']): ?>
                    <span class="badge" style="background:rgba(212,160,23,0.12);color:var(--gold);">Classic</span>
                <?php endif; ?>
                <?php if ($movie['discount_percent'] > 0): ?>
                    <span class="badge badge-warning"><?= (int)$movie['discount_percent'] ?>% OFF</span>
                <?php endif; ?>
            </div>

            <h1 style="font-family:var(--font-display);font-size:clamp(40px,5vw,68px);letter-spacing:3px;color:white;line-height:0.95;margin-bottom:16px;">
                <?= htmlspecialchars(strtoupper($movie['title'])) ?>
            </h1>

            <div style="display:flex;gap:20px;flex-wrap:wrap;font-size:13px;color:var(--text-gray);margin-bottom:18px;align-items:center;">
                <span style="display:flex;align-items:center;gap:6px;"><?= icon('clock', '', '14') ?> <?= $movie['duration'] ?> min</span>
                <span style="display:flex;align-items:center;gap:6px;"><?= icon('film', '', '14') ?> <?= htmlspecialchars($movie['director']) ?></span>
                <span style="display:flex;align-items:center;gap:6px;"><?= icon('calendar', '', '14') ?> <?= date('Y', strtotime($movie['release_date'])) ?></span>
                <?php if ($avgScore): ?>
                <span style="display:flex;align-items:center;gap:6px;color:var(--gold);">
                    <?= icon('star', '', '14') ?> <?= number_format($avgScore, 1) ?>/5
                    <span style="color:var(--text-muted);">(<?= $reviewCount ?> review<?= $reviewCount!=1?'s':'' ?>)</span>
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

    <!-- TRAILER -->
    <?php if ($movie['trailer_url']): ?>
    <div style="padding:0 48px 40px;max-width:900px;" id="trailer">
        <h2 class="section-title" style="margin-bottom:20px;"><span class="section-title-bar"></span>Official Trailer</h2>
        <div class="trailer-wrapper">
            <iframe src="<?= htmlspecialchars($movie['trailer_url']) ?>?rel=0&modestbranding=1"
                    title="<?= htmlspecialchars($movie['title']) ?> Trailer"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen loading="lazy"></iframe>
        </div>
    </div>
    <?php endif; ?>

    <!-- SHOWTIMES -->
    <section class="section" id="showtimes">
        <div class="section-header">
            <h2 class="section-title"><span class="section-title-bar"></span>Choose Showtime</h2>
        </div>

        <!-- Date Tabs -->
        <div style="display:flex;gap:6px;margin-bottom:28px;overflow-x:auto;padding-bottom:6px;">
            <?php foreach ($dates as $date):
                $isSel = $date === $selectedDate;
                $label = $date === date('Y-m-d') ? 'Today' : date('D, M j', strtotime($date));
            ?>
            <a href="?id=<?= $movieId ?>&branch=<?= $branchId ?>&date=<?= $date ?>"
               style="flex-shrink:0;padding:10px 18px;border-radius:var(--radius);border:1px solid <?= $isSel?'var(--red)':'var(--border)' ?>;background:<?= $isSel?'rgba(229,9,20,0.1)':'var(--bg-card)' ?>;color:<?= $isSel?'var(--red)':'var(--text-gray)' ?>;font-size:13px;font-weight:600;white-space:nowrap;transition:all 0.2s;">
                <?= $label ?>
            </a>
            <?php endforeach; ?>
        </div>

        <?php if (empty($byBranch)): ?>
        <div class="empty-state">
            <div class="empty-state-icon"><?= icon('calendar', '', '48') ?></div>
            <h3>No shows on this date</h3>
            <p>Please select a different date.</p>
        </div>
        <?php else: ?>
        <?php foreach ($byBranch as $bid => $shows): ?>
        <div style="margin-bottom:36px;">
            <h3 style="font-family:var(--font-heading);font-size:18px;font-weight:700;color:white;margin-bottom:16px;display:flex;align-items:center;gap:10px;">
                <?= icon('building', '', '18') ?>
                <?= htmlspecialchars($shows[0]['branch_name']) ?>
                <span style="font-size:13px;font-weight:400;color:var(--text-gray);display:flex;align-items:center;gap:4px;">
                    <?= icon('location', '', '13') ?><?= htmlspecialchars($shows[0]['city']) ?>
                </span>
            </h3>
            <div class="schedules-grid">
                <?php foreach ($shows as $s):
                    $available = $s['total_seats'] - $s['booked_count'];
                    $isFull = $available <= 0;
                    $almostFull = !$isFull && $available < ($s['total_seats'] * 0.2);
                    $discount = $movie['discount_percent'];
                    $finalPrice = round($s['effective_price'] * (1 - $discount / 100), 2);
                ?>
                <?php if (!$isFull): ?>
                <a href="/cineflix/user/book.php?schedule=<?= $s['id'] ?>" class="schedule-card">
                    <div class="schedule-time"><?= date('g:i A', strtotime($s['show_time'])) ?></div>
                    <div class="schedule-room-name"><?= htmlspecialchars($s['room_name']) ?></div>
                    <div class="schedule-tags">
                        <span class="schedule-type-tag <?= $typeClass[$s['room_type']] ?? 'tag-regular' ?>"><?= $s['room_type'] ?></span>
                        <span class="schedule-price">P<?= number_format($finalPrice) ?></span>
                        <?php if ($discount > 0): ?>
                        <span class="discount-pill"><?= (int)$discount ?>% OFF</span>
                        <?php endif; ?>
                    </div>
                    <div style="margin-top:10px;font-size:12px;color:<?= $almostFull?'var(--warning)':'var(--text-muted)' ?>;">
                        <?= $available ?> / <?= $s['total_seats'] ?> seats available
                        <?php if ($almostFull): ?> — Almost Full<?php endif; ?>
                    </div>
                </a>
                <?php else: ?>
                <div class="schedule-card" style="opacity:0.45;cursor:not-allowed;">
                    <div class="schedule-time"><?= date('g:i A', strtotime($s['show_time'])) ?></div>
                    <div class="schedule-room-name"><?= htmlspecialchars($s['room_name']) ?></div>
                    <div style="background:rgba(229,9,20,0.08);border:1px solid rgba(229,9,20,0.3);color:var(--red);border-radius:var(--radius);padding:7px;text-align:center;font-size:11px;font-weight:700;margin-top:10px;letter-spacing:0.5px;">
                        FULLY BOOKED
                    </div>
                </div>
                <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <!-- REVIEWS -->
    <section class="section" style="border-top:1px solid var(--border);">
        <div class="section-header">
            <div>
                <h2 class="section-title"><span class="section-title-bar"></span>Audience Reviews</h2>
                <?php if ($avgScore): ?>
                <div style="display:flex;align-items:center;gap:8px;margin-top:6px;">
                    <div class="star-rating-display">
                        <?php for ($i=1;$i<=5;$i++): ?>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="<?= $i<=$avgScore?'var(--gold)':'none' ?>" stroke="var(--gold)" stroke-width="1.5">
                                <polygon points="12,2 15.09,8.26 22,9.27 17,14.14 18.18,21.02 12,17.77 5.82,21.02 7,14.14 2,9.27 8.91,8.26"/>
                            </svg>
                        <?php endfor; ?>
                    </div>
                    <span style="font-size:20px;font-weight:700;color:var(--gold);"><?= number_format($avgScore,1) ?></span>
                    <span style="color:var(--text-muted);font-size:13px;"><?= $reviewCount ?> review<?= $reviewCount!=1?'s':'' ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Write a Review -->
        <?php if ($currentUser && $canReview): ?>
        <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:24px;margin-bottom:28px;">
            <h3 style="font-family:var(--font-heading);font-size:16px;font-weight:700;color:white;margin-bottom:16px;">
                <?= $userReview ? 'Edit Your Review' : 'Write a Review' ?>
            </h3>
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Your Rating</label>
                    <div class="star-rating-input" id="starRatingWidget">
                        <?php for ($i=1;$i<=5;$i++): ?>
                        <svg class="star-input <?= ($userReview && $userReview['rating']>=$i)?'selected':'' ?>"
                             width="28" height="28" viewBox="0 0 24 24"
                             fill="<?= ($userReview && $userReview['rating']>=$i)?'var(--gold)':'none' ?>"
                             stroke="var(--gold)" stroke-width="1.5">
                            <polygon points="12,2 15.09,8.26 22,9.27 17,14.14 18.18,21.02 12,17.77 5.82,21.02 7,14.14 2,9.27 8.91,8.26"/>
                        </svg>
                        <?php endfor; ?>
                        <input type="hidden" name="rating" id="ratingInput" value="<?= $userReview['rating'] ?? 0 ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Comment (optional)</label>
                    <textarea name="comment" class="form-control" rows="3" placeholder="Share your thoughts about this film..."><?= htmlspecialchars($userReview['comment'] ?? '') ?></textarea>
                </div>
                <button type="submit" name="submit_review" class="btn btn-primary">
                    <?= $userReview ? 'Update Review' : 'Submit Review' ?>
                </button>
            </form>
        </div>
        <?php elseif ($currentUser && !$canReview && !$userReview): ?>
        <div class="alert alert-info" style="margin-bottom:24px;">
            <?= icon('info', '', '16') ?>
            You need to have watched this film to leave a review. Book a ticket first!
        </div>
        <?php elseif (!$currentUser): ?>
        <div class="alert alert-info" style="margin-bottom:24px;">
            <?= icon('info', '', '16') ?>
            <a href="/cineflix/user/login.php" style="color:var(--info);font-weight:600;">Sign in</a> and watch this film to leave a review.
        </div>
        <?php endif; ?>

        <!-- Reviews List -->
        <?php if (empty($reviews)): ?>
        <div class="empty-state" style="padding:40px 0;">
            <div class="empty-state-icon"><?= icon('star-outline', '', '48') ?></div>
            <h3>No reviews yet</h3>
            <p>Be the first to review this film after watching it.</p>
        </div>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:14px;">
            <?php foreach ($reviews as $r): ?>
            <div class="review-card">
                <div class="review-header">
                    <div class="reviewer-info">
                        <div class="reviewer-avatar"><?= strtoupper(substr($r['user_name'],0,1)) ?></div>
                        <div>
                            <div class="reviewer-name"><?= htmlspecialchars($r['user_name']) ?></div>
                            <div class="review-date"><?= date('M d, Y', strtotime($r['created_at'])) ?></div>
                        </div>
                    </div>
                    <div class="star-rating-display">
                        <?php for ($i=1;$i<=5;$i++): ?>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="<?= $i<=$r['rating']?'var(--gold)':'none' ?>" stroke="var(--gold)" stroke-width="1.5">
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
    </section>
</div>

<script>
// Star rating widget
const widget = document.getElementById('starRatingWidget');
if (widget) {
    const stars = widget.querySelectorAll('.star-input');
    const input = document.getElementById('ratingInput');
    let current = parseInt(input.value) || 0;

    function setStars(n, fill = true) {
        stars.forEach((s, i) => {
            const active = i < n;
            s.setAttribute('fill', active ? 'var(--gold)' : 'none');
        });
    }

    setStars(current);

    stars.forEach((star, i) => {
        star.addEventListener('mouseenter', () => setStars(i + 1));
        star.addEventListener('click', () => {
            current = i + 1;
            input.value = current;
            setStars(current);
        });
    });

    widget.addEventListener('mouseleave', () => setStars(current));
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
