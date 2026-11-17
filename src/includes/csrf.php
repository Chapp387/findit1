<?php
/**
 * FindIt - CSRF (Cross-Site Request Forgery) protection.
 *
 * A random token is stored in the session and printed as a hidden field in
 * every POST form. When the form is submitted, src/init.php calls
 * csrf_verify() which rejects the request if the token is missing or wrong.
 * A forged request from another website cannot know the token.
 */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input to place inside every <form method="post">. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Stop the request if the submitted token does not match the session token. */
function csrf_verify(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('<h1>400 Bad Request</h1><p>Invalid or missing security token. '
           . 'Please go back, refresh the page and try again.</p>');
    }
}
