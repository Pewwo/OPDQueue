-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 22, 2026 at 05:36 AM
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
-- Database: `hospital_queue`
--

-- --------------------------------------------------------

--
-- Table structure for table `clinics`
--

CREATE TABLE `clinics` (
  `id` int(11) NOT NULL,
  `clinic_number` varchar(50) NOT NULL,
  `ip_address` varchar(50) DEFAULT NULL,
  `is_archived` tinyint(1) DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `clinics`
--

INSERT INTO `clinics` (`id`, `clinic_number`, `ip_address`, `is_archived`) VALUES
(1, 'Clinic 1', '192.168.1.19', 0),
(2, 'Clinic 2', '10.0.25.247', 0),
(3, 'Clinic 3', NULL, 0),
(4, 'Clinic 4', NULL, 0),
(5, 'Clinic 5', NULL, 0),
(6, 'HMO', NULL, 0),
(7, 'Registration', NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `clinic_status`
--

CREATE TABLE `clinic_status` (
  `clinic_id` int(11) NOT NULL,
  `status` varchar(20) DEFAULT 'vacant',
  `current_queue_id` int(11) DEFAULT NULL,
  `last_called` int(11) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `clinic_status`
--

INSERT INTO `clinic_status` (`clinic_id`, `status`, `current_queue_id`, `last_called`) VALUES
(1, 'vacant', NULL, 1778433442),
(2, 'serving', 32, 1779243486),
(3, 'vacant', NULL, NULL),
(4, 'vacant', NULL, NULL),
(5, 'vacant', NULL, NULL),
(6, 'vacant', NULL, NULL),
(7, 'vacant', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `doctors`
--

CREATE TABLE `doctors` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `current_clinic_id` int(11) DEFAULT NULL,
  `is_archived` tinyint(1) DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `doctors`
--

INSERT INTO `doctors` (`id`, `name`, `current_clinic_id`, `is_archived`) VALUES
(4, 'Skyline REG', NULL, 0),
(2, 'Dr. JUZTINE TEJADA', NULL, 0),
(3, 'Skyline Kiosk', NULL, 0),
(5, 'Dr. Marlon Morada', 2, 0);

-- --------------------------------------------------------

--
-- Table structure for table `queues`
--

CREATE TABLE `queues` (
  `id` int(11) NOT NULL,
  `queue_number` int(11) NOT NULL,
  `patient_name` varchar(100) NOT NULL,
  `doctor_id` int(11) DEFAULT NULL,
  `clinic_id` int(11) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'waiting',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `queues`
--

INSERT INTO `queues` (`id`, `queue_number`, `patient_name`, `doctor_id`, `clinic_id`, `status`, `created_at`) VALUES
(1, 1, 'Senior/PWD Patient', 2, 1, 'skipped', '2026-05-09 03:52:14'),
(2, 1, 'OB GYNE Patient', NULL, NULL, 'done', '2026-05-10 13:50:33'),
(3, 2, 'Pedia Patient', 2, 1, 'skipped', '2026-05-10 13:54:49'),
(4, 3, 'Senior/PWD Patient', NULL, NULL, 'skipped', '2026-05-10 13:54:51'),
(5, 4, 'Walk-in Patient', NULL, NULL, 'noshow', '2026-05-10 13:54:53'),
(6, 5, 'Walk-in Patient', 2, 1, 'clinic_noshow', '2026-05-10 13:54:55'),
(7, 6, 'Walk-in Patient', 2, 1, 'skipped', '2026-05-10 13:54:57'),
(8, 7, 'Senior/PWD Patient', 2, 1, 'done', '2026-05-10 15:12:21'),
(9, 8, 'Walk-in Patient', NULL, NULL, 'waiting', '2026-05-10 15:12:23'),
(10, 9, 'Pedia Patient', 2, 1, 'skipped', '2026-05-10 15:12:25'),
(11, 10, 'OB GYNE Patient', NULL, NULL, 'skipped', '2026-05-10 15:12:27'),
(12, 1, 'Senior/PWD Patient', 2, 1, 'done', '2026-05-10 16:01:30'),
(13, 2, 'Walk-in Patient', 2, 1, 'done', '2026-05-10 16:01:32'),
(14, 3, 'OB GYNE Patient', 2, 1, 'noshow', '2026-05-10 16:01:33'),
(15, 4, 'Pedia Patient', NULL, NULL, 'done', '2026-05-10 16:01:35'),
(16, 5, 'Walk-in Patient', 2, 1, 'done', '2026-05-10 16:01:37'),
(17, 6, 'Senior/PWD Patient', 2, 1, 'done', '2026-05-10 16:01:39'),
(18, 7, 'Senior/PWD Patient', 2, 1, 'clinic_noshow', '2026-05-10 16:27:23'),
(19, 8, 'Walk-in Patient', 2, 1, 'done', '2026-05-10 16:27:25'),
(20, 9, 'OB GYNE Patient', NULL, NULL, 'skipped', '2026-05-10 16:27:26'),
(21, 10, 'Pedia Patient', 2, 1, 'done', '2026-05-10 16:27:28'),
(22, 11, 'OB GYNE Patient', NULL, NULL, 'noshow', '2026-05-10 16:27:29'),
(23, 12, 'Walk-in Patient', NULL, NULL, 'skipped', '2026-05-10 16:27:31'),
(24, 13, 'Walk-in Patient', NULL, NULL, 'done', '2026-05-10 16:27:32'),
(25, 14, 'Senior/PWD Patient', 2, 1, 'done', '2026-05-10 16:27:33'),
(26, 15, 'Senior/PWD Patient', 2, 1, 'clinic_noshow', '2026-05-10 16:27:34'),
(27, 16, 'Senior/PWD Patient', 2, 1, 'done', '2026-05-10 16:27:36'),
(28, 17, 'Senior/PWD Patient', 2, 1, 'done', '2026-05-10 17:10:23'),
(29, 1, 'Senior/PWD Patient', NULL, NULL, 'noshow', '2026-05-20 02:07:02'),
(30, 2, 'Walk-in Patient', NULL, NULL, 'waiting', '2026-05-20 02:07:06'),
(31, 3, 'Pedia Patient', 5, 2, 'clinic_noshow', '2026-05-20 02:07:20'),
(32, 4, 'OB GYNE Patient', 5, 2, 'serving', '2026-05-20 02:07:25');

-- --------------------------------------------------------

--
-- Table structure for table `reception_calls`
--

CREATE TABLE `reception_calls` (
  `id` int(11) NOT NULL DEFAULT 1,
  `queue_number` int(11) DEFAULT NULL,
  `patient_type` varchar(50) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reception_calls`
--

INSERT INTO `reception_calls` (`id`, `queue_number`, `patient_type`, `updated_at`) VALUES
(1, 4, 'OB GYNE PATIENT', '2026-05-20 02:16:09');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL,
  `relation_id` int(11) DEFAULT NULL,
  `is_archived` tinyint(1) DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `relation_id`, `is_archived`) VALUES
(1, 'admin', '$2y$12$pQVE.FRdnVAnR6Qo.DMAgeK/DbuiRCiM1X5RtUToBk458IgHbBze.', 'admin', NULL, 0),
(6, 'Marlon', '$2y$12$Q4PEIbOZlGxLk2MpM1p7euDXuzvC0aKPRLg/6hvsFR9zu/nRAX4EO', 'doctor', 5, 0),
(3, 'TINE', '$2y$12$gWH2i8w3cJscdP6Fj426ducHK2K8l65gDzmpwZed4IYIDqYTgOtt.', 'doctor', 2, 0),
(4, 'Kiosk', '$2y$12$sGKJ/od6OeLvJe/2OkSA2uJgsgEjys55fxzNjJlHZkMLoUeiEinr6', 'kiosk', 3, 0),
(5, 'REG', '$2y$12$jvNqcOR0e1yCUSO5UCcP6.I9WdfVC5fdGXFeyAaSKJzU81im4es4q', 'receptionist', 4, 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `clinics`
--
ALTER TABLE `clinics`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `clinic_status`
--
ALTER TABLE `clinic_status`
  ADD PRIMARY KEY (`clinic_id`);

--
-- Indexes for table `doctors`
--
ALTER TABLE `doctors`
  ADD PRIMARY KEY (`id`),
  ADD KEY `current_clinic_id` (`current_clinic_id`);

--
-- Indexes for table `queues`
--
ALTER TABLE `queues`
  ADD PRIMARY KEY (`id`),
  ADD KEY `doctor_id` (`doctor_id`),
  ADD KEY `clinic_id` (`clinic_id`);

--
-- Indexes for table `reception_calls`
--
ALTER TABLE `reception_calls`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `clinics`
--
ALTER TABLE `clinics`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `doctors`
--
ALTER TABLE `doctors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `queues`
--
ALTER TABLE `queues`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
