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

$pageTitle = 'Create an account';
require __DIR__ . '/../src/includes/header.php';
?>

<div class="auth">
    <aside class="auth__aside">
        <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="FindIt home"><?= logo() ?></a>
        <h2>One account for reporting, matching and claiming.</h2>
        <ul class="auth__points">
            <li><?= icon('id-card') ?><span><strong>Use your matric or staff number</strong>It helps the Security Office confirm who you are at hand-over.</span></li>
            <li><?= icon('eye-off') ?><span><strong>Your contact details stay private</strong>They're never shown on public pages, only to the Security Office.</span></li>
            <li><?= icon('history') ?><span><strong>Everything in one place</strong>Follow your reports, matches and claims from your dashboard.</span></li>
        </ul>
        <p class="auth__note">Security Office staff accounts are set up by an existing admin, not here.</p>
    </aside>

    <div class="auth__main">
        <div>
            <h1>Create your account</h1>
            <p class="muted">For students and staff of the university. It takes about a minute.</p>
        </div>

        <?= show_errors($errors) ?>

        <form method="post" class="form" novalidate>
            <?= csrf_field() ?>
            <?= field('Full name', 'full_name',
                '<input type="text" id="full_name" name="full_name" value="' . e($form['full_name']) . '" maxlength="100" autocomplete="name" required>') ?>
            <div class="form-row">
                <?= field('Email address', 'email',
                    '<input type="email" id="email" name="email" value="' . e($form['email']) . '" maxlength="150" autocomplete="email" required>') ?>
                <?= field('Phone <span class="optional">(optional)</span>', 'phone',
                    '<input type="tel" id="phone" name="phone" value="' . e($form['phone']) . '" maxlength="20" autocomplete="tel" placeholder="080…">') ?>
            </div>
            <div class="form-row">
                <?= field('I am a', 'user_type',
                    '<select id="user_type" name="user_type">'
                    . '<option value="student"' . selected($form['user_type'], 'student') . '>Student</option>'
                    . '<option value="staff"' . selected($form['user_type'], 'staff') . '>Member of staff</option></select>') ?>
                <?= field('Matric or staff number', 'matric_or_staff_no',
                    '<input type="text" id="matric_or_staff_no" name="matric_or_staff_no" value="' . e($form['matric_or_staff_no']) . '" maxlength="30" required placeholder="e.g. CSC/2021/045">') ?>
            </div>
            <div class="form-row">
                <?= field('Password', 'password',
                    '<input type="password" id="password" name="password" minlength="6" autocomplete="new-password" required aria-describedby="password-hint">',
                    'At least 6 characters.') ?>
                <?= field('Type it again', 'password_confirm',
                    '<input type="password" id="password_confirm" name="password_confirm" minlength="6" autocomplete="new-password" required>') ?>
            </div>
            <button type="submit" class="btn btn-primary btn-lg btn-block">Create account</button>
            <p class="auth__switch">Already have an account? <a href="<?= e(url('login.php')) ?>">Log in</a></p>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../src/includes/footer.php'; ?>
