-- Create database if it doesn't exist
CREATE DATABASE IF NOT EXISTS ietiregistrytest;
USE ietiregistrytest;

-- Create ietistudents table with your specified structure
CREATE TABLE IF NOT EXISTS ietistudents (
    studentname VARCHAR(100) NOT NULL PRIMARY KEY,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    registry_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert sample data (optional)
INSERT INTO ietistudents (studentname, email, password) VALUES 
('John Doe', 'john.doe@ieti.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Jane Smith', 'jane.smith@ieti.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Note: The sample passwords are 'password' (hashed)
-- registry_date will be automatically set to current timestamp when records are inserted
