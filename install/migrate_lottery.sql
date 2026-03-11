-- Migration: Add Lottery System Tables
-- Target: votereach

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 1. Table for Lottery Draws (admin records)
CREATE TABLE IF NOT EXISTS `lottery_draws` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `draw_name` VARCHAR(100) NOT NULL,
  `draw_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `prize_description` TEXT NOT NULL,
  `prize_amount` DECIMAL(10,2) DEFAULT '0.00',
  `winners_count` INT UNSIGNED NOT NULL DEFAULT '1',
  `status` ENUM('completed', 'cancelled') NOT NULL DEFAULT 'completed',
  `created_by` INT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `lottery_draws_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Table for specific Lottery Winners
CREATE TABLE IF NOT EXISTS `lottery_winners` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `draw_id` INT UNSIGNED NOT NULL,
  `voter_id` INT UNSIGNED NOT NULL,
  `prize_amount` DECIMAL(10,2) DEFAULT '0.00',
  `paid_status` ENUM('pending', 'paid') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `draw_id` (`draw_id`),
  KEY `voter_id` (`voter_id`),
  CONSTRAINT `lottery_winners_ibfk_1` FOREIGN KEY (`draw_id`) REFERENCES `lottery_draws` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lottery_winners_ibfk_2` FOREIGN KEY (`voter_id`) REFERENCES `voters` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
