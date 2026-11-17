<?php
/**
 * FindIt - Report a LOST or FOUND item, or edit an existing report.
 *
 *   report.php?type=lost           new lost report
 *   report.php?type=found          new found report
 *   report.php?type=found&desk=1   (admin) log an item handed in at the Security Office desk
 *   report.php?id=5                edit report #5 (owner or admin only)
 */
require_once __DIR__ . '/../src/init.php';
$user = require_login();

$categories = get_categories();
$locations  = get_locations();

// ---------------------------------------------------------------------
// New report or edit?
// ---------------------------------------------------------------------
$editing = isset($_GET['id']);
if ($editing) {
    $item = find_item((int) $_GET['id']);

    // Ownership check: only the reporter or an admin may edit.
    if (!$item || ((int) $item['user_id'] !== (int) $user['id'] && !is_admin())) {
        flash('danger', 'You can only edit your own reports.');
        redirect('my-items.php');
    }
    // Normal users cannot edit a report once the item has been claimed/returned/closed.
    if (!is_admin() && !in_array($item['status'], ['open', 'matched'], true)) {
        flash('warning', 'This report can no longer be edited because it is ' . $item['status'] . '.');
        redirect('my-items.php');
    }
    $type = $item['type'];
    $form = $item;
} else {
    $type = ($_GET['type'] ?? '') === 'found' ? 'found' : 'lost';
    $form = [
        'title' => '', 'category_id' => '', 'description' => '', 'location_id' => '', 'location_detail' => '',
        'event_date' => date('Y-m-d'), 'contact_preference' => 'Email', 'verification_detail' => '',
        'held_at' => 'finder', 'user_id' => $user['id'], 'photo' => null,
    ];
}

// Admin logging an item handed in at the desk on behalf of someone.
$deskMode = !$editing && $type === 'found' && is_admin() && !empty($_GET['desk']);
if ($deskMode) {
    $form['held_at'] = 'security_office';
    $form['contact_preference'] = 'Through the Security Office';
    $allUsers = query('SELECT id, full_name, email FROM users ORDER BY full_name')->fetchAll();
}

// ---------------------------------------------------------------------
// Handle the submitted form
// ---------------------------------------------------------------------
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['title', 'category_id', 'description', 'location_id', 'location_detail', 'event_date', 'contact_preference'] as $key) {
        $form[$key] = input($key);
    }
    if ($type === 'found') {
        $form['verification_detail'] = input('verification_detail');
        $form['held_at']             = $deskMode ? 'security_office' : input('held_at');
    }
    if ($deskMode) {
        $form['user_id'] = (int) input('on_behalf_of');
    }

    // --- Validation ---
    if (mb_strlen($form['title']) < 3 || mb_strlen($form['title']) > 120) {
        $errors[] = 'Title must be between 3 and 120 characters.';
    }
    if (!in_array((int) $form['category_id'], array_map('intval', array_column($categories, 'id')), true)) {
        $errors[] = 'Choose a category.';
    }
    if (mb_strlen($form['description']) < 10) {
        $errors[] = 'Description must be at least 10 characters - details help matching.';
    }
    if (!in_array((int) $form['location_id'], array_map('intval', array_column($locations, 'id')), true)) {
        $errors[] = 'Choose a location.';
    }
    if (mb_strlen($form['location_detail']) > 150) {
        $errors[] = 'Location detail must be 150 characters or less.';
    }
    if (!valid_date($form['event_date'])) {
        $errors[] = 'Enter a valid date.';
    } elseif ($form['event_date'] > date('Y-m-d')) {
        $errors[] = 'The date cannot be in the future.';
    }
    if (!in_array($form['contact_preference'], CONTACT_OPTIONS, true)) {
        $errors[] = 'Choose a contact preference.';
    }
    if ($type === 'found') {
        if (mb_strlen($form['verification_detail']) < 5) {
            $errors[] = 'Add a hidden distinctive feature so the Security Office can verify the true owner.';
        }
        if (!array_key_exists($form['held_at'], HELD_AT_LABELS)) {
            $errors[] = 'Say where the item is being kept.';
        }
    }
    if ($deskMode && !query('SELECT id FROM users WHERE id = ?', [$form['user_id']])->fetch()) {
        $errors[] = 'Choose who handed the item in.';
    }

    // Photo is checked last so we do not save a file for an invalid form.
    $upload = ['file' => null];
    if (!$errors) {
        $upload = handle_upload('photo');
        if (isset($upload['error'])) {
            $errors[] = $upload['error'];
        }
    }

    if (!$errors) {
        $photo = $form['photo'] ?? null;
        if ($upload['file']) {                     // new photo replaces the old one
            delete_photo($photo);
            $photo = $upload['file'];
        } elseif ($editing && !empty($_POST['remove_photo'])) {
            delete_photo($photo);
            $photo = null;
        }

        $values = [
            $form['title'], $form['description'], (int) $form['category_id'], (int) $form['location_id'],
            $form['location_detail'] ?: null, $form['event_date'], $photo, $form['contact_preference'],
            $type === 'found' ? $form['verification_detail'] : null,
            $type === 'found' ? $form['held_at'] : null,
        ];

        if ($editing) {
            $values[] = $item['id'];
            query('UPDATE items SET title = ?, description = ?, category_id = ?, location_id = ?, location_detail = ?,
                          event_date = ?, photo = ?, contact_preference = ?, verification_detail = ?, held_at = ?
                   WHERE id = ?', $values);
            $itemId = (int) $item['id'];
            log_activity('Edited ' . $type . ' item "' . $form['title'] . '"', $itemId);
            flash('success', 'Your report has been updated.');
        } else {
            array_unshift($values, $deskMode ? $form['user_id'] : $user['id'], $type);
            query('INSERT INTO items (user_id, type, title, description, category_id, location_id, location_detail,
                                      event_date, photo, contact_preference, verification_detail, held_at)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', $values);
            $itemId = (int) db()->lastInsertId();
            log_activity(($deskMode ? 'Logged handed-in' : 'Reported ' . $type) . ' item "' . $form['title'] . '"', $itemId);
            flash('success', 'Thank you! Your ' . $type . ' report has been posted. Check the possible matches below.');
        }
        redirect('item.php', ['id' => $itemId]);
    }
}

$pageTitle = $editing ? 'Edit report' : ($deskMode ? 'Log handed-in item' : 'Report ' . $type . ' item');
require __DIR__ . '/../src/includes/header.php';
?>

<div class="form-page">
    <div class="card form-card">
        <h1><?= e($pageTitle) ?> <?= badge($type) ?></h1>
        <p class="muted">
            <?php if ($type === 'lost'): ?>
                Describe your item as clearly as you can. We will compare it with items others have found.
            <?php else: ?>
                Thank you for helping! Describe the item, but keep one distinctive detail secret &ndash;
                it will be used to check that a claimant is the real owner.
            <?php endif; ?>
        </p>

        <?php if (!$editing && !$deskMode): ?>
            <div class="tabs">
                <a href="<?= e(url('report.php', ['type' => 'lost'])) ?>" class="<?= $type === 'lost' ? 'active' : '' ?>">I lost something</a>
                <a href="<?= e(url('report.php', ['type' => 'found'])) ?>" class="<?= $type === 'found' ? 'active' : '' ?>">I found something</a>
            </div>
        <?php endif; ?>

        <?= show_errors($errors) ?>

        <form method="post" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>

            <?php if ($deskMode): ?>
                <label>Handed in by (finder)
                    <select name="on_behalf_of" required>
                        <?php foreach ($allUsers as $u): ?>
                            <option value="<?= (int) $u['id'] ?>"<?= selected($form['user_id'], $u['id']) ?>>
                                <?= e($u['full_name'] . ' (' . $u['email'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small>Choose "Security Office" if the finder has no account.</small>
                </label>
            <?php endif; ?>

            <label>Title
                <input type="text" name="title" value="<?= e($form['title']) ?>" maxlength="120"
                       placeholder="<?= $type === 'lost' ? 'e.g. Black HP laptop charger' : 'e.g. Blue Samsung phone' ?>" required>
            </label>

            <div class="form-row">
                <label>Category
                    <select name="category_id" required>
                        <option value="">-- Choose --</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"<?= selected($form['category_id'], $c['id']) ?>><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label><?= $type === 'lost' ? 'Date lost' : 'Date found' ?>
                    <input type="date" name="event_date" value="<?= e($form['event_date']) ?>" max="<?= date('Y-m-d') ?>" required>
                </label>
            </div>

            <label>Description
                <textarea name="description" rows="4" required
                          placeholder="Colour, brand, size, contents, anything that helps identify it"><?= e($form['description']) ?></textarea>
            </label>

            <div class="form-row">
                <label><?= $type === 'lost' ? 'Last seen at' : 'Found at' ?>
                    <select name="location_id" required>
                        <option value="">-- Choose --</option>
                        <?php foreach ($locations as $l): ?>
                            <option value="<?= (int) $l['id'] ?>"<?= selected($form['location_id'], $l['id']) ?>><?= e($l['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Exact spot (optional)
                    <input type="text" name="location_detail" value="<?= e($form['location_detail']) ?>" maxlength="150"
                           placeholder="e.g. 2nd floor, near the window">
                </label>
            </div>

            <?php if ($type === 'found'): ?>
                <label>Hidden verification detail 🔒
                    <textarea name="verification_detail" rows="2" required
                              placeholder="A distinctive feature only the owner would know, e.g. a scratch, engraving, wallpaper"><?= e($form['verification_detail']) ?></textarea>
                    <small>Never shown publicly. Only you and the Security Office can see it.</small>
                </label>

                <?php if (!$deskMode): ?>
                    <fieldset>
                        <legend>Where is the item now?</legend>
                        <?php foreach (HELD_AT_LABELS as $value => $label): ?>
                            <label class="radio">
                                <input type="radio" name="held_at" value="<?= e($value) ?>"<?= checked($form['held_at'], $value) ?>>
                                <?= e($value === 'finder' ? 'I am keeping it' : 'I handed it to the Security Office') ?>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>
                <?php endif; ?>
            <?php endif; ?>

            <label>Preferred contact method
                <select name="contact_preference">
                    <?php foreach (CONTACT_OPTIONS as $option): ?>
                        <option<?= selected($form['contact_preference'], $option) ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
                <small>Your contact details are never shown on public pages.</small>
            </label>

            <label>Photo (optional, JPG/PNG/WEBP, max 2 MB)
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-preview="photo-preview">
            </label>
            <img id="photo-preview" class="photo-preview" alt="Preview" hidden>

            <?php if ($editing && !empty($form['photo'])): ?>
                <div class="current-photo">
                    <img src="<?= e(url('uploads/' . $form['photo'])) ?>" alt="Current photo">
                    <label class="radio"><input type="checkbox" name="remove_photo" value="1"> Remove current photo</label>
                </div>
            <?php endif; ?>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= $editing ? 'Save changes' : 'Submit report' ?></button>
                <a class="btn btn-outline" href="<?= e(url($editing ? 'item.php' : 'dashboard.php', $editing ? ['id' => $item['id']] : [])) ?>">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../src/includes/footer.php'; ?>
