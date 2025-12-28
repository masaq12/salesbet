-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 05, 2025 at 02:32 PM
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
-- Database: `salesbets`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bets`
--

CREATE TABLE `bets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `team_id` int(11) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `potential_reward` decimal(12,2) NOT NULL,
  `status` enum('pending','won','lost','refunded') DEFAULT 'pending',
  `result_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bets`
--

INSERT INTO `bets` (`id`, `user_id`, `team_id`, `amount`, `potential_reward`, `status`, `result_notes`, `created_at`, `updated_at`) VALUES
(1, 2, 4, 10.00, 15.00, 'lost', NULL, '2025-12-05 11:01:44', '2025-12-05 12:12:03'),
(2, 2, 5, 11.00, 16.50, 'won', NULL, '2025-12-05 11:02:50', '2025-12-05 11:26:22'),
(3, 2, 6, 10.00, 15.00, 'lost', NULL, '2025-12-05 12:13:02', '2025-12-05 12:14:47'),
(4, 2, 7, 15.00, 22.50, 'won', NULL, '2025-12-05 12:13:25', '2025-12-05 12:14:38');

-- --------------------------------------------------------

--
-- Table structure for table `deposit_methods`
--

CREATE TABLE `deposit_methods` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` varchar(50) NOT NULL,
  `api_key` text DEFAULT NULL,
  `api_secret` text DEFAULT NULL,
  `instructions` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `min_amount` decimal(12,2) DEFAULT 10.00,
  `max_amount` decimal(12,2) DEFAULT 10000.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `deposit_methods`
--

INSERT INTO `deposit_methods` (`id`, `name`, `type`, `api_key`, `api_secret`, `instructions`, `is_active`, `min_amount`, `max_amount`, `created_at`, `updated_at`) VALUES
(1, 'PayPal', 'paypal', NULL, NULL, 'Send payment to our PayPal account and include your username in the notes.', 1, 10.00, 5000.00, '2025-12-05 09:31:02', '2025-12-05 09:31:02'),
(2, 'Bank Transfer', 'bank', NULL, NULL, 'Transfer funds to our bank account. Use your username as reference.', 1, 50.00, 10000.00, '2025-12-05 09:31:02', '2025-12-05 09:31:02'),
(3, 'Cryptocurrency', 'crypto', NULL, NULL, 'Send Bitcoin or Ethereum to the provided wallet address.', 1, 20.00, 10000.00, '2025-12-05 09:31:02', '2025-12-05 09:31:02'),
(4, 'Credit Card', 'card', NULL, NULL, 'Pay securely with your credit or debit card.', 1, 10.00, 2000.00, '2025-12-05 09:31:02', '2025-12-05 09:31:02');

-- --------------------------------------------------------

--
-- Table structure for table `embeds`
--

CREATE TABLE `embeds` (
  `id` int(11) NOT NULL,
  `label` varchar(100) NOT NULL,
  `embed_html` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `embeds`
--

INSERT INTO `embeds` (`id`, `label`, `embed_html`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Main Live Stream', '<iframe width=\"100%\" height=\"100%\" src=\"https://www.youtube.com/embed/live_stream?channel=YOUR_CHANNEL_ID\" frameborder=\"0\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture\" allowfullscreen></iframe>', 1, '2025-12-05 09:31:02', '2025-12-05 09:31:02');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) DEFAULT 'info',
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES
(1, 2, 'Bet Placed! 🎯', 'Your bet of $10.00 on Healthcare Heroes has been placed. Potential reward: $15.00', 'success', 1, '2025-12-05 11:01:44'),
(2, 2, 'Bet Placed! 🎯', 'Your bet of $11.00 on Retail Masters has been placed. Potential reward: $16.50', 'success', 1, '2025-12-05 11:02:50'),
(3, 2, 'Bet Won! 🎉', 'Congratulations! Your bet has won. $16.50 has been credited to your account.', 'success', 1, '2025-12-05 11:26:22'),
(4, 2, 'Bet Result', 'Your bet did not win this time. Remember, you never lose your stake!', 'info', 1, '2025-12-05 12:12:03'),
(5, 2, 'Bet Placed! 🎯', 'Your bet of $10.00 on AI Dynamics has been placed. Potential reward: $15.00', 'success', 1, '2025-12-05 12:13:03'),
(6, 2, 'Bet Placed! 🎯', 'Your bet of $15.00 on FVN has been placed. Potential reward: $22.50', 'success', 1, '2025-12-05 12:13:25'),
(7, 2, 'Bet Won! 🎉', 'Congratulations! Your bet has won. $22.50 has been credited to your account.', 'success', 0, '2025-12-05 12:14:38'),
(8, 2, 'Bet Result', 'Your bet did not win this time. Remember, you never lose your stake!', 'info', 0, '2025-12-05 12:14:47');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `description`, `updated_at`) VALUES
(1, 'min_bet_amount', '10.00', 'Minimum bet amount', '2025-12-05 09:31:02'),
(2, 'max_bet_amount', '1000.00', 'Maximum bet amount', '2025-12-05 09:31:02'),
(3, 'daily_bet_limit', '5000.00', 'Daily betting limit per user', '2025-12-05 09:31:02'),
(4, 'default_reward_multiplier', '1.5', 'Default reward multiplier for winning bets', '2025-12-05 09:31:02'),
(5, 'site_name', 'SalesBets', 'Site name', '2025-12-05 09:31:02'),
(6, 'site_email', 'admin@salesbets.com', 'Site email', '2025-12-05 09:31:02'),
(7, 'maintenance_mode', '0', 'Maintenance mode (0=off, 1=on)', '2025-12-05 09:31:02'),
(8, 'registration_enabled', '1', 'Allow new user registrations', '2025-12-05 09:31:02'),
(9, 'min_withdrawal', '50.00', 'Minimum withdrawal amount', '2025-12-05 09:31:02'),
(10, 'max_withdrawal', '5000.00', 'Maximum withdrawal amount per day', '2025-12-05 09:31:02');

-- --------------------------------------------------------

--
-- Table structure for table `teams`
--

CREATE TABLE `teams` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `logo_url` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `crypto_symbol` varchar(10) DEFAULT NULL,
  `crypto_price` decimal(12,2) DEFAULT 0.00,
  `performance_score` decimal(5,2) DEFAULT 0.00,
  `total_wins` int(11) DEFAULT 0,
  `total_matches` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teams`
--

INSERT INTO `teams` (`id`, `name`, `logo_url`, `description`, `crypto_symbol`, `crypto_price`, `performance_score`, `total_wins`, `total_matches`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Tech Innovators', NULL, 'Leading technology company with strong growth', 'TECH', 245.50, 87.50, 12, 15, 1, '2025-12-05 09:31:02', '2025-12-05 09:31:02'),
(2, 'Green Energy Corp', NULL, 'Sustainable energy solutions provider', 'GRN', 128.75, 92.30, 18, 20, 1, '2025-12-05 09:31:02', '2025-12-05 09:31:02'),
(3, 'Financial Giants', NULL, 'Global financial services corporation', 'FIN', 387.20, 78.90, 9, 14, 1, '2025-12-05 09:31:02', '2025-12-05 09:31:02'),
(4, 'Healthcare Heroes', NULL, 'Innovative healthcare technology company', 'HLTH', 156.80, 85.20, 15, 18, 1, '2025-12-05 09:31:02', '2025-12-05 09:31:02'),
(5, 'Retail Masters', NULL, 'E-commerce and retail conglomerate', 'RTL', 298.45, 81.70, 11, 16, 1, '2025-12-05 09:31:02', '2025-12-05 09:31:02'),
(6, 'AI Dynamics', NULL, 'Artificial intelligence research and development', 'AI', 512.90, 94.10, 20, 21, 1, '2025-12-05 09:31:02', '2025-12-05 09:31:02'),
(7, 'FVN', '', '', 'BTC', 120.00, 0.00, 0, 0, 1, '2025-12-05 12:11:40', '2025-12-05 12:11:53');

-- --------------------------------------------------------

--
-- Table structure for table `team_followers`
--

CREATE TABLE `team_followers` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `team_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` enum('deposit','withdrawal','bet_placed','bet_won','bet_refunded','admin_adjustment') NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `currency` varchar(10) DEFAULT 'USD',
  `status` enum('pending','completed','failed','cancelled') DEFAULT 'pending',
  `payment_method` varchar(50) DEFAULT NULL,
  `transaction_ref` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `user_id`, `type`, `amount`, `currency`, `status`, `payment_method`, `transaction_ref`, `notes`, `created_at`) VALUES
(1, 2, 'bet_placed', 10.00, 'USD', 'completed', NULL, NULL, NULL, '2025-12-05 11:01:44'),
(2, 2, 'bet_placed', 11.00, 'USD', 'completed', NULL, NULL, NULL, '2025-12-05 11:02:50'),
(3, 2, 'deposit', 10.00, 'USD', 'pending', 'PayPal', NULL, NULL, '2025-12-05 11:24:24'),
(4, 2, 'bet_won', 16.50, 'USD', 'completed', NULL, NULL, NULL, '2025-12-05 11:26:22'),
(5, 2, 'bet_placed', 10.00, 'USD', 'completed', NULL, NULL, NULL, '2025-12-05 12:13:02'),
(6, 2, 'bet_placed', 15.00, 'USD', 'completed', NULL, NULL, NULL, '2025-12-05 12:13:25'),
(7, 2, 'bet_won', 22.50, 'USD', 'completed', NULL, NULL, NULL, '2025-12-05 12:14:38');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `balance` decimal(12,2) DEFAULT 0.00,
  `is_admin` tinyint(1) DEFAULT 0,
  `is_banned` tinyint(1) DEFAULT 0,
  `is_verified` tinyint(1) DEFAULT 0,
  `verification_token` varchar(100) DEFAULT NULL,
  `two_fa_enabled` tinyint(1) DEFAULT 0,
  `two_fa_secret` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `balance`, `is_admin`, `is_banned`, `is_verified`, `verification_token`, `two_fa_enabled`, `two_fa_secret`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@salesbets.com', '$2y$10$t5PhMClFsiII6b9uVFU/T.Uo/YZZapU6oYN2VUEuOeR1cX/HverFm', 10000.00, 1, 0, 1, NULL, 0, NULL, '2025-12-05 09:31:02', '2025-12-05 10:45:34'),
(2, 'sal', 'sal@gmail.com', '$2y$10$t5PhMClFsiII6b9uVFU/T.Uo/YZZapU6oYN2VUEuOeR1cX/HverFm', 993.00, 0, 0, 0, '05d09a4437c1ec806f11d24ca7177fd0b43dc87f3dbccc3fd760db3036e8d9f9', 0, NULL, '2025-12-05 10:11:44', '2025-12-05 12:14:38');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `bets`
--
ALTER TABLE `bets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_team` (`team_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `deposit_methods`
--
ALTER TABLE `deposit_methods`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `embeds`
--
ALTER TABLE `embeds`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_read` (`is_read`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`),
  ADD KEY `idx_key` (`setting_key`);

--
-- Indexes for table `teams`
--
ALTER TABLE `teams`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_name` (`name`),
  ADD KEY `idx_active` (`is_active`);

--
-- Indexes for table `team_followers`
--
ALTER TABLE `team_followers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_follow` (`user_id`,`team_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_team` (`team_id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_type` (`type`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bets`
--
ALTER TABLE `bets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `deposit_methods`
--
ALTER TABLE `deposit_methods`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `embeds`
--
ALTER TABLE `embeds`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `teams`
--
ALTER TABLE `teams`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `team_followers`
--
ALTER TABLE `team_followers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `bets`
--
ALTER TABLE `bets`
  ADD CONSTRAINT `bets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bets_ibfk_2` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `team_followers`
--
ALTER TABLE `team_followers`
  ADD CONSTRAINT `team_followers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `team_followers_ibfk_2` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
