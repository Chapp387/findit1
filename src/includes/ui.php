<?php
/**
 * FindIt - Reusable interface pieces ("partials").
 *
 * Every page builds its HTML from these small functions so that buttons,
 * badges, cards, headers and empty states look the same everywhere.
 * The visual rules behind them are described in docs/DESIGN.md.
 *
 * All functions RETURN a string of HTML; pages print it with <?= ... ?>.
 * Any user data passed in is escaped here with e().
 */

require_once __DIR__ . '/icons.php';

/* ------------------------------------------------------------------ */
/*  Icons and logo                                                     */
/* ------------------------------------------------------------------ */

/**
 * Inline SVG icon from the Lucide set (src/includes/icons.php).
 * Decorative by default (hidden from screen readers); pass $label when
 * the icon is the only thing that explains a control.
 */
function icon(string $name, string $class = 'icon', ?string $label = null): string
{
    $shapes = ICONS[$name] ?? ICONS['circle'];
    $a11y   = $label === null ? 'aria-hidden="true" focusable="false"' : 'role="img" aria-label="' . e($label) . '"';
    return '<svg class="' . e($class) . '" ' . $a11y . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" '
         . 'stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $shapes . '</svg>';
}

/** The FindIt logo: luggage-tag mark with a tick, plus the wordmark. */
function logo(bool $withWordmark = true): string
{
    $mark = '<svg class="logo-mark" aria-hidden="true" focusable="false" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">'
          . '<rect width="32" height="32" rx="8" fill="#1d5c4d"/>'
          . '<path d="M6.5 11a2 2 0 0 1 2-2h10.2a2 2 0 0 1 1.5.7l4.6 5a2 2 0 0 1 0 2.6l-4.6 5a2 2 0 0 1-1.5.7H8.5a2 2 0 0 1-2-2z" fill="#fbfaf7"/>'
          . '<circle cx="20.6" cy="16" r="1.9" fill="#f2a93b"/>'
          . '<path d="M10.2 16.1l2.3 2.3 4.1-4.6" fill="none" stroke="#1d5c4d" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>'
          . '</svg>';
    if (!$withWordmark) {
        return $mark;
    }
    return $mark . '<span class="logo-word">Find<span>It</span></span>';
}

/* ------------------------------------------------------------------ */
/*  Tags and badges (always icon + word, never colour alone)           */
/* ------------------------------------------------------------------ */

/** "Lost" or "Found" tag. */
function type_tag(string $type): string
{
    $icon  = $type === 'lost' ? 'search' : 'hand-heart';
    $label = $type === 'lost' ? 'Lost' : 'Found';
    return '<span class="tag tag-' . e($type) . '">' . icon($icon) . $label . '</span>';
}

/** Status badge for items, claims, roles and user types. */
function badge(string $value): string
{
    $icons = [
        'open' => 'circle', 'matched' => 'link', 'claimed' => 'hourglass', 'returned' => 'check-check',
        'closed' => 'archive', 'pending' => 'hourglass', 'approved' => 'badge-check', 'rejected' => 'circle-x',
        'collected' => 'package-check', 'admin' => 'shield-check', 'user' => 'user-round',
        'student' => 'book-open', 'staff' => 'building-2', 'lost' => 'search', 'found' => 'hand-heart',
    ];
    $labels = ['claimed' => 'Claimed', 'admin' => 'Admin', 'user' => 'User'];
    $label  = $labels[$value] ?? ucfirst($value);
    return '<span class="badge badge-' . e($value) . '">' . icon($icons[$value] ?? 'circle') . e($label) . '</span>';
}

/** Lucide icon name for a category (used for photo placeholders). */
function category_icon(?string $category): string
{
    $icons = [
        'Electronics' => 'laptop', 'Phones' => 'smartphone', 'ID Cards' => 'id-card', 'Documents' => 'file-text',
        'Keys' => 'key-round', 'Bags' => 'backpack', 'Wallets & Purses' => 'wallet', 'Books & Notes' => 'book-open',
        'Clothing' => 'shirt', 'Jewelry & Accessories' => 'watch',
    ];
    return $icons[$category ?? ''] ?? 'package';
}

/* ------------------------------------------------------------------ */
/*  Item pictures and cards                                            */
/* ------------------------------------------------------------------ */

/** Item photo, or a placeholder with the category icon when there is no photo. */
function item_image(array $item, string $class = 'item-media'): string
{
    if (!empty($item['photo'])) {
        return '<img class="' . e($class) . '" src="' . e(url('uploads/' . $item['photo'])) . '" alt="Photo of '
             . e($item['title']) . '" loading="lazy">';
    }
    $category = $item['category_name'] ?? 'Item';
    return '<div class="' . e($class) . ' placeholder" role="img" aria-label="No photo – ' . e($category) . '">'
         . icon(category_icon($category), 'placeholder-icon') . '<span>' . e($category) . '</span></div>';
}

/**
 * Item card for grids. Only PUBLIC fields are printed: never contact
 * details and never the verification_detail.
 */
function item_card(array $item): string
{
    $link  = e(url('item.php', ['id' => $item['id']]));
    $verb  = $item['type'] === 'lost' ? 'Lost' : 'Found';
    return '<article class="item-card item-card--' . e($item['type']) . '">'
        . '<div class="item-card__media">' . item_image($item) . type_tag($item['type']) . '</div>'
        . '<div class="item-card__body">'
        .   '<h3 class="item-card__title"><a href="' . $link . '" class="stretched">' . e($item['title']) . '</a></h3>'
        .   '<ul class="meta-list">'
        .     '<li>' . icon('map-pin') . e($item['location_name']) . '</li>'
        .     '<li>' . icon('calendar') . $verb . ' ' . e(format_date($item['event_date'])) . '</li>'
        .   '</ul>'
        .   '<div class="item-card__foot">' . badge($item['status']) . '<span class="item-card__cat">' . e($item['category_name']) . '</span></div>'
        . '</div>'
        . '</article>';
}

/** Compact "possible match" card with the score as a labelled bar. */
function match_card(array $item): string
{
    $score = (int) $item['match_score'];
    $link  = e(url('item.php', ['id' => $item['id']]));
    $level = $score >= 80 ? 'strong' : ($score >= 60 ? 'good' : 'fair');
    return '<article class="match-card">'
        . item_image($item, 'match-card__thumb')
        . '<div class="match-card__body">'
        .   '<div class="match-card__top">' . type_tag($item['type']) . badge($item['status']) . '</div>'
        .   '<h3 class="match-card__title"><a href="' . $link . '" class="stretched">' . e($item['title']) . '</a></h3>'
        .   '<p class="match-card__meta">' . e($item['location_name']) . ' · ' . e(format_date($item['event_date'])) . '</p>'
        .   '<div class="score score--' . $level . '">'
        .     '<div class="score__head"><span class="score__label">' . $score . '% match</span>'
        .       '<span class="score__level">' . ucfirst($level) . ' match</span></div>'
        .     '<div class="score__bar" role="meter" aria-label="Match score" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . $score . '">'
        .       '<span style="width:' . $score . '%"></span></div>'
        .     '<p class="score__why">' . e(implode(' · ', $item['match_reasons'])) . '</p>'
        .   '</div>'
        . '</div>'
        . '</article>';
}

/* ------------------------------------------------------------------ */
/*  Page structure                                                     */
/* ------------------------------------------------------------------ */

/**
 * Page header: optional eyebrow (small text or breadcrumb link), the h1,
 * a one-line lead and action buttons on the right.
 * $eyebrow and $actions are HTML (build them with e()/url()); $title and $lead are plain text.
 */
function page_header(string $title, string $lead = '', string $actions = '', string $eyebrow = ''): string
{
    return '<header class="page-header">'
        . '<div class="page-header__text">'
        .   ($eyebrow !== '' ? '<p class="eyebrow">' . $eyebrow . '</p>' : '')
        .   '<h1>' . e($title) . '</h1>'
        .   ($lead !== '' ? '<p class="lead">' . e($lead) . '</p>' : '')
        . '</div>'
        . ($actions !== '' ? '<div class="page-header__actions">' . $actions . '</div>' : '')
        . '</header>';
}

/** Section heading with an optional link or note on the right. */
function section_head(string $title, string $aside = '', string $id = ''): string
{
    return '<div class="section-head"><h2' . ($id !== '' ? ' id="' . e($id) . '"' : '') . '>' . e($title) . '</h2>' . $aside . '</div>';
}

/** Friendly empty state: icon, specific title, what to do next. */
function empty_state(string $icon, string $title, string $text, string $actionHtml = ''): string
{
    return '<div class="empty">'
        . '<span class="empty__icon">' . icon($icon) . '</span>'
        . '<h3>' . e($title) . '</h3>'
        . '<p>' . $text . '</p>'
        . ($actionHtml !== '' ? '<div class="empty__actions">' . $actionHtml . '</div>' : '')
        . '</div>';
}

/** Number tile for dashboards. Pass $href to make the whole tile a link. */
function stat_tile(string $label, $value, string $iconName, ?string $href = null, string $note = '', string $tone = ''): string
{
    $tag   = $href ? 'a' : 'div';
    $attr  = $href ? ' href="' . e($href) . '"' : '';
    return '<' . $tag . ' class="stat' . ($tone ? ' stat--' . e($tone) : '') . '"' . $attr . '>'
        . '<span class="stat__icon">' . icon($iconName) . '</span>'
        . '<span class="stat__value">' . e($value) . '</span>'
        . '<span class="stat__label">' . e($label) . '</span>'
        . ($note !== '' ? '<span class="stat__note">' . e($note) . '</span>' : '')
        . '</' . $tag . '>';
}

/** Alert box with an icon. $html must already be escaped. */
function alert(string $type, string $html): string
{
    $icons = ['success' => 'circle-check', 'danger' => 'circle-alert', 'warning' => 'triangle-alert', 'info' => 'info'];
    $role  = in_array($type, ['danger', 'warning'], true) ? 'alert' : 'status';
    return '<div class="alert alert-' . e($type) . '" role="' . $role . '">' . icon($icons[$type] ?? 'info')
         . '<div class="alert__body">' . $html . '</div></div>';
}

/**
 * Form field wrapper: label above the control, optional hint below.
 * $control is the HTML of the input/select/textarea (give it id="$for").
 */
function field(string $label, string $for, string $control, string $hint = '', string $class = ''): string
{
    return '<div class="field' . ($class ? ' ' . e($class) : '') . '">'
        . '<label for="' . e($for) . '">' . $label . '</label>'
        . $control
        . ($hint !== '' ? '<p class="hint" id="' . e($for) . '-hint">' . $hint . '</p>' : '')
        . '</div>';
}

/** Primary/secondary button link with an optional leading icon. */
function button_link(string $href, string $label, string $variant = 'primary', string $iconName = '', string $extraClass = ''): string
{
    return '<a class="btn btn-' . e($variant) . ($extraClass ? ' ' . e($extraClass) : '') . '" href="' . e($href) . '">'
        . ($iconName !== '' ? icon($iconName) : '') . e($label) . '</a>';
}

/* ------------------------------------------------------------------ */
/*  Charts                                                             */
/* ------------------------------------------------------------------ */

/**
 * Horizontal stacked bar chart (lost + found per category), drawn as
 * inline SVG on the server. No JavaScript or chart library needed.
 * $rows: [['name' => ..., 'lost' => int, 'found' => int], ...]
 */
function bar_chart_svg(array $rows, string $title): string
{
    $labelW = 168;   // space for category names
    $barW   = 250;   // longest bar
    $rowH   = 30;
    $width  = $labelW + $barW + 40;
    $height = count($rows) * $rowH + 8;
    $max    = max(1, ...array_map(fn($r) => (int) $r['lost'] + (int) $r['found'], $rows));

    $svg = '<svg class="chart" viewBox="0 0 ' . $width . ' ' . $height . '" role="img" aria-labelledby="chart-title chart-desc" xmlns="http://www.w3.org/2000/svg">'
         . '<title id="chart-title">' . e($title) . '</title>'
         . '<desc id="chart-desc">Number of lost and found reports in each category.</desc>'
         // Lost bars are hatched so they differ from found bars without relying on colour.
         . '<defs><pattern id="hatch-lost" width="6" height="6" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">'
         . '<rect width="6" height="6" class="chart__lost-bg"/><line x1="0" y1="0" x2="0" y2="6" class="chart__lost-line"/></pattern></defs>';

    foreach ($rows as $i => $row) {
        $y     = $i * $rowH + 4;
        $lost  = (int) $row['lost'];
        $found = (int) $row['found'];
        $lw    = $lost / $max * $barW;
        $fw    = $found / $max * $barW;
        $svg  .= '<g>'
               . '<title>' . e($row['name']) . ': ' . $lost . ' lost, ' . $found . ' found</title>'
               . '<text class="chart__label" x="0" y="' . ($y + 15) . '">' . e($row['name']) . '</text>'
               . '<rect class="chart__track" x="' . $labelW . '" y="' . ($y + 3) . '" width="' . $barW . '" height="16" rx="4"/>'
               . ($lw > 0 ? '<rect class="chart__lost" x="' . $labelW . '" y="' . ($y + 3) . '" width="' . round($lw, 1) . '" height="16" rx="4"/>' : '')
               . ($fw > 0 ? '<rect class="chart__found" x="' . round($labelW + $lw, 1) . '" y="' . ($y + 3) . '" width="' . round($fw, 1) . '" height="16" rx="4"/>' : '')
               . '<text class="chart__value" x="' . ($labelW + $barW + 10) . '" y="' . ($y + 15) . '">' . ($lost + $found) . '</text>'
               . '</g>';
    }
    return $svg . '</svg>'
         . '<p class="chart-legend"><span class="key key--lost"></span>Lost <span class="key key--found"></span>Found</p>';
}
