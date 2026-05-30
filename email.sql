-- MySQL schema for simple beginner email system
CREATE DATABASE IF NOT EXISTS `emailDB` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `emailDB`;

CREATE TABLE IF NOT EXISTS `users` (
	`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
	`email` VARCHAR(255) NOT NULL UNIQUE,
	`password_hash` VARCHAR(255) NOT NULL,
	`name` VARCHAR(100) DEFAULT NULL,
	`gmail_app_password` VARCHAR(255) DEFAULT NULL,
	`google_id` VARCHAR(255) DEFAULT NULL,
	`google_access_token` TEXT DEFAULT NULL,
	`google_refresh_token` TEXT DEFAULT NULL,
	`google_token_expires_at` DATETIME DEFAULT NULL,
	`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `emails` (
	`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
	`user_id` INT UNSIGNED NOT NULL,
	`message_id` VARCHAR(255) DEFAULT NULL,
	`folder` ENUM('INBOX','SENT','DRAFT') NOT NULL DEFAULT 'INBOX',
	`sender` VARCHAR(255) DEFAULT NULL,
	`recipients` TEXT,
	`subject` VARCHAR(255) DEFAULT NULL,
	`body` LONGTEXT,
	`sent_at` DATETIME DEFAULT NULL,
	`is_read` TINYINT(1) NOT NULL DEFAULT 0,
	`is_sent` TINYINT(1) NOT NULL DEFAULT 0,
	`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY (`id`),
	KEY `user_idx` (`user_id`),
	UNIQUE KEY `idx_message_user` (`message_id`, `user_id`),
	CONSTRAINT `emails_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
