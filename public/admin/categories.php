<?php
/**
 * FindIt - Admin: manage item categories.
 * The add/rename/delete screen is shared with locations (src/includes/lookup-admin.php).
 */
require_once __DIR__ . '/../../src/init.php';
require_admin();

$table = 'categories';
$label = 'Category';
$page  = 'admin/categories.php';
require __DIR__ . '/../../src/includes/lookup-admin.php';
