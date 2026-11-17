<?php
/**
 * FindIt - Admin: manage campus locations.
 * The add/rename/delete screen is shared with categories (src/includes/lookup-admin.php).
 */
require_once __DIR__ . '/../../src/init.php';
require_admin();

$table = 'locations';
$label = 'Location';
$page  = 'admin/locations.php';
require __DIR__ . '/../../src/includes/lookup-admin.php';
