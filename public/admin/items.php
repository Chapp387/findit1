<?php
/**
 * FindIt - Admin: manage all items (filter, change status, edit, delete).
 * Editing reuses public/report.php (admins pass its ownership check).
 */
require_once __DIR__ . '/../../src/init.php';
require_admin();

// ---------------------------------------------------------------------
// Actions (POST only, CSRF-checked in init.php)
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item = find_item((int) input('id'));
    if (!$item) {
        flash('danger', 'Item not found.');
        redirect('admin/items.php');
    }

    if (input('action') === 'status') {
        $status = input('status');
        if (in_array($status, ITEM_STATUSES, true)) {
            query('UPDATE items SET status = ? WHERE id = ?', [$status, $item['id']]);
            log_activity('Changed status of "' . $item['title'] . '" from ' . $item['status'] . ' to ' . $status, (int) $item['id']);
            flash('success', 'Status of "' . $item['title'] . '" changed to ' . $status . '.');
        }
    }

    if (input('action') === 'delete') {
        // Claims on the item are deleted by ON DELETE CASCADE; the photo file we remove ourselves.
        query('DELETE FROM items WHERE id = ?', [$item['id']]);
        delete_photo($item['photo']);
        log_activity('Deleted ' . $item['type'] . ' item #' . $item['id'] . ' "' . $item['title'] . '"');
        flash('success', 'Item "' . $item['title'] . '" was deleted.');
    }

    redirect('admin/items.php', array_filter(['type' => $_GET['type'] ?? '', 'status' => $_GET['status'] ?? '', 'q' => $_GET['q'] ?? '']));
}

// ---------------------------------------------------------------------
// List with simple filters
// ---------------------------------------------------------------------
$filters = [
    'type'   => in_array($_GET['type'] ?? '', ['lost', 'found'], true) ? $_GET['type'] : '',
    'status' => in_array($_GET['status'] ?? '', ITEM_STATUSES, true) ? $_GET['status'] : '',
    'q'      => input('q', '', 'get'),
];

$where  = ['1 = 1'];
$params = [];
if ($filters['type']) {
    $where[] = 'i.type = ?';
    $params[] = $filters['type'];
}
if ($filters['status']) {
    $where[] = 'i.status = ?';
    $params[] = $filters['status'];
}
if ($filters['q'] !== '') {
    $where[] = '(i.title LIKE ? OR i.description LIKE ? OR u.full_name LIKE ?)';
    array_push($params, '%' . $filters['q'] . '%', '%' . $filters['q'] . '%', '%' . $filters['q'] . '%');
}
$whereSql = implode(' AND ', $where);

$perPage    = 20;
$total      = (int) query("SELECT COUNT(*) FROM items i JOIN users u ON u.id = i.user_id WHERE $whereSql", $params)->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min(current_page(), $totalPages);
$offset     = ($page - 1) * $perPage;

$items = query("SELECT i.*, c.name AS category_name, l.name AS location_name, u.full_name AS reporter_name,
                       (SELECT COUNT(*) FROM claims cl WHERE cl.item_id = i.id AND cl.status = 'pending') AS pending_claims
                FROM items i
                JOIN categories c ON c.id = i.category_id
                JOIN locations  l ON l.id = i.location_id
                JOIN users      u ON u.id = i.user_id
                WHERE $whereSql
                ORDER BY i.created_at DESC
                LIMIT $perPage OFFSET $offset", $params)->fetchAll();

$keep = array_filter($filters);

$pageTitle = 'Manage items';
require __DIR__ . '/../../src/includes/header.php';
?>

<div class="section-head">
    <h1>Manage items</h1>
    <a class="btn btn-success" href="<?= e(url('report.php', ['type' => 'found', 'desk' => 1])) ?>">+ Log handed-in item</a>
</div>

<form method="get" class="card filters">
    <label class="grow">Search
        <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Title, description or reporter">
    </label>
    <label>Type
        <select name="type">
            <option value="">All</option>
            <option value="lost"<?= selected($filters['type'], 'lost') ?>>Lost</option>
            <option value="found"<?= selected($filters['type'], 'found') ?>>Found</option>
        </select>
    </label>
    <label>Status
        <select name="status">
            <option value="">All</option>
            <?php foreach (ITEM_STATUSES as $s): ?>
                <option value="<?= e($s) ?>"<?= selected($filters['status'], $s) ?>><?= e(ucfirst($s)) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <div class="filter-actions">
        <button class="btn btn-primary">Filter</button>
        <a class="btn btn-outline" href="<?= e(url('admin/items.php')) ?>">Reset</a>
    </div>
</form>

<p class="muted"><?= $total ?> item(s)</p>

<div class="card table-wrap">
    <table class="table">
        <thead>
            <tr><th>#</th><th>Item</th><th>Type</th><th>Reporter</th><th>Date</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><?= (int) $item['id'] ?></td>
                <td>
                    <a href="<?= e(url('item.php', ['id' => $item['id']])) ?>"><strong><?= e($item['title']) ?></strong></a>
                    <div class="meta"><?= e($item['category_name']) ?> &middot; <?= e($item['location_name']) ?>
                        <?= $item['held_at'] === 'security_office' ? ' &middot; 🏢 at Security Office' : '' ?></div>
                    <?php if ($item['pending_claims'] > 0): ?>
                        <a class="meta" href="<?= e(url('admin/claims.php', ['item' => $item['id']])) ?>">⏳ <?= (int) $item['pending_claims'] ?> pending claim(s)</a>
                    <?php endif; ?>
                </td>
                <td><?= badge($item['type']) ?></td>
                <td><?= e($item['reporter_name']) ?></td>
                <td class="nowrap"><?= e(format_date($item['event_date'])) ?></td>
                <td>
                    <form method="post" class="inline status-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="status">
                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                        <select name="status" aria-label="Status">
                            <?php foreach (ITEM_STATUSES as $s): ?>
                                <option value="<?= e($s) ?>"<?= selected($item['status'], $s) ?>><?= e(ucfirst($s)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-sm btn-outline">Set</button>
                    </form>
                </td>
                <td class="actions-cell">
                    <a class="btn btn-sm btn-outline" href="<?= e(url('report.php', ['id' => $item['id']])) ?>">Edit</a>
                    <form method="post" class="inline" data-confirm="Delete this item and all its claims permanently?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                        <button class="btn btn-sm btn-danger">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$items): ?>
            <tr><td colspan="7" class="empty">No items found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?= pagination($page, $totalPages, 'admin/items.php', $keep) ?>

<?php require __DIR__ . '/../../src/includes/footer.php'; ?>
