# FindIt – Campus Lost and Found Management System

FindIt is a web application that brings all lost and found reports on a university campus into one place.
Students and staff report items they have **lost** or **found**, the system **automatically suggests possible
matches**, and owners **claim** found items. The Security Office checks each claim against a hidden detail
recorded by the finder before the item is released.

> Final year project. The full project report (Chapters 1–5) is in [`docs/report.md`](docs/report.md) and the
> diagrams (ERD, use case, DFDs, flowcharts, architecture) are in [`docs/diagrams/`](docs/diagrams/).

---

## Features

**Students and staff (users)**
- Register, log in, log out, edit profile, change password
- Report a **lost** item (title, category, description, last-seen location, date, photo, contact preference)
- Report a **found** item, with a hidden **verification detail** and where the item is kept (with the finder or at the Security Office)
- Browse/search lost and found items: keyword, category, location, date range and status filters, with pagination
- **Automatic matching**: "Possible matches" on every item page and on the dashboard
- Claim a found item (description, identifying features, proof, optional link to own lost report)
- See own reports (edit / close) and own claims with their status

**Security Office (admin)**
- Dashboard: lost/found/open/matched/claimed/returned counts, pending claims, recovery rate, items per category, recent activity
- Manage all items: filter, edit, change status, delete; log an item handed in at the desk on behalf of someone
- Claims queue and side-by-side review against the hidden verification detail: approve / reject with a note, mark as collected
- Manage users (search, promote/demote admin, delete), categories and locations
- Full activity log (audit trail)

## Technology stack

| Layer | Technology |
|---|---|
| Language | PHP 8.2 (no framework, no Composer packages) |
| Database | MySQL 8 (InnoDB, utf8mb4, foreign keys), accessed with PDO prepared statements |
| Front end | Server-rendered PHP pages, one CSS file with design tokens, a little vanilla JavaScript (`public/assets/js/app.js`) |
| Design | Own design system ([docs/DESIGN.md](docs/DESIGN.md)), self-hosted Instrument Sans font, inline Lucide SVG icons; no CDN at runtime |
| Auth | PHP sessions, `password_hash()` / `password_verify()` |
| Deployment | Docker (php:8.2-apache + mysql:8), Docker Compose, Dokploy + Traefik, or XAMPP/WAMP |

## Project structure

```
findit/
├── public/                 <- web root (only this folder is served)
│   ├── index.php           home page
│   ├── login.php, register.php, logout.php, profile.php
│   ├── dashboard.php       user dashboard + possible matches
│   ├── items.php           browse / search
│   ├── item.php            item detail + possible matches
│   ├── report.php          report lost / found (also edit)
│   ├── my-items.php, claim.php, my-claims.php
│   ├── admin/              Security Office panel (index, items, claims, claim, users, categories, locations, activity)
│   ├── assets/css/style.css   the whole stylesheet (tokens at the top)
│   ├── assets/js/app.js       menu toggle, photo preview, confirm dialogs, demo-login fill
│   ├── assets/fonts/          Instrument Sans (woff2) + OFL licence
│   ├── assets/img/            logo.svg, favicon.svg
│   └── uploads/            item photos (.htaccess blocks script execution)
├── src/
│   ├── config.php          settings (DB_* environment variables with XAMPP defaults)
│   ├── init.php            bootstrap: session, includes, CSRF check
│   └── includes/           db.php, auth.php, csrf.php, helpers.php, matching.php,
│                           ui.php (partials: icon(), item_card(), badge(), page_header(), empty_state() …),
│                           icons.php (Lucide icon shapes), header.php, footer.php, lookup-admin.php
├── database/database.sql   schema + demo data
├── docs/                   project report, DESIGN.md, diagrams (+ PNG exports), screenshots
├── Dockerfile, docker-compose.yml, docker-compose.prod.yml
└── .env.example
```

## Demo logins

| Role | Email | Password |
|---|---|---|
| Admin (Security Office) | `admin@findit.test` | `admin123` |
| Student | `user@findit.test` | `user123` |
| Student | `aisha@findit.test` | `user123` |
| Staff | `tunde@findit.test` | `user123` |
| Student | `ngozi@findit.test` | `user123` |

The demo data contains 12 items (including three lost/found pairs that auto-match), one claimed item,
one returned item and claims in every status (pending, approved, rejected, collected).

---

## 1. Run with Docker (recommended)

Requirements: Docker with the Compose plugin.

```bash
git clone <your-repo-url> findit
cd findit
cp .env.example .env        # optional: change the passwords
docker compose up --build
```

Then open:

- App: <http://localhost:8080>
- phpMyAdmin: <http://localhost:8081> (server `db`, user `findit`, password from `.env` – default `findit_pass`)

The MySQL container imports `database/database.sql` automatically the **first** time it starts.
Press `Ctrl+C` to stop the logs, then stop and remove the containers with:

```bash
docker compose down
```

To reset the database to the demo data, remove the volumes as well: `docker compose down -v`, then
`docker compose up --build` again.

## 2. Run on XAMPP / WAMP

1. Copy the `findit` folder into `C:\xampp\htdocs\` (WAMP: `C:\wamp64\www\`).
2. Start **Apache** and **MySQL** from the XAMPP control panel.
3. Open <http://localhost/phpmyadmin>, click **Import**, choose `database/database.sql` and click **Go**.
   The file creates the `findit` database itself.
4. Open <http://localhost/findit/public/> (or just <http://localhost/findit/>, which redirects there).

The default connection settings in `src/config.php` are `localhost` / `findit` / `root` / *(empty password)*,
which match a fresh XAMPP install. If your MySQL root user has a password, edit `DB_PASS` in `src/config.php`.

PHP 8.2 or newer is required (XAMPP 8.2.x). The `pdo_mysql` and `fileinfo` extensions are enabled by default in XAMPP.
Links are generated relative to the `public/` folder, so the app also works from any sub-folder.

## 3. Deploy on Dokploy (Traefik)

1. Push this repository to GitHub/GitLab (branch `master`).
2. In Dokploy: **Create Project → Create Service → Compose**.
3. Provider: your Git repository, branch **`master`**, Compose path **`./docker-compose.prod.yml`**.
4. **Environment** tab – add:
   ```
   DB_USER=findit
   DB_PASS=<a strong password>
   MYSQL_ROOT_PASSWORD=<another strong password>
   ```
5. Click **Deploy**.
6. **Domains** tab – add your domain, select service **`app`**, container port **`80`**, enable HTTPS
   (Let's Encrypt). Traefik then routes the domain to the app; no host ports are published.
7. Log in with `admin@findit.test` / `admin123` and **change the admin password immediately** on the Profile page.

Data is kept in the named volumes `db_data` (database) and `uploads` (photos) between deployments.

---

## Security measures

| Threat | Protection | Where |
|---|---|---|
| SQL injection | PDO prepared statements for every query; table names only from a whitelist | `src/includes/db.php`, all pages |
| Password theft | `password_hash()` (bcrypt) and `password_verify()` | `register.php`, `login.php`, `profile.php` |
| Session fixation / hijacking | `session_regenerate_id(true)` on login; cookie `HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS | `src/init.php`, `auth.php` |
| CSRF | Random token in every POST form, verified centrally for every POST request; logout is POST-only | `src/includes/csrf.php`, `src/init.php` |
| XSS | All user data printed through `e()` (`htmlspecialchars`) | `src/includes/helpers.php` |
| Broken access control | `require_admin()` on every admin page; ownership checks on edit/close; finders cannot claim their own items | `auth.php`, `report.php`, `my-items.php`, `claim.php` |
| Malicious uploads | Real MIME type checked with `finfo`, jpg/png/webp only, 2 MB limit, random file names, no script execution in `uploads/` | `helpers.php`, `public/uploads/.htaccess` |
| Data leakage | `verification_detail` shown only to the admin and the finder; reporters' contact details hidden on public pages | `item.php`, `helpers.php` |
| Config exposure | Only `public/` is the web root; `.htaccess` denies `src/`, `database/`, `docs/` on XAMPP | `Dockerfile`, `.htaccess` files |

## Documentation

- [Project report (Chapters 1–5)](docs/report.md)
- [Design system](docs/DESIGN.md) – identity, colours, type, tokens, components, rules
- [Diagrams](docs/diagrams/) – ERD, use case, DFD level 0 and 1, flowcharts, system architecture (PNG exports in `docs/diagrams/png/`)
- [Screenshots](docs/screenshots/) – every page as visitor, user and admin, desktop and phone

## Credits and licences

- **Icons:** [Lucide](https://lucide.dev) (lucide-static v1.74.0), ISC License, Copyright (c) Lucide Icons and Contributors.
  Only the icons used are copied into `src/includes/icons.php` and printed inline with `icon('name')`.
  The ISC licence permits use, copying, modification and distribution provided the copyright and permission notice are kept.
- **Font:** [Instrument Sans](https://github.com/Instrument/instrument-sans) by The Instrument Sans Project Authors,
  SIL Open Font License 1.1 (full text in `public/assets/fonts/OFL.txt`).
