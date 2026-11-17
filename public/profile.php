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

$pageTitle = 'My profile';
require __DIR__ . '/../src/includes/header.php';
?>

<h1>My profile</h1>
<p class="muted">Member since <?= e(format_date($user['created_at'])) ?> &middot;
   <?= badge($user['role'] === 'admin' ? 'admin' : $user['user_type']) ?></p>

<div class="two-col">
    <div class="card form-card">
        <h2>Personal details</h2>
        <?= show_errors($errors) ?>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="details">
            <label>Full name
                <input type="text" name="full_name" value="<?= e($form['full_name']) ?>" maxlength="100" required>
            </label>
            <label>Email address
                <input type="email" name="email" value="<?= e($form['email']) ?>" maxlength="150" required>
            </label>
            <label>Phone
                <input type="tel" name="phone" value="<?= e($form['phone']) ?>" maxlength="20">
            </label>
            <div class="form-row">
                <label>I am a
                    <select name="user_type">
                        <option value="student"<?= selected($form['user_type'], 'student') ?>>Student</option>
                        <option value="staff"<?= selected($form['user_type'], 'staff') ?>>Staff</option>
                    </select>
                </label>
                <label>Matric / Staff number
                    <input type="text" name="matric_or_staff_no" value="<?= e($form['matric_or_staff_no']) ?>" maxlength="30" required>
                </label>
            </div>
            <button type="submit" class="btn btn-primary">Save changes</button>
        </form>
    </div>

    <div class="card form-card">
        <h2>Change password</h2>
        <?= show_errors($pwErrors) ?>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <label>Current password
                <input type="password" name="current_password" required>
            </label>
            <label>New password
                <input type="password" name="new_password" minlength="6" required>
            </label>
            <label>Confirm new password
                <input type="password" name="new_password_confirm" minlength="6" required>
            </label>
            <button type="submit" class="btn btn-primary">Change password</button>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../src/includes/footer.php'; ?>
