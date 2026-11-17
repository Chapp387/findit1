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
                             COALESCE(SUM(i.type = "lost"), 0) AS lost, COALESCE(SUM(i.type = "found"), 0) AS found
                      FROM categories c LEFT JOIN items i ON i.category_id = c.id
                      GROUP BY c.id, c.name ORDER BY total DESC, c.name')->fetchAll();

$recent = query('SELECT a.*, u.full_name FROM activity_log a LEFT JOIN users u ON u.id = a.user_id
                 ORDER BY a.created_at DESC, a.id DESC LIMIT 8')->fetchAll();

// The oldest pending claims first: these need a decision.
$queue = query('SELECT cl.id, cl.created_at, i.title, i.photo, c.name AS category_name, u.full_name AS claimant_name
                FROM claims cl
                JOIN items i ON i.id = cl.item_id
                JOIN categories c ON c.id = i.category_id
                JOIN users u ON u.id = cl.claimant_id
                WHERE cl.status = "pending" ORDER BY cl.created_at ASC LIMIT 5')->fetchAll();

/** Initials for the activity list. */
function initials(?string $name): string
{
    $out = '';
    foreach (array_slice(preg_split('/\s+/', trim($name ?? '?')), 0, 2) as $part) {
        $out .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    return $out;
}

$pageTitle = 'Security Office';
require __DIR__ . '/../../src/includes/header.php';
?>

<?= page_header('Overview',
    $pendingClaims ? $pendingClaims . ' claim' . ($pendingClaims === 1 ? ' needs' : 's need') . ' a decision, and ' . $approvedWaiting . ' approved item' . ($approvedWaiting === 1 ? ' is' : 's are') . ' waiting to be collected.'
                   : 'No claims waiting for a decision. ' . $approvedWaiting . ' approved item' . ($approvedWaiting === 1 ? ' is' : 's are') . ' waiting to be collected.',
    button_link(url('report.php', ['type' => 'found', 'desk' => 1]), 'Log a handed-in item', 'primary', 'plus'),
    'Security Office') ?>

<div class="stats">
    <?= stat_tile('Claims to review', $pendingClaims, 'clipboard-check', url('admin/claims.php'), 'Oldest first', $pendingClaims ? 'action' : '') ?>
    <?= stat_tile('Awaiting pickup', (int) $stats['claimed'], 'hourglass', url('admin/claims.php', ['status' => 'approved'])) ?>
    <?= stat_tile('Open reports', (int) $stats['open_items'], 'circle', url('admin/items.php', ['status' => 'open'])) ?>
    <?= stat_tile('Matched', (int) $stats['matched'], 'link', url('admin/items.php', ['status' => 'matched'])) ?>
    <?= stat_tile('Returned', (int) $stats['returned'], 'check-check', url('admin/items.php', ['status' => 'returned'])) ?>
    <?= stat_tile('Recovery rate', $recoveryRate . '%', 'badge-check', null, $stats['returned'] . ' of ' . $stats['found'] . ' found items returned', 'good') ?>
</div>

<div class="split">
    <section class="panel" aria-labelledby="queue-title">
        <div class="panel-head">
            <h2 id="queue-title">Waiting for review</h2>
            <a href="<?= e(url('admin/claims.php')) ?>">Claims queue</a>
        </div>
        <?php if ($queue): ?>
            <ul class="recent-list">
                <?php foreach ($queue as $q): ?>
                    <li>
                        <?= item_image($q, 'thumb-sm') ?>
                        <div class="recent-list__text">
                            <a class="stretched" href="<?= e(url('admin/claim.php', ['id' => $q['id']])) ?>">Claim #<?= (int) $q['id'] ?>: <?= e($q['title']) ?></a>
                            <small><?= e($q['claimant_name']) ?> · sent <?= e(format_datetime($q['created_at'])) ?></small>
                        </div>
                        <?= icon('chevron-right') ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted small">All caught up. New claims will appear here.</p>
        <?php endif; ?>

        <hr>
        <div class="panel-head">
            <h2>Items per category</h2>
            <span class="muted small"><?= (int) $stats['lost'] ?> lost · <?= (int) $stats['found'] ?> found</span>
        </div>
        <?= bar_chart_svg($perCategory, 'Items per category') ?>
    </section>

    <section class="panel" aria-labelledby="activity-title">
        <div class="panel-head">
            <h2 id="activity-title">Recent activity</h2>
            <a href="<?= e(url('admin/activity.php')) ?>">Full log</a>
        </div>
        <ul class="activity">
            <?php foreach ($recent as $log): ?>
                <li>
                    <span class="avatar" aria-hidden="true"><?= e(initials($log['full_name'] ?? 'Deleted user')) ?></span>
                    <span><strong><?= e($log['full_name'] ?? 'Deleted user') ?></strong> <?= e(lcfirst($log['action'])) ?>
                        <?php if ($log['item_id']): ?><a href="<?= e(url('item.php', ['id' => $log['item_id']])) ?>">View</a><?php endif; ?></span>
                    <time datetime="<?= e($log['created_at']) ?>"><?= e(format_datetime($log['created_at'])) ?></time>
                </li>
            <?php endforeach; ?>
        </ul>
        <p class="muted small panel-foot"><?= $userCount ?> people have accounts. <a href="<?= e(url('admin/users.php')) ?>">Manage people</a></p>
    </section>
</div>

<?php require __DIR__ . '/../../src/includes/footer.php'; ?>
