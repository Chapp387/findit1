<?php
/**
 * FindIt - Login page.
 */
require_once __DIR__ . '/../src/init.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = input('email');
    $password = $_POST['password'] ?? '';

    $user = query('SELECT id, password_hash, full_name FROM users WHERE email = ?', [$email])->fetch();

    // Same message for "no such user" and "wrong password" so attackers cannot guess emails.
    if ($user && is_string($password) && password_verify($password, $user['password_hash'])) {
        login_user($user);   // also regenerates the session id
        flash('success', 'Welcome back, ' . $user['full_name'] . '!');

        // Go back to the page the user wanted, but only if it is a local path.
        $next = $_SESSION['after_login'] ?? '';
        unset($_SESSION['after_login']);
        if ($next !== '' && str_starts_with($next, '/') && !str_starts_with($next, '//')) {
            header('Location: ' . $next);
            exit;
        }
        redirect('dashboard.php');
    }
    $errors[] = 'Incorrect email or password.';
}

$pageTitle = 'Log in';
$demoAccounts = [
    ['Security Office', 'Admin · reviews claims', 'admin@findit.test', 'admin123'],
    ['Chidi Okafor', 'Student', 'user@findit.test', 'user123'],
];
require __DIR__ . '/../src/includes/header.php';
?>

<div class="auth">
    <aside class="auth__aside">
        <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="FindIt home"><?= logo() ?></a>
        <h2>Your campus lost and found, in one place.</h2>
        <ul class="auth__points">
            <li><?= icon('search') ?><span><strong>See what's been handed in</strong>Every found item on campus, searchable by place and date.</span></li>
            <li><?= icon('link') ?><span><strong>Get likely matches</strong>Post a lost report and we'll compare it with every new find.</span></li>
            <li><?= icon('shield-check') ?><span><strong>Safe hand-over</strong>The Security Office checks each claim against a detail only the owner knows.</span></li>
        </ul>
        <p class="auth__note">Lost your password? Visit the Security Office in the Admin Block with your ID card.</p>
    </aside>

    <div class="auth__main">
        <div>
            <h1>Welcome back</h1>
            <p class="muted">Log in to follow your reports and claims.</p>
        </div>

        <?= show_errors($errors) ?>

        <form method="post" class="form" novalidate>
            <?= csrf_field() ?>
            <?= field('Email address', 'email',
                '<input type="email" id="email" name="email" value="' . e($email) . '" autocomplete="email" required autofocus>') ?>
            <?= field('Password', 'password',
                '<input type="password" id="password" name="password" autocomplete="current-password" required>') ?>
            <button type="submit" class="btn btn-primary btn-lg btn-block">Log in</button>
            <p class="auth__switch">New to FindIt? <a href="<?= e(url('register.php')) ?>">Create an account</a> with your matric or staff number.</p>
        </form>

        <section class="demo" aria-labelledby="demo-title">
            <h2 id="demo-title">Trying the demo?</h2>
            <p>Pick an account to fill in the form.</p>
            <div class="demo__list">
                <?php foreach ($demoAccounts as [$name, $role, $demoEmail, $demoPass]): ?>
                    <button type="button" class="demo__btn" data-fill-email="<?= e($demoEmail) ?>" data-fill-password="<?= e($demoPass) ?>">
                        <span class="avatar" aria-hidden="true"><?= e(mb_substr($name, 0, 1)) ?></span>
                        <span><strong><?= e($name) ?></strong><span><?= e($role) ?> · <?= e($demoEmail) ?></span></span>
                        <code><?= e($demoPass) ?></code>
                    </button>
                <?php endforeach; ?>
            </div>
            <p class="demo__more">More demo users (password <code>user123</code>): aisha@findit.test, tunde@findit.test, ngozi@findit.test</p>
        </section>
    </div>
</div>

<?php require __DIR__ . '/../src/includes/footer.php'; ?>
