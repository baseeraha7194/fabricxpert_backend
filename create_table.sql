-- Create database textile if not exists
CREATE DATABASE IF NOT EXISTS textile;

USE textile;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Fabric scans table
CREATE TABLE IF NOT EXISTS fabric_scans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    result ENUM('PASS', 'DEFECT') NOT NULL,
    quality ENUM('Excellent', 'Good', 'Fair', 'Poor') NOT NULL,
    scan_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Defect types table
CREATE TABLE IF NOT EXISTS defect_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    scan_id INT NOT NULL,
    defect_name VARCHAR(50) NOT NULL,
    FOREIGN KEY (scan_id) REFERENCES fabric_scans(id) ON DELETE CASCADE
);

-- Insert sample data for testing
INSERT INTO users (username, email, password) VALUES ('testuser', 'test@example.com', '$2y$10$k/NCUhd2Li4bdEdnrqb9nuqh38AZgUQ3uXD3fjEIdgtcg9IHYoLjO');

-- Assume user_id = 1
INSERT INTO fabric_scans (user_id, result, quality) VALUES
(1, 'DEFECT', 'Poor'),
(1, 'PASS', 'Excellent'),
(1, 'DEFECT', 'Fair'),
(1, 'PASS', 'Good');

-- Insert defect types for defect scans
INSERT INTO defect_types (scan_id, defect_name) VALUES
(1, 'Hole'),
(1, 'Tear'),
(3, 'Stain'),
(3, 'Discoloration');
