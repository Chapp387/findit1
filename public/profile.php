<?php
/**
 * FindIt - Profile: edit personal details and change password.
 */
require_once __DIR__ . '/../src/init.php';
$user = require_login();

$errors   = [];
$pwErrors = [];
$form     = $user;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && input('action') === 'details') {
    foreach (['full_name', 'email', 'phone', 'matric_or_staff_no', 'user_type'] as $key) {
        $form[$key] = input($key);
    }

    if (mb_strlen($form['full_name']) < 3 || mb_strlen($form['full_name']) > 100) {
        $errors[] = 'Full name must be between 3 and 100 characters.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    } elseif (query('SELECT id FROM users WHERE email = ? AND id <> ?', [$form['email'], $user['id']])->fetch()) {
        $errors[] = 'Another account already uses this email.';
    }
    if ($form['phone'] !== '' && !preg_match('/^\+?[0-9 ]{7,20}$/', $form['phone'])) {
        $errors[] = 'Phone number may only contain digits, spaces and a leading +.';
    }
    if ($form['matric_or_staff_no'] === '' || mb_strlen($form['matric_or_staff_no']) > 30) {
        $errors[] = 'Enter your matric or staff number.';
    }
    if (!in_array($form['user_type'], ['student', 'staff'], true)) {
        $errors[] = 'Choose student or staff.';
    }

    if (!$errors) {
        query('UPDATE users SET full_name = ?, email = ?, phone = ?, matric_or_staff_no = ?, user_type = ? WHERE id = ?', [
            $form['full_name'], $form['email'], $form['phone'] ?: null, $form['matric_or_staff_no'], $form['user_type'], $user['id'],
        ]);
        flash('success', 'Your profile has been updated.');
        redirect('profile.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && input('action') === 'password') {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['new_password_confirm'] ?? '';

    $hash = query('SELECT password_hash FROM users WHERE id = ?', [$user['id']])->fetchColumn();
    if (!is_string($current) || !password_verify($current, $hash)) {
        $pwErrors[] = 'Your current password is incorrect.';
    }
    if (!is_string($new) || strlen($new) < 6) {
        $pwErrors[] = 'The new password must be at least 6 characters.';
    } elseif ($new !== $confirm) {
        $pwErrors[] = 'The new passwords do not match.';
    }

    if (!$pwErrors) {
        query('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
        session_regenerate_id(true);
        log_activity('Changed account password');
        flash('success', 'Your password has been changed.');
        redirect('profile.php');
    }
}

$pageTitle = 'Profile & password';
require __DIR__ . '/../src/includes/header.php';
?>

<?= page_header('Profile & password',
    'These details are only seen by the Security Office, to contact you and to confirm who you are at hand-over.',
    badge($user['role'] === 'admin' ? 'admin' : $user['user_type']),
    'Member since ' . e(format_date($user['created_at']))) ?>

<div class="split split--wide-left">
    <section class="form-card" aria-labelledby="details-title">
        <h2 id="details-title" class="form-section__title">Your details</h2>
        <?= show_errors($errors) ?>
        <form method="post" class="form" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="details">
            <?= field('Full name', 'full_name',
                '<input type="text" id="full_name" name="full_name" value="' . e($form['full_name']) . '" maxlength="100" autocomplete="name" required>') ?>
            <div class="form-row">
                <?= field('Email address', 'email',
                    '<input type="email" id="email" name="email" value="' . e($form['email']) . '" maxlength="150" autocomplete="email" required>') ?>
                <?= field('Phone <span class="optional">(optional)</span>', 'phone',
                    '<input type="tel" id="phone" name="phone" value="' . e($form['phone']) . '" maxlength="20" autocomplete="tel">') ?>
            </div>
            <div class="form-row">
                <?= field('I am a', 'user_type',
                    '<select id="user_type" name="user_type">'
                    . '<option value="student"' . selected($form['user_type'], 'student') . '>Student</option>'
                    . '<option value="staff"' . selected($form['user_type'], 'staff') . '>Member of staff</option></select>') ?>
                <?= field('Matric or staff number', 'matric_or_staff_no',
                    '<input type="text" id="matric_or_staff_no" name="matric_or_staff_no" value="' . e($form['matric_or_staff_no']) . '" maxlength="30" required>') ?>
            </div>
            <div class="form-actions"><button type="submit" class="btn btn-primary">Save details</button></div>
        </form>
    </section>

    <section class="form-card" aria-labelledby="password-title">
        <h2 id="password-title" class="form-section__title">Change password</h2>
        <?= show_errors($pwErrors) ?>
        <form method="post" class="form" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <?= field('Current password', 'current_password',
                '<input type="password" id="current_password" name="current_password" autocomplete="current-password" required>') ?>
            <?= field('New password', 'new_password',
                '<input type="password" id="new_password" name="new_password" minlength="6" autocomplete="new-password" required aria-describedby="new_password-hint">',
                'At least 6 characters. You\'ll stay logged in on this device.') ?>
            <?= field('Type the new password again', 'new_password_confirm',
                '<input type="password" id="new_password_confirm" name="new_password_confirm" minlength="6" autocomplete="new-password" required>') ?>
            <div class="form-actions"><button type="submit" class="btn btn-secondary">Update password</button></div>
        </form>
    </section>
</div>

<?php require __DIR__ . '/../src/includes/footer.php'; ?>
