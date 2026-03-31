-- ============================================
-- BusTrack - Database Setup
-- File: backend/config/database.sql
-- Run this once to set up the database
-- ============================================

CREATE DATABASE IF NOT EXISTS bustrack_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE bustrack_db;

-- ============================================
-- TABLE: students
-- Stores student information and parent contact
-- ============================================
CREATE TABLE IF NOT EXISTS students (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    student_id    VARCHAR(20)  NOT NULL UNIQUE,   -- Student register number, e.g. 23UCA137
    name          VARCHAR(100) NOT NULL,
    class         VARCHAR(20)  DEFAULT NULL,
    route         VARCHAR(30)  DEFAULT NULL,
    parent_phone  VARCHAR(15)  NOT NULL,
    password      VARCHAR(255) NOT NULL,
    fingerprint_id VARCHAR(100) DEFAULT NULL,
    active        TINYINT(1)   DEFAULT 1,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- TABLE: attendance
-- Stores daily attendance records
-- ============================================
CREATE TABLE IF NOT EXISTS attendance (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    student_id    VARCHAR(20)  NOT NULL,
    date          DATE         NOT NULL,
    morning       TINYINT(1)   DEFAULT 0,
    morning_time  TIME         DEFAULT NULL,
    evening       TINYINT(1)   DEFAULT 0,
    evening_time  TIME         DEFAULT NULL,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_student_date (student_id, date),
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- TABLE: sms_log
-- Tracks all SMS notifications sent
-- ============================================
CREATE TABLE IF NOT EXISTS sms_log (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    student_id    VARCHAR(20)  NOT NULL,
    phone         VARCHAR(15)  NOT NULL,
    message       TEXT         NOT NULL,
    type          ENUM('morning_board','evening_board','morning_absent','evening_absent','full_absent') NOT NULL,
    status        ENUM('sent','failed','pending') DEFAULT 'pending',
    api_response  TEXT         DEFAULT NULL,
    sent_at       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- TABLE: admin_users
-- Admin login accounts
-- ============================================
CREATE TABLE IF NOT EXISTS admin_users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    name        VARCHAR(100) DEFAULT NULL,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- TABLE: bus_routes
-- Bus route information
-- ============================================
CREATE TABLE IF NOT EXISTS bus_routes (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    route_name   VARCHAR(30)  NOT NULL UNIQUE,
    area         VARCHAR(100) NOT NULL,
    bus_number   VARCHAR(20)  NOT NULL,
    driver_name  VARCHAR(100) NOT NULL,
    driver_phone VARCHAR(15)  NOT NULL,
    morning_time TIME         NOT NULL,
    evening_time TIME         NOT NULL,
    start_point  VARCHAR(100) DEFAULT NULL,
    end_point    VARCHAR(100) DEFAULT NULL,
    total_seats  INT          NOT NULL DEFAULT 40,
    stops        TEXT         DEFAULT NULL,
    active       TINYINT(1)   DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- SEED DATA - Demo Students
-- ============================================
INSERT IGNORE INTO students (student_id, name, class, route, parent_phone, password) VALUES
('23UCA137', 'Arjun Mehta',  '10-A', 'Tirupur',   '+919876543210', SHA2('student123', 256)),
('23UCS118', 'Priya Sharma', '9-B',  'Padiyur',   '+918765432109', SHA2('student123', 256)),
('23UCA142', 'Ravi Kumar',   '8-C',  'Tirupur',   '+917654321098', SHA2('student123', 256)),
('23UCS121', 'Anjali Patel', '11-A', 'Avinashi',  '+916543210987', SHA2('student123', 256)),
('23UCA155', 'Suresh Verma', '7-B',  'Palladam',  '+915432109876', SHA2('student123', 256)),
('23UCS109', 'Meena Gupta',  '10-B', 'Kangeyam',  '+914321098765', SHA2('student123', 256));

-- SEED DATA - Admin User
INSERT IGNORE INTO admin_users (username, password, name) VALUES
('admin', SHA2('admin123', 256), 'System Administrator');

-- SEED DATA - Bus Routes
INSERT IGNORE INTO bus_routes (route_name, area, bus_number, driver_name, driver_phone, morning_time, evening_time, start_point, end_point, total_seats, stops) VALUES
('Tirupur',    'Tirupur New Bus Stand Corridor', 'TN 28 BZ 9988', 'Ramesh Kumar', '+919876500001', '07:15:00', '16:30:00', 'Tirupur New Bus Stand', 'Campus Main Gate', 40, '["Tirupur New Bus Stand","PN Road","Pushpa Theatre","Kumar Nagar","Campus Main Gate"]'),
('Padiyur',    'Padiyur Textile Belt',           'TN 28 CA 4521', 'Suresh Yadav',  '+919876500002', '06:55:00', '16:45:00', 'Padiyur Junction', 'Campus Main Gate', 38, '["Padiyur Junction","Veerapandi Pirivu","Mangalam Road","Railway Feeder Road","Campus Main Gate"]'),
('Avinashi',   'Avinashi Highway Stretch',       'TN 39 AK 7712', 'Mahesh Singh',  '+919876500003', '07:30:00', '16:15:00', 'Avinashi Bus Stand', 'Campus Main Gate', 42, '["Avinashi Bus Stand","Palangarai","Perumanallur","Ring Road","Campus Main Gate"]'),
('Palladam',   'Palladam Town Route',            'TN 37 CQ 1034', 'Dinesh Patel',  '+919876500004', '07:00:00', '17:00:00', 'Palladam Depot', 'Campus Main Gate', 36, '["Palladam Depot","Kethanur","Semmipalayam","Market Road","Campus Main Gate"]'),
('Kangeyam',   'Kangeyam Extension',             'TN 33 DF 8861', 'Vijay Sharma',  '+919876500005', '06:45:00', '16:30:00', 'Kangeyam Bus Stand', 'Campus Main Gate', 40, '["Kangeyam Bus Stand","Chennimalai Road","Collector Office Stop","Library Road","Campus Main Gate"]'),
('Dharapuram', 'Dharapuram Outer Ring',          'TN 47 L 2209',  'Arun Verma',    '+919876500006', '07:45:00', '16:00:00', 'Dharapuram Roundana', 'Campus Main Gate', 40, '["Dharapuram Roundana","Bypass Road","Green Park Stop","Flyover Junction","Campus Main Gate"]');

-- ============================================
-- USEFUL QUERIES (for reference)
-- ============================================

-- Get all absent students today:
-- SELECT s.name, s.parent_phone, s.route
-- FROM students s
-- LEFT JOIN attendance a ON s.student_id = a.student_id AND a.date = CURDATE()
-- WHERE a.id IS NULL OR (a.morning = 0 AND a.evening = 0);

-- Get morning-only absentees (boarded morning but not evening):
-- SELECT s.name, s.parent_phone, a.morning_time
-- FROM attendance a
-- JOIN students s ON a.student_id = s.student_id
-- WHERE a.date = CURDATE() AND a.morning = 1 AND a.evening = 0;

-- Monthly attendance summary per student:
-- SELECT student_id,
--   COUNT(*) as total_days,
--   SUM(morning) as morning_present,
--   SUM(evening) as evening_present
-- FROM attendance
-- WHERE MONTH(date) = MONTH(CURDATE()) AND YEAR(date) = YEAR(CURDATE())
-- GROUP BY student_id;
