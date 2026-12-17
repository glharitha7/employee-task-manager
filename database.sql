
-- Employee Task Manager
-- Complete database setup

CREATE DATABASE IF NOT EXISTS employee_task_manager
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE employee_task_manager;

-- Users table
CREATE TABLE users (
    id CHAR(36) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'employee') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tasks table
CREATE TABLE tasks (
    id CHAR(36) PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    assigned_to CHAR(36) NOT NULL,
    priority ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium',
    status ENUM('pending', 'in_progress', 'completed') NOT NULL DEFAULT 'pending',
    due_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_tasks_users
        FOREIGN KEY (assigned_to)
        REFERENCES users(id)
        ON DELETE RESTRICT
);

-- Generate UUIDs for users
SET @admin_id = UUID();
SET @employee1_id = UUID();
SET @employee2_id = UUID();

-- Insert sample users
INSERT INTO users
(id, name, email, password_hash, role)
VALUES
(
    @admin_id,
    'Admin',
    'admin@gmail.com',
    '$2y$10$WXZ69T3h1G/RAvOlEO36P.ASxRKDlFh5Cz.AD1qKBmpRjr7VJQhru',
    'admin'
),
(
    @employee1_id,
    'Ram',
    'ram@gmail.com',
    '$2y$10$ZexPN9ls1g/zkpBRAmHYROzHUddEy6bhPmvDO54vtlc34lqj/B8M.',
    'employee'
),
(
    @employee2_id,
    'Chandana',
    'chandana@gmail.com',
    '$2y$10$ZexPN9ls1g/zkpBRAmHYROzHUddEy6bhPmvDO54vtlc34lqj/B8M.',
    'employee'
);

-- Insert five sample tasks
INSERT INTO tasks
(id, title, description, assigned_to, priority, status, due_date)
VALUES
(
    UUID(),
    'Complete Login Page',
    'Develop the login interface.',
    @employee1_id,
    'high',
    'pending',
    '2027-01-10'
),
(
    UUID(),
    'Create Dashboard',
    'Develop the employee dashboard.',
    @employee1_id,
    'medium',
    'in_progress',
    '2027-01-12'
),
(
    UUID(),
    'Design Task Table',
    'Create a responsive task listing.',
    @employee2_id,
    'low',
    'pending',
    '2027-01-15'
),
(
    UUID(),
    'Implement API',
    'Develop the task API endpoint.',
    @employee2_id,
    'high',
    'in_progress',
    '2027-01-18'
),
(
    UUID(),
    'Test Application',
    'Test application functionality.',
    @employee1_id,
    'medium',
    'completed',
    '2027-01-20'
);
