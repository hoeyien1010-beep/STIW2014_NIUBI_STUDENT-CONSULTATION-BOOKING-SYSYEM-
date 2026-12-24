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
    is_custom TINYINT(1) NOT NULL DEFAULT 0,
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

CREATE TABLE IF NOT EXISTS lecturer (
    slot_id VARCHAR(30) PRIMARY KEY,
    lecturer_id VARCHAR(20),
    lecturer_name VARCHAR(100) NOT NULL,
    subject VARCHAR(100) NOT NULL,
    consultation_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    mode ENUM('Online', 'Face-to-Face') NOT NULL,
    status ENUM('Open', 'Booked') NOT NULL DEFAULT 'Open',
    room VARCHAR(150),
    meeting_link VARCHAR(255),
    FOREIGN KEY (slot_id) REFERENCES slots(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS student (
    request_id VARCHAR(30) PRIMARY KEY,
    student_id VARCHAR(20) NOT NULL,
    student_name VARCHAR(100) NOT NULL,
    slot_id VARCHAR(30),
    is_custom TINYINT(1) NOT NULL DEFAULT 0,
    lecturer_id VARCHAR(20),
    lecturer_name VARCHAR(100),
    target_type ENUM('Lecturer', 'Counselor'),
    consultation_date DATE,
    start_time TIME,
    end_time TIME,
    mode ENUM('Online', 'Face-to-Face'),
    subject VARCHAR(100) NOT NULL,
    topic VARCHAR(300) NOT NULL,
    status ENUM('Pending', 'Approved', 'Completed', 'Rejected', 'Canceled') NOT NULL DEFAULT 'Pending',
    rejection_reason TEXT,
    cancel_reason TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE
);

DELIMITER $$

DROP TRIGGER IF EXISTS trg_slots_after_insert $$
CREATE TRIGGER trg_slots_after_insert
AFTER INSERT ON slots
FOR EACH ROW
BEGIN
    IF NEW.type = 'Lecturer' THEN
        INSERT INTO lecturer (slot_id, lecturer_id, lecturer_name, subject, consultation_date, start_time, end_time, mode, status, room, meeting_link)
        VALUES (NEW.id, NEW.lecturer_id, NEW.lecturer_name, NEW.subject, NEW.consultation_date, NEW.start_time, NEW.end_time, NEW.mode, NEW.status, NEW.room, NEW.meeting_link)
        ON DUPLICATE KEY UPDATE
            lecturer_id = VALUES(lecturer_id),
            lecturer_name = VALUES(lecturer_name),
            subject = VALUES(subject),
            consultation_date = VALUES(consultation_date),
            start_time = VALUES(start_time),
            end_time = VALUES(end_time),
            mode = VALUES(mode),
            status = VALUES(status),
            room = VALUES(room),
            meeting_link = VALUES(meeting_link);
    END IF;
END $$

DROP TRIGGER IF EXISTS trg_slots_after_update $$
CREATE TRIGGER trg_slots_after_update
AFTER UPDATE ON slots
FOR EACH ROW
BEGIN
    IF NEW.type = 'Lecturer' THEN
        INSERT INTO lecturer (slot_id, lecturer_id, lecturer_name, subject, consultation_date, start_time, end_time, mode, status, room, meeting_link)
        VALUES (NEW.id, NEW.lecturer_id, NEW.lecturer_name, NEW.subject, NEW.consultation_date, NEW.start_time, NEW.end_time, NEW.mode, NEW.status, NEW.room, NEW.meeting_link)
        ON DUPLICATE KEY UPDATE
            lecturer_id = VALUES(lecturer_id),
            lecturer_name = VALUES(lecturer_name),
            subject = VALUES(subject),
            consultation_date = VALUES(consultation_date),
            start_time = VALUES(start_time),
            end_time = VALUES(end_time),
            mode = VALUES(mode),
            status = VALUES(status),
            room = VALUES(room),
            meeting_link = VALUES(meeting_link);
    ELSE
        DELETE FROM lecturer WHERE slot_id = NEW.id;
    END IF;
END $$

DROP TRIGGER IF EXISTS trg_requests_after_insert $$
CREATE TRIGGER trg_requests_after_insert
AFTER INSERT ON requests
FOR EACH ROW
BEGIN
    INSERT INTO student (request_id, student_id, student_name, slot_id, is_custom, lecturer_id, lecturer_name, target_type, consultation_date, start_time, end_time, mode, subject, topic, status, rejection_reason, cancel_reason, created_at)
    VALUES (NEW.id, NEW.student_id, NEW.student_name, NEW.slot_id, NEW.is_custom, NEW.lecturer_id, NEW.lecturer_name, NEW.target_type, NEW.request_date, NEW.start_time, NEW.end_time, NEW.mode, NEW.subject, NEW.topic, NEW.status, NEW.rejection_reason, NEW.cancel_reason, NEW.created_at)
    ON DUPLICATE KEY UPDATE
        student_id = VALUES(student_id),
        student_name = VALUES(student_name),
        slot_id = VALUES(slot_id),
        is_custom = VALUES(is_custom),
        lecturer_id = VALUES(lecturer_id),
        lecturer_name = VALUES(lecturer_name),
        target_type = VALUES(target_type),
        consultation_date = VALUES(consultation_date),
        start_time = VALUES(start_time),
        end_time = VALUES(end_time),
        mode = VALUES(mode),
        subject = VALUES(subject),
        topic = VALUES(topic),
        status = VALUES(status),
        rejection_reason = VALUES(rejection_reason),
        cancel_reason = VALUES(cancel_reason);
END $$

DROP TRIGGER IF EXISTS trg_requests_after_update $$
CREATE TRIGGER trg_requests_after_update
AFTER UPDATE ON requests
FOR EACH ROW
BEGIN
    UPDATE student
    SET student_id = NEW.student_id,
        student_name = NEW.student_name,
        slot_id = NEW.slot_id,
        is_custom = NEW.is_custom,
        lecturer_id = NEW.lecturer_id,
        lecturer_name = NEW.lecturer_name,
        target_type = NEW.target_type,
        consultation_date = NEW.request_date,
        start_time = NEW.start_time,
        end_time = NEW.end_time,
        mode = NEW.mode,
        subject = NEW.subject,
        topic = NEW.topic,
        status = NEW.status,
        rejection_reason = NEW.rejection_reason,
        cancel_reason = NEW.cancel_reason
    WHERE request_id = NEW.id;
END $$

DELIMITER ;
