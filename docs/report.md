# DESIGN AND IMPLEMENTATION OF A CAMPUS LOST AND FOUND MANAGEMENT SYSTEM (FINDIT)

**BY**

**[STUDENT FULL NAME]**
**[MATRIC NUMBER]**

A PROJECT SUBMITTED TO THE DEPARTMENT OF [DEPARTMENT NAME],
FACULTY OF [FACULTY NAME], [INSTITUTION NAME],
IN PARTIAL FULFILMENT OF THE REQUIREMENTS FOR THE AWARD OF THE DEGREE OF
BACHELOR OF SCIENCE (B.Sc.) IN [PROGRAMME NAME]

**SUPERVISOR: [SUPERVISOR NAME]**

[MONTH, YEAR]

---

## CERTIFICATION

This is to certify that this project, titled *Design and Implementation of a Campus Lost and Found Management
System (FindIt)*, was carried out by **[STUDENT FULL NAME]** with matriculation number **[MATRIC NUMBER]** in the
Department of [DEPARTMENT NAME], [INSTITUTION NAME], under my supervision.

| | |
|---|---|
| ______________________ <br> [SUPERVISOR NAME] <br> Project Supervisor | Date: __________ |
| ______________________ <br> [HEAD OF DEPARTMENT NAME] <br> Head of Department | Date: __________ |
| ______________________ <br> [EXTERNAL EXAMINER] <br> External Examiner | Date: __________ |

## DEDICATION

[DEDICATION TEXT]

## ACKNOWLEDGEMENTS

[ACKNOWLEDGEMENTS TEXT – supervisor, lecturers, family, friends.]

## ABSTRACT

Students and staff on university campuses lose personal items such as phones, ID cards, keys, chargers and
bags every day. In many institutions the only ways to recover them are word of mouth, paper notices on
scattered notice boards and posts in WhatsApp groups. These channels are unorganised, reach only a small part
of the campus community and provide no way to confirm that the person collecting an item is the real owner.
This project designed and implemented **FindIt**, a web-based Campus Lost and Found Management System. Users
register with their matric or staff number, report items they have lost or found (with an optional photo),
and browse or search all reports by keyword, category, location, date and status. A rule-based matching
algorithm automatically compares every lost report with every open found report using category, location,
shared keywords and date proximity, and presents the best candidates as "possible matches". When an owner
finds their item they submit a claim describing identifying features and proof of ownership. The finder
records a hidden verification detail that is never shown publicly; the university Security Office (system
administrator) compares the claim with this detail before approving it and finally records when the item is
collected. The system was developed with the Waterfall model using PHP 8.2, MySQL 8, HTML and CSS, and can be
run on XAMPP/WAMP or deployed with Docker. Security measures include prepared statements, password hashing,
CSRF tokens, output escaping, role-based access control and safe file uploads. Testing with 101 automated
end-to-end test cases (summarised in Chapter Four) showed that all functional requirements were met.

**Keywords:** lost and found, campus, web application, item matching, ownership verification, PHP, MySQL

---

## TABLE OF CONTENTS

- Chapter One: Introduction
- Chapter Two: Literature Review
- Chapter Three: System Analysis and Design
- Chapter Four: System Implementation and Testing
- Chapter Five: Summary, Conclusion and Recommendations
- References
- Appendix A: Installation guide
- Appendix B: Source code structure

---

# CHAPTER ONE: INTRODUCTION

## 1.1 Background of the Study

A university campus is a busy, shared environment. Thousands of students and staff move every day between
lecture theatres, laboratories, libraries, hostels, cafeterias and sports facilities, carrying phones,
laptops, chargers, identity cards, keys, wallets, books and other personal belongings. It is therefore common
for items to be misplaced, dropped or left behind. Losing an ID card can prevent a student from writing an
examination or entering the library; losing a phone or laptop can mean the loss of course materials, money
and personal data.

Most Nigerian universities do not run a structured lost and found service. Found items are kept by the
finder, handed to a porter, a departmental office or the Security Unit, or announced in class. Owners, on the
other hand, print notices, paste them on notice boards, or post messages on WhatsApp and other social media
groups. Because these efforts are disconnected, an owner and a finder can both be searching for each other
without ever meeting.

Information and Communication Technology offers a way to bring all these reports into one place. A web-based
lost and found system allows anybody on campus to report a lost or found item from a phone or computer,
search existing reports, be notified of likely matches and claim an item through a controlled verification
process. This project, **FindIt**, applies this idea to the campus environment, with the university Security
Office acting as the trusted administrator that verifies ownership before items are released.

## 1.2 Statement of the Problem

The current (manual) approach to handling lost and found items on campus has the following problems:

1. **Scattered information.** Reports of lost and found items are spread across notice boards, WhatsApp
   groups, class announcements and different offices. There is no single place to search.
2. **Limited reach and short life span.** A WhatsApp message is quickly buried under new messages and paper
   notices are torn down or covered, so many people who could help never see them.
3. **No matching.** Nobody systematically compares lost reports with found reports. A match only happens if
   the owner and the finder happen to see each other's messages.
4. **No verification of ownership.** Items are often handed to whoever claims them first. Because public
   posts usually describe items in detail (and sometimes include photos), a dishonest person can easily
   describe the item and collect it.
5. **No records or accountability.** There is no record of what was found, who handed it in, who collected
   it and when, making it impossible to audit the process or measure how many items are recovered.

## 1.3 Aim and Objectives of the Study

The **aim** of this project is to design and implement a web-based Campus Lost and Found Management System that
centralises lost and found reports, automatically suggests matches and verifies ownership before items are
returned.

The specific **objectives** are to:

1. Design a database for users, item reports, categories, campus locations, claims and an activity log.
2. Develop modules that allow students and staff to register, log in and report lost or found items with
   photos.
3. Implement a search and browse facility with filtering by keyword, category, location, date range and
   status.
4. Develop a rule-based matching algorithm that automatically scores and suggests possible matches between
   lost and found items.
5. Implement a claim and verification workflow in which the Security Office compares a claimant's answers
   with a hidden detail recorded by the finder before approving the claim and recording collection.
6. Provide an administrative panel for managing items, claims, users, categories and locations and for
   viewing statistics and an audit trail.
7. Secure the system against common web application attacks.

## 1.4 Significance of the Study

- **Students and staff** get a single, always-available place to report and search for items, which increases
  the chance of recovering lost property and reduces the stress and cost of replacing it.
- **Finders** can easily do the right thing: they report an item once and the system takes care of finding the
  owner.
- **The Security Office** gets an organised register of found items, a structured way to verify ownership,
  and statistics such as the recovery rate.
- **The university management** benefits from improved trust and safety on campus and from data about where
  and what kinds of items are most often lost.
- **Researchers and students** can use the project as a reference for building secure PHP/MySQL applications
  and simple matching algorithms.

## 1.5 Scope of the Study

The system covers:

- registration and authentication of students and staff, and an administrator role for the Security Office;
- reporting lost and found items with category, location, date, description, optional photo and contact
  preference;
- a hidden verification detail and custody information (with the finder or at the Security Office) for found
  items;
- browsing, searching, filtering and pagination of items;
- automatic matching of lost and found items;
- submitting, reviewing, approving, rejecting and completing (collected) claims;
- an admin dashboard with statistics, item/user/category/location management and an activity log.

## 1.6 Limitations of the Study

- Matching is based on text and structured fields only; photos are not compared.
- The system does not send e-mail or SMS notifications; users see matches and claim updates when they log in.
- The system depends on users reporting honestly and in good time; items that are never reported cannot be
  matched.
- The project was tested with demonstration data rather than a live deployment across a full academic
  session, due to time constraints.
- Physical hand-over of items still happens at the Security Office or between the finder and owner; the system
  records it but cannot enforce it.

## 1.7 Definition of Terms

| Term | Meaning |
|---|---|
| **Lost item report** | A record created by an owner describing an item they have lost. |
| **Found item report** | A record created by a finder describing an item they have found. |
| **Claim** | A request by a user to be recognised as the owner of a found item. |
| **Verification detail** | A distinctive feature of a found item recorded by the finder and hidden from the public, used to check claims. |
| **Match / possible match** | A pair of lost and found reports that the system scores as likely to refer to the same item. |
| **Match score** | A number out of 100 computed by the matching algorithm. |
| **Security Office (Admin)** | The university unit that administers the system, reviews claims and releases items. |
| **Recovery rate** | Percentage of found items that were returned to their owners. |
| **CSRF** | Cross-Site Request Forgery: an attack that tricks a logged-in user's browser into submitting a request. |
| **XSS** | Cross-Site Scripting: an attack that injects scripts into pages viewed by other users. |
| **PDO** | PHP Data Objects: PHP's database access layer, used with prepared statements. |
| **Docker** | A platform for packaging and running applications in containers. |

---

# CHAPTER TWO: LITERATURE REVIEW

## 2.1 Introduction

This chapter reviews the concepts behind lost and found management, compares manual and computerised
approaches, examines existing systems and item-matching techniques, and identifies the gap this project fills.

## 2.2 The Lost and Found Process

A lost and found process has four basic stages: **reporting** (an owner reports a loss or a finder reports a
find), **custody** (the found item is kept safely), **matching** (lost and found reports are paired) and
**return** (ownership is verified and the item handed over). Transport operators, airports, hotels and
universities all follow these stages in some form [VERIFY: Smith, 2019]. The difficulty lies mainly in
matching and verification: the two parties rarely meet by chance, and an item must not be released to the
wrong person.

## 2.3 Manual Lost and Found Systems

In a manual system, found items are recorded in a logbook (if at all) and kept in an office, while owners
enquire in person or post notices. The advantages are low cost and no technical requirements. However,
manual systems are slow, limited to office hours, hard to search, easily lost or damaged, and depend on the
memory of the staff on duty. Social-media posts improve reach but are unstructured, short-lived and expose
identifying details publicly, which makes false claims easy [VERIFY: Okonkwo & Adebayo, 2020].

## 2.4 Computerised Lost and Found Systems

Computerised systems store reports in a database and make them searchable. Web-based systems in particular
are accessible from any device with a browser, at any time, and keep a permanent record. Studies of
computerised lost and found systems in universities report faster recovery and better record keeping than
manual methods [VERIFY: Ibrahim et al., 2021]. Typical features include user registration, item reporting with
images, category-based search and an administrator module.

## 2.5 Review of Related Existing Systems

| System | Description | Strengths | Weaknesses |
|---|---|---|---|
| Commercial lost-property platforms used by airports and transport companies [VERIFY] | Hosted services where staff log found items and owners submit enquiries | Professional workflow, matching by staff | Expensive, designed for large organisations, not campus-specific |
| General public lost-and-found websites and mobile apps [VERIFY] | Anyone posts lost or found items publicly | Wide reach, free | No ownership verification, many spam/false posts, no local custody point |
| University projects reported in the literature [VERIFY: Ibrahim et al., 2021; Eze, 2022] | Web systems where students post lost/found items | Campus-specific, simple | Usually only list items; little or no automatic matching; verification left to users |
| Social media groups (WhatsApp, Facebook) | Informal posts in class/department groups | Instant, familiar | Unstructured, messages get buried, details visible to everyone |

## 2.6 Item-Matching Approaches

Several approaches can be used to pair lost and found reports:

1. **Manual matching** – staff read reports and compare them. Accurate when volumes are small, but slow and
   dependent on staff time.
2. **Attribute (rule-based) matching** – structured fields such as category, colour, brand, location and date
   are compared and combined into a score using weights. This is transparent and easy to explain to users.
3. **Text similarity** – descriptions are compared using keyword overlap, the Jaccard coefficient or TF-IDF with
   cosine similarity [VERIFY: Manning, Raghavan & Schütze, 2008]. Removing stopwords (common words such as "the"
   and "with") improves results.
4. **Image-based matching** – computer vision and deep learning models compare photos of items
   [VERIFY: author, year]. This can be powerful but requires many images, computing resources and careful
   handling of privacy.

For a campus system with a modest number of reports, a **weighted rule-based score combined with simple
keyword overlap** gives understandable results, needs no training data and runs instantly on ordinary hosting.
FindIt therefore uses this approach (Section 3.6).

## 2.7 Ownership Verification

Verification protects owners from false claims. Common techniques are asking the claimant to describe hidden
features, requesting proof of purchase or serial numbers, and checking identity documents at hand-over
[VERIFY: author, year]. A key principle is that the information used for verification must **not** be published,
otherwise anybody can repeat it.

## 2.8 Gap Filled by This Project

From the review, existing campus solutions either only list items or rely on public social-media posts. They
rarely (a) suggest matches automatically, (b) keep verification information secret, or (c) give the Security
Office a structured approve/reject/collect workflow with an audit trail. FindIt fills this gap by combining
centralised reporting, automatic rule-based matching, a hidden verification detail recorded by the finder and
an administrator-controlled claim process, in a lightweight system that can run on the university's existing
infrastructure (XAMPP or Docker).

---

# CHAPTER THREE: SYSTEM ANALYSIS AND DESIGN

## 3.1 Introduction

This chapter analyses the existing system, describes the proposed system, the development methodology, the
requirements, the matching algorithm and the database and system design. The diagrams referenced are in the
[`docs/diagrams`](diagrams/) folder as Mermaid source, with ready-to-insert PNG images in
[`docs/diagrams/png`](diagrams/png/).

## 3.2 Analysis of the Existing System

At present, a student who finds an item on campus either keeps it and posts on WhatsApp, or hands it to the
Security Unit, a porter or a departmental office, where it may be written in a logbook. A student who loses
an item visits these offices, asks around and posts notices. The weaknesses identified (Section 1.2) are:
scattered information, limited reach, no matching, no ownership verification and no reliable records.

## 3.3 The Proposed System

FindIt is a web application with three kinds of users:

- **Visitors** can browse and search public reports.
- **Users** (students and staff) can report lost and found items, see possible matches, claim found items and
  track their claims.
- **The Admin** (Security Office) reviews claims against the hidden verification detail, manages all records and
  sees statistics and the activity log.

Advantages of the proposed system: one central, searchable register; automatic match suggestions; secret
verification information; a clear claim workflow (pending → approved/rejected → collected); and a complete audit
trail.

## 3.4 Methodology

The **Waterfall model** was adopted because the requirements were clear at the start and the project had fixed
deadlines. The phases were:

1. **Requirements analysis** – studying the existing process and listing functional and non-functional
   requirements.
2. **System design** – designing the database (ERD), use cases, data flow, algorithm and user interface.
3. **Implementation** – coding the system in PHP and MySQL module by module.
4. **Testing** – testing every module and the complete workflow (Chapter Four).
5. **Deployment** – packaging with Docker and documenting installation on XAMPP and a Dokploy server.
6. **Maintenance** – fixing defects found during testing and documenting future improvements.

## 3.5 Requirements Specification

### 3.5.1 Functional Requirements

| ID | Requirement |
|---|---|
| FR1 | The system shall allow students and staff to register with name, email, phone, matric/staff number and password. Admin accounts cannot be self-registered. |
| FR2 | The system shall allow registered users to log in and log out, edit their profile and change their password (current password required). |
| FR3 | Users shall report lost items with title, category, description, last-seen location and detail, date lost, optional photo and contact preference. |
| FR4 | Users shall report found items with the same fields plus a hidden verification detail and where the item is held. |
| FR5 | Users shall edit or close their own reports while they are open or matched. |
| FR6 | Anyone shall browse lost/found items and filter by keyword, category, location, date range and status, with pagination. |
| FR7 | Public pages shall not show reporters' contact details or the verification detail. |
| FR8 | The system shall automatically compute possible matches and show them on the item page and on the owner's dashboard. |
| FR9 | A logged-in user who is not the finder shall submit a claim on an open/matched found item; only one pending claim per user per item is allowed. |
| FR10 | The admin shall review claims next to the hidden verification detail and approve or reject them with a note. |
| FR11 | Approving a claim shall mark the item claimed and automatically reject other pending claims on it. |
| FR12 | The admin shall mark an approved claim as collected, which marks the item returned. |
| FR13 | Users shall view their claims and statuses, and approved claimants shall see collection instructions. |
| FR14 | The admin shall view statistics (counts, pending claims, recovery rate, items per category) and recent activity. |
| FR15 | The admin shall manage all items (edit, change status, delete) and log items handed in at the desk on behalf of someone. |
| FR16 | The admin shall manage users (search, promote/demote, delete but not themselves), categories and locations. |
| FR17 | The system shall record key actions in an activity log viewable by the admin. |

### 3.5.2 Non-Functional Requirements

| ID | Requirement |
|---|---|
| NFR1 Security | Prepared statements, password hashing, CSRF tokens, output escaping, session protection, access control and safe uploads. |
| NFR2 Usability | Clean, consistent, responsive interface usable on phones and computers; clear validation messages. |
| NFR3 Performance | Pages should load in under two seconds on a normal campus network for the expected number of records. |
| NFR4 Portability | Runs on XAMPP/WAMP and in Docker; configuration through environment variables. |
| NFR5 Maintainability | Plain, well-commented PHP with a simple folder structure; no framework. |
| NFR6 Privacy | Contact details and verification details are only visible to authorised users. |
| NFR7 Reliability | Database integrity is enforced with foreign keys and transactions for multi-step updates. |

## 3.6 The Matching Algorithm

Matching is implemented in `src/includes/matching.php`. For an item X, the system loads all items of the
**opposite type** whose status is *open* or *matched* and that were reported by a **different user**. Each
candidate Y receives a score out of 100:

| Rule | Points |
|---|---|
| Same category | +40 |
| Same location | +20 |
| Keyword overlap: words from title and description are lower-cased, split on non-alphanumeric characters, and common stopwords ("the", "with", "lost", "found", …) are removed. Each shared keyword adds 10 points | up to +30 |
| Date proximity: the found date is between 0 and 14 days after the lost date. Points = round(10 − days ÷ 1.5), i.e. 10 for the same day falling to 1 at 14 days | up to +10 |

Candidates with a score **≥ 40** are shown as "Possible matches", sorted from highest to lowest, together with
the reasons ("Same category · Shared words: black, hp, laptop …"). A threshold of 40 means that a candidate in
the same category is always shown, while a candidate in a different category needs strong evidence from the other
three rules (20 + 30 + 10 = 60).

**Worked example** (demo data): lost item "Black HP laptop charger" (Electronics, Main Library, 3 Nov) against
found item "HP laptop charger" (Electronics, Main Library, 4 Nov):
same category 40 + same location 20 + shared words {black, hp, laptop, charger, plugged} capped at 30 + found
1 day later round(10 − 0.67) = 9 → **99**.

The flowchart of the algorithm is in [flowcharts.md](diagrams/flowcharts.md#2-auto-matching-srcincludesmatchingphp).

## 3.7 System Design

### 3.7.1 System Architecture

FindIt follows a three-tier architecture (presentation, application, data). See
[architecture.md](diagrams/architecture.md) (Figure 3.1).

### 3.7.2 Use Case Diagram

The actors (Visitor, User, Admin) and their use cases are shown in [use-case.md](diagrams/use-case.md)
(Figure 3.2).

### 3.7.3 Data Flow Diagrams

The context diagram (Level 0) and the Level 1 DFD with seven processes and six data stores are in
[dfd.md](diagrams/dfd.md) (Figures 3.3 and 3.4).

### 3.7.4 Process Flowcharts

Flowcharts for reporting an item, auto-matching, claim submission and claim review/collection are in
[flowcharts.md](diagrams/flowcharts.md) (Figures 3.6–3.9).

### 3.7.5 Database Design

The database `findit` uses MySQL 8 with the InnoDB engine (for foreign keys and transactions) and the utf8mb4
character set. The Entity Relationship Diagram is in [erd.md](diagrams/erd.md) (Figure 3.5).

**Table 3.1: users**

| Field | Type | Description |
|---|---|---|
| id | INT UNSIGNED, PK, AI | Unique user ID |
| full_name | VARCHAR(100) | Full name |
| email | VARCHAR(150), UNIQUE | Login email |
| phone | VARCHAR(20), NULL | Phone number |
| matric_or_staff_no | VARCHAR(30) | Matric number (students) or staff number |
| user_type | ENUM('student','staff') | Category of user |
| password_hash | VARCHAR(255) | bcrypt hash from `password_hash()` |
| role | ENUM('admin','user') | Access level |
| created_at | TIMESTAMP | Registration time |

**Table 3.2: categories** – `id` (PK), `name` (VARCHAR(60), UNIQUE). Seeded with Electronics, Phones, ID Cards,
Documents, Keys, Bags, Wallets & Purses, Books & Notes, Clothing, Jewelry & Accessories, Others.

**Table 3.3: locations** – `id` (PK), `name` (VARCHAR(80), UNIQUE). Seeded with Main Library, Faculty of Science,
Faculty of Engineering, Lecture Theatre, Cafeteria, Male Hostel, Female Hostel, Sports Complex, Admin Block,
Car Park, Chapel/Mosque, Other.

**Table 3.4: items**

| Field | Type | Description |
|---|---|---|
| id | INT UNSIGNED, PK, AI | Item ID |
| user_id | FK → users | Reporter (owner or finder) |
| type | ENUM('lost','found') | Report type |
| title | VARCHAR(120) | Short title |
| description | TEXT | Detailed description |
| category_id | FK → categories | Category |
| location_id | FK → locations | Campus location |
| location_detail | VARCHAR(150), NULL | Exact spot |
| event_date | DATE | Date lost / found |
| photo | VARCHAR(100), NULL | Random file name in `public/uploads` |
| contact_preference | VARCHAR(50) | Preferred contact method |
| verification_detail | TEXT, NULL | Hidden distinctive feature (found items only) |
| held_at | ENUM('finder','security_office'), NULL | Custody of a found item |
| status | ENUM('open','matched','claimed','returned','closed') | Life-cycle status |
| created_at / updated_at | TIMESTAMP | Audit timestamps |

**Table 3.5: claims**

| Field | Type | Description |
|---|---|---|
| id | INT UNSIGNED, PK, AI | Claim ID |
| item_id | FK → items | Found item being claimed |
| claimant_id | FK → users | User making the claim |
| lost_item_id | FK → items, NULL | Claimant's own lost report (optional) |
| description_of_item | TEXT | Claimant's description |
| identifying_features | TEXT | Features only the owner would know |
| proof_details | TEXT, NULL | Receipt, serial number, etc. |
| status | ENUM('pending','approved','rejected','collected') | Claim status |
| admin_note | TEXT, NULL | Note from the Security Office |
| reviewed_by | FK → users, NULL | Admin who reviewed |
| reviewed_at / collected_at | DATETIME, NULL | Review and collection times |
| created_at | TIMESTAMP | Submission time |

**Table 3.6: activity_log** – `id`, `user_id` (FK, NULL), `action` (VARCHAR(255)), `item_id` (FK, NULL),
`claim_id` (FK, NULL), `created_at`. Foreign keys use `ON DELETE SET NULL` so that the audit trail survives
deletions.

### 3.7.6 Item and Claim Life Cycle

- **Item:** `open` → `matched` (a claim is in progress) → `claimed` (claim approved) → `returned` (owner collected
  it). A report can be `closed` by its owner or the admin at any time. If all claims on a matched item are
  rejected it returns to `open`.
- **Claim:** `pending` → `approved` → `collected`, or `pending` → `rejected`.

### 3.7.7 Input and Output Design

Inputs are HTML forms: registration, login, profile, report item, claim, admin review, and admin management
forms. Every form validates input on the server and redisplays entered values with clear error messages.
Outputs are web pages: home page with statistics, item cards with photo or category icon and status badges
(each with an icon and a word), item detail with possible matches, user dashboard, claim status list, and admin
dashboard with statistics, an SVG bar chart of items per category and the activity log. The visual design
(colours, typography, spacing, components) is specified in [DESIGN.md](DESIGN.md).

---

# CHAPTER FOUR: SYSTEM IMPLEMENTATION AND TESTING

## 4.1 Introduction

This chapter describes the tools used, the modules of the system, its main screens, the security measures and
the results of testing.

## 4.2 Tools and Technologies

| Tool | Purpose | Reason for choice |
|---|---|---|
| PHP 8.2 | Server-side language | Free, widely taught, runs on almost any host and on XAMPP; no framework needed for a system of this size, so the code is easy to read |
| MySQL 8 | Relational database | Free, reliable, supports foreign keys and transactions (InnoDB); bundled with XAMPP |
| PDO | Database access | Supports prepared statements, which prevent SQL injection |
| HTML5 & CSS3 | User interface | Standard, responsive layouts with CSS Grid/Flexbox, no external dependencies |
| JavaScript (vanilla) | Photo preview and confirmation dialogs | Small enhancements without a library |
| Apache 2 | Web server | Default in XAMPP and in the official `php:8.2-apache` image; supports `.htaccess` |
| Docker & Docker Compose | Containerisation | Same environment on every computer and on the server |
| Dokploy + Traefik | Deployment | Simple self-hosted deployment from a Git repository with automatic HTTPS |
| phpMyAdmin | Database administration | Importing the SQL file and inspecting data |
| Git | Version control | Tracks changes; Dokploy deploys from the `master` branch |
| Mermaid + mermaid-cli | Diagrams | Diagrams are stored as text and render on GitHub; PNG exports for the printed report are in `docs/diagrams/png/` |
| Instrument Sans (self-hosted woff2) | Typeface | One readable, distinctive family; served from the app itself, so no external font service is needed |
| Lucide icons (inline SVG) | Icons | Consistent, accessible line icons printed by a PHP `icon()` helper; no icon font or CDN |

## 4.3 System Modules

| Module | Files | Description |
|---|---|---|
| Configuration & bootstrap | `src/config.php`, `src/init.php` | Reads DB settings from environment variables (XAMPP defaults), starts a secure session and checks the CSRF token on every POST |
| Database | `src/includes/db.php` | PDO singleton and a `query()` helper for prepared statements |
| Authentication | `register.php`, `login.php`, `logout.php`, `profile.php`, `src/includes/auth.php` | Registration, login, logout, profile and password change; `require_login()` and `require_admin()` guards |
| Item reporting | `report.php`, `my-items.php` | Create/edit lost and found reports, photo upload, close reports |
| Search & browse | `items.php`, `item.php`, `index.php` | Lost/found tabs, filters, pagination, item detail with possible matches |
| Matching | `src/includes/matching.php` | `extract_keywords()`, `match_score()` and `find_matches()` |
| Claims | `claim.php`, `my-claims.php` | Submit claims, track status, see collection instructions |
| Admin | `public/admin/*.php` | Dashboard, items, claims queue, claim review, users, categories, locations, activity log |
| Shared helpers | `src/includes/helpers.php` | Escaping, flash messages, redirects, uploads, dates, pagination |
| User interface partials | `src/includes/ui.php`, `icons.php`, `header.php`, `footer.php`, `public/assets/` | Reusable pieces (icon, badge, item card, match card, page header, empty state, stat tile, form field, SVG chart), the app shell, stylesheet, fonts and the small JavaScript file |

## 4.4 Description of the Main Screens

The interface follows the design system in [DESIGN.md](DESIGN.md): one typeface (Instrument Sans), a pine-green and marigold
palette that meets WCAG AA contrast, inline SVG icons, and the same components (page header, item card, badge, table,
empty state) on every page. Lost and found are told apart by an icon and a word, not by colour alone. Every page also
works on a phone (390px wide): navigation collapses into a menu, and tables become stacked cards (Figures 4.18–4.20).
The full set of screenshots (every page as visitor, user and admin, on desktop and phone) is in
[`docs/screenshots/`](screenshots/).

**Figure 4.1: Home page.** A search box for found items, live numbers (items found, lost reports, items back with owners), the latest items handed in, a three-step explanation of how FindIt works and the newest lost and found reports.

![Figure 4.1: Home page](screenshots/home-1280.png)

**Figure 4.2: Login page.** Split layout: the left panel explains the service; the right panel has the form and the demo accounts, which fill in the form when clicked.

![Figure 4.2: Login page](screenshots/login-1280.png)

**Figure 4.3: Registration page.** Students and staff register with their matric or staff number. Admin accounts cannot be created here.

![Figure 4.3: Registration page](screenshots/register-1280.png)

**Figure 4.4: Browse found items.** Found/Lost switch, a toolbar with keyword search, category, place, date range and status filters, and item cards. Each card shows a photo (or the category icon), a "Lost" or "Found" tag with its own icon, the place, date and status.

![Figure 4.4: Browse found items](screenshots/browse-found-1280.png)

**Figure 4.5: Item detail.** Photo, description, key facts, a clear "Claim this item" call to action, and possible matches with the match score shown as a labelled bar with the reasons.

![Figure 4.5: Item detail](screenshots/item-public-1280.png)

**Figure 4.6: Report a found item.** A form in numbered sections. The private verification detail is highlighted, and the side panel explains why it must stay private. A preview of the chosen photo is shown before upload.

![Figure 4.6: Report a found item](screenshots/report-found-1280.png)

**Figure 4.7: Claim form.** The claimant describes the item and something only the owner would know, and can link their own lost report. A side panel explains what happens next.

![Figure 4.7: Claim form](screenshots/claim-form-1280.png)

**Figure 4.8: User dashboard.** Personal statistics, possible matches for each open report, and recent claims with their status.

![Figure 4.8: User dashboard](screenshots/dashboard-1280.png)

**Figure 4.9: My claims.** Each claim shows a progress line (sent, checked, collected), the Security Office's note and, once approved, where to collect the item.

![Figure 4.9: My claims](screenshots/my-claims-1280.png)

**Figure 4.10: My reports.** The user's lost and found reports with type, date, place and status, and actions to edit or close each one.

![Figure 4.10: My reports](screenshots/my-items-1280.png)

**Figure 4.11: Security Office overview.** Stat tiles (claims to review, awaiting pickup, open, matched, returned, recovery rate), the review queue, a bar chart of items per category (drawn as SVG on the server; lost bars are hatched) and recent activity.

![Figure 4.11: Security Office overview](screenshots/admin-overview-1280.png)

**Figure 4.12: Claim review.** Side-by-side comparison: the finder's private detail and record on the left, the claimant's answers on the right, plus the match score of the linked lost report. The admin approves or rejects with a note, then marks the item as collected.

![Figure 4.12: Claim review](screenshots/admin-claim-review-1280.png)

**Figure 4.13: Claims queue.** Claims grouped by status (to review, awaiting pickup, rejected, collected), oldest first.

![Figure 4.13: Claims queue](screenshots/admin-claims-1280.png)

**Figure 4.14: Manage items.** All reports with filters, an inline status change, and edit and delete actions. Admins can also log an item handed in at the desk.

![Figure 4.14: Manage items](screenshots/admin-items-1280.png)

**Figure 4.15: Manage people.** Search users, make or remove admins, and delete accounts (never your own).

![Figure 4.15: Manage people](screenshots/admin-users-1280.png)

**Figure 4.16: Categories.** Add and rename categories; a category can only be deleted when no item uses it. The locations screen works the same way.

![Figure 4.16: Categories](screenshots/admin-categories-1280.png)

**Figure 4.17: Activity log.** The audit trail of every report, claim decision and admin change.

![Figure 4.17: Activity log](screenshots/admin-activity-1280.png)

**Figure 4.18: Browse items on a phone.**

<img src="screenshots/browse-found-390.png" alt="Figure 4.18: Browse items on a phone" width="320">

**Figure 4.19: Item detail on a phone.**

<img src="screenshots/item-public-390.png" alt="Figure 4.19: Item detail on a phone" width="320">

**Figure 4.20: Admin items table as stacked cards on a phone.**

<img src="screenshots/admin-items-390.png" alt="Figure 4.20: Admin items table as stacked cards on a phone" width="320">

## 4.5 Security Measures

| Threat | Measure implemented |
|---|---|
| SQL injection | Every query uses PDO prepared statements with placeholders (`query($sql, $params)`); emulated prepares are disabled. Table names in the shared category/location screen come from a whitelist. |
| Weak password storage | Passwords are stored with `password_hash()` (bcrypt) and checked with `password_verify()`. |
| Session fixation / hijacking | `session_regenerate_id(true)` on login and password change; cookies are `HttpOnly`, `SameSite=Lax`, and `Secure` when served over HTTPS (including behind Traefik). |
| Cross-Site Request Forgery | A random 256-bit token is stored in the session and included in every POST form; `src/init.php` rejects any POST without a valid token (HTTP 400). Logout is POST-only. |
| Cross-Site Scripting | All user data is printed through `e()` (`htmlspecialchars` with `ENT_QUOTES`, UTF-8). |
| Broken access control | `require_admin()` at the top of every admin page; ownership checks before editing or closing a report; finders cannot claim their own items; users can only link their own lost reports to a claim. |
| Unsafe file upload | The real MIME type is detected with `finfo`; only JPEG, PNG and WEBP up to 2 MB are accepted; files get random names with a server-chosen extension; `public/uploads/.htaccess` disables PHP and denies any non-image file. |
| Information leakage | `verification_detail` is shown only to the admin and the finder; reporter contact details are never shown on public pages (only to the admin, and to an approved claimant when the finder holds the item). Database errors are logged, not displayed. |
| Exposure of source/config | Only `public/` is the web root in Docker; on XAMPP `.htaccess` files deny access to `src/`, `database/` and `docs/`. |
| User enumeration | Login shows the same message for an unknown email and a wrong password. |

## 4.6 System Testing

Testing was carried out at two levels: unit-level checks while each module was developed, and an automated
end-to-end test (a Python script using HTTP requests) run against the Docker deployment, which exercised every
flow as a real browser would, including CSRF tokens and file uploads. All 101 checks passed. The main test
cases are summarised below.

**Table 4.1: Test cases**

| ID | Description | Input | Expected result | Actual result | Status |
|---|---|---|---|---|---|
| TC01 | Register with invalid data | Email "x", password "abc", mismatched confirmation | Validation errors shown, no account created | Errors "Enter a valid email address", "Password must be at least 6 characters" shown | Pass |
| TC02 | Register a new student | Valid details | Account created, user logged in, redirected to dashboard | Redirected to dashboard with welcome message | Pass |
| TC03 | Register with an existing email | user@findit.test | Error "account already exists" | Error shown | Pass |
| TC04 | Attempt to self-register as admin | Extra field `role=admin` in POST | Account created with role "user" | Role stored as "user" | Pass |
| TC05 | Login with wrong password | user@findit.test / wrong | "Incorrect email or password" | Message shown | Pass |
| TC06 | Login with correct password | user@findit.test / user123 | Dashboard shown, new session ID issued | Dashboard shown; session cookie changed | Pass |
| TC07 | Session cookie flags | Any page | Cookie has HttpOnly and SameSite=Lax | Both flags present | Pass |
| TC08 | Report lost item with invalid data | Empty title, future date | Validation errors | "Title must be…", "date cannot be in the future" shown | Pass |
| TC09 | Report lost item | "Silver Casio wristwatch", Jewelry, Sports Complex | Item saved, item page shows possible match "Silver wristwatch" | Saved; match shown | Pass |
| TC10 | Report found item with photo | Wallet details + PNG photo | Item saved, photo stored with random 32-hex name, verification detail visible to finder | As expected | Pass |
| TC11 | Upload a PHP file disguised as PNG | `shell.php.png` containing PHP code | Rejected: "Only JPG, PNG and WEBP images are allowed" | Rejected | Pass |
| TC12 | Upload a file larger than 2 MB | 2 MB + 10 bytes | Rejected: "too large" | Rejected | Pass |
| TC13 | Execute a script in uploads | Request `/uploads/t.php` | Access denied (403), not executed | 403 returned | Pass |
| TC14 | Verification detail privacy | Visitor / other user opens found item | Verification detail and reporter email not shown | Not shown | Pass |
| TC15 | Keyword search | q = "charger" (Found tab) | Only charger items listed | As expected | Pass |
| TC16 | Category, location, date range and status filters | Phones; Sports Complex; 10–13 Nov; Claimed | Correct subsets returned | Correct subsets | Pass |
| TC17 | SQL injection attempt in search | q = `' OR 1=1 -- ` | No error, 0 results | 0 results, page loads | Pass |
| TC18 | Automatic matching on seed data | Open item #2 (HP charger) and #3 (Samsung phone) | Items #1 and #4 respectively listed as possible matches | Listed (scores 99 and 79) | Pass |
| TC19 | Dashboard matches | Login as user@findit.test | "Possible matches for your reports" with scored cards | Shown | Pass |
| TC20 | Edit another user's report | Open `report.php?id=<other's item>` | Redirect with "You can only edit your own reports" | As expected | Pass |
| TC21 | Close another user's report | POST close with other's item ID | "You can only close your own reports" | As expected | Pass |
| TC22 | Finder claims own item | Open `claim.php` on own found item | Refused | "You reported this item as found, so you cannot claim it" | Pass |
| TC23 | Submit claim | Description, features, proof, linked lost report | Claim pending, item status "matched" | As expected | Pass |
| TC24 | Second pending claim by same user | Open claim page again | Refused | "You already have a claim for this item" | Pass |
| TC25 | Link someone else's lost report | lost_item_id of another user | Validation error | "Choose one of your own lost reports" | Pass |
| TC26 | User opens admin pages | All 8 admin URLs as normal user | Redirected to dashboard with "Access denied" | Redirected (302) for all | Pass |
| TC27 | POST without / with wrong CSRF token | Form submission without token, with "deadbeef" | HTTP 400, no change | 400 returned | Pass |
| TC28 | Reject claim without note | Empty note | Error asking for a note | Error shown | Pass |
| TC29 | Approve claim | Admin approves | Claim approved, item "claimed", other pending claim auto-rejected with note | As expected | Pass |
| TC30 | Approved claimant view | Claimant opens My Claims | "Approved" message with collection instructions / finder contact | Shown | Pass |
| TC31 | Mark collected | Admin clicks "Mark as collected" | Claim "collected", found and linked lost items "returned" | As expected | Pass |
| TC32 | Reject pending claim | Admin rejects seeded claim #1 with note | Claim rejected; found item #9 and linked lost item #10 back to "open" | As expected | Pass |
| TC33 | Admin changes item status | Set item #11 to closed | Status updated, logged | As expected | Pass |
| TC34 | Log handed-in item | Admin desk form on behalf of a user | Found item created, held at Security Office | As expected | Pass |
| TC35 | Admin deletes item | Delete item | Item and its claims removed; item page returns 404 | As expected | Pass |
| TC36 | Manage users | Search, promote, demote, delete; delete self | Actions succeed; self-deletion refused | As expected | Pass |
| TC37 | Deleted user's session | Deleted user requests dashboard | Treated as logged out | Redirect to login | Pass |
| TC38 | Manage categories/locations | Add, duplicate, rename, delete unused, delete in-use | Duplicate and in-use deletion refused, others succeed | As expected | Pass |
| TC39 | Activity log | Open admin activity log | Approvals, deletions and other actions listed | Listed | Pass |
| TC40 | Change password | Wrong current password; then correct | First refused; then changed and new password works | As expected | Pass |
| TC41 | XSS attempt | Title `<script>alert(1)</script>` | Displayed as text, not executed | Escaped (`&lt;script&gt;`) | Pass |
| TC42 | Logout | POST logout | Session cleared; dashboard requires login again | As expected | Pass |

## 4.7 System Requirements

**Server:** PHP 8.2+ with `pdo_mysql` and `fileinfo`, MySQL 8 (or MariaDB 10.4+), Apache with `.htaccess`
support – or Docker with Compose.
**Client:** any modern web browser (Chrome, Firefox, Edge, Safari) on a phone or computer.

## 4.8 Installation

See [README.md](../README.md) for step-by-step instructions for Docker (`docker compose up --build`), XAMPP/WAMP
(import `database/database.sql` in phpMyAdmin) and Dokploy deployment.

---

# CHAPTER FIVE: SUMMARY, CONCLUSION AND RECOMMENDATIONS

## 5.1 Summary

This project addressed the problem of scattered, unverified and unrecorded handling of lost and found items on
a university campus. The existing process was analysed and a web-based system, FindIt, was designed using the
Waterfall model and implemented with PHP 8.2 and MySQL 8. The system lets students and staff report lost and
found items with photos, search all reports, receive automatic match suggestions, and claim items through a
verification process controlled by the Security Office. The admin panel provides item, claim, user, category
and location management, statistics such as the recovery rate, and a full activity log. The system was secured
against common web attacks and tested with 101 automated end-to-end checks, all of which passed.

## 5.2 Conclusion

All the objectives stated in Section 1.3 were achieved. The database was designed and implemented (objective 1);
registration, login and item reporting with photos work (objective 2); search and filtering are available
(objective 3); the rule-based matching algorithm suggests relevant matches such as the laptop charger and phone
pairs in the demo data (objective 4); the claim workflow keeps verification information secret and lets the
Security Office approve, reject and record collection (objective 5); the admin panel is complete (objective 6);
and the security measures in Section 4.5 were implemented and tested (objective 7). FindIt therefore provides a
practical, low-cost solution that can increase the number of lost items returned to their rightful owners on
campus.

## 5.3 Recommendations

1. The university should adopt FindIt as the official lost and found channel and make the Security Office its
   administrator.
2. Departments, hostels and the library should display posters with the FindIt address and encourage finders to
   report items immediately.
3. The admin should regularly review the activity log and close stale reports at the end of each semester.
4. The default admin password must be changed immediately after deployment, and the server should be served
   over HTTPS (as configured with Dokploy and Traefik).

## 5.4 Suggestions for Future Work

1. **E-mail and SMS alerts** – notify owners automatically when a new found item matches their lost report and
   when their claim status changes.
2. **QR code tags** – let students register valuables and print QR stickers; a finder scans the tag to report the
   item directly to its owner without revealing personal details.
3. **Image-based matching** – compare uploaded photos using computer vision to improve matching accuracy.
4. **Improved text matching** – use synonyms ("phone"/"mobile") and TF-IDF or embeddings instead of exact keyword
   overlap.
5. **Mobile application** – a native or progressive web app with push notifications and camera upload.
6. **Integration with the university portal** – single sign-on with the student/staff portal to verify identity
   automatically.
7. **Disposal management** – track unclaimed items after a set period and record donation or disposal.

---

# REFERENCES

> **Note to the student:** the entries below are **placeholders** that indicate the kinds of sources to cite.
> Every entry marked **[TO BE VERIFIED]** must be checked against the actual source (author, year, title, publisher,
> DOI/URL) and replaced with a real, correctly formatted APA 7th edition reference before submission.

- Eze, [Initials]. (2022). *[Title of a Nigerian university project or article on a web-based lost and found system]*. [Journal/Institution]. **[TO BE VERIFIED]**
- Ibrahim, [Initials], [Co-author], & [Co-author]. (2021). *[Title of study on computerised lost and found management in universities]*. *[Journal Name]*, *[Volume]*([Issue]), [pages]. **[TO BE VERIFIED]**
- Manning, C. D., Raghavan, P., & Schütze, H. (2008). *Introduction to information retrieval*. Cambridge University Press. **[TO BE VERIFIED]**
- Okonkwo, [Initials], & Adebayo, [Initials]. (2020). *[Title on the use of social media for lost item recovery on campus]*. *[Journal Name]*. **[TO BE VERIFIED]**
- OWASP Foundation. ([Year]). *OWASP Top Ten*. [URL]. **[TO BE VERIFIED]**
- PHP Documentation Group. ([Year]). *PHP manual: Password hashing, PDO and sessions*. [URL]. **[TO BE VERIFIED]**
- Pressman, R. S., & Maxim, B. R. (2020). *Software engineering: A practitioner's approach* (9th ed.). McGraw-Hill. **[TO BE VERIFIED]**
- Smith, [Initials]. (2019). *[Title on lost property management processes in organisations]*. [Publisher]. **[TO BE VERIFIED]**
- Sommerville, I. (2016). *Software engineering* (10th ed.). Pearson. **[TO BE VERIFIED]**
- Welling, L., & Thomson, L. (2016). *PHP and MySQL web development* (5th ed.). Addison-Wesley. **[TO BE VERIFIED]**
- [Author]. ([Year]). *[Title of a study on image-based lost item matching using deep learning]*. [Source]. **[TO BE VERIFIED]**

---

# APPENDIX A: INSTALLATION GUIDE

Summary (full details in [README.md](../README.md)):

- **Docker:** `docker compose up --build`, then open <http://localhost:8080>. Stop with `docker compose down`.
- **XAMPP/WAMP:** copy the folder to `htdocs`, import `database/database.sql` in phpMyAdmin, open
  <http://localhost/findit/public/>.
- **Dokploy:** create a Compose service from the Git repository (branch `master`, file
  `docker-compose.prod.yml`), set `DB_USER`, `DB_PASS`, `MYSQL_ROOT_PASSWORD`, deploy, then add a domain on
  service `app`, port 80.

**Demo accounts:** `admin@findit.test` / `admin123` (Security Office), `user@findit.test` / `user123` (student).

# APPENDIX B: SOURCE CODE STRUCTURE

```
public/                 web root: one PHP file per page, admin/ panel, assets/css/style.css, uploads/
src/config.php          configuration from environment variables
src/init.php            bootstrap: secure session, includes, CSRF check
src/includes/           db.php, auth.php, csrf.php, helpers.php, matching.php,
                        header.php, footer.php, lookup-admin.php
database/database.sql   schema and demo data
docs/                   this report and the diagrams
```

[ATTACH OR PRINT KEY SOURCE FILES HERE IF REQUIRED BY THE DEPARTMENT, e.g. `src/includes/matching.php`,
`public/claim.php`, `public/admin/claim.php`.]
