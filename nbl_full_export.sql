-- =====================================================================
-- NBL IT Asset Management System — Full Database Export
-- For import into hosted MySQL (e.g. InfinityFree / cPanel phpMyAdmin)
-- =====================================================================
-- HOW TO USE:
-- 1. In your hosting control panel, create a new MySQL database
--    (note the exact database name, username, and password given to you —
--    hosts like InfinityFree usually prefix it, e.g. epiz_12345_nbl)
-- 2. Open phpMyAdmin for that database
-- 3. Click "Import", choose this file, click "Go"
-- 4. Update your config/db.php with the NEW host, database name,
--    username, and password provided by your host (these are almost
--    never "localhost" / "root" / blank password once hosted)
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- =====================================================================
-- TABLE: departments
-- =====================================================================
DROP TABLE IF EXISTS `departments`;
CREATE TABLE `departments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE
);

INSERT INTO `departments` (`name`) VALUES
('IT Solutions'),
('Procurement'),
('Packaging'),
('Brewing'),
('Finance'),
('Human Resources');

-- =====================================================================
-- TABLE: categories
-- =====================================================================
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE
);

INSERT INTO `categories` (`name`) VALUES
('Laptop'),
('Desktop PC'),
('Monitor'),
('Printer'),
('Network Device'),
('Peripheral');

-- =====================================================================
-- TABLE: staff
-- (people assets can be assigned to)
-- =====================================================================
DROP TABLE IF EXISTS `staff`;
CREATE TABLE `staff` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(150) NOT NULL,
  `department_id` INT,
  `email` VARCHAR(150),
  `phone` VARCHAR(20),
  FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`)
);

INSERT INTO `staff` (`full_name`, `department_id`, `email`, `phone`)
SELECT 'Ben', id, '', '' FROM `departments` WHERE `name` = 'IT Solutions'
UNION ALL
SELECT 'Jonah', id, '', '' FROM `departments` WHERE `name` = 'IT Solutions'
UNION ALL
SELECT 'Thomas', id, '', '' FROM `departments` WHERE `name` = 'IT Solutions'
UNION ALL
SELECT 'Khan', id, '', '' FROM `departments` WHERE `name` = 'IT Solutions'
UNION ALL
SELECT 'Peter', id, '', '' FROM `departments` WHERE `name` = 'IT Solutions';

-- =====================================================================
-- TABLE: technicians
-- (people who register themselves to log repairs)
-- =====================================================================
DROP TABLE IF EXISTS `technicians`;
CREATE TABLE `technicians` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(20),
  `email` VARCHAR(150),
  `specialty` VARCHAR(150),
  `work_experience` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================================
-- TABLE: users
-- (login accounts — Admin, IT Staff, Technician, Intern)
-- =====================================================================
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('Admin', 'IT Staff', 'Technician', 'Intern') NOT NULL,
  `staff_id` INT NULL,
  `technician_id` INT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`staff_id`) REFERENCES `staff`(`id`),
  FOREIGN KEY (`technician_id`) REFERENCES `technicians`(`id`)
);

-- Default working admin account after import:
--   username: admin
--   password: Admin@2026
--   (change this password after your first login on the live site)
INSERT INTO `users` (`username`, `password_hash`, `role`) VALUES
('admin', '$2b$10$pb5ZQJY.bBCFKXLw7RmX5O/cx51.vCCrizWJVquCJtqTbmx8tX8dW', 'Admin');

-- Link Ben and Jonah (Admin) + Thomas, Khan, Peter (IT Staff) to their staff records
-- NOTE: these accounts have NO password set yet in this export (we never stored
-- your original passwords anywhere — bcrypt hashes cannot be reversed).
-- After import, use your own register/reset flow, or run a fresh
-- password_hash() + UPDATE for each, same way we did earlier.
INSERT INTO `users` (`username`, `password_hash`, `role`, `staff_id`)
SELECT 'ben', '$2b$10$pb5ZQJY.bBCFKXLw7RmX5O/cx51.vCCrizWJVquCJtqTbmx8tX8dW', 'Admin', id FROM `staff` WHERE `full_name` = 'Ben'
UNION ALL
SELECT 'jonah', '$2b$10$pb5ZQJY.bBCFKXLw7RmX5O/cx51.vCCrizWJVquCJtqTbmx8tX8dW', 'Admin', id FROM `staff` WHERE `full_name` = 'Jonah'
UNION ALL
SELECT 'thomas', '$2b$10$pb5ZQJY.bBCFKXLw7RmX5O/cx51.vCCrizWJVquCJtqTbmx8tX8dW', 'IT Staff', id FROM `staff` WHERE `full_name` = 'Thomas'
UNION ALL
SELECT 'khan', '$2b$10$pb5ZQJY.bBCFKXLw7RmX5O/cx51.vCCrizWJVquCJtqTbmx8tX8dW', 'IT Staff', id FROM `staff` WHERE `full_name` = 'Khan'
UNION ALL
SELECT 'peter', '$2b$10$pb5ZQJY.bBCFKXLw7RmX5O/cx51.vCCrizWJVquCJtqTbmx8tX8dW', 'IT Staff', id FROM `staff` WHERE `full_name` = 'Peter';
-- ⚠️ All 6 accounts above share the SAME temporary password for now: Admin@2026
-- Log in and change each one, or regenerate unique hashes before your real demo.

-- =====================================================================
-- TABLE: assets
-- =====================================================================
DROP TABLE IF EXISTS `assets`;
CREATE TABLE `assets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `tag_number` VARCHAR(50) NOT NULL UNIQUE,
  `name` VARCHAR(150) NOT NULL,
  `category_id` INT,
  `serial_number` VARCHAR(100),
  `purchase_date` DATE,
  `warranty_expiry` DATE,
  `status` ENUM('Active', 'Under Repair', 'Retired', 'In Storage') DEFAULT 'Active',
  `notes` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`)
);

-- =====================================================================
-- TABLE: asset_assignments
-- =====================================================================
DROP TABLE IF EXISTS `asset_assignments`;
CREATE TABLE `asset_assignments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `asset_id` INT NOT NULL,
  `assigned_to_type` ENUM('staff', 'department') NOT NULL,
  `staff_id` INT NULL,
  `department_id` INT NULL,
  `assigned_date` DATE NOT NULL,
  `returned_date` DATE NULL,
  `assigned_by` INT,
  FOREIGN KEY (`asset_id`) REFERENCES `assets`(`id`),
  FOREIGN KEY (`staff_id`) REFERENCES `staff`(`id`),
  FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`),
  FOREIGN KEY (`assigned_by`) REFERENCES `users`(`id`)
);

-- =====================================================================
-- TABLE: asset_maintenance
-- =====================================================================
DROP TABLE IF EXISTS `asset_maintenance`;
CREATE TABLE `asset_maintenance` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `asset_id` INT NOT NULL,
  `date_reported` DATE NOT NULL,
  `date_resolved` DATE NULL,
  `technician` VARCHAR(150),
  `description` TEXT,
  `cost` DECIMAL(10,2) NULL,
  `logged_by` INT,
  FOREIGN KEY (`asset_id`) REFERENCES `assets`(`id`),
  FOREIGN KEY (`logged_by`) REFERENCES `users`(`id`)
);

-- =====================================================================
-- TABLE: audit_logs
-- (matches your actual structure from audit/index.php)
-- =====================================================================
DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
  `id` BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NULL,
  `action` VARCHAR(80) NOT NULL,
  `entity_type` VARCHAR(80) NOT NULL,
  `entity_id` INT NULL,
  `description` VARCHAR(500) NOT NULL,
  `old_values` LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL,
  `new_values` LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_user_id` (`user_id`),
  KEY `idx_entity_type` (`entity_type`),
  KEY `idx_entity_id` (`entity_id`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- END OF EXPORT
-- =====================================================================
