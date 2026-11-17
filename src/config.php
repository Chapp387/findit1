<?php
/**
 * FindIt - Application configuration.
 *
 * Database settings are read from environment variables (set by Docker
 * Compose / Dokploy). When the variables are missing (e.g. on XAMPP/WAMP)
 * we fall back to the usual local defaults: localhost / findit / root / "".
 */

// Small helper: read an environment variable or return a default value.
function env(string $key, string $default = ''): string
{
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
}

define('DB_HOST', env('DB_HOST', 'localhost'));
define('DB_NAME', env('DB_NAME', 'findit'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', getenv('DB_PASS') === false ? '' : getenv('DB_PASS')); // empty password is valid on XAMPP
define('DB_PORT', env('DB_PORT', '3306'));

define('APP_NAME', 'FindIt');

// Photo upload rules.
define('UPLOAD_DIR', __DIR__ . '/../public/uploads/');
define('UPLOAD_MAX_BYTES', 2 * 1024 * 1024);           // 2 MB
define('UPLOAD_ALLOWED', [                               // real MIME type => file extension
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
]);

// Number of items shown per page on the browse page.
define('ITEMS_PER_PAGE', 9);

// Minimum score for an item to be shown as a "possible match".
define('MATCH_THRESHOLD', 40);

// Show detailed errors only when APP_DEBUG=1 is set.
define('APP_DEBUG', env('APP_DEBUG', '0') === '1');

date_default_timezone_set(env('APP_TIMEZONE', 'Africa/Lagos'));
