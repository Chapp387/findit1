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
$firstName = strtok($user['full_name'], ' ');
$matchTotal = array_sum(array_map(fn($g) => count($g['matches']), $matchGroups));
require __DIR__ . '/../src/includes/header.php';
?>

<div class="greeting">
    <div>
        <h1>Hello, <?= e($firstName) ?></h1>
        <p class="lead"><?php
            if ($matchTotal > 0) {
                echo e('We found ' . $matchTotal . ' possible match' . ($matchTotal === 1 ? '' : 'es') . ' for your reports. Take a look below.');
            } elseif ($openItems) {
                echo e('No new matches yet. We check every new report against yours automatically.');
            } else {
                echo e('Lost or found something? Report it and we\'ll start looking for matches.');
            }
        ?></p>
    </div>
    <?php if (is_admin()): ?>
        <?= button_link(url('admin/index.php'), 'Open Security Office', 'secondary', 'shield-check') ?>
    <?php endif; ?>
</div>

<div class="stats">
    <?= stat_tile('Open reports', (int) $counts['active'], 'circle', url('my-items.php')) ?>
    <?= stat_tile('Lost reports', (int) $counts['lost'], 'search') ?>
    <?= stat_tile('Found reports', (int) $counts['found'], 'hand-heart') ?>
    <?= stat_tile('Claims waiting', (int) $claimCounts['pending'], 'hourglass', url('my-claims.php'), '',
                  (int) $claimCounts['pending'] > 0 ? 'action' : '') ?>
</div>

<div class="split split--wide-left">
    <section aria-labelledby="matches-title">
        <?= section_head('Possible matches for your reports', '', 'matches-title') ?>
        <?php if (!$openItems): ?>
            <?= empty_state('link', 'Nothing to match yet',
                'Matches appear here once you have an open lost or found report.',
                button_link(url('report.php', ['type' => 'lost']), 'I lost something', 'secondary')
                . button_link(url('report.php', ['type' => 'found']), 'I found something', 'primary')) ?>
        <?php elseif (!$matchGroups): ?>
            <?= empty_state('hourglass', 'No likely matches yet',
                'You have ' . count($openItems) . ' open report' . (count($openItems) === 1 ? '' : 's') . '. Each new report on campus is compared with yours, so check back soon.',
                button_link(url('items.php'), 'Browse found items', 'secondary')) ?>
        <?php endif; ?>

        <?php foreach ($matchGroups as $group): ?>
            <div class="match-group">
                <p class="match-group__for"><?= type_tag($group['item']['type']) ?> Your report:
                    <a href="<?= e(url('item.php', ['id' => $group['item']['id']])) ?>"><?= e($group['item']['title']) ?></a></p>
                <div class="match-list">
                    <?php foreach ($group['matches'] as $match) echo match_card($match); ?>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <aside class="panel" aria-labelledby="claims-title">
        <div class="panel-head">
            <h2 id="claims-title">My recent claims</h2>
            <a href="<?= e(url('my-claims.php')) ?>">See all</a>
        </div>
        <?php if ($recentClaims): ?>
            <ul class="activity">
                <?php foreach ($recentClaims as $claim): ?>
                    <li>
                        <span class="avatar" aria-hidden="true">#<?= (int) $claim['id'] ?></span>
                        <a href="<?= e(url('item.php', ['id' => $claim['item_id']])) ?>"><?= e($claim['title']) ?></a>
                        <span><?= badge($claim['status']) ?> <time datetime="<?= e($claim['created_at']) ?>"><?= e(format_date($claim['created_at'])) ?></time></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted small">No claims yet. When you find your item among the found items, claim it and follow it here.</p>
        <?php endif; ?>
    </aside>
</div>

<?php require __DIR__ . '/../src/includes/footer.php'; ?>
