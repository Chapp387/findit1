<?php
/**
 * FindIt - The logged-in user's claims and their status.
 */
require_once __DIR__ . '/../src/init.php';
$user = require_login();

$claims = query('SELECT cl.*, i.title, i.held_at, i.photo, i.status AS item_status, c.name AS category_name,
                        f.full_name AS finder_name, f.email AS finder_email, f.phone AS finder_phone,
                        i.contact_preference
                 FROM claims cl
                 JOIN items i      ON i.id = cl.item_id
                 JOIN categories c ON c.id = i.category_id
                 JOIN users f      ON f.id = i.user_id
                 WHERE cl.claimant_id = ?
                 ORDER BY cl.created_at DESC', [$user['id']])->fetchAll();

$pageTitle = 'My claims';
require __DIR__ . '/../src/includes/header.php';
?>

<h1>My claims</h1>
<p class="muted">Claims you made on found items. The Security Office reviews each claim before the item is released.</p>

<?php if (!$claims): ?>
    <div class="card empty">
        <p>You have not claimed any items yet.</p>
        <a class="btn btn-primary" href="<?= e(url('items.php', ['type' => 'found'])) ?>">Browse found items</a>
    </div>
<?php endif; ?>

<div class="list">
    <?php foreach ($claims as $claim): ?>
        <article class="card claim-row">
            <?= item_image($claim, 'thumb') ?>
            <div class="grow">
                <h3><a href="<?= e(url('item.php', ['id' => $claim['item_id']])) ?>"><?= e($claim['title']) ?></a></h3>
                <p class="meta">Claim #<?= (int) $claim['id'] ?> &middot; submitted <?= e(format_datetime($claim['created_at'])) ?></p>
                <?php if ($claim['admin_note']): ?>
                    <p><strong>Security Office note:</strong> <?= e($claim['admin_note']) ?></p>
                <?php endif; ?>

                <?php if ($claim['status'] === 'approved'): ?>
                    <div class="alert alert-success">
                        <strong>Approved!</strong>
                        <?php if ($claim['held_at'] === 'finder'): ?>
                            The finder is keeping the item. Contact <?= e($claim['finder_name']) ?>
                            (prefers <?= e($claim['contact_preference']) ?>):
                            <?= e($claim['finder_email']) ?><?= $claim['finder_phone'] ? ' &middot; ' . e($claim['finder_phone']) : '' ?>,
                            or collect it through the Security Office.
                        <?php else: ?>
                            Collect your item at the Security Office. Bring your ID card and quote claim #<?= (int) $claim['id'] ?>.
                        <?php endif; ?>
                    </div>
                <?php elseif ($claim['status'] === 'collected'): ?>
                    <p class="meta">Collected on <?= e(format_datetime($claim['collected_at'])) ?>. 🎉</p>
                <?php endif; ?>
            </div>
            <div><?= badge($claim['status']) ?></div>
        </article>
    <?php endforeach; ?>
</div>

<?php require __DIR__ . '/../src/includes/footer.php'; ?>
