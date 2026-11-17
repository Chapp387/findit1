<?php
/**
 * FindIt - The logged-in user's own lost and found reports.
 * Also handles the "close report" action (POST, owner only).
 */
require_once __DIR__ . '/../src/init.php';
$user = require_login();

// --- Close a report ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && input('action') === 'close') {
    $item = find_item((int) input('id'));

    // Ownership check: users may only close their own reports.
    if (!$item || (int) $item['user_id'] !== (int) $user['id']) {
        flash('danger', 'You can only close your own reports.');
    } elseif (!in_array($item['status'], ['open', 'matched'], true)) {
        flash('warning', 'This report is already ' . $item['status'] . '.');
    } else {
        query('UPDATE items SET status = "closed" WHERE id = ?', [$item['id']]);
        // Pending claims on a closed found item can no longer succeed.
        query('UPDATE claims SET status = "rejected", admin_note = "The report was closed by the person who posted it.",
                                 reviewed_at = NOW()
               WHERE item_id = ? AND status = "pending"', [$item['id']]);
        // Linked lost reports of those rejected claims go back to "open".
        $linked = query('SELECT lost_item_id FROM claims WHERE item_id = ? AND lost_item_id IS NOT NULL', [$item['id']])->fetchAll(PDO::FETCH_COLUMN);
        foreach ($linked as $lostId) {
            refresh_item_status((int) $lostId);
        }
        log_activity('Closed ' . $item['type'] . ' item "' . $item['title'] . '"', (int) $item['id']);
        flash('success', 'Report closed. It will no longer appear in searches or matches.');
    }
    redirect('my-items.php');
}

$items = query('SELECT i.*, c.name AS category_name, l.name AS location_name,
                       (SELECT COUNT(*) FROM claims cl WHERE cl.item_id = i.id AND cl.status = "pending") AS pending_claims
                FROM items i
                JOIN categories c ON c.id = i.category_id
                JOIN locations  l ON l.id = i.location_id
                WHERE i.user_id = ?
                ORDER BY i.created_at DESC', [$user['id']])->fetchAll();

$pageTitle = 'My items';
require __DIR__ . '/../src/includes/header.php';
?>

<div class="section-head">
    <h1>My items</h1>
    <div>
        <a class="btn btn-danger-outline" href="<?= e(url('report.php', ['type' => 'lost'])) ?>">+ Report lost</a>
        <a class="btn btn-success" href="<?= e(url('report.php', ['type' => 'found'])) ?>">+ Report found</a>
    </div>
</div>

<?php if (!$items): ?>
    <div class="card empty"><p>You have not reported any items yet.</p></div>
<?php else: ?>
    <div class="table-wrap card">
        <table class="table">
            <thead>
                <tr><th></th><th>Item</th><th>Type</th><th>Date</th><th>Location</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= item_image($item, 'mini') ?></td>
                    <td>
                        <a href="<?= e(url('item.php', ['id' => $item['id']])) ?>"><strong><?= e($item['title']) ?></strong></a>
                        <div class="meta"><?= e($item['category_name']) ?></div>
                        <?php if ($item['pending_claims'] > 0): ?>
                            <div class="meta">⏳ <?= (int) $item['pending_claims'] ?> pending claim(s)</div>
                        <?php endif; ?>
                    </td>
                    <td><?= badge($item['type']) ?></td>
                    <td><?= e(format_date($item['event_date'])) ?></td>
                    <td><?= e($item['location_name']) ?></td>
                    <td><?= badge($item['status']) ?></td>
                    <td class="actions-cell">
                        <a class="btn btn-sm btn-outline" href="<?= e(url('item.php', ['id' => $item['id']])) ?>">View</a>
                        <?php if (in_array($item['status'], ['open', 'matched'], true)): ?>
                            <a class="btn btn-sm btn-outline" href="<?= e(url('report.php', ['id' => $item['id']])) ?>">Edit</a>
                            <form method="post" class="inline" data-confirm="Close this report? It will no longer be matched.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="close">
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                <button class="btn btn-sm btn-outline">Close</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../src/includes/footer.php'; ?>
