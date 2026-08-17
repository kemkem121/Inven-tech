-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 21, 2026 at 04:53 AM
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
-- Database: `pc_inventory`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`) VALUES
(4, 'CPU'),
(5, 'GPU'),
(6, 'RAM'),
(7, 'Motherboard'),
(8, 'Power Supply'),
(9, 'SSD');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` int(11) NOT NULL,
  `product_name` varchar(150) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `brand` varchar(100) DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `product_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `product_name`, `category_id`, `supplier_id`, `brand`, `quantity`, `price`, `product_image`, `created_at`, `updated_at`) VALUES
(2, 'Intel Core i5-12400F', 4, 5, 'Intel', 7, 5949.00, NULL, '2026-03-16 03:44:10', '2026-03-16 03:48:33'),
(3, 'Intel Core i3-12100F', 4, 5, 'Intel', 10, 5922.00, NULL, '2026-03-16 03:47:01', '2026-03-16 03:47:01'),
(4, 'Intel Core i5-13400', 4, 5, 'Intel', 4, 13999.00, NULL, '2026-03-16 03:49:14', '2026-03-16 03:49:14'),
(5, 'Intel Core i5-13400F', 4, 5, 'Intel', 5, 13699.00, NULL, '2026-03-16 03:50:23', '2026-03-16 03:50:23'),
(6, 'Intel Core i7-13700K', 4, 5, 'Intel', 2, 21655.00, NULL, '2026-03-16 03:51:01', '2026-03-16 03:51:01'),
(7, 'AMD Ryzen 5 5600X', 4, 5, 'AMD', 15, 7495.00, NULL, '2026-03-16 03:51:36', '2026-03-20 14:26:42'),
(8, 'AMD Ryzen 5 7600', 4, 5, 'AMD', 23, 10695.00, NULL, '2026-03-16 03:52:28', '2026-03-20 13:03:46'),
(9, 'AMD Ryzen 5 7600X', 4, 5, 'AMD', 7, 11395.00, NULL, '2026-03-16 03:53:48', '2026-03-16 03:53:48'),
(10, 'AMD Ryzen 7 5800X', 4, 5, 'AMD', 7, 16999.00, NULL, '2026-03-16 03:54:20', '2026-03-20 12:50:32'),
(11, 'AMD Ryzen 9 5900X', 4, 5, 'AMD', 7, 18400.00, NULL, '2026-03-16 03:54:56', '2026-03-16 03:54:56'),
(12, 'NVIDIA GeForce RTX 3050 Ventus 2X 6GB', 5, 5, 'MSI', 15, 14295.00, NULL, '2026-03-16 03:57:52', '2026-03-16 03:57:52'),
(13, 'ASUS Dual RTX 3050 OC 6GB', 5, 5, 'ASUS', 10, 15195.00, NULL, '2026-03-16 03:58:29', '2026-03-16 03:58:29'),
(14, 'Gigabyte GTX 1650 OC 4GB', 5, 5, 'Gigabyte', 9, 10100.00, NULL, '2026-03-16 03:59:26', '2026-03-16 03:59:26'),
(15, 'MSI GeForce RTX 3060 Ventus 2X 12GB', 5, 5, 'MSI', 9, 21595.00, NULL, '2026-03-16 03:59:56', '2026-03-16 03:59:56'),
(16, 'Gigabyte RTX 4060 Ti Gaming OC', 5, 5, 'Gigabyte', 5, 25995.00, NULL, '2026-03-16 04:00:39', '2026-03-16 04:00:39'),
(17, 'Kingston Fury Beast 8GB DDR4 3200MHz', 6, 5, 'Kingston', 20, 1799.00, NULL, '2026-03-16 04:02:04', '2026-03-16 04:02:04'),
(18, 'Fury Beast 16GB DDR4 3200MHz', 6, 5, 'Kingston', 9, 3890.00, NULL, '2026-03-16 04:02:45', '2026-03-20 12:07:02'),
(19, 'Vengeance LPX 8GB DDR4 3200MHz', 6, 5, 'Corsair', 13, 1990.00, NULL, '2026-03-16 04:03:22', '2026-03-16 04:03:22'),
(20, 'Fury 16GB DDR4 3200MHz', 6, 5, 'HyperX', 5, 3000.00, NULL, '2026-03-16 04:04:07', '2026-03-16 04:04:07'),
(21, 'Transcend 8GB DDR4 3200MHz', 6, 5, 'Transcend', 4, 1939.00, NULL, '2026-03-16 04:05:34', '2026-03-16 04:05:34'),
(22, 'Prime A520M-K', 7, 5, 'ASUS', 9, 3295.00, NULL, '2026-03-16 04:39:08', '2026-03-16 04:39:08'),
(23, 'B450M DS3H', 7, 5, 'Gigabyte', 6, 4660.00, NULL, '2026-03-16 04:39:36', '2026-03-16 04:39:48'),
(24, 'Prime B550M-K', 7, 5, 'ASUS', 11, 4395.00, NULL, '2026-03-16 04:40:15', '2026-03-16 04:40:15'),
(25, 'Prime B550M-A WiFi II', 7, 5, 'ASUS', 0, 7495.00, NULL, '2026-03-16 04:40:45', '2026-03-20 09:13:35'),
(26, 'B650M Gaming WiFi', 7, 5, 'MSI', 9, 8550.00, NULL, '2026-03-16 04:41:11', '2026-03-16 04:41:11'),
(27, 'AK400 400W', 8, 5, 'Inplay', 18, 650.00, NULL, '2026-03-16 04:42:09', '2026-03-20 22:54:45'),
(28, 'CX550 550W', 8, 5, 'Corsair', 19, 2795.00, NULL, '2026-03-16 04:42:48', '2026-03-16 04:42:48'),
(29, 'P650G 650W 80+ Gold', 8, 5, 'Gigabyte', 16, 3295.00, NULL, '2026-03-16 04:43:21', '2026-03-16 04:43:21'),
(30, 'CX650 650W', 8, 5, 'Corsair', 20, 3395.00, NULL, '2026-03-16 04:43:47', '2026-03-16 04:43:47'),
(31, 'CX750 750W', 8, 5, 'Corsair', 0, 3895.00, NULL, '2026-03-16 04:44:10', '2026-03-20 10:50:14'),
(32, '1TB SATA SSD', 9, 5, 'Gigabyte', 68, 3595.00, NULL, '2026-03-16 04:46:00', '2026-03-21 02:14:46'),
(33, 'NV2 1TB NVMe SSD', 9, 5, 'Kingston', 27, 2499.00, NULL, '2026-03-16 04:46:46', '2026-03-16 04:46:46'),
(34, 'NV2 1TB NVMe SSD', 9, 5, 'Kingston', 27, 2499.00, NULL, '2026-03-16 06:21:57', '2026-03-16 06:21:57');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_orders`
--

CREATE TABLE `purchase_orders` (
  `po_id` int(11) NOT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `order_date` datetime DEFAULT NULL,
  `status` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock`
--

CREATE TABLE `stock` (
  `stock_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `type` enum('IN','OUT') NOT NULL,
  `quantity` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `date_added` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock`
--

INSERT INTO `stock` (`stock_id`, `product_id`, `type`, `quantity`, `user_id`, `date_added`) VALUES
(1, 32, 'IN', 3, 2, '2026-03-17 11:25:12'),
(2, 32, 'OUT', 11, 2, '2026-03-17 11:25:31'),
(3, 27, 'IN', 2, 2, '2026-03-17 11:56:20'),
(4, 8, 'IN', 12, NULL, '2026-03-20 07:18:31'),
(5, 7, 'OUT', 7, NULL, '2026-03-20 07:18:53'),
(6, 7, 'OUT', 2, NULL, '2026-03-20 08:00:42'),
(7, 7, 'OUT', 2, NULL, '2026-03-20 08:01:33'),
(8, 7, 'IN', 6, NULL, '2026-03-20 08:02:46'),
(9, 7, 'OUT', 5, NULL, '2026-03-20 08:03:25'),
(10, 32, 'OUT', 50, NULL, '2026-03-20 08:04:21'),
(11, 32, 'OUT', 22, NULL, '2026-03-20 08:05:45'),
(12, 7, 'IN', 5, NULL, '2026-03-20 08:11:59'),
(13, 32, 'OUT', 5, NULL, '2026-03-20 08:18:02'),
(14, 7, 'IN', 5, NULL, '2026-03-20 08:36:09'),
(15, 7, 'IN', 5, NULL, '2026-03-20 08:36:19'),
(16, 32, 'OUT', 5, NULL, '2026-03-20 08:38:46'),
(17, 7, 'OUT', 5, NULL, '2026-03-20 08:40:33'),
(18, 10, 'IN', 1, NULL, '2026-03-20 08:47:32'),
(19, 27, 'IN', 5, NULL, '2026-03-20 08:47:41'),
(20, 7, 'IN', 2, NULL, '2026-03-20 08:50:42'),
(21, 7, 'IN', 2, NULL, '2026-03-20 09:08:49'),
(22, 7, 'IN', 3, NULL, '2026-03-20 09:08:57'),
(23, 8, 'OUT', 27, NULL, '2026-03-20 09:11:42'),
(24, 25, 'OUT', 15, NULL, '2026-03-20 09:13:35'),
(25, 8, 'IN', 25, NULL, '2026-03-20 09:14:57'),
(26, 7, 'IN', 2, NULL, '2026-03-20 10:50:04'),
(27, 31, 'OUT', 20, NULL, '2026-03-20 10:50:14'),
(28, 18, 'IN', 2, NULL, '2026-03-20 12:07:02'),
(29, 27, 'OUT', 4, NULL, '2026-03-20 12:07:19'),
(30, 27, 'IN', 2, NULL, '2026-03-20 12:36:55'),
(31, 27, 'IN', 2, NULL, '2026-03-20 12:37:09'),
(32, 10, 'IN', 1, NULL, '2026-03-20 12:50:32'),
(33, 27, 'OUT', 5, NULL, '2026-03-20 13:00:38'),
(34, 27, 'OUT', 5, NULL, '2026-03-20 13:01:03'),
(35, 8, 'OUT', 2, NULL, '2026-03-20 13:03:46'),
(36, 7, 'OUT', 4, NULL, '2026-03-20 13:08:11'),
(37, 7, 'OUT', 5, NULL, '2026-03-20 14:26:42'),
(38, 27, 'OUT', 4, NULL, '2026-03-20 22:54:45'),
(39, 32, 'IN', 60, NULL, '2026-03-21 00:36:18'),
(40, 32, 'OUT', 22, 2, '2026-03-21 02:45:47'),
(41, 27, 'OUT', 8, 2, '2026-03-21 02:46:06');

-- --------------------------------------------------------

--
-- Table structure for table `stock_requests`
--

CREATE TABLE `stock_requests` (
  `request_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('pending','approved','released','rejected') DEFAULT 'pending',
  `approved_by` int(11) DEFAULT NULL,
  `approved_date` datetime DEFAULT NULL,
  `released_date` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `request_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_requests`
--

INSERT INTO `stock_requests` (`request_id`, `user_id`, `product_id`, `quantity`, `reason`, `status`, `approved_by`, `approved_date`, `released_date`, `notes`, `request_date`) VALUES
(1, 2, 32, 1, 'qwrdafeftveafvav', 'released', 2, '2026-03-21 10:12:48', '2026-03-21 10:14:46', 'Test note\nTest approval\nApproved by admin\nReleased on 2026-03-21 03:14:46', '2026-03-20 23:16:51'),
(2, 2, 27, 5, 'titewwfesfbawrbtwbtwrebtawb3', 'pending', NULL, NULL, NULL, NULL, '2026-03-20 23:18:46'),
(3, 2, 7, 15, 'bisaytitepepesigbin', 'pending', NULL, NULL, NULL, NULL, '2026-03-20 23:29:29'),
(4, 2, 23, 1, 'fasdawdasdwad', 'pending', NULL, NULL, NULL, NULL, '2026-03-20 23:35:09'),
(5, 1, 14, 8, 'ajahdwkqhdhqkdhqjwh', 'pending', NULL, NULL, NULL, NULL, '2026-03-21 00:32:57'),
(6, 1, 27, 8, 'ajahdwkqhdhqkdhqjwh', 'approved', 2, '2026-03-21 10:46:06', NULL, '\nApproved by admin', '2026-03-21 00:33:43'),
(7, 1, 7, 15, 'efrwefwedfqwfew', 'rejected', 2, '2026-03-21 09:57:44', NULL, '\nRejected by admin', '2026-03-21 00:39:22'),
(8, 1, 32, 22, 'qweqwrffqr', 'approved', 2, '2026-03-21 10:45:47', NULL, '\nApproved by admin', '2026-03-21 02:30:30');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `supplier_id` int(11) NOT NULL,
  `supplier_name` varchar(100) DEFAULT NULL,
  `contact` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`supplier_id`, `supplier_name`, `contact`, `email`, `address`, `created_at`) VALUES
(5, 'UNIPC', '098700021', NULL, NULL, '2026-03-17 11:18:30');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `role` varchar(20) DEFAULT 'staff',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(4) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `email`, `full_name`, `role`, `created_at`, `last_login`, `is_active`) VALUES
(1, 'staff', '$2y$10$Ur.HHA7iT8e/KBiF4R8hLenxPqqm/rgEeUaVNVs4PP3kLiSmH3/Bi', 'admin1@example.com', 'User admin1', 'staff', '2026-03-02 10:24:57', '2026-03-15 10:24:57', 1),
(2, 'admin', '$2y$10$GLB0RDmHm6JebM8XWsPM/uJlvLeQsbHT/oEhBCI5Fb6Q6lZYbVpA2', 'admin@example.com', 'User admin', 'admin', '2026-02-27 10:24:57', '2026-03-12 10:24:57', 1),
(4, 'admin2', '$2y$10$6.hfPL/UJ1qBBRjnha5X3eXV5MNTPef2dLxA4LL.1tPVMwPIh1Bha', 'admin2@example.com', 'User admin2', 'admin', '2026-03-11 10:24:57', '2026-03-11 10:24:57', 1),
(10, 'staff2', '$2y$10$Bs618.e0ov5e3my8dwkOpey086WRPeEMjEpThiLUfZsP2FkjqwnHe', NULL, NULL, 'staff', '2026-03-20 13:16:04', NULL, 1),
(11, 'staff1', '$2y$10$GXxozVt5FRgxUA1Tpipnp.xuZhbuQT85qs7XEiYagojNHPL98a.zm', NULL, NULL, 'staff', '2026-03-21 00:17:20', NULL, 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD KEY `idx_product_name` (`product_name`),
  ADD KEY `idx_product_brand` (`brand`),
  ADD KEY `fk_category` (`category_id`),
  ADD KEY `fk_supplier` (`supplier_id`);

--
-- Indexes for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD PRIMARY KEY (`po_id`),
  ADD KEY `supplier_id` (`supplier_id`);

--
-- Indexes for table `stock`
--
ALTER TABLE `stock`
  ADD PRIMARY KEY (`stock_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `stock_requests`
--
ALTER TABLE `stock_requests`
  ADD PRIMARY KEY (`request_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`supplier_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  MODIFY `po_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock`
--
ALTER TABLE `stock`
  MODIFY `stock_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `stock_requests`
--
ALTER TABLE `stock_requests`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `supplier_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`supplier_id`) ON DELETE SET NULL;

--
-- Constraints for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD CONSTRAINT `purchase_orders_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`supplier_id`);

--
-- Constraints for table `stock`
--
ALTER TABLE `stock`
  ADD CONSTRAINT `stock_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `stock_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `stock_requests`
--
ALTER TABLE `stock_requests`
  ADD CONSTRAINT `stock_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `stock_requests_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
