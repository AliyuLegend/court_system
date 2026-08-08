-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 07, 2026 at 10:38 PM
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
-- Database: `court_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `cases`
--

CREATE TABLE `cases` (
  `id` int(11) NOT NULL,
  `case_number` varchar(50) NOT NULL,
  `case_title` varchar(255) NOT NULL,
  `case_type` enum('civil','criminal','family','commercial','land','other') NOT NULL,
  `plaintiff_name` varchar(100) NOT NULL,
  `plaintiff_address` text DEFAULT NULL,
  `plaintiff_phone` varchar(20) DEFAULT NULL,
  `plaintiff_email` varchar(100) DEFAULT NULL,
  `defendant_name` varchar(100) NOT NULL,
  `defendant_address` text DEFAULT NULL,
  `defendant_phone` varchar(20) DEFAULT NULL,
  `defendant_email` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `relief_sought` text DEFAULT NULL,
  `status` enum('filed','pending','active','hearing','judgement','closed','dismissed','appealed') NOT NULL DEFAULT 'filed',
  `priority` enum('normal','urgent','high') NOT NULL DEFAULT 'normal',
  `filed_by` int(11) DEFAULT NULL,
  `assigned_judge` int(11) DEFAULT NULL,
  `assigned_registrar` int(11) DEFAULT NULL,
  `filing_fee` decimal(10,2) DEFAULT 0.00,
  `fee_paid` tinyint(1) DEFAULT 0,
  `court_verdict` text DEFAULT NULL,
  `verdict_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cases`
--

INSERT INTO `cases` (`id`, `case_number`, `case_title`, `case_type`, `plaintiff_name`, `plaintiff_address`, `plaintiff_phone`, `plaintiff_email`, `defendant_name`, `defendant_address`, `defendant_phone`, `defendant_email`, `description`, `relief_sought`, `status`, `priority`, `filed_by`, `assigned_judge`, `assigned_registrar`, `filing_fee`, `fee_paid`, `court_verdict`, `verdict_date`, `created_at`, `updated_at`) VALUES
(1, 'MCL/2026/0001', 'Musa vs Ibrahim (Land dispute)', 'land', 'Garba Abddullah', 'Naibawa Tsakiya', '08025535464', 'garba@gmail.com', 'Yusif', 'Naibawa Tsakiya', '0965354667', 'yusif@gmail.com', 'This is for testing.....', 'Testing..', 'active', 'normal', 3, 2, 3, 7500.00, 1, NULL, NULL, '2026-05-24 10:46:17', '2026-05-24 11:02:31');

-- --------------------------------------------------------

--
-- Table structure for table `case_documents`
--

CREATE TABLE `case_documents` (
  `id` int(11) NOT NULL,
  `case_id` int(11) NOT NULL,
  `document_name` varchar(255) NOT NULL,
  `document_type` varchar(100) DEFAULT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_size` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `case_documents`
--

INSERT INTO `case_documents` (`id`, `case_id`, `document_name`, `document_type`, `original_name`, `file_path`, `file_size`, `description`, `uploaded_by`, `created_at`) VALUES
(1, 1, 'Statement Claim', 'Evidence', 'arewa 2.PNG', 'case_1_1779727186_6dd4ead0.png', 667411, 'Tetsing', 2, '2026-05-25 16:39:46');

-- --------------------------------------------------------

--
-- Table structure for table `case_updates`
--

CREATE TABLE `case_updates` (
  `id` int(11) NOT NULL,
  `case_id` int(11) NOT NULL,
  `update_type` varchar(100) DEFAULT 'General',
  `update_text` text NOT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `case_updates`
--

INSERT INTO `case_updates` (`id`, `case_id`, `update_type`, `update_text`, `updated_by`, `created_at`) VALUES
(1, 1, 'Filing', 'Case filed by Mr. Ibrahim Sule. Case number assigned: MCL/2026/0001', 3, '2026-05-24 10:46:17'),
(2, 1, 'Payment', 'Payment of ₦7,500.00 recorded by Mr. Ibrahim Sule. Receipt: RCP-20260524-828DBE', 3, '2026-05-24 10:48:40'),
(3, 1, 'Hearing Scheduled', 'Hearing scheduled for 30 May 2026 at 09:00 in Magistrate Chamber', 3, '2026-05-24 10:50:45'),
(4, 1, 'Status Update', 'Status changed from \'filed\' to \'active\' by Mr. Ibrahim Sule. Note: active hearing', 3, '2026-05-24 10:55:34'),
(5, 1, 'Edit', 'Case details updated by Court Administrator', 1, '2026-05-25 16:30:48'),
(6, 1, 'Hearing Update', 'Hearing on 30 May 2026 updated. Status: scheduled', 1, '2026-05-25 16:31:21'),
(7, 1, 'Status Update', 'Status changed from \'active\' to \'active\' by Hon. Justice Abubakar Musa', 2, '2026-05-25 16:34:54'),
(8, 1, 'Status Update', 'Status changed from \'active\' to \'active\' by Hon. Justice Abubakar Musa', 2, '2026-05-25 16:35:04'),
(9, 1, 'Status Update', 'Status changed from \'active\' to \'active\' by Hon. Justice Abubakar Musa', 2, '2026-05-25 16:35:59'),
(10, 1, 'Status Update', 'Status changed from \'active\' to \'active\' by Hon. Justice Abubakar Musa', 2, '2026-05-25 16:38:35'),
(11, 1, 'Hearing Update', 'Hearing on 30 May 2026 updated. Status: scheduled', 2, '2026-05-25 16:39:06'),
(12, 1, 'Document', 'Document uploaded: \'Statement Claim\' by Hon. Justice Abubakar Musa', 2, '2026-05-25 16:39:46'),
(13, 1, 'Hearing Update', 'Hearing on 30 May 2026 updated. Status: scheduled', 3, '2026-05-25 16:42:04');

-- --------------------------------------------------------

--
-- Table structure for table `hearings`
--

CREATE TABLE `hearings` (
  `id` int(11) NOT NULL,
  `case_id` int(11) NOT NULL,
  `hearing_date` date NOT NULL,
  `hearing_time` time NOT NULL,
  `courtroom` varchar(100) DEFAULT 'Court Room 1',
  `presiding_judge` int(11) DEFAULT NULL,
  `hearing_type` enum('Mention','Hearing','Motion','Judgment','Arraignment','Bail','Other') DEFAULT 'Mention',
  `agenda` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `outcome` text DEFAULT NULL,
  `next_hearing_date` date DEFAULT NULL,
  `status` enum('scheduled','adjourned','completed','cancelled') NOT NULL DEFAULT 'scheduled',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hearings`
--

INSERT INTO `hearings` (`id`, `case_id`, `hearing_date`, `hearing_time`, `courtroom`, `presiding_judge`, `hearing_type`, `agenda`, `notes`, `outcome`, `next_hearing_date`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 1, '2026-05-30', '09:00:00', 'Magistrate Chamber', 2, 'Hearing', 'What will be decided here', '', '', NULL, 'scheduled', 3, '2026-05-24 10:50:45', '2026-05-25 16:31:21');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','success','warning','danger') DEFAULT 'info',
  `is_read` tinyint(1) DEFAULT 0,
  `link` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `is_read`, `link`, `created_at`) VALUES
(1, 3, 'New Case Filed', 'Case MCL/2026/0001 has been filed and requires review.', 'info', 1, 'cases/view.php?id=1', '2026-05-24 10:46:17'),
(2, 2, 'Case Assigned To You', 'Case MCL/2026/0001 has been assigned to you.', 'info', 1, 'cases/view.php?id=1', '2026-05-24 10:46:17'),
(3, 3, 'Payment Recorded', 'A payment of ₦7,500.00 has been recorded for case MCL/2026/0001. Receipt: RCP-20260524-828DBE.', 'success', 1, 'cases/view.php?id=1', '2026-05-24 10:48:40'),
(4, 3, 'Hearing Scheduled', 'A hearing for case MCL/2026/0001 has been scheduled for 30 May 2026.', 'info', 1, 'cases/view.php?id=1', '2026-05-24 10:50:45'),
(5, 3, 'Case Status Updated', 'Your case MCL/2026/0001 status changed to ACTIVE.', 'info', 1, 'cases/view.php?id=1', '2026-05-24 10:55:34'),
(6, 3, 'Case Status Updated', 'Your case MCL/2026/0001 status changed to ACTIVE.', 'info', 0, 'cases/view.php?id=1', '2026-05-25 16:34:54'),
(7, 3, 'Case Status Updated', 'Your case MCL/2026/0001 status changed to ACTIVE.', 'info', 0, 'cases/view.php?id=1', '2026-05-25 16:35:04'),
(8, 3, 'Case Status Updated', 'Your case MCL/2026/0001 status changed to ACTIVE.', 'info', 0, 'cases/view.php?id=1', '2026-05-25 16:35:59'),
(9, 3, 'Case Status Updated', 'Your case MCL/2026/0001 status changed to ACTIVE.', 'info', 0, 'cases/view.php?id=1', '2026-05-25 16:38:35');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `case_id` int(11) NOT NULL,
  `payer_name` varchar(100) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_date` date NOT NULL,
  `payment_method` enum('cash','bank_transfer','online','cheque') DEFAULT 'cash',
  `receipt_number` varchar(50) DEFAULT NULL,
  `bank_name` varchar(100) DEFAULT NULL,
  `transaction_ref` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('pending','confirmed','rejected') NOT NULL DEFAULT 'pending',
  `processed_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `case_id`, `payer_name`, `amount`, `payment_date`, `payment_method`, `receipt_number`, `bank_name`, `transaction_ref`, `description`, `status`, `processed_by`, `created_at`, `updated_at`) VALUES
(1, 1, 'Aliyu', 7500.00, '2026-05-24', 'bank_transfer', 'RCP-20260524-828DBE', 'GT Bank', '', 'Case Payment fee', 'confirmed', 3, '2026-05-24 10:48:40', '2026-05-24 10:51:51');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `updated_at`) VALUES
(1, 'court_name', 'Magistrate Court Lafia', '2026-05-24 09:48:22'),
(2, 'court_address', 'Court House, Commercial Avenue, Lafia, Nasarawa State, Nigeria.', '2026-05-25 16:25:12'),
(3, 'court_phone', '+234-800-000-0000', '2026-05-24 09:48:22'),
(4, 'court_email', 'info@magistratelafia.gov.ng', '2026-05-24 09:48:22'),
(5, 'filing_fee_civil', '5000', '2026-05-24 09:48:22'),
(6, 'filing_fee_criminal', '3000', '2026-05-24 09:48:22'),
(7, 'filing_fee_family', '2000', '2026-05-24 09:48:22'),
(8, 'filing_fee_commercial', '10000', '2026-05-24 09:48:22'),
(9, 'filing_fee_land', '7500', '2026-05-24 09:48:22'),
(10, 'filing_fee_other', '2500', '2026-05-24 09:48:22'),
(11, 'maintenance_mode', '0', '2026-05-24 09:48:22'),
(12, 'case_number_prefix', 'MCL', '2026-05-24 09:48:22');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('admin','judge','registrar','lawyer','public') NOT NULL DEFAULT 'public',
  `bar_number` varchar(50) DEFAULT NULL COMMENT 'For lawyers only',
  `address` text DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `status` enum('active','inactive','suspended') NOT NULL DEFAULT 'active',
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `phone`, `role`, `bar_number`, `address`, `gender`, `status`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'Court Administrator', 'admin@magistratelafia.gov.ng', '$2y$10$7fF9evbCjei/tX/s/mHHgOVGaMgtsEOnqZDYV.CTAxoEgV.xn0Lwm', '08012345678', 'admin', '', 'Naibawa Tsakiya', NULL, 'active', '2026-07-07 21:35:24', '2026-05-24 09:49:10', '2026-07-07 20:35:24'),
(2, 'Hon. Justice Abubakar Musa', 'judge@magistratelafia.gov.ng', '$2y$10$oit5LmtTLmKsv/5f4MjfcO5W61KXezuYzPNJDzqsL2sKjN37aFjI2', '08023456789', 'judge', NULL, NULL, NULL, 'active', '2026-07-07 21:36:39', '2026-05-24 09:49:10', '2026-07-07 20:36:39'),
(3, 'Mr. Ibrahim Sule', 'registrar@magistratelafia.gov.ng', '$2y$10$Weif5i.atLOaRce0ZRzyzOfqHzXY1MzfH/pJuB6H8g6dbFWCD2vPm', '08034567890', 'registrar', '', '', NULL, 'active', '2026-05-25 17:40:32', '2026-05-24 09:49:10', '2026-05-25 16:42:24'),
(4, 'Barr. Amina Yusuf', 'lawyer@magistratelafia.gov.ng', '$2y$10$3c7aWCFNXJnBguXQvR/6TOaYYgHhr0EfNo/d5C7/j3e6o9tlzRVlq', '08045678901', 'lawyer', '', '', NULL, 'active', '2026-05-25 17:42:49', '2026-05-24 09:49:11', '2026-05-25 16:42:49');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cases`
--
ALTER TABLE `cases`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `case_number` (`case_number`),
  ADD KEY `filed_by` (`filed_by`),
  ADD KEY `assigned_judge` (`assigned_judge`),
  ADD KEY `assigned_registrar` (`assigned_registrar`);

--
-- Indexes for table `case_documents`
--
ALTER TABLE `case_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `case_id` (`case_id`),
  ADD KEY `uploaded_by` (`uploaded_by`);

--
-- Indexes for table `case_updates`
--
ALTER TABLE `case_updates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `case_id` (`case_id`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indexes for table `hearings`
--
ALTER TABLE `hearings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `case_id` (`case_id`),
  ADD KEY `presiding_judge` (`presiding_judge`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `receipt_number` (`receipt_number`),
  ADD KEY `case_id` (`case_id`),
  ADD KEY `processed_by` (`processed_by`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cases`
--
ALTER TABLE `cases`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `case_documents`
--
ALTER TABLE `case_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `case_updates`
--
ALTER TABLE `case_updates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `hearings`
--
ALTER TABLE `hearings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=73;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cases`
--
ALTER TABLE `cases`
  ADD CONSTRAINT `cases_ibfk_1` FOREIGN KEY (`filed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `cases_ibfk_2` FOREIGN KEY (`assigned_judge`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `cases_ibfk_3` FOREIGN KEY (`assigned_registrar`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `case_documents`
--
ALTER TABLE `case_documents`
  ADD CONSTRAINT `case_documents_ibfk_1` FOREIGN KEY (`case_id`) REFERENCES `cases` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `case_documents_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `case_updates`
--
ALTER TABLE `case_updates`
  ADD CONSTRAINT `case_updates_ibfk_1` FOREIGN KEY (`case_id`) REFERENCES `cases` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `case_updates_ibfk_2` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `hearings`
--
ALTER TABLE `hearings`
  ADD CONSTRAINT `hearings_ibfk_1` FOREIGN KEY (`case_id`) REFERENCES `cases` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `hearings_ibfk_2` FOREIGN KEY (`presiding_judge`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `hearings_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`case_id`) REFERENCES `cases` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
