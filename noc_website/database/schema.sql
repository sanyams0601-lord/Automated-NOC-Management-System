-- NOC Website Database Schema
CREATE DATABASE IF NOT EXISTS noc_website;
USE noc_website;

-- Users table for teachers and HOD
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    user_type ENUM('teacher', 'hod') NOT NULL,
    department ENUM('DA', 'SMAD') NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Students table
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(20) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    department ENUM('DA', 'SMAD') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Assignments table
CREATE TABLE assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    due_date DATE NOT NULL,
    department ENUM('DA', 'SMAD') NOT NULL,
    teacher_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES users(id)
);

-- Assignment submissions tracking
CREATE TABLE assignment_submissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    assignment_id INT NOT NULL,
    student_id INT NOT NULL,
    submission_status ENUM('yes', 'late', 'no') NOT NULL,
    marked_by INT NOT NULL,
    marked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    FOREIGN KEY (assignment_id) REFERENCES assignments(id),
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (marked_by) REFERENCES users(id),
    UNIQUE KEY unique_assignment_student (assignment_id, student_id)
);

-- Insert sample data
INSERT INTO users (username, password, full_name, user_type, department) VALUES
('teacher_da1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Smith', 'teacher', 'DA'),
('teacher_da2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane Doe', 'teacher', 'DA'),
('teacher_smad1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mike Johnson', 'teacher', 'SMAD'),
('teacher_smad2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sarah Wilson', 'teacher', 'SMAD'),
('hod_mam', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dr. HOD Mam', 'hod', NULL);

INSERT INTO students (student_id, full_name, department) VALUES
('DA001', 'Alice Brown', 'DA'),
('DA002', 'Bob Davis', 'DA'),
('DA003', 'Carol Green', 'DA'),
('SMAD001', 'David Lee', 'SMAD'),
('SMAD002', 'Emma White', 'SMAD'),
('SMAD003', 'Frank Miller', 'SMAD');

INSERT INTO assignments (title, description, due_date, department, teacher_id) VALUES
('Web Development Project', 'Create a responsive website using HTML, CSS, and JavaScript', '2024-01-15', 'DA', 1),
('Database Design Assignment', 'Design a normalized database schema for an e-commerce system', '2024-01-20', 'DA', 2),
('Mobile App Development', 'Develop a mobile application using React Native', '2024-01-18', 'SMAD', 3),
('UI/UX Design Project', 'Create wireframes and prototypes for a mobile app', '2024-01-22', 'SMAD', 4);

