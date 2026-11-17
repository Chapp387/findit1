<?php
/**
 * FindIt - Shared admin screen for the two simple lookup tables:
 * categories and locations (add, rename, delete).
 *
 * The including page sets:
 *   $table  = 'categories' or 'locations'
 *   $label  = 'Category' or 'Location'
 *   $page   = 'admin/categories.php' or 'admin/locations.php'
 *
 * The table name cannot come from the user, but we still check it
 * against a whitelist because table names cannot be "prepared".
 */
if (!in_array($table, ['categories', 'locations'], true)) {
    exit('Invalid lookup table.');
}
$itemColumn = $table === 'categories' ? 'category_id' : 'location_id';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = input('action');
    $name   = input('name');
    $id     = (int) input('id');

    if (in_array($action, ['add', 'rename'], true)) {
        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
            flash('danger', $label . ' name must be between 2 and 60 characters.');
        } elseif (query("SELECT id FROM $table WHERE name = ? AND id <> ?", [$name, $id])->fetch()) {
            flash('danger', 'A ' . strtolower($label) . ' called "' . $name . '" already exists.');
        } elseif ($action === 'add') {
            query("INSERT INTO $table (name) VALUES (?)", [$name]);
            log_activity('Added ' . strtolower($label) . ' "' . $name . '"');
            flash('success', $label . ' "' . $name . '" added.');
        } else {
            query("UPDATE $table SET name = ? WHERE id = ?", [$name, $id]);
            log_activity('Renamed ' . strtolower($label) . ' #' . $id . ' to "' . $name . '"');
            flash('success', $label . ' renamed.');
        }
    }

    if ($action === 'delete') {
        $inUse = (int) query("SELECT COUNT(*) FROM items WHERE $itemColumn = ?", [$id])->fetchColumn();
        if ($inUse > 0) {
            flash('danger', 'This ' . strtolower($label) . ' is used by ' . $inUse . ' item(s) and cannot be deleted. Rename it instead.');
        } else {
            query("DELETE FROM $table WHERE id = ?", [$id]);
            log_activity('Deleted ' . strtolower($label) . ' #' . $id);
            flash('success', $label . ' deleted.');
        }
    }
    redirect($page);
}

$rows = query("SELECT t.id, t.name, COUNT(i.id) AS item_count
               FROM $table t LEFT JOIN items i ON i.$itemColumn = t.id
               GROUP BY t.id, t.name ORDER BY t.name")->fetchAll();

$pageTitle = $label === 'Category' ? 'Categories' : 'Locations';
$lower     = strtolower($label);
require __DIR__ . '/header.php';
?>

<?= page_header($pageTitle,
    $label === 'Category'
        ? 'The choices people see when they report an item. Rename freely; a category can only be deleted when no item uses it.'
        : 'The campus places people pick from. Rename freely; a place can only be deleted when no item uses it.',
    '', 'Security Office') ?>

<form method="post" class="toolbar">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div class="toolbar__row">
        <?= field('New ' . e($lower), 'new-name',
            '<input type="text" id="new-name" name="name" maxlength="60" required placeholder="' . ($label === 'Category' ? 'e.g. Umbrellas' : 'e.g. Medical Centre') . '">', '', 'field--search') ?>
        <div class="toolbar__actions"><button class="btn btn-primary" type="submit"><?= icon('plus') ?>Add <?= e($lower) ?></button></div>
    </div>
</form>

<div class="table-card">
    <table class="table">
        <caption class="visually-hidden"><?= e($pageTitle) ?></caption>
        <thead><tr><th scope="col">Name</th><th scope="col" class="num">Items using it</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td class="cell-primary">
                    <form method="post" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="rename">
                        <label class="visually-hidden" for="name-<?= (int) $row['id'] ?>">Name</label>
                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                        <input type="text" name="name" value="<?= e($row['name']) ?>" id="name-<?= (int) $row['id'] ?>" maxlength="60" required>
                        <button class="btn btn-sm btn-secondary" type="submit">Rename</button>
                    </form>
                </td>
                <td data-label="Items using it" class="num"><?= (int) $row['item_count'] ?></td>
                <td class="actions">
                    <?php if ($row['item_count'] > 0): ?>
                        <span class="muted small">In use</span>
                    <?php else: ?>
                        <form method="post" class="inline" data-confirm="Delete the <?= e($lower) ?> &quot;<?= e($row['name']) ?>&quot;?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                            <button class="btn btn-sm btn-danger" type="submit"><?= icon('trash-2') ?>Delete</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/footer.php'; ?>
