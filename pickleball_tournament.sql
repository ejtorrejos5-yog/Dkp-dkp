-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 28, 2026 at 11:35 AM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `pickleball_tournament`
--

-- --------------------------------------------------------

--
-- Table structure for table `brackets`
--

CREATE TABLE `brackets` (
  `id` int(11) NOT NULL,
  `name` varchar(10) NOT NULL,
  `game_limit` int(11) DEFAULT 10,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `brackets`
--

INSERT INTO `brackets` (`id`, `name`, `game_limit`, `created_at`) VALUES
(1, 'A', 0, '2026-11-26 05:27:06'),
(2, 'B', 0, '2026-11-26 05:27:06'),
(3, 'C', 0, '2026-11-26 05:27:06'),
(4, 'D', 0, '2026-11-26 05:27:06');

-- --------------------------------------------------------

--
-- Table structure for table `category_status`
--

CREATE TABLE `category_status` (
  `category` varchar(30) NOT NULL,
  `status` enum('active','ended') DEFAULT 'active',
  `ended_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `category_status`
--

INSERT INTO `category_status` (`category`, `status`, `ended_at`) VALUES
('mens_doubles', 'active', NULL),
('mixed_doubles', 'active', NULL),
('womens_doubles', 'active', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `courts`
--

CREATE TABLE `courts` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `status` enum('available','in_use','maintenance') DEFAULT 'available',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `bracket_id` int(11) DEFAULT NULL,
  `current_match_id` int(11) DEFAULT NULL,
  `current_playoff_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `courts`
--

INSERT INTO `courts` (`id`, `name`, `status`, `created_at`, `bracket_id`, `current_match_id`, `current_playoff_id`, `user_id`) VALUES
(8, '1', 'available', '2026-11-27 16:07:22', 1, NULL, NULL, 1),
(9, '2', 'available', '2026-11-27 16:07:26', 2, NULL, NULL, 1),
(10, '3', 'available', '2026-11-27 16:07:31', 3, NULL, NULL, 1),
(11, '4', 'available', '2026-11-27 16:07:35', 4, NULL, NULL, 1);

-- --------------------------------------------------------

--
-- Table structure for table `matches`
--

CREATE TABLE `matches` (
  `id` int(11) NOT NULL,
  `bracket_id` int(11) NOT NULL,
  `court_id` int(11) DEFAULT NULL,
  `team1_id` int(11) NOT NULL,
  `team2_id` int(11) NOT NULL,
  `team1_score` int(11) DEFAULT NULL,
  `team2_score` int(11) DEFAULT NULL,
  `status` enum('pending','in_progress','completed') DEFAULT 'pending',
  `played_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `category` varchar(30) NOT NULL DEFAULT 'mens_doubles',
  `user_id` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `past_tournaments`
--

CREATE TABLE `past_tournaments` (
  `id` int(11) NOT NULL,
  `category` varchar(30) NOT NULL,
  `category_label` varchar(50) NOT NULL,
  `champion` varchar(150) DEFAULT NULL,
  `silver` varchar(150) DEFAULT NULL,
  `bronze` varchar(150) DEFAULT NULL,
  `total_matches` int(11) DEFAULT 0,
  `summary_json` longtext NOT NULL,
  `ended_at` timestamp NULL DEFAULT current_timestamp(),
  `user_id` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `past_tournaments`
--

INSERT INTO `past_tournaments` (`id`, `category`, `category_label`, `champion`, `silver`, `bronze`, `total_matches`, `summary_json`, `ended_at`, `user_id`) VALUES
(1, 'mixed_doubles', 'Mixed Doubles', 'fjjnj / hfjkhsjkf', 'dldll / ddsds', 'djkjdhkjd / lkdkldjld', 22, '{\"podium\":{\"gold\":{\"team_id\":41,\"team_name\":\"fjjnj \\/ hfjkhsjkf\"},\"silver\":{\"team_id\":50,\"team_name\":\"dldll \\/ ddsds\"},\"bronze\":{\"team_id\":53,\"team_name\":\"djkjdhkjd \\/ lkdkldjld\"}},\"standings\":[{\"team_id\":54,\"team_name\":\"vnfjn \\/ KFNNF\",\"bracket_name\":\"A\",\"games_played\":0,\"wins\":0,\"losses\":0,\"points_for\":\"0\",\"points_against\":\"0\",\"point_diff\":0},{\"team_id\":55,\"team_name\":\"DJNLF \\/ KFNKF\",\"bracket_name\":\"A\",\"games_played\":0,\"wins\":0,\"losses\":0,\"points_for\":\"0\",\"points_against\":\"0\",\"point_diff\":0},{\"team_id\":46,\"team_name\":\"bfbdkjb \\/ nkjnjkj\",\"bracket_name\":\"B\",\"games_played\":3,\"wins\":2,\"losses\":1,\"points_for\":\"31\",\"points_against\":\"21\",\"point_diff\":10},{\"team_id\":45,\"team_name\":\"fjj \\/ jfjnln\",\"bracket_name\":\"B\",\"games_played\":3,\"wins\":2,\"losses\":1,\"points_for\":\"23\",\"points_against\":\"20\",\"point_diff\":3},{\"team_id\":49,\"team_name\":\"fjnkjfb \\/ jnfkjbfkj\",\"bracket_name\":\"C\",\"games_played\":1,\"wins\":1,\"losses\":0,\"points_for\":\"11\",\"points_against\":\"2\",\"point_diff\":9},{\"team_id\":50,\"team_name\":\"dldll \\/ ddsds\",\"bracket_name\":\"C\",\"games_played\":1,\"wins\":0,\"losses\":1,\"points_for\":\"2\",\"points_against\":\"11\",\"point_diff\":-9},{\"team_id\":52,\"team_name\":\"djbkd \\/ hkjdkjd\",\"bracket_name\":\"D\",\"games_played\":1,\"wins\":1,\"losses\":0,\"points_for\":\"11\",\"points_against\":\"2\",\"point_diff\":9},{\"team_id\":53,\"team_name\":\"djkjdhkjd \\/ lkdkldjld\",\"bracket_name\":\"D\",\"games_played\":1,\"wins\":0,\"losses\":1,\"points_for\":\"2\",\"points_against\":\"11\",\"point_diff\":-9}],\"playoffs\":[{\"id\":25,\"round\":\"quarterfinals\",\"match_number\":1,\"team1_id\":41,\"team2_id\":45,\"team1_seed\":\"A1\",\"team2_seed\":\"B2\",\"team1_score\":11,\"team2_score\":5,\"winner_team_id\":41,\"court_id\":8,\"status\":\"completed\",\"played_at\":\"2026-11-28 00:18:35\",\"created_at\":\"2026-11-28 00:12:44\",\"category\":\"mixed_doubles\",\"user_id\":1,\"team1_name\":\"fjjnj \\/ hfjkhsjkf\",\"team2_name\":\"fjj \\/ jfjnln\",\"winner_name\":\"fjjnj \\/ hfjkhsjkf\",\"court_name\":\"1\"},{\"id\":26,\"round\":\"quarterfinals\",\"match_number\":2,\"team1_id\":49,\"team2_id\":53,\"team1_seed\":\"C1\",\"team2_seed\":\"D2\",\"team1_score\":2,\"team2_score\":11,\"winner_team_id\":53,\"court_id\":9,\"status\":\"completed\",\"played_at\":\"2026-11-28 00:16:29\",\"created_at\":\"2026-11-28 00:12:44\",\"category\":\"mixed_doubles\",\"user_id\":1,\"team1_name\":\"fjnkjfb \\/ jnfkjbfkj\",\"team2_name\":\"djkjdhkjd \\/ lkdkldjld\",\"winner_name\":\"djkjdhkjd \\/ lkdkldjld\",\"court_name\":\"2\"},{\"id\":27,\"round\":\"quarterfinals\",\"match_number\":3,\"team1_id\":46,\"team2_id\":43,\"team1_seed\":\"B1\",\"team2_seed\":\"A2\",\"team1_score\":11,\"team2_score\":5,\"winner_team_id\":46,\"court_id\":10,\"status\":\"completed\",\"played_at\":\"2026-11-28 00:16:38\",\"created_at\":\"2026-11-28 00:12:44\",\"category\":\"mixed_doubles\",\"user_id\":1,\"team1_name\":\"bfbdkjb \\/ nkjnjkj\",\"team2_name\":\"fbkbfkjb \\/ nfjnnf\",\"winner_name\":\"bfbdkjb \\/ nkjnjkj\",\"court_name\":\"3\"},{\"id\":28,\"round\":\"quarterfinals\",\"match_number\":4,\"team1_id\":52,\"team2_id\":50,\"team1_seed\":\"D1\",\"team2_seed\":\"C2\",\"team1_score\":5,\"team2_score\":11,\"winner_team_id\":50,\"court_id\":11,\"status\":\"completed\",\"played_at\":\"2026-11-28 00:16:48\",\"created_at\":\"2026-11-28 00:12:44\",\"category\":\"mixed_doubles\",\"user_id\":1,\"team1_name\":\"djbkd \\/ hkjdkjd\",\"team2_name\":\"dldll \\/ ddsds\",\"winner_name\":\"dldll \\/ ddsds\",\"court_name\":\"4\"},{\"id\":29,\"round\":\"semifinals\",\"match_number\":1,\"team1_id\":41,\"team2_id\":53,\"team1_seed\":\"W-QF1\",\"team2_seed\":\"W-QF2\",\"team1_score\":11,\"team2_score\":5,\"winner_team_id\":41,\"court_id\":null,\"status\":\"completed\",\"played_at\":\"2026-11-28 00:24:47\",\"created_at\":\"2026-11-28 00:12:44\",\"category\":\"mixed_doubles\",\"user_id\":1,\"team1_name\":\"fjjnj \\/ hfjkhsjkf\",\"team2_name\":\"djkjdhkjd \\/ lkdkldjld\",\"winner_name\":\"fjjnj \\/ hfjkhsjkf\",\"court_name\":null},{\"id\":30,\"round\":\"semifinals\",\"match_number\":2,\"team1_id\":46,\"team2_id\":50,\"team1_seed\":\"W-QF3\",\"team2_seed\":\"W-QF4\",\"team1_score\":5,\"team2_score\":11,\"winner_team_id\":50,\"court_id\":null,\"status\":\"completed\",\"played_at\":\"2026-11-28 00:24:55\",\"created_at\":\"2026-11-28 00:12:44\",\"category\":\"mixed_doubles\",\"user_id\":1,\"team1_name\":\"bfbdkjb \\/ nkjnjkj\",\"team2_name\":\"dldll \\/ ddsds\",\"winner_name\":\"dldll \\/ ddsds\",\"court_name\":null},{\"id\":31,\"round\":\"finals\",\"match_number\":1,\"team1_id\":41,\"team2_id\":50,\"team1_seed\":\"W-SF1\",\"team2_seed\":\"W-SF2\",\"team1_score\":11,\"team2_score\":5,\"winner_team_id\":41,\"court_id\":null,\"status\":\"completed\",\"played_at\":\"2026-11-28 00:25:16\",\"created_at\":\"2026-11-28 00:12:44\",\"category\":\"mixed_doubles\",\"user_id\":1,\"team1_name\":\"fjjnj \\/ hfjkhsjkf\",\"team2_name\":\"dldll \\/ ddsds\",\"winner_name\":\"fjjnj \\/ hfjkhsjkf\",\"court_name\":null},{\"id\":32,\"round\":\"third_place\",\"match_number\":1,\"team1_id\":53,\"team2_id\":46,\"team1_seed\":\"L-SF1\",\"team2_seed\":\"L-SF2\",\"team1_score\":11,\"team2_score\":5,\"winner_team_id\":53,\"court_id\":null,\"status\":\"completed\",\"played_at\":\"2026-11-28 00:25:25\",\"created_at\":\"2026-11-28 00:12:44\",\"category\":\"mixed_doubles\",\"user_id\":1,\"team1_name\":\"djkjdhkjd \\/ lkdkldjld\",\"team2_name\":\"bfbdkjb \\/ nkjnjkj\",\"winner_name\":\"djkjdhkjd \\/ lkdkldjld\",\"court_name\":null}],\"history\":[{\"id\":95,\"bracket_id\":2,\"court_id\":9,\"team1_id\":45,\"team2_id\":48,\"team1_score\":1,\"team2_score\":11,\"status\":\"completed\",\"played_at\":\"2026-11-28 00:15:34\",\"created_at\":\"2026-11-28 00:08:15\",\"category\":\"mixed_doubles\",\"user_id\":1,\"team1_name\":\"fjj \\/ jfjnln\",\"team2_name\":\"fjklfb \\/ mfkfml\",\"bracket_name\":\"B\",\"court_name\":\"2\"},{\"id\":96,\"bracket_id\":2,\"court_id\":9,\"team1_id\":46,\"team2_id\":47,\"team1_score\":11,\"team2_score\":5,\"status\":\"completed\",\"played_at\":\"2026-11-28 00:15:14\",\"created_at\":\"2026-11-28 00:08:15\",\"category\":\"mixed_doubles\",\"user_id\":1,\"team1_name\":\"bfbdkjb \\/ nkjnjkj\",\"team2_name\":\"fbkbkfbk \\/ fnnfl\",\"bracket_name\":\"B\",\"court_name\":\"2\"},{\"id\":93,\"bracket_id\":2,\"court_id\":9,\"team1_id\":45,\"team2_id\":46,\"team1_score\":11,\"team2_score\":5,\"status\":\"completed\",\"played_at\":\"2026-11-28 00:15:01\",\"created_at\":\"2026-11-28 00:08:15\",\"category\":\"mixed_doubles\",\"user_id\":1,\"team1_name\":\"fjj \\/ jfjnln\",\"team2_name\":\"bfbdkjb \\/ nkjnjkj\",\"bracket_name\":\"B\",\"court_name\":\"2\"},{\"id\":91,\"bracket_id\":1,\"court_id\":8,\"team1_id\":42,\"team2_id\":44,\"team1_score\":4,\"team2_score\":11,\"status\":\"completed\",\"played_at\":\"2026-11-28 00:14:52\",\"created_at\":\"2026-11-27 23:52:23\",\"category\":\"mixed_doubles\",\"user_id\":1,\"team1_name\":\"hvfhbfb \\/ bjfbkjbj\",\"team2_name\":\"fnjks3fkjnk \\/ fjhfjl\",\"bracket_name\":\"A\",\"court_name\":\"1\"},{\"id\":88,\"bracket_id\":1,\"court_id\":8,\"team1_id\":41,\"team2_id\":43,\"team1_score\":15,\"team2_score\":5,\"status\":\"completed\",\"played_at\":\"2026-11-28 00:12:00\",\"created_at\":\"2026-11-27 23:52:23\",\"category\":\"mixed_doubles\",\"user_id\":1,\"team1_name\":\"fjjnj \\/ hfjkhsjkf\",\"team2_name\":\"fbkbfkjb \\/ nfjnnf\",\"bracket_name\":\"A\",\"court_name\":\"1\"},{\"id\":97,\"bracket_id\":2,\"court_id\":9,\"team1_id\":46,\"team2_id\":48,\"team1_score\":15,\"team2_score\":5,\"status\":\"completed\",\"played_at\":\"2026-11-28 00:11:48\",\"created_at\":\"2026-11-28 00:08:15\",\"category\":\"mixed_doubles\",\"user_id\":1,\"team1_name\":\"bfbdkjb \\/ nkjnjkj\",\"team2_name\":\"fjklfb \\/ mfkfml\",\"bracket_name\":\"B\",\"court_name\":\"2\"},{\"id\":94,\"bracket_id\":2,\"court_id\":9,\"team1_id\":45,\"team2_id\":47,\"team1_score\":11,\"team2_score\":4,\"status\":\"completed\",\"played_at\":\"2026-11-28 00:11:31\",\"created_at\":\"2026-11-28 00:08:15\",\"category\":\"mixed_doubles\",\"user_id\":1,\"team1_name\":\"fjj \\/ jfjnln\",\"team2_name\":\"fbkbkfbk \\/ fnnfl\",\"bracket_name\":\"B\",\"court_name\":\"2\"},{\"id\":92,\"bracket_id\":1,\"court_id\":8,\"team1_id\":43,\"team2_id\":44,\"team1_score\":11,\"team2_score\":4,\"status\":\"completed\",\"played_at\":\"2026-11-28 00:11:18\",\"created_at\":\"2026-11-27 23:52:23\",\"category\":\"mixed_doubles\",\"user_id\":1,\"team1_name\":\"fbkbfkjb \\/ nfjnnf\",\"team2_name\":\"fnjks3fkjnk \\/ fjhfjl\",\"bracket_name\":\"A\",\"court_name\":\"1\"},{\"id\":98,\"bracket_id\":2,\"court_id\":9,\"team1_id\":47,\"team2_id\":48,\"team1_score\":11,\"team2_score\":2,\"status\":\"completed\",\"played_at\":\"2026-11-28 00:11:12\",\"created_at\":\"2026-11-28 00:08:15\",\"category\":\"mixed_doubles\",\"user_id\":1,\"team1_name\":\"fbkbkfbk \\/ fnnfl\",\"team2_name\":\"fjklfb \\/ mfkfml\",\"bracket_name\":\"B\",\"court_name\":\"2\"},{\"id\":99,\"bracket_id\":3,\"court_id\":10,\"team1_id\":49,\"team2_id\":50,\"team1_score\":11,\"team2_score\":2,\"status\":\"completed\",\"played_at\":\"2026-11-28 00:11:03\",\"created_at\":\"2026-11-28 00:10:27\",\"category\":\"mixed_doubles\",\"user_id\":1,\"team1_name\":\"fjnkjfb \\/ jnfkjbfkj\",\"team2_name\":\"dldll \\/ ddsds\",\"bracket_name\":\"C\",\"court_name\":\"3\"},{\"id\":100,\"bracket_id\":4,\"court_id\":11,\"team1_id\":52,\"team2_id\":53,\"team1_score\":11,\"team2_score\":2,\"status\":\"completed\",\"played_at\":\"2026-11-28 00:10:56\",\"created_at\":\"2026-11-28 00:10:31\",\"category\":\"mixed_doubles\",\"user_id\":1,\"team1_name\":\"djbkd \\/ hkjdkjd\",\"team2_name\":\"djkjdhkjd \\/ lkdkldjld\",\"bracket_name\":\"D\",\"court_name\":\"4\"},{\"id\":89,\"bracket_id\":1,\"court_id\":null,\"team1_id\":41,\"team2_id\":44,\"team1_score\":11,\"team2_score\":5,\"status\":\"completed\",\"played_at\":\"2026-11-27 23:55:10\",\"created_at\":\"2026-11-27 23:52:23\",\"category\":\"mixed_doubles\",\"user_id\":1,\"team1_name\":\"fjjnj \\/ hfjkhsjkf\",\"team2_name\":\"fnjks3fkjnk \\/ fjhfjl\",\"bracket_name\":\"A\",\"court_name\":null},{\"id\":90,\"bracket_id\":1,\"court_id\":null,\"team1_id\":42,\"team2_id\":43,\"team1_score\":5,\"team2_score\":11,\"status\":\"completed\",\"played_at\":\"2026-11-27 23:53:06\",\"created_at\":\"2026-11-27 23:52:23\",\"category\":\"mixed_doubles\",\"user_id\":1,\"team1_name\":\"hvfhbfb \\/ bjfbkjbj\",\"team2_name\":\"fbkbfkjb \\/ nfjnnf\",\"bracket_name\":\"A\",\"court_name\":null},{\"id\":87,\"bracket_id\":1,\"court_id\":null,\"team1_id\":41,\"team2_id\":42,\"team1_score\":15,\"team2_score\":5,\"status\":\"completed\",\"played_at\":\"2026-11-27 23:52:49\",\"created_at\":\"2026-11-27 23:52:23\",\"category\":\"mixed_doubles\",\"user_id\":1,\"team1_name\":\"fjjnj \\/ hfjkhsjkf\",\"team2_name\":\"hvfhbfb \\/ bjfbkjbj\",\"bracket_name\":\"A\",\"court_name\":null}]}', '2026-11-27 16:38:07', 1);

-- --------------------------------------------------------

--
-- Table structure for table `playoffs`
--

CREATE TABLE `playoffs` (
  `id` int(11) NOT NULL,
  `round` enum('quarterfinals','semifinals','finals','third_place') NOT NULL,
  `match_number` int(11) NOT NULL,
  `team1_id` int(11) DEFAULT NULL,
  `team2_id` int(11) DEFAULT NULL,
  `team1_seed` varchar(30) DEFAULT NULL,
  `team2_seed` varchar(30) DEFAULT NULL,
  `team1_score` int(11) DEFAULT NULL,
  `team2_score` int(11) DEFAULT NULL,
  `winner_team_id` int(11) DEFAULT NULL,
  `court_id` int(11) DEFAULT NULL,
  `status` enum('pending','in_progress','completed') DEFAULT 'pending',
  `played_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `category` varchar(30) NOT NULL DEFAULT 'mens_doubles',
  `user_id` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `teams`
--

CREATE TABLE `teams` (
  `id` int(11) NOT NULL,
  `bracket_id` int(11) NOT NULL,
  `player1` varchar(100) NOT NULL,
  `player2` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `category` varchar(30) NOT NULL DEFAULT 'mens_doubles',
  `is_checked_out` tinyint(1) NOT NULL DEFAULT 0,
  `checked_out_at` timestamp NULL DEFAULT NULL,
  `user_id` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `username` varchar(60) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` varchar(30) DEFAULT 'organizer',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `username`, `password_hash`, `role`, `created_at`) VALUES
(1, 'ej', 'torrejos', '$2y$12$niPUXw9NBt4RL5isS3kAnu8N6LlLU0mO77Nsb3l63wB/g7Khw0j/S', 'organizer', '2026-11-27 16:29:10'),
(2, 'sheane', 'hersheane', '$2y$12$TpO1nE2dDztZq.6TMsKcFuOT5mxGxe897w/Cf/8eteWx2Dp1HVVNm', 'organizer', '2026-11-27 16:29:36'),
(3, 'System Admin', 'admin', '$2y$12$rUAWwGQ0dzYvK1jBJv7KcuGMrwZ5iChmB8Dc4Z4ufKMvuOmDmgrOS', 'admin', '2026-11-27 16:35:01');

-- --------------------------------------------------------

--
-- Table structure for table `user_category_status`
--

CREATE TABLE `user_category_status` (
  `user_id` int(11) NOT NULL,
  `category` varchar(30) NOT NULL,
  `status` enum('active','ended') DEFAULT 'active',
  `ended_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_category_status`
--

INSERT INTO `user_category_status` (`user_id`, `category`, `status`, `ended_at`) VALUES
(1, 'mixed_doubles', 'active', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `brackets`
--
ALTER TABLE `brackets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `category_status`
--
ALTER TABLE `category_status`
  ADD PRIMARY KEY (`category`);

--
-- Indexes for table `courts`
--
ALTER TABLE `courts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_court_bracket` (`bracket_id`),
  ADD KEY `fk_court_match` (`current_match_id`),
  ADD KEY `fk_court_playoff` (`current_playoff_id`);

--
-- Indexes for table `matches`
--
ALTER TABLE `matches`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bracket_id` (`bracket_id`),
  ADD KEY `court_id` (`court_id`),
  ADD KEY `team1_id` (`team1_id`),
  ADD KEY `team2_id` (`team2_id`);

--
-- Indexes for table `past_tournaments`
--
ALTER TABLE `past_tournaments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `playoffs`
--
ALTER TABLE `playoffs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `team1_id` (`team1_id`),
  ADD KEY `team2_id` (`team2_id`),
  ADD KEY `winner_team_id` (`winner_team_id`),
  ADD KEY `court_id` (`court_id`);

--
-- Indexes for table `teams`
--
ALTER TABLE `teams`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bracket_id` (`bracket_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `user_category_status`
--
ALTER TABLE `user_category_status`
  ADD PRIMARY KEY (`user_id`,`category`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `brackets`
--
ALTER TABLE `brackets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1110;

--
-- AUTO_INCREMENT for table `courts`
--
ALTER TABLE `courts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `matches`
--
ALTER TABLE `matches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=101;

--
-- AUTO_INCREMENT for table `past_tournaments`
--
ALTER TABLE `past_tournaments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `playoffs`
--
ALTER TABLE `playoffs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `teams`
--
ALTER TABLE `teams`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `courts`
--
ALTER TABLE `courts`
  ADD CONSTRAINT `fk_court_bracket` FOREIGN KEY (`bracket_id`) REFERENCES `brackets` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_court_match` FOREIGN KEY (`current_match_id`) REFERENCES `matches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_court_playoff` FOREIGN KEY (`current_playoff_id`) REFERENCES `playoffs` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `matches`
--
ALTER TABLE `matches`
  ADD CONSTRAINT `matches_ibfk_1` FOREIGN KEY (`bracket_id`) REFERENCES `brackets` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `matches_ibfk_2` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `matches_ibfk_3` FOREIGN KEY (`team1_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `matches_ibfk_4` FOREIGN KEY (`team2_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `playoffs`
--
ALTER TABLE `playoffs`
  ADD CONSTRAINT `playoffs_ibfk_1` FOREIGN KEY (`team1_id`) REFERENCES `teams` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `playoffs_ibfk_2` FOREIGN KEY (`team2_id`) REFERENCES `teams` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `playoffs_ibfk_3` FOREIGN KEY (`winner_team_id`) REFERENCES `teams` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `playoffs_ibfk_4` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `teams`
--
ALTER TABLE `teams`
  ADD CONSTRAINT `teams_ibfk_1` FOREIGN KEY (`bracket_id`) REFERENCES `brackets` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
