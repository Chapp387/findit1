<?php
/**
 * FindIt - App shell, top part: <head>, top bar and (for admin pages) the
 * Security Office sidebar. Set $pageTitle before including this file.
 * footer.php closes everything that is opened here.
 */
$user    = current_user();
$inAdmin = basename(dirname($_SERVER['SCRIPT_NAME'])) === 'admin';

// Number shown next to "Claims" in the admin sidebar.
$pendingCount = $inAdmin ? (int) query('SELECT COUNT(*) FROM claims WHERE status = "pending"')->fetchColumn() : 0;

// Initials for the account button, e.g. "Chidi Okafor" -> "CO".
$initials = '';
if ($user) {
    foreach (array_slice(preg_split('/\s+/', trim($user['full_name'])), 0, 2) as $part) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="no-js">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($pageTitle ?? 'Home') . ' · ' . APP_NAME) ?></title>
    <meta name="description" content="FindIt is the campus lost and found service: report lost or found items, see likely matches and claim your things back through the Security Office.">
    <meta name="theme-color" content="#1d5c4d">
    <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/img/favicon.svg')) ?>">
    <link rel="preload" href="<?= e(url('assets/fonts/instrument-sans-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <script>document.documentElement.className = 'js';</script>
    <script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
</head>
<body class="<?= $inAdmin ? 'is-workspace' : '' ?>">
<a class="skip-link" href="#main">Skip to content</a>

<header class="topbar">
    <div class="topbar__inner<?= $inAdmin ? ' topbar__inner--wide' : ' container' ?>">
        <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="FindIt, campus lost and found – home"><?= logo() ?></a>

        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav">
            <?= icon('menu') ?><span>Menu</span>
        </button>

        <div class="site-nav" id="site-nav">
            <nav class="primary-nav" aria-label="Main">
                <?= nav_link('items.php', 'Browse items') ?>
                <?php if ($user): ?>
                    <?= nav_link('dashboard.php', 'Dashboard') ?>
                    <?= nav_link('my-items.php', 'My reports') ?>
                    <?= nav_link('my-claims.php', 'My claims') ?>
                    <?php if ($user['role'] === 'admin'): ?>
                        <a href="<?= e(url('admin/index.php')) ?>"<?= $inAdmin ? ' aria-current="page"' : '' ?>><?= icon('shield-check') ?><span>Security Office</span></a>
                    <?php endif; ?>
                <?php endif; ?>
            </nav>

            <div class="nav-actions">
                <?php if ($user): ?>
                    <details class="menu">
                        <summary class="btn btn-primary"><?= icon('plus') ?>Report an item<?= icon('chevron-right', 'icon menu-caret') ?></summary>
                        <div class="menu__panel menu__panel--wide">
                            <a class="menu__option" href="<?= e(url('report.php', ['type' => 'lost'])) ?>">
                                <span class="menu__icon menu__icon--lost"><?= icon('search') ?></span>
                                <span><strong>I lost something</strong><small>Post it once and we'll keep checking new finds for you.</small></span>
                            </a>
                            <a class="menu__option" href="<?= e(url('report.php', ['type' => 'found'])) ?>">
                                <span class="menu__icon menu__icon--found"><?= icon('hand-heart') ?></span>
                                <span><strong>I found something</strong><small>Tell us what it is; keep one detail private for the owner.</small></span>
                            </a>
                        </div>
                    </details>

                    <details class="menu">
                        <summary class="account-button" aria-label="Your account">
                            <span class="avatar" aria-hidden="true"><?= e($initials) ?></span>
                            <span class="account-button__name"><?= e(mb_strlen($user['full_name']) <= 16 ? $user['full_name'] : strtok($user['full_name'], ' ')) ?></span>
                        </summary>
                        <div class="menu__panel">
                            <div class="menu__who">
                                <strong><?= e($user['full_name']) ?></strong>
                                <small><?= e($user['email']) ?></small>
                            </div>
                            <a class="menu__link" href="<?= e(url('profile.php')) ?>"><?= icon('user-round') ?>Profile &amp; password</a>
                            <form method="post" action="<?= e(url('logout.php')) ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="menu__link"><?= icon('log-out') ?>Log out</button>
                            </form>
                        </div>
                    </details>
                <?php else: ?>
                    <a class="btn btn-ghost" href="<?= e(url('login.php')) ?>">Log in</a>
                    <a class="btn btn-primary" href="<?= e(url('register.php')) ?>">Create account</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>

<?php if ($inAdmin): ?>
<div class="workspace">
    <aside class="side-nav">
        <p class="side-nav__title"><?= icon('building-2') ?>Security Office</p>
        <nav aria-label="Security Office">
            <?= nav_link('admin/index.php', 'Overview', 'layout-dashboard') ?>
            <?= nav_link('admin/claims.php', 'Claims', 'clipboard-check',
                         $pendingCount ? '<span class="count" aria-label="' . $pendingCount . ' pending">' . $pendingCount . '</span>' : '',
                         ['admin/claim.php']) ?>
            <?= nav_link('admin/items.php', 'Items', 'package') ?>
            <?= nav_link('admin/users.php', 'People', 'users') ?>
            <?= nav_link('admin/categories.php', 'Categories', 'tags') ?>
            <?= nav_link('admin/locations.php', 'Locations', 'map') ?>
            <?= nav_link('admin/activity.php', 'Activity log', 'history') ?>
        </nav>
        <a class="side-nav__cta" href="<?= e(url('report.php', ['type' => 'found', 'desk' => 1])) ?>"><?= icon('plus') ?>Log a handed-in item</a>
    </aside>
    <main id="main" class="workspace__main" tabindex="-1">
<?php else: ?>
    <main id="main" class="container page" tabindex="-1">
<?php endif; ?>

    <?php foreach (get_flashes() as $msg): ?>
        <?= alert($msg['type'], e($msg['message'])) ?>
    <?php endforeach; ?>
