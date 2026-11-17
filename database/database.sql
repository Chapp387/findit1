-- =====================================================================
--  FindIt - Campus Lost and Found Management System
--  Database schema + demo seed data (MySQL 8 / MariaDB 10.4+)
--
--  XAMPP/WAMP : open phpMyAdmin -> Import -> choose this file.
--  Docker     : mounted into /docker-entrypoint-initdb.d/ and run
--               automatically the first time the MySQL container starts.
--
--  Demo logins:  admin@findit.test / admin123   (Security Office admin)
--                user@findit.test  / user123    (student)
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+01:00';

CREATE DATABASE IF NOT EXISTS findit CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE findit;

-- Drop old tables (children first because of foreign keys) so the file can be re-imported.
DROP TABLE IF EXISTS activity_log;
DROP TABLE IF EXISTS claims;
DROP TABLE IF EXISTS items;
DROP TABLE IF EXISTS locations;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

-- ---------------------------------------------------------------------
-- users: students, staff and Security Office admins
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name          VARCHAR(100) NOT NULL,
    email              VARCHAR(150) NOT NULL UNIQUE,
    phone              VARCHAR(20)  NULL,
    matric_or_staff_no VARCHAR(30)  NULL,
    user_type          ENUM('student', 'staff') NOT NULL DEFAULT 'student',
    password_hash      VARCHAR(255) NOT NULL,
    role               ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- categories and locations: lookup tables managed by the admin
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE locations (
    id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- items: every lost or found report
--   verification_detail is ONLY for found items and is never shown
--   publicly (only the admin and the finder can see it).
-- ---------------------------------------------------------------------
CREATE TABLE items (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id             INT UNSIGNED NOT NULL,
    type                ENUM('lost', 'found') NOT NULL,
    title               VARCHAR(120) NOT NULL,
    description         TEXT NOT NULL,
    category_id         INT UNSIGNED NOT NULL,
    location_id         INT UNSIGNED NOT NULL,
    location_detail     VARCHAR(150) NULL,
    event_date          DATE NOT NULL,                 -- date lost / date found
    photo               VARCHAR(100) NULL,             -- file name in public/uploads
    contact_preference  VARCHAR(50)  NULL,
    verification_detail TEXT NULL,                     -- found items only (hidden)
    held_at             ENUM('finder', 'security_office') NULL,  -- found items only
    status              ENUM('open', 'matched', 'claimed', 'returned', 'closed') NOT NULL DEFAULT 'open',
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_items_user     FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE,
    CONSTRAINT fk_items_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    CONSTRAINT fk_items_location FOREIGN KEY (location_id) REFERENCES locations(id)  ON DELETE RESTRICT,
    INDEX idx_items_type_status (type, status),
    INDEX idx_items_event_date (event_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- claims: an owner asks for a FOUND item to be returned to them
-- ---------------------------------------------------------------------
CREATE TABLE claims (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id              INT UNSIGNED NOT NULL,        -- the found item being claimed
    claimant_id          INT UNSIGNED NOT NULL,
    lost_item_id         INT UNSIGNED NULL,            -- claimant's own lost report (optional)
    description_of_item  TEXT NOT NULL,
    identifying_features TEXT NOT NULL,
    proof_details        TEXT NULL,
    status               ENUM('pending', 'approved', 'rejected', 'collected') NOT NULL DEFAULT 'pending',
    admin_note           TEXT NULL,
    reviewed_by          INT UNSIGNED NULL,
    reviewed_at          DATETIME NULL,
    collected_at         DATETIME NULL,
    created_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_claims_item      FOREIGN KEY (item_id)      REFERENCES items(id) ON DELETE CASCADE,
    CONSTRAINT fk_claims_claimant  FOREIGN KEY (claimant_id)  REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_claims_lost_item FOREIGN KEY (lost_item_id) REFERENCES items(id) ON DELETE SET NULL,
    CONSTRAINT fk_claims_reviewer  FOREIGN KEY (reviewed_by)  REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_claims_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- activity_log: audit trail of important actions
-- ---------------------------------------------------------------------
CREATE TABLE activity_log (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NULL,
    action     VARCHAR(255) NOT NULL,
    item_id    INT UNSIGNED NULL,
    claim_id   INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_log_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE SET NULL,
    CONSTRAINT fk_log_item  FOREIGN KEY (item_id)  REFERENCES items(id)  ON DELETE SET NULL,
    CONSTRAINT fk_log_claim FOREIGN KEY (claim_id) REFERENCES claims(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  SEED DATA
-- =====================================================================

-- Passwords: admin123 for the admin, user123 for everyone else (bcrypt hashes from password_hash()).
INSERT INTO users (id, full_name, email, phone, matric_or_staff_no, user_type, password_hash, role, created_at) VALUES
(1, 'Security Office',     'admin@findit.test', '08010000000', 'SEC/001',      'staff',   '$2y$10$xdTCPGlJfxjQlm39.LOIROHkMP4nhQNvkw.HXUp/08YBeDFAb8K6u', 'admin', '2026-10-01 08:00:00'),
(2, 'Chidi Okafor',        'user@findit.test',  '08031234567', 'CSC/2021/045', 'student', '$2y$10$ss7MPR0yUk9NZVLMLpD4WOnUXTp61t8ZagvnsSHc/rfQ1saqb4ItW', 'user',  '2026-10-02 09:15:00'),
(3, 'Aisha Bello',         'aisha@findit.test', '08059876543', 'MCB/2022/112', 'student', '$2y$10$ss7MPR0yUk9NZVLMLpD4WOnUXTp61t8ZagvnsSHc/rfQ1saqb4ItW', 'user',  '2026-10-03 10:30:00'),
(4, 'Dr. Tunde Adeyemi',   'tunde@findit.test', '08024681357', 'STF/0387',     'staff',   '$2y$10$ss7MPR0yUk9NZVLMLpD4WOnUXTp61t8ZagvnsSHc/rfQ1saqb4ItW', 'user',  '2026-10-03 11:00:00'),
(5, 'Ngozi Eze',           'ngozi@findit.test', '08093572468', 'ENG/2023/078', 'student', '$2y$10$ss7MPR0yUk9NZVLMLpD4WOnUXTp61t8ZagvnsSHc/rfQ1saqb4ItW', 'user',  '2026-10-04 14:20:00');

INSERT INTO categories (id, name) VALUES
(1, 'Electronics'), (2, 'Phones'), (3, 'ID Cards'), (4, 'Documents'), (5, 'Keys'), (6, 'Bags'),
(7, 'Wallets & Purses'), (8, 'Books & Notes'), (9, 'Clothing'), (10, 'Jewelry & Accessories'), (11, 'Others');

INSERT INTO locations (id, name) VALUES
(1, 'Main Library'), (2, 'Faculty of Science'), (3, 'Faculty of Engineering'), (4, 'Lecture Theatre'),
(5, 'Cafeteria'), (6, 'Male Hostel'), (7, 'Female Hostel'), (8, 'Sports Complex'), (9, 'Admin Block'),
(10, 'Car Park'), (11, 'Chapel/Mosque'), (12, 'Other');

-- Items. Pairs that auto-match: (1 lost, 2 found) laptop charger, (3 lost, 4 found) Samsung phone,
-- (10 lost, 9 found) black backpack. Item 7 is claimed, items 5 & 6 are returned.
INSERT INTO items (id, user_id, type, title, description, category_id, location_id, location_detail, event_date, photo, contact_preference, verification_detail, held_at, status, created_at) VALUES
(1, 2, 'lost',  'Black HP laptop charger',
    'Black HP laptop charger (65W) with a long cable. I left it plugged in at a reading table on the second floor.',
    1, 1, 'Second floor reading area', '2026-11-03', NULL, 'Email', NULL, NULL, 'open', '2026-11-03 18:20:00'),
(2, 3, 'found', 'HP laptop charger',
    'Found a black HP laptop charger still plugged into a socket near the reading tables.',
    1, 1, 'Second floor, beside the window sockets', '2026-11-04', NULL, 'Through the Security Office',
    'The charger brick has the initials "C.O." written in white correction fluid.', 'security_office', 'open', '2026-11-04 12:05:00'),
(3, 5, 'lost',  'Blue Samsung Galaxy A14 phone',
    'Samsung Galaxy A14 in a blue rubber case. Lost after lunch, possibly dropped on the way to class.',
    2, 5, 'Near the drinks counter', '2026-11-08', NULL, 'Phone call', NULL, NULL, 'open', '2026-11-08 15:40:00'),
(4, 4, 'found', 'Samsung phone with blue case',
    'Samsung phone in a blue case found under a seat after the 2pm lecture. The phone is switched off.',
    2, 4, 'Row F, under a seat', '2026-11-09', NULL, 'Email',
    'Lock screen wallpaper is a picture of a cat; small crack on the top-left corner of the screen.', 'finder', 'open', '2026-11-09 16:10:00'),
(5, 3, 'lost',  'Student ID card - Aisha Bello',
    'My student ID card in a clear plastic holder with a green lanyard.',
    3, 2, 'Microbiology lab corridor', '2026-10-28', NULL, 'Email', NULL, NULL, 'returned', '2026-10-28 11:00:00'),
(6, 2, 'found', 'Student ID card in clear holder',
    'Found a student ID card in a clear holder with a green lanyard on the corridor floor.',
    3, 2, 'Ground floor corridor', '2026-10-29', NULL, 'Through the Security Office',
    'Name on the card is Aisha Bello, matric number MCB/2022/112.', 'security_office', 'returned', '2026-10-29 09:30:00'),
(7, 4, 'found', 'Bunch of keys with red keyholder',
    'Three keys on a ring with a red plastic keyholder. Found on the ground beside a parked bus.',
    5, 10, 'Beside the staff bus stop', '2026-11-05', NULL, 'Through the Security Office',
    'One Yale key has "B12" scratched on it; the keyholder says "Lagos 2019".', 'security_office', 'claimed', '2026-11-05 17:45:00'),
(8, 4, 'lost',  'Brown leather wallet',
    'Brown leather wallet with my staff ID, ATM cards and some cash. Probably fell out of my pocket.',
    7, 8, 'Near the football pitch stands', '2026-11-10', NULL, 'Phone call', NULL, NULL, 'open', '2026-11-10 19:00:00'),
(9, 5, 'found', 'Black backpack with textbooks',
    'Black Jansport backpack containing two textbooks and a calculator, left on a seat after the lecture.',
    6, 4, 'Back row of the theatre', '2026-11-12', NULL, 'WhatsApp / SMS',
    'Inside the front pocket there is a yellow highlighter and a library card.', 'finder', 'matched', '2026-11-12 13:25:00'),
(10, 2, 'lost', 'Black Jansport backpack',
    'Black Jansport backpack with my textbooks (Data Structures, Calculus) and a Casio calculator.',
    6, 4, 'Back rows', '2026-11-12', NULL, 'Phone call', NULL, NULL, 'matched', '2026-11-12 15:00:00'),
(11, 5, 'lost', 'Calculus textbook (Stroud)',
    'Engineering Mathematics by K.A. Stroud, 7th edition, with my name written on the first page.',
    8, 1, 'Ground floor study area', '2026-11-14', NULL, 'Email', NULL, NULL, 'open', '2026-11-14 10:10:00'),
(12, 3, 'found', 'Silver wristwatch',
    'Silver metal wristwatch found in the changing room.',
    10, 8, 'Female changing room', '2026-11-15', NULL, 'Through the Security Office',
    'Engraving on the back of the watch reads "Love, Mum".', 'security_office', 'open', '2026-11-15 08:50:00');

-- Claims: 1 pending, 1 approved, 1 rejected, plus 1 collected (completed return).
INSERT INTO claims (id, item_id, claimant_id, lost_item_id, description_of_item, identifying_features, proof_details, status, admin_note, reviewed_by, reviewed_at, collected_at, created_at) VALUES
(1, 9, 2, 10,
    'Black Jansport backpack with Data Structures and Calculus textbooks and a Casio fx-991 calculator.',
    'Yellow highlighter and my library card in the front pocket.',
    'My name and matric number are written inside both textbooks.',
    'pending', NULL, NULL, NULL, NULL, '2026-11-13 09:00:00'),
(2, 7, 5, NULL,
    'Three keys on a ring with a red keyholder.',
    'One of the keys has B12 scratched on it - it is my hostel room key (Block B, room 12).',
    'The hostel porter can confirm I live in Block B room 12.',
    'approved', 'Key details match. Please collect at the Security Office with your ID card.', 1, '2026-11-07 10:00:00', NULL, '2026-11-06 08:30:00'),
(3, 7, 2, NULL,
    'Keys with a red holder.',
    'They are my car keys.',
    NULL,
    'rejected', 'Description does not match: these are not car keys.', 1, '2026-11-06 15:00:00', NULL, '2026-11-06 12:10:00'),
(4, 6, 3, 5,
    'My student ID card in a clear holder with a green lanyard.',
    'The card has my name and photo on it.',
    'I can show my course registration form with the same matric number.',
    'collected', 'Identity confirmed against the card photo.', 1, '2026-10-30 09:00:00', '2026-10-30 14:00:00', '2026-10-29 18:00:00');

INSERT INTO activity_log (user_id, action, item_id, claim_id, created_at) VALUES
(3, 'Reported lost item "Student ID card - Aisha Bello"', 5, NULL, '2026-10-28 11:00:00'),
(2, 'Reported found item "Student ID card in clear holder"', 6, NULL, '2026-10-29 09:30:00'),
(3, 'Submitted claim #4 for "Student ID card in clear holder"', 6, 4, '2026-10-29 18:00:00'),
(1, 'Approved claim #4', 6, 4, '2026-10-30 09:00:00'),
(1, 'Marked claim #4 as collected (item returned)', 6, 4, '2026-10-30 14:00:00'),
(2, 'Reported lost item "Black HP laptop charger"', 1, NULL, '2026-11-03 18:20:00'),
(3, 'Reported found item "HP laptop charger"', 2, NULL, '2026-11-04 12:05:00'),
(4, 'Reported found item "Bunch of keys with red keyholder"', 7, NULL, '2026-11-05 17:45:00'),
(5, 'Submitted claim #2 for "Bunch of keys with red keyholder"', 7, 2, '2026-11-06 08:30:00'),
(2, 'Submitted claim #3 for "Bunch of keys with red keyholder"', 7, 3, '2026-11-06 12:10:00'),
(1, 'Rejected claim #3', 7, 3, '2026-11-06 15:00:00'),
(1, 'Approved claim #2', 7, 2, '2026-11-07 10:00:00'),
(5, 'Reported lost item "Blue Samsung Galaxy A14 phone"', 3, NULL, '2026-11-08 15:40:00'),
(4, 'Reported found item "Samsung phone with blue case"', 4, NULL, '2026-11-09 16:10:00'),
(4, 'Reported lost item "Brown leather wallet"', 8, NULL, '2026-11-10 19:00:00'),
(5, 'Reported found item "Black backpack with textbooks"', 9, NULL, '2026-11-12 13:25:00'),
(2, 'Reported lost item "Black Jansport backpack"', 10, NULL, '2026-11-12 15:00:00'),
(2, 'Submitted claim #1 for "Black backpack with textbooks"', 9, 1, '2026-11-13 09:00:00'),
(5, 'Reported lost item "Calculus textbook (Stroud)"', 11, NULL, '2026-11-14 10:10:00'),
(3, 'Reported found item "Silver wristwatch"', 12, NULL, '2026-11-15 08:50:00');
