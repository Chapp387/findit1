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

/** Small progress line: Sent → Checked → Collected. */
function claim_steps(string $status): string
{
    $steps = [
        ['Sent', 'done'],
        $status === 'rejected' ? ['Not approved', 'stop'] : ['Checked by Security Office', in_array($status, ['approved', 'collected'], true) ? 'done' : ''],
    ];
    if ($status !== 'rejected') {
        $steps[] = ['Collected', $status === 'collected' ? 'done' : ''];
    }
    $html = '<ol class="claim-steps" aria-label="Claim progress">';
    foreach ($steps as [$label, $state]) {
        $iconName = $state === 'done' ? 'circle-check' : ($state === 'stop' ? 'circle-x' : 'circle');
        $html .= '<li class="' . $state . '">' . icon($iconName) . e($label) . '</li>';
    }
    return $html . '</ol>';
}

require __DIR__ . '/../src/includes/header.php';
?>

<?= page_header('My claims',
    'Items you\'ve said are yours. The Security Office checks each claim before anything is handed over.',
    button_link(url('items.php', ['type' => 'found']), 'Browse found items', 'secondary', 'search')) ?>

<?php if (!$claims): ?>
    <?= empty_state('clipboard-check', 'No claims yet',
        'When you spot your item among the found items, open it and choose "Claim this item". You can follow its progress here.',
        button_link(url('items.php', ['type' => 'found']), 'Look through found items', 'primary')) ?>
<?php endif; ?>

<div class="claim-list">
    <?php foreach ($claims as $claim): ?>
        <article class="claim-row">
            <?= item_image($claim, 'thumb-sm') ?>
            <div>
                <h3><a href="<?= e(url('item.php', ['id' => $claim['item_id']])) ?>"><?= e($claim['title']) ?></a></h3>
                <p class="cell-sub">Claim #<?= (int) $claim['id'] ?> · sent <?= e(format_datetime($claim['created_at'])) ?></p>
                <?= claim_steps($claim['status']) ?>

                <?php if ($claim['status'] === 'approved'): ?>
                    <?php if ($claim['held_at'] === 'finder'): ?>
                        <?= alert('success', '<strong>Approved!</strong> The finder is keeping it for you. Contact '
                            . e($claim['finder_name']) . ' (prefers ' . e($claim['contact_preference']) . '): '
                            . e($claim['finder_email']) . ($claim['finder_phone'] ? ' · ' . e($claim['finder_phone']) : '')
                            . ', or ask the Security Office to arrange the hand-over.') ?>
                    <?php else: ?>
                        <?= alert('success', '<strong>Approved!</strong> Collect it from the Security Office in the Admin Block. Bring your ID card and quote claim #'
                            . (int) $claim['id'] . '.') ?>
                    <?php endif; ?>
                <?php elseif ($claim['status'] === 'collected'): ?>
                    <p class="hint"><?= icon('package-check') ?>Collected on <?= e(format_datetime($claim['collected_at'])) ?>. Glad it's back with you.</p>
                <?php endif; ?>

                <?php if ($claim['admin_note'] && $claim['status'] !== 'approved'): ?>
                    <p class="hint"><strong>Note from the Security Office:</strong> <?= e($claim['admin_note']) ?></p>
                <?php elseif ($claim['admin_note']): ?>
                    <p class="hint"><strong>Note:</strong> <?= e($claim['admin_note']) ?></p>
                <?php endif; ?>
            </div>
            <?= badge($claim['status']) ?>
        </article>
    <?php endforeach; ?>
</div>

<?php require __DIR__ . '/../src/includes/footer.php'; ?>
