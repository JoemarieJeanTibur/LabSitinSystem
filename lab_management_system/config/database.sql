CREATE DATABASE IF NOT EXISTS lab_management_system;
USE lab_management_system;

-- 1. USERS TABLE (Handles Registration & Profiles)
CREATE TABLE users (
    id_number VARCHAR(50) PRIMARY KEY,       -- Student ID or Admin ID (Unique key)
    last_name VARCHAR(100) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100) DEFAULT NULL,
    course VARCHAR(100) DEFAULT NULL,         -- e.g., BSIT, BSCS
    course_level INT DEFAULT NULL,            -- Year level (e.g., 1, 2, 3, 4)
    email VARCHAR(150) UNIQUE NOT NULL,
    address TEXT DEFAULT NULL,
    password VARCHAR(255) NOT NULL,           -- Stores the encrypted password string
    role ENUM('student', 'admin') DEFAULT 'student', -- Differentiates dashboard access
    remaining_hours INT DEFAULT 30,           -- Default laboratory hours allocation
    total_points INT DEFAULT 0,               -- For the rewards/points leaderboard
    profile_picture VARCHAR(255) DEFAULT NULL,
    notifs_read_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. ANNOUNCEMENTS TABLE (Admin posts, Student views)
CREATE TABLE announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    created_by VARCHAR(50),
    recipient_id VARCHAR(50) DEFAULT NULL,    -- For student-specific notifications
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id_number) ON DELETE SET NULL,
    FOREIGN KEY (recipient_id) REFERENCES users(id_number) ON DELETE CASCADE
);

-- 3. RESERVATIONS TABLE (Student dashboard booking requests)
CREATE TABLE reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(50) NOT NULL,
    lab_name VARCHAR(50) NOT NULL,            -- e.g., "Lab 544"
    purpose VARCHAR(255) NOT NULL,
    reservation_date DATE NOT NULL,
    reservation_time TIME NOT NULL,
    status ENUM('pending', 'approved', 'cancelled', 'completed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id_number) ON DELETE CASCADE
);

-- 4. SIT-IN SESSIONS TABLE (Tracks real-time lab login/logout)
CREATE TABLE sit_in_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(50) NOT NULL,
    purpose VARCHAR(255) DEFAULT NULL,
    lab_name VARCHAR(50) NOT NULL,            
    station_number VARCHAR(10) NOT NULL,      -- PC number identifier
    time_in TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    time_out TIMESTAMP NULL DEFAULT NULL,
    status ENUM('active', 'completed') DEFAULT 'active',
    FOREIGN KEY (student_id) REFERENCES users(id_number) ON DELETE CASCADE
);

-- 5. FEEDBACK TABLE (Student history comments submission)
CREATE TABLE feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(50) NOT NULL,
    session_id INT NOT NULL,
    comments TEXT NOT NULL,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id_number) ON DELETE CASCADE,
    FOREIGN KEY (session_id) REFERENCES sit_in_sessions(id) ON DELETE CASCADE
);

-- 6. Lab Management table (Admin manages lab details)
CREATE TABLE IF NOT EXISTS lab_pcs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lab_name VARCHAR(20) NOT NULL,
    pc_number INT NOT NULL,
    status ENUM('available', 'unavailable') DEFAULT 'available',
    UNIQUE KEY unique_lab_pc (lab_name, pc_number)
);