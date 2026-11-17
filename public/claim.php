<?php
/**
 * FindIt - Submit a claim for a FOUND item.
 *
 * Rules:
 *  - must be logged in and must NOT be the finder;
 *  - the item must be a found item that is still open or matched;
 *  - only one pending (or approved) claim per user per item.
 */
require_once __DIR__ . '/../src/init.php';
$user = require_login();

$item = find_item((int) ($_GET['item'] ?? 0));

// --- Can this user claim this item? ---
$problem = null;
if (!$item || $item['type'] !== 'found') {
    $problem = 'Only found items can be claimed.';
} elseif ((int) $item['user_id'] === (int) $user['id']) {
    $problem = 'You reported this item as found, so you cannot claim it.';
} elseif (!in_array($item['status'], ['open', 'matched'], true)) {
    $problem = 'This item is no longer available for claims (status: ' . $item['status'] . ').';
} elseif (query('SELECT id FROM claims WHERE item_id = ? AND claimant_id = ? AND status IN ("pending", "approved")',
                [$item['id'], $user['id']])->fetch()) {
    $problem = 'You already have a claim for this item. Please wait for the Security Office to review it.';
}
if ($problem) {
    flash('warning', $problem);
    redirect($item ? 'item.php' : 'items.php', $item ? ['id' => $item['id']] : []);
}

// The claimant's own active lost reports, so they can link one.
$myLostItems = query('SELECT id, title, event_date FROM items
                      WHERE user_id = ? AND type = "lost" AND status IN ("open", "matched")
                      ORDER BY created_at DESC', [$user['id']])->fetchAll();
$myLostIds = array_map('intval', array_column($myLostItems, 'id'));

$errors = [];
$form   = ['description_of_item' => '', 'identifying_features' => '', 'proof_details' => '', 'lost_item_id' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $key => $value) {
        $form[$key] = input($key);
    }

    if (mb_strlen($form['description_of_item']) < 10) {
        $errors[] = 'Describe the item in at least 10 characters.';
    }
    if (mb_strlen($form['identifying_features']) < 5) {
        $errors[] = 'Give at least one identifying feature (marks, contents, engraving, wallpaper ...).';
    }
    $lostId = (int) $form['lost_item_id'];
    if ($lostId && !in_array($lostId, $myLostIds, true)) {   // can only link your OWN lost report
        $errors[] = 'Choose one of your own lost reports.';
    }

    if (!$errors) {
        $db = db();
        $db->beginTransaction();

        query('INSERT INTO claims (item_id, claimant_id, lost_item_id, description_of_item, identifying_features, proof_details)
               VALUES (?, ?, ?, ?, ?, ?)', [
            $item['id'], $user['id'], $lostId ?: null,
            $form['description_of_item'], $form['identifying_features'], $form['proof_details'] ?: null,
        ]);
        $claimId = (int) $db->lastInsertId();

        // A claim is in progress: mark the found item (and linked lost item) as "matched".
        query('UPDATE items SET status = "matched" WHERE id = ? AND status = "open"', [$item['id']]);
        if ($lostId) {
            query('UPDATE items SET status = "matched" WHERE id = ? AND status = "open"', [$lostId]);
        }
        log_activity('Submitted claim #' . $claimId . ' for "' . $item['title'] . '"', (int) $item['id'], $claimId);

        $db->commit();

        flash('success', 'Your claim has been submitted. The Security Office will verify it and update you here.');
        redirect('my-claims.php');
    }
}

$pageTitle = 'Claim ' . $item['title'];

$lostOptions = '<option value="">No, I didn\'t post one</option>';
foreach ($myLostItems as $lost) {
    $lostOptions .= '<option value="' . (int) $lost['id'] . '"' . selected($form['lost_item_id'], $lost['id']) . '>'
                  . e($lost['title'] . ' (lost ' . format_date($lost['event_date']) . ')') . '</option>';
}

require __DIR__ . '/../src/includes/header.php';
?>

<?= page_header('Claim this item',
    'Describe it in your own words. The Security Office compares your answers with a detail the finder kept private.',
    '', '<a href="' . e(url('item.php', ['id' => $item['id']])) . '">' . icon('arrow-left') . 'Back to the item</a>') ?>

<div class="form-layout">
    <div class="form-card">
        <div class="review-summary">
            <?= item_image($item, 'thumb-sm') ?>
            <div class="review-summary__text">
                <strong><?= e($item['title']) ?></strong>
                <span class="cell-sub"><?= e($item['category_name']) ?> · found at <?= e($item['location_name']) ?> on <?= e(format_date($item['event_date'])) ?></span>
            </div>
            <?= type_tag('found') ?>
        </div>

        <?= show_errors($errors) ?>

        <form method="post" class="form" novalidate>
            <?= csrf_field() ?>
            <?= field('Describe your item', 'description_of_item',
                '<textarea id="description_of_item" name="description_of_item" rows="3" required aria-describedby="description_of_item-hint" placeholder="Brand, colour, size, what was in it…">'
                . e($form['description_of_item']) . '</textarea>',
                'Don\'t copy the public description: say it the way you would to a friend.') ?>
            <?= field('Something only the owner would know', 'identifying_features',
                '<textarea id="identifying_features" name="identifying_features" rows="3" required aria-describedby="identifying_features-hint" placeholder="A scratch or sticker, an engraving, the lock-screen picture, what\'s written inside…">'
                . e($form['identifying_features']) . '</textarea>',
                'This is the part that gets checked against the finder\'s private detail.', 'private-field') ?>
            <?= field('Proof of ownership <span class="optional">(optional)</span>', 'proof_details',
                '<textarea id="proof_details" name="proof_details" rows="2" aria-describedby="proof_details-hint" placeholder="e.g. receipt, serial or IMEI number, a photo of you with it">'
                . e($form['proof_details']) . '</textarea>',
                'Bring the proof with you when you collect the item.') ?>
            <?php if ($myLostItems): ?>
                <?= field('Did you post a lost report for it?', 'lost_item_id',
                    '<select id="lost_item_id" name="lost_item_id" aria-describedby="lost_item_id-hint">' . $lostOptions . '</select>',
                    'Linking it shows the Security Office how well the two reports match.') ?>
            <?php endif; ?>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-lg">Send claim to Security Office</button>
                <a class="btn btn-ghost" href="<?= e(url('item.php', ['id' => $item['id']])) ?>">Cancel</a>
                <p class="hint"><?= icon('shield-check') ?>False claims are logged against your account.</p>
            </div>
        </form>
    </div>

    <aside class="form-aside">
        <div class="tips">
            <h2><?= icon('clock') ?>What happens next</h2>
            <ol class="timeline">
                <li><?= icon('circle-check') ?><span><strong>You send the claim.</strong> It shows as <em>pending</em> in My claims.</span></li>
                <li><?= icon('clipboard-check') ?><span><strong>The Security Office checks it</strong> against the finder's private detail.</span></li>
                <li><?= icon('package-check') ?><span><strong>If it matches,</strong> you'll see where to collect it. Bring your ID card.</span></li>
            </ol>
        </div>
    </aside>
</div>

<?php require __DIR__ . '/../src/includes/footer.php'; ?>
