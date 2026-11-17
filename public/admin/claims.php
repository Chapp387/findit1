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

$pageTitle = 'Claims queue';
require __DIR__ . '/../../src/includes/header.php';
?>

<h1>Claims review</h1>

<div class="tabs">
    <?php foreach ($statuses as $s): ?>
        <a href="<?= e(url('admin/claims.php', ['status' => $s])) ?>" class="<?= $status === $s ? 'active' : '' ?>">
            <?= e(ucfirst($s)) ?> (<?= (int) ($counts[$s] ?? 0) ?>)
        </a>
    <?php endforeach; ?>
</div>

<?php if ($itemId): ?>
    <p class="muted">Showing all claims for item #<?= $itemId ?>. <a href="<?= e(url('admin/claims.php')) ?>">Show pending queue</a></p>
<?php endif; ?>

<div class="card table-wrap">
    <table class="table">
        <thead><tr><th>#</th><th>Item</th><th>Claimant</th><th>Submitted</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($claims as $claim): ?>
            <tr>
                <td><?= (int) $claim['id'] ?></td>
                <td>
                    <a href="<?= e(url('item.php', ['id' => $claim['item_id']])) ?>"><?= e($claim['title']) ?></a>
                    <div class="meta">Item is <?= e($claim['item_status']) ?> &middot; <?= e(HELD_AT_LABELS[$claim['held_at']] ?? '') ?></div>
                </td>
                <td><?= e($claim['claimant_name']) ?><div class="meta"><?= e($claim['claimant_email']) ?></div></td>
                <td class="nowrap"><?= e(format_datetime($claim['created_at'])) ?></td>
                <td><?= badge($claim['status']) ?></td>
                <td><a class="btn btn-sm <?= $claim['status'] === 'pending' ? 'btn-primary' : 'btn-outline' ?>"
                       href="<?= e(url('admin/claim.php', ['id' => $claim['id']])) ?>"><?= $claim['status'] === 'pending' ? 'Review' : 'Open' ?></a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$claims): ?>
            <tr><td colspan="6" class="empty">No claims here. 🎉</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../../src/includes/footer.php'; ?>
