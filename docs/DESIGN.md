# FindIt Design System

This document describes how FindIt looks and why. Everything here is implemented in
`public/assets/css/style.css` (tokens at the top) and the PHP partials in `src/includes/ui.php`.

---

## 1. Audit of the first version

The first interface was screenshotted page by page as a visitor, a user and the admin, at 1280px and 390px wide.
These are the things that made it look template-made rather than designed:

| # | Problem | Where |
|---|---|---|
| 1 | **Emoji as icons** (🔎 logo, 💻 📱 🎒 placeholders, 👋 greeting, 👤 user, ⏳ 🏢 📦 🎉 in tables and buttons). They render differently on every OS and look unfinished. | Everywhere |
| 2 | **Gradients with no purpose**: blue→indigo hero, blue→purple chart bars, lavender image placeholders. | Home, admin overview, item cards |
| 3 | **Default "SaaS blue + purple" palette** that says nothing about a campus service, plus pure red/green buttons side by side. | Global |
| 4 | **System font stack** only, so the product had no voice and looked different on every machine. | Global |
| 5 | **Identical white cards repeated**: the "1-2-3" steps, the stat tiles and the item cards all had the same shape, shadow and weight, so nothing had priority. | Home, dashboard, admin |
| 6 | **Random shadows** on cards, tables, steps and stat tiles at once; cards also *jumped* on hover. | Global |
| 7 | **Lost vs found shown by colour alone** (small red/green pills). | Cards, tables |
| 8 | **Weak tables**: uppercase grey headers, no row hierarchy, and on phones the admin table scrolled sideways inside its card, hiding the actions. | My items, admin |
| 9 | **One lonely card inside a full-width white box** for each dashboard match group, with big empty areas. | Dashboard |
| 10 | **Generic copy**: "Hello 👋 Here is what is happening", "No items found", "Submit", "Search", "View all →". | Everywhere |
| 11 | **Unstyled empty states**: a single grey sentence in the middle of the page. | Browse, dashboard, claims |
| 12 | **Navigation overload**: the top bar carried 9 items, including two coloured buttons, the user name and logout. On phones it was a hamburger with a long list. | Header |
| 13 | **Admin felt like a bolted-on bar** (dark strip with yellow "Security Office"), not a workspace. | Admin pages |
| 14 | **Match score as a bright purple pill** with long purple reason text, which was hard to scan. | Item page, dashboard |
| 15 | **Login page** was a centred form with a credentials table copied from a README. | Login |
| 16 | **Weak focus states**: browser defaults, no `aria-current`, no skip link, no reduced-motion handling. | Global |

## 2. Identity

**FindIt is the campus lost-and-found desk, online.** It should feel like a well-run university service: calm,
trustworthy and friendly, never alarming. People arrive stressed ("I've lost my ID card the day before exams"),
so the interface is quiet, clear and specific about what happens next.

- **Personality:** helpful porter, not a tech startup. Plain words, short sentences, always the next step.
- **Logo:** a luggage-tag mark with a tick: an item that has been tagged and verified. The tag's eyelet is the
  marigold accent. The wordmark is "Find" in ink with "It" in pine. Files: `public/assets/img/logo.svg`
  and `favicon.svg`; inline via `logo()`.

## 3. Colour

All colours are CSS custom properties in `:root`. Text/background pairs below meet **WCAG AA** (4.5:1 for body
text, 3:1 for large text and UI).

| Token | Hex | Use |
|---|---|---|
| `--pine-700` | `#164a3e` | Primary hover, headings on tint |
| `--pine-600` | `#1d5c4d` | **Primary**: buttons, links, logo (white text on it: 7.8:1) |
| `--pine-100` | `#dcebe5` | Primary tint backgrounds |
| `--pine-50`  | `#eef5f2` | Subtle highlight |
| `--marigold-500` | `#f2a93b` | **Warm accent**: logo eyelet, focus halo, highlights (never text on white) |
| `--marigold-100` | `#fdf0d5` | Accent tint (callouts) |
| `--clay-600` | `#a63d2a` | **Lost** and destructive actions (6.3:1 on white) |
| `--clay-50`  | `#fbeae5` | Lost tint |
| `--sky-600`  | `#1f5f8b` | "Open" status, info |
| `--plum-600` | `#5b4b8a` | "Matched" status |
| `--amber-700`| `#8a5300` | "Claimed" / "Pending" status |

**Neutral scale (warm stone):** `--ink #1f1d19`, `--n-700 #45413a`, `--n-600 #5e594d` (secondary text, 7.0:1),
`--n-500 #6f695c` (meta text, 5.5:1 on white, 5.2:1 on paper), `--n-300 #c4beaf`, `--n-200 #ddd8cc` (borders), `--n-100 #ece9e1`,
`--n-50 #f5f3ee` (wells), `--paper #fbfaf7` (page background), `#fff` (surfaces).

Measured contrast of the badge pairs (text on its tint): open 5.9:1, matched 6.3:1, claimed/pending 5.6:1,
returned/approved 9.1:1, rejected 7.1:1, closed 5.8:1. Ink on marigold is 8.4:1; marigold is never used as text on white.

**Lost vs found is never colour alone:** lost uses a *search* icon, the word "Lost" and clay; found uses a
*hand-heart* icon, the word "Found" and pine. Status badges also have an icon and a word.

## 4. Typography

One family: **Instrument Sans** (variable, weights 400–700, SIL Open Font License), self-hosted as woff2 in
`public/assets/fonts/`. It is distinctive at display sizes and very readable in forms and tables. The fallback
is `system-ui`.

| Token | Size / line height | Use |
|---|---|---|
| `--text-xs` | 12 / 16 | Badges, table labels on mobile |
| `--text-sm` | 14 / 20 | Meta, hints, table cells |
| `--text-base` | 16 / 24 | Body, inputs |
| `--text-lg` | 18 / 28 | Lead paragraphs |
| `--text-xl` | 20 / 28 | Card titles on detail pages, h3 |
| `--text-2xl` | 24 / 32 | Section headings (h2) |
| `--text-3xl` | 30 / 36 | Page titles (h1) |
| `--text-4xl` | 40 / 44 | Home headline (clamped down on phones) |

Headings are weight 650 with `letter-spacing: -0.02em`. Numbers in tables and stats use `tabular-nums`.

## 5. Tokens

- **Spacing (4px grid):** `--s-1` 4, `--s-2` 8, `--s-3` 12, `--s-4` 16, `--s-5` 20, `--s-6` 24, `--s-8` 32, `--s-10` 40,
  `--s-12` 48, `--s-16` 64.
- **Radii:** `--r-sm` 6 (badges, inputs' inner parts), `--r-md` 10 (buttons, inputs), `--r-lg` 14 (cards, panels),
  `--r-xl` 20 (hero panels, login), `--r-pill` 999 (tags, segmented control).
- **Borders:** 1px `--n-200`. Surfaces are separated by **borders, not shadows**.
- **Shadows:** `--shadow-sm` (sticky header, raised segmented button), `--shadow-md` (card hover only),
  `--shadow-lg` (mobile menu). Nothing else gets a shadow.
- **Motion:** 120–180ms ease-out on colour/border/shadow only. Everything is disabled under
  `prefers-reduced-motion: reduce`.
- **Focus:** `:focus-visible` gives a 2px pine outline plus a 4px marigold halo, on every interactive element.

## 6. Components

All are PHP functions in `src/includes/ui.php` (or templates in `src/includes/`), so every page uses the same markup.

| Component | Function / file | Notes |
|---|---|---|
| App shell | `header.php`, `footer.php` | Sticky white top bar: logo, 4 nav links with `aria-current`, a single "Report an item" menu, account menu. Skip link. Admin pages get a left sidebar workspace. |
| Page header | `page_header($title, $lead, $actions, $eyebrow)` | Eyebrow/breadcrumb, h1, one-line lead, actions on the right. |
| Icon | `icon('name')` | Inline Lucide SVG, `aria-hidden`, inherits `currentColor`. |
| Type tag | `type_tag('lost'\|'found')` | Icon + word, clay or pine. |
| Badge | `badge($status)` | Icon + word for item and claim statuses (`badge badge-{status}`). |
| Item card | `item_card($item)` | 4:3 photo or category-icon placeholder, type tag on the image, title, location and date with icons, status. |
| Match card | `match_card($item)` | Compact horizontal card with a labelled score bar ("99% match") and the reasons. |
| Toolbar | browse/admin filter forms (`.toolbar`) | Search field with icon + selects in one row; collapses into a "Filters" disclosure on phones. |
| Table | `.table` + `data-label` on cells | Real hierarchy (primary cell bold, meta under it); becomes stacked cards under 720px. |
| Form field | `field($label, $control, $hint)` | Label above, hint below, consistent 44px controls. |
| Alerts / flash | `alert($type, $html)` | Icon + message, tinted by type. |
| Empty state | `empty_state($icon, $title, $text, $action)` | Icon in a soft circle, a specific title, what to do next. |
| Stat tile | `stat_tile($label, $value, $icon, $href, $note)` | Big tabular number, label, optional note; actionable tiles are links. |
| Bar chart | `bar_chart_svg($rows)` | Server-rendered inline SVG, stacked lost/found bars with legend and `<title>` text. |

## 7. Microcopy rules

- Say what happens next: "We'll compare it with every found item and show you likely matches."
- Name things the way people on campus do: "the Security Office in the Admin Block", "your matric number".
- Buttons are verbs with objects: "Post lost report", "Send claim to Security Office", "Approve and notify".
- Empty states explain *why* it is empty and offer one action.
- No emoji, no exclamation marks except real good news ("It's back with its owner.").

## 8. Don'ts

- No gradients, glows or glassmorphism.
- No emoji as icons; use `icon()`.
- No new colours outside the tokens; no purple/blue as the brand.
- No shadow on static cards; borders do the separating.
- Don't centre body text or forms on wide screens (only the login card and empty states are centred).
- Don't show lost/found or status by colour alone.
- Don't let tables scroll sideways on phones; use the stacked layout.
- Don't load anything from a CDN; fonts and icons are self-hosted.
