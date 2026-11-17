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

$pageTitle = 'Manage users';
require __DIR__ . '/../../src/includes/header.php';
?>

<h1>Users</h1>

<form method="get" class="card filters">
    <label class="grow">Search
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Name, email or matric/staff number">
    </label>
    <div class="filter-actions">
        <button class="btn btn-primary">Search</button>
        <a class="btn btn-outline" href="<?= e(url('admin/users.php')) ?>">Reset</a>
    </div>
</form>

<div class="card table-wrap">
    <table class="table">
        <thead><tr><th>Name</th><th>Email / Phone</th><th>Type</th><th>Role</th><th>Reports</th><th>Claims</th><th>Joined</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><strong><?= e($u['full_name']) ?></strong><div class="meta"><?= e($u['matric_or_staff_no']) ?></div></td>
                <td><?= e($u['email']) ?><div class="meta"><?= e($u['phone'] ?? '') ?></div></td>
                <td><?= badge($u['user_type']) ?></td>
                <td><?= badge($u['role']) ?></td>
                <td><?= (int) $u['item_count'] ?></td>
                <td><?= (int) $u['claim_count'] ?></td>
                <td class="nowrap"><?= e(format_date($u['created_at'])) ?></td>
                <td class="actions-cell">
                    <?php if ((int) $u['id'] === (int) $admin['id']): ?>
                        <span class="muted small">(you)</span>
                    <?php else: ?>
                        <form method="post" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="role">
                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                            <button class="btn btn-sm btn-outline"><?= $u['role'] === 'admin' ? 'Demote' : 'Make admin' ?></button>
                        </form>
                        <form method="post" class="inline" data-confirm="Delete this user and ALL their reports and claims?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                            <button class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$users): ?>
            <tr><td colspan="8" class="empty">No users found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../../src/includes/footer.php'; ?>
