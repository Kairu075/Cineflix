<?php
$pageTitle = 'Our Branches';
require_once __DIR__ . '/../includes/header.php';
$db = getDB();

$branches = $db->query("SELECT * FROM branches WHERE is_active=1 ORDER BY city, name")->fetch_all(MYSQLI_ASSOC);
?>
<div class="page-content">
    <div class="page-hero">
        <div class="page-title">BRANCHES</div>
        <p class="page-subtitle">Find a Cineflix cinema near you across Metro Manila</p>
    </div>

    <section class="section">
        <?php if (empty($branches)): ?>
        <div class="empty-state">
            <div class="empty-state-icon"><?= icon('building', '', '56') ?></div>
            <h3>No branches listed</h3>
            <p>Please check back soon.</p>
        </div>
        <?php else: ?>
        <div class="branches-grid" style="grid-template-columns:repeat(auto-fill,minmax(320px,1fr));">
            <?php foreach ($branches as $branch):
                $rooms = $db->query("SELECT DISTINCT type FROM rooms WHERE branch_id={$branch['id']} AND is_active=1")->fetch_all(MYSQLI_ASSOC);
                $movieCount = $db->query("SELECT COUNT(DISTINCT s.movie_id) FROM schedules s JOIN rooms r ON r.id=s.room_id WHERE r.branch_id={$branch['id']} AND s.show_date>=CURDATE() AND s.is_active=1")->fetch_row()[0];
                $minPrice = $db->query("SELECT MIN(base_price) FROM rooms WHERE branch_id={$branch['id']} AND is_active=1")->fetch_row()[0];
            ?>
            <a href="/cineflix/user/branch.php?id=<?= $branch['id'] ?>" class="branch-card">
                <div class="branch-image" style="height:200px;">
                    <?php if ($branch['image']): ?>
                        <img src="<?= htmlspecialchars($branch['image']) ?>" alt="<?= htmlspecialchars($branch['name']) ?>">
                    <?php else: ?>
                        <div class="branch-image-placeholder"><?= icon('building', '', '56') ?></div>
                    <?php endif; ?>
                    <div style="position:absolute;top:12px;right:12px;background:var(--red);color:white;font-size:11px;font-weight:700;padding:4px 10px;border-radius:var(--radius-sm);">
                        <?= $movieCount ?> Films
                    </div>
                </div>
                <div class="branch-body" style="padding:22px;">
                    <div class="branch-name"><?= htmlspecialchars($branch['name']) ?></div>
                    <div class="branch-city"><?= icon('location', '', '13') ?> <?= htmlspecialchars($branch['city']) ?></div>
                    <?php if ($branch['address']): ?>
                    <div style="font-size:12px;color:var(--text-muted);margin-bottom:12px;line-height:1.5;">
                        <?= htmlspecialchars($branch['address']) ?>
                    </div>
                    <?php endif; ?>
                    <?php if ($branch['phone']): ?>
                    <div style="font-size:13px;color:var(--text-gray);margin-bottom:14px;display:flex;align-items:center;gap:6px;">
                        <?= icon('mobile', '', '13') ?> <?= htmlspecialchars($branch['phone']) ?>
                    </div>
                    <?php endif; ?>
                    <div class="branch-tags" style="margin-bottom:16px;">
                        <?php foreach ($rooms as $r): ?>
                        <span class="branch-tag"><?= htmlspecialchars($r['type']) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($minPrice): ?>
                    <div style="font-size:13px;color:var(--text-muted);">
                        From <span style="color:var(--gold-light);font-weight:700;">P<?= number_format($minPrice) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
