<?php
/**
 * FindIt - Admin: claims review queue.
 *   claims.php?status=pending   (default)
 *   claims.php?item=7           all claims for one item
 */
require_once __DIR__ . '/../../src/init.php';
require_admin();

$statuses = ['pending', 'approved', 'rejected', 'collected'];
$itemId   = (int) ($_GET['item'] ?? 0);
$status   = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : ($itemId ? '' : 'pending');

$where  = ['1 = 1'];
$params = [];
if ($status) {
    $where[]  = 'cl.status = ?';
    $params[] = $status;
}
if ($itemId) {
    $where[]  = 'cl.item_id = ?';
    $params[] = $itemId;
}

$claims = query('SELECT cl.*, i.title, i.status AS item_status, i.held_at, u.full_name AS claimant_name, u.email AS claimant_email
                 FROM claims cl
                 JOIN items i ON i.id = cl.item_id
                 JOIN users u ON u.id = cl.claimant_id
                 WHERE ' . implode(' AND ', $where) . '
                 ORDER BY cl.status = "pending" DESC, cl.created_at ASC', $params)->fetchAll();

$counts = query('SELECT status, COUNT(*) AS n FROM claims GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);

$pageTitle = 'Claims';
$tabLabels = ['pending' => 'To review', 'approved' => 'Awaiting pickup', 'rejected' => 'Rejected', 'collected' => 'Collected'];
require __DIR__ . '/../../src/includes/header.php';
?>

<?= page_header('Claims',
    $itemId ? 'All claims for item #' . $itemId . '.' : 'Oldest first. Compare each claim with the finder\'s private detail before approving.',
    $itemId ? button_link(url('admin/claims.php'), 'Back to the queue', 'secondary', 'arrow-left') : '',
    'Security Office') ?>

<nav class="segmented segmented--spaced" aria-label="Claim status">
    <?php foreach ($statuses as $st): ?>
        <a href="<?= e(url('admin/claims.php', ['status' => $st])) ?>"<?= $status === $st ? ' aria-current="page"' : '' ?>>
            <?= e($tabLabels[$st]) ?> <span class="num muted">(<?= (int) ($counts[$st] ?? 0) ?>)</span>
        </a>
    <?php endforeach; ?>
</nav>

<?php if (!$claims): ?>
    <?= $status === 'pending'
        ? empty_state('circle-check', 'All caught up', 'There are no claims waiting for a decision. New ones will appear here, oldest first.')
        : empty_state('clipboard-check', 'Nothing here', 'No claims have this status yet.') ?>
<?php else: ?>
<div class="table-card">
    <table class="table">
        <caption class="visually-hidden">Claims</caption>
        <thead><tr><th scope="col">Claim</th><th scope="col">Claimant</th><th scope="col">Sent</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Open</span></th></tr></thead>
        <tbody>
        <?php foreach ($claims as $claim): ?>
            <tr>
                <td class="cell-primary">
                    <a href="<?= e(url('admin/claim.php', ['id' => $claim['id']])) ?>">#<?= (int) $claim['id'] ?> · <?= e($claim['title']) ?></a>
                    <span class="cell-sub">Item is <?= e($claim['item_status']) ?> · <?= e(HELD_AT_LABELS[$claim['held_at']] ?? '') ?></span>
                </td>
                <td data-label="Claimant"><?= e($claim['claimant_name']) ?><span class="cell-sub"><?= e($claim['claimant_email']) ?></span></td>
                <td data-label="Sent" class="nowrap"><?= e(format_datetime($claim['created_at'])) ?></td>
                <td data-label="Status"><?= badge($claim['status']) ?></td>
                <td class="actions">
                    <a class="btn btn-sm <?= $claim['status'] === 'pending' ? 'btn-primary' : 'btn-secondary' ?>"
                       href="<?= e(url('admin/claim.php', ['id' => $claim['id']])) ?>"><?= $claim['status'] === 'pending' ? 'Review' : 'Open' ?><?= icon('arrow-right') ?></a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../../src/includes/footer.php'; ?>
