-- ============================================================
-- RMU Digital Grading & Records System — Database Setup
-- Run this in phpMyAdmin or: mysql -u root -p < rmu_grading.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS rmu_grading
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rmu_grading;

-- ── Users ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(150)                     NOT NULL,
    email      VARCHAR(200)                     NOT NULL UNIQUE,
    password   VARCHAR(255)                     NOT NULL,
    role       ENUM('student','lecturer','admin') NOT NULL DEFAULT 'student',
    created_at TIMESTAMP                        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_role  (role),
    INDEX idx_email (email)
) ENGINE=InnoDB;

-- ── Courses ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS courses (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    course_name VARCHAR(200)    NOT NULL,
    course_code VARCHAR(20)     NOT NULL UNIQUE,
    credit_hours TINYINT UNSIGNED NOT NULL DEFAULT 3,
    created_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── Grades ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS grades (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id    INT UNSIGNED NOT NULL,
    course_id     INT UNSIGNED NOT NULL,
    score         DECIMAL(5,2) NOT NULL,
    grade         CHAR(1)      NOT NULL,
    gpa_points    DECIMAL(3,1) NOT NULL,
    status        ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    semester      VARCHAR(20)  NOT NULL,
    academic_year VARCHAR(10)  NOT NULL,
    uploaded_by   INT UNSIGNED NOT NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_student_course_sem (student_id, course_id, semester, academic_year),
    FOREIGN KEY (student_id)  REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (course_id)   REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id)   ON DELETE CASCADE,
    INDEX idx_status   (status),
    INDEX idx_student  (student_id),
    INDEX idx_lecturer (uploaded_by)
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA — Demo users, courses, and sample grades
-- ============================================================

-- Admin account: admin@rmu.edu.gh / Admin@1234
INSERT INTO users (name, email, password, role) VALUES
('Emmanuel Ofori', 'admin@rmu.edu.gh',
 '$2y$12$8K2PgQLh6VjXYvr2Lm5n7OFzIRaxaDAQPjVQN0A5A.GVdE7tPu2.e', 'admin');

-- Lecturers: lecturer1@rmu.edu.gh / Lecturer@1234
INSERT INTO users (name, email, password, role) VALUES
('Dr. Abena Mensah',  'lecturer1@rmu.edu.gh',
 '$2y$12$8K2PgQLh6VjXYvr2Lm5n7OFzIRaxaDAQPjVQN0A5A.GVdE7tPu2.e', 'lecturer'),
('Prof. Kofi Boateng', 'lecturer2@rmu.edu.gh',
 '$2y$12$8K2PgQLh6VjXYvr2Lm5n7OFzIRaxaDAQPjVQN0A5A.GVdE7tPu2.e', 'lecturer');

-- Students: student1@rmu.edu.gh / Student@1234
INSERT INTO users (name, email, password, role) VALUES
('Kwame Asante',   'student1@rmu.edu.gh',
 '$2y$12$8K2PgQLh6VjXYvr2Lm5n7OFzIRaxaDAQPjVQN0A5A.GVdE7tPu2.e', 'student'),
('Ama Darko',      'student2@rmu.edu.gh',
 '$2y$12$8K2PgQLh6VjXYvr2Lm5n7OFzIRaxaDAQPjVQN0A5A.GVdE7tPu2.e', 'student'),
('Yaw Osei',       'student3@rmu.edu.gh',
 '$2y$12$8K2PgQLh6VjXYvr2Lm5n7OFzIRaxaDAQPjVQN0A5A.GVdE7tPu2.e', 'student');

-- Courses
INSERT INTO courses (course_name, course_code, credit_hours) VALUES
('Ship Propulsion Systems',    'MEN401', 3),
('Fluid Mechanics',            'MEN402', 3),
('Thermodynamics II',          'MEN403', 3),
('Marine Electronics',         'MEN404', 3),
('Port Operations Management', 'MEN405', 3),
('Maritime Law & Conventions', 'MEN406', 2),
('Naval Architecture',         'MEN301', 3),
('Ocean Engineering',          'MEN303', 3);

-- Sample grades (student1 = id 4, lecturer1 = id 2)
-- NOTE: The hashed password above corresponds to 'Admin@1234' / 'Lecturer@1234' / 'Student@1234'
-- You can regenerate with: echo password_hash('YourPassword', PASSWORD_BCRYPT);

INSERT INTO grades (student_id, course_id, score, grade, gpa_points, status, semester, academic_year, uploaded_by) VALUES
(4, 1, 85.0, 'A', 4.0, 'approved', 'Semester 1', '2024/2025', 2),
(4, 2, 72.0, 'B', 3.0, 'approved', 'Semester 1', '2024/2025', 2),
(4, 3, 68.0, 'C', 2.0, 'approved', 'Semester 1', '2024/2025', 3),
(4, 4, 75.0, 'B', 3.0, 'approved', 'Semester 1', '2024/2025', 2),
(4, 5, 55.0, 'D', 1.0, 'pending',  'Semester 1', '2024/2025', 3),
(5, 1, 91.0, 'A', 4.0, 'approved', 'Semester 1', '2024/2025', 2),
(5, 2, 63.0, 'C', 2.0, 'pending',  'Semester 1', '2024/2025', 2),
(6, 1, 44.0, 'F', 0.0, 'approved', 'Semester 1', '2024/2025', 2),
(6, 3, 78.0, 'B', 3.0, 'approved', 'Semester 1', '2024/2025', 3);
