USE universitydb;

INSERT IGNORE INTO users (id, name, role) VALUES
('S1001', 'Aisyah Rahman', 'student'),
('S1002', 'Daniel Wong', 'student'),
('L1001', 'Dr. Aminah Hassan', 'lecturer'),
('L1002', 'Prof. Lim Wei Jie', 'lecturer'),
('L1003', 'Dr. Farid Ismail', 'lecturer'),
('L1004', 'Ms. Nurul Huda', 'lecturer'),
('L1005', 'Dr. Priya Nair', 'lecturer'),
('L1006', 'Mr. Haziq Zulkifli', 'lecturer'),
('L1007', 'Prof. Tan Mei Ling', 'lecturer'),
('C1001', 'Ms. Siti Aminah', 'counselor'),
('C1002', 'Mr. Joseph Tan', 'counselor');

INSERT IGNORE INTO slots (id, type, lecturer_name, lecturer_id, subject, consultation_date, start_time, end_time, mode, status, room, meeting_link) VALUES
('s1',  'Lecturer',   'Dr. Aminah Hassan',  'L1001', 'Data Structures',         DATE_ADD(CURDATE(), INTERVAL 1 DAY),  '09:00:00', '10:00:00', 'Face-to-Face', 'Open',   'Block C, Room C3-12', NULL),
('s2',  'Lecturer',   'Prof. Lim Wei Jie',  'L1002', 'Database Systems',        DATE_ADD(CURDATE(), INTERVAL 1 DAY),  '14:00:00', '15:00:00', 'Online',       'Open',   NULL, 'https://meet.google.com/dbs-kmk-vpa'),
('s3',  'Lecturer',   'Dr. Farid Ismail',   'L1003', 'Web Programming',         DATE_ADD(CURDATE(), INTERVAL 2 DAY),  '10:00:00', '11:00:00', 'Online',       'Open',   NULL, 'https://meet.google.com/web-prg-zqe'),
('s4',  'Lecturer',   'Ms. Nurul Huda',     'L1004', 'Software Engineering',    DATE_ADD(CURDATE(), INTERVAL 2 DAY),  '15:00:00', '16:00:00', 'Face-to-Face', 'Open',   'Block A, Room A1-07', NULL),
('s5',  'Lecturer',   'Dr. Priya Nair',     'L1005', 'Artificial Intelligence', DATE_ADD(CURDATE(), INTERVAL 3 DAY),  '11:00:00', '12:00:00', 'Online',       'Open',   NULL, 'https://meet.google.com/aii-cns-mtr'),
('s6',  'Lecturer',   'Mr. Haziq Zulkifli', 'L1006', 'Computer Networks',       DATE_ADD(CURDATE(), INTERVAL 3 DAY),  '16:00:00', '17:00:00', 'Face-to-Face', 'Open',   'Block D, Room D2-03', NULL),
('s7',  'Lecturer',   'Prof. Tan Mei Ling', 'L1007', 'Final Year Project',      DATE_ADD(CURDATE(), INTERVAL 4 DAY),  '09:30:00', '10:30:00', 'Online',       'Open',   NULL, 'https://meet.google.com/fyp-tan-hlx'),
('s8',  'Lecturer',   'Dr. Aminah Hassan',  'L1001', 'Algorithms',              DATE_ADD(CURDATE(), INTERVAL 5 DAY),  '13:00:00', '14:00:00', 'Face-to-Face', 'Open',   'Block C, Room C3-12', NULL),
('s9',  'Lecturer',   'Prof. Lim Wei Jie',  'L1002', 'Database Systems',        DATE_ADD(CURDATE(), INTERVAL 6 DAY),  '10:00:00', '11:00:00', 'Online',       'Booked', NULL, 'https://meet.google.com/dbs-lim-qwe'),
('s10', 'Lecturer',   'Dr. Farid Ismail',   'L1003', 'Web Programming',         DATE_ADD(CURDATE(), INTERVAL 7 DAY),  '14:00:00', '15:00:00', 'Online',       'Booked', NULL, 'https://meet.google.com/web-frd-rty'),
('s11', 'Lecturer',   'Ms. Nurul Huda',     'L1004', 'Software Engineering',    DATE_ADD(CURDATE(), INTERVAL 8 DAY),  '09:00:00', '10:00:00', 'Face-to-Face', 'Booked', 'Block A, Room A1-07', NULL),
('s12', 'Lecturer',   'Dr. Priya Nair',     'L1005', 'Artificial Intelligence', DATE_ADD(CURDATE(), INTERVAL 9 DAY),  '15:00:00', '16:00:00', 'Online',       'Open',   NULL, 'https://meet.google.com/aii-prn-plm'),
('s13', 'Lecturer',   'Mr. Haziq Zulkifli', 'L1006', 'Computer Networks',       DATE_ADD(CURDATE(), INTERVAL 10 DAY), '11:00:00', '12:00:00', 'Face-to-Face', 'Open',   'Block D, Room D2-03', NULL),
('c1',  'Counseling', 'Ms. Siti Aminah',    'C1001', 'Academic Counseling',     DATE_ADD(CURDATE(), INTERVAL 2 DAY),  '10:00:00', '11:00:00', 'Online',       'Open',   NULL, 'https://meet.google.com/cns-acd-sit'),
('c2',  'Counseling', 'Mr. Joseph Tan',     'C1002', 'Career Counseling',       DATE_ADD(CURDATE(), INTERVAL 3 DAY),  '14:00:00', '15:00:00', 'Face-to-Face', 'Open',   'Student Wellness Centre, Room W1-02', NULL),
('c3',  'Counseling', 'Ms. Siti Aminah',    'C1001', 'Stress & Wellbeing',      DATE_ADD(CURDATE(), INTERVAL 4 DAY),  '16:00:00', '17:00:00', 'Face-to-Face', 'Open',   'Student Wellness Centre, Room W1-04', NULL),
('c4',  'Counseling', 'Mr. Joseph Tan',     'C1002', 'Study Skills',            DATE_ADD(CURDATE(), INTERVAL 6 DAY),  '20:00:00', '21:00:00', 'Online',       'Open',   NULL, 'https://meet.google.com/cns-stu-jtn');

INSERT IGNORE INTO requests (id, slot_id, student_id, student_name, lecturer_name, lecturer_id, target_type, request_date, start_time, end_time, mode, subject, topic, status, rejection_reason, created_at) VALUES
('r1', 's9',  'S1001', 'Aisyah Rahman', 'Prof. Lim Wei Jie',  'L1002', 'Lecturer', DATE_ADD(CURDATE(), INTERVAL 6 DAY),  '10:00:00', '11:00:00', 'Online',       'Database Systems',        'Normalisation and ER diagram review',    'Pending',  NULL, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
('r2', 's10', 'S1001', 'Aisyah Rahman', 'Dr. Farid Ismail',   'L1003', 'Lecturer', DATE_ADD(CURDATE(), INTERVAL 7 DAY),  '14:00:00', '15:00:00', 'Online',       'Web Programming',         'Help with my JavaScript DOM assignment', 'Approved', NULL, DATE_SUB(NOW(), INTERVAL 20 HOUR)),
('r3', 's11', 'S1001', 'Aisyah Rahman', 'Ms. Nurul Huda',     'L1004', 'Lecturer', DATE_ADD(CURDATE(), INTERVAL 8 DAY),  '09:00:00', '10:00:00', 'Face-to-Face', 'Software Engineering',    'Clarify UML use case requirements',      'Approved', NULL, DATE_SUB(NOW(), INTERVAL 30 HOUR)),
('r4', 's12', 'S1001', 'Aisyah Rahman', 'Dr. Priya Nair',     'L1005', 'Lecturer', DATE_ADD(CURDATE(), INTERVAL 9 DAY),  '15:00:00', '16:00:00', 'Online',       'Artificial Intelligence', 'Questions about search algorithm marks', 'Rejected', 'I am away at a conference on this date. Please choose another slot or email me for a time next week.', DATE_SUB(NOW(), INTERVAL 48 HOUR)),
('r5', 's13', 'S1001', 'Aisyah Rahman', 'Mr. Haziq Zulkifli', 'L1006', 'Lecturer', DATE_ADD(CURDATE(), INTERVAL 10 DAY), '11:00:00', '12:00:00', 'Face-to-Face', 'Computer Networks',       'Subnetting practice problems',           'Canceled', NULL, DATE_SUB(NOW(), INTERVAL 60 HOUR));

INSERT IGNORE INTO updates (id, update_type, update_key, parameters, is_read, created_at, user_id) VALUES
('u1', 'Approved', 'uApproved', JSON_OBJECT('n', 'Dr. Farid Ismail', 's', 'Web Programming'), FALSE, DATE_SUB(NOW(), INTERVAL 18 HOUR), 'S1001'),
('u2', 'Rejected', 'uRejected', JSON_OBJECT('n', 'Dr. Priya Nair',   's', 'Artificial Intelligence'), TRUE, DATE_SUB(NOW(), INTERVAL 44 HOUR), 'S1001');
