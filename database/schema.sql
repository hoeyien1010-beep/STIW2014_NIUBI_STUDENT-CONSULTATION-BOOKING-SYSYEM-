CREATE DATABASE IF NOT EXISTS universitydb
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE universitydb;

CREATE TABLE IF NOT EXISTS users (
    id VARCHAR(20) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    role ENUM('student', 'lecturer', 'counselor', 'admin') NOT NULL,
    email VARCHAR(100) UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    dept VARCHAR(60),
    office VARCHAR(60),
    phone VARCHAR(20),
    subject VARCHAR(60),
    bio VARCHAR(200),
    avatar_color VARCHAR(10) DEFAULT '#dfe6ff',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS slots (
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
    meeting_link VARCHAR(255),
    FOREIGN KEY (lecturer_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS requests (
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
    status ENUM('Pending', 'Approved', 'Completed', 'Rejected', 'Canceled') NOT NULL DEFAULT 'Pending',
    rejection_reason TEXT,
    cancel_reason TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (slot_id) REFERENCES slots(id) ON DELETE SET NULL,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (lecturer_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS change_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id VARCHAR(30) NOT NULL,
    new_date DATE NOT NULL,
    new_start_time TIME NOT NULL,
    new_end_time TIME NOT NULL,
    mode ENUM('Online', 'Face-to-Face') NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
    requested_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS reminders (
    request_id VARCHAR(30) NOT NULL,
    student_id VARCHAR(20) NOT NULL,
    PRIMARY KEY (request_id, student_id),
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS updates (
    id VARCHAR(50) PRIMARY KEY,
    update_type ENUM('Approved', 'Rejected', 'Canceled', 'Booked', 'Reminder', 'Reset') NOT NULL,
    update_key VARCHAR(50) NOT NULL,
    parameters JSON,
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    user_id VARCHAR(20),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
