-- CampusEvents demonstration data
-- For a fresh local academic installation only.
-- Import the database structure before this file.

START TRANSACTION;

-- 1. Sample categories

INSERT INTO categories (category_id, category_name)
VALUES
(1, 'Technology'),
(2, 'Career'),
(3, 'Social'),
(4, 'Sports'),
(5, 'Education');

-- 2. Demonstration accounts

SET @demo_hash = '$2y$10$2lW.rJqAKSOB5LdRWMx2.uhV.kjZj0i4ihkd64nXopRBqfyCpmasK';

INSERT INTO users (user_id, name, email, password_hash, role)
VALUES
(1, 'Demo Student', 'student@example.com', @demo_hash, 'student'),
(2, 'Demo Organiser', 'organiser@example.com', @demo_hash, 'organiser'),
(3, 'Demo Admin', 'admin@example.com', @demo_hash, 'admin');

-- 3. Sample university events

INSERT INTO events
(title, description, event_date, event_time, location, capacity, organiser_id, category_id)
VALUES
(
    'Coding Workshop',
    'Learn programming and improve your coding skills.',
    DATE_ADD(CURDATE(), INTERVAL 7 DAY),
    '10:00:00',
    'Computer Lab',
    30, 2, 1
),
(
    'Student Career Fair',
    'Explore career opportunities and meet employers.',
    DATE_ADD(CURDATE(), INTERVAL 9 DAY),
    '11:00:00',
    'Main Hall',
    100, 2, 2
),
(
    'Student Networking',
    'Connect with other university students.',
    DATE_ADD(CURDATE(), INTERVAL 10 DAY),
    '14:00:00',
    'Student Lounge',
    50, 2, 3
),
(
    'Football Tournament',
    'Participate in university sporting activities.',
    DATE_ADD(CURDATE(), INTERVAL 12 DAY),
    '12:00:00',
    'Sports Ground',
    40, 2, 4
),
(
    'Academic Skills Workshop',
    'Develop academic and study skills.',
    DATE_ADD(CURDATE(), INTERVAL 14 DAY),
    '10:30:00',
    'Room 201',
    25, 2, 5
);

COMMIT;