-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 08, 2026 at 03:04 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `pc_you_connect`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(80) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `created_at`) VALUES
(1, 2, 'login', 'Student logged in', '::1', '2026-10-08 07:35:41'),
(2, 2, 'logout', 'Campus User signed out', '::1', '2026-10-08 07:35:44'),
(3, 1, 'login', 'Admin logged in', '::1', '2026-10-08 07:35:51'),
(4, 1, 'logout', 'Admin User signed out', '::1', '2026-10-08 08:00:14'),
(5, 2, 'login', 'Student logged in', '::1', '2026-10-08 08:00:19'),
(6, 2, 'logout', 'Campus User signed out', '::1', '2026-10-08 08:00:22'),
(7, 1, 'login', 'Admin logged in', '::1', '2026-10-08 08:00:28'),
(8, 1, 'logout', 'Admin User signed out', '::1', '2026-10-08 08:14:23'),
(9, 2, 'login', 'Student logged in', '::1', '2026-10-08 08:14:27'),
(10, 2, 'logout', 'Campus User signed out', '::1', '2026-10-08 08:14:39'),
(11, 1, 'login', 'Admin logged in', '::1', '2026-10-08 08:14:45'),
(12, 1, 'logout', 'Admin User signed out', '::1', '2026-10-08 08:49:21'),
(13, 2, 'login', 'Student logged in', '::1', '2026-10-08 08:49:30'),
(14, 2, 'logout', 'Campus User signed out', '::1', '2026-10-08 08:55:41'),
(15, 1, 'login', 'Admin logged in', '::1', '2026-10-08 08:55:46'),
(16, 1, 'ann_delete', '#1', '::1', '2026-10-08 08:55:51'),
(17, 1, 'ann_delete', '#4', '::1', '2026-10-08 08:56:22'),
(18, 1, 'logout', 'Admin User signed out', '::1', '2026-10-08 08:56:28'),
(19, 2, 'login', 'Student logged in', '::1', '2026-10-08 08:56:34'),
(20, 2, 'logout', 'Campus User signed out', '::1', '2026-10-08 08:56:43'),
(21, 1, 'login', 'Admin logged in', '::1', '2026-10-08 08:56:49'),
(22, 1, 'logout', 'Admin User signed out', '::1', '2026-10-08 09:08:04'),
(23, 1, 'login', 'Admin logged in', '::1', '2026-10-08 09:08:13'),
(24, 1, 'logout', 'Admin User signed out', '::1', '2026-10-08 09:12:03'),
(25, 2, 'login', 'Student logged in', '::1', '2026-10-08 09:12:11'),
(26, 2, 'logout', 'Campus User signed out', '::1', '2026-10-08 09:13:05'),
(27, 1, 'login', 'Admin logged in', '::1', '2026-10-08 09:13:12'),
(28, 1, 'logout', 'Admin User signed out', '::1', '2026-10-08 10:10:18'),
(29, 1, 'login', 'Admin logged in', '::1', '2026-10-08 10:10:55'),
(30, 1, 'logout', 'Admin User signed out', '::1', '2026-10-08 10:10:56'),
(31, 1, 'login', 'Admin logged in', '::1', '2026-10-08 10:24:54'),
(32, 1, 'logout', 'Admin User signed out', '::1', '2026-10-08 10:24:57'),
(33, 1, 'login', 'Admin logged in', '::1', '2026-10-08 11:20:35'),
(34, 1, 'login', 'Admin logged in', '::1', '2026-10-08 12:03:24'),
(35, 1, 'logout', 'Admin User signed out', '::1', '2026-10-08 12:06:28'),
(36, 2, 'login', 'Student logged in', '::1', '2026-10-08 12:06:34'),
(37, 2, 'logout', 'Campus User signed out', '::1', '2026-10-08 12:06:45'),
(38, 1, 'login', 'Admin logged in', '::1', '2026-10-08 12:26:05'),
(39, 1, 'logout', 'Admin User signed out', '::1', '2026-10-08 12:27:44'),
(40, 1, 'login', 'Admin logged in', '::1', '2026-10-08 12:28:22'),
(41, 1, 'logout', 'Admin User signed out', '::1', '2026-10-08 12:32:24'),
(42, 1, 'login', 'Admin logged in', '::1', '2026-10-08 12:33:27'),
(43, 1, 'logout', 'Admin User signed out', '::1', '2026-10-08 12:41:06'),
(44, 1, 'login', 'Admin logged in', '::1', '2026-10-08 12:41:15');

-- --------------------------------------------------------

