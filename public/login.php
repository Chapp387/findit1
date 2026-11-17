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

$pageTitle = 'Login';
require __DIR__ . '/../src/includes/header.php';
?>

<div class="auth-wrap">
    <div class="card form-card">
        <h1>Log in</h1>
        <p class="muted">Access your reports, matches and claims.</p>
        <?= show_errors($errors) ?>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <label>Email address
                <input type="email" name="email" value="<?= e($email) ?>" required autofocus>
            </label>
            <label>Password
                <input type="password" name="password" required>
            </label>
            <button type="submit" class="btn btn-primary btn-block">Log in</button>
        </form>
        <p class="center">No account yet? <a href="<?= e(url('register.php')) ?>">Register here</a></p>
    </div>

    <div class="card demo-box">
        <h3>Demo accounts</h3>
        <table>
            <tr><th>Role</th><th>Email</th><th>Password</th></tr>
            <tr><td>Admin (Security Office)</td><td><code>admin@findit.test</code></td><td><code>admin123</code></td></tr>
            <tr><td>Student</td><td><code>user@findit.test</code></td><td><code>user123</code></td></tr>
        </table>
        <p class="muted small">Other demo users (password <code>user123</code>): aisha@findit.test, tunde@findit.test, ngozi@findit.test</p>
    </div>
</div>

<?php require __DIR__ . '/../src/includes/footer.php'; ?>
