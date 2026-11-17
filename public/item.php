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
    $pageTitle = 'Report not found';
    require __DIR__ . '/../src/includes/header.php';
    echo empty_state('file-search', 'We couldn\'t find that report',
        'It may have been closed or removed by the Security Office, or the link is incomplete.',
        button_link(url('items.php'), 'Browse found items', 'primary'));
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
$isLost    = $item['type'] === 'lost';
require __DIR__ . '/../src/includes/header.php';
?>

<p class="eyebrow"><a href="<?= e(url('items.php', ['type' => $item['type']])) ?>"><?= icon('arrow-left') ?><?= $isLost ? 'Lost reports' : 'Found items' ?></a></p>

<article class="item-detail">
    <div class="item-detail__photo"><?= item_image($item) ?></div>

    <div>
        <header class="item-detail__head">
            <div class="item-detail__badges"><?= type_tag($item['type']) ?><?= badge($item['status']) ?></div>
            <h1><?= e($item['title']) ?></h1>
        </header>
        <p class="description"><?= nl2br(e($item['description'])) ?></p>

        <dl class="facts">
            <div><dt><?= icon('tags') ?>Category</dt><dd><?= e($item['category_name']) ?></dd></div>
            <div><dt><?= icon('calendar') ?><?= $isLost ? 'Date lost' : 'Date found' ?></dt><dd><?= e(format_date($item['event_date'])) ?></dd></div>
            <div><dt><?= icon('map-pin') ?><?= $isLost ? 'Last seen at' : 'Found at' ?></dt>
                <dd><?= e($item['location_name']) ?><?= $item['location_detail'] ? '<span class="cell-sub">' . e($item['location_detail']) . '</span>' : '' ?></dd></div>
            <?php if (!$isLost): ?>
                <div><dt><?= icon($item['held_at'] === 'security_office' ? 'building-2' : 'user-round') ?>Where it is now</dt><dd><?= e(HELD_AT_LABELS[$item['held_at']] ?? '-') ?></dd></div>
            <?php endif; ?>
            <div><dt><?= icon('user-round') ?>Reported by</dt><dd><?= e(strtok($item['reporter_name'], ' ')) ?>, <?= e(format_date($item['created_at'])) ?></dd></div>
        </dl>

        <?php if (!$isLost && can_see_verification($item)): ?>
            <div class="secret">
                <?= icon('lock') ?>
                <div>
                    <strong>Private detail</strong>
                    <p><?= nl2br(e($item['verification_detail'])) ?></p>
                    <small><?= $isOwner ? 'Only you and the Security Office can see this.' : 'Visible to you as Security Office staff and to the finder only.' ?></small>
                </div>
            </div>
        <?php endif; ?>

        <?php if (is_admin()): ?>
            <div class="secret secret--admin">
                <?= icon('eye') ?>
                <div>
                    <strong>Reporter's contact (Security Office only)</strong>
                    <p><?= e($item['reporter_name']) ?> · <?= e($item['reporter_email']) ?> · <?= e($item['reporter_phone'] ?? 'no phone') ?></p>
                    <small>Prefers: <?= e($item['contact_preference'] ?? '-') ?></small>
                </div>
            </div>
        <?php endif; ?>

        <?php // ---- What can the viewer do here? ---- ?>
        <?php if (!$isLost && !$isOwner): ?>
            <?php if ($myClaim && in_array($myClaim['status'], ['pending', 'approved', 'collected'], true)): ?>
                <?= alert('info', 'You\'ve claimed this item. Status: ' . badge($myClaim['status'])
                    . ' <a href="' . e(url('my-claims.php')) . '">Follow your claim</a>') ?>
            <?php elseif ($isActive): ?>
                <div class="cta-box">
                    <h2>Is this yours?</h2>
                    <p>Send a claim to the Security Office. You'll be asked to describe something only the owner would know;
                       they check it against a detail the finder kept private.</p>
                    <?= button_link(url('claim.php', ['item' => $item['id']]), 'Claim this item', 'primary', 'hand-heart', 'btn-lg') ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($isLost && !$isOwner && $isActive): ?>
            <div class="cta-box cta-box--lost">
                <h2>Have you seen this?</h2>
                <p>If you've found it, report it as found. The owner will see it in their matches straight away.</p>
                <?= button_link(url('report.php', ['type' => 'found']), 'Report it as found', 'lost', 'hand-heart') ?>
            </div>
        <?php endif; ?>

        <?php if ($isOwner || is_admin()): ?>
            <div class="owner-actions">
                <?php if ($isActive || is_admin()): ?>
                    <?= button_link(url('report.php', ['id' => $item['id']]), 'Edit report', 'secondary', 'pencil') ?>
                <?php endif; ?>
                <?php if ($isOwner && $isActive): ?>
                    <form method="post" action="<?= e(url('my-items.php')) ?>" class="inline"
                          data-confirm="Close this report? It will stop appearing in searches and matches.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="close">
                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                        <button class="btn btn-ghost" type="submit"><?= icon('archive') ?><?= $isLost ? 'I got it back – close' : 'Close report' ?></button>
                    </form>
                <?php endif; ?>
                <?php if (is_admin() && !$isLost): ?>
                    <?= button_link(url('admin/claims.php', ['item' => $item['id']]), 'Claims for this item', 'secondary', 'clipboard-check') ?>
                <?php endif; ?>
            </div>
            <?php if (!$isLost && $claimCount > 0): ?>
                <p class="hint claim-wait"><?= icon('hourglass') ?><?= $claimCount ?> claim<?= $claimCount === 1 ? ' is' : 's are' ?> waiting for the Security Office to review.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</article>

<?php if ($showMatch): ?>
    <section class="section" aria-labelledby="matches-title">
        <?= section_head('Possible matches', '<span class="muted small">Scored on category, place, shared words and dates</span>', 'matches-title') ?>
        <?php if ($matches): ?>
            <div class="match-list match-list--grid">
                <?php foreach ($matches as $match) echo match_card($match); ?>
            </div>
        <?php else: ?>
            <?= empty_state('link', 'No likely matches yet',
                $isLost ? 'Every new found item is compared with this report. Check back, or look through the found items yourself.'
                        : 'No open lost report looks like this yet. When someone posts one, it will show up here.') ?>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/../src/includes/footer.php'; ?>
