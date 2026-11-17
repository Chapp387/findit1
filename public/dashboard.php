<?php
/**
 * FindIt - User dashboard: summary, possible matches for my open reports
 * and my latest claims.
 */
require_once __DIR__ . '/../src/init.php';
$user = require_login();

$counts = query('SELECT
        SUM(type = "lost")  AS lost,
        SUM(type = "found") AS found,
        SUM(status IN ("open", "matched")) AS active,
        SUM(status = "returned") AS returned
    FROM items WHERE user_id = ?', [$user['id']])->fetch();

$claimCounts = query('SELECT COUNT(*) AS total, SUM(status = "pending") AS pending FROM claims WHERE claimant_id = ?',
                     [$user['id']])->fetch();

// For every open report, find possible matches (see src/includes/matching.php).
$openItems = query('SELECT i.*, c.name AS category_name, l.name AS location_name
                    FROM items i
                    JOIN categories c ON c.id = i.category_id
                    JOIN locations  l ON l.id = i.location_id
                    WHERE i.user_id = ? AND i.status IN ("open", "matched")
                    ORDER BY i.created_at DESC', [$user['id']])->fetchAll();

$matchGroups = [];
foreach ($openItems as $item) {
    $matches = find_matches($item, 3);
    if ($matches) {
        $matchGroups[] = ['item' => $item, 'matches' => $matches];
    }
}

$recentClaims = query('SELECT cl.id, cl.status, cl.created_at, i.id AS item_id, i.title
                       FROM claims cl JOIN items i ON i.id = cl.item_id
                       WHERE cl.claimant_id = ? ORDER BY cl.created_at DESC LIMIT 5', [$user['id']])->fetchAll();

$pageTitle = 'Dashboard';
require __DIR__ . '/../src/includes/header.php';
?>

<div class="section-head">
    <div>
        <h1>Hello, <?= e(strtok($user['full_name'], ' ')) ?> 👋</h1>
        <p class="muted">Here is what is happening with your reports.</p>
    </div>
    <?php if (is_admin()): ?>
        <a class="btn btn-primary" href="<?= e(url('admin/index.php')) ?>">Open Security Office panel &rarr;</a>
    <?php endif; ?>
</div>

<div class="stats">
    <div class="stat card"><strong><?= (int) $counts['lost'] ?></strong><span>Lost reports</span></div>
    <div class="stat card"><strong><?= (int) $counts['found'] ?></strong><span>Found reports</span></div>
    <div class="stat card"><strong><?= (int) $counts['active'] ?></strong><span>Still open</span></div>
    <div class="stat card"><strong><?= (int) $claimCounts['pending'] ?></strong><span>Pending claims</span></div>
</div>

<div class="quick-actions">
    <a class="btn btn-danger" href="<?= e(url('report.php', ['type' => 'lost'])) ?>">I lost something</a>
    <a class="btn btn-success" href="<?= e(url('report.php', ['type' => 'found'])) ?>">I found something</a>
    <a class="btn btn-outline" href="<?= e(url('items.php')) ?>">Browse items</a>
</div>

<section>
    <h2>Possible matches for your reports</h2>
    <?php if (!$openItems): ?>
        <p class="empty">You have no open reports. Matches appear here when you report a lost or found item.</p>
    <?php elseif (!$matchGroups): ?>
        <p class="empty">No possible matches yet for your <?= count($openItems) ?> open report(s). We check every new report automatically.</p>
    <?php endif; ?>

    <?php foreach ($matchGroups as $group): ?>
        <div class="match-group card">
            <h3>For your <?= e($group['item']['type']) ?> report:
                <a href="<?= e(url('item.php', ['id' => $group['item']['id']])) ?>"><?= e($group['item']['title']) ?></a></h3>
            <div class="grid">
                <?php foreach ($group['matches'] as $match) echo item_card($match); ?>
            </div>
        </div>
    <?php endforeach; ?>
</section>

<section>
    <div class="section-head">
        <h2>My recent claims</h2>
        <a href="<?= e(url('my-claims.php')) ?>">All claims &rarr;</a>
    </div>
    <?php if ($recentClaims): ?>
        <div class="card table-wrap">
            <table class="table">
                <tr><th>#</th><th>Item</th><th>Submitted</th><th>Status</th></tr>
                <?php foreach ($recentClaims as $claim): ?>
                    <tr>
                        <td><?= (int) $claim['id'] ?></td>
                        <td><a href="<?= e(url('item.php', ['id' => $claim['item_id']])) ?>"><?= e($claim['title']) ?></a></td>
                        <td><?= e(format_datetime($claim['created_at'])) ?></td>
                        <td><?= badge($claim['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php else: ?>
        <p class="empty">No claims yet.</p>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../src/includes/footer.php'; ?>
