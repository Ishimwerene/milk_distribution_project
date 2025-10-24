-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 25, 2025 at 12:06 AM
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
-- Database: `smart_milk_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `milk_tanks`
--

CREATE TABLE `milk_tanks` (
  `id` int(11) NOT NULL,
  `tank_name` varchar(50) NOT NULL,
  `capacity_liters` float NOT NULL,
  `current_level_liters` float DEFAULT 0,
  `ultrasonic_sensor_pin` int(11) DEFAULT NULL,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `current_level_percent` float DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `milk_tanks`
--

INSERT INTO `milk_tanks` (`id`, `tank_name`, `capacity_liters`, `current_level_liters`, `ultrasonic_sensor_pin`, `last_updated`, `current_level_percent`) VALUES
(1, 'Tank A', 1000, 91.27, 1, '2025-10-24 22:05:59', 91.3),
(2, 'Tank B', 1000, 450.2, 2, '2025-10-23 00:07:15', 0);

-- --------------------------------------------------------

--
-- Table structure for table `price_settings`
--

CREATE TABLE `price_settings` (
  `id` int(11) NOT NULL,
  `price_per_liter` decimal(10,2) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `price_settings`
--

INSERT INTO `price_settings` (`id`, `price_per_liter`, `updated_at`, `updated_by`) VALUES
(1, 150.00, '2025-10-23 00:07:15', 1),
(2, 150.00, '2025-10-23 00:23:07', 1),
(3, 100.00, '2025-10-23 00:42:44', 1),
(4, 1000.00, '2025-10-23 00:49:06', 1);

-- --------------------------------------------------------

--
-- Table structure for table `system_logs`
--

CREATE TABLE `system_logs` (
  `id` int(11) NOT NULL,
  `log_type` enum('transaction','refill','error','system') DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `min_milk_quality` decimal(4,2) DEFAULT 3.00,
  `max_milk_quality` decimal(4,2) DEFAULT 4.50,
  `flow_calibration` int(11) DEFAULT 450,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `min_milk_quality`, `max_milk_quality`, `flow_calibration`, `updated_at`) VALUES
(1, 50.00, 99.99, 450, '2025-10-23 00:43:52');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `tank_id` int(11) DEFAULT NULL,
  `amount_paid` decimal(10,2) NOT NULL,
  `milk_quantity` float NOT NULL,
  `flow_sensor_pulses` int(11) DEFAULT 0,
  `transaction_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('completed','failed') DEFAULT 'completed',
  `milk_quality` decimal(4,2) DEFAULT NULL,
  `flow_ml` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `user_id`, `tank_id`, `amount_paid`, `milk_quantity`, `flow_sensor_pulses`, `transaction_time`, `status`, `milk_quality`, `flow_ml`) VALUES
(1, 1, 1, 500.00, 65, 459, '2025-10-24 21:48:12', 'completed', 4.00, 0),
(2, 1, 1, 8.00, 3, 23, '2025-10-24 21:48:42', 'completed', 4.00, 0),
(3, 1, 1, 200.00, 80, 565, '2025-10-24 21:49:08', 'completed', 3.00, 0),
(4, 1, 1, 500.00, 20, 145, '2025-10-24 22:03:39', 'completed', 3.00, 0),
(5, 1, 1, 80.00, 32, 232, '2025-10-24 22:03:59', 'completed', 4.00, 0);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `user_type` enum('admin','customer') DEFAULT 'customer',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `user_type`, `created_at`) VALUES
(1, 'admin', '$2y$10$YourHashedPassword', 'admin', '2025-10-23 00:07:15'),
(2, 'customer1', '$2y$10$YourHashedPassword', 'customer', '2025-10-23 00:07:15');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `milk_tanks`
--
ALTER TABLE `milk_tanks`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `price_settings`
--
ALTER TABLE `price_settings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indexes for table `system_logs`
--
ALTER TABLE `system_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `tank_id` (`tank_id`);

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
-- AUTO_INCREMENT for table `milk_tanks`
--
ALTER TABLE `milk_tanks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `price_settings`
--
ALTER TABLE `price_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `system_logs`
--
ALTER TABLE `system_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `price_settings`
--
ALTER TABLE `price_settings`
  ADD CONSTRAINT `price_settings_ibfk_1` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `transactions_ibfk_2` FOREIGN KEY (`tank_id`) REFERENCES `milk_tanks` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
