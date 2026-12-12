-- ============================================================
-- Student Attendance Management System - database.sql
-- Import this file in phpMyAdmin (Import tab) or run it in MySQL.
-- ============================================================

CREATE DATABASE IF NOT EXISTS attendance_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE attendance_db;

-- Drop tables in reverse order of dependency so the script can be re-run
DROP TABLE IF EXISTS attendance_records;
DROP TABLE IF EXISTS attendance_sessions;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS users;

-- 1) USERS: login accounts (instructors and students)
CREATE TABLE users (
  user_id    INT AUTO_INCREMENT PRIMARY KEY,
  username   VARCHAR(50)  NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,              -- stores a password_hash() value
  full_name  VARCHAR(100) NOT NULL,
  role       ENUM('instructor','student') NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2) STUDENTS: student master list (user_id links to a login account, optional)
CREATE TABLE students (
  student_id VARCHAR(20) PRIMARY KEY,            -- e.g. '2026-0001'
  user_id    INT NULL,
  full_name  VARCHAR(100) NOT NULL,
  section    VARCHAR(30)  NOT NULL,
  status     ENUM('Active','Dropped','Inactive') NOT NULL DEFAULT 'Active',
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 3) ATTENDANCE_SESSIONS: one row per class meeting
CREATE TABLE attendance_sessions (
  session_id    INT AUTO_INCREMENT PRIMARY KEY,
  instructor_id INT NOT NULL,
  subject_name  VARCHAR(100) NOT NULL,
  session_date  DATE NOT NULL,
  start_time    TIME NOT NULL,
  end_time      TIME NOT NULL,
  status        ENUM('Open','Closed') NOT NULL DEFAULT 'Open',
  FOREIGN KEY (instructor_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- 4) ATTENDANCE_RECORDS: one row per student per session
CREATE TABLE attendance_records (
  record_id     INT AUTO_INCREMENT PRIMARY KEY,
  session_id    INT NOT NULL,
  student_id    VARCHAR(20) NOT NULL,
  status        ENUM('Present','Late','Absent','Excused') NOT NULL,
  check_in_time DATETIME NULL,                   -- NULL when Absent/Excused
  remarks       VARCHAR(255) NULL,
  FOREIGN KEY (session_id) REFERENCES attendance_sessions(session_id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
  -- A student can only have ONE record per session (prevents duplicate check-ins)
  UNIQUE KEY unique_checkin (session_id, student_id)
) ENGINE=InnoDB;

-- ============================================================
-- SAMPLE DATA
-- Instructor login: instructor / instructor123
-- Student logins:   student1 / student123   and   student2 / student123
-- ============================================================
INSERT INTO users (user_id, username, password, full_name, role) VALUES
(1, 'instructor', '$2y$10$eLwJXQImVunxAOgaVzSPVO29P2Bnd2pKaA1FGCAWJFgPsPrqNJoji', 'Prof. Migueljoie Polines', 'instructor'),
(2, 'student1',   '$2y$10$D/qcoELYxMEWzO8d94.RM..koZ5gKpKw80D.pwqb1cIWiNNJx98Li', 'Christopher Jr. Danga',      'student'),
(3, 'student2',   '$2y$10$D/qcoELYxMEWzO8d94.RM..koZ5gKpKw80D.pwqb1cIWiNNJx98Li', 'Ezekiel Becera',        'student');

INSERT INTO students (student_id, user_id, full_name, section, status) VALUES
('2026-0001', 2,    'Christopher Jr. Danga',   'BSIT 2-4', 'Active'),
('2026-0002', 3,    'Ezekiel Becera',     'BSIT 2-4', 'Active'),
('2026-0003', NULL,    'Zsanice Espineli',   'BSIT 2-4', 'Active'),
('2026-0004', NULL,    'Rhixie Mhae Belecina',     'BSIT 2-4', 'Active'),
('2026-0005', NULL,    'Marissa Poliquit',   'BSIT 2-4', 'Active'),
('2026-0006', NULL,    'Mhets Dela Pena',     'BSIT 2-4', 'Active'),
('2026-0007', NULL,    'Princess Mccakeren',   'BSIT 2-4', 'Active'),
('2026-0008', NULL,    'Ella Saliente',     'BSIT 2-4', 'Active');

-- Session 1 is today and Open (so the dashboard and check-in work right away)
INSERT INTO attendance_sessions (session_id, instructor_id, subject_name, session_date, start_time, end_time, status) VALUES
(1, 1, 'Information Management',        CURDATE(),                          '08:00:00', '10:00:00', 'Open'),
(2, 1, 'Web Systems and Technologies',  DATE_SUB(CURDATE(), INTERVAL 1 DAY), '13:00:00', '15:00:00', 'Closed'),
(3, 1, 'Information Management',        DATE_SUB(CURDATE(), INTERVAL 2 DAY), '08:00:00', '10:00:00', 'Closed');

INSERT INTO attendance_records (session_id, student_id, status, check_in_time, remarks) VALUES
(1, '2026-0001', 'Present', TIMESTAMP(CURDATE(), '08:02:00'), NULL),
(1, '2026-0002', 'Present', TIMESTAMP(CURDATE(), '08:05:00'), NULL),
(1, '2026-0003', 'Late',    TIMESTAMP(CURDATE(), '08:25:00'), 'Traffic'),
(1, '2026-0004', 'Absent',  NULL,                             'No notice'),
(2, '2026-0001', 'Present', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '13:04:00'), NULL),
(2, '2026-0002', 'Late',    TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '13:22:00'), NULL),
(2, '2026-0003', 'Excused', NULL,                             'Medical certificate submitted'),
(2, '2026-0005', 'Absent',  NULL,                             NULL),
(3, '2026-0001', 'Present', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '07:58:00'), NULL),
(3, '2026-0006', 'Present', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '08:01:00'), NULL),
(3, '2026-0007', 'Late',    TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '08:30:00'), 'Overslept');
