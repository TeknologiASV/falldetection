-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Dec 23, 2026 at 01:22 PM
-- Server version: 12.3.4-MariaDB-log
-- PHP Version: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `u782565293_fall_detection`
--

-- --------------------------------------------------------

--
-- Table structure for table `devices`
--

CREATE TABLE `devices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `device_name` varchar(100) NOT NULL,
  `connect_device_id` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Registered fall detection Raspberry Pi devices';

--
-- Dumping data for table `devices`
--

INSERT INTO `devices` (`id`, `device_name`, `connect_device_id`, `is_active`, `created_at`) VALUES
(1, 'fall-detection-pi1', 'f046fc29-2330-4ab8-9481-b1eb493b16be', 1, '2026-12-23 07:35:07'),
(2, 'fall-detection-pi2', '5f446eb1-6dcc-4002-9a54-fc975971c5d3', 1, '2026-12-23 07:35:07'),
(3, 'fall-detection-pi3', 'f638950e-8414-492c-b409-b4e23fb61294', 1, '2026-12-23 07:35:07');

-- --------------------------------------------------------

--
-- Table structure for table `fall`
--

CREATE TABLE `fall` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `Date` datetime NOT NULL,
  `Fall` tinyint(1) NOT NULL,
  `Device` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Fall detection events written by the radar processing application';

-- --------------------------------------------------------

--
-- Table structure for table `fall_alarms`
--

CREATE TABLE `fall_alarms` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `event_uuid` char(36) NOT NULL,
  `device_name` varchar(100) NOT NULL,
  `alarm_type` varchar(50) NOT NULL DEFAULT 'fall_detected',
  `detected_at` datetime NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `attempt_count` int(11) NOT NULL DEFAULT 0,
  `last_error` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `processed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pointCloud`
--

CREATE TABLE `pointCloud` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `Date` datetime NOT NULL,
  `x_point` double NOT NULL,
  `y_point` double NOT NULL,
  `z_point` double NOT NULL,
  `Device` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Cartesian point samples emitted by the point cloud polling process';

--
-- Dumping data for table `pointCloud`
--

INSERT INTO `pointCloud` (`id`, `Date`, `x_point`, `y_point`, `z_point`, `Device`) VALUES
(1, '2026-12-23 18:17:10', -0.21637561094059826, 1.0289527601790018, 0.32877244290452656, 'fall-detection-pi1'),
(2, '2026-12-23 18:17:12', 0.28755159794112256, 3.3268796141377566, 1.1509280407231939, 'fall-detection-pi1'),
(3, '2026-12-23 18:17:14', 0.053401882254246524, 1.1020333433373286, 0.44453084042026214, 'fall-detection-pi1'),
(4, '2026-12-23 18:17:16', -0.047520266471888846, 1.0536739006072287, 0.3949297486176595, 'fall-detection-pi1'),
(5, '2026-12-23 18:17:18', 0.028418320987883102, 1.2142933781447574, 0.452731630797341, 'fall-detection-pi1'),
(6, '2026-12-23 18:17:20', 0.5605484324814031, 1.6790069048331913, 0.5107265852304248, 'fall-detection-pi1'),
(7, '2026-12-23 18:17:22', 0.47002627867551805, 1.9990430108157076, 0.16056063008651483, 'fall-detection-pi1'),
(8, '2026-12-23 18:17:24', 0.3082764394955833, 3.2435678764069764, 1.1347885833669578, 'fall-detection-pi1'),
(9, '2026-12-23 18:17:26', 0.1389744680478767, 3.2727189649061854, 1.1178959758418692, 'fall-detection-pi1'),
(10, '2026-12-23 18:17:29', 0.48156808966488024, 1.8059217150868925, 0.23766211293966075, 'fall-detection-pi1'),
(11, '2026-12-23 18:17:31', 0.5257379090717751, 1.2441979511352972, 0.3651825768137266, 'fall-detection-pi1'),
(12, '2026-12-23 18:17:33', 0.3247775929041002, 3.223673580716851, 1.0413165390043138, 'fall-detection-pi1'),
(13, '2026-12-23 18:17:35', 0.7522464498317978, 1.7304182948458844, 0.3489123187414207, 'fall-detection-pi1'),
(14, '2026-12-23 18:17:37', 0.28913287303736807, 3.0874192790392634, 1.1918870780832465, 'fall-detection-pi1'),
(15, '2026-12-23 18:17:39', 0.2416816041520846, 3.155992482461771, 1.1943999094842317, 'fall-detection-pi1'),
(16, '2026-12-23 18:17:42', 0.8410192285039616, 2.331355509582788, 0.3160289875458994, 'fall-detection-pi1'),
(17, '2026-12-23 21:04:50', 0.8300200629554699, 1.8018251489815953, 0.14368643067088058, 'fall-detection-pi3'),
(18, '2026-12-23 21:04:54', -0.028315753141196488, 2.2251970352797774, 0.5652594527559194, 'fall-detection-pi3'),
(19, '2026-12-23 21:04:56', -0.335882228973062, 4.211045090005083, 1.1404267070485483, 'fall-detection-pi3'),
(20, '2026-12-23 21:04:57', -0.3228609674326729, 4.372628716370902, 0.7580583436163334, 'fall-detection-pi3'),
(21, '2026-12-23 21:04:57', 0.8300200629554699, 1.8018251489815953, 0.14368643067088058, 'fall-detection-pi2'),
(22, '2026-12-23 21:04:59', 1.2239423283511859, 1.9229034742398012, 0.7998518017623457, 'fall-detection-pi3'),
(23, '2026-12-23 21:05:01', -0.5332125641230605, 2.0665924330773597, -0.5555567127863631, 'fall-detection-pi3'),
(24, '2026-12-23 21:05:01', 1.52442367089072, 1.252377662562774, -0.5018474241745784, 'fall-detection-pi2'),
(25, '2026-12-23 21:05:03', -0.4254995846396538, 2.3047670405851797, 0.8528571153059277, 'fall-detection-pi3'),
(26, '2026-12-23 21:05:03', -0.5963391715945793, 2.1838895023872467, 0.5037311866598889, 'fall-detection-pi2'),
(27, '2026-12-23 21:05:05', -0.33258930323124497, 0.18548601923054323, 0.161319160901269, 'fall-detection-pi3'),
(28, '2026-12-23 21:05:05', -1.2732241511569193, 1.6513429854951254, -0.5379861111621176, 'fall-detection-pi2'),
(29, '2026-12-23 21:05:06', 0.8709709615333813, 2.1121381756376065, -0.58874061503858, 'fall-detection-pi3'),
(30, '2026-12-23 21:05:07', -0.216714408275088, 2.0370430785132587, 0.7306147898490402, 'fall-detection-pi2'),
(31, '2026-12-23 21:05:08', -0.5826927888492104, 2.033876126511427, 0.699916867479723, 'fall-detection-pi3'),
(32, '2026-12-23 21:05:10', 0.34458785800610875, 2.0473514296349093, -0.5344914442514827, 'fall-detection-pi3');

-- --------------------------------------------------------

--
-- Table structure for table `step`
--

CREATE TABLE `step` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `Date` datetime NOT NULL,
  `step` int(11) NOT NULL,
  `Device` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Step count estimates written by step_process.py';

--
-- Dumping data for table `step`
--

INSERT INTO `step` (`id`, `Date`, `step`, `Device`) VALUES
(1, '2026-12-23 18:17:13', 7, 'fall-detection-pi1'),
(2, '2026-12-23 18:17:16', 1, 'fall-detection-pi1'),
(3, '2026-12-23 18:17:19', 2, 'fall-detection-pi1'),
(4, '2026-12-23 18:17:22', 4, 'fall-detection-pi1'),
(5, '2026-12-23 18:17:25', 1, 'fall-detection-pi1'),
(6, '2026-12-23 18:17:30', 4, 'fall-detection-pi1'),
(7, '2026-12-23 18:17:32', 9, 'fall-detection-pi1'),
(8, '2026-12-23 18:17:35', 3, 'fall-detection-pi1'),
(9, '2026-12-23 18:17:37', 1, 'fall-detection-pi1'),
(10, '2026-12-23 18:17:40', 1, 'fall-detection-pi1'),
(11, '2026-12-23 18:17:42', 1, 'fall-detection-pi1'),
(12, '2026-12-23 21:04:57', 23, 'fall-detection-pi3'),
(13, '2026-12-23 21:05:04', 14, 'fall-detection-pi2'),
(14, '2026-12-23 21:05:04', 10, 'fall-detection-pi3');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `devices`
--
ALTER TABLE `devices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_devices_device_name` (`device_name`);

--
-- Indexes for table `fall`
--
ALTER TABLE `fall`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_fall_date` (`Date`),
  ADD KEY `idx_fall_device_date` (`Device`,`Date`);

--
-- Indexes for table `fall_alarms`
--
ALTER TABLE `fall_alarms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_event_uuid` (`event_uuid`),
  ADD KEY `idx_status_created` (`status`,`created_at`),
  ADD KEY `idx_device_detected` (`device_name`,`detected_at`);

--
-- Indexes for table `pointCloud`
--
ALTER TABLE `pointCloud`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pointcloud_date` (`Date`),
  ADD KEY `idx_pointcloud_device_date` (`Device`,`Date`);

--
-- Indexes for table `step`
--
ALTER TABLE `step`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_step_date` (`Date`),
  ADD KEY `idx_step_device_date` (`Device`,`Date`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `devices`
--
ALTER TABLE `devices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `fall`
--
ALTER TABLE `fall`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fall_alarms`
--
ALTER TABLE `fall_alarms`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pointCloud`
--
ALTER TABLE `pointCloud`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `step`
--
ALTER TABLE `step`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
