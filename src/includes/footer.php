<?php
/** FindIt - App shell, bottom part: closes <main> and prints the footer. */
?>
    </main>
<?php if (!empty($inAdmin)): ?>
</div>
<?php endif; ?>

<footer class="site-footer">
    <div class="<?= !empty($inAdmin) ? 'topbar__inner--wide' : 'container' ?> site-footer__inner">
        <div class="site-footer__brand">
            <?= logo() ?>
            <p>The campus lost and found service. Report it once, and the Security Office helps get it back to the right person.</p>
        </div>
        <div class="site-footer__col">
            <h2>Found something?</h2>
            <p>Report it here, or hand it in at the Security Office in the Admin Block. Keep one detail to yourself so the owner can prove it's theirs.</p>
        </div>
        <div class="site-footer__col">
            <h2>Quick links</h2>
            <ul>
                <li><a href="<?= e(url('items.php')) ?>">Browse found items</a></li>
                <li><a href="<?= e(url('report.php', ['type' => 'lost'])) ?>">Report something lost</a></li>
                <li><a href="<?= e(url('report.php', ['type' => 'found'])) ?>">Report something found</a></li>
            </ul>
        </div>
    </div>
</footer>
</body>
</html>
