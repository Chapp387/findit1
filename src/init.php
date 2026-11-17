<?php
/**
 * FindIt - Bootstrap file.
 *
 * Every page in public/ starts with:
 *     require_once __DIR__ . '/../src/init.php';
 *
 * It loads the configuration and helper files, starts a secure session and
 * checks the CSRF token on every POST request, so no page can forget it.
 */

require_once __DIR__ . '/config.php';

ini_set('display_errors', APP_DEBUG ? '1' : '0');
error_reporting(E_ALL);

// --- Secure session cookie settings (must be set before session_start) ---
session_set_cookie_params([
    'lifetime' => 0,                       // until the browser is closed
    'path'     => '/',
    'httponly' => true,                    // JavaScript cannot read the cookie
    'samesite' => 'Lax',                   // basic protection against CSRF
    'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                  || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'), // HTTPS behind Traefik
]);
session_name('FINDITSESSID');
session_start();

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/ui.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/matching.php';

// Every POST form must carry a valid CSRF token. Checked here centrally.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
}
