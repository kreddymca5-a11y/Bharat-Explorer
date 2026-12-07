-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Database: Bharat Explorer
-- Updated: Intelligent Itinerary Generation

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;


-- --------------------------------------------------------
-- Table structure for table `admins`
-- --------------------------------------------------------

CREATE TABLE `admins` (
    `id` int(11) NOT NULL,
    `name` varchar(100) NOT NULL,
    `email` varchar(150) NOT NULL,
    `password` varchar(255) NOT NULL,
    `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------
-- Table structure for table `bookings`
-- --------------------------------------------------------

CREATE TABLE `bookings` (
    `id` int(11) NOT NULL,
    `user_id` int(11) NOT NULL,
    `destination_id` int(11) NOT NULL,
    `travel_date` date NOT NULL,
    `created_at` timestamp NULL DEFAULT current_timestamp(),
    `request_token` char(64)
        CHARACTER SET ascii
        COLLATE ascii_bin
        DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------
-- Table structure for table `destinations`
-- --------------------------------------------------------

CREATE TABLE `destinations` (
    `id` int(11) NOT NULL,
    `name` varchar(150) NOT NULL,
    `state` varchar(100) DEFAULT NULL,
    `description` text DEFAULT NULL,
    `image` varchar(255) DEFAULT NULL,
    `latitude` decimal(10,8) DEFAULT NULL,
    `longitude` decimal(11,8) DEFAULT NULL,
    `category` varchar(100) DEFAULT NULL,
    `estimated_cost` decimal(10,2) DEFAULT NULL,
    `daily_cost_per_person` decimal(10,2) DEFAULT NULL,
    `best_season` varchar(100) DEFAULT NULL,
    `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------
-- Table structure for table `favorites`
-- --------------------------------------------------------

CREATE TABLE `favorites` (
    `id` int(11) NOT NULL,
    `user_id` int(11) NOT NULL,
    `destination_id` int(11) NOT NULL,
    `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------
-- Table structure for table `hotels`
-- --------------------------------------------------------

CREATE TABLE `hotels` (
    `id` int(11) NOT NULL,
    `destination_id` int(11) NOT NULL,
    `hotel_name` varchar(150) NOT NULL,
    `location` varchar(255) DEFAULT NULL,
    `price_per_night` decimal(10,2) DEFAULT NULL,
    `description` text DEFAULT NULL,
    `image` varchar(255) DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------
-- Table structure for table `notifications`
-- --------------------------------------------------------

CREATE TABLE `notifications` (
    `id` bigint(20) UNSIGNED NOT NULL,
    `user_id` int(11) NOT NULL,
    `title` varchar(150) NOT NULL,
    `message` varchar(1000) NOT NULL,
    `is_read` tinyint(1) NOT NULL DEFAULT 0,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------
-- Table structure for table `reviews`
-- --------------------------------------------------------

CREATE TABLE `reviews` (
    `id` int(11) NOT NULL,
    `user_id` int(11) NOT NULL,
    `destination_id` int(11) NOT NULL,
    `rating` int(11) NOT NULL,
    `review_text` text DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------
-- Table structure for table `saved_itineraries`
-- Updated with traveller-count support
-- --------------------------------------------------------

CREATE TABLE `saved_itineraries` (
    `id` int(11) NOT NULL,
    `user_id` int(11) NOT NULL,
    `destination_id` int(11) NOT NULL,
    `travel_days` tinyint(3) UNSIGNED NOT NULL,
    `number_of_travellers` smallint(5) UNSIGNED DEFAULT NULL,
    `total_budget` decimal(10,2) NOT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------
-- Table structure for table `saved_itinerary_days`
-- --------------------------------------------------------

CREATE TABLE `saved_itinerary_days` (
    `id` int(11) NOT NULL,
    `itinerary_id` int(11) NOT NULL,
    `day_number` tinyint(3) UNSIGNED NOT NULL,
    `morning` text NOT NULL,
    `afternoon` text NOT NULL,
    `evening` text NOT NULL,
    `is_flexible` tinyint(1) NOT NULL DEFAULT 0,
    `hotel_estimate` decimal(10,2) DEFAULT NULL,
    `food_estimate` decimal(10,2) DEFAULT NULL,
    `transport_estimate` decimal(10,2) DEFAULT NULL,
    `sightseeing_estimate` decimal(10,2) DEFAULT NULL,
    `other_estimate` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------
-- Table structure for table `trip_expenses`
-- --------------------------------------------------------

CREATE TABLE `trip_expenses` (
    `id` int(11) NOT NULL,
    `trip_id` int(11) NOT NULL,

    `category` enum(
        'transport',
        'hotel',
        'food',
        'sightseeing',
        'shopping',
        'other'
    ) NOT NULL,

    `description` varchar(255) DEFAULT NULL,
    `amount` decimal(10,2) NOT NULL,
    `expense_date` date NOT NULL,
    `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------
-- Table structure for table `trip_plans`
-- --------------------------------------------------------

CREATE TABLE `trip_plans` (
    `id` int(11) NOT NULL,
    `user_id` int(11) NOT NULL,
    `destination_id` int(11) NOT NULL,
    `trip_name` varchar(150) NOT NULL,
    `start_date` date NOT NULL,
    `end_date` date NOT NULL,
    `number_of_people` int(11) DEFAULT 1,
    `estimated_budget` decimal(10,2) DEFAULT 0.00,

    `status` enum(
        'planned',
        'ongoing',
        'completed',
        'cancelled'
    ) DEFAULT 'planned',

    `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------

CREATE TABLE `users` (
    `id` int(11) NOT NULL,
    `name` varchar(100) NOT NULL,
    `email` varchar(150) NOT NULL,
    `password` varchar(255) NOT NULL,
    `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- ========================================================
-- INDEXES FOR EXISTING TABLES
-- ========================================================


-- Indexes for table `admins`

ALTER TABLE `admins`
    ADD PRIMARY KEY (`id`),
    ADD UNIQUE KEY `email` (`email`);


-- Indexes for table `bookings`

ALTER TABLE `bookings`
    ADD PRIMARY KEY (`id`),

    ADD UNIQUE KEY `uq_user_destination_date`
        (`user_id`, `destination_id`, `travel_date`),

    ADD UNIQUE KEY `uq_bookings_request_token`
        (`request_token`),

    ADD KEY `destination_id` (`destination_id`);


-- Indexes for table `destinations`

ALTER TABLE `destinations`
    ADD PRIMARY KEY (`id`);


-- Indexes for table `favorites`

ALTER TABLE `favorites`
    ADD PRIMARY KEY (`id`),

    ADD UNIQUE KEY `unique_favorite`
        (`user_id`, `destination_id`),

    ADD KEY `destination_id` (`destination_id`);


-- Indexes for table `hotels`

ALTER TABLE `hotels`
    ADD PRIMARY KEY (`id`),
    ADD KEY `destination_id` (`destination_id`);


-- Indexes for table `notifications`

ALTER TABLE `notifications`
    ADD PRIMARY KEY (`id`),

    ADD KEY `idx_notifications_user`
        (`user_id`, `is_read`, `created_at`);


-- Indexes for table `reviews`

ALTER TABLE `reviews`
    ADD PRIMARY KEY (`id`),

    ADD UNIQUE KEY `unique_user_destination`
        (`user_id`, `destination_id`),

    ADD KEY `destination_id` (`destination_id`);


-- Indexes for table `saved_itineraries`

ALTER TABLE `saved_itineraries`
    ADD PRIMARY KEY (`id`),

    ADD KEY `idx_itinerary_user`
        (`user_id`),

    ADD KEY `idx_itinerary_destination`
        (`destination_id`);


-- Indexes for table `saved_itinerary_days`

ALTER TABLE `saved_itinerary_days`
    ADD PRIMARY KEY (`id`),

    ADD UNIQUE KEY `uq_itinerary_day`
        (`itinerary_id`, `day_number`);


-- Indexes for table `trip_expenses`

ALTER TABLE `trip_expenses`
    ADD PRIMARY KEY (`id`),
    ADD KEY `trip_id` (`trip_id`);


-- Indexes for table `trip_plans`

ALTER TABLE `trip_plans`
    ADD PRIMARY KEY (`id`),
    ADD KEY `user_id` (`user_id`),
    ADD KEY `destination_id` (`destination_id`);


-- Indexes for table `users`

ALTER TABLE `users`
    ADD PRIMARY KEY (`id`),
    ADD UNIQUE KEY `email` (`email`);


-- ========================================================
-- AUTO_INCREMENT FOR EXISTING TABLES
-- ========================================================


-- AUTO_INCREMENT for table `admins`

ALTER TABLE `admins`
    MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;


-- AUTO_INCREMENT for table `bookings`

ALTER TABLE `bookings`
    MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;


-- AUTO_INCREMENT for table `destinations`

ALTER TABLE `destinations`
    MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;


-- AUTO_INCREMENT for table `favorites`

ALTER TABLE `favorites`
    MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;


-- AUTO_INCREMENT for table `hotels`

ALTER TABLE `hotels`
    MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;


-- AUTO_INCREMENT for table `notifications`

ALTER TABLE `notifications`
    MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;


-- AUTO_INCREMENT for table `reviews`

ALTER TABLE `reviews`
    MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;


-- AUTO_INCREMENT for table `saved_itineraries`

ALTER TABLE `saved_itineraries`
    MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;


-- AUTO_INCREMENT for table `saved_itinerary_days`

ALTER TABLE `saved_itinerary_days`
    MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;


-- AUTO_INCREMENT for table `trip_expenses`

ALTER TABLE `trip_expenses`
    MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;


-- AUTO_INCREMENT for table `trip_plans`

ALTER TABLE `trip_plans`
    MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;


-- AUTO_INCREMENT for table `users`

ALTER TABLE `users`
    MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;


-- ========================================================
-- FOREIGN KEY CONSTRAINTS
-- ========================================================


-- Constraints for table `bookings`

ALTER TABLE `bookings`

    ADD CONSTRAINT `bookings_ibfk_1`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`),

    ADD CONSTRAINT `bookings_ibfk_2`
        FOREIGN KEY (`destination_id`)
        REFERENCES `destinations` (`id`);


-- Constraints for table `favorites`

ALTER TABLE `favorites`

    ADD CONSTRAINT `favorites_ibfk_1`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON DELETE CASCADE,

    ADD CONSTRAINT `favorites_ibfk_2`
        FOREIGN KEY (`destination_id`)
        REFERENCES `destinations` (`id`)
        ON DELETE CASCADE;


-- Constraints for table `hotels`

ALTER TABLE `hotels`

    ADD CONSTRAINT `hotels_ibfk_1`
        FOREIGN KEY (`destination_id`)
        REFERENCES `destinations` (`id`)
        ON DELETE CASCADE;


-- Constraints for table `reviews`

ALTER TABLE `reviews`

    ADD CONSTRAINT `reviews_ibfk_1`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON DELETE CASCADE,

    ADD CONSTRAINT `reviews_ibfk_2`
        FOREIGN KEY (`destination_id`)
        REFERENCES `destinations` (`id`)
        ON DELETE CASCADE;


-- Constraints for table `saved_itinerary_days`

ALTER TABLE `saved_itinerary_days`

    ADD CONSTRAINT `fk_saved_itinerary_day`
        FOREIGN KEY (`itinerary_id`)
        REFERENCES `saved_itineraries` (`id`)
        ON DELETE CASCADE;


-- Constraints for table `trip_expenses`

ALTER TABLE `trip_expenses`

    ADD CONSTRAINT `trip_expenses_ibfk_1`
        FOREIGN KEY (`trip_id`)
        REFERENCES `trip_plans` (`id`)
        ON DELETE CASCADE;


-- Constraints for table `trip_plans`

ALTER TABLE `trip_plans`

    ADD CONSTRAINT `trip_plans_ibfk_1`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON DELETE CASCADE,

    ADD CONSTRAINT `trip_plans_ibfk_2`
        FOREIGN KEY (`destination_id`)
        REFERENCES `destinations` (`id`)
        ON DELETE CASCADE;


-- ========================================================
-- INTELLIGENT ITINERARY GENERATION
-- NEW TABLE: destination_activities
-- ========================================================

CREATE TABLE `destination_activities` (

    `id` INT NOT NULL AUTO_INCREMENT,

    `destination_id` INT NOT NULL,

    `activity_name` VARCHAR(150) NOT NULL,

    `description` TEXT DEFAULT NULL,

    `category` ENUM(
        'Beach',
        'Historical',
        'Nature',
        'Religious',
        'Hill Station',
        'Adventure',
        'Wildlife',
        'Shopping',
        'Food',
        'Relaxation'
    ) NOT NULL,

    `preferred_time` ENUM(
        'Morning',
        'Afternoon',
        'Evening',
        'Anytime'
    ) NOT NULL DEFAULT 'Anytime',

    `estimated_cost_per_person` DECIMAL(10,2)
        DEFAULT NULL,

    `duration_minutes` SMALLINT UNSIGNED
        NOT NULL DEFAULT 60,

    `priority` TINYINT UNSIGNED
        NOT NULL DEFAULT 5,

    `is_active` TINYINT(1)
        NOT NULL DEFAULT 1,

    `created_at` TIMESTAMP
        NOT NULL DEFAULT CURRENT_TIMESTAMP,


    -- Primary key

    PRIMARY KEY (`id`),


    -- Prevent duplicate destination activities

    UNIQUE KEY `uq_destination_activity` (
        `destination_id`,
        `activity_name`
    ),


    -- Connect activity to destination

    CONSTRAINT `fk_activity_destination`
        FOREIGN KEY (`destination_id`)
        REFERENCES `destinations` (`id`)
        ON DELETE CASCADE

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_general_ci;


-- ========================================================
-- BHARAT EXPLORER
-- Migration 003: Login Attempt Rate Limiting
-- ========================================================

CREATE TABLE IF NOT EXISTS `login_attempts` (

    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `login_type` ENUM('user', 'admin') NOT NULL,

    `scope` ENUM(
        'account',
        'ip',
        'account_ip'
    ) NOT NULL,

    `identifier_hash` CHAR(64)
        CHARACTER SET ascii
        COLLATE ascii_bin NOT NULL,

    `attempt_count` INT UNSIGNED
        NOT NULL DEFAULT 0,

    `window_started_at` DATETIME NOT NULL,

    `blocked_until` DATETIME DEFAULT NULL,

    `updated_at` DATETIME NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    UNIQUE KEY `uq_login_attempt_scope` (
        `login_type`,
        `scope`,
        `identifier_hash`
    ),

    KEY `idx_login_attempt_blocked` (
        `blocked_until`
    ),

    KEY `idx_login_attempt_updated` (
        `updated_at`
    )

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- END OF MIGRATION 003
-- ========================================================

-- ========================================================
-- END OF DATABASE SCHEMA
-- ========================================================

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;