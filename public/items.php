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

$pageTitle = $filters['type'] === 'found' ? 'Found items' : 'Lost reports';
$isFound   = $filters['type'] === 'found';

// Human-readable list of the active filters, shown above the results.
$activeFilters = [];
foreach ($categories as $c) {
    if ((int) $c['id'] === $filters['category']) { $activeFilters[] = $c['name']; }
}
foreach ($locations as $l) {
    if ((int) $l['id'] === $filters['location']) { $activeFilters[] = $l['name']; }
}
if (valid_date($filters['from'])) { $activeFilters[] = 'from ' . format_date($filters['from']); }
if (valid_date($filters['to']))   { $activeFilters[] = 'to ' . format_date($filters['to']); }
if ($filters['status'] !== '')    { $activeFilters[] = ucfirst($filters['status']); }
$moreFiltersOpen = (bool) $activeFilters;

$categoryOptions = '<option value="0">All categories</option>';
foreach ($categories as $c) {
    $categoryOptions .= '<option value="' . (int) $c['id'] . '"' . selected($filters['category'], $c['id']) . '>' . e($c['name']) . '</option>';
}
$locationOptions = '<option value="0">Anywhere on campus</option>';
foreach ($locations as $l) {
    $locationOptions .= '<option value="' . (int) $l['id'] . '"' . selected($filters['location'], $l['id']) . '>' . e($l['name']) . '</option>';
}
$statusOptions = '<option value="">Any status (not closed)</option>';
foreach (ITEM_STATUSES as $st) {
    $statusOptions .= '<option value="' . e($st) . '"' . selected($filters['status'], $st) . '>' . e(ucfirst($st)) . '</option>';
}

require __DIR__ . '/../src/includes/header.php';
?>

<?= page_header(
    $isFound ? 'Found on campus' : 'Lost on campus',
    $isFound ? 'Things people have found and reported. If one is yours, open it and claim it.'
             : 'Things people are looking for. Recognise one? Report it as found and the owner will see it.',
    $isFound ? button_link(url('report.php', ['type' => 'lost']), 'Post a lost report', 'secondary', 'plus')
             : button_link(url('report.php', ['type' => 'found']), 'I found something', 'secondary', 'plus')
) ?>

<nav class="segmented segmented--spaced" aria-label="Item type">
    <a href="<?= e(url('items.php', ['type' => 'found'] + $keep)) ?>"<?= $isFound ? ' aria-current="page"' : '' ?>><?= icon('hand-heart') ?>Found items</a>
    <a class="seg-lost" href="<?= e(url('items.php', ['type' => 'lost'] + $keep)) ?>"<?= !$isFound ? ' aria-current="page"' : '' ?>><?= icon('search') ?>Lost reports</a>
</nav>

<form method="get" class="toolbar<?= $moreFiltersOpen ? ' is-open' : '' ?>" role="search" aria-label="Filter items">
    <input type="hidden" name="type" value="<?= e($filters['type']) ?>">
    <div class="toolbar__row">
        <div class="field field--search">
            <label for="q">Search</label>
            <div class="search-input"><?= icon('search') ?>
                <input type="search" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Try &quot;keys&quot;, &quot;ID card&quot; or a brand">
            </div>
        </div>
        <button type="button" class="btn btn-secondary toolbar__toggle" aria-expanded="<?= $moreFiltersOpen ? 'true' : 'false' ?>" aria-controls="more-filters">
            <?= icon('sliders-horizontal') ?>Filters<?= $activeFilters ? ' (' . count($activeFilters) . ')' : '' ?>
        </button>
        <div class="toolbar__more" id="more-filters">
            <?= field('Category', 'category', '<select id="category" name="category">' . $categoryOptions . '</select>') ?>
            <?= field('Place', 'location', '<select id="location" name="location">' . $locationOptions . '</select>') ?>
            <?= field('From', 'from', '<input type="date" id="from" name="from" value="' . e($filters['from']) . '">', '', 'field--date') ?>
            <?= field('To', 'to', '<input type="date" id="to" name="to" value="' . e($filters['to']) . '">', '', 'field--date') ?>
            <?= field('Status', 'status', '<select id="status" name="status">' . $statusOptions . '</select>') ?>
        </div>
        <div class="toolbar__actions">
            <button type="submit" class="btn btn-primary">Show results</button>
            <?php if (count($keep) > 1): // more than just the type tab ?>
                <a href="<?= e(url('items.php', ['type' => $filters['type']])) ?>" class="btn btn-ghost">Clear</a>
            <?php endif; ?>
        </div>
    </div>
</form>

<div class="results-bar" aria-live="polite">
    <p><strong><?= $total ?> <?= e($filters['type']) ?> item<?= $total === 1 ? '' : 's' ?></strong>
        <?= $filters['q'] !== '' ? ' matching “' . e($filters['q']) . '”' : '' ?></p>
    <?php if ($activeFilters): ?>
        <div class="filter-chips"><?php foreach ($activeFilters as $f): ?><span class="filter-chip"><?= e($f) ?></span><?php endforeach; ?></div>
    <?php endif; ?>
</div>

<?php if ($items): ?>
    <div class="grid">
        <?php foreach ($items as $item) echo item_card($item); ?>
    </div>
    <?= pagination($page, $totalPages, 'items.php', $keep) ?>
<?php elseif ($isFound): ?>
    <?= empty_state('package', 'Nothing found that fits yet',
        'Try fewer words or a wider date range. If it still isn\'t here, post a lost report: we\'ll keep checking new finds and show you likely matches.',
        button_link(url('report.php', ['type' => 'lost']), 'Post a lost report', 'primary', 'plus')
        . button_link(url('items.php', ['type' => 'found']), 'Clear filters', 'secondary')) ?>
<?php else: ?>
    <?= empty_state('search', 'No lost reports match',
        'Try a different word or clear the filters to see everything people are looking for.',
        button_link(url('items.php', ['type' => 'lost']), 'Clear filters', 'secondary')) ?>
<?php endif; ?>

<?php require __DIR__ . '/../src/includes/footer.php'; ?>
