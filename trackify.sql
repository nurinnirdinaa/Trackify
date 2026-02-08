-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 08, 2026 at 02:02 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `trackify`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `admin_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('super_admin','asset_admin') DEFAULT 'asset_admin',
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`admin_id`, `name`, `email`, `password`, `role`, `status`, `created_at`) VALUES
(3, 'System Admin', 'admin@trackify.com', '$2y$10$izQxPtImVQILThXGwV/2FOIZQMS3FtH8Xty.ag8CoSvwQtnefuSAa', 'super_admin', 'active', '2026-02-04 00:49:19');

-- --------------------------------------------------------

--
-- Table structure for table `assets`
--

CREATE TABLE `assets` (
  `asset_id` int(11) NOT NULL,
  `asset_tag` varchar(50) DEFAULT NULL,
  `asset_name` varchar(150) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `brand` varchar(100) DEFAULT NULL,
  `model` varchar(100) DEFAULT NULL,
  `serial_number` varchar(100) DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `status` enum('ready','deployed','maintenance','pending_disposal','disposed') DEFAULT 'ready',
  `condition_status` enum('new','good','fair','poor') NOT NULL DEFAULT 'new',
  `purchase_date` date DEFAULT NULL,
  `purchase_cost` decimal(10,2) DEFAULT NULL,
  `supplier` varchar(150) DEFAULT NULL,
  `warranty_expiry` date DEFAULT NULL,
  `registered_by` int(11) NOT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assets`
--

INSERT INTO `assets` (`asset_id`, `asset_tag`, `asset_name`, `category_id`, `brand`, `model`, `serial_number`, `location`, `department`, `assigned_to`, `status`, `condition_status`, `purchase_date`, `purchase_cost`, `supplier`, `warranty_expiry`, `registered_by`, `remarks`, `created_at`, `updated_at`) VALUES
(1, 'LTP-2026-00001', 'MacBook Air M3 13\" | 8GB RAM | 512GB SSD + Charger', 1, 'Apple', NULL, 'MBM31301', 'IT Ops Office', 'IT Operations', NULL, 'ready', 'new', '2026-01-30', 5499.00, NULL, '2027-01-30', 3, 'Brand New', '2026-02-04 00:49:19', '2026-02-06 08:43:47'),
(2, 'HDMI-2026-00002', 'Ugreen HDMI 2.1 | 8K@60Hz | 2m', 8, 'Ugreen', NULL, 'UHDMI123', 'IT Ops Office', 'IT Operations', NULL, '', 'new', '2026-01-30', 55.00, NULL, '2027-01-30', 3, 'Borrowing purposes', '2026-02-04 00:49:19', '2026-02-06 08:48:57'),
(3, 'USB-2026-00003', 'Ugreen USB-C Hub | 7-in-1 | 4K@60Hz', 6, 'Ugreen', '0', 'UGUCH01', 'IT Ops Office', 'IT Operations', 11, 'ready', 'new', '2026-02-04', 75.00, '', '2027-02-04', 3, '', '2026-02-04 01:00:24', '2026-02-06 08:43:47');

-- --------------------------------------------------------

--
-- Table structure for table `asset_categories`
--

CREATE TABLE `asset_categories` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `prefix` varchar(10) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `asset_categories`
--

INSERT INTO `asset_categories` (`category_id`, `category_name`, `prefix`, `status`, `created_at`) VALUES
(1, 'Laptop', 'LTP', 'active', '2026-02-04 00:49:19'),
(2, 'Tablet', 'TAB', 'active', '2026-02-04 00:49:19'),
(3, 'Monitor', 'MON', 'active', '2026-02-04 00:49:19'),
(4, 'Extension Wire', 'EXT', 'active', '2026-02-04 00:49:19'),
(5, 'PA System', 'PA', 'active', '2026-02-04 00:49:19'),
(6, 'USB Hub', 'USB', 'active', '2026-02-04 00:49:19'),
(7, 'Ethernet Cable', 'LAN', 'active', '2026-02-04 00:49:19'),
(8, 'HDMI Cable', 'HDMI', 'active', '2026-02-04 00:49:19');

-- --------------------------------------------------------

--
-- Table structure for table `borrow_requests`
--

CREATE TABLE `borrow_requests` (
  `request_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `asset_id` int(11) DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `return_date` date DEFAULT NULL,
  `support_doc` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected','returned','cancelled') DEFAULT 'pending',
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `requested_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `borrow_requests`
--

INSERT INTO `borrow_requests` (`request_id`, `user_id`, `asset_id`, `reason`, `start_date`, `return_date`, `support_doc`, `status`, `approved_by`, `approved_at`, `requested_at`) VALUES
(1, 7, 2, 'Presentation', '2026-02-04', '2026-02-06', 'uploads/borrow_docs/borrow_1770172394_7.pdf', 'returned', NULL, '2026-02-04 10:37:41', '2026-02-04 10:33:14'),
(2, 7, 1, 'Presentation', '2026-02-04', '2026-02-06', 'uploads/borrow_docs/borrow_1770172539_7.pdf', 'rejected', 3, '2026-02-04 10:49:10', '2026-02-04 10:35:39'),
(3, 7, 1, 'Presentation', '2026-02-04', '2026-02-06', 'uploads/borrow_docs/borrow_1770174348_7.pdf', 'returned', 3, '2026-02-04 11:06:15', '2026-02-04 11:05:48'),
(4, 7, 2, 'Presentation', '2026-02-06', '2026-02-07', 'uploads/borrow_docs/borrow_1770367611_7.pdf', 'returned', 3, '2026-02-06 16:47:09', '2026-02-06 16:46:51');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `dept_id` int(11) NOT NULL,
  `dept_code` varchar(10) NOT NULL,
  `dept_name` varchar(100) NOT NULL,
  `last_number` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`dept_id`, `dept_code`, `dept_name`, `last_number`) VALUES
(1, 'CX', 'Customer Experience', 0),
(2, 'PC', 'People & Culture', 0),
(3, 'MKT', 'Marketing', 0),
(4, 'PT', 'Product & Technology', 0),
(5, 'FIN', 'Finance', 0),
(6, 'CEO', 'CEO Office', 0),
(7, 'AIDA', 'AI & Data Analytics', 0),
(8, 'CR', 'Compliance & Risk', 0),
(9, 'BSD', 'Business Strategy & Development', 0),
(10, 'CS', 'Cybersecurity', 0),
(11, 'COM', 'Commercial', 0),
(12, 'ITO', 'IT Operations', 0),
(13, 'TO', 'Transformation Office', 0),
(14, 'FES', 'Fuel & Enterprise Solutions', 0);

-- --------------------------------------------------------

--
-- Table structure for table `maintenance_logs`
--

CREATE TABLE `maintenance_logs` (
  `maintenance_id` int(11) NOT NULL,
  `asset_id` int(11) NOT NULL,
  `description` text DEFAULT NULL,
  `maintenance_date` date DEFAULT NULL,
  `cost` decimal(10,2) DEFAULT NULL,
  `recorded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(100) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `type` enum('borrow_approved','borrow_rejected') NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES
(1, 7, 'Borrow Request Approved', 'Your application to borrow Ugreen HDMI 2.1 | 8K@60Hz | 2m has been approved. Please return it within the approved period.', 'borrow_approved', 1, '2026-02-06 08:47:09');

-- --------------------------------------------------------

--
-- Table structure for table `offboarding_requests`
--

CREATE TABLE `offboarding_requests` (
  `offboarding_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `support_doc` varchar(255) NOT NULL,
  `remarks` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `requested_at` datetime DEFAULT current_timestamp(),
  `approved_at` datetime DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `admin_remark` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `qr_codes`
--

CREATE TABLE `qr_codes` (
  `qr_id` int(11) NOT NULL,
  `qr_type` enum('user','asset') NOT NULL,
  `reference_id` int(11) NOT NULL,
  `qr_value` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `registration_codes`
--

CREATE TABLE `registration_codes` (
  `id` int(11) NOT NULL,
  `code` varchar(20) NOT NULL,
  `created_by` int(11) NOT NULL,
  `assigned_email` varchar(255) NOT NULL,
  `is_used` tinyint(1) DEFAULT 0,
  `used_by` int(11) DEFAULT NULL,
  `used_at` datetime DEFAULT NULL,
  `revoked` tinyint(1) DEFAULT 0,
  `revoked_by` int(11) DEFAULT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `registration_codes`
--

INSERT INTO `registration_codes` (`id`, `code`, `created_by`, `assigned_email`, `is_used`, `used_by`, `used_at`, `revoked`, `revoked_by`, `revoked_at`, `created_at`) VALUES
(1, '89CC0B59', 3, 'ahmad.saifuddin@trackify.com', 1, NULL, NULL, 0, NULL, NULL, '2026-02-04 00:49:19'),
(3, '6D5F892A', 3, 'maimina@trackify.com', 1, NULL, NULL, 0, NULL, NULL, '2026-02-04 00:49:19');

-- --------------------------------------------------------

--
-- Table structure for table `scan_logs`
--

CREATE TABLE `scan_logs` (
  `scan_id` int(11) NOT NULL,
  `qr_id` int(11) NOT NULL,
  `scanned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(50) DEFAULT NULL,
  `device_info` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `staff_no` varchar(50) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `department` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `account_status` enum('active','offboarded') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `staff_no`, `email`, `password`, `name`, `department`, `status`, `created_at`, `account_status`) VALUES
(4, 'FIN004', 'intan@trackify.com', '$2y$10$SsQsf8M4/i53sjnw8kNdteChYCufEop3TWarLlDM2ElxGvu/4Cx96', 'Intan', 'Finance', 'active', '2026-02-04 00:59:16', 'active'),
(6, 'IT003', 'imran@trackify.com', '$2y$10$zq5qKRFEL0zUV3OeOjllGe2AmO61QLMrxqq4AnONd9G8JnMVHV5au', 'Imran', 'IT Operations', 'active', '2026-02-04 00:59:16', 'active'),
(7, 'IT004', 'irdina@trackify.com', '$2y$10$g0oFxoCkaEUg/dWtJquDA.IMhMELDoVQ9.JoseBaNRQ/3EevEOzEe', 'Irdina', 'IT Operations', 'active', '2026-02-04 00:59:16', 'active'),
(8, 'PC004', 'adli@trackify.com', '$2y$10$xduf2sVqnHg9sXI3PFUOA.oyrCyeu9OVwQLyHxetACHprUR9.xOWW', 'Adli', 'People & Culture', 'active', '2026-02-04 00:59:16', 'active'),
(9, 'FIN005', 'bella@trackify.com', '$2y$10$GUSk6LYiCh50z.C0/BFjruxQvyRzlSJVZ25kM.V7GB5NmfkTk/25a', 'Nabila', 'Finance', 'active', '2026-02-04 00:59:16', 'active'),
(10, 'IT005', 'uwais@trackify.com', '$2y$10$/P0ds6aFg/fySFsqO.yoM.z6LcEV/ixPNY3BiguGSJL3ZiD1Z7Y0O', 'Uwais Eeman', 'IT Operations', 'active', '2026-02-04 00:59:16', 'active'),
(11, 'FIN006', 'ahmad.saifuddin@trackify.com', '$2y$10$Vtqo0qB3NsuxZXAFqwge2.8ll0BrOl65Nko9RED39TJ9voweAVXHO', 'AHMAD SAIFUDDIN BIN HAMDAN', 'Finance', 'active', '2026-02-04 00:59:16', 'active'),
(12, 'IT006', 'maimina@trackify.com', '$2y$10$XXmS1NNgGHY1xYs73NjvrO.sHEXR7fd23bNTScRIIh9zI8is6EXku', 'NUR UMAIRAH SYAHMINA BINTI ZURAIRI', 'IT Operations', 'active', '2026-02-04 00:59:16', 'active');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `uq_admin_email` (`email`);

--
-- Indexes for table `assets`
--
ALTER TABLE `assets`
  ADD PRIMARY KEY (`asset_id`),
  ADD UNIQUE KEY `uq_asset_tag` (`asset_tag`),
  ADD KEY `fk_assets_category` (`category_id`),
  ADD KEY `fk_assets_user` (`assigned_to`),
  ADD KEY `fk_assets_admin` (`registered_by`);

--
-- Indexes for table `asset_categories`
--
ALTER TABLE `asset_categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `uq_category_name` (`category_name`);

--
-- Indexes for table `borrow_requests`
--
ALTER TABLE `borrow_requests`
  ADD PRIMARY KEY (`request_id`),
  ADD KEY `fk_borrow_user` (`user_id`),
  ADD KEY `fk_borrow_asset` (`asset_id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`dept_id`),
  ADD UNIQUE KEY `uq_dept_code` (`dept_code`);

--
-- Indexes for table `maintenance_logs`
--
ALTER TABLE `maintenance_logs`
  ADD PRIMARY KEY (`maintenance_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`);

--
-- Indexes for table `offboarding_requests`
--
ALTER TABLE `offboarding_requests`
  ADD PRIMARY KEY (`offboarding_id`),
  ADD KEY `fk_offboarding_user` (`user_id`),
  ADD KEY `fk_offboarding_admin` (`approved_by`);

--
-- Indexes for table `qr_codes`
--
ALTER TABLE `qr_codes`
  ADD PRIMARY KEY (`qr_id`),
  ADD UNIQUE KEY `uq_qr_value` (`qr_value`);

--
-- Indexes for table `registration_codes`
--
ALTER TABLE `registration_codes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_code` (`code`),
  ADD UNIQUE KEY `unique_assigned_email` (`assigned_email`);

--
-- Indexes for table `scan_logs`
--
ALTER TABLE `scan_logs`
  ADD PRIMARY KEY (`scan_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `uq_staff_no` (`staff_no`),
  ADD UNIQUE KEY `uq_user_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `assets`
--
ALTER TABLE `assets`
  MODIFY `asset_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `asset_categories`
--
ALTER TABLE `asset_categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `borrow_requests`
--
ALTER TABLE `borrow_requests`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `dept_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `maintenance_logs`
--
ALTER TABLE `maintenance_logs`
  MODIFY `maintenance_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `offboarding_requests`
--
ALTER TABLE `offboarding_requests`
  MODIFY `offboarding_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `qr_codes`
--
ALTER TABLE `qr_codes`
  MODIFY `qr_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `registration_codes`
--
ALTER TABLE `registration_codes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `scan_logs`
--
ALTER TABLE `scan_logs`
  MODIFY `scan_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assets`
--
ALTER TABLE `assets`
  ADD CONSTRAINT `fk_assets_admin` FOREIGN KEY (`registered_by`) REFERENCES `admins` (`admin_id`),
  ADD CONSTRAINT `fk_assets_category` FOREIGN KEY (`category_id`) REFERENCES `asset_categories` (`category_id`),
  ADD CONSTRAINT `fk_assets_user` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `borrow_requests`
--
ALTER TABLE `borrow_requests`
  ADD CONSTRAINT `fk_borrow_asset` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`asset_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_borrow_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `offboarding_requests`
--
ALTER TABLE `offboarding_requests`
  ADD CONSTRAINT `fk_offboarding_admin` FOREIGN KEY (`approved_by`) REFERENCES `admins` (`admin_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_offboarding_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
