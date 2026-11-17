<?php
/**
 * FindIt - Home page: search, live numbers, how it works, latest reports.
 */
require_once __DIR__ . '/../src/init.php';

$stats = query('SELECT
        SUM(type = "lost")                          AS lost,
        SUM(type = "found")                         AS found,
        SUM(status = "returned" AND type = "found") AS returned
    FROM items')->fetch();

/** Latest open/matched reports of one type. */
function latest_items(string $type, int $limit): array
{
    return query('SELECT i.*, c.name AS category_name, l.name AS location_name
        FROM items i
        JOIN categories c ON c.id = i.category_id
        JOIN locations  l ON l.id = i.location_id
        WHERE i.type = ? AND i.status IN ("open", "matched")
        ORDER BY i.created_at DESC LIMIT ' . $limit, [$type])->fetchAll();
}
$found = latest_items('found', 8);
$lost  = latest_items('lost', 6);

$pageTitle = 'Campus lost and found';
require __DIR__ . '/../src/includes/header.php';
?>

<section class="home-hero">
    <div>
        <h1>Lost something on campus? <em>Someone may have already found it.</em></h1>
        <p class="lead">Search everything handed in around campus, or post what you've lost. FindIt matches lost and found
            reports for you, and the Security Office checks every claim before anything is handed over.</p>

        <form class="hero-search" method="get" action="<?= e(url('items.php')) ?>" role="search">
            <input type="hidden" name="type" value="found">
            <div class="search-input">
                <?= icon('search') ?>
                <label class="visually-hidden" for="hero-q">What did you lose?</label>
                <input type="search" id="hero-q" name="q" placeholder="e.g. ID card, keys, phone">
            </div>
            <button class="btn btn-primary" type="submit">Search found items</button>
        </form>
        <div class="hero-links">
            <span>Not there yet?</span>
            <a href="<?= e(url('report.php', ['type' => 'lost'])) ?>">Post a lost report <?= icon('arrow-right') ?></a>
            <a href="<?= e(url('report.php', ['type' => 'found'])) ?>">I found something <?= icon('arrow-right') ?></a>
        </div>
    </div>

    <aside class="hero-board" aria-labelledby="board-title">
        <h2 id="board-title">On the board right now</h2>
        <div class="hero-stats">
            <div><strong><?= (int) $stats['found'] ?></strong><span>items found</span></div>
            <div><strong><?= (int) $stats['lost'] ?></strong><span>lost reports</span></div>
            <div><strong><?= (int) $stats['returned'] ?></strong><span>back with owners</span></div>
        </div>
        <?php if ($found): ?>
            <ul class="recent-list">
                <?php foreach (array_slice($found, 0, 4) as $item): ?>
                    <li>
                        <?= item_image($item, 'thumb-sm') ?>
                        <div class="recent-list__text">
                            <a class="stretched" href="<?= e(url('item.php', ['id' => $item['id']])) ?>"><?= e($item['title']) ?></a>
                            <small>Found at <?= e($item['location_name']) ?> · <?= e(format_date($item['event_date'])) ?></small>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted small">Nothing has been handed in yet.</p>
        <?php endif; ?>
    </aside>
</section>

<section aria-labelledby="how-title">
    <h2 id="how-title" class="visually-hidden">How FindIt works</h2>
    <ol class="how">
        <li><span class="how__num">1</span><h3>Report it once</h3>
            <p>Say what it is, where you last had it and when. A photo helps, but it's optional.</p></li>
        <li><span class="how__num">2</span><h3>We look for matches</h3>
            <p>Every new report is compared on category, place, date and description. Likely matches show on your dashboard.</p></li>
        <li><span class="how__num">3</span><h3>Prove it's yours</h3>
            <p>Claim the item and describe something only the owner would know. The Security Office checks before releasing it.</p></li>
    </ol>
</section>

<section class="section" aria-labelledby="found-title">
    <?= section_head('Recently handed in', '<a href="' . e(url('items.php', ['type' => 'found'])) . '">All found items ' . icon('arrow-right') . '</a>', 'found-title') ?>
    <?php if ($found): ?>
        <div class="grid">
            <?php foreach ($found as $item) echo item_card($item); ?>
        </div>
    <?php else: ?>
        <?= empty_state('inbox', 'Nothing handed in yet', 'Found items appear here as soon as someone reports them.') ?>
    <?php endif; ?>
</section>

<section class="section" aria-labelledby="lost-title">
    <?= section_head('People are still looking for', '<a href="' . e(url('items.php', ['type' => 'lost'])) . '">All lost reports ' . icon('arrow-right') . '</a>', 'lost-title') ?>
    <?php if ($lost): ?>
        <div class="grid">
            <?php foreach ($lost as $item) echo item_card($item); ?>
        </div>
    <?php else: ?>
        <?= empty_state('search', 'No open lost reports', 'When someone posts a lost item it shows up here, so finders can recognise it.') ?>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../src/includes/footer.php'; ?>
