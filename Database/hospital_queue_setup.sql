-- 1. Clear database to fix any XAMPP corruption
DROP DATABASE IF EXISTS `skyline_queue`;
CREATE DATABASE `skyline_queue`;
USE `skyline_queue`;

-- 2. Create Clinics Table
CREATE TABLE `clinics` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `clinic_number` VARCHAR(50) NOT NULL,
  `ip_address` VARCHAR(50) NULL,
  `is_archived` TINYINT(1) DEFAULT 0
) ENGINE=MyISAM;

-- 3. Create Doctors Table
CREATE TABLE `doctors` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `current_clinic_id` INT NULL,
  `is_archived` TINYINT(1) DEFAULT 0
) ENGINE=MyISAM;

-- 4. Create Users Table
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` VARCHAR(20) NOT NULL,
  `relation_id` INT NULL, 
  `is_archived` TINYINT(1) DEFAULT 0
) ENGINE=MyISAM;

-- 5. Create Clinic Status Table
CREATE TABLE `clinic_status` (
  `clinic_id` INT PRIMARY KEY,
  `status` VARCHAR(20) DEFAULT 'vacant', 
  `current_queue_id` INT NULL,
  `last_called` INT NULL
) ENGINE=MyISAM;

-- 6. Create Queues Table (Includes your custom ENUM statuses!)
CREATE TABLE `queues` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `queue_number` INT NOT NULL,
  `patient_name` VARCHAR(100) NOT NULL,
  `doctor_id` INT NULL,
  `clinic_id` INT NULL,
  `status` ENUM('waiting', 'serving', 'done', 'skipped', 'cancelled', 'noshow', 'clinic_noshow') NOT NULL DEFAULT 'waiting', 
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM;

-- 7. Create Reception Calls Table
CREATE TABLE `reception_calls` (
  `id` INT PRIMARY KEY DEFAULT 1,
  `queue_number` INT NULL,
  `patient_type` VARCHAR(50) NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=MyISAM;

-- ==========================================
-- DEFAULT DATA INSERTS
-- ==========================================

-- Insert the default reception call row (required for the frontend to work)
INSERT IGNORE INTO `reception_calls` (`id`, `queue_number`, `patient_type`) VALUES (1, NULL, NULL);

-- Insert a Default Admin Account
-- Password is 'admin123'
INSERT IGNORE INTO `users` (`username`, `password`, `role`) VALUES ('admin', '$2y$12$.Knx4w.JMnU01aMdrxoyCOy.NQG5NWynCTGAm3gLmYH413Mc/mzeu', 'admin');
