-- ============================================================
-- NganyaHub Kenya - Complete Database Schema
-- Version: 1.0
-- Engine: MySQL 8.0+
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+03:00";

CREATE DATABASE IF NOT EXISTS `nganyahub` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `nganyahub`;

-- ============================================================
-- TABLE: users
-- ============================================================
CREATE TABLE `users` (
  `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name`           VARCHAR(150) NOT NULL,
  `username`            VARCHAR(60) NOT NULL UNIQUE,
  `email`               VARCHAR(191) NOT NULL UNIQUE,
  `phone`               VARCHAR(20) DEFAULT NULL,
  `password_hash`       VARCHAR(255) NOT NULL,
  `role`                ENUM('admin','driver','fan') NOT NULL DEFAULT 'fan',
  `account_status`      ENUM('active','pending','banned','suspended') NOT NULL DEFAULT 'active',
  `avatar`              VARCHAR(255) DEFAULT NULL,
  `bio`                 TEXT DEFAULT NULL,
  `remember_token`      VARCHAR(100) DEFAULT NULL,
  `email_verified`      TINYINT(1) NOT NULL DEFAULT 0,
  `email_verify_token`  VARCHAR(100) DEFAULT NULL,
  `reset_token`         VARCHAR(100) DEFAULT NULL,
  `reset_token_expiry`  DATETIME DEFAULT NULL,
  `last_login`          DATETIME DEFAULT NULL,
  `is_online`           TINYINT(1) NOT NULL DEFAULT 0,
  `last_seen`           DATETIME DEFAULT NULL,
  `subscription_status` ENUM('free','premium','expired') NOT NULL DEFAULT 'free',
  `subscription_expiry` DATETIME DEFAULT NULL,
  `created_at`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_role` (`role`),
  INDEX `idx_status` (`account_status`),
  INDEX `idx_online` (`is_online`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: nganyas
-- ============================================================
CREATE TABLE `nganyas` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(100) NOT NULL UNIQUE,
  `slug`          VARCHAR(110) NOT NULL UNIQUE,
  `route`         VARCHAR(255) NOT NULL,
  `description`   TEXT DEFAULT NULL,
  `cover_image`   VARCHAR(255) DEFAULT NULL,
  `logo`          VARCHAR(255) DEFAULT NULL,
  `status`        ENUM('active','at_garage','not_operating','mechanical_issue','route_changed','sampling_event','parked_at_stage','offline') NOT NULL DEFAULT 'active',
  `status_note`   VARCHAR(255) DEFAULT NULL,
  `status_updated_at` DATETIME DEFAULT NULL,
  `views`         INT UNSIGNED NOT NULL DEFAULT 0,
  `followers_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_active`     TINYINT(1) NOT NULL DEFAULT 1,
  `created_by`    INT UNSIGNED NOT NULL,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_slug` (`slug`),
  CONSTRAINT `fk_nganyas_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: drivers
-- ============================================================
CREATE TABLE `drivers` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`         INT UNSIGNED NOT NULL UNIQUE,
  `nganya_id`       INT UNSIGNED DEFAULT NULL,
  `vehicle_reg`     VARCHAR(20) NOT NULL,
  `position`        ENUM('driver','conductor','owner','crew') NOT NULL DEFAULT 'driver',
  `license_number`  VARCHAR(50) DEFAULT NULL,
  `is_approved`     TINYINT(1) NOT NULL DEFAULT 0,
  `approved_by`     INT UNSIGNED DEFAULT NULL,
  `approved_at`     DATETIME DEFAULT NULL,
  `can_track`       TINYINT(1) NOT NULL DEFAULT 0,
  `can_post_news`   TINYINT(1) NOT NULL DEFAULT 0,
  `can_create_events` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_drivers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_drivers_nganya` FOREIGN KEY (`nganya_id`) REFERENCES `nganyas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_drivers_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: posts
-- ============================================================
CREATE TABLE `posts` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NOT NULL,
  `nganya_id`   INT UNSIGNED DEFAULT NULL,
  `content`     TEXT NOT NULL,
  `media_type`  ENUM('none','photo','video') NOT NULL DEFAULT 'none',
  `media_path`  VARCHAR(255) DEFAULT NULL,
  `media_thumb` VARCHAR(255) DEFAULT NULL,
  `post_type`   ENUM('community','news','event_update','status_update') NOT NULL DEFAULT 'community',
  `is_approved` TINYINT(1) NOT NULL DEFAULT 1,
  `is_pinned`   TINYINT(1) NOT NULL DEFAULT 0,
  `views`       INT UNSIGNED NOT NULL DEFAULT 0,
  `likes_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `comments_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_nganya_id` (`nganya_id`),
  INDEX `idx_post_type` (`post_type`),
  CONSTRAINT `fk_posts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_posts_nganya` FOREIGN KEY (`nganya_id`) REFERENCES `nganyas` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: comments
-- ============================================================
CREATE TABLE `comments` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `post_id`     INT UNSIGNED DEFAULT NULL,
  `event_id`    INT UNSIGNED DEFAULT NULL,
  `user_id`     INT UNSIGNED NOT NULL,
  `parent_id`   INT UNSIGNED DEFAULT NULL,
  `content`     TEXT NOT NULL,
  `is_approved` TINYINT(1) NOT NULL DEFAULT 1,
  `likes_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_post_id` (`post_id`),
  INDEX `idx_event_id` (`event_id`),
  INDEX `idx_user_id` (`user_id`),
  CONSTRAINT `fk_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_comments_parent` FOREIGN KEY (`parent_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: likes
-- ============================================================
CREATE TABLE `likes` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NOT NULL,
  `target_type` ENUM('post','comment','photo','video','event') NOT NULL,
  `target_id`   INT UNSIGNED NOT NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_like` (`user_id`, `target_type`, `target_id`),
  INDEX `idx_target` (`target_type`, `target_id`),
  CONSTRAINT `fk_likes_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: followers
-- ============================================================
CREATE TABLE `followers` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NOT NULL,
  `nganya_id`   INT UNSIGNED NOT NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_follow` (`user_id`, `nganya_id`),
  INDEX `idx_nganya_id` (`nganya_id`),
  CONSTRAINT `fk_followers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_followers_nganya` FOREIGN KEY (`nganya_id`) REFERENCES `nganyas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: events
-- ============================================================
CREATE TABLE `events` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nganya_id`   INT UNSIGNED DEFAULT NULL,
  `created_by`  INT UNSIGNED NOT NULL,
  `title`       VARCHAR(255) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `poster`      VARCHAR(255) DEFAULT NULL,
  `event_date`  DATE NOT NULL,
  `event_time`  TIME DEFAULT NULL,
  `location`    VARCHAR(255) DEFAULT NULL,
  `latitude`    DECIMAL(10,8) DEFAULT NULL,
  `longitude`   DECIMAL(11,8) DEFAULT NULL,
  `rsvp_count`  INT UNSIGNED NOT NULL DEFAULT 0,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_nganya_id` (`nganya_id`),
  INDEX `idx_event_date` (`event_date`),
  CONSTRAINT `fk_events_nganya` FOREIGN KEY (`nganya_id`) REFERENCES `nganyas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_events_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: notifications
-- ============================================================
CREATE TABLE `notifications` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NOT NULL,
  `type`        ENUM('tracking_started','tracking_stopped','new_event','new_news','status_update','new_photo','new_video','new_follower','comment','like','system') NOT NULL,
  `title`       VARCHAR(255) NOT NULL,
  `message`     TEXT NOT NULL,
  `link`        VARCHAR(255) DEFAULT NULL,
  `nganya_id`   INT UNSIGNED DEFAULT NULL,
  `is_read`     TINYINT(1) NOT NULL DEFAULT 0,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_is_read` (`is_read`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_notif_nganya` FOREIGN KEY (`nganya_id`) REFERENCES `nganyas` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: tracking
-- ============================================================
CREATE TABLE `tracking` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `driver_id`   INT UNSIGNED NOT NULL,
  `nganya_id`   INT UNSIGNED NOT NULL,
  `latitude`    DECIMAL(10,8) NOT NULL,
  `longitude`   DECIMAL(11,8) NOT NULL,
  `speed`       DECIMAL(6,2) DEFAULT NULL,
  `heading`     DECIMAL(5,2) DEFAULT NULL,
  `accuracy`    DECIMAL(8,2) DEFAULT NULL,
  `is_active`   TINYINT(1) NOT NULL DEFAULT 1,
  `session_id`  VARCHAR(64) DEFAULT NULL,
  `started_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_update` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `ended_at`    DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_nganya_id` (`nganya_id`),
  INDEX `idx_is_active` (`is_active`),
  CONSTRAINT `fk_tracking_driver` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tracking_nganya` FOREIGN KEY (`nganya_id`) REFERENCES `nganyas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: sightings
-- ============================================================
CREATE TABLE `sightings` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NOT NULL,
  `nganya_id`   INT UNSIGNED NOT NULL,
  `latitude`    DECIMAL(10,8) DEFAULT NULL,
  `longitude`   DECIMAL(11,8) DEFAULT NULL,
  `location_name` VARCHAR(255) DEFAULT NULL,
  `note`        TEXT DEFAULT NULL,
  `photo`       VARCHAR(255) DEFAULT NULL,
  `verified`    TINYINT(1) NOT NULL DEFAULT 0,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_nganya_id` (`nganya_id`),
  CONSTRAINT `fk_sightings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sightings_nganya` FOREIGN KEY (`nganya_id`) REFERENCES `nganyas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: photos
-- ============================================================
CREATE TABLE `photos` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NOT NULL,
  `nganya_id`   INT UNSIGNED DEFAULT NULL,
  `post_id`     INT UNSIGNED DEFAULT NULL,
  `title`       VARCHAR(255) DEFAULT NULL,
  `file_path`   VARCHAR(255) NOT NULL,
  `thumb_path`  VARCHAR(255) DEFAULT NULL,
  `file_size`   INT UNSIGNED DEFAULT NULL,
  `mime_type`   VARCHAR(50) DEFAULT NULL,
  `views`       INT UNSIGNED NOT NULL DEFAULT 0,
  `likes_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_approved` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_nganya_id` (`nganya_id`),
  INDEX `idx_user_id` (`user_id`),
  CONSTRAINT `fk_photos_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_photos_nganya` FOREIGN KEY (`nganya_id`) REFERENCES `nganyas` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: videos
-- ============================================================
CREATE TABLE `videos` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NOT NULL,
  `nganya_id`   INT UNSIGNED DEFAULT NULL,
  `post_id`     INT UNSIGNED DEFAULT NULL,
  `title`       VARCHAR(255) DEFAULT NULL,
  `file_path`   VARCHAR(255) NOT NULL,
  `thumb_path`  VARCHAR(255) DEFAULT NULL,
  `duration`    INT UNSIGNED DEFAULT NULL,
  `file_size`   BIGINT UNSIGNED DEFAULT NULL,
  `mime_type`   VARCHAR(50) DEFAULT NULL,
  `views`       INT UNSIGNED NOT NULL DEFAULT 0,
  `likes_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_approved` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_nganya_id` (`nganya_id`),
  INDEX `idx_user_id` (`user_id`),
  CONSTRAINT `fk_videos_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_videos_nganya` FOREIGN KEY (`nganya_id`) REFERENCES `nganyas` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: news
-- ============================================================
CREATE TABLE `news` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nganya_id`   INT UNSIGNED DEFAULT NULL,
  `author_id`   INT UNSIGNED NOT NULL,
  `title`       VARCHAR(255) NOT NULL,
  `slug`        VARCHAR(270) NOT NULL UNIQUE,
  `content`     TEXT NOT NULL,
  `image`       VARCHAR(255) DEFAULT NULL,
  `category`    ENUM('general','route_change','event','garage','mechanical','launch','announcement') NOT NULL DEFAULT 'general',
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `views`       INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_nganya_id` (`nganya_id`),
  INDEX `idx_author_id` (`author_id`),
  CONSTRAINT `fk_news_nganya` FOREIGN KEY (`nganya_id`) REFERENCES `nganyas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_news_author` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: subscriptions
-- ============================================================
CREATE TABLE `subscriptions` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`         INT UNSIGNED NOT NULL,
  `plan`            ENUM('free','monthly','quarterly','annual') NOT NULL DEFAULT 'free',
  `status`          ENUM('active','expired','cancelled','pending') NOT NULL DEFAULT 'pending',
  `amount`          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `currency`        VARCHAR(10) NOT NULL DEFAULT 'KES',
  `started_at`      DATETIME DEFAULT NULL,
  `expires_at`      DATETIME DEFAULT NULL,
  `mpesa_ref`       VARCHAR(100) DEFAULT NULL,
  `payment_method`  VARCHAR(50) DEFAULT 'mpesa',
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_user_id` (`user_id`),
  CONSTRAINT `fk_subs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: payment_history
-- ============================================================
CREATE TABLE `payment_history` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`         INT UNSIGNED NOT NULL,
  `subscription_id` INT UNSIGNED DEFAULT NULL,
  `amount`          DECIMAL(10,2) NOT NULL,
  `currency`        VARCHAR(10) NOT NULL DEFAULT 'KES',
  `payment_method`  VARCHAR(50) DEFAULT 'mpesa',
  `mpesa_ref`       VARCHAR(100) DEFAULT NULL,
  `phone`           VARCHAR(20) DEFAULT NULL,
  `status`          ENUM('pending','completed','failed','refunded') NOT NULL DEFAULT 'pending',
  `notes`           TEXT DEFAULT NULL,
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_user_id` (`user_id`),
  CONSTRAINT `fk_payment_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payment_sub` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: activity_logs
-- ============================================================
CREATE TABLE `activity_logs` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED DEFAULT NULL,
  `action`      VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `ip_address`  VARCHAR(45) DEFAULT NULL,
  `user_agent`  VARCHAR(500) DEFAULT NULL,
  `target_type` VARCHAR(50) DEFAULT NULL,
  `target_id`   INT UNSIGNED DEFAULT NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_action` (`action`),
  CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: rsvps
-- ============================================================
CREATE TABLE `rsvps` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_id`    INT UNSIGNED NOT NULL,
  `user_id`     INT UNSIGNED NOT NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rsvp` (`event_id`, `user_id`),
  CONSTRAINT `fk_rsvp_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rsvp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: settings (site-wide configuration)
-- ============================================================
CREATE TABLE `settings` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT DEFAULT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `updated_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED DATA: Default Settings
-- ============================================================
INSERT INTO `settings` (`setting_key`, `setting_value`, `description`) VALUES
('site_name', 'NganyaHub Kenya', 'Website name'),
('subscription_mode', 'OFF', 'ON = premium features active, OFF = all free'),
('subscription_price_monthly', '200', 'Monthly subscription price in KES'),
('subscription_price_quarterly', '500', 'Quarterly subscription price in KES'),
('subscription_price_annual', '1500', 'Annual subscription price in KES'),
('allow_registration', '1', 'Allow new user registrations'),
('maintenance_mode', '0', 'Enable maintenance mode'),
('max_upload_size_mb', '50', 'Maximum file upload size in MB'),
('allowed_photo_types', 'jpg,jpeg,png,gif,webp', 'Allowed photo MIME types'),
('allowed_video_types', 'mp4,webm,mov', 'Allowed video MIME types'),
('site_description', 'The ultimate Kiambu Nganya fan platform', 'Site meta description'),
('contact_email', 'admin@nganyahub.co.ke', 'Admin contact email'),
('mpesa_shortcode', '', 'M-Pesa paybill/till number'),
('mpesa_consumer_key', '', 'M-Pesa API consumer key'),
('mpesa_consumer_secret', '', 'M-Pesa API consumer secret');

-- ============================================================
-- SEED DATA: Admin User (password: Admin@123)
-- ============================================================
INSERT INTO `users` (`full_name`, `username`, `email`, `phone`, `password_hash`, `role`, `account_status`, `email_verified`) VALUES
('NganyaHub Admin', 'admin', 'admin@nganyahub.co.ke', '+254700000000',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password: Admin@123
 'admin', 'active', 1);

-- ============================================================
-- SEED DATA: Three Nganyas (B613, Delirium, Dethrone)
-- ============================================================
INSERT INTO `nganyas` (`name`, `slug`, `route`, `description`, `status`, `created_by`) VALUES
('B613', 'b613', 'Kiambu - Nairobi CBD (via Ruaka, Banana, Githurai)', 'B613 is one of Kiambu\'s most iconic nganyas, known for its bold style and loyal fanbase.', 'active', 1),
('Delirium', 'delirium', 'Kiambu - Nairobi CBD (via Ruaka, Westlands)', 'Delirium brings the heat on every run — a fan favourite with unmatched energy and style.', 'active', 1),
('Dethrone', 'dethrone', 'Kiambu - Nairobi CBD (via Limuru Road, Parklands)', 'Dethrone rules the road with authority. Feared, respected, and always on time.', 'active', 1);

COMMIT;
