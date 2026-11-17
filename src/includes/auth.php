<?php
/**
 * FindIt - Authentication and authorisation helpers.
 *
 * The logged-in user's id is stored in $_SESSION['user_id'].
 */

/** Returns the logged-in user's row, or null for visitors. */
function current_user(): ?array
{
    static $user = false;   // cache for this request

    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $row = query('SELECT id, full_name, email, phone, matric_or_staff_no, user_type, role, created_at
                          FROM users WHERE id = ?', [$_SESSION['user_id']])->fetch();
            $user = $row ?: null;
            if ($user === null) {
                unset($_SESSION['user_id']); // account was deleted
            }
        }
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && $user['role'] === 'admin';
}

/** Log the user in. A new session id prevents session fixation attacks. */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
}

/** Pages that need a logged-in user call this first. */
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash('warning', 'Please log in to continue.');
        // Remember where the user wanted to go (only a local path is stored).
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect('login.php');
    }
    return $user;
}

/** Every page in public/admin/ calls this first. */
function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        flash('danger', 'Access denied. That page is for the Security Office (admin) only.');
        redirect('dashboard.php');
    }
    return $user;
}
