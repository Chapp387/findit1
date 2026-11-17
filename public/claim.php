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

$pageTitle = 'Claim item';
require __DIR__ . '/../src/includes/header.php';
?>

<div class="form-page">
    <div class="card form-card">
        <h1>Claim: <?= e($item['title']) ?></h1>

        <div class="claim-item-summary">
            <?= item_image($item, 'thumb') ?>
            <div>
                <?= badge('found') ?> <?= badge($item['status']) ?>
                <p class="meta"><?= e($item['category_name']) ?> &middot; <?= e($item['location_name']) ?> &middot;
                   found <?= e(format_date($item['event_date'])) ?></p>
            </div>
        </div>

        <div class="alert alert-info">
            Describe the item <strong>in your own words</strong>. The Security Office compares your answers with a
            secret detail recorded by the finder. False claims are logged and may be reported.
        </div>

        <?= show_errors($errors) ?>

        <form method="post" novalidate>
            <?= csrf_field() ?>
            <label>Describe your item
                <textarea name="description_of_item" rows="3" required
                          placeholder="Brand, colour, size, contents ..."><?= e($form['description_of_item']) ?></textarea>
            </label>
            <label>Identifying features
                <textarea name="identifying_features" rows="3" required
                          placeholder="Scratches, stickers, engraving, lock-screen wallpaper, what is inside ..."><?= e($form['identifying_features']) ?></textarea>
            </label>
            <label>Proof of ownership (optional)
                <textarea name="proof_details" rows="2"
                          placeholder="e.g. receipt, serial/IMEI number, photo of you with the item"><?= e($form['proof_details']) ?></textarea>
            </label>
            <?php if ($myLostItems): ?>
                <label>Link to my lost report (optional)
                    <select name="lost_item_id">
                        <option value="">-- None --</option>
                        <?php foreach ($myLostItems as $lost): ?>
                            <option value="<?= (int) $lost['id'] ?>"<?= selected($form['lost_item_id'], $lost['id']) ?>>
                                <?= e($lost['title'] . ' (lost ' . format_date($lost['event_date']) . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php endif; ?>
            <div class="form-actions">
                <button type="submit" class="btn btn-success">Submit claim</button>
                <a class="btn btn-outline" href="<?= e(url('item.php', ['id' => $item['id']])) ?>">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../src/includes/footer.php'; ?>
