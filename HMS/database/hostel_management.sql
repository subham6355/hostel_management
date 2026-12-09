-- Hostel Management System Database Schema
-- Compatible with MySQL 5.7+ and MariaDB 10+
-- Database: hostel_management

CREATE DATABASE IF NOT EXISTS `hostel_management` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `hostel_management`;

-- 1. Table: admins
CREATE TABLE IF NOT EXISTS `admins` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(20) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Table: students
CREATE TABLE IF NOT EXISTS `students` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id_no` VARCHAR(30) NOT NULL UNIQUE,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `gender` ENUM('Male', 'Female', 'Other') NOT NULL,
    `dob` DATE DEFAULT NULL,
    `address` TEXT DEFAULT NULL,
    `guardian_name` VARCHAR(100) DEFAULT NULL,
    `emergency_contact` VARCHAR(20) DEFAULT NULL,
    `status` ENUM('Active', 'Inactive', 'Graduated') DEFAULT 'Active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Table: rooms
CREATE TABLE IF NOT EXISTS `rooms` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `room_number` VARCHAR(20) NOT NULL UNIQUE,
    `room_type` VARCHAR(50) NOT NULL,
    `capacity` INT NOT NULL DEFAULT 1,
    `current_occupancy` INT NOT NULL DEFAULT 0,
    `fee_per_month` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `floor` VARCHAR(30) DEFAULT 'Ground Floor',
    `status` ENUM('Available', 'Full', 'Under Maintenance') DEFAULT 'Available',
    `description` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Table: allocations
CREATE TABLE IF NOT EXISTS `allocations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL,
    `room_id` INT NOT NULL,
    `bed_number` VARCHAR(20) DEFAULT NULL,
    `allocation_date` DATE NOT NULL,
    `vacating_date` DATE DEFAULT NULL,
    `status` ENUM('Active', 'Vacated') DEFAULT 'Active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_allocations_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_allocations_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Table: fees
CREATE TABLE IF NOT EXISTS `fees` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL,
    `room_id` INT DEFAULT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `payment_date` DATE NOT NULL,
    `payment_method` ENUM('Cash', 'Bank Transfer', 'UPI / Online', 'Cheque') DEFAULT 'Cash',
    `receipt_no` VARCHAR(50) NOT NULL UNIQUE,
    `status` ENUM('Paid', 'Pending', 'Partial') DEFAULT 'Paid',
    `remarks` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_fees_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_fees_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Table: complaints
CREATE TABLE IF NOT EXISTS `complaints` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL,
    `room_id` INT DEFAULT NULL,
    `title` VARCHAR(150) NOT NULL,
    `category` VARCHAR(50) DEFAULT 'Maintenance',
    `description` TEXT NOT NULL,
    `complaint_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `status` ENUM('Pending', 'In Progress', 'Resolved', 'Rejected') DEFAULT 'Pending',
    `resolution_notes` TEXT DEFAULT NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_complaints_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_complaints_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Table: leave_requests
CREATE TABLE IF NOT EXISTS `leave_requests` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL,
    `leave_type` VARCHAR(50) DEFAULT 'Home Visit',
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `reason` TEXT NOT NULL,
    `status` ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
    `applied_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `admin_remarks` TEXT DEFAULT NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_leave_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- SAMPLE SEED DATA
-- Default Admin Password: admin123
-- Default Student Password: student123
-- =========================================================

-- Admin record
INSERT INTO `admins` (`id`, `username`, `password`, `full_name`, `email`, `phone`) VALUES
(1, 'admin', '$2y$10$v6.v0Y/AZSVb5WwS72lTOeE87xn.2vLIaHDBtoTa3c6butLnevuKi', 'Chief Hostel Warden', 'admin@hostel.com', '+91 9876543210')
ON DUPLICATE KEY UPDATE `username`=`username`;

-- Student records
INSERT INTO `students` (`id`, `student_id_no`, `full_name`, `email`, `password`, `phone`, `gender`, `dob`, `address`, `guardian_name`, `emergency_contact`, `status`) VALUES
(1, 'STU-2024-001', 'Rahul Sharma', 'rahul@hostel.com', '$2y$10$JlYyEmWXTn81O.eXZmP2m.TOJtVLoXA/NRezxdmB2yaYse5nUle5.', '9876500001', 'Male', '2003-05-12', '124 Civil Lines, New Delhi', 'Rajesh Sharma', '9876500011', 'Active'),
(2, 'STU-2024-002', 'Priya Patel', 'priya@hostel.com', '$2y$10$JlYyEmWXTn81O.eXZmP2m.TOJtVLoXA/NRezxdmB2yaYse5nUle5.', '9876500002', 'Female', '2004-02-18', '45 SG Highway, Ahmedabad', 'Kirit Patel', '9876500022', 'Active'),
(3, 'STU-2024-003', 'Amit Kumar', 'amit@hostel.com', '$2y$10$JlYyEmWXTn81O.eXZmP2m.TOJtVLoXA/NRezxdmB2yaYse5nUle5.', '9876500003', 'Male', '2002-11-25', '88 Kankarbagh, Patna', 'Suresh Kumar', '9876500033', 'Active'),
(4, 'STU-2024-004', 'Sneha Gupta', 'sneha@hostel.com', '$2y$10$JlYyEmWXTn81O.eXZmP2m.TOJtVLoXA/NRezxdmB2yaYse5nUle5.', '9876500004', 'Female', '2003-09-08', '210 Sector 14, Chandigarh', 'Mahesh Gupta', '9876500044', 'Active'),
(5, 'STU-2024-005', 'Rohan Verma', 'rohan@hostel.com', '$2y$10$JlYyEmWXTn81O.eXZmP2m.TOJtVLoXA/NRezxdmB2yaYse5nUle5.', '9876500005', 'Male', '2004-07-30', '15 Hazratganj, Lucknow', 'Sunil Verma', '9876500055', 'Active')
ON DUPLICATE KEY UPDATE `student_id_no`=`student_id_no`;

-- Room records
INSERT INTO `rooms` (`id`, `room_number`, `room_type`, `capacity`, `current_occupancy`, `fee_per_month`, `floor`, `status`, `description`) VALUES
(1, '101', 'Single Seater', 1, 1, 5000.00, '1st Floor', 'Full', 'Corner room with balcony and attached washroom'),
(2, '102', 'Double Seater', 2, 1, 3500.00, '1st Floor', 'Available', 'Spacious double seater with study table and wardrobe'),
(3, '201', 'Double Seater', 2, 1, 3500.00, '2nd Floor', 'Available', 'Well-ventilated room facing east garden'),
(4, '202', 'Triple Seater', 3, 1, 2800.00, '2nd Floor', 'Available', 'Triple sharing room with individual lockers'),
(5, '301', 'Four Seater', 4, 0, 2200.00, '3rd Floor', 'Available', 'Economical 4-bed sharing room'),
(6, '302', 'Double Seater', 2, 0, 3500.00, '3rd Floor', 'Under Maintenance', 'Renovation and paint work in progress')
ON DUPLICATE KEY UPDATE `room_number`=`room_number`;

-- Allocation records
INSERT INTO `allocations` (`id`, `student_id`, `room_id`, `bed_number`, `allocation_date`, `vacating_date`, `status`) VALUES
(1, 1, 1, '101-A', '2024-01-10', NULL, 'Active'),
(2, 2, 3, '201-A', '2024-01-12', NULL, 'Active'),
(3, 3, 2, '102-A', '2024-01-15', NULL, 'Active'),
(4, 4, 4, '202-A', '2024-02-01', NULL, 'Active')
ON DUPLICATE KEY UPDATE `id`=`id`;

-- Fee records
INSERT INTO `fees` (`id`, `student_id`, `room_id`, `amount`, `payment_date`, `payment_method`, `receipt_no`, `status`, `remarks`) VALUES
(1, 1, 1, 5000.00, '2024-08-01', 'Online / UPI', 'REC-2024-001', 'Paid', 'August 2024 Hostel Fee'),
(2, 2, 3, 3500.00, '2024-08-02', 'Bank Transfer', 'REC-2024-002', 'Paid', 'August 2024 Hostel Fee'),
(3, 3, 2, 3500.00, '2024-08-05', 'Cash', 'REC-2024-003', 'Paid', 'August 2024 Hostel Fee'),
(4, 4, 4, 2800.00, '2024-08-08', 'Online / UPI', 'REC-2024-004', 'Paid', 'August 2024 Hostel Fee')
ON DUPLICATE KEY UPDATE `receipt_no`=`receipt_no`;

-- Complaint records
INSERT INTO `complaints` (`id`, `student_id`, `room_id`, `title`, `category`, `description`, `complaint_date`, `status`, `resolution_notes`) VALUES
(1, 1, 1, 'Wi-Fi connection drop on 1st Floor', 'Wi-Fi', 'Internet signal is fluctuating frequently in the evenings.', '2024-08-10 10:15:00', 'In Progress', 'Technician assigned to check router access point.'),
(2, 3, 2, 'Bathroom tap leaking continuously', 'Plumbing', 'The main tap in room 102 washroom has a constant water leak.', '2024-08-12 14:30:00', 'Pending', NULL),
(3, 2, 3, 'Study chair leg is loose', 'Maintenance', 'The wooden study chair has a shaky left leg, needs fixing.', '2024-08-05 09:00:00', 'Resolved', 'Carpentry repair completed on 06-Aug-2024.')
ON DUPLICATE KEY UPDATE `id`=`id`;

-- Leave request records
INSERT INTO `leave_requests` (`id`, `student_id`, `leave_type`, `start_date`, `end_date`, `reason`, `status`, `applied_at`, `admin_remarks`) VALUES
(1, 1, 'Home Visit', '2024-08-20', '2024-08-25', 'Attending family function at hometown.', 'Pending', '2024-08-14 11:20:00', NULL),
(2, 4, 'Medical Leave', '2024-08-10', '2024-08-14', 'Severe fever, visiting doctor and resting at home.', 'Approved', '2024-08-09 16:45:00', 'Approved on medical certificate submission.'),
(3, 3, 'Academic', '2024-08-01', '2024-08-03', 'Participating in inter-college tech symposium.', 'Approved', '2024-07-28 08:30:00', 'Permission granted.')
ON DUPLICATE KEY UPDATE `id`=`id`;
