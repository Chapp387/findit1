<?php
/**
 * FindIt - Admin: review one claim.
 *
 * The claimant's answers are shown side by side with the finder's hidden
 * verification_detail. The admin can:
 *   approve   -> claim approved, item "claimed", other pending claims auto-rejected
 *   reject    -> claim rejected with a note
 *   collected -> owner picked the item up: claim "collected", item "returned"
 */
require_once __DIR__ . '/../../src/init.php';
$admin = require_admin();

/** Load the claim with everything needed for the review screen. */
function load_claim(int $id): ?array
{
    $claim = query('SELECT cl.*, u.full_name AS claimant_name, u.email AS claimant_email, u.phone AS claimant_phone,
                           u.matric_or_staff_no AS claimant_no, u.user_type AS claimant_type,
                           r.full_name AS reviewer_name
                    FROM claims cl
                    JOIN users u      ON u.id = cl.claimant_id
                    LEFT JOIN users r ON r.id = cl.reviewed_by
                    WHERE cl.id = ?', [$id])->fetch();
    return $claim ?: null;
}

$claim = load_claim((int) ($_GET['id'] ?? 0));
if (!$claim) {
    flash('danger', 'Claim not found.');
    redirect('admin/claims.php');
}
$item     = find_item((int) $claim['item_id']);
$lostItem = $claim['lost_item_id'] ? find_item((int) $claim['lost_item_id']) : null;

// ---------------------------------------------------------------------
// Review actions
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = input('action');
    $note   = input('admin_note');
    $db     = db();

    if ($action === 'approve' && $claim['status'] === 'pending' && !in_array($item['status'], ['open', 'matched'], true)) {
        flash('danger', 'This item is ' . $item['status'] . ' and cannot be given to another claimant.');

    } elseif ($action === 'approve' && $claim['status'] === 'pending') {
        $db->beginTransaction();

        query('UPDATE claims SET status = "approved", admin_note = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?',
              [$note ?: 'Ownership verified. Please collect your item at the Security Office.', $admin['id'], $claim['id']]);
        query('UPDATE items SET status = "claimed" WHERE id = ?', [$claim['item_id']]);
        if ($claim['lost_item_id']) {
            query('UPDATE items SET status = "claimed" WHERE id = ?', [$claim['lost_item_id']]);
        }

        // Every other pending claim on the same item is rejected automatically.
        $others = query('SELECT id, lost_item_id FROM claims WHERE item_id = ? AND status = "pending" AND id <> ?',
                        [$claim['item_id'], $claim['id']])->fetchAll();
        query('UPDATE claims SET status = "rejected", reviewed_by = ?, reviewed_at = NOW(),
                                 admin_note = "Another claim for this item was verified and approved."
               WHERE item_id = ? AND status = "pending" AND id <> ?', [$admin['id'], $claim['item_id'], $claim['id']]);
        foreach ($others as $other) {
            refresh_item_status($other['lost_item_id'] ? (int) $other['lost_item_id'] : null);
        }

        log_activity('Approved claim #' . $claim['id'] . (count($others) ? ' (auto-rejected ' . count($others) . ' other claim(s))' : ''),
                     (int) $claim['item_id'], (int) $claim['id']);
        $db->commit();
        flash('success', 'Claim approved. The owner has been told to collect the item.');

    } elseif ($action === 'reject' && $claim['status'] === 'pending') {
        if ($note === '') {
            flash('danger', 'Please write a short note explaining why the claim is rejected.');
            redirect('admin/claim.php', ['id' => $claim['id']]);
        }
        $db->beginTransaction();
        query('UPDATE claims SET status = "rejected", admin_note = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?',
              [$note, $admin['id'], $claim['id']]);
        refresh_item_status((int) $claim['item_id']);   // back to "open" if no other active claims
        refresh_item_status($claim['lost_item_id'] ? (int) $claim['lost_item_id'] : null);
        log_activity('Rejected claim #' . $claim['id'], (int) $claim['item_id'], (int) $claim['id']);
        $db->commit();
        flash('success', 'Claim rejected.');

    } elseif ($action === 'collected' && $claim['status'] === 'approved') {
        $db->beginTransaction();
        query('UPDATE claims SET status = "collected", collected_at = NOW() WHERE id = ?', [$claim['id']]);
        query('UPDATE items SET status = "returned" WHERE id = ?', [$claim['item_id']]);
        if ($claim['lost_item_id']) {
            query('UPDATE items SET status = "returned" WHERE id = ?', [$claim['lost_item_id']]);
        }
        log_activity('Marked claim #' . $claim['id'] . ' as collected (item returned)', (int) $claim['item_id'], (int) $claim['id']);
        $db->commit();
        flash('success', 'Marked as collected. The item is back with its owner.');

    } else {
        flash('warning', 'That action is not allowed for a ' . $claim['status'] . ' claim.');
    }
    redirect('admin/claim.php', ['id' => $claim['id']]);
}

$pageTitle = 'Claim #' . $claim['id'];
require __DIR__ . '/../../src/includes/header.php';
?>

<?= page_header('Claim #' . $claim['id'] . ' for "' . $item['title'] . '"',
    'Sent ' . format_datetime($claim['created_at']) . ' by ' . $claim['claimant_name'] . '.',
    badge($claim['status']),
    '<a href="' . e(url('admin/claims.php')) . '">' . icon('arrow-left') . 'Claims queue</a>') ?>

<div class="review-summary">
    <?= item_image($item, 'thumb-sm') ?>
    <div class="review-summary__text">
        <a href="<?= e(url('item.php', ['id' => $item['id']])) ?>"><strong><?= e($item['title']) ?></strong></a>
        <span class="cell-sub"><?= e($item['category_name']) ?> · found at <?= e($item['location_name']) ?><?= $item['location_detail'] ? ' (' . e($item['location_detail']) . ')' : '' ?>
            on <?= e(format_date($item['event_date'])) ?> · <?= e(HELD_AT_LABELS[$item['held_at']] ?? '-') ?></span>
    </div>
    <?= badge($item['status']) ?>
</div>

<div class="review">
    <!-- Left: the finder's record, including the private detail -->
    <section class="review__col" aria-labelledby="finder-title">
        <div class="review__head"><?= icon('hand-heart') ?><h2 id="finder-title">What the finder recorded</h2></div>
        <div class="review__body">
            <dl>
                <div class="compare-key">
                    <dt><?= icon('lock') ?>Private detail (hidden from everyone else)</dt>
                    <dd><?= nl2br(e($item['verification_detail'] ?? '')) ?></dd>
                </div>
                <div><dt>Public description</dt><dd><?= nl2br(e($item['description'])) ?></dd></div>
                <div><dt>Finder</dt><dd><?= e($item['reporter_name']) ?> · <?= e($item['reporter_email']) ?></dd></div>
            </dl>
        </div>
    </section>

    <!-- Right: what the claimant says -->
    <section class="review__col" aria-labelledby="claimant-title">
        <div class="review__head"><?= icon('user-round') ?><h2 id="claimant-title">Claimant's answers</h2></div>
        <div class="review__body">
            <dl>
                <div class="compare-key compare-key--claim">
                    <dt><?= icon('fingerprint') ?>Identifying features they gave</dt>
                    <dd><?= nl2br(e($claim['identifying_features'])) ?></dd>
                </div>
                <div><dt>Their description</dt><dd><?= nl2br(e($claim['description_of_item'])) ?></dd></div>
                <div><dt>Proof offered</dt><dd><?= $claim['proof_details'] ? nl2br(e($claim['proof_details'])) : '<span class="muted">None given</span>' ?></dd></div>
                <div><dt>Claimant</dt>
                    <dd><?= e($claim['claimant_name']) ?> · <?= e(ucfirst($claim['claimant_type'])) ?>, <?= e($claim['claimant_no']) ?>
                        <span class="cell-sub"><?= e($claim['claimant_email']) ?><?= $claim['claimant_phone'] ? ' · ' . e($claim['claimant_phone']) : '' ?></span></dd></div>
                <div><dt>Their lost report</dt>
                    <dd>
                        <?php if ($lostItem): ?>
                            <?php $score = match_score($lostItem, $item); $pct = min(100, (int) $score['score']); ?>
                            <a href="<?= e(url('item.php', ['id' => $lostItem['id']])) ?>"><?= e($lostItem['title']) ?></a>
                            <span class="cell-sub">Lost <?= e(format_date($lostItem['event_date'])) ?> at <?= e($lostItem['location_name']) ?></span>
                            <div class="score">
                                <div class="score__head"><span class="score__label"><?= $pct ?>% match</span><span class="score__level">with this found item</span></div>
                                <div class="score__bar" role="meter" aria-label="Match score" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $pct ?>"><span style="width:<?= $pct ?>%"></span></div>
                                <p class="score__why"><?= e(implode(' · ', $score['reasons'])) ?></p>
                            </div>
                        <?php else: ?>
                            <span class="muted">They didn't link a lost report.</span>
                        <?php endif; ?>
                    </dd>
                </div>
            </dl>
        </div>
    </section>
</div>

<section class="panel decision" aria-labelledby="decision-title">
    <h2 id="decision-title">Decision</h2>
    <?php if ($claim['reviewed_at'] || $claim['admin_note'] || $claim['collected_at']): ?>
        <ul class="timeline">
            <?php if ($claim['reviewed_at']): ?>
                <li><?= icon($claim['status'] === 'rejected' ? 'circle-x' : 'badge-check') ?>
                    <span><?= $claim['status'] === 'rejected' ? 'Rejected' : 'Approved' ?> by <?= e($claim['reviewer_name'] ?? 'the Security Office') ?>, <?= e(format_datetime($claim['reviewed_at'])) ?>
                    <?php if ($claim['admin_note']): ?><br><span class="muted">Note: <?= e($claim['admin_note']) ?></span><?php endif; ?></span></li>
            <?php elseif ($claim['admin_note']): ?>
                <li><?= icon('info') ?><span>Note: <?= e($claim['admin_note']) ?></span></li>
            <?php endif; ?>
            <?php if ($claim['collected_at']): ?>
                <li><?= icon('package-check') ?><span>Collected by the owner, <?= e(format_datetime($claim['collected_at'])) ?></span></li>
            <?php endif; ?>
        </ul>
    <?php endif; ?>

    <?php if ($claim['status'] === 'pending'): ?>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <?= field('Note to the claimant', 'admin_note',
                '<textarea id="admin_note" name="admin_note" rows="2" aria-describedby="admin_note-hint" placeholder="e.g. Details match. Bring your ID card to the Security Office."></textarea>',
                'Required when rejecting: say what didn\'t match so they can try again with better details.') ?>
            <div class="form-actions">
                <button name="action" value="approve" class="btn btn-primary" type="submit"><?= icon('badge-check') ?>Approve and notify</button>
                <button name="action" value="reject" class="btn btn-danger-outline" type="submit"><?= icon('circle-x') ?>Reject claim</button>
                <p class="hint">Approving marks the item as claimed and automatically rejects any other pending claims for it.</p>
            </div>
        </form>
    <?php elseif ($claim['status'] === 'approved'): ?>
        <form method="post" data-confirm="Has the owner collected the item? This marks it as returned." class="form-actions">
            <?= csrf_field() ?>
            <button name="action" value="collected" class="btn btn-primary" type="submit"><?= icon('package-check') ?>Mark as collected</button>
            <p class="hint">Use this when the owner picks it up and you've checked their ID. The item becomes "returned".</p>
        </form>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../../src/includes/footer.php'; ?>
