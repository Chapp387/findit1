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
require __DIR__ . '/header.php';
?>

<h1><?= e($pageTitle) ?></h1>

<form method="post" class="card filters">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <label class="grow">New <?= e(strtolower($label)) ?>
        <input type="text" name="name" maxlength="60" required>
    </label>
    <div class="filter-actions"><button class="btn btn-primary">Add</button></div>
</form>

<div class="card table-wrap">
    <table class="table">
        <thead><tr><th>Name</th><th>Items</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td>
                    <form method="post" class="inline rename-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="rename">
                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                        <input type="text" name="name" value="<?= e($row['name']) ?>" maxlength="60" aria-label="Name" required>
                        <button class="btn btn-sm btn-outline">Rename</button>
                    </form>
                </td>
                <td><?= (int) $row['item_count'] ?></td>
                <td>
                    <form method="post" class="inline" data-confirm="Delete this <?= e(strtolower($label)) ?>?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                        <button class="btn btn-sm btn-danger"<?= $row['item_count'] > 0 ? ' disabled title="In use"' : '' ?>>Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/footer.php'; ?>
