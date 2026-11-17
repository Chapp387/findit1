<?php
/**
 * FindIt - Admin: full activity log (audit trail), newest first.
 */
require_once __DIR__ . '/../../src/init.php';
require_admin();

$perPage    = 25;
$total      = (int) query('SELECT COUNT(*) FROM activity_log')->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min(current_page(), $totalPages);
$offset     = ($page - 1) * $perPage;

$logs = query("SELECT a.*, u.full_name, u.email
               FROM activity_log a LEFT JOIN users u ON u.id = a.user_id
               ORDER BY a.created_at DESC, a.id DESC
               LIMIT $perPage OFFSET $offset")->fetchAll();

$pageTitle = 'Activity log';
require __DIR__ . '/../../src/includes/header.php';
?>

<?= page_header('Activity log',
    'A record of every report, claim decision and admin change, newest first. Entries can\'t be edited or deleted.',
    '', 'Security Office · ' . $total . ' entries') ?>

<div class="table-card">
    <table class="table">
        <caption class="visually-hidden">Activity log</caption>
        <thead><tr><th scope="col">When</th><th scope="col">Who</th><th scope="col">What happened</th><th scope="col">Item</th><th scope="col">Claim</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $log): ?>
            <tr>
                <td class="cell-primary nowrap"><time datetime="<?= e($log['created_at']) ?>"><?= e(format_datetime($log['created_at'])) ?></time></td>
                <td data-label="Who"><?= e($log['full_name'] ?? 'Deleted user') ?></td>
                <td data-label="What happened"><?= e($log['action']) ?></td>
                <td data-label="Item"><?= $log['item_id'] ? '<a href="' . e(url('item.php', ['id' => $log['item_id']])) . '">#' . (int) $log['item_id'] . '</a>' : '<span class="muted">–</span>' ?></td>
                <td data-label="Claim"><?= $log['claim_id'] ? '<a href="' . e(url('admin/claim.php', ['id' => $log['claim_id']])) . '">#' . (int) $log['claim_id'] . '</a>' : '<span class="muted">–</span>' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= pagination($page, $totalPages, 'admin/activity.php') ?>

<?php require __DIR__ . '/../../src/includes/footer.php'; ?>
