-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Nov 21, 2025 at 09:48 PM
-- Server version: 8.3.0
-- PHP Version: 8.2.18

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `partslopk_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
CREATE TABLE IF NOT EXISTS `categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `parent_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  KEY `parent_id` (`parent_id`)
) ENGINE=MyISAM AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `parent_id`) VALUES
(1, 'Engine Parts', NULL),
(2, 'Electric Parts ', NULL),
(3, 'Accessories', NULL),
(4, 'Motorcycle Engine Parts', 1),
(5, 'Car Engine Parts', 1),
(7, 'Car Accessories', 3),
(8, 'Motorcycle Accessories', 3),
(9, 'Electric Car Parts', 2),
(10, 'Electric Bike Parts', 2);

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

DROP TABLE IF EXISTS `feedback`;
CREATE TABLE IF NOT EXISTS `feedback` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `part_id` int DEFAULT NULL,
  `order_id` int DEFAULT NULL,
  `rating` int DEFAULT NULL,
  `comment` text,
  `feedback_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `part_id` (`part_id`),
  KEY `order_id` (`order_id`)
) ;

--
-- Dumping data for table `feedback`
--

INSERT INTO `feedback` (`id`, `user_id`, `part_id`, `order_id`, `rating`, `comment`, `feedback_date`) VALUES
(1, 2, NULL, 1, 1, 'Good Service. ', '2025-11-21 21:05:09');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
CREATE TABLE IF NOT EXISTS `orders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `order_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `delivery_address` text NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('Pending','Accepted','Rejected','Packed','Shipped','Out for delivery','Delivered') NOT NULL DEFAULT 'Pending',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `order_date`, `delivery_address`, `total_amount`, `status`) VALUES
(1, 2, '2025-11-22 01:47:51', 'Quarter no. 110/5, chitral lines, cantt lahore', 14000.00, 'Delivered'),
(2, 2, '2025-11-22 02:44:56', 'Quarter no. 110/5, chitral lines, cantt lahore', 1848.00, 'Delivered');

-- --------------------------------------------------------

--
-- Table structure for table `order_details`
--

DROP TABLE IF EXISTS `order_details`;
CREATE TABLE IF NOT EXISTS `order_details` (
  `order_id` int NOT NULL,
  `part_id` int NOT NULL,
  `quantity` int NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  PRIMARY KEY (`order_id`,`part_id`),
  KEY `part_id` (`part_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `order_details`
--

INSERT INTO `order_details` (`order_id`, `part_id`, `quantity`, `unit_price`) VALUES
(1, 6, 1, 14000.00),
(2, 7, 2, 499.00),
(2, 10, 1, 850.00);

-- --------------------------------------------------------

--
-- Table structure for table `parts`
--

DROP TABLE IF EXISTS `parts`;
CREATE TABLE IF NOT EXISTS `parts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `category_id` int NOT NULL,
  `name` varchar(255) NOT NULL,
  `manufacturer` varchar(100) DEFAULT NULL,
  `model` varchar(100) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `description` text,
  `stock_quantity` int NOT NULL DEFAULT '0',
  `image_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `parts`
--

INSERT INTO `parts` (`id`, `category_id`, `name`, `manufacturer`, `model`, `price`, `description`, `stock_quantity`, `image_path`, `created_at`, `updated_at`) VALUES
(6, 1, '350 Crate Engine GM Performance LT4 Hot Cam Hydraulic Roller Camshaft Chevy ', 'GM', 'CG125', 14000.00, '350 Crate Engine GM Performance LT4 Hot Cam Hydraulic Roller Camshaft Chevy ', 84, 'assets/uploads/parts/part_6920c479e03a7_849d2435-8dd3-4976-9912-77f3317b2dbf.dd94718f7289cdbbc1f68093f70ed061.jpg', '2025-11-21 19:58:49', '2025-11-21 20:47:51'),
(7, 8, 'Atlas Honda Spark Plug For CB150F l Atlas Honda Genuine Spark Plug', 'Honda', 'CB150F', 499.00, 'Atlas Honda Spark Plug For CB150F l Atlas Honda Genuine Spark Plug', 70, 'assets/uploads/parts/part_6920db10ca3b5_images.jpg', '2025-11-21 21:35:12', '2025-11-21 21:44:56'),
(8, 4, 'CLUTCH HOUSING STEEL BUSH FOR HONDA CG125', 'Honda', 'CG125', 2450.00, 'CLUTCH HOUSING STEEL BUSH FOR HONDA CG125', 23, 'assets/uploads/parts/part_6920db76d099a_asdfasd.webp', '2025-11-21 21:36:54', '2025-11-21 21:36:54'),
(9, 10, '48V 20Ah Ebike Battery 48 Volt Lithium Battery for E Pakistan', 'MNM', 'EV5522', 72000.00, '48V 20Ah Ebike Battery 48 Volt Lithium Battery for E Pakistan', 6, 'assets/uploads/parts/part_6920dbd4465ee_61tLEt9O4TL._AC_SL1500_.jpg', '2025-11-21 21:38:28', '2025-11-21 21:39:11'),
(10, 8, 'H4 2 Colours Headlight Mini Bulb For Bike CD 70', 'Honda', 'CD70', 850.00, 'H4 2 Colours Headlight Mini Bulb For Bike CD 70', 91, 'assets/uploads/parts/part_6920dc3d7df28_f6ae2220e2ad4ce092086866f7df722c.jpg', '2025-11-21 21:40:13', '2025-11-21 21:44:56');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('admin','buyer') NOT NULL DEFAULT 'buyer',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `phone`, `role`, `created_at`) VALUES
(1, 'MUHAMMAD KAMRAN HANIF', 'kamran@gmail.com', '$2y$10$XTiZUDjZ0dOQshUxQseauu.sjoyCWFZ.IW4TMtAKqJfdOWG6gGDx.', '03483279226', 'admin', '2025-11-21 13:43:35'),
(2, 'Hashim Ali', 'hashim@gmail.com', '$2y$10$2DwZJzJHvo2ShS.yMRP7ouK/GzaVDoAY2NYGbA/pp2ZKqe/xXe2S.', '03350001878', 'buyer', '2025-11-21 13:43:56');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
