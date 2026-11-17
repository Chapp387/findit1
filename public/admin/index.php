<?php
/**
 * FindIt - Admin (Security Office) dashboard: key numbers, items per
 * category and the most recent activity.
 */
require_once __DIR__ . '/../../src/init.php';
require_admin();

$stats = query('SELECT
        SUM(type = "lost")                            AS lost,
        SUM(type = "found")                           AS found,
        SUM(status = "open")                          AS open_items,
        SUM(status = "matched")                       AS matched,
        SUM(status = "claimed")                       AS claimed,
        SUM(type = "found" AND status = "returned")   AS returned
    FROM items')->fetch();

$pendingClaims = (int) query('SELECT COUNT(*) FROM claims WHERE status = "pending"')->fetchColumn();
$approvedWaiting = (int) query('SELECT COUNT(*) FROM claims WHERE status = "approved"')->fetchColumn();
$userCount = (int) query('SELECT COUNT(*) FROM users')->fetchColumn();

// Recovery rate = found items returned to their owners / all found items.
$recoveryRate = $stats['found'] > 0 ? round($stats['returned'] / $stats['found'] * 100) : 0;

$perCategory = query('SELECT c.name, COUNT(i.id) AS total,
                             SUM(i.type = "lost") AS lost, SUM(i.type = "found") AS found
                      FROM categories c LEFT JOIN items i ON i.category_id = c.id
                      GROUP BY c.id, c.name ORDER BY total DESC, c.name')->fetchAll();
$maxPerCategory = max(1, ...array_map('intval', array_column($perCategory, 'total')));

$recent = query('SELECT a.*, u.full_name FROM activity_log a LEFT JOIN users u ON u.id = a.user_id
                 ORDER BY a.created_at DESC, a.id DESC LIMIT 10')->fetchAll();

$pageTitle = 'Admin overview';
require __DIR__ . '/../../src/includes/header.php';
?>

<div class="section-head">
    <h1>Security Office overview</h1>
    <a class="btn btn-success" href="<?= e(url('report.php', ['type' => 'found', 'desk' => 1])) ?>">+ Log handed-in item</a>
</div>

<div class="stats">
    <div class="stat card"><strong><?= (int) $stats['lost'] ?></strong><span>Lost reports</span></div>
    <div class="stat card"><strong><?= (int) $stats['found'] ?></strong><span>Found reports</span></div>
    <div class="stat card"><strong><?= (int) $stats['open_items'] ?></strong><span>Open</span></div>
    <div class="stat card"><strong><?= (int) $stats['matched'] ?></strong><span>Matched</span></div>
    <div class="stat card"><strong><?= (int) $stats['claimed'] ?></strong><span>Claimed (awaiting pickup)</span></div>
    <div class="stat card"><strong><?= (int) $stats['returned'] ?></strong><span>Returned</span></div>
    <a class="stat card highlight" href="<?= e(url('admin/claims.php')) ?>"><strong><?= $pendingClaims ?></strong><span>Pending claims</span></a>
    <div class="stat card"><strong><?= $recoveryRate ?>%</strong><span>Recovery rate (returned / found)</span></div>
</div>

<?php if ($pendingClaims || $approvedWaiting): ?>
    <div class="alert alert-info">
        <?= $pendingClaims ?> claim(s) waiting for review, <?= $approvedWaiting ?> approved claim(s) waiting for collection.
        <a href="<?= e(url('admin/claims.php')) ?>">Open claims queue &rarr;</a>
    </div>
<?php endif; ?>

<div class="two-col">
    <section class="card">
        <h2>Items per category</h2>
        <div class="bars">
            <?php foreach ($perCategory as $row): ?>
                <div class="bar-row">
                    <span class="bar-label"><?= e($row['name']) ?></span>
                    <span class="bar"><span style="width: <?= round($row['total'] / $maxPerCategory * 100) ?>%"></span></span>
                    <span class="bar-value" title="<?= (int) $row['lost'] ?> lost, <?= (int) $row['found'] ?> found"><?= (int) $row['total'] ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="card">
        <div class="section-head">
            <h2>Recent activity</h2>
            <a href="<?= e(url('admin/activity.php')) ?>">Full log &rarr;</a>
        </div>
        <ul class="activity">
            <?php foreach ($recent as $log): ?>
                <li>
                    <strong><?= e($log['full_name'] ?? 'Deleted user') ?></strong>
                    <?= e($log['action']) ?>
                    <?php if ($log['item_id']): ?>
                        <a href="<?= e(url('item.php', ['id' => $log['item_id']])) ?>">view</a>
                    <?php endif; ?>
                    <span class="meta"><?= e(format_datetime($log['created_at'])) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>

<p class="muted"><?= $userCount ?> registered users &middot; <a href="<?= e(url('admin/users.php')) ?>">Manage users</a></p>

<?php require __DIR__ . '/../../src/includes/footer.php'; ?>
