<?php
/**
 * FindIt - Item detail page.
 *
 * Public information only: the reporter's contact details are never shown,
 * and verification_detail is shown ONLY to the admin and the finder.
 */
require_once __DIR__ . '/../src/init.php';

$item = find_item((int) ($_GET['id'] ?? 0));
if (!$item) {
    http_response_code(404);
    $pageTitle = 'Item not found';
    require __DIR__ . '/../src/includes/header.php';
    echo '<div class="card empty"><h1>Item not found</h1><p>This report does not exist or has been removed.</p>'
       . '<a class="btn btn-primary" href="' . e(url('items.php')) . '">Browse items</a></div>';
    require __DIR__ . '/../src/includes/footer.php';
    exit;
}

$user      = current_user();
$isOwner   = $user && (int) $user['id'] === (int) $item['user_id'];
$isActive  = in_array($item['status'], ['open', 'matched'], true);
$showMatch = $isActive;
$matches   = $showMatch ? find_matches($item, 6) : [];

// Claim-related information for found items.
$myClaim = null;
$claimCount = 0;
if ($item['type'] === 'found') {
    if ($user && !$isOwner) {
        $myClaim = query('SELECT id, status FROM claims WHERE item_id = ? AND claimant_id = ? ORDER BY id DESC LIMIT 1',
                         [$item['id'], $user['id']])->fetch();
    }
    if ($isOwner || is_admin()) {
        $claimCount = (int) query('SELECT COUNT(*) FROM claims WHERE item_id = ? AND status = "pending"', [$item['id']])->fetchColumn();
    }
}

$pageTitle = $item['title'];
require __DIR__ . '/../src/includes/header.php';
?>

<p><a href="<?= e(url('items.php', ['type' => $item['type']])) ?>">&larr; Back to <?= e($item['type']) ?> items</a></p>

<div class="item-detail card">
    <div class="item-photo">
        <?= item_image($item, 'detail-img') ?>
    </div>
    <div class="item-info">
        <div class="badges"><?= badge($item['type']) ?> <?= badge($item['status']) ?></div>
        <h1><?= e($item['title']) ?></h1>
        <p class="description"><?= nl2br(e($item['description'])) ?></p>

        <dl class="details">
            <dt>Category</dt><dd><?= e($item['category_name']) ?></dd>
            <dt><?= $item['type'] === 'lost' ? 'Last seen at' : 'Found at' ?></dt>
            <dd><?= e($item['location_name']) ?><?= $item['location_detail'] ? ' &ndash; ' . e($item['location_detail']) : '' ?></dd>
            <dt><?= $item['type'] === 'lost' ? 'Date lost' : 'Date found' ?></dt><dd><?= e(format_date($item['event_date'])) ?></dd>
            <?php if ($item['type'] === 'found'): ?>
                <dt>Currently</dt><dd><?= e(HELD_AT_LABELS[$item['held_at']] ?? '-') ?></dd>
            <?php endif; ?>
            <dt>Reported by</dt><dd><?= e(strtok($item['reporter_name'], ' ')) ?> on <?= e(format_date($item['created_at'])) ?></dd>
        </dl>

        <?php if ($item['type'] === 'found' && can_see_verification($item)): ?>
            <div class="secret">
                <strong>🔒 Hidden verification detail</strong>
                <p><?= nl2br(e($item['verification_detail'])) ?></p>
                <small>Only you<?= $isOwner ? '' : ' (admin)' ?> and the Security Office can see this.</small>
            </div>
        <?php endif; ?>

        <?php if (is_admin()): ?>
            <div class="secret admin-only">
                <strong>Reporter contact (admin only)</strong>
                <p><?= e($item['reporter_name']) ?> &middot; <?= e($item['reporter_email']) ?> &middot; <?= e($item['reporter_phone'] ?? '-') ?>
                   <br>Prefers: <?= e($item['contact_preference'] ?? '-') ?></p>
            </div>
        <?php endif; ?>

        <div class="actions">
            <?php if ($isOwner || is_admin()): ?>
                <?php if ($isActive || is_admin()): ?>
                    <a class="btn btn-outline" href="<?= e(url('report.php', ['id' => $item['id']])) ?>">Edit report</a>
                <?php endif; ?>
                <?php if ($isOwner && $isActive): ?>
                    <form method="post" action="<?= e(url('my-items.php')) ?>" class="inline" data-confirm="Close this report? It will no longer be matched.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="close">
                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                        <button class="btn btn-outline">Close report</button>
                    </form>
                <?php endif; ?>
                <?php if ($item['type'] === 'found' && $claimCount > 0): ?>
                    <span class="note"><?= $claimCount ?> pending claim(s) awaiting Security Office review.</span>
                <?php endif; ?>
                <?php if (is_admin() && $item['type'] === 'found'): ?>
                    <a class="btn btn-primary" href="<?= e(url('admin/claims.php', ['item' => $item['id']])) ?>">View claims</a>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($item['type'] === 'found' && !$isOwner): ?>
                <?php if ($myClaim && in_array($myClaim['status'], ['pending', 'approved', 'collected'], true)): ?>
                    <p class="note">You claimed this item. Status: <?= badge($myClaim['status']) ?>
                        <a href="<?= e(url('my-claims.php')) ?>">View my claims</a></p>
                <?php elseif ($isActive): ?>
                    <a class="btn btn-success" href="<?= e(url('claim.php', ['item' => $item['id']])) ?>">This is mine &ndash; claim it</a>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($item['type'] === 'lost' && !$isOwner && $isActive): ?>
                <a class="btn btn-success" href="<?= e(url('report.php', ['type' => 'found'])) ?>">I found this &ndash; report it</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($showMatch): ?>
    <section>
        <div class="section-head">
            <h2>Possible matches</h2>
            <span class="muted small">Scored on category, location, keywords and date</span>
        </div>
        <?php if ($matches): ?>
            <div class="grid">
                <?php foreach ($matches as $match) echo item_card($match); ?>
            </div>
        <?php else: ?>
            <p class="empty">No possible matches yet. New reports are compared automatically &ndash; check back later.</p>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/../src/includes/footer.php'; ?>
