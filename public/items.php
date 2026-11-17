<?php
/**
 * FindIt - Browse and search items.
 *
 * Filters (all optional, sent with GET so results can be bookmarked):
 *   type (lost|found), q (keyword), category, location, from, to, status, page
 */
require_once __DIR__ . '/../src/init.php';

$categories = get_categories();
$locations  = get_locations();

// Read filters from the URL.
$filters = [
    'type'     => input('type', 'found', 'get') === 'lost' ? 'lost' : 'found',
    'q'        => input('q', '', 'get'),
    'category' => (int) input('category', '0', 'get'),
    'location' => (int) input('location', '0', 'get'),
    'from'     => input('from', '', 'get'),
    'to'       => input('to', '', 'get'),
    'status'   => input('status', '', 'get'),
];

// Build the WHERE clause step by step. Values always go into $params
// (prepared statement placeholders), never straight into the SQL text.
$where  = ['i.type = ?'];
$params = [$filters['type']];

if ($filters['q'] !== '') {
    $where[]  = '(i.title LIKE ? OR i.description LIKE ?)';
    $params[] = '%' . $filters['q'] . '%';
    $params[] = '%' . $filters['q'] . '%';
}
if ($filters['category'] > 0) {
    $where[]  = 'i.category_id = ?';
    $params[] = $filters['category'];
}
if ($filters['location'] > 0) {
    $where[]  = 'i.location_id = ?';
    $params[] = $filters['location'];
}
if (valid_date($filters['from'])) {
    $where[]  = 'i.event_date >= ?';
    $params[] = $filters['from'];
}
if (valid_date($filters['to'])) {
    $where[]  = 'i.event_date <= ?';
    $params[] = $filters['to'];
}
if (in_array($filters['status'], ITEM_STATUSES, true)) {
    $where[]  = 'i.status = ?';
    $params[] = $filters['status'];
} else {
    $filters['status'] = '';
    $where[] = 'i.status <> "closed"';   // closed reports are hidden unless asked for
}
$whereSql = implode(' AND ', $where);

// Count results for pagination.
$total      = (int) query("SELECT COUNT(*) FROM items i WHERE $whereSql", $params)->fetchColumn();
$totalPages = max(1, (int) ceil($total / ITEMS_PER_PAGE));
$page       = min(current_page(), $totalPages);
$offset     = ($page - 1) * ITEMS_PER_PAGE;

// LIMIT/OFFSET are integers we calculated ourselves, so they are safe to insert.
$items = query("SELECT i.id, i.type, i.title, i.event_date, i.photo, i.status, c.name AS category_name, l.name AS location_name
                FROM items i
                JOIN categories c ON c.id = i.category_id
                JOIN locations  l ON l.id = i.location_id
                WHERE $whereSql
                ORDER BY i.event_date DESC, i.id DESC
                LIMIT " . ITEMS_PER_PAGE . " OFFSET $offset", $params)->fetchAll();

// Filters to keep in links (drop empty values).
$keep = array_filter($filters, fn($v) => $v !== '' && $v !== 0);

$pageTitle = 'Browse ' . $filters['type'] . ' items';
require __DIR__ . '/../src/includes/header.php';
?>

<h1>Browse items</h1>

<div class="tabs big">
    <a href="<?= e(url('items.php', ['type' => 'found'] + $keep)) ?>" class="<?= $filters['type'] === 'found' ? 'active' : '' ?>">Found items</a>
    <a href="<?= e(url('items.php', ['type' => 'lost'] + $keep)) ?>" class="<?= $filters['type'] === 'lost' ? 'active' : '' ?>">Lost items</a>
</div>

<form method="get" class="card filters">
    <input type="hidden" name="type" value="<?= e($filters['type']) ?>">
    <label class="grow">Keyword
        <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="e.g. charger, wallet, Samsung">
    </label>
    <label>Category
        <select name="category">
            <option value="0">All</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>"<?= selected($filters['category'], $c['id']) ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Location
        <select name="location">
            <option value="0">All</option>
            <?php foreach ($locations as $l): ?>
                <option value="<?= (int) $l['id'] ?>"<?= selected($filters['location'], $l['id']) ?>><?= e($l['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>From
        <input type="date" name="from" value="<?= e($filters['from']) ?>">
    </label>
    <label>To
        <input type="date" name="to" value="<?= e($filters['to']) ?>">
    </label>
    <label>Status
        <select name="status">
            <option value="">Any (not closed)</option>
            <?php foreach (ITEM_STATUSES as $s): ?>
                <option value="<?= e($s) ?>"<?= selected($filters['status'], $s) ?>><?= e(ucfirst($s)) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <div class="filter-actions">
        <button type="submit" class="btn btn-primary">Search</button>
        <a href="<?= e(url('items.php', ['type' => $filters['type']])) ?>" class="btn btn-outline">Reset</a>
    </div>
</form>

<p class="muted"><?= $total ?> <?= e($filters['type']) ?> item<?= $total === 1 ? '' : 's' ?> found.</p>

<?php if ($items): ?>
    <div class="grid">
        <?php foreach ($items as $item) echo item_card($item); ?>
    </div>
    <?= pagination($page, $totalPages, 'items.php', $keep) ?>
<?php else: ?>
    <div class="empty card">
        <p>No items match your search.</p>
        <?php if ($filters['type'] === 'found'): ?>
            <p>Can't find your item? <a href="<?= e(url('report.php', ['type' => 'lost'])) ?>">Report it as lost</a>
               and we'll show you matches when someone finds it.</p>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../src/includes/footer.php'; ?>
