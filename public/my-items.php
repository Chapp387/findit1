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

$pageTitle = 'My reports';
require __DIR__ . '/../src/includes/header.php';
?>

<?= page_header('My reports',
    'Everything you\'ve reported as lost or found. Close a report once the item is sorted.',
    button_link(url('report.php', ['type' => 'lost']), 'Report lost', 'secondary', 'search')
    . button_link(url('report.php', ['type' => 'found']), 'Report found', 'primary', 'hand-heart')) ?>

<?php if (!$items): ?>
    <?= empty_state('inbox', 'You haven\'t reported anything yet',
        'Lost something? Post it and we\'ll show you likely matches. Found something? Report it so the owner can claim it.',
        button_link(url('report.php', ['type' => 'lost']), 'I lost something', 'secondary')
        . button_link(url('report.php', ['type' => 'found']), 'I found something', 'primary')) ?>
<?php else: ?>
    <div class="table-card">
        <table class="table">
            <caption class="visually-hidden">Your lost and found reports</caption>
            <thead>
                <tr><th scope="col">Report</th><th scope="col">Type</th><th scope="col">Date</th><th scope="col">Place</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr>
            </thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td class="cell-primary">
                        <div class="cell-main">
                            <?= item_image($item, 'thumb-sm') ?>
                            <div>
                                <a href="<?= e(url('item.php', ['id' => $item['id']])) ?>"><?= e($item['title']) ?></a>
                                <span class="cell-sub"><?= e($item['category_name']) ?><?= $item['pending_claims'] > 0 ? ' · ' . (int) $item['pending_claims'] . ' claim(s) waiting for review' : '' ?></span>
                            </div>
                        </div>
                    </td>
                    <td data-label="Type"><?= type_tag($item['type']) ?></td>
                    <td data-label="Date" class="nowrap"><?= e(format_date($item['event_date'])) ?></td>
                    <td data-label="Place"><?= e($item['location_name']) ?></td>
                    <td data-label="Status"><?= badge($item['status']) ?></td>
                    <td class="actions">
                        <?php if (in_array($item['status'], ['open', 'matched'], true)): ?>
                            <a class="btn btn-sm btn-secondary" href="<?= e(url('report.php', ['id' => $item['id']])) ?>"><?= icon('pencil') ?>Edit</a>
                            <form method="post" class="inline" data-confirm="Close this report? It will stop appearing in searches and matches.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="close">
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                <button class="btn btn-sm btn-ghost" type="submit"><?= icon('archive') ?>Close</button>
                            </form>
                        <?php else: ?>
                            <a class="btn btn-sm btn-ghost" href="<?= e(url('item.php', ['id' => $item['id']])) ?>">View</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../src/includes/footer.php'; ?>
