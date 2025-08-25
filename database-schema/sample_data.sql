-- Sample data: 10 rows per table
START TRANSACTION;

-- USERS
INSERT INTO `users` (`username`, `password`)
VALUES ('alice', 'password'),
       ('bob', 'password'),
       ('carol', 'password'),
       ('dave', 'password'),
       ('erin', 'password'),
       ('frank', 'password'),
       ('grace', 'password'),
       ('heidi', 'password'),
       ('ivan', 'password'),
       ('judy', 'password');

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
        'uploads/profiles/v001.jpg', 'active'),
       ('Benjamin Hall', 'ben.hall@example.com', '+61 412 000 002', 'Food handling; Logistics',
        'uploads/profiles/v002.jpg', 'active'),
       ('Charlotte King', 'charlotte.king@example.com', '+61 412 000 003', 'Tutoring; Mentoring',
        'uploads/profiles/v003.jpg', 'active'),
       ('Daniel Wright', 'daniel.wright@example.com', '+61 412 000 004', 'IT support; Web updates',
        'uploads/profiles/v004.jpg', 'active'),
       ('Emily Scott', 'emily.scott@example.com', '+61 412 000 005', 'Gardening; Planting; Mulching',
        'uploads/profiles/v005.jpg', 'active'),
       ('Felix Turner', 'felix.turner@example.com', '+61 412 000 006', 'Transport; Heavy lifting',
        'uploads/profiles/v006.jpg', 'inactive'),
       ('Grace Adams', 'grace.adams@example.com', '+61 412 000 007', 'Photography; Social media',
        'uploads/profiles/v007.jpg', 'active'),
       ('Hugo Baker', 'hugo.baker@example.com', '+61 412 000 008', 'Cooking; Packing hampers',
        'uploads/profiles/v008.jpg', 'active'),
       ('Ivy Parker', 'ivy.parker@example.com', '+61 412 000 009', 'Animal care; Admin', 'uploads/profiles/v009.jpg',
        'active'),
       ('Jay Cooper', 'jay.cooper@example.com', '+61 412 000 010', 'Public speaking; Fundraising',
        'uploads/profiles/v010.jpg', 'active');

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

COMMIT;
