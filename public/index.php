<?php
/**
 * FindIt - Home page: short introduction, live statistics and the latest reports.
 */
require_once __DIR__ . '/../src/init.php';

$stats = query('SELECT
        SUM(type = "lost")                         AS lost,
        SUM(type = "found")                        AS found,
        SUM(status = "returned" AND type = "found") AS returned
    FROM items')->fetch();

// Latest 6 open/matched reports for each tab.
$latest = [];
foreach (['lost', 'found'] as $type) {
    $latest[$type] = query('SELECT i.*, c.name AS category_name, l.name AS location_name
        FROM items i
        JOIN categories c ON c.id = i.category_id
        JOIN locations  l ON l.id = i.location_id
        WHERE i.type = ? AND i.status IN ("open", "matched")
        ORDER BY i.created_at DESC LIMIT 6', [$type])->fetchAll();
}

$pageTitle = 'Home';
require __DIR__ . '/../src/includes/header.php';
?>

<section class="hero">
    <div>
        <h1>Lost something on campus? <span>Let's find it.</span></h1>
        <p>FindIt brings every lost and found report on campus into one place. Report an item,
           get automatic matches, and claim it safely through the Security Office.</p>
        <div class="hero-actions">
            <a class="btn btn-danger" href="<?= e(url('report.php', ['type' => 'lost'])) ?>">I lost something</a>
            <a class="btn btn-success" href="<?= e(url('report.php', ['type' => 'found'])) ?>">I found something</a>
            <a class="btn btn-outline" href="<?= e(url('items.php')) ?>">Browse items</a>
        </div>
    </div>
    <div class="hero-stats">
        <div class="stat"><strong><?= (int) $stats['lost'] ?></strong><span>Lost reports</span></div>
        <div class="stat"><strong><?= (int) $stats['found'] ?></strong><span>Found reports</span></div>
        <div class="stat"><strong><?= (int) $stats['returned'] ?></strong><span>Returned to owners</span></div>
    </div>
</section>

<section class="steps">
    <div class="step"><span>1</span><h3>Report</h3><p>Describe what you lost or found, where and when. Add a photo.</p></div>
    <div class="step"><span>2</span><h3>Match</h3><p>FindIt compares lost and found reports and suggests possible matches.</p></div>
    <div class="step"><span>3</span><h3>Claim</h3><p>Owners prove ownership; the Security Office verifies before release.</p></div>
</section>

<?php foreach (['found' => 'Recently found', 'lost' => 'Recently lost'] as $type => $heading): ?>
    <section>
        <div class="section-head">
            <h2><?= e($heading) ?></h2>
            <a href="<?= e(url('items.php', ['type' => $type])) ?>">View all &rarr;</a>
        </div>
        <?php if ($latest[$type]): ?>
            <div class="grid">
                <?php foreach ($latest[$type] as $item) echo item_card($item); ?>
            </div>
        <?php else: ?>
            <p class="empty">No <?= e($type) ?> items reported yet.</p>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<?php require __DIR__ . '/../src/includes/footer.php'; ?>
