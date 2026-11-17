<?php
/**
 * FindIt - Registration for students and staff.
 * New accounts always get role "user"; admins cannot self-register
 * (an existing admin promotes a user from the admin panel).
 */
require_once __DIR__ . '/../src/init.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$errors = [];
$form = ['full_name' => '', 'email' => '', 'phone' => '', 'matric_or_staff_no' => '', 'user_type' => 'student'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $key => $value) {
        $form[$key] = input($key);
    }
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['password_confirm'] ?? '';

    // --- Validation ---
    if (mb_strlen($form['full_name']) < 3 || mb_strlen($form['full_name']) > 100) {
        $errors[] = 'Full name must be between 3 and 100 characters.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    } elseif (query('SELECT id FROM users WHERE email = ?', [$form['email']])->fetch()) {
        $errors[] = 'An account with this email already exists.';
    }
    if ($form['phone'] !== '' && !preg_match('/^\+?[0-9 ]{7,20}$/', $form['phone'])) {
        $errors[] = 'Phone number may only contain digits, spaces and a leading +.';
    }
    if ($form['matric_or_staff_no'] === '' || mb_strlen($form['matric_or_staff_no']) > 30) {
        $errors[] = 'Enter your matric number (students) or staff number (staff).';
    }
    if (!in_array($form['user_type'], ['student', 'staff'], true)) {
        $errors[] = 'Choose student or staff.';
    }
    if (!is_string($password) || strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }

    if (!$errors) {
        query('INSERT INTO users (full_name, email, phone, matric_or_staff_no, user_type, password_hash, role)
               VALUES (?, ?, ?, ?, ?, ?, "user")', [
            $form['full_name'], $form['email'], $form['phone'] ?: null, $form['matric_or_staff_no'],
            $form['user_type'], password_hash($password, PASSWORD_DEFAULT),
        ]);
        $newUser = ['id' => (int) db()->lastInsertId()];
        login_user($newUser);
        log_activity('Registered a new account');
        flash('success', 'Your account has been created. Welcome to FindIt!');
        redirect('dashboard.php');
    }
}

$pageTitle = 'Register';
require __DIR__ . '/../src/includes/header.php';
?>

<div class="auth-wrap single">
    <div class="card form-card">
        <h1>Create an account</h1>
        <p class="muted">For students and staff of the university.</p>
        <?= show_errors($errors) ?>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <label>Full name
                <input type="text" name="full_name" value="<?= e($form['full_name']) ?>" maxlength="100" required>
            </label>
            <div class="form-row">
                <label>Email address
                    <input type="email" name="email" value="<?= e($form['email']) ?>" maxlength="150" required>
                </label>
                <label>Phone (optional)
                    <input type="tel" name="phone" value="<?= e($form['phone']) ?>" maxlength="20">
                </label>
            </div>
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
            <div class="form-row">
                <label>Password
                    <input type="password" name="password" minlength="6" required>
                </label>
                <label>Confirm password
                    <input type="password" name="password_confirm" minlength="6" required>
                </label>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Register</button>
        </form>
        <p class="center">Already registered? <a href="<?= e(url('login.php')) ?>">Log in</a></p>
    </div>
</div>

<?php require __DIR__ . '/../src/includes/footer.php'; ?>
