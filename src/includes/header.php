<?php
/**
 * FindIt - Page header and top navigation.
 * Set $pageTitle before including this file.
 */
$user        = current_user();
$inAdmin     = basename(dirname($_SERVER['SCRIPT_NAME'])) === 'admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($pageTitle ?? 'Home') . ' | ' . APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🔎</text></svg>">
</head>
<body>
<header class="site-header">
    <div class="container nav-bar">
        <a class="brand" href="<?= e(url('index.php')) ?>">🔎 Find<span>It</span></a>

        <!-- Pure CSS mobile menu: the checkbox toggles the menu on small screens -->
        <input type="checkbox" id="nav-toggle" class="nav-toggle">
        <label for="nav-toggle" class="nav-toggle-label" aria-label="Open menu">☰</label>

        <nav class="main-nav">
            <?= nav_link('items.php', 'Browse') ?>
            <?php if ($user): ?>
                <?= nav_link('dashboard.php', 'Dashboard') ?>
                <?= nav_link('my-items.php', 'My Items') ?>
                <?= nav_link('my-claims.php', 'My Claims') ?>
                <?php if ($user['role'] === 'admin'): ?>
                    <?= nav_link('admin/index.php', 'Admin') ?>
                <?php endif; ?>
                <a class="btn btn-sm btn-danger-outline" href="<?= e(url('report.php', ['type' => 'lost'])) ?>">I lost something</a>
                <a class="btn btn-sm btn-success" href="<?= e(url('report.php', ['type' => 'found'])) ?>">I found something</a>
                <div class="nav-user">
                    <a href="<?= e(url('profile.php')) ?>" title="My profile">👤 <?= e(strtok($user['full_name'], ' ')) ?></a>
                    <form method="post" action="<?= e(url('logout.php')) ?>" class="inline">
                        <?= csrf_field() ?>
                        <button type="submit" class="link-button">Logout</button>
                    </form>
                </div>
            <?php else: ?>
                <?= nav_link('login.php', 'Login') ?>
                <a class="btn btn-sm btn-primary" href="<?= e(url('register.php')) ?>">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<?php if ($inAdmin): ?>
<div class="admin-bar">
    <div class="container">
        <strong>Security Office</strong>
        <?= nav_link('admin/index.php', 'Overview') ?>
        <?= nav_link('admin/items.php', 'Items') ?>
        <?= nav_link('admin/claims.php', 'Claims') ?>
        <?= nav_link('admin/users.php', 'Users') ?>
        <?= nav_link('admin/categories.php', 'Categories') ?>
        <?= nav_link('admin/locations.php', 'Locations') ?>
        <?= nav_link('admin/activity.php', 'Activity log') ?>
    </div>
</div>
<?php endif; ?>

<main class="container page">
    <?php foreach (get_flashes() as $msg): ?>
        <div class="alert alert-<?= e($msg['type']) ?>"><?= e($msg['message']) ?></div>
    <?php endforeach; ?>
