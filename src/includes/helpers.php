<?php
/**
 * FindIt - General helper functions used by all pages.
 */

/* ------------------------------------------------------------------ */
/*  Output escaping                                                    */
/* ------------------------------------------------------------------ */

/**
 * Escape a value before printing it in HTML. EVERY piece of user data
 * is printed through e() to prevent Cross-Site Scripting (XSS).
 */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* ------------------------------------------------------------------ */
/*  URLs and redirects                                                 */
/* ------------------------------------------------------------------ */

/**
 * Web path of the public/ folder, e.g. "/" on Docker or "/findit/public/"
 * on XAMPP. Worked out automatically so links work in both setups.
 */
function base_url(): string
{
    static $base = null;
    if ($base === null) {
        $publicDir = str_replace('\\', '/', realpath(__DIR__ . '/../../public'));
        $scriptDir = str_replace('\\', '/', dirname(realpath($_SERVER['SCRIPT_FILENAME'])));
        // Sub-folder of public/ the current script lives in ("" or "/admin").
        $subFolder = substr($scriptDir, strlen($publicDir));
        $webDir    = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
        $base      = substr($webDir, 0, strlen($webDir) - strlen($subFolder));
        $base      = rtrim($base, '/') . '/';
    }
    return $base;
}

/** Build a link to a page inside public/, e.g. url('admin/claims.php'). */
function url(string $path = '', array $params = []): string
{
    $link = base_url() . ltrim($path, '/');
    if ($params) {
        $link .= '?' . http_build_query($params);
    }
    return $link;
}

/**
 * Navigation link. The link for the current page gets aria-current="page"
 * (screen readers announce it, and the CSS styles it as active).
 * $match lets a section stay active on sub-pages, e.g. 'admin/claim' for claim.php.
 */
function nav_link(string $path, string $label, string $iconName = '', string $extra = '', array $match = []): string
{
    $currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $isActive    = $currentPath === url($path);
    foreach ($match as $alsoActive) {
        $isActive = $isActive || $currentPath === url($alsoActive);
    }
    return '<a href="' . e(url($path)) . '"' . ($isActive ? ' aria-current="page"' : '') . '>'
         . ($iconName !== '' ? icon($iconName) : '') . '<span>' . e($label) . '</span>' . $extra . '</a>';
}

/** Send the browser to another page and stop. */
function redirect(string $path, array $params = []): void
{
    header('Location: ' . url($path, $params));
    exit;
}

/* ------------------------------------------------------------------ */
/*  Flash messages (shown once on the next page)                       */
/* ------------------------------------------------------------------ */

/** $type is one of: success, danger, warning, info */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/* ------------------------------------------------------------------ */
/*  Forms                                                              */
/* ------------------------------------------------------------------ */

/** Read a trimmed text field from $_POST (or $_GET). */
function input(string $key, string $default = '', string $source = 'post'): string
{
    $data  = $source === 'get' ? $_GET : $_POST;
    $value = $data[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

/** Return ' selected' when two values match (for <option>). */
function selected($a, $b): string
{
    return (string) $a === (string) $b ? ' selected' : '';
}

/** Return ' checked' when two values match (for radio buttons). */
function checked($a, $b): string
{
    return (string) $a === (string) $b ? ' checked' : '';
}

/** Check that a string is a real date in Y-m-d format. */
function valid_date(string $date): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

/** Print the list of validation errors above a form (uses the alert() partial). */
function show_errors(array $errors): string
{
    if (!$errors) {
        return '';
    }
    $html = '<strong>' . (count($errors) === 1 ? 'One thing needs fixing:' : count($errors) . ' things need fixing:') . '</strong><ul>';
    foreach ($errors as $error) {
        $html .= '<li>' . e($error) . '</li>';
    }
    return alert('danger', $html . '</ul>');
}

/* ------------------------------------------------------------------ */
/*  Dates                                                              */
/* ------------------------------------------------------------------ */

/** 2026-11-03 -> "3 Nov 2026" */
function format_date(?string $date): string
{
    return $date ? date('j M Y', strtotime($date)) : '-';
}

/** 2026-11-03 14:05:00 -> "3 Nov 2026, 2:05 PM" */
function format_datetime(?string $date): string
{
    return $date ? date('j M Y, g:i A', strtotime($date)) : '-';
}

/* ------------------------------------------------------------------ */
/*  Display helpers                                                    */
/* ------------------------------------------------------------------ */

/** Shorten long text for cards. */
function excerpt(string $text, int $length = 110): string
{
    $text = trim(preg_replace('/\s+/', ' ', $text));
    return mb_strlen($text) > $length ? mb_substr($text, 0, $length) . '…' : $text;
}

/* ------------------------------------------------------------------ */
/*  Pagination                                                         */
/* ------------------------------------------------------------------ */

/**
 * Page links with previous/next. $params are the current GET filters to keep.
 */
function pagination(int $page, int $totalPages, string $path, array $params = []): string
{
    if ($totalPages <= 1) {
        return '';
    }
    $link = function (int $p) use ($path, $params) {
        return e(url($path, ['page' => $p] + $params));
    };
    $html = '<nav class="pagination" aria-label="Pages">';
    $html .= $page > 1
        ? '<a href="' . $link($page - 1) . '" rel="prev">' . icon('chevron-left') . '<span>Previous</span></a>'
        : '<span class="is-disabled">' . icon('chevron-left') . '<span>Previous</span></span>';
    $html .= '<span class="pagination__pages">';
    for ($p = 1; $p <= $totalPages; $p++) {
        $html .= '<a href="' . $link($p) . '"' . ($p === $page ? ' aria-current="page"' : '') . ' aria-label="Page ' . $p . '">' . $p . '</a>';
    }
    $html .= '</span>';
    $html .= $page < $totalPages
        ? '<a href="' . $link($page + 1) . '" rel="next"><span>Next</span>' . icon('chevron-right') . '</a>'
        : '<span class="is-disabled"><span>Next</span>' . icon('chevron-right') . '</span>';
    return $html . '</nav>';
}

/** Current page number from ?page=, never below 1. */
function current_page(): int
{
    return max(1, (int) ($_GET['page'] ?? 1));
}

/* ------------------------------------------------------------------ */
/*  Lookup lists                                                       */
/* ------------------------------------------------------------------ */

function get_categories(): array
{
    return query('SELECT id, name FROM categories ORDER BY name = "Others", name')->fetchAll();
}

function get_locations(): array
{
    return query('SELECT id, name FROM locations ORDER BY name = "Other", name')->fetchAll();
}

/* ------------------------------------------------------------------ */
/*  Items                                                              */
/* ------------------------------------------------------------------ */

/**
 * Load one item with its category, location and reporter name.
 * NOTE: the row contains verification_detail - pages must decide
 * whether the current user may see it (see can_see_verification()).
 */
function find_item(int $id): ?array
{
    $item = query('SELECT i.*, c.name AS category_name, l.name AS location_name,
                          u.full_name AS reporter_name, u.email AS reporter_email, u.phone AS reporter_phone
                   FROM items i
                   JOIN categories c ON c.id = i.category_id
                   JOIN locations  l ON l.id = i.location_id
                   JOIN users      u ON u.id = i.user_id
                   WHERE i.id = ?', [$id])->fetch();
    return $item ?: null;
}

/** Only the admin and the finder (owner of a found item) may see verification_detail. */
function can_see_verification(array $item): bool
{
    $user = current_user();
    return $user !== null && ($user['role'] === 'admin' || (int) $user['id'] === (int) $item['user_id']);
}

/** Item statuses and the human-readable "held at" values. */
const ITEM_STATUSES = ['open', 'matched', 'claimed', 'returned', 'closed'];
const HELD_AT_LABELS = ['finder' => 'With the finder', 'security_office' => 'At the Security Office'];
const CONTACT_OPTIONS = ['Email', 'Phone call', 'WhatsApp / SMS', 'Through the Security Office'];

/* ------------------------------------------------------------------ */
/*  Activity log (audit trail)                                         */
/* ------------------------------------------------------------------ */

function log_activity(string $action, ?int $itemId = null, ?int $claimId = null): void
{
    $user = current_user();
    query('INSERT INTO activity_log (user_id, action, item_id, claim_id) VALUES (?, ?, ?, ?)',
          [$user['id'] ?? null, $action, $itemId, $claimId]);
}

/* ------------------------------------------------------------------ */
/*  Photo uploads                                                      */
/* ------------------------------------------------------------------ */

/**
 * Validate and save an uploaded photo.
 *
 * Returns ['file' => 'abc123.jpg'] on success, ['file' => null] when no
 * file was chosen, or ['error' => 'message'] when the upload is rejected.
 *
 * Security:
 *  - the REAL type is read from the file content with finfo (the browser's
 *    "type" and the file name can be faked);
 *  - only jpg / png / webp up to 2 MB are accepted;
 *  - the file gets a random name with our own extension, so a user can
 *    never upload "shell.php";
 *  - public/uploads/.htaccess also blocks script execution.
 */
function handle_upload(string $field): array
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['file' => null];
    }

    $file = $_FILES[$field];

    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['error' => 'The photo is too large. Maximum size is 2 MB.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return ['error' => 'The photo could not be uploaded. Please try again.'];
    }
    if ($file['size'] > UPLOAD_MAX_BYTES) {
        return ['error' => 'The photo is too large. Maximum size is 2 MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!isset(UPLOAD_ALLOWED[$mime])) {
        return ['error' => 'Only JPG, PNG and WEBP images are allowed.'];
    }

    $name = bin2hex(random_bytes(16)) . '.' . UPLOAD_ALLOWED[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        return ['error' => 'The photo could not be saved on the server (check folder permissions).'];
    }
    return ['file' => $name];
}

/** Remove an old photo from disk (used on edit/delete). */
function delete_photo(?string $name): void
{
    // basename() makes sure we only ever delete inside the uploads folder.
    if ($name && is_file(UPLOAD_DIR . basename($name))) {
        unlink(UPLOAD_DIR . basename($name));
    }
}

/**
 * After claims are rejected, an item that was only "matched" because of a
 * claim goes back to "open" if no pending/approved claim still involves it
 * (either as the found item or as the claimant's linked lost report).
 */
function refresh_item_status(?int $itemId): void
{
    if (!$itemId) {
        return;
    }
    query('UPDATE items SET status = "open"
           WHERE id = ? AND status = "matched"
             AND NOT EXISTS (SELECT 1 FROM claims
                             WHERE (item_id = ? OR lost_item_id = ?) AND status IN ("pending", "approved"))',
          [$itemId, $itemId, $itemId]);
}
