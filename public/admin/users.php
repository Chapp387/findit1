<?php
/**
 * FindIt - Admin: manage users (search, promote/demote admin, delete).
 * An admin can never demote or delete their own account.
 */
require_once __DIR__ . '/../../src/init.php';
$admin = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $target = query('SELECT id, full_name, role FROM users WHERE id = ?', [(int) input('id')])->fetch();

    if (!$target) {
        flash('danger', 'User not found.');
    } elseif ((int) $target['id'] === (int) $admin['id']) {
        flash('danger', 'You cannot change or delete your own account here.');
    } elseif (input('action') === 'role') {
        $newRole = $target['role'] === 'admin' ? 'user' : 'admin';
        query('UPDATE users SET role = ? WHERE id = ?', [$newRole, $target['id']]);
        log_activity(($newRole === 'admin' ? 'Promoted ' : 'Demoted ') . $target['full_name'] . ' to ' . $newRole);
        flash('success', $target['full_name'] . ' is now ' . ($newRole === 'admin' ? 'an admin' : 'a normal user') . '.');
    } elseif (input('action') === 'delete') {
        // Remove the user's photos from disk; their items and claims are removed by ON DELETE CASCADE.
        $photos = query('SELECT photo FROM items WHERE user_id = ? AND photo IS NOT NULL', [$target['id']])->fetchAll(PDO::FETCH_COLUMN);
        query('DELETE FROM users WHERE id = ?', [$target['id']]);
        foreach ($photos as $photo) {
            delete_photo($photo);
        }
        log_activity('Deleted user ' . $target['full_name'] . ' (#' . $target['id'] . ')');
        flash('success', 'User ' . $target['full_name'] . ' and their reports were deleted.');
    }
    redirect('admin/users.php', array_filter(['q' => $_GET['q'] ?? '']));
}

$q = input('q', '', 'get');
$params = [];
$where  = '';
if ($q !== '') {
    $where  = 'WHERE u.full_name LIKE ? OR u.email LIKE ? OR u.matric_or_staff_no LIKE ?';
    $params = ['%' . $q . '%', '%' . $q . '%', '%' . $q . '%'];
}

$users = query("SELECT u.*,
                       (SELECT COUNT(*) FROM items i  WHERE i.user_id = u.id)      AS item_count,
                       (SELECT COUNT(*) FROM claims c WHERE c.claimant_id = u.id)  AS claim_count
                FROM users u $where
                ORDER BY u.role = 'admin' DESC, u.full_name", $params)->fetchAll();

$pageTitle = 'People';
require __DIR__ . '/../../src/includes/header.php';
?>

<?= page_header('People',
    'Everyone with a FindIt account. Make someone an admin when they join the Security Office team.',
    '', 'Security Office') ?>

<form method="get" class="toolbar" role="search" aria-label="Search people">
    <div class="toolbar__row">
        <div class="field field--search">
            <label for="q">Search</label>
            <div class="search-input"><?= icon('search') ?>
                <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Name, email, matric or staff number">
            </div>
        </div>
        <div class="toolbar__actions">
            <button class="btn btn-primary" type="submit">Search</button>
            <?php if ($q !== ''): ?><a class="btn btn-ghost" href="<?= e(url('admin/users.php')) ?>">Clear</a><?php endif; ?>
        </div>
    </div>
</form>

<div class="results-bar"><p><strong><?= count($users) ?> <?= count($users) === 1 ? 'person' : 'people' ?></strong><?= $q !== '' ? ' matching “' . e($q) . '”' : '' ?></p></div>

<?php if (!$users): ?>
    <?= empty_state('users', 'Nobody matches that search', 'Check the spelling, or search by email or matric number instead.') ?>
<?php else: ?>
<div class="table-card">
    <table class="table">
        <caption class="visually-hidden">People with accounts</caption>
        <thead><tr><th scope="col">Name</th><th scope="col">Contact</th><th scope="col">Type</th><th scope="col">Role</th><th scope="col" class="num">Reports</th><th scope="col" class="num">Claims</th><th scope="col">Joined</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td class="cell-primary">
                    <div class="cell-main">
                        <span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($u['full_name'], 0, 1))) ?></span>
                        <div><strong><?= e($u['full_name']) ?></strong><span class="cell-sub"><?= e($u['matric_or_staff_no']) ?></span></div>
                    </div>
                </td>
                <td data-label="Contact"><?= e($u['email']) ?><span class="cell-sub"><?= e($u['phone'] ?? '') ?></span></td>
                <td data-label="Type"><?= badge($u['user_type']) ?></td>
                <td data-label="Role"><?= badge($u['role']) ?></td>
                <td data-label="Reports" class="num"><?= (int) $u['item_count'] ?></td>
                <td data-label="Claims" class="num"><?= (int) $u['claim_count'] ?></td>
                <td data-label="Joined" class="nowrap"><?= e(format_date($u['created_at'])) ?></td>
                <td class="actions">
                    <?php if ((int) $u['id'] === (int) $admin['id']): ?>
                        <span class="muted small">This is you</span>
                    <?php else: ?>
                        <form method="post" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="role">
                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                            <button class="btn btn-sm btn-secondary" type="submit"><?= $u['role'] === 'admin' ? 'Remove admin' : 'Make admin' ?></button>
                        </form>
                        <form method="post" class="inline" data-confirm="Delete <?= e($u['full_name']) ?> and all their reports and claims? This can't be undone.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                            <button class="btn btn-sm btn-danger" type="submit"><?= icon('trash-2') ?>Delete</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../../src/includes/footer.php'; ?>
