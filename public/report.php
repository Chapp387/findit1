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

$pageTitle = $editing ? 'Edit report' : ($deskMode ? 'Log a handed-in item' : ($type === 'lost' ? 'Report something lost' : 'Report something found'));
$isLost    = $type === 'lost';

// Build the <option> lists once.
$categoryOptions = '<option value="">Choose a category</option>';
foreach ($categories as $c) {
    $categoryOptions .= '<option value="' . (int) $c['id'] . '"' . selected($form['category_id'], $c['id']) . '>' . e($c['name']) . '</option>';
}
$locationOptions = '<option value="">Choose a place</option>';
foreach ($locations as $l) {
    $locationOptions .= '<option value="' . (int) $l['id'] . '"' . selected($form['location_id'], $l['id']) . '>' . e($l['name']) . '</option>';
}
$contactOptions = '';
foreach (CONTACT_OPTIONS as $option) {
    $contactOptions .= '<option' . selected($form['contact_preference'], $option) . '>' . e($option) . '</option>';
}

if ($editing) {
    $lead = 'Changes are saved to the same report, and matching runs again with the new details.';
} elseif ($deskMode) {
    $lead = 'For items brought to the Security Office desk. The item is recorded as held at the office.';
} elseif ($isLost) {
    $lead = "Post it once. We'll compare it with everything that's handed in and show likely matches on your dashboard.";
} else {
    $lead = 'Thank you for handing it on. Describe it so the owner recognises it, and keep one detail private.';
}

$eyebrow = $editing
    ? '<a href="' . e(url('item.php', ['id' => $item['id']])) . '">' . icon('arrow-left') . 'Back to the report</a>'
    : ($deskMode ? '<a href="' . e(url('admin/index.php')) . '">' . icon('arrow-left') . 'Security Office</a>' : '');

require __DIR__ . '/../src/includes/header.php';
?>

<?= page_header($pageTitle, $lead, '', $eyebrow) ?>

<?php if (!$editing && !$deskMode): ?>
    <nav class="segmented segmented--spaced" aria-label="Report type">
        <a class="seg-lost" href="<?= e(url('report.php', ['type' => 'lost'])) ?>"<?= $isLost ? ' aria-current="page"' : '' ?>><?= icon('search') ?>I lost something</a>
        <a href="<?= e(url('report.php', ['type' => 'found'])) ?>"<?= !$isLost ? ' aria-current="page"' : '' ?>><?= icon('hand-heart') ?>I found something</a>
    </nav>
<?php endif; ?>

<div class="form-layout">
    <div class="form-card">
        <?= show_errors($errors) ?>

        <form method="post" enctype="multipart/form-data" class="form" novalidate>
            <?= csrf_field() ?>

            <?php if ($deskMode): ?>
                <div class="form-section">
                    <?php
                    $userOptions = '';
                    foreach ($allUsers as $u) {
                        $userOptions .= '<option value="' . (int) $u['id'] . '"' . selected($form['user_id'], $u['id']) . '>'
                                      . e($u['full_name'] . ' (' . $u['email'] . ')') . '</option>';
                    }
                    ?>
                    <?= field('Handed in by', 'on_behalf_of',
                        '<select id="on_behalf_of" name="on_behalf_of" required aria-describedby="on_behalf_of-hint">' . $userOptions . '</select>',
                        'If the finder has no account, choose "Security Office".') ?>
                </div>
            <?php endif; ?>

            <div class="form-section">
                <h2 class="form-section__title"><span class="step">1</span>What is it?</h2>
                <?= field('Short title', 'title',
                    '<input type="text" id="title" name="title" value="' . e($form['title']) . '" maxlength="120" required aria-describedby="title-hint" placeholder="'
                    . ($isLost ? 'e.g. Blue Samsung phone in a clear case' : 'e.g. Set of keys on a red ring') . '">',
                    'Colour + brand + what it is works best.') ?>
                <?= field('Category', 'category_id', '<select id="category_id" name="category_id" required>' . $categoryOptions . '</select>') ?>
                <?= field('Description', 'description',
                    '<textarea id="description" name="description" rows="4" required aria-describedby="description-hint" placeholder="Size, colour, stickers, what was inside…">'
                    . e($form['description']) . '</textarea>',
                    $isLost ? 'Anything that would help a finder recognise it.' : 'Describe it, but leave out the detail you\'ll keep private below.') ?>
            </div>

            <div class="form-section">
                <h2 class="form-section__title"><span class="step">2</span><?= $isLost ? 'Where and when did you last have it?' : 'Where and when did you find it?' ?></h2>
                <div class="form-row">
                    <?= field($isLost ? 'Last seen at' : 'Found at', 'location_id', '<select id="location_id" name="location_id" required>' . $locationOptions . '</select>') ?>
                    <?= field($isLost ? 'Date lost' : 'Date found', 'event_date',
                        '<input type="date" id="event_date" name="event_date" value="' . e($form['event_date']) . '" max="' . date('Y-m-d') . '" required>') ?>
                </div>
                <?= field('Exact spot <span class="optional">(optional)</span>', 'location_detail',
                    '<input type="text" id="location_detail" name="location_detail" value="' . e($form['location_detail']) . '" maxlength="150" placeholder="e.g. 2nd floor reading area, by the window sockets">') ?>
            </div>

            <?php if (!$isLost): ?>
                <div class="form-section">
                    <h2 class="form-section__title"><span class="step">3</span>Help the owner prove it's theirs</h2>
                    <?= field(icon('lock') . 'Private detail', 'verification_detail',
                        '<textarea id="verification_detail" name="verification_detail" rows="2" required aria-describedby="verification_detail-hint" placeholder="e.g. a crack in the top-left corner, initials inside the cover, the lock-screen picture">'
                        . e($form['verification_detail']) . '</textarea>',
                        'Only you and the Security Office will ever see this. Claimants must describe it correctly.', 'private-field') ?>

                    <?php if (!$deskMode): ?>
                        <fieldset class="fieldset">
                            <legend>Where is the item now?</legend>
                            <div class="choice-row">
                                <label class="choice"><input type="radio" name="held_at" value="finder"<?= checked($form['held_at'], 'finder') ?>>
                                    <span><strong>I'm keeping it safe</strong><span>The owner collects it from you after the claim is approved.</span></span></label>
                                <label class="choice"><input type="radio" name="held_at" value="security_office"<?= checked($form['held_at'], 'security_office') ?>>
                                    <span><strong>At the Security Office</strong><span>You've handed it in at the Admin Block desk.</span></span></label>
                            </div>
                        </fieldset>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="form-section">
                <h2 class="form-section__title"><span class="step"><?= $isLost ? 3 : 4 ?></span>Photo and contact</h2>
                <div class="field">
                    <label for="photo">Photo <span class="optional">(optional)</span></label>
                    <div class="file-drop">
                        <span class="file-drop__icon"><?= icon('camera') ?></span>
                        <span><strong>Choose a photo</strong><small id="photo-hint">JPG, PNG or WEBP, up to 2 MB. A clear photo makes it easier to recognise.</small></span>
                        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-preview="photo-preview" id="photo" aria-describedby="photo-hint">
                    </div>
                    <p class="file-note" id="photo-preview-note" aria-live="polite"></p>
                    <img id="photo-preview" class="photo-preview" alt="Preview of the chosen photo" hidden>
                    <?php if ($editing && !empty($form['photo'])): ?>
                        <div class="current-photo">
                            <img src="<?= e(url('uploads/' . $form['photo'])) ?>" alt="Current photo">
                            <label class="check"><input type="checkbox" name="remove_photo" value="1"> Remove this photo</label>
                        </div>
                    <?php endif; ?>
                </div>
                <?= field('How should the Security Office reach you?', 'contact_preference',
                    '<select id="contact_preference" name="contact_preference" aria-describedby="contact_preference-hint">' . $contactOptions . '</select>',
                    icon('eye-off') . 'Your phone and email are never shown on public pages.') ?>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-lg">
                    <?= $editing ? 'Save changes' : ($deskMode ? 'Log item' : ($isLost ? 'Post lost report' : 'Post found report')) ?>
                </button>
                <a class="btn btn-ghost" href="<?= e(url($editing ? 'item.php' : 'dashboard.php', $editing ? ['id' => $item['id']] : [])) ?>">Cancel</a>
            </div>
        </form>
    </div>

    <aside class="form-aside">
        <?php if ($isLost): ?>
            <div class="tips">
                <h2><?= icon('info') ?>Tips for a good match</h2>
                <ul>
                    <li>Use the words a finder would use: "black backpack", not "my bag".</li>
                    <li>Pick the place you <em>last</em> remember having it.</li>
                    <li>Check <a href="<?= e(url('items.php', ['type' => 'found'])) ?>">found items</a> too: it may already be in.</li>
                </ul>
            </div>
        <?php else: ?>
            <div class="tips tips--private">
                <h2><?= icon('lock') ?>Why keep a detail private?</h2>
                <ul>
                    <li>Anyone can read the public description, so it can't prove ownership.</li>
                    <li>The real owner will know the private detail; someone guessing won't.</li>
                    <li>Good examples: a scratch, an engraving, a name inside, the wallpaper.</li>
                </ul>
            </div>
            <div class="tips">
                <h2><?= icon('building-2') ?>Rather not keep it?</h2>
                <p class="muted">Hand it in at the Security Office in the Admin Block and choose "At the Security Office" above.</p>
            </div>
        <?php endif; ?>
    </aside>
</div>

<?php require __DIR__ . '/../src/includes/footer.php'; ?>
