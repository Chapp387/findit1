<?php
/**
 * FindIt - Logout. Only accepts POST (with CSRF token) so a link on another
 * website cannot log users out.
 */
require_once __DIR__ . '/../src/init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION = [];
    session_regenerate_id(true);
    flash('success', 'You have been logged out.');
}
redirect('index.php');
