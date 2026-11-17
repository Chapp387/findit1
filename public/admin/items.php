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

$pageTitle = 'Items';

$statusFilterOptions = '<option value="">Any status</option>';
foreach (ITEM_STATUSES as $st) {
    $statusFilterOptions .= '<option value="' . e($st) . '"' . selected($filters['status'], $st) . '>' . e(ucfirst($st)) . '</option>';
}

require __DIR__ . '/../../src/includes/header.php';
?>

<?= page_header('Items',
    'Every lost and found report. Change a status when something happens off-line, or remove reports that break the rules.',
    button_link(url('report.php', ['type' => 'found', 'desk' => 1]), 'Log a handed-in item', 'primary', 'plus'),
    'Security Office') ?>

<form method="get" class="toolbar" role="search" aria-label="Filter items">
    <div class="toolbar__row">
        <div class="field field--search">
            <label for="q">Search</label>
            <div class="search-input"><?= icon('search') ?>
                <input type="search" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Title, description or reporter's name">
            </div>
        </div>
        <?= field('Type', 'type', '<select id="type" name="type"><option value="">Lost and found</option>'
            . '<option value="lost"' . selected($filters['type'], 'lost') . '>Lost only</option>'
            . '<option value="found"' . selected($filters['type'], 'found') . '>Found only</option></select>') ?>
        <?= field('Status', 'status', '<select id="status" name="status">' . $statusFilterOptions . '</select>') ?>
        <div class="toolbar__actions">
            <button class="btn btn-primary" type="submit">Filter</button>
            <?php if ($keep): ?><a class="btn btn-ghost" href="<?= e(url('admin/items.php')) ?>">Clear</a><?php endif; ?>
        </div>
    </div>
</form>

<div class="results-bar"><p><strong><?= $total ?> item<?= $total === 1 ? '' : 's' ?></strong></p></div>

<?php if (!$items): ?>
    <?= empty_state('package', 'No items match these filters', 'Try another status or clear the search.',
        button_link(url('admin/items.php'), 'Clear filters', 'secondary')) ?>
<?php else: ?>
<div class="table-card">
    <table class="table">
        <caption class="visually-hidden">All lost and found items</caption>
        <thead>
            <tr><th scope="col">Item</th><th scope="col">Type</th><th scope="col">Reported by</th><th scope="col">Date</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr>
        </thead>
        <tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td class="cell-primary">
                    <div class="cell-main">
                        <?= item_image($item, 'thumb-sm') ?>
                        <div>
                            <a href="<?= e(url('item.php', ['id' => $item['id']])) ?>"><?= e($item['title']) ?></a>
                            <span class="cell-sub">#<?= (int) $item['id'] ?> · <?= e($item['category_name']) ?> · <?= e($item['location_name']) ?><?= $item['held_at'] === 'security_office' ? ' · at the office' : '' ?></span>
                            <?php if ($item['pending_claims'] > 0): ?>
                                <a class="cell-sub" href="<?= e(url('admin/claims.php', ['item' => $item['id']])) ?>"><?= (int) $item['pending_claims'] ?> claim(s) to review</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </td>
                <td data-label="Type"><?= type_tag($item['type']) ?></td>
                <td data-label="Reported by"><?= e($item['reporter_name']) ?></td>
                <td data-label="Date" class="nowrap"><?= e(format_date($item['event_date'])) ?></td>
                <td data-label="Status">
                    <form method="post" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="status">
                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                        <label class="visually-hidden" for="status-<?= (int) $item['id'] ?>">Status of <?= e($item['title']) ?></label>
                        <select id="status-<?= (int) $item['id'] ?>" name="status">
                            <?php foreach (ITEM_STATUSES as $st): ?>
                                <option value="<?= e($st) ?>"<?= selected($item['status'], $st) ?>><?= e(ucfirst($st)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-sm btn-secondary" type="submit">Save</button>
                    </form>
                </td>
                <td class="actions">
                    <a class="btn btn-sm btn-ghost" href="<?= e(url('report.php', ['id' => $item['id']])) ?>"><?= icon('pencil') ?>Edit</a>
                    <form method="post" class="inline" data-confirm="Delete this item and all its claims? This can't be undone.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                        <button class="btn btn-sm btn-danger" type="submit"><?= icon('trash-2') ?>Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= pagination($page, $totalPages, 'admin/items.php', $keep) ?>
<?php endif; ?>

<?php require __DIR__ . '/../../src/includes/footer.php'; ?>
