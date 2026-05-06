SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','manager','user') NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE users ADD COLUMN IF NOT EXISTS `status` ENUM('active','pending','rejected') NOT NULL DEFAULT 'active';

CREATE TABLE IF NOT EXISTS `account_requests` (
  `request_id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`request_id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `tank_status` (
  `tank_id` int(11) NOT NULL AUTO_INCREMENT,
  `tank_name` varchar(100) DEFAULT 'Main Tank',
  `location_label` varchar(150) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `water_level` int(11) DEFAULT 75,
  `status` varchar(20) DEFAULT 'SAFE',
  `valve_state` varchar(20) DEFAULT 'OPEN',
  `battery` int(11) DEFAULT 100,
  `signal_strength` varchar(20) DEFAULT 'GOOD',
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`tank_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `tank_status` ADD COLUMN IF NOT EXISTS `location_label` varchar(150) DEFAULT NULL;
ALTER TABLE `tank_status` ADD COLUMN IF NOT EXISTS `address` varchar(255) DEFAULT NULL;

CREATE TABLE IF NOT EXISTS `leak_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tank_id` int(11) DEFAULT NULL,
  `status` varchar(20) NOT NULL,
  `source` varchar(50) DEFAULT 'SYSTEM',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_leak_tank` (`tank_id`),
  CONSTRAINT `fk_leak_tank` FOREIGN KEY (`tank_id`) REFERENCES `tank_status` (`tank_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `alerts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `alert_type` varchar(50) DEFAULT 'LEAK',
  `message` text DEFAULT NULL,
  `tank_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `alerts` ADD COLUMN IF NOT EXISTS `tank_id` int(11) DEFAULT NULL;

CREATE TABLE IF NOT EXISTS `user_logs` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `device_type` varchar(50) DEFAULT NULL,
  `browser` varchar(50) DEFAULT NULL,
  `os` varchar(50) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_action` (`action`),
  KEY `idx_created` (`created_at`),
  CONSTRAINT `user_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `alert_notifications` (
  `notif_id` int(11) NOT NULL AUTO_INCREMENT,
  `tank_id` int(11) DEFAULT NULL,
  `tank_name` varchar(100) DEFAULT NULL,
  `location_label` varchar(150) DEFAULT NULL,
  `alert_type` enum('LEAK','BATTERY_LOW','SIGNAL_LOST','VALVE_CHANGE','SYSTEM') NOT NULL DEFAULT 'LEAK',
  `severity` enum('critical','warning','info') NOT NULL DEFAULT 'critical',
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `water_level` int(11) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `is_resolved` tinyint(1) NOT NULL DEFAULT 0,
  `resolved_by` int(11) DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`notif_id`),
  KEY `idx_tank_id` (`tank_id`),
  KEY `idx_is_read` (`is_read`),
  KEY `idx_is_resolved` (`is_resolved`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `tank_status` (`tank_id`, `tank_name`, `location_label`, `latitude`, `longitude`, `address`, `water_level`, `status`, `valve_state`, `battery`, `signal_strength`)
VALUES
(1, 'Main Reservoir Tank', 'Dicklum Station', 8.38120, 124.85740, 'Dicklum, Manolo Fortich, Bukidnon', 78, 'SAFE', 'OPEN', 85, 'GOOD'),
(2, 'North Wing Tank', 'Sankanan Station', 8.37650, 124.86210, 'Sankanan, Manolo Fortich, Bukidnon', 55, 'SAFE', 'OPEN', 72, 'GOOD'),
(3, 'South Distribution Tank', 'Tankulan Station', 8.39080, 124.84930, 'Tankulan, Manolo Fortich, Bukidnon', 32, 'SAFE', 'CLOSED', 44, 'WEAK');

COMMIT;