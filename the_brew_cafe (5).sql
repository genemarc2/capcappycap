-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 14, 2025 at 03:40 PM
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
-- Database: `the_brew_cafe`
--

-- --------------------------------------------------------

--
-- Table structure for table `archived_ingredients`
--

CREATE TABLE `archived_ingredients` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `unit` varchar(50) NOT NULL,
  `stock_quantity` decimal(10,2) NOT NULL,
  `minimum_threshold` decimal(10,2) NOT NULL,
  `category` varchar(100) NOT NULL,
  `date_archived` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `archived_items`
--

CREATE TABLE `archived_items` (
  `id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `deleted_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `archived_materials`
--

CREATE TABLE `archived_materials` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `category` varchar(100) NOT NULL,
  `stock_quantity` decimal(10,2) NOT NULL DEFAULT 0.00,
  `minimum_threshold` decimal(10,2) NOT NULL DEFAULT 0.00,
  `date_archived` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `archived_products`
--

CREATE TABLE `archived_products` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `category` enum('Coffee','Hot & Cold Coffee Based','Matcha Series','Non-Coffee','Iced Blended','Refreshers','Cakes & Pastries','Starters') NOT NULL,
  `price` double NOT NULL,
  `date_archived` datetime NOT NULL DEFAULT current_timestamp(),
  `ingredients` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`ingredients`)),
  `materials` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`materials`)),
  `stock_quantity` int(11) DEFAULT NULL,
  `minimum_threshold` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ingredients`
--

CREATE TABLE `ingredients` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `unit` varchar(50) NOT NULL,
  `stock_quantity` decimal(10,2) NOT NULL DEFAULT 0.00,
  `minimum_threshold` decimal(10,2) NOT NULL DEFAULT 0.00,
  `category` enum('Core Ingredients','Dairy & Alternatives','Flavoring & Sweeteners','Food Items') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ingredients`
--

INSERT INTO `ingredients` (`id`, `name`, `unit`, `stock_quantity`, `minimum_threshold`, `category`, `created_at`) VALUES
(13, 'Milk', 'L', 20.00, 10.00, 'Dairy & Alternatives', '2025-09-28 03:49:32'),
(17, 'Chocolate syrup', 'ml', 2000.00, 500.00, 'Flavoring & Sweeteners', '2025-09-30 16:01:42'),
(19, 'Milk foam', 'ml', 3500.00, 500.00, 'Dairy & Alternatives', '2025-09-30 16:10:45'),
(20, 'Whipping cream', 'g', 1000.00, 500.00, 'Dairy & Alternatives', '2025-09-30 16:11:21'),
(21, 'Sugar', 'g', 3500.00, 500.00, 'Flavoring & Sweeteners', '2025-09-30 16:11:48'),
(22, 'Brown sugar syrup', 'ml', 1990.00, 500.00, 'Flavoring & Sweeteners', '2025-09-30 16:12:10'),
(23, 'Sugar syrup', 'ml', 2000.00, 500.00, 'Flavoring & Sweeteners', '2025-09-30 16:12:30'),
(24, 'Honey syrup', 'ml', 2000.00, 500.00, 'Flavoring & Sweeteners', '2025-09-30 16:12:45'),
(25, 'Cinnamon syrup', 'ml', 2500.00, 500.00, 'Flavoring & Sweeteners', '2025-09-30 16:13:11'),
(26, 'Hazelnut syrup', 'ml', 2500.00, 500.00, 'Flavoring & Sweeteners', '2025-09-30 16:14:43'),
(27, 'Toffee syrup', 'ml', 2500.00, 500.00, 'Flavoring & Sweeteners', '2025-09-30 16:15:03'),
(28, 'Caramel syrup', 'ml', 2500.00, 500.00, 'Flavoring & Sweeteners', '2025-09-30 16:15:33'),
(29, 'Mint syrup', 'ml', 2500.00, 500.00, 'Flavoring & Sweeteners', '2025-09-30 16:15:44'),
(30, 'Chocolate sauce', 'ml', 2500.00, 500.00, 'Flavoring & Sweeteners', '2025-09-30 16:16:14'),
(31, 'Strawberry sauce', 'ml', 2500.00, 500.00, 'Flavoring & Sweeteners', '2025-09-30 16:16:29'),
(32, 'Matcha powder', 'g', 3000.00, 500.00, 'Flavoring & Sweeteners', '2025-09-30 16:16:50'),
(33, 'Cinnamon powder', 'g', 2500.00, 500.00, 'Flavoring & Sweeteners', '2025-09-30 16:17:22'),
(34, 'Himalayan salt', 'g', 2490.00, 500.00, 'Flavoring & Sweeteners', '2025-09-30 16:17:32'),
(35, 'Frappe powder', 'g', 2500.00, 500.00, 'Flavoring & Sweeteners', '2025-09-30 16:17:46'),
(36, 'Chocolate chips', 'g', 2490.00, 500.00, 'Flavoring & Sweeteners', '2025-09-30 16:17:57'),
(41, 'Orange juice', 'L', 53.00, 1.00, 'Core Ingredients', '2025-11-10 10:20:55'),
(42, 'Ice', 'g', 130.00, 50.00, 'Food Items', '2025-11-18 01:56:54'),
(43, 'Water', 'ml', 3630.00, 1000.00, 'Food Items', '2025-11-18 01:57:28'),
(47, 'Espresso', 'ml', 2330.00, 500.00, 'Core Ingredients', '2025-12-13 07:16:03'),
(49, 'Coffee Beans', 'kg', 390.00, 10.00, 'Core Ingredients', '2025-12-13 07:18:19');

-- --------------------------------------------------------

--
-- Table structure for table `inventory_log`
--

CREATE TABLE `inventory_log` (
  `id` int(11) NOT NULL,
  `item_type` enum('ingredient','material') NOT NULL,
  `item_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `quantity_used` decimal(10,2) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory_log`
--

INSERT INTO `inventory_log` (`id`, `item_type`, `item_id`, `product_id`, `order_id`, `quantity_used`, `created_at`) VALUES
(101, '', 54, 54, 86, 1.00, '2025-11-25 16:03:32'),
(102, '', 55, 55, 86, 1.00, '2025-11-25 16:03:32'),
(103, '', 56, 56, 86, 1.00, '2025-11-25 16:03:32'),
(104, '', 58, 58, 86, 1.00, '2025-11-25 16:03:32'),
(105, '', 64, 64, 86, 1.00, '2025-11-25 16:03:32'),
(106, '', 57, 57, 86, 1.00, '2025-11-25 16:03:32'),
(107, '', 59, 59, 86, 1.00, '2025-11-25 16:03:32'),
(108, '', 60, 60, 86, 1.00, '2025-11-25 16:03:32'),
(109, '', 57, 57, 87, 1.00, '2025-11-25 16:04:15'),
(110, '', 54, 54, 88, 1.00, '2025-11-25 16:06:16'),
(111, '', 55, 55, 88, 1.00, '2025-11-25 16:06:16'),
(112, '', 56, 56, 88, 1.00, '2025-11-25 16:06:16'),
(113, '', 58, 58, 88, 1.00, '2025-11-25 16:06:16'),
(114, '', 55, 55, 89, 1.00, '2025-11-25 16:08:29'),
(115, '', 58, 58, 90, 1.00, '2025-11-25 16:11:27'),
(116, '', 58, 58, 91, 1.00, '2025-11-25 16:13:09'),
(118, '', 55, 55, 92, 1.00, '2025-11-25 16:15:36'),
(119, '', 56, 56, 92, 1.00, '2025-11-25 16:15:36'),
(120, '', 56, 56, 93, 1.00, '2025-11-25 16:18:15'),
(131, '', 55, 55, 97, 1.00, '2025-11-25 16:21:01'),
(132, '', 55, 55, 98, 1.00, '2025-11-25 16:25:24'),
(133, '', 56, 56, 98, 1.00, '2025-11-25 16:25:24'),
(134, '', 58, 58, 98, 1.00, '2025-11-25 16:25:24'),
(135, '', 58, 58, 99, 1.00, '2025-11-25 16:29:23'),
(136, '', 58, 58, 100, 2.00, '2025-11-25 16:31:52'),
(137, '', 56, 56, 101, 1.00, '2025-11-25 16:34:28'),
(138, '', 55, 55, 102, 1.00, '2025-11-25 16:36:30'),
(139, '', 55, 55, 103, 1.00, '2025-11-25 16:44:44'),
(145, '', 56, 56, 106, 1.00, '2025-11-25 16:58:34'),
(146, '', 64, 64, 106, 1.00, '2025-11-25 16:58:34'),
(147, '', 56, 56, 107, 1.00, '2025-11-25 16:58:57'),
(148, '', 59, 59, 107, 1.00, '2025-11-25 16:58:57'),
(149, '', 63, 63, 107, 1.00, '2025-11-25 16:58:57'),
(150, '', 57, 57, 108, 2.00, '2025-11-25 17:00:00'),
(151, '', 64, 64, 109, 1.00, '2025-11-25 20:58:07'),
(152, '', 57, 57, 109, 1.00, '2025-11-25 20:58:07'),
(153, '', 59, 59, 109, 1.00, '2025-11-25 20:58:07'),
(154, '', 60, 60, 109, 1.00, '2025-11-25 20:58:07'),
(155, '', 61, 61, 109, 1.00, '2025-11-25 20:58:07'),
(156, '', 62, 62, 109, 1.00, '2025-11-25 20:58:07'),
(157, '', 63, 63, 109, 1.00, '2025-11-25 20:58:07'),
(158, '', 57, 57, 110, 3.00, '2025-11-25 20:58:31'),
(174, 'ingredient', 22, 101, 114, 10.00, '2025-11-25 21:35:05'),
(175, 'ingredient', 36, 101, 114, 10.00, '2025-11-25 21:35:05'),
(176, 'ingredient', 34, 101, 114, 10.00, '2025-11-25 21:35:05'),
(177, 'material', 18, 101, 114, 1.00, '2025-11-25 21:35:05'),
(178, 'material', 15, 101, 114, 1.00, '2025-11-25 21:35:05');

-- --------------------------------------------------------

--
-- Table structure for table `materials`
--

CREATE TABLE `materials` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `category` enum('Cups & Lids','Drink Accessories','Takeout Food Packaging') NOT NULL,
  `stock_quantity` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `minimum_threshold` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `materials`
--

INSERT INTO `materials` (`id`, `name`, `category`, `stock_quantity`, `created_at`, `minimum_threshold`) VALUES
(15, 'Straws', 'Drink Accessories', 32.00, '2025-11-10 10:06:58', 45.00),
(16, 'Hot cups', 'Cups & Lids', 100.00, '2025-11-10 10:21:07', 45.00),
(21, 'Cold cups', 'Cups & Lids', 32.00, '2025-12-13 07:22:06', 50.00);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `item_type` enum('Product','Ingredient','Material') NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `message` varchar(255) NOT NULL,
  `status` enum('active','resolved') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `item_type`, `item_name`, `message`, `status`, `created_at`) VALUES
(1, 'Product', 'Blueberry Cheesecake', '0', 'resolved', '2025-12-14 13:50:56'),
(2, 'Product', 'Carrot Cake', '0', 'resolved', '2025-12-14 13:50:56'),
(3, 'Product', 'Crème Brulèe', '0', 'resolved', '2025-12-14 13:50:56'),
(4, 'Product', 'Chocolate Ganache', '0', 'resolved', '2025-12-14 13:50:56'),
(5, 'Product', 'Double Chocolate Cake', '0', 'resolved', '2025-12-14 13:50:56'),
(6, 'Product', 'Cinnamon Rolls', '0', 'resolved', '2025-12-14 13:50:56'),
(7, 'Material', 'Straws', '0', 'resolved', '2025-12-14 13:50:56'),
(8, 'Material', 'Cold cups', '0', 'resolved', '2025-12-14 13:50:56'),
(33, 'Product', 'Blueberry Cheesecake', 'Low stock: Blueberry Cheesecake (0/5)', 'active', '2025-12-14 14:01:23'),
(34, 'Product', 'Carrot Cake', 'Low stock: Carrot Cake (0/5)', 'active', '2025-12-14 14:01:23'),
(35, 'Product', 'Crème Brulèe', 'Low stock: Crème Brulèe (1/5)', 'active', '2025-12-14 14:01:23'),
(36, 'Product', 'Chocolate Ganache', 'Low stock: Chocolate Ganache (0/5)', 'active', '2025-12-14 14:01:23'),
(37, 'Product', 'Double Chocolate Cake', 'Low stock: Double Chocolate Cake (5/5)', 'active', '2025-12-14 14:01:23'),
(38, 'Product', 'Cinnamon Rolls', 'Low stock: Cinnamon Rolls (5/5)', 'active', '2025-12-14 14:01:23'),
(39, 'Material', 'Straws', 'Low stock: Straws (32.00/45.00)', 'active', '2025-12-14 14:01:23'),
(40, 'Material', 'Cold cups', 'Low stock: Cold cups (32.00/50.00)', 'active', '2025-12-14 14:01:23');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `order_date` datetime DEFAULT current_timestamp(),
  `status` varchar(20) DEFAULT 'Completed',
  `customer_name` varchar(100) DEFAULT NULL,
  `discount_type` varchar(10) DEFAULT '',
  `discounted_item_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `total_amount`, `order_date`, `status`, `customer_name`, `discount_type`, `discounted_item_id`) VALUES
(1, 120.00, '2025-07-17 12:00:20', 'Cancelled', NULL, '', NULL),
(2, 445.00, '2025-07-17 12:01:02', 'Cancelled', NULL, '', NULL),
(3, 95.00, '2025-07-17 12:02:22', 'Cancelled', NULL, '', NULL),
(4, 95.00, '2025-07-17 12:16:27', 'Cancelled', NULL, '', NULL),
(5, 95.00, '2025-07-17 12:19:49', 'Cancelled', NULL, '', NULL),
(6, 120.00, '2025-07-17 12:19:53', 'Cancelled', NULL, '', NULL),
(7, 95.00, '2025-07-17 12:32:02', 'Cancelled', NULL, '', NULL),
(8, 275.00, '2025-07-17 13:08:34', 'Cancelled', NULL, '', NULL),
(9, 95.00, '2025-07-17 13:09:28', 'Cancelled', NULL, '', NULL),
(10, 95.00, '2025-07-17 13:35:28', 'Cancelled', '', '', NULL),
(11, 360.00, '2025-07-17 13:35:57', 'Cancelled', '', '', NULL),
(12, 275.00, '2025-07-17 13:39:37', 'Cancelled', 'gene marc', '', NULL),
(13, 95.00, '2025-07-17 13:46:19', 'Cancelled', 'gene', '', NULL),
(14, 95.00, '2025-07-17 13:47:50', 'Cancelled', 'gene', '', NULL),
(15, 180.00, '2025-07-17 13:48:42', 'Cancelled', 'geneee', '', NULL),
(16, 95.00, '2025-07-17 13:55:35', 'Cancelled', 'genee mr', '', NULL),
(17, 275.00, '2025-07-17 14:06:14', 'Cancelled', 'mr j', '', NULL),
(18, 275.00, '2025-07-17 14:11:44', 'Cancelled', 'Jakjak', '', NULL),
(19, 190.00, '2025-07-17 14:13:15', 'Cancelled', 'gg', '', NULL),
(20, 190.00, '2025-07-17 14:13:48', 'Cancelled', 'hehe', '', NULL),
(21, 180.00, '2025-07-17 14:17:12', 'Cancelled', 'she', '', NULL),
(22, 550.00, '2025-07-17 14:32:10', 'Cancelled', 'gene marc llagas', '', NULL),
(23, 1611.00, '2025-07-17 14:36:12', 'Cancelled', 'Mr. Gene Marc Llagas', '', NULL),
(24, 834.00, '2025-07-17 14:45:42', 'Cancelled', 'Mr. Gene Marc Llagas', '', NULL),
(25, 798.00, '2025-07-17 14:56:44', 'Cancelled', 'Mr. Gene Marc Llagas', '', NULL),
(26, 578.00, '2025-07-22 10:50:21', 'Completed', 'Ma\'am Rosiell', '', NULL),
(27, 736.00, '2025-08-09 12:17:03', 'Completed', 'Chris Allen Llagas', '', NULL),
(28, 1905.00, '2025-08-09 12:38:14', 'Completed', 'Allenboy', '', NULL),
(29, 375.00, '2025-08-10 22:55:00', 'Completed', 'gene', '', NULL),
(30, 665.00, '2025-08-18 10:42:16', 'Completed', 'Gene', '', NULL),
(31, 95.00, '2025-08-18 10:54:32', 'Completed', 'G', '', NULL),
(32, 285.00, '2025-08-18 10:57:38', 'Completed', 'gene', '', NULL),
(33, 630.00, '2025-08-18 11:22:02', 'Completed', 'Shailyn', '', NULL),
(34, 450.00, '2025-09-28 11:50:25', 'Completed', 'koy', '', NULL),
(35, 175.00, '2025-09-28 12:36:32', 'Completed', 'gg', '', NULL),
(36, 370.00, '2025-09-28 12:39:16', 'Completed', 'swsw', '', NULL),
(37, 1360.00, '2025-09-29 00:33:34', 'Completed', 'Gene Marc', '', NULL),
(38, 75.00, '2025-11-10 16:41:02', 'Completed', 'gene', '', NULL),
(39, 436.00, '2025-11-10 17:02:00', 'Completed', 'lola nid', 'senior', NULL),
(40, 2255.00, '2025-11-10 17:09:06', 'Completed', 'Gene Marc B. Llagas', '', NULL),
(41, 60.00, '2025-11-10 17:56:01', 'Completed', 'gg', 'senior', NULL),
(42, 225.00, '2025-11-18 10:04:34', 'Completed', 'Gene Marc', '', NULL),
(43, 225.00, '2025-11-18 10:04:37', 'Completed', 'Gene Marc', '', NULL),
(44, 225.00, '2025-11-18 10:16:06', 'Completed', 'Gene Marc', '', NULL),
(45, 300.00, '2025-11-18 10:27:23', 'Completed', 'Gene Again', '', NULL),
(46, 300.00, '2025-11-18 10:30:27', 'Completed', 'Gene Again', '', NULL),
(47, 300.00, '2025-11-18 10:31:31', 'Completed', 'Gene Again', '', NULL),
(48, 225.00, '2025-11-18 10:33:09', 'Completed', 'gagas', '', NULL),
(49, 450.00, '2025-11-18 10:50:06', 'Completed', 'Hina', '', NULL),
(50, 225.00, '2025-11-18 10:53:51', 'Completed', 'Hey', '', NULL),
(51, 204.00, '2025-11-21 01:04:50', 'Completed', 'allen', 'senior', NULL),
(52, 825.00, '2025-11-25 12:24:59', 'Completed', 'asdasd', '', NULL),
(53, 372.00, '2025-11-25 12:41:26', 'Completed', 'asdas', 'pwd', NULL),
(54, 1000.00, '2025-11-25 12:42:56', 'Completed', 'asdas', '', NULL),
(55, 375.00, '2025-11-25 12:43:35', 'Completed', 'sasd', '', NULL),
(56, 825.00, '2025-11-25 12:46:42', 'Completed', 'asd', '', NULL),
(57, 585.00, '2025-11-25 12:55:21', 'Completed', 'asdas', '', NULL),
(58, 585.00, '2025-11-25 13:32:39', 'Completed', 'asdas', 'pwd', NULL),
(59, 585.00, '2025-11-25 13:32:43', 'Completed', 'asdasasdasd', 'pwd', NULL),
(60, 60.00, '2025-11-25 13:32:58', 'Completed', 'asdasd', 'pwd', NULL),
(61, 75.00, '2025-11-25 13:33:30', 'Completed', 'asdas', '', NULL),
(62, 300.00, '2025-11-25 13:34:00', 'Completed', 'asdasd', '', NULL),
(63, 75.00, '2025-11-25 13:34:30', 'Completed', 'asdasdasd', '', NULL),
(64, 60.00, '2025-11-25 13:37:39', 'Completed', 'asdas', 'pwd', NULL),
(65, 60.00, '2025-11-25 13:37:42', 'Completed', 'asdas', 'pwd', NULL),
(66, 60.00, '2025-11-25 13:37:46', 'Completed', 'asdas', 'pwd', NULL),
(67, 135.00, '2025-11-25 13:40:02', 'Completed', 'asd', 'pwd', NULL),
(68, 135.00, '2025-11-25 13:40:05', 'Completed', 'asd', 'pwd', NULL),
(69, 60.00, '2025-11-25 13:42:07', 'Completed', 'asd', 'pwd', NULL),
(70, 75.00, '2025-11-25 13:42:36', 'Completed', 'asd', '', NULL),
(71, 75.00, '2025-11-25 13:43:12', 'Completed', 'asd', '', NULL),
(72, 75.00, '2025-11-25 13:44:30', 'Completed', 'asdasd', '', NULL),
(73, 75.00, '2025-11-25 13:48:03', 'Completed', 'asdas', '', NULL),
(74, 135.00, '2025-11-25 13:51:00', 'Completed', 'asd', 'pwd', 88),
(75, 60.00, '2025-11-25 13:51:23', 'Completed', 'asdasd', 'senior', 88),
(76, 60.00, '2025-11-25 13:51:41', 'Completed', 'asd', 'pwd', 88),
(77, 672.00, '2025-11-25 13:53:20', 'Completed', 'asdasd', 'pwd', 54),
(78, 627.00, '2025-11-25 13:54:16', 'Completed', 'asd', 'senior', 54),
(79, 6072.00, '2025-11-25 14:12:54', 'Completed', 'asdasd', 'pwd', 54),
(80, 75.00, '2025-11-25 14:13:31', 'Completed', 'asdasd', '', NULL),
(81, 210.00, '2025-11-25 14:14:08', 'Completed', 'asdasd', 'pwd', 88),
(82, 360.00, '2025-11-25 14:45:37', 'Completed', 'asdas', 'pwd', 88),
(83, 672.00, '2025-11-25 15:18:33', 'Completed', 'asdasd', 'pwd', 54),
(84, 3837.00, '2025-11-25 15:54:56', 'Completed', 'asd', 'pwd', 54),
(85, 1977.00, '2025-11-25 16:00:13', 'Completed', 'asdasd', 'pwd', 54),
(86, 1347.00, '2025-11-25 16:03:32', 'Completed', 'asd', 'pwd', 54),
(87, 156.00, '2025-11-25 16:04:15', 'Completed', 'asd', 'pwd', 57),
(88, 705.00, '2025-11-25 16:06:16', 'Completed', 'asd', '', NULL),
(89, 175.00, '2025-11-25 16:08:29', 'Completed', 'asd', '', NULL),
(90, 190.00, '2025-11-25 16:11:27', 'Completed', 'asd', '', NULL),
(91, 190.00, '2025-11-25 16:13:09', 'Completed', 'asd', '', NULL),
(92, 435.00, '2025-11-25 16:15:36', 'Completed', 'asd', '', NULL),
(93, 175.00, '2025-11-25 16:18:15', 'Completed', 'asd', '', NULL),
(94, 75.00, '2025-11-25 16:18:49', 'Completed', 'asd', '', NULL),
(95, 95.00, '2025-11-25 16:19:52', 'Completed', 'asd', '', NULL),
(96, 75.00, '2025-11-25 16:20:36', 'Completed', 'asd', '', NULL),
(97, 285.00, '2025-11-25 16:21:01', 'Completed', 'asd', '', NULL),
(98, 505.00, '2025-11-25 16:25:24', 'Completed', 'asdasd', 'pwd', 55),
(99, 190.00, '2025-11-25 16:29:23', 'Completed', 'asd', '', NULL),
(100, 380.00, '2025-11-25 16:31:52', 'Completed', 'asdas', '', NULL),
(101, 175.00, '2025-11-25 16:34:28', 'Completed', 'asd', '', NULL),
(102, 175.00, '2025-11-25 16:36:29', 'Completed', 'asd', '', NULL),
(103, 175.00, '2025-11-25 16:44:44', 'Completed', 'asd', '', NULL),
(104, 75.00, '2025-11-25 16:49:34', 'Completed', 'asdasd', '', NULL),
(105, 350.00, '2025-11-25 16:50:15', 'Completed', 'asdasd', '', NULL),
(106, 260.00, '2025-11-25 16:58:34', 'Completed', 'dasd', 'pwd', NULL),
(107, 560.00, '2025-11-25 16:58:57', 'Completed', 'asdasd', '', NULL),
(108, 351.00, '2025-11-25 17:00:00', 'Completed', 'asdasd', 'pwd', 57),
(109, 1213.00, '2025-11-25 20:58:07', 'Completed', 'asd', 'pwd', 64),
(110, 546.00, '2025-11-25 20:58:31', 'Completed', 'asd', 'pwd', 57),
(111, 288.80, '2025-11-25 21:14:07', 'Completed', 'asd', 'pwd', 99),
(112, 285.00, '2025-11-25 21:19:41', 'Completed', 'asdas', 'pwd', 100),
(113, 135.00, '2025-11-25 21:23:22', 'Completed', 'asdsad', 'pwd', 100),
(114, 100.00, '2025-11-25 21:35:05', 'Completed', 'asd', '', NULL),
(115, 75.00, '2025-12-13 15:08:47', 'Completed', 'gene', '', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `price`) VALUES
(1, 1, 22, 1, 120.00),
(2, 2, 24, 1, 95.00),
(3, 2, 23, 1, 95.00),
(4, 2, 25, 3, 85.00),
(5, 3, 17, 1, 95.00),
(6, 4, 24, 1, 95.00),
(7, 5, 17, 1, 95.00),
(8, 6, 22, 1, 120.00),
(9, 7, 17, 1, 95.00),
(10, 8, 38, 1, 95.00),
(11, 8, 40, 1, 95.00),
(12, 8, 39, 1, 85.00),
(13, 9, 38, 1, 95.00),
(14, 10, 38, 1, 95.00),
(15, 11, 39, 2, 85.00),
(16, 11, 40, 2, 95.00),
(17, 12, 38, 1, 95.00),
(18, 12, 40, 1, 95.00),
(19, 12, 39, 1, 85.00),
(20, 13, 42, 1, 95.00),
(21, 14, 42, 1, 95.00),
(22, 15, 39, 1, 85.00),
(23, 15, 40, 1, 95.00),
(24, 16, 42, 1, 95.00),
(25, 17, 42, 1, 95.00),
(26, 17, 40, 1, 95.00),
(27, 17, 39, 1, 85.00),
(28, 18, 39, 1, 85.00),
(29, 18, 40, 1, 95.00),
(30, 18, 42, 1, 95.00),
(31, 19, 42, 1, 95.00),
(32, 19, 40, 1, 95.00),
(33, 20, 42, 1, 95.00),
(34, 20, 40, 1, 95.00),
(35, 21, 40, 1, 95.00),
(36, 21, 39, 1, 85.00),
(37, 22, 42, 1, 95.00),
(38, 22, 40, 3, 95.00),
(39, 22, 39, 2, 85.00),
(40, 23, 42, 2, 95.00),
(41, 23, 43, 3, 120.00),
(42, 23, 44, 1, 95.00),
(43, 23, 47, 2, 99.00),
(44, 23, 48, 2, 99.00),
(45, 23, 40, 1, 95.00),
(46, 23, 46, 2, 60.00),
(47, 23, 39, 3, 85.00),
(48, 23, 45, 2, 50.00),
(49, 24, 42, 1, 95.00),
(50, 24, 48, 2, 99.00),
(51, 24, 39, 1, 85.00),
(52, 24, 46, 1, 60.00),
(53, 24, 47, 4, 99.00),
(54, 25, 50, 1, 95.00),
(55, 25, 43, 1, 120.00),
(56, 25, 44, 1, 95.00),
(57, 25, 47, 1, 99.00),
(58, 25, 48, 1, 99.00),
(59, 25, 40, 1, 95.00),
(60, 25, 49, 1, 60.00),
(61, 25, 51, 1, 85.00),
(62, 25, 45, 1, 50.00),
(63, 26, 44, 4, 95.00),
(64, 26, 47, 2, 99.00),
(65, 27, 55, 2, 120.00),
(66, 27, 47, 2, 99.00),
(67, 27, 58, 2, 99.00),
(68, 27, 45, 2, 50.00),
(69, 28, 47, 2, 99.00),
(70, 28, 58, 3, 99.00),
(71, 28, 40, 3, 95.00),
(72, 28, 45, 3, 50.00),
(73, 28, 56, 3, 85.00),
(74, 28, 49, 2, 60.00),
(75, 28, 44, 1, 120.00),
(76, 28, 57, 1, 120.00),
(77, 28, 50, 1, 120.00),
(78, 28, 55, 1, 120.00),
(79, 28, 52, 1, 120.00),
(80, 29, 67, 5, 75.00),
(81, 30, 1, 1, 75.00),
(82, 30, 3, 1, 95.00),
(83, 30, 2, 3, 165.00),
(84, 31, 6, 1, 95.00),
(85, 32, 6, 3, 95.00),
(86, 33, 70, 4, 75.00),
(87, 33, 54, 2, 165.00),
(88, 34, 66, 2, 225.00),
(89, 35, 78, 1, 75.00),
(90, 35, 22, 1, 100.00),
(91, 36, 78, 2, 75.00),
(92, 36, 26, 2, 110.00),
(93, 37, 79, 1, 75.00),
(94, 37, 15, 1, 90.00),
(95, 37, 41, 1, 135.00),
(96, 37, 50, 1, 100.00),
(97, 37, 54, 1, 165.00),
(98, 37, 59, 1, 200.00),
(99, 37, 62, 1, 185.00),
(100, 37, 66, 1, 225.00),
(101, 37, 69, 1, 185.00),
(103, 39, 73, 1, 100.00),
(104, 39, 50, 1, 100.00),
(105, 39, 53, 1, 120.00),
(106, 39, 66, 1, 225.00),
(108, 40, 15, 1, 90.00),
(109, 40, 74, 2, 150.00),
(110, 40, 44, 1, 150.00),
(111, 40, 61, 1, 185.00),
(112, 40, 54, 1, 165.00),
(113, 40, 55, 1, 175.00),
(114, 40, 56, 1, 175.00),
(115, 40, 58, 1, 190.00),
(116, 40, 65, 1, 185.00),
(117, 40, 66, 1, 225.00),
(118, 40, 67, 1, 185.00),
(119, 40, 68, 1, 155.00),
(133, 52, 54, 5, 165.00),
(134, 53, 54, 2, 165.00),
(139, 56, 54, 5, 165.00),
(140, 57, 85, 2, 95.00),
(141, 57, 86, 1, 95.00),
(153, 77, 54, 1, 165.00),
(154, 77, 55, 1, 175.00),
(155, 77, 56, 1, 175.00),
(156, 77, 58, 1, 190.00),
(157, 78, 54, 4, 165.00),
(158, 79, 54, 37, 165.00),
(162, 83, 54, 1, 165.00),
(163, 83, 55, 1, 175.00),
(164, 83, 56, 1, 175.00),
(165, 83, 58, 1, 190.00),
(166, 84, 54, 2, 165.00),
(167, 84, 55, 2, 175.00),
(168, 84, 56, 2, 175.00),
(169, 84, 58, 2, 190.00),
(170, 84, 64, 2, 85.00),
(171, 84, 57, 2, 195.00),
(172, 84, 59, 2, 200.00),
(173, 84, 60, 2, 195.00),
(174, 84, 61, 2, 185.00),
(175, 84, 62, 2, 185.00),
(176, 84, 63, 2, 185.00),
(177, 85, 54, 1, 165.00),
(178, 85, 55, 1, 175.00),
(179, 85, 56, 1, 175.00),
(180, 85, 58, 1, 190.00),
(181, 85, 64, 1, 85.00),
(182, 85, 57, 1, 195.00),
(183, 85, 59, 1, 200.00),
(184, 85, 60, 1, 195.00),
(185, 85, 61, 1, 185.00),
(186, 85, 62, 1, 185.00),
(187, 85, 63, 1, 185.00),
(189, 86, 54, 1, 165.00),
(190, 86, 55, 1, 175.00),
(191, 86, 56, 1, 175.00),
(192, 86, 58, 1, 190.00),
(193, 86, 64, 1, 85.00),
(194, 86, 57, 1, 195.00),
(195, 86, 59, 1, 200.00),
(196, 86, 60, 1, 195.00),
(197, 87, 57, 1, 195.00),
(198, 88, 54, 1, 165.00),
(199, 88, 55, 1, 175.00),
(200, 88, 56, 1, 175.00),
(201, 88, 58, 1, 190.00),
(202, 89, 55, 1, 175.00),
(203, 90, 58, 1, 190.00),
(204, 91, 58, 1, 190.00),
(206, 92, 55, 1, 175.00),
(207, 92, 56, 1, 175.00),
(208, 93, 56, 1, 175.00),
(210, 95, 84, 1, 95.00),
(212, 97, 26, 1, 110.00),
(213, 97, 55, 1, 175.00),
(214, 98, 55, 1, 175.00),
(215, 98, 56, 1, 175.00),
(216, 98, 58, 1, 190.00),
(217, 99, 58, 1, 190.00),
(218, 100, 58, 2, 190.00),
(219, 101, 56, 1, 175.00),
(220, 102, 55, 1, 175.00),
(221, 103, 55, 1, 175.00),
(223, 105, 20, 1, 100.00),
(224, 105, 16, 1, 85.00),
(225, 105, 54, 1, 165.00),
(226, 106, 56, 1, 175.00),
(227, 106, 64, 1, 85.00),
(228, 107, 56, 1, 175.00),
(229, 107, 59, 1, 200.00),
(230, 107, 63, 1, 185.00),
(231, 108, 57, 2, 195.00),
(232, 109, 64, 1, 85.00),
(233, 109, 57, 1, 195.00),
(234, 109, 59, 1, 200.00),
(235, 109, 60, 1, 195.00),
(236, 109, 61, 1, 185.00),
(237, 109, 62, 1, 185.00),
(238, 109, 63, 1, 185.00),
(239, 110, 57, 3, 195.00),
(243, 114, 101, 1, 100.00);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `category` enum('Coffee','Hot & Cold Coffee Based','Matcha Series','Non-Coffee','Iced Blended','Refreshers','Cakes & Pastries','Starters') NOT NULL,
  `price` double NOT NULL,
  `status` enum('Active','Archived','','') NOT NULL,
  `source` enum('in-house','supplier') DEFAULT 'in-house',
  `stock_quantity` int(11) NOT NULL DEFAULT 0,
  `minimum_threshold` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `category`, `price`, `status`, `source`, `stock_quantity`, `minimum_threshold`) VALUES
(11, 'Hazelnut Americano', 'Coffee', 95, 'Active', 'in-house', 0, 0),
(14, 'Orange Cappuccino', 'Hot & Cold Coffee Based', 95, 'Active', 'in-house', 0, 0),
(15, 'Cappuccino', 'Hot & Cold Coffee Based', 90, 'Active', 'in-house', 0, 0),
(16, 'Cafe Latte', 'Hot & Cold Coffee Based', 85, 'Active', 'in-house', 0, 0),
(17, 'Hazelnut Latte', 'Hot & Cold Coffee Based', 100, 'Active', 'in-house', 0, 0),
(18, 'Toffee Latte', 'Hot & Cold Coffee Based', 110, 'Active', 'in-house', 0, 0),
(19, 'Spanish Latte', 'Hot & Cold Coffee Based', 95, 'Active', 'in-house', 0, 0),
(20, 'Brown Sugar Latte', 'Hot & Cold Coffee Based', 100, 'Active', 'in-house', 0, 0),
(21, 'Cafe Mocha', 'Hot & Cold Coffee Based', 95, 'Active', 'in-house', 0, 0),
(22, 'Minty Mocha', 'Hot & Cold Coffee Based', 100, 'Active', 'in-house', 0, 0),
(23, 'Mocha Caramel', 'Hot & Cold Coffee Based', 100, 'Active', 'in-house', 0, 0),
(25, 'Sea Salt Caramel', 'Hot & Cold Coffee Based', 130, 'Active', 'in-house', 0, 0),
(26, 'Caramel Macchiato', 'Hot & Cold Coffee Based', 110, 'Active', 'in-house', 0, 0),
(27, 'Cinnamon Latte', 'Hot & Cold Coffee Based', 100, 'Active', 'in-house', 0, 0),
(28, 'Honey Latte', 'Hot & Cold Coffee Based', 100, 'Active', 'in-house', 0, 0),
(29, 'Vanilla Latte', 'Hot & Cold Coffee Based', 130, 'Active', 'in-house', 0, 0),
(30, 'Mocha Cinnamon Latte', 'Hot & Cold Coffee Based', 100, 'Active', 'in-house', 0, 0),
(31, 'Matcha Latte', 'Matcha Series', 120, 'Active', 'in-house', 0, 0),
(32, 'Sea Salt Matcha', 'Matcha Series', 135, 'Active', 'in-house', 0, 0),
(33, 'Minty Matcha', 'Matcha Series', 140, 'Active', 'in-house', 0, 0),
(35, 'Dirty Matcha', 'Matcha Series', 150, 'Active', 'in-house', 0, 0),
(36, 'Brown Sugar Matcha', 'Matcha Series', 150, 'Active', 'in-house', 0, 0),
(37, 'Chocolate', 'Non-Coffee', 95, 'Active', 'in-house', 0, 0),
(38, 'Minty Choco', 'Non-Coffee', 100, 'Active', 'in-house', 0, 0),
(39, 'Choco Caramel', 'Non-Coffee', 100, 'Active', 'in-house', 0, 0),
(40, 'Milky Strawberry', 'Non-Coffee', 100, 'Active', 'in-house', 0, 0),
(41, 'Brown Sugar (W/Coffee)', 'Iced Blended', 135, 'Active', 'in-house', 0, 0),
(42, 'Java Chips (W/Coffee)', 'Iced Blended', 140, 'Active', 'in-house', 0, 0),
(43, 'Mocha Cinnamon (W/Coffee)', 'Iced Blended', 140, 'Active', 'in-house', 0, 0),
(44, 'White Mocha (W/Coffee)', 'Iced Blended', 150, 'Active', 'in-house', 0, 0),
(45, 'Vanilla Bean (W/Coffee)', 'Iced Blended', 175, 'Active', 'in-house', 0, 0),
(46, 'Chocolate Milkshake', 'Iced Blended', 135, 'Active', 'in-house', 0, 0),
(47, 'Choco Cinnamon', 'Iced Blended', 135, 'Active', 'in-house', 0, 0),
(48, 'Strawberry N Cream', 'Iced Blended', 145, 'Active', 'in-house', 0, 0),
(49, 'Matcha Frappe', 'Iced Blended', 170, 'Active', 'in-house', 0, 0),
(50, 'Fizzy lemon', 'Refreshers', 100, 'Active', 'in-house', 0, 0),
(51, 'Virgin Mojito', 'Refreshers', 110, 'Active', 'in-house', 0, 0),
(52, 'Strawberry Basil Lemon', 'Refreshers', 115, 'Active', 'in-house', 0, 0),
(53, 'Blue Strawberry Soda', 'Refreshers', 120, 'Active', 'in-house', 0, 0),
(54, 'Basq', 'Cakes & Pastries', 165, 'Active', 'in-house', 10, 5),
(55, 'Blueberry Cheesecake', 'Cakes & Pastries', 175, 'Active', 'in-house', 0, 5),
(56, 'Carrot Cake', 'Cakes & Pastries', 175, 'Active', 'in-house', 0, 5),
(57, 'Crème Brulèe', 'Cakes & Pastries', 195, 'Active', 'in-house', 1, 5),
(58, 'Chocolate Ganache', 'Cakes & Pastries', 190, 'Active', 'in-house', 0, 5),
(59, 'Double Chocolate Cake', 'Cakes & Pastries', 200, 'Active', 'in-house', 5, 5),
(60, 'Dulce de Leche', 'Cakes & Pastries', 195, 'Active', 'in-house', 6, 5),
(61, 'Red Velvet Cake', 'Cakes & Pastries', 185, 'Active', 'in-house', 7, 5),
(62, 'Ube Macapuno Cake', 'Cakes & Pastries', 185, 'Active', 'in-house', 7, 5),
(63, 'White Choco Matcha Cheesecake', 'Cakes & Pastries', 185, 'Active', 'in-house', 6, 5),
(64, 'Cinnamon Rolls', 'Cakes & Pastries', 85, 'Active', 'in-house', 5, 5),
(65, 'Nachos Solo', 'Starters', 185, 'Active', 'in-house', 0, 0),
(66, 'Nachos Grande', 'Starters', 225, 'Active', 'in-house', 0, 0),
(67, 'Onion Rings', 'Starters', 185, 'Active', 'in-house', 0, 0),
(68, 'Plain Fries', 'Starters', 155, 'Active', 'in-house', 0, 0),
(69, 'Sour & Cream Fries', 'Starters', 185, 'Active', 'in-house', 0, 0),
(73, 'Blanco', 'Hot & Cold Coffee Based', 100, 'Active', 'in-house', 0, 0),
(74, 'Strawberry Matcha', 'Matcha Series', 150, 'Active', 'in-house', 0, 0),
(75, 'White Mocha', 'Hot & Cold Coffee Based', 130, 'Active', 'in-house', 0, 0),
(84, 'Toffee Americano', 'Coffee', 95, 'Active', 'in-house', 0, 0),
(85, 'Orange Americano', 'Coffee', 95, 'Active', 'in-house', 0, 0),
(86, 'Sea Salt Americano', 'Coffee', 95, 'Active', 'in-house', 0, 0),
(96, 'Brown Sugar Americano', 'Coffee', 95, 'Active', 'in-house', 0, 0),
(101, 'Coffe Salad', 'Coffee', 100, 'Active', 'in-house', 0, 0),
(106, 'Americano Condensato', 'Coffee', 85, 'Active', 'in-house', 0, 0),
(110, 'Americano', 'Coffee', 75, 'Active', 'in-house', 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `product_ingredients`
--

CREATE TABLE `product_ingredients` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `ingredient_id` int(11) NOT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT 0.00,
  `unit` varchar(50) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_ingredients`
--

INSERT INTO `product_ingredients` (`id`, `product_id`, `ingredient_id`, `quantity`, `unit`) VALUES
(12, 101, 22, 10.00, ''),
(13, 101, 36, 10.00, ''),
(14, 101, 34, 10.00, '');

-- --------------------------------------------------------

--
-- Table structure for table `product_materials`
--

CREATE TABLE `product_materials` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `material_id` int(11) NOT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT 0.00,
  `unit` varchar(50) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_materials`
--

INSERT INTO `product_materials` (`id`, `product_id`, `material_id`, `quantity`, `unit`) VALUES
(8, 101, 15, 1.00, '');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','cashier') DEFAULT 'admin'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`) VALUES
(3, 'admin', 'c93ccd78b2076528346216b3b2f701e6', 'admin'),
(7, 'cashier1', '2128e681b001cc5e1d5d5f1ffa5ed9e8', 'cashier');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `archived_ingredients`
--
ALTER TABLE `archived_ingredients`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `archived_items`
--
ALTER TABLE `archived_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `archived_materials`
--
ALTER TABLE `archived_materials`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `archived_products`
--
ALTER TABLE `archived_products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ingredients`
--
ALTER TABLE `ingredients`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `inventory_log`
--
ALTER TABLE `inventory_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `inventory_log_ibfk_1` (`product_id`);

--
-- Indexes for table `materials`
--
ALTER TABLE `materials`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_notification` (`item_type`,`item_name`,`message`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `product_ingredients`
--
ALTER TABLE `product_ingredients`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `ingredient_id` (`ingredient_id`);

--
-- Indexes for table `product_materials`
--
ALTER TABLE `product_materials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `material_id` (`material_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `archived_ingredients`
--
ALTER TABLE `archived_ingredients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `archived_items`
--
ALTER TABLE `archived_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `archived_materials`
--
ALTER TABLE `archived_materials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `archived_products`
--
ALTER TABLE `archived_products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ingredients`
--
ALTER TABLE `ingredients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;

--
-- AUTO_INCREMENT for table `inventory_log`
--
ALTER TABLE `inventory_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=184;

--
-- AUTO_INCREMENT for table `materials`
--
ALTER TABLE `materials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=241;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=116;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=245;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=111;

--
-- AUTO_INCREMENT for table `product_ingredients`
--
ALTER TABLE `product_ingredients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `product_materials`
--
ALTER TABLE `product_materials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `inventory_log`
--
ALTER TABLE `inventory_log`
  ADD CONSTRAINT `inventory_log_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `inventory_log_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);

--
-- Constraints for table `product_ingredients`
--
ALTER TABLE `product_ingredients`
  ADD CONSTRAINT `product_ingredients_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_ingredients_ibfk_2` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredients` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `product_materials`
--
ALTER TABLE `product_materials`
  ADD CONSTRAINT `product_materials_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_materials_ibfk_2` FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
