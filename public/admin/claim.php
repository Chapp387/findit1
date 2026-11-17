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
        flash('success', 'Item marked as collected and returned to its owner. 🎉');

    } else {
        flash('warning', 'That action is not allowed for a ' . $claim['status'] . ' claim.');
    }
    redirect('admin/claim.php', ['id' => $claim['id']]);
}

$pageTitle = 'Review claim #' . $claim['id'];
require __DIR__ . '/../../src/includes/header.php';
?>

<p><a href="<?= e(url('admin/claims.php')) ?>">&larr; Back to claims queue</a></p>

<div class="section-head">
    <h1>Claim #<?= (int) $claim['id'] ?> <?= badge($claim['status']) ?></h1>
    <span class="muted">Submitted <?= e(format_datetime($claim['created_at'])) ?></span>
</div>

<div class="compare">
    <!-- Left: what the finder recorded (including the hidden detail) -->
    <section class="card">
        <h2>Found item (finder's record)</h2>
        <div class="claim-item-summary">
            <?= item_image($item, 'thumb') ?>
            <div>
                <h3><a href="<?= e(url('item.php', ['id' => $item['id']])) ?>"><?= e($item['title']) ?></a></h3>
                <?= badge($item['status']) ?>
            </div>
        </div>
        <dl class="details">
            <dt>Description</dt><dd><?= nl2br(e($item['description'])) ?></dd>
            <dt>Category</dt><dd><?= e($item['category_name']) ?></dd>
            <dt>Found at</dt><dd><?= e($item['location_name']) ?><?= $item['location_detail'] ? ' &ndash; ' . e($item['location_detail']) : '' ?></dd>
            <dt>Date found</dt><dd><?= e(format_date($item['event_date'])) ?></dd>
            <dt>Held</dt><dd><?= e(HELD_AT_LABELS[$item['held_at']] ?? '-') ?></dd>
            <dt>Finder</dt><dd><?= e($item['reporter_name']) ?> &middot; <?= e($item['reporter_email']) ?></dd>
        </dl>
        <div class="secret">
            <strong>🔒 Hidden verification detail</strong>
            <p><?= nl2br(e($item['verification_detail'] ?? '')) ?></p>
        </div>
    </section>

    <!-- Right: what the claimant says -->
    <section class="card">
        <h2>Claimant's answers</h2>
        <dl class="details">
            <dt>Claimant</dt>
            <dd><?= e($claim['claimant_name']) ?> (<?= e($claim['claimant_type']) ?>, <?= e($claim['claimant_no']) ?>)<br>
                <?= e($claim['claimant_email']) ?><?= $claim['claimant_phone'] ? ' &middot; ' . e($claim['claimant_phone']) : '' ?></dd>
            <dt>Their description</dt><dd><?= nl2br(e($claim['description_of_item'])) ?></dd>
            <dt>Identifying features</dt><dd class="highlight-box"><?= nl2br(e($claim['identifying_features'])) ?></dd>
            <dt>Proof</dt><dd><?= $claim['proof_details'] ? nl2br(e($claim['proof_details'])) : '<span class="muted">None given</span>' ?></dd>
            <dt>Linked lost report</dt>
            <dd>
                <?php if ($lostItem): ?>
                    <a href="<?= e(url('item.php', ['id' => $lostItem['id']])) ?>"><?= e($lostItem['title']) ?></a>
                    (lost <?= e(format_date($lostItem['event_date'])) ?> at <?= e($lostItem['location_name']) ?>)
                    <?php $score = match_score($lostItem, $item); ?>
                    <br><span class="match-score"><?= (int) $score['score'] ?>% match</span>
                    <span class="meta"><?= e(implode(' · ', $score['reasons'])) ?></span>
                <?php else: ?>
                    <span class="muted">None</span>
                <?php endif; ?>
            </dd>
        </dl>
    </section>
</div>

<section class="card">
    <h2>Decision</h2>
    <?php if ($claim['reviewed_at']): ?>
        <p>Reviewed by <?= e($claim['reviewer_name'] ?? 'an admin') ?> on <?= e(format_datetime($claim['reviewed_at'])) ?>.</p>
    <?php endif; ?>
    <?php if ($claim['admin_note']): ?>
        <p><strong>Note:</strong> <?= e($claim['admin_note']) ?></p>
    <?php endif; ?>
    <?php if ($claim['collected_at']): ?>
        <p>Collected on <?= e(format_datetime($claim['collected_at'])) ?>.</p>
    <?php endif; ?>

    <?php if ($claim['status'] === 'pending'): ?>
        <form method="post" class="decision-form">
            <?= csrf_field() ?>
            <label>Note to the claimant (required when rejecting)
                <textarea name="admin_note" rows="2" placeholder="e.g. Details match. Bring your ID card to the Security Office."></textarea>
            </label>
            <div class="form-actions">
                <button name="action" value="approve" class="btn btn-success">✔ Approve claim</button>
                <button name="action" value="reject" class="btn btn-danger">✖ Reject claim</button>
            </div>
            <small class="muted">Approving marks the item as claimed and automatically rejects any other pending claims for it.</small>
        </form>
    <?php elseif ($claim['status'] === 'approved'): ?>
        <form method="post" data-confirm="Confirm the owner has collected the item?">
            <?= csrf_field() ?>
            <button name="action" value="collected" class="btn btn-primary">📦 Mark as collected</button>
            <small class="muted">Use this when the owner picks the item up. The item becomes "returned".</small>
        </form>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../../src/includes/footer.php'; ?>
