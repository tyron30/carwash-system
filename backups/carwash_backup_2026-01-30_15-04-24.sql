-- Car & Motorcycle Wash Management System Database Backup
-- Generated on: 2026-01-30 15:04:24
-- Version: 1.0.0

SET FOREIGN_KEY_CHECKS = 0;

-- Table structure for `activity_logs`
CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_activity_admin` (`admin_id`),
  CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Data for `activity_logs`
INSERT INTO `activity_logs` (`id`, `admin_id`, `action`, `details`, `ip_address`, `created_at`) VALUES ('1', '1', 'Admin login', 'Username: admin', '::1', '2026-01-30 10:19:49');
INSERT INTO `activity_logs` (`id`, `admin_id`, `action`, `details`, `ip_address`, `created_at`) VALUES ('2', '1', 'Vehicle created', 'Vehicle ID: 1, Plate: 5665c', '::1', '2026-01-30 11:01:09');
INSERT INTO `activity_logs` (`id`, `admin_id`, `action`, `details`, `ip_address`, `created_at`) VALUES ('3', '1', 'Vehicle status updated', 'Vehicle ID: 1, Status: in_progress', '::1', '2026-01-30 11:06:50');
INSERT INTO `activity_logs` (`id`, `admin_id`, `action`, `details`, `ip_address`, `created_at`) VALUES ('4', '1', 'Vehicle status updated', 'Vehicle ID: 1, Status: dispatched', '::1', '2026-01-30 11:06:55');
INSERT INTO `activity_logs` (`id`, `admin_id`, `action`, `details`, `ip_address`, `created_at`) VALUES ('5', '1', 'Admin login', 'Username: admin', '::1', '2026-01-30 11:08:19');
INSERT INTO `activity_logs` (`id`, `admin_id`, `action`, `details`, `ip_address`, `created_at`) VALUES ('6', '1', 'Vehicle created', 'Vehicle ID: 2, Plate: test 2', '::1', '2026-01-30 11:16:53');
INSERT INTO `activity_logs` (`id`, `admin_id`, `action`, `details`, `ip_address`, `created_at`) VALUES ('7', '1', 'Admin login', 'Username: admin', '::1', '2026-01-30 11:29:17');
INSERT INTO `activity_logs` (`id`, `admin_id`, `action`, `details`, `ip_address`, `created_at`) VALUES ('8', '1', 'Service package updated', 'Package ID: 1, Name: Basic Wash', '::1', '2026-01-30 13:18:34');
INSERT INTO `activity_logs` (`id`, `admin_id`, `action`, `details`, `ip_address`, `created_at`) VALUES ('9', '1', 'Vehicle status updated', 'Vehicle ID: 2, Status: in_progress', '::1', '2026-01-30 13:18:58');
INSERT INTO `activity_logs` (`id`, `admin_id`, `action`, `details`, `ip_address`, `created_at`) VALUES ('10', '1', 'Queue status updated', 'Vehicle ID: 2, Status: in_progress', '::1', '2026-01-30 13:18:58');
INSERT INTO `activity_logs` (`id`, `admin_id`, `action`, `details`, `ip_address`, `created_at`) VALUES ('11', '1', 'Vehicle status updated', 'Vehicle ID: 2, Status: completed', '::1', '2026-01-30 13:19:09');
INSERT INTO `activity_logs` (`id`, `admin_id`, `action`, `details`, `ip_address`, `created_at`) VALUES ('12', '1', 'Queue status updated', 'Vehicle ID: 2, Status: completed', '::1', '2026-01-30 13:19:09');
INSERT INTO `activity_logs` (`id`, `admin_id`, `action`, `details`, `ip_address`, `created_at`) VALUES ('13', '1', 'Vehicle status updated', 'Vehicle ID: 2, Status: dispatched', '::1', '2026-01-30 13:19:15');
INSERT INTO `activity_logs` (`id`, `admin_id`, `action`, `details`, `ip_address`, `created_at`) VALUES ('14', '1', 'Queue status updated', 'Vehicle ID: 2, Status: dispatched', '::1', '2026-01-30 13:19:15');
INSERT INTO `activity_logs` (`id`, `admin_id`, `action`, `details`, `ip_address`, `created_at`) VALUES ('15', '1', 'Admin account created', 'Username: manager, Email: manager@gmail.com', '::1', '2026-01-30 13:25:31');
INSERT INTO `activity_logs` (`id`, `admin_id`, `action`, `details`, `ip_address`, `created_at`) VALUES ('16', '3', 'Admin login', 'Username: manager', '::1', '2026-01-30 13:25:55');
INSERT INTO `activity_logs` (`id`, `admin_id`, `action`, `details`, `ip_address`, `created_at`) VALUES ('17', '1', 'Admin login', 'Username: admin', '::1', '2026-01-30 13:26:35');
INSERT INTO `activity_logs` (`id`, `admin_id`, `action`, `details`, `ip_address`, `created_at`) VALUES ('18', '1', 'Appointment created', 'Appointment ID: 1, Customer: john doe', '::1', '2026-01-30 13:32:00');
INSERT INTO `activity_logs` (`id`, `admin_id`, `action`, `details`, `ip_address`, `created_at`) VALUES ('19', '1', 'Appointment approved', 'Appointment ID: 1', '::1', '2026-01-30 13:32:22');
INSERT INTO `activity_logs` (`id`, `admin_id`, `action`, `details`, `ip_address`, `created_at`) VALUES ('20', '1', 'Vehicle created', 'Vehicle ID: 3, Plate: abc 123', '::1', '2026-01-30 14:58:42');

-- Table structure for `admins`
CREATE TABLE `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `role` enum('admin','manager') DEFAULT 'admin',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Data for `admins`
INSERT INTO `admins` (`id`, `username`, `password`, `email`, `role`, `created_at`, `updated_at`) VALUES ('1', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@carwash.com', 'admin', '2026-01-30 10:19:22', '2026-01-30 10:19:22');
INSERT INTO `admins` (`id`, `username`, `password`, `email`, `role`, `created_at`, `updated_at`) VALUES ('3', 'manager', '$2y$10$u9VpJRAmewdX2Ek/1hDRpO3Zd/0OYGMXjX4KHTOUVPoTrkJ/NFhba', 'manager@gmail.com', 'manager', '2026-01-30 13:25:31', '2026-01-30 13:25:31');

-- Table structure for `appointments`
CREATE TABLE `appointments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `vehicle_type` enum('car','motorcycle') NOT NULL,
  `plate_number` varchar(20) NOT NULL,
  `service_package_id` int(11) DEFAULT NULL,
  `preferred_date` date NOT NULL,
  `preferred_time` time NOT NULL,
  `status` enum('pending','approved','rejected','completed') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `service_package_id` (`service_package_id`),
  KEY `approved_by` (`approved_by`),
  KEY `idx_appointments_date` (`preferred_date`),
  KEY `idx_appointments_status` (`status`),
  CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`service_package_id`) REFERENCES `service_packages` (`id`),
  CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `admins` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Data for `appointments`
INSERT INTO `appointments` (`id`, `customer_name`, `email`, `phone`, `vehicle_type`, `plate_number`, `service_package_id`, `preferred_date`, `preferred_time`, `status`, `notes`, `approved_by`, `created_at`, `updated_at`) VALUES ('1', 'john doe', 'john@gmail.com', '09917824940', 'car', 'abc 64', '2', '2026-01-30', '13:32:00', 'approved', '', '1', '2026-01-30 13:31:58', '2026-01-30 13:32:20');

-- Table structure for `loyalty_members`
CREATE TABLE `loyalty_members` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `phone` varchar(20) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `total_points` int(11) DEFAULT 0,
  `rank` enum('bronze','silver','gold') DEFAULT 'bronze',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `phone` (`phone`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_loyalty_phone` (`phone`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Data for `loyalty_members`
INSERT INTO `loyalty_members` (`id`, `phone`, `email`, `name`, `total_points`, `rank`, `created_at`, `updated_at`) VALUES ('1', '+1234567890', 'john@example.com', 'John Doe', '150', 'silver', '2026-01-30 10:19:22', '2026-01-30 10:19:22');
INSERT INTO `loyalty_members` (`id`, `phone`, `email`, `name`, `total_points`, `rank`, `created_at`, `updated_at`) VALUES ('2', '+0987654321', 'jane@example.com', 'Jane Smith', '300', 'gold', '2026-01-30 10:19:22', '2026-01-30 10:19:22');
INSERT INTO `loyalty_members` (`id`, `phone`, `email`, `name`, `total_points`, `rank`, `created_at`, `updated_at`) VALUES ('3', '09917824940', '', 'jiks', '20', 'bronze', '2026-01-30 13:19:09', '2026-01-30 13:19:09');

-- Table structure for `loyalty_points`
CREATE TABLE `loyalty_points` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL,
  `points` int(11) NOT NULL,
  `type` enum('earned','redeemed') NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `vehicle_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `member_id` (`member_id`),
  KEY `vehicle_id` (`vehicle_id`),
  CONSTRAINT `loyalty_points_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `loyalty_members` (`id`),
  CONSTRAINT `loyalty_points_ibfk_2` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Data for `loyalty_points`
INSERT INTO `loyalty_points` (`id`, `member_id`, `points`, `type`, `description`, `vehicle_id`, `created_at`) VALUES ('1', '3', '10', 'earned', 'Vehicle wash completed', '2', '2026-01-30 13:19:09');

-- Table structure for `notifications`
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','warning','success','error') DEFAULT 'info',
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Data for `notifications`
INSERT INTO `notifications` (`id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES ('1', 'New Vehicle Registered', 'Vehicle 5665c has been registered for washing.', 'success', '0', '2026-01-30 11:01:09');
INSERT INTO `notifications` (`id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES ('2', 'Vehicle Status Updated', 'Vehicle 5665c status changed from In progress to In progress', 'info', '0', '2026-01-30 11:06:50');
INSERT INTO `notifications` (`id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES ('3', 'Vehicle Status Updated', 'Vehicle 5665c status changed from Dispatched to Dispatched', 'info', '0', '2026-01-30 11:06:55');
INSERT INTO `notifications` (`id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES ('4', 'New Vehicle Registered', 'Vehicle test 2 has been registered for washing.', 'success', '0', '2026-01-30 11:16:53');
INSERT INTO `notifications` (`id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES ('5', 'Vehicle Status Updated', 'Vehicle test 2 status changed from In progress to In progress', 'info', '0', '2026-01-30 13:18:58');
INSERT INTO `notifications` (`id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES ('6', 'Vehicle Status Updated', 'Vehicle test 2 status changed from Completed to Completed', 'info', '0', '2026-01-30 13:19:09');
INSERT INTO `notifications` (`id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES ('7', 'Vehicle Status Updated', 'Vehicle test 2 status changed from Dispatched to Dispatched', 'info', '0', '2026-01-30 13:19:15');
INSERT INTO `notifications` (`id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES ('8', 'New Appointment', 'A new appointment has been booked for john doe (abc 64)', 'success', '0', '2026-01-30 13:31:58');
INSERT INTO `notifications` (`id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES ('9', 'Appointment Approved', 'Appointment has been approved for john doe (abc 64)', 'success', '0', '2026-01-30 13:32:20');
INSERT INTO `notifications` (`id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES ('10', 'New Vehicle Registered', 'Vehicle abc 123 has been registered for washing.', 'success', '0', '2026-01-30 14:58:42');

-- Table structure for `service_packages`
CREATE TABLE `service_packages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `vehicle_type` enum('car','motorcycle') NOT NULL,
  `duration_minutes` int(11) DEFAULT 30,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Data for `service_packages`
INSERT INTO `service_packages` (`id`, `name`, `description`, `price`, `vehicle_type`, `duration_minutes`, `is_active`, `created_at`) VALUES ('1', 'Basic Wash', 'Exterior wash and dry', '15.02', 'car', '30', '1', '2026-01-30 10:19:22');
INSERT INTO `service_packages` (`id`, `name`, `description`, `price`, `vehicle_type`, `duration_minutes`, `is_active`, `created_at`) VALUES ('2', 'Premium Wash', 'Interior and exterior detailing', '35.00', 'car', '60', '1', '2026-01-30 10:19:22');
INSERT INTO `service_packages` (`id`, `name`, `description`, `price`, `vehicle_type`, `duration_minutes`, `is_active`, `created_at`) VALUES ('3', 'Deluxe Wash', 'Full service with wax', '50.00', 'car', '90', '1', '2026-01-30 10:19:22');
INSERT INTO `service_packages` (`id`, `name`, `description`, `price`, `vehicle_type`, `duration_minutes`, `is_active`, `created_at`) VALUES ('4', 'Basic Motorcycle Wash', 'Exterior wash', '10.00', 'motorcycle', '20', '1', '2026-01-30 10:19:22');
INSERT INTO `service_packages` (`id`, `name`, `description`, `price`, `vehicle_type`, `duration_minutes`, `is_active`, `created_at`) VALUES ('5', 'Premium Motorcycle Wash', 'Full detailing', '25.00', 'motorcycle', '45', '1', '2026-01-30 10:19:22');

-- Table structure for `sms_logs`
CREATE TABLE `sms_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `phone` varchar(20) NOT NULL,
  `message` text NOT NULL,
  `status` enum('sent','failed') DEFAULT 'sent',
  `vehicle_id` int(11) DEFAULT NULL,
  `appointment_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `vehicle_id` (`vehicle_id`),
  KEY `appointment_id` (`appointment_id`),
  CONSTRAINT `sms_logs_ibfk_1` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`),
  CONSTRAINT `sms_logs_ibfk_2` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Data for `sms_logs`
INSERT INTO `sms_logs` (`id`, `phone`, `message`, `status`, `vehicle_id`, `appointment_id`, `created_at`) VALUES ('1', '', 'Vehicle registered: 5665c. Track: http://localhost/Carwash%20System/track.php?id=1', 'failed', '1', '', '2026-01-30 11:01:09');
INSERT INTO `sms_logs` (`id`, `phone`, `message`, `status`, `vehicle_id`, `appointment_id`, `created_at`) VALUES ('2', '09917824940', 'Vehicle registered: test 2. Track: http://localhost/Carwash%20System/track.php?id=2', 'failed', '2', '', '2026-01-30 11:16:53');
INSERT INTO `sms_logs` (`id`, `phone`, `message`, `status`, `vehicle_id`, `appointment_id`, `created_at`) VALUES ('3', '09917824940', 'Vehicle test 2 status updated to: In progress', 'failed', '2', '', '2026-01-30 13:18:58');
INSERT INTO `sms_logs` (`id`, `phone`, `message`, `status`, `vehicle_id`, `appointment_id`, `created_at`) VALUES ('4', '09917824940', 'Vehicle test 2 status updated to: Completed', 'failed', '2', '', '2026-01-30 13:19:09');
INSERT INTO `sms_logs` (`id`, `phone`, `message`, `status`, `vehicle_id`, `appointment_id`, `created_at`) VALUES ('5', '09917824940', 'Vehicle test 2 status updated to: Dispatched', 'failed', '2', '', '2026-01-30 13:19:15');
INSERT INTO `sms_logs` (`id`, `phone`, `message`, `status`, `vehicle_id`, `appointment_id`, `created_at`) VALUES ('6', '09917824940', 'Appointment confirmed for 2026-01-30 at 13:32. We\'ll see you soon!', 'failed', '', '1', '2026-01-30 13:31:58');
INSERT INTO `sms_logs` (`id`, `phone`, `message`, `status`, `vehicle_id`, `appointment_id`, `created_at`) VALUES ('7', '09917824940', 'Your appointment for 2026-01-30 at 13:32:00 has been approved!', 'failed', '', '1', '2026-01-30 13:32:20');
INSERT INTO `sms_logs` (`id`, `phone`, `message`, `status`, `vehicle_id`, `appointment_id`, `created_at`) VALUES ('8', '09917824940', 'Vehicle registered: abc 123. Track: http://localhost/Carwash%20System/track.php?id=3', 'failed', '3', '', '2026-01-30 14:58:42');

-- Table structure for `vehicles`
CREATE TABLE `vehicles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `plate_number` varchar(20) NOT NULL,
  `owner_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `vehicle_type` enum('car','motorcycle') NOT NULL,
  `service_package_id` int(11) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('initialized','in_progress','on_hold','completed','dispatched') DEFAULT 'initialized',
  `qr_code` varchar(255) DEFAULT NULL,
  `employee_assigned` varchar(100) DEFAULT NULL,
  `estimated_completion` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `plate_number` (`plate_number`),
  KEY `service_package_id` (`service_package_id`),
  KEY `idx_vehicles_status` (`status`),
  KEY `idx_vehicles_plate` (`plate_number`),
  CONSTRAINT `vehicles_ibfk_1` FOREIGN KEY (`service_package_id`) REFERENCES `service_packages` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Data for `vehicles`
INSERT INTO `vehicles` (`id`, `plate_number`, `owner_name`, `email`, `contact_number`, `vehicle_type`, `service_package_id`, `price`, `notes`, `status`, `qr_code`, `employee_assigned`, `estimated_completion`, `created_at`, `updated_at`) VALUES ('1', '5665c', 'Test', '', '', 'motorcycle', '1', '15.00', '', 'dispatched', 'https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=http%3A%2F%2Flocalhost%2FCarwash%2520System%2Ftrack.php%3Fid%3D1', '', '', '2026-01-30 11:01:09', '2026-01-30 11:06:55');
INSERT INTO `vehicles` (`id`, `plate_number`, `owner_name`, `email`, `contact_number`, `vehicle_type`, `service_package_id`, `price`, `notes`, `status`, `qr_code`, `employee_assigned`, `estimated_completion`, `created_at`, `updated_at`) VALUES ('2', 'test 2', 'jiks', '', '09917824940', 'motorcycle', '1', '15.00', '', 'dispatched', 'https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=http%3A%2F%2Flocalhost%2FCarwash%2520System%2Ftrack.php%3Fid%3D2', '', '', '2026-01-30 11:16:53', '2026-01-30 13:19:15');
INSERT INTO `vehicles` (`id`, `plate_number`, `owner_name`, `email`, `contact_number`, `vehicle_type`, `service_package_id`, `price`, `notes`, `status`, `qr_code`, `employee_assigned`, `estimated_completion`, `created_at`, `updated_at`) VALUES ('3', 'abc 123', 'Test', 'test@gmail.com', '09917824940', 'car', '3', '50.00', '', 'initialized', 'https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=http%3A%2F%2Flocalhost%2FCarwash%2520System%2Ftrack.php%3Fid%3D3', '', '', '2026-01-30 14:58:42', '2026-01-30 14:58:42');

SET FOREIGN_KEY_CHECKS = 1;
