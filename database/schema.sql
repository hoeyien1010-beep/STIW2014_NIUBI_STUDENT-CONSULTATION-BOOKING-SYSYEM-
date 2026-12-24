CREATE DATABASE IF NOT EXISTS universitydb
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE universitydb;

CREATE TABLE users (
    id VARCHAR(20) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    role ENUM('student', 'lecturer', 'counselor', 'admin') NOT NULL
);

CREATE TABLE slots (
    id VARCHAR(30) PRIMARY KEY,
    type ENUM('Lecturer', 'Counseling') NOT NULL,
    lecturer_name VARCHAR(100) NOT NULL,
    lecturer_id VARCHAR(20),
    subject VARCHAR(100) NOT NULL,
    consultation_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    mode ENUM('Online', 'Face-to-Face') NOT NULL,
    status ENUM('Open', 'Booked') NOT NULL DEFAULT 'Open',
    room VARCHAR(150),
    meeting_link VARCHAR(255)
);

CREATE TABLE requests (
    id VARCHAR(30) PRIMARY KEY,
    slot_id VARCHAR(30),
    student_id VARCHAR(20) NOT NULL,
    student_name VARCHAR(100) NOT NULL,
    lecturer_name VARCHAR(100),
    lecturer_id VARCHAR(20),
    target_type ENUM('Lecturer', 'Counselor'),
    request_date DATE,
    start_time TIME,
    end_time TIME,
    mode ENUM('Online', 'Face-to-Face'),
    subject VARCHAR(100) NOT NULL,
    topic VARCHAR(300) NOT NULL,
    status ENUM('Pending', 'Approved', 'Rejected', 'Canceled')
        DEFAULT 'Pending',
    rejection_reason TEXT,
    cancel_reason TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
