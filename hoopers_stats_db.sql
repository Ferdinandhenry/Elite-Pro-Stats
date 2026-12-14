-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 08, 2026 at 12:51 PM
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
-- Database: `hoopers_stats_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `matches`
--

CREATE TABLE `matches` (
  `match_id` int(11) NOT NULL,
  `tournament_id` int(11) NOT NULL,
  `venue_id` int(11) NOT NULL,
  `recorded_by` int(11) NOT NULL,
  `home_team_id` int(11) NOT NULL,
  `away_team_id` int(11) NOT NULL,
  `match_date` datetime NOT NULL,
  `home_score` int(11) NOT NULL DEFAULT 0 CHECK (`home_score` >= 0),
  `away_score` int(11) NOT NULL DEFAULT 0 CHECK (`away_score` >= 0),
  `match_status` varchar(20) NOT NULL DEFAULT 'SCHEDULED' CHECK (`match_status` in ('SCHEDULED','LIVE','FINAL'))
) ;

--
-- Dumping data for table `matches`
--

INSERT INTO `matches` (`match_id`, `tournament_id`, `venue_id`, `recorded_by`, `home_team_id`, `away_team_id`, `match_date`, `home_score`, `away_score`, `match_status`) VALUES
(1, 1, 1, 1, 2, 6, '2026-12-01 18:00:00', 88, 82, 'FINAL'),
(2, 1, 1, 1, 3, 6, '2026-12-03 19:00:00', 86, 81, 'FINAL'),
(3, 1, 1, 1, 1, 5, '2026-12-05 19:30:00', 91, 84, 'FINAL'),
(4, 1, 1, 1, 2, 1, '2026-12-09 19:00:00', 0, 0, 'SCHEDULED'),
(5, 1, 1, 1, 3, 4, '2026-12-09 21:00:00', 0, 0, 'SCHEDULED'),
(6, 1, 1, 1, 5, 4, '2026-12-10 19:30:00', 0, 0, 'SCHEDULED'),
(7, 1, 1, 1, 6, 2, '2026-12-10 21:30:00', 0, 0, 'SCHEDULED'),
(8, 1, 1, 1, 4, 1, '2026-12-12 18:30:00', 0, 0, 'SCHEDULED'),
(9, 1, 1, 1, 5, 2, '2026-12-12 20:30:00', 0, 0, 'SCHEDULED'),
(10, 1, 1, 1, 3, 6, '2026-12-13 19:00:00', 0, 0, 'SCHEDULED');

-- --------------------------------------------------------

--
-- Table structure for table `players`
--

CREATE TABLE `players` (
  `player_id` int(11) NOT NULL,
  `team_id` int(11) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `jersey_number` tinyint(4) NOT NULL CHECK (`jersey_number` between 0 and 99),
  `position` varchar(10) NOT NULL CHECK (`position` in ('G','F','C','G-F','F-C')),
  `height_cm` smallint(5) UNSIGNED NOT NULL DEFAULT 182,
  `photo_url` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `players`
--

INSERT INTO `players` (`player_id`, `team_id`, `full_name`, `jersey_number`, `position`, `height_cm`, `photo_url`) VALUES
(1, 1, 'I Ketut Agus Sila W', 1, 'G', 178, NULL),
(2, 1, 'Xavier Rachel Naufal U.', 2, 'G', 177, NULL),
(3, 1, 'Sean Jason Nathan Kilapong', 4, 'G', 179, NULL),
(4, 1, 'Mikail Nathan Muryawan', 5, 'G-F', 184, NULL),
(5, 1, 'Jatayu Adyaksa N', 6, 'F', 187, NULL),
(6, 1, 'Hengky Lala\'ar', 7, 'G-F', 183, NULL),
(7, 1, 'I Gusti Ngurah Kade Adi P', 9, 'F', 188, NULL),
(8, 1, 'Muhamad Haikal Malik', 10, 'G-F', 185, NULL),
(9, 1, 'Simson Kromsian', 11, 'F-C', 191, NULL),
(10, 1, 'Gablin Yomato Tobing', 12, 'F', 189, NULL),
(11, 1, 'Jordan Marcelino Darma', 14, 'G-F', 184, NULL),
(12, 1, 'Zaky Al Hakim', 15, 'F', 188, NULL),
(13, 1, 'Torraya Pongtuluran', 16, 'F-C', 192, NULL),
(14, 1, 'Terry Gora Admaja', 17, 'F', 187, NULL),
(15, 1, 'I Made Rayxelvio Irawan', 18, 'C', 195, NULL),
(16, 2, 'I Nyoman Aldo Dharma Y.', 0, 'G', 178, NULL),
(17, 2, 'Muhammad Daiva Farrell A.', 1, 'G', 177, NULL),
(18, 2, 'Yorghi Rizki Fahrezy', 2, 'G', 176, NULL),
(19, 2, 'Nyoman Panjy Yundra K.', 3, 'G', 179, NULL),
(20, 2, 'Frederick Chang', 5, 'G-F', 183, NULL),
(21, 2, 'Elang Satria Rajendra D.', 6, 'F', 187, NULL),
(22, 2, 'Efro Endi Jordi Hale', 8, 'F', 188, NULL),
(23, 2, 'Kenas Lebtinneo', 9, 'G-F', 184, NULL),
(24, 2, 'Altitan Ylmaar Dantjie', 10, 'F', 189, NULL),
(25, 2, 'Kennie Elbert Kristanto', 11, 'G', 177, NULL),
(26, 2, 'Chandra Wijaya', 12, 'F-C', 192, NULL),
(27, 2, 'Yogie Putra Darmawan', 13, 'F', 188, NULL),
(28, 2, 'Cobie Khae Jennings', 15, 'G', 180, NULL),
(29, 2, 'Sakha Perwira Ramadhan D.', 16, 'F', 186, NULL),
(30, 2, 'Louis Auglens Magpal', 17, 'F-C', 191, NULL),
(31, 2, 'Sean Arya Dauhiong', 27, 'G-F', 184, NULL),
(32, 2, 'Arthur Vadel Krisma Putra', 35, 'C', 195, NULL),
(33, 3, 'Adante Daud Alghifari', 0, 'G', 178, NULL),
(34, 3, 'Rafiqi Ghazali Gultom', 1, 'G', 179, NULL),
(35, 3, 'Fakhri Putra Afrinaldi', 2, 'G', 177, NULL),
(36, 3, 'Hosea Yedija Setiawan', 4, 'G-F', 184, NULL),
(37, 3, 'Hugo Arya Ramadhina', 5, 'G', 180, NULL),
(38, 3, 'Muhammad Haikal Wibisono', 7, 'G-F', 183, NULL),
(39, 3, 'Sharkeenan Mahindrarta', 8, 'F', 187, NULL),
(40, 3, 'Argya Hazel Bachtiar', 9, 'G-F', 185, NULL),
(41, 3, 'Nathanael Bonardo S.', 10, 'F', 188, NULL),
(42, 3, 'Khairan Putra Deas', 11, 'F', 189, NULL),
(43, 3, 'Bryant Citraraharja M.', 13, 'F-C', 191, NULL),
(44, 3, 'Fachri Fairuz Ghaffaar', 14, 'G-F', 184, NULL),
(45, 3, 'Ryansean Bastian Gunawan', 20, 'F-C', 192, NULL),
(46, 3, 'I Nyoman Bagus Bhaskara', 21, 'C', 195, NULL),
(47, 4, 'Halmaheranno Aprianto L.', 0, 'G', 178, NULL),
(48, 4, 'Arsya Athalla H.', 1, 'G', 177, NULL),
(49, 4, 'Rasya Octo Kurnia', 3, 'G-F', 183, NULL),
(50, 4, 'Mukhammad Alimun Khakim', 7, 'G-F', 184, NULL),
(51, 4, 'Irza Sumual', 8, 'F', 187, NULL),
(52, 4, 'Adrian Ang', 10, 'G', 179, NULL),
(53, 4, 'Aditya Prema Arief', 12, 'F', 188, NULL),
(54, 4, 'Fiqih Marwa Hidayat', 13, 'G-F', 185, NULL),
(55, 4, 'Raffi Akbar', 15, 'F', 189, NULL),
(56, 4, 'Mohammed Kahfi Rizal', 18, 'F-C', 191, NULL),
(57, 4, 'Hafiza Ratasyah Elghifari', 22, 'F', 188, NULL),
(58, 4, 'Muhammad Habib Abiyyi', 25, 'F-C', 192, NULL),
(59, 4, 'Taj Maharamadis Sehan', 28, 'F', 187, NULL),
(60, 4, 'Marvel Putra Dewanto', 29, 'C', 195, NULL),
(61, 4, 'Jonathan Karsten H. P.', 35, 'F-C', 193, NULL),
(62, 4, 'Rex Maxmilian Untu', 55, 'C', 197, NULL),
(63, 4, 'Jonathan Leandro', 88, 'C', 196, NULL),
(64, 5, 'Abraham Adolof Awarawi', 1, 'G', 178, NULL),
(65, 5, 'Hutapea Fidel Castro M.', 2, 'G', 177, NULL),
(66, 5, 'Jehosaphat Alexander B.', 3, 'G-F', 183, NULL),
(67, 5, 'Ahmad Rizky Aulia Rahman', 4, 'G', 179, NULL),
(68, 5, 'Muhammad Fatih Ramadhan', 5, 'G-F', 184, NULL),
(69, 5, 'M Aulia Rafasha', 6, 'F', 187, NULL),
(70, 5, 'Agieniel Sesya Arvieno', 7, 'G-F', 185, NULL),
(71, 5, 'Hizkia Samuel Kondjol', 8, 'F', 188, NULL),
(72, 5, 'Darries Junaidi', 9, 'F', 188, NULL),
(73, 5, 'Jeraldo Jamie Pradipta', 10, 'G-F', 184, NULL),
(74, 5, 'Gede Krishna Mayuda P.', 11, 'F', 189, NULL),
(75, 5, 'Alexander Pangestu Al B.', 16, 'F-C', 191, NULL),
(76, 5, 'Sabrian Hernandito N.', 18, 'F', 187, NULL),
(77, 5, 'Samuel Kafiar', 19, 'F-C', 192, NULL),
(78, 5, 'Gerald Haikal Nababan', 21, 'C', 194, NULL),
(79, 5, 'Jhonatan Fernand', 77, 'C', 196, NULL),
(80, 5, 'Muhammad Azka Hibrizi S.', 93, 'F-C', 193, NULL),
(81, 6, 'Tan Evan Roos', 0, 'G', 178, NULL),
(82, 6, 'Fachrie Abhyasa', 1, 'G', 177, NULL),
(83, 6, 'Revan Surya Winatha', 2, 'G-F', 183, NULL),
(84, 6, 'Benjamin Archie Prasada', 3, 'G', 179, NULL),
(85, 6, 'I Gusti Bagus Hariraja K.', 5, 'G-F', 184, NULL),
(86, 6, 'Ida Bagus Pradnya A. W.', 7, 'F', 187, NULL),
(87, 6, 'Aurel Revalino', 8, 'G-F', 185, NULL),
(88, 6, 'Macxquel Rehan T.', 9, 'F', 188, NULL),
(89, 6, 'Dylan Wilbert Pranoto', 11, 'G', 180, NULL),
(90, 6, 'Aidan Alfred Midon De S.', 12, 'F', 189, NULL),
(91, 6, 'Daniel Tigor Hasudungan S.', 13, 'F-C', 191, NULL),
(92, 6, 'Aji Dipayasa', 14, 'G-F', 184, NULL),
(93, 6, 'Rivaldo Yauwry', 15, 'F', 188, NULL),
(94, 6, 'I Gede Bidiseka Sughania D.', 26, 'F-C', 192, NULL),
(95, 6, 'Louis Surya Dinata', 29, 'F', 187, NULL),
(96, 6, 'Danu Satria Fajar A.', 30, 'C', 195, NULL),
(97, 6, 'Anthonio Andreas R.', 32, 'C', 196, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `player_match_stats`
--

CREATE TABLE `player_match_stats` (
  `stat_id` int(11) NOT NULL,
  `match_id` int(11) NOT NULL,
  `player_id` int(11) NOT NULL,
  `minutes_played` tinyint(4) NOT NULL DEFAULT 0 CHECK (`minutes_played` between 0 and 60),
  `points` smallint(6) NOT NULL DEFAULT 0 CHECK (`points` >= 0),
  `rebounds` smallint(6) NOT NULL DEFAULT 0 CHECK (`rebounds` >= 0),
  `assists` smallint(6) NOT NULL DEFAULT 0 CHECK (`assists` >= 0),
  `steals` smallint(6) NOT NULL DEFAULT 0 CHECK (`steals` >= 0),
  `blocks` smallint(6) NOT NULL DEFAULT 0 CHECK (`blocks` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `player_match_stats`
--

INSERT INTO `player_match_stats` (`stat_id`, `match_id`, `player_id`, `minutes_played`, `points`, `rebounds`, `assists`, `steals`, `blocks`) VALUES
(1, 1, 16, 34, 26, 6, 8, 2, 1),
(2, 1, 20, 31, 18, 7, 2, 1, 0),
(3, 1, 83, 32, 21, 5, 6, 2, 0),
(4, 1, 84, 25, 15, 3, 5, 2, 0),
(5, 2, 33, 32, 22, 4, 7, 2, 0),
(6, 2, 34, 26, 16, 3, 5, 2, 0),
(7, 2, 83, 33, 20, 4, 6, 1, 1),
(8, 2, 84, 26, 14, 3, 5, 2, 0),
(9, 3, 1, 32, 23, 5, 6, 2, 0),
(10, 3, 2, 26, 17, 4, 5, 1, 0),
(11, 3, 49, 32, 20, 4, 6, 1, 0),
(12, 3, 50, 25, 15, 3, 4, 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `teams`
--

CREATE TABLE `teams` (
  `team_id` int(11) NOT NULL,
  `team_code` varchar(10) NOT NULL,
  `team_name` varchar(100) NOT NULL,
  `home_city` varchar(80) NOT NULL,
  `primary_color` varchar(20) NOT NULL DEFAULT '#1d4ed8'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teams`
--

INSERT INTO `teams` (`team_id`, `team_code`, `team_name`, `home_city`, `primary_color`) VALUES
(1, 'MVP', 'MVP Basketball', 'Jakarta', '#1d4ed8'),
(2, 'DWU', 'Dewa United Banten Elite', 'Banten', '#111827'),
(3, 'GOJ', 'Go Jakarta', 'Jakarta', '#ea580c'),
(4, 'HTJ', 'Hangtuah Jakarta', 'Jakarta', '#b91c1c'),
(5, 'SWB', 'Satya Wacana Buzzer', 'Salatiga', '#0f766e'),
(6, 'CLS', 'BBM CLS Knights', 'Surabaya', '#581c87');

-- --------------------------------------------------------

--
-- Table structure for table `tournaments`
--

CREATE TABLE `tournaments` (
  `tournament_id` int(11) NOT NULL,
  `tournament_name` varchar(120) NOT NULL,
  `season_year` smallint(6) NOT NULL CHECK (`season_year` >= 2020),
  `status` varchar(20) NOT NULL DEFAULT 'ACTIVE' CHECK (`status` in ('DRAFT','ACTIVE','FINISHED'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tournaments`
--

INSERT INTO `tournaments` (`tournament_id`, `tournament_name`, `season_year`, `status`) VALUES
(1, 'Elite Pro Championship', 2026, 'ACTIVE');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'user' CHECK (`role` in ('admin','user')),
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `full_name`, `role`, `created_at`) VALUES
(1, 'admin_epc', 'Admin EPC', 'admin', '2026-12-07 15:07:26'),
(2, 'viewer_demo', 'Operator EPC', 'user', '2026-12-07 15:07:26');

-- --------------------------------------------------------

--
-- Table structure for table `venues`
--

CREATE TABLE `venues` (
  `venue_id` int(11) NOT NULL,
  `venue_name` varchar(120) NOT NULL,
  `city` varchar(80) NOT NULL,
  `capacity` int(11) NOT NULL DEFAULT 3500 CHECK (`capacity` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `venues`
--

INSERT INTO `venues` (`venue_id`, `venue_name`, `city`, `capacity`) VALUES
(1, 'Dewa United Arena', 'Tangerang', 3500);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `matches`
--
ALTER TABLE `matches`
  ADD PRIMARY KEY (`match_id`),
  ADD KEY `fk_matches_tournament` (`tournament_id`),
  ADD KEY `fk_matches_venue` (`venue_id`),
  ADD KEY `fk_matches_user` (`recorded_by`),
  ADD KEY `fk_matches_home` (`home_team_id`),
  ADD KEY `fk_matches_away` (`away_team_id`);

--
-- Indexes for table `players`
--
ALTER TABLE `players`
  ADD PRIMARY KEY (`player_id`),
  ADD UNIQUE KEY `uq_team_jersey` (`team_id`,`jersey_number`);

--
-- Indexes for table `player_match_stats`
--
ALTER TABLE `player_match_stats`
  ADD PRIMARY KEY (`stat_id`),
  ADD UNIQUE KEY `uq_match_player` (`match_id`,`player_id`),
  ADD KEY `fk_pms_player` (`player_id`);

--
-- Indexes for table `teams`
--
ALTER TABLE `teams`
  ADD PRIMARY KEY (`team_id`),
  ADD UNIQUE KEY `team_code` (`team_code`),
  ADD UNIQUE KEY `team_name` (`team_name`);

--
-- Indexes for table `tournaments`
--
ALTER TABLE `tournaments`
  ADD PRIMARY KEY (`tournament_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `venues`
--
ALTER TABLE `venues`
  ADD PRIMARY KEY (`venue_id`),
  ADD UNIQUE KEY `venue_name` (`venue_name`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `matches`
--
ALTER TABLE `matches`
  MODIFY `match_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `players`
--
ALTER TABLE `players`
  MODIFY `player_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=98;

--
-- AUTO_INCREMENT for table `player_match_stats`
--
ALTER TABLE `player_match_stats`
  MODIFY `stat_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `teams`
--
ALTER TABLE `teams`
  MODIFY `team_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `tournaments`
--
ALTER TABLE `tournaments`
  MODIFY `tournament_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `venues`
--
ALTER TABLE `venues`
  MODIFY `venue_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `matches`
--
ALTER TABLE `matches`
  ADD CONSTRAINT `fk_matches_away` FOREIGN KEY (`away_team_id`) REFERENCES `teams` (`team_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_matches_home` FOREIGN KEY (`home_team_id`) REFERENCES `teams` (`team_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_matches_tournament` FOREIGN KEY (`tournament_id`) REFERENCES `tournaments` (`tournament_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_matches_user` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_matches_venue` FOREIGN KEY (`venue_id`) REFERENCES `venues` (`venue_id`) ON UPDATE CASCADE;

--
-- Constraints for table `players`
--
ALTER TABLE `players`
  ADD CONSTRAINT `fk_players_team` FOREIGN KEY (`team_id`) REFERENCES `teams` (`team_id`) ON UPDATE CASCADE;

--
-- Constraints for table `player_match_stats`
--
ALTER TABLE `player_match_stats`
  ADD CONSTRAINT `fk_pms_match` FOREIGN KEY (`match_id`) REFERENCES `matches` (`match_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pms_player` FOREIGN KEY (`player_id`) REFERENCES `players` (`player_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
