CREATE DATABASE mini_udemy;

USE mini_udemy;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'instructor', 'student') DEFAULT 'student',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Courses table
CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    category VARCHAR(100),
    instructor_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (instructor_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Lessons table
CREATE TABLE lessons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    video_url VARCHAR(500) NOT NULL,
    duration INT NOT NULL,
    sort_order INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- Enrollments table
CREATE TABLE enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    student_id INT NOT NULL,
    progress FLOAT DEFAULT 0,
    completed_lessons TEXT DEFAULT '',
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_enrollment (course_id, student_id)
);

-- Insert sample data
INSERT INTO users (name, email, password, role) VALUES
('Admin User', 'admin@learnhub.com', '$2y$10$r3BpV5B5oJkZ1q1WQ8qZzOQ1q1WQ8qZzOQ1q1WQ8qZzOQ1q1WQ8qZzO', 'admin'),
('John Instructor', 'instructor@learnhub.com', '$2y$10$r3BpV5B5oJkZ1q1WQ8qZzOQ1q1WQ8qZzOQ1q1WQ8qZzOQ1q1WQ8qZzO', 'instructor'),
('Sarah Student', 'student@learnhub.com', '$2y$10$r3BpV5B5oJkZ1q1WQ8qZzOQ1q1WQ8qZzOQ1q1WQ8qZzOQ1q1WQ8qZzO', 'student');

INSERT INTO courses (title, description, category, instructor_id) VALUES
('Web Development Bootcamp', 'Learn HTML, CSS, JavaScript, React, Node.js and more!', 'Development', 2),
('Data Science Fundamentals', 'Master Python, Pandas, NumPy, and data visualization.', 'Data Science', 2),
('UI/UX Design Principles', 'Create beautiful and functional user interfaces.', 'Design', 2);

INSERT INTO lessons (course_id, title, video_url, duration, sort_order) VALUES
(1, 'Introduction to HTML', 'video1.mp4', 900, 1),
(1, 'CSS Styling', 'video2.mp4', 1200, 2),
(1, 'JavaScript Basics', 'video3.mp4', 1500, 3),
(2, 'Python for Data Science', 'video4.mp4', 1800, 1),
(2, 'Pandas Library', 'video5.mp4', 2100, 2),
(3, 'Design Principles', 'video6.mp4', 1500, 1);

INSERT INTO enrollments (course_id, student_id, progress, completed_lessons) VALUES
(1, 3, 50, '1,2');