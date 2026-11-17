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

<h1>Activity log</h1>
<p class="muted">Every report, claim, review and admin change is recorded here (<?= $total ?> entries).</p>

<div class="card table-wrap">
    <table class="table">
        <thead><tr><th>When</th><th>User</th><th>Action</th><th>Item</th><th>Claim</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $log): ?>
            <tr>
                <td class="nowrap"><?= e(format_datetime($log['created_at'])) ?></td>
                <td><?= e($log['full_name'] ?? 'Deleted user') ?></td>
                <td><?= e($log['action']) ?></td>
                <td><?= $log['item_id'] ? '<a href="' . e(url('item.php', ['id' => $log['item_id']])) . '">#' . (int) $log['item_id'] . '</a>' : '-' ?></td>
                <td><?= $log['claim_id'] ? '<a href="' . e(url('admin/claim.php', ['id' => $log['claim_id']])) . '">#' . (int) $log['claim_id'] . '</a>' : '-' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= pagination($page, $totalPages, 'admin/activity.php') ?>

<?php require __DIR__ . '/../../src/includes/footer.php'; ?>
