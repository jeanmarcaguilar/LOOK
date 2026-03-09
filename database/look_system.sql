-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 09, 2026 at 12:12 PM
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
-- Database: `look_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `items`
--

CREATE TABLE `items` (
  `id` int(11) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `category` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `status` enum('lost','found','claimed') DEFAULT 'lost',
  `location_found` varchar(100) DEFAULT NULL,
  `owner_name` varchar(100) DEFAULT NULL,
  `owner_contact` varchar(20) DEFAULT NULL,
  `owner_email` varchar(100) DEFAULT NULL,
  `date_reported` timestamp NOT NULL DEFAULT current_timestamp(),
  `finder_id` int(11) DEFAULT NULL,
  `finder_name` varchar(100) DEFAULT NULL,
  `finder_contact` varchar(50) DEFAULT NULL,
  `finder_email` varchar(100) DEFAULT NULL,
  `owner_student_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `items`
--

INSERT INTO `items` (`id`, `item_name`, `category`, `description`, `image_path`, `status`, `location_found`, `owner_name`, `owner_contact`, `owner_email`, `date_reported`, `finder_id`, `finder_name`, `finder_contact`, `finder_email`, `owner_student_id`) VALUES
(4, 'MacBook Pro 14\"', 'Electronics', 'Space gray MacBook Pro 14\" with M2 chip, has \"John Smith\" sticker on cover. Last seen in computer lab.', 'uploads/1772384942_69a472ae2337f.jpg', 'claimed', 'Computer Lab 2', NULL, NULL, NULL, '2026-03-01 17:09:02', NULL, 'Jean Marc Aguilar', '097056677137', 'jeanmarcagilar829@gmail.com', NULL),
(5, 'Gold Necklace', 'Jewelry', '18k gold chain with small heart pendant, family heirloom. Very sentimental value.', NULL, 'claimed', 'Women\'s Restroom', NULL, NULL, NULL, '2026-03-01 17:11:00', NULL, 'dswdwdwdwd', '4645654645645', 'dawdawdawdawd@gmail.com', NULL),
(6, 'Blue Backpack', 'Clothing', 'Navy blue Jansport backpack with textbooks, notebooks, and calculator. Has keychain on zipper.', 'uploads/1772385138_69a473726103d.png', 'claimed', 'Lecture Hall A', NULL, NULL, NULL, '2026-03-01 17:12:18', NULL, 'Jean Marc Aguilar', '09705667137', 'jeanmarcaguilar829@gmail.com', NULL),
(7, 'Student ID Card', 'Documents', 'University ID card for Sarah Johnson, Computer Science major, 2025 batch.', 'uploads/1772385277_69a473fd9d817.png', 'claimed', 'Student Center', NULL, NULL, NULL, '2026-03-01 17:14:37', NULL, 'Jean Marc Aguilar', '09705667137', 'jeanmarcaguilar829@gmail.com', NULL),
(8, 'Wireless Earbuds', 'Electronics', 'AirPods Pro with white charging case, left earbud has small scratch. Serial number ends with 4X9.', 'uploads/1772385743_69a475cf8b11e.png', 'claimed', 'Gym', NULL, NULL, NULL, '2026-03-01 17:22:23', NULL, 'adadawdadwdwd', '1313123123123213', 'jadadadawdawda@gmail.com', NULL),
(9, 'Textbook - Calculus', 'Books', 'Calculus 3rd edition by James Stewart, has highlighting and notes throughout.', 'uploads/1772386447_69a4788fbeb1a.png', 'claimed', 'Math Building', NULL, NULL, NULL, '2026-03-01 17:34:07', NULL, 'adadwdawdadawdaw', '131231231232', 'jeanmarcaguillalr829@gmail.com', NULL),
(10, 'Prescription Glasses', 'Others', 'Black frame glasses with prescription lenses, -2.5 diopter. In black case with \"LensCrafters\" logo.', 'uploads/1772386551_69a478f7d2297.png', 'claimed', 'Library', NULL, NULL, NULL, '2026-03-01 17:35:51', NULL, 'dadwadawdawd', '131231231231232', 'adawdawdawdawdaw@gmail.com', NULL),
(11, 'Samsung Galaxy Watch', 'Electronics', 'Black Samsung Galaxy Watch 4, 44mm size, with black sport band. Needs charging.', NULL, 'lost', 'Sports Complex', NULL, NULL, NULL, '2024-01-05 11:15:00', NULL, NULL, NULL, NULL, NULL),
(13, 'USB Flash Drive', 'Electronics', '64GB SanDisk USB drive, blue color, contains important project files labeled \"CS490_Project\".', NULL, 'lost', 'Computer Lab 1', NULL, NULL, NULL, '2024-01-03 06:30:00', NULL, NULL, NULL, NULL, NULL),
(14, 'Diamond Ring', 'Jewelry', 'Silver ring with small diamond, engagement ring. Very important, reward offered.', NULL, 'lost', 'Dormitory', NULL, NULL, NULL, '2024-01-02 02:15:00', NULL, NULL, NULL, NULL, NULL),
(15, 'House Keys', 'Keys', 'Three house keys on silver keychain with small bell. Keys for apartment complex.', NULL, 'lost', 'Campus Shuttle', NULL, NULL, NULL, '2024-01-01 08:40:00', NULL, NULL, NULL, NULL, NULL),
(16, 'Laptop Charger', 'Electronics', 'Dell laptop charger, 65W, black color with blue tape on cable.', NULL, 'lost', 'Study Room 3', NULL, NULL, NULL, '2023-12-31 01:20:00', NULL, NULL, NULL, NULL, NULL),
(17, 'Winter Jacket', 'Clothing', 'Black North Face winter jacket, size Medium, has small tear on left sleeve.', NULL, 'lost', 'Bus Stop', NULL, NULL, NULL, '2023-12-30 10:10:00', NULL, NULL, NULL, NULL, NULL),
(18, 'Passport', 'Documents', 'US Passport, expires 2028, belongs to Michael Chen. Has travel stamps from Europe.', NULL, 'lost', 'International Office', NULL, NULL, NULL, '2023-12-29 03:45:00', NULL, NULL, NULL, NULL, NULL),
(19, 'iPad Air', 'Electronics', 'Space gray iPad Air 4th gen, 64GB WiFi, in Apple Smart Cover. Has \"Property of XYZ Corp\" engraving.', NULL, 'lost', 'Conference Room B', NULL, NULL, NULL, '2023-12-28 07:30:00', NULL, NULL, NULL, NULL, NULL),
(20, 'Bicycle Lock', 'Others', 'U-lock bicycle lock, silver color, keys missing. Brand \"Kryptonite\".', NULL, 'lost', 'Bike Rack', NULL, NULL, NULL, '2023-12-27 00:00:00', NULL, NULL, NULL, NULL, NULL),
(35, 'Iphone', 'ID Cards', 'it has an bts image back of the ID', 'uploads/1772384533_69a4711558520.png', 'claimed', 'Library', 'Jean Marc Aguilar', '09705667137', 'jeanmarcaguilar829@gmail.com', '2026-03-01 17:02:13', NULL, 'Jean Marc Aguilar', '09705667137', 'jeanmarcaguilar829@gmail.com', NULL),
(38, 'Wallet', 'Wallet/Purse', 'May condom sa loob', 'uploads/1772384117_69a46f75241d2.png', 'claimed', 'Cafeteria', NULL, NULL, NULL, '2026-03-01 16:55:17', NULL, 'Jean Marc Aguilar', '09705667137', 'jeanmarcaguilar829@gmail.com', NULL),
(40, 'Iphone 13', 'Electronics', 'Itim sya', 'uploads/1772387702_69a47d7603ff0.png', 'claimed', 'Cafeteria', 'Jean Marc Aguilar', '09705667137', 'jeanmarcaguilar829@gmail.com', '2026-03-01 17:55:02', NULL, 'Daniel James Aguilar', '09636219345', 'danieljamesaguilar@gmail.com', NULL),
(43, 'dawdawdawd', 'ID Cards', 'dadawdawdawdwadaw', 'uploads/items/1772388595_615710674_122114918235088782_3035461303885178164_n.jpg', 'found', 'dadawdawdawd', 'dadawdawdawdawd', '', 'jeanmarcaguilar829@gmail.com', '2026-03-01 18:10:23', NULL, 'Daniel James Aguilar', '09705667137', 'adawawdawdawd@gmaill.com', NULL),
(44, 'dwadadawdwad', 'Electronics', 'dadawdawdawdawd', NULL, 'found', 'awdawdawdwad', 'awdawdawdawd', '68687686', 'jeanmarcaguilar829@gmail.com', '2026-03-01 18:23:13', NULL, 'dadawdawdawd', '3123123123131', 'danieljames@gmail.com', NULL),
(45, 'iphone 13', 'Electronics', 'adadwdad', '', 'found', 'dadawdawdawd', NULL, NULL, NULL, '2026-03-01 21:31:32', NULL, 'Jean Marc Aguilar', '09636219345', 'jeanmarcaguilar829@gmail.com', NULL),
(48, 'Iphone', 'Electronics', 'dadawdawd', '', 'found', 'dawdwdawdawd', 'adadwadwad', '234234234324', 'jeanmaraguilar829@gmail.com', '2026-03-01 22:21:20', NULL, 'Jean Marc Aguilar', '09636219345', 'jeanmarcaguilar@gmail.com', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_target` varchar(100) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_target`, `message`, `is_read`, `created_at`) VALUES
(1, 'admin@look.com', 'New found item reported: \'Xiaomi\' by Stephanie Aguilar. Location: Library. Category: Electronics.', 1, '2026-03-01 04:38:42'),
(2, 'admin@look.com', 'New found item reported: \'Wallet\' by Jean Marc Aguilar. Location: Library. Category: Electronics.', 1, '2026-03-01 05:04:25'),
(3, 'admin@look.com', 'New found item reported: \'IPhone 16\' by Jean Marc Aguilar. Location: Library. Category: Electronics.', 1, '2026-03-01 05:15:45'),
(4, 'admin@look.com', 'Lost item found and updated: \'IPhone 16\' by Jean Marc Aguilar. Location: Library.', 1, '2026-03-01 05:28:12'),
(5, 'admin@look.com', 'Item claimed: \'IPhone 16\' by admin.', 1, '2026-03-01 05:59:17'),
(6, 'admin@look.com', 'Lost item found and updated: \'Wallet\' by Jean Marc Aguilar. Location: Cafeteria.', 1, '2026-03-01 06:54:53'),
(7, 'admin@look.com', 'Item claimed: \'Wallet\' by admin.', 1, '2026-03-01 06:55:29'),
(8, 'admin@look.com', 'Item claimed: \'Wallet\' by admin.', 1, '2026-03-01 06:55:35'),
(9, 'admin@look.com', 'Lost item found and updated: \'Bag\' by Jean Marc Aguilar. Location: Cafeteeria.', 1, '2026-03-01 10:36:24'),
(10, 'admin@look.com', 'Lost item found and updated: \'Leather Handbag\' by Jean Marc Aguilar. Location: Cafeteeria.', 1, '2026-03-01 10:36:27'),
(11, 'admin@look.com', 'Lost item found and updated: \'iPhone 13 Pro\' by Jean Marc Aguilar. Location: Library - Study Area.', 1, '2026-03-01 10:37:42'),
(12, 'admin@look.com', 'Item claimed: \'Bag\' by admin.', 1, '2026-03-01 10:38:28'),
(13, 'admin@look.com', 'Lost item found and updated: \'Silver Wallet\' by Jean Marc Aguilar. Location: Cafeteria.', 1, '2026-03-01 10:53:45'),
(14, 'admin@look.com', 'New found item reported: \'Silver Wallet\' by Jean Marc Aguilar. Location: Cafeteria. Category: Wallet/Purse.', 1, '2026-03-01 10:54:13'),
(15, 'admin@look.com', 'New found item reported: \'Silver Wallet\' by Jean Marc Aguilar. Location: Cafeteria. Category: Wallet/Purse.', 1, '2026-03-01 10:54:22'),
(16, 'admin@look.com', 'Lost item found and updated: \'Car Keys\' by Raina Aguilar. Location: Parking Lot B.', 1, '2026-03-01 10:59:30'),
(17, 'admin@look.com', 'New missing item reported: \'Iphone 13\' by Jean Marc Aguilar. Location: Library. Category: Electronics.', 1, '2026-03-01 16:44:03'),
(18, 'admin@look.com', 'New missing item reported: \'Wallet\' by Christian Bacay. Location: Cafeteria. Category: Wallet/Purse.', 1, '2026-03-01 16:50:36'),
(19, 'admin@look.com', 'Lost item found and updated: \'Wallet\' by Jean Marc Aguilar. Location: Cafeteria.', 1, '2026-03-01 16:55:12'),
(20, 'admin@look.com', 'New found item reported: \'Wallet\' by Jean Marc Aguilar. Location: Cafeteria. Category: Wallet/Purse.', 1, '2026-03-01 16:55:17'),
(21, 'admin@look.com', 'Item claimed: \'Wallet\' by admin.', 1, '2026-03-01 16:56:21'),
(22, 'admin@look.com', 'Lost item found and updated: \'Iphone\' by Jean Marc Aguilar. Location: Library.', 1, '2026-03-01 17:02:13'),
(23, 'admin@look.com', 'New found item reported: \'Iphone\' by Jean Marc Aguilar. Location: Library. Category: .', 1, '2026-03-01 17:02:20'),
(24, 'admin@look.com', 'Item claimed: \'Iphone\' by admin.', 1, '2026-03-01 17:03:10'),
(25, 'admin@look.com', 'Lost item found and updated: \'MacBook Pro 14\"\' by Jean Marc Aguilar. Location: Computer Lab 2.', 1, '2026-03-01 17:09:02'),
(26, 'admin@look.com', 'Lost item found and updated: \'Gold Necklace\' by dswdwdwdwd. Location: Women\'s Restroom.', 1, '2026-03-01 17:11:00'),
(27, 'admin@look.com', 'Lost item found and updated: \'Blue Backpack\' by Jean Marc Aguilar. Location: Lecture Hall A.', 1, '2026-03-01 17:12:18'),
(28, 'admin@look.com', 'Lost item found and updated: \'Student ID Card\' by Jean Marc Aguilar. Location: Student Center.', 1, '2026-03-01 17:14:37'),
(29, 'admin@look.com', 'Lost item found and updated: \'Wireless Earbuds\' by adadawdadwdwd. Location: Gym.', 1, '2026-03-01 17:22:23'),
(30, 'admin@look.com', 'Lost item found and updated: \'Textbook - Calculus\' by adadwdawdadawdaw. Location: Math Building.', 1, '2026-03-01 17:34:07'),
(31, 'admin@look.com', 'Item claimed: \'Textbook - Calculus\' by admin.', 1, '2026-03-01 17:34:52'),
(32, 'admin@look.com', 'Item claimed: \'Wireless Earbuds\' by admin.', 1, '2026-03-01 17:34:56'),
(33, 'admin@look.com', 'Item claimed: \'Student ID Card\' by admin.', 1, '2026-03-01 17:34:58'),
(34, 'admin@look.com', 'Item claimed: \'Blue Backpack\' by admin.', 1, '2026-03-01 17:35:03'),
(35, 'admin@look.com', 'Item claimed: \'Gold Necklace\' by admin.', 1, '2026-03-01 17:35:07'),
(36, 'admin@look.com', 'Item claimed: \'MacBook Pro 14\"\' by admin.', 1, '2026-03-01 17:35:10'),
(37, 'admin@look.com', 'Lost item found and updated: \'Prescription Glasses\' by dadwadawdawd. Location: Library.', 1, '2026-03-01 17:35:51'),
(38, 'admin@look.com', 'Item claimed: \'Prescription Glasses\' by admin.', 1, '2026-03-01 17:52:51'),
(39, 'admin@look.com', 'Lost item found and updated: \'Iphone 13\' by Daniel James Aguilar. Location: Cafeteria.', 1, '2026-03-01 17:55:02'),
(40, 'admin@look.com', 'Item claimed: \'Iphone 13\' by admin.', 1, '2026-03-01 17:56:04'),
(41, 'admin@look.com', 'Lost item found and updated: \'Maleta\' by Stephanie Aguilar. Location: Cafeteria.', 1, '2026-03-01 18:01:27'),
(42, 'admin@look.com', 'Lost item found and updated: \'wedqeqweqeqw\' by dadwadawdawd. Location: eqeqweqweqweqw.', 1, '2026-03-01 18:06:16'),
(43, 'admin@look.com', 'Lost item found and updated: \'dawdawdawd\' by Daniel James Aguilar. Location: dadawdawdawd.', 1, '2026-03-01 18:10:23'),
(44, 'admin@look.com', 'Lost item found and updated: \'dwadadawdwad\' by dadawdawdawd. Location: awdawdawdwad. Owner notified via email.', 1, '2026-03-01 18:23:18'),
(45, 'admin@look.com', 'New missing item reported: \'iphone 13\' by Jean Marc Aguilar. Location: dadawdawdawd. Category: Electronics.', 1, '2026-03-01 21:30:26'),
(46, 'admin@look.com', 'Lost item found and updated: \'iphone 13\' by Jean Marc Aguilar. Location: dadawdawdawd. Owner notified via email.', 1, '2026-03-01 21:31:32'),
(47, 'admin@look.com', 'New missing item reported: \'Iphone 13\' by Jean Marc Aguilar. Location: Cafeteria. Category: Electronics.', 1, '2026-03-01 21:34:17'),
(48, 'admin@look.com', 'Lost item found and updated: \'Iphone 13\' by Jean Marc Aguilar. Location: Library. Owner notified via email.', 1, '2026-03-01 21:39:51'),
(49, 'admin@look.com', 'New missing item reported: \'Iphone\' by adadwadwad. Location: dawdwdawdawd. Category: Electronics.', 1, '2026-03-01 22:20:28'),
(50, 'admin@look.com', 'Lost item found and updated: \'Iphone\' by Jean Marc Aguilar. Location: dawdwdawdawd. Owner notified via email.', 1, '2026-03-01 22:21:24');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `student_id_number` varchar(20) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `course_year` varchar(50) DEFAULT NULL,
  `contact_email` varchar(100) DEFAULT NULL,
  `contact_phone` varchar(20) DEFAULT NULL,
  `qr_token` varchar(64) NOT NULL,
  `registered_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `student_id_number`, `full_name`, `course_year`, `contact_email`, `contact_phone`, `qr_token`, `registered_at`) VALUES
(4, '2021234234', 'Raina', 'BSIT-3RD Year', 'Raina829@gmail.com', '09705667137', '5c045c325357f289be4e9853751d58e3f2ba710bf6de0f7102fc4850b3bff540', '2026-02-28 01:30:27'),
(5, '20213456', 'Stephanie Aguilar', 'BSIT-2ND YEAR', 'stephanie@gmail.com', '09705667137', 'b432525514278d1e95ab0462b993de1d09db51ac69d783d887821e5d5053564d', '2026-03-01 03:44:50'),
(6, '22017349', 'Daniel James Aguilar', 'BSIT-1ST Year', 'danieljamesaguilar829@gmail.com', '09705667137', '4b5ead1af5c054d630dbafe04961990b7752acd6014b2540a5ada9acef5ffd15', '2026-03-01 07:04:54'),
(7, '22017348', 'Raina Aguilar', 'BSIT-1ST Year', 'Rainaaguilar829@gmail.com', '09705667137', '57deae7ec7d5d0423f0c7c32a8b0309a8a69efc339244cef21b76d6711d9a75a', '2026-03-01 10:28:24'),
(30, '22017347', 'Christian Irish Bacay', 'BSIT-4th Year', 'christianbacay042504@gmail.com', '09636219345', 'b1dc46b05b3e271f9a862d3932cdcbf4c3c1d96819334d6242cdb67db1aaf71e', '2026-03-01 16:52:14'),
(34, '22017341', 'Jean Marc Aguilar', 'BSIT-3RD Year', 'jeanmarcaguilar829@gmail.com', '09705667137', 'c84aa4a90371b52cf04c85ee906e4c62926a3fa567368001d06afc16942b7ecd', '2026-03-02 21:01:36');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('admin','student') NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `full_name`, `role`, `student_id`, `is_active`, `created_at`, `last_login`) VALUES
(1, 'admin', 'slcstudent20220661@gmail.com', '$2y$10$tx6GNbXJ0keBoqoXPAuMFudH9IuuZnmPvgxClosN7iF0hVNB7N8bu', 'System Administrator', 'admin', NULL, 1, '2026-02-27 15:23:56', '2026-03-09 11:11:45');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `items`
--
ALTER TABLE `items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `owner_student_id` (`owner_student_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id_number` (`student_id_number`),
  ADD UNIQUE KEY `qr_token` (`qr_token`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `student_id` (`student_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `items`
--
ALTER TABLE `items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `items`
--
ALTER TABLE `items`
  ADD CONSTRAINT `items_ibfk_1` FOREIGN KEY (`owner_student_id`) REFERENCES `students` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
