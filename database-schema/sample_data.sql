START TRANSACTION;

-- USERS moved below VOLUNTEERS to satisfy FK (users.volunteer_id -> volunteers.volunteer_id)

-- ORGANISATIONS
INSERT INTO `organisations` (`org_name`, `contact_person_full_name`, `email`, `phone`)
VALUES ('River Helpers', 'Mia Thompson', 'contact@riverhelpers.org', '+61 3 9000 0001'),
       ('Community Food Aid', 'Liam Nguyen', 'hello@communityfoodaid.au', '+61 3 9000 0002'),
       ('Park Care Victoria', 'Olivia Chen', 'info@parkcarevic.au', '+61 3 9000 0003'),
       ('Books for All', 'Noah Patel', 'team@booksforall.org', '+61 3 9000 0004'),
       ('Urban Greening Group', 'Ava Johnson', 'contact@urbangreening.org', '+61 3 9000 0005'),
       ('Shelter Support Network', 'Ethan Carter', 'support@sheltersupport.net', '+61 3 9000 0006'),
       ('Beach Clean Collective', 'Sophia Williams', 'crew@beachcleancollective.au', '+61 3 9000 0007'),
       ('Youth Mentors', 'Jack Wilson', 'admin@youthmentors.org', '+61 3 9000 0008'),
       ('Tech4Seniors', 'Isla Anderson', 'hi@tech4seniors.org', '+61 3 9000 0009'),
       ('Animal Friends', 'Henry Brown', 'care@animalfriends.au', '+61 3 9000 0010');

-- VOLUNTEERS
INSERT INTO `volunteers` (`full_name`, `email`, `phone`, `skills`, `profile_picture`, `status`)
VALUES ('Aria Lewis', 'aria.lewis@example.com', '+61 412 000 001', 'First aid; Event setup',
        'volunteers/volunteer_profiles/v001.png', 1),
       ('Benjamin Hall', 'ben.hall@example.com', '+61 412 000 002', 'Food handling; Logistics',
        'volunteers/volunteer_profiles/v002.png', 1),
       ('Charlotte King', 'charlotte.king@example.com', '+61 412 000 003', 'Tutoring; Mentoring',
        'volunteers/volunteer_profiles/v003.png', 0),
       ('Daniel Wright', 'daniel.wright@example.com', '+61 412 000 004', 'IT support; Web updates',
        'volunteers/volunteer_profiles/v004.png', 0),
       ('Emily Scott', 'emily.scott@example.com', '+61 412 000 005', 'Gardening; Planting; Mulching',
        'volunteers/volunteer_profiles/v005.png', 0),
       ('Felix Turner', 'felix.turner@example.com', '+61 412 000 006', 'Transport; Heavy lifting',
        'volunteers/volunteer_profiles/v006.png', 1),
       ('Grace Adams', 'grace.adams@example.com', '+61 412 000 007', 'Photography; Social media',
        'volunteers/volunteer_profiles/v007.png', 0),
       ('Hugo Baker', 'hugo.baker@example.com', '+61 412 000 008', 'Cooking; Packing hampers',
        'volunteers/volunteer_profiles/v008.png', 0),
       ('Ivy Parker', 'ivy.parker@example.com', '+61 412 000 009', 'Animal care; Admin',
        'volunteers/volunteer_profiles/v009.png', 0),
       ('Jay Cooper', 'jay.cooper@example.com', '+61 412 000 010', 'Public speaking; Fundraising',
        'volunteers/volunteer_profiles/v010.png', 1);


-- USERS (password hash is hashed for the string "password")
-- Hash used: $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi
INSERT INTO `users` (`username`, `password`, `is_admin`, `volunteer_id`)
VALUES ('amy', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, NULL),
       ('aria.lewis', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 0, 1),
       ('benjamin.hall', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 0, 2),
       ('charlotte.king', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 0, 3),
       ('daniel.wright', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 0, 4),
       ('emily.scott', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 0, 5),
       ('felix.turner', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 0, 6),
       ('grace.adams', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 0, 7),
       ('hugo.baker', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 0, 8),
       ('ivy.parker', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 0, 9),
       ('jay.cooper', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 0, 10);

-- EVENTS (organisation_id 1..10 exist from previous insert)
INSERT INTO `events` (`title`, `location`, `description`, `date`, `organisation_id`)
VALUES ('Yarra River Cleanup', 'Melbourne CBD', 'Quarterly litter collection along the Yarra.', '2025-09-01 10:00:00',
        1),
       ('Community Pantry Pack', 'Footscray', 'Assemble and pack food hampers for local families.',
        '2025-09-05 14:00:00', 2),
       ('Royal Park Tree Planting', 'Parkville', 'Plant native trees and lay mulch to support growth.',
        '2025-09-10 09:00:00', 3),
       ('Book Sorting Morning', 'Brunswick', 'Sort donated books by age group and condition.', '2025-09-12 10:00:00',
        4),
       ('Green Rooftop Build', 'Southbank', 'Assist installing planter boxes and soil on rooftop.',
        '2025-09-15 08:30:00', 5),
       ('Shelter Dinner Service', 'St Kilda', 'Prep, cook, and serve dinner for shelter residents.',
        '2025-09-18 17:00:00', 6),
       ('Brighton Beach Clean', 'Brighton', 'Monthly coastal cleanup and microplastic collection.',
        '2025-09-20 11:00:00', 7),
       ('Youth Mentoring Workshop', 'Dandenong', 'Support facilitators and mentor participants.', '2025-09-25 15:00:00',
        8),
       ('Seniors Tech Help Day', 'Box Hill', 'One-on-one device setup and tech literacy support.',
        '2025-09-28 13:00:00', 9),
       ('Animal Shelter Open Day', 'Preston', 'Greet visitors and help with basic animal care tasks.',
        '2025-10-01 09:30:00', 10);

-- VOLUNTEER ↔ EVENT
INSERT INTO `volunteer_event` (`event_id`, `volunteer_id`)
VALUES (1, 1),
       (2, 2),
       (3, 3),
       (4, 4),
       (5, 5),
       (6, 6),
       (7, 7),
       (8, 8),
       (9, 9),
       (10, 10);

-- CONTACT MESSAGES
INSERT INTO `contact_messages` (`full_name`, `email`, `phone`, `message`, `replied`, `created_at`, `replied_at`)
VALUES ('Liam Taylor', 'liam.taylor@example.com', '+61 412 111 111',
        'Hi, I\'d like to know more about upcoming cleanups.', 0, '2025-08-31 08:30:00', NULL),
       ('Olivia Brown', 'olivia.brown@example.com', NULL, 'Our organisation is interested in partnering for a book drive.', 1, '2025-08-30 10:15:00', '2025-08-31 12:00:00'),
       ('Noah Smith', 'noah.smith@example.com', '+61 3 9555 1234', 'Can I volunteer for the pantry packing this weekend?', 0, '2025-09-01 09:05:00', NULL),
       ('Ava Wilson', 'ava.wilson@example.com', '+61 400 222 333', 'I have a team of 5 available for a beach clean.', 1, '2025-09-01 11:45:00', '2025-09-01 15:20:00'),
       ('Ethan Davis', 'ethan.davis@example.com', NULL, 'Do you accept donated tools for planting events?', 0, '2025-09-02 14:10:00', NULL),
       ('Mia Johnson', 'mia.johnson@example.com', '+61 413 987 654', 'Please add me to the mailing list for festival volunteering.', 0, '2025-09-03 16:25:00', NULL);

COMMIT;
