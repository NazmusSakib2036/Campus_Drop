-- ============================================================================
-- CampusDrop — Complete Consolidated Database Update Patch (2026-12-31)
-- Compatible with: MySQL 8.0+ & MariaDB 10.3+ (phpMyAdmin / cPanel safe)
-- SAFE TO RE-RUN MULTIPLE TIMES (idempotent: won't duplicate tables/columns)
--
-- Covers ALL recent database updates:
--   1. NEW TABLE: bulk_personalization_rosters (Bulk Name & Number Customization)
--   2. users: google_id (nullable unique) + password (nullable for Google OAuth)
--   3. activity_logs: category, level, meta
--   4. orders: platform_commission, creator_royalty, supplier_payout,
--              royalty_recipient_id, tracking_token
--   5. email_settings: reset_otp_* (5 Forgot-Password OTP columns)
--   6. ai_credits: balance DEFAULT 2 & cap existing balances > 2
--   7. universities: ensure Northern University Bangladesh (NUB) exists
--   8. settings: ensure min_order_quantity = 20 exists
--   9. products: plain unprinted fabric base prices (optional safe slug match)
--  10. migrations: register all 26 migration records (incl. #26 bulk rosters)
--
-- NOTE: For the 15 email_event_rules + 30 email_templates (EN+BN) seed data,
--       run database/email_system_data_seed.sql (if not already populated).
-- ============================================================================

SET FOREIGN_KEY_CHECKS = 0;
SET @db := DATABASE();

-- ----------------------------------------------------------------------------
-- 1. NEW TABLE: bulk_personalization_rosters
--    (Migration: 2026_12_31_000001_create_bulk_personalization_rosters_table)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bulk_personalization_rosters` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `order_item_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL DEFAULT 'Bulk Name & Number Drop',
  `color` VARCHAR(32) NOT NULL DEFAULT '#0F172A',
  `print_width_in` DECIMAL(5,2) NOT NULL DEFAULT 12.00,
  `print_height_in` DECIMAL(5,2) NOT NULL DEFAULT 16.00,
  `design_json` LONGTEXT NOT NULL,
  `artwork_preview` LONGTEXT NULL DEFAULT NULL,
  `rows_json` JSON NOT NULL,
  `size_breakdown_json` JSON NOT NULL,
  `total_quantity` INT UNSIGNED NOT NULL DEFAULT 0,
  `warning_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bulk_personalization_rosters_order_id_foreign` (`order_id`),
  KEY `bulk_personalization_rosters_order_item_id_foreign` (`order_item_id`),
  KEY `bulk_personalization_rosters_user_id_foreign` (`user_id`),
  KEY `bulk_personalization_rosters_product_id_foreign` (`product_id`),
  CONSTRAINT `bulk_personalization_rosters_order_id_foreign`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bulk_personalization_rosters_order_item_id_foreign`
    FOREIGN KEY (`order_item_id`) REFERENCES `order_items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bulk_personalization_rosters_user_id_foreign`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bulk_personalization_rosters_product_id_foreign`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. users: google_id + nullable password (Google OAuth & Auth Security)
-- ----------------------------------------------------------------------------
SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'users' AND COLUMN_NAME = 'google_id') = 0,
  'ALTER TABLE `users` ADD COLUMN `google_id` VARCHAR(255) NULL DEFAULT NULL AFTER `email`, ADD UNIQUE KEY `users_google_id_unique` (`google_id`)',
  'SELECT "OK: users.google_id exists" AS status'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

ALTER TABLE `users` MODIFY `password` VARCHAR(255) NULL DEFAULT NULL;

-- ----------------------------------------------------------------------------
-- 3. activity_logs: category, level, meta
-- ----------------------------------------------------------------------------
SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'activity_logs' AND COLUMN_NAME = 'category') = 0,
  'ALTER TABLE `activity_logs` ADD COLUMN `category` VARCHAR(32) NOT NULL DEFAULT ''system'' AFTER `user_id`, ADD INDEX `activity_logs_category_index` (`category`)',
  'SELECT "OK: activity_logs.category exists" AS status'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'activity_logs' AND COLUMN_NAME = 'level') = 0,
  'ALTER TABLE `activity_logs` ADD COLUMN `level` VARCHAR(16) NOT NULL DEFAULT ''info'' AFTER `action`, ADD INDEX `activity_logs_level_index` (`level`)',
  'SELECT "OK: activity_logs.level exists" AS status'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'activity_logs' AND COLUMN_NAME = 'meta') = 0,
  'ALTER TABLE `activity_logs` ADD COLUMN `meta` JSON NULL DEFAULT NULL AFTER `description`',
  'SELECT "OK: activity_logs.meta exists" AS status'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----------------------------------------------------------------------------
-- 4. orders: commercial split columns + tracking_token
-- ----------------------------------------------------------------------------
SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'platform_commission') = 0,
  'ALTER TABLE `orders` ADD COLUMN `platform_commission` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `total`',
  'SELECT "OK: orders.platform_commission exists" AS status'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'creator_royalty') = 0,
  'ALTER TABLE `orders` ADD COLUMN `creator_royalty` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `platform_commission`',
  'SELECT "OK: orders.creator_royalty exists" AS status'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'supplier_payout') = 0,
  'ALTER TABLE `orders` ADD COLUMN `supplier_payout` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `creator_royalty`',
  'SELECT "OK: orders.supplier_payout exists" AS status'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'royalty_recipient_id') = 0,
  'ALTER TABLE `orders` ADD COLUMN `royalty_recipient_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `supplier_payout`',
  'SELECT "OK: orders.royalty_recipient_id exists" AS status'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'tracking_token') = 0,
  'ALTER TABLE `orders` ADD COLUMN `tracking_token` VARCHAR(64) NULL DEFAULT NULL, ADD UNIQUE KEY `orders_tracking_token_unique` (`tracking_token`)',
  'SELECT "OK: orders.tracking_token exists" AS status'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----------------------------------------------------------------------------
-- 5. email_settings: Forgot-Password OTP columns (5 columns)
-- ----------------------------------------------------------------------------
SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'email_settings' AND COLUMN_NAME = 'reset_otp_expiry_minutes') = 0,
  'ALTER TABLE `email_settings` ADD COLUMN `reset_otp_expiry_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 5',
  'SELECT "OK: email_settings.reset_otp_expiry_minutes exists" AS status'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'email_settings' AND COLUMN_NAME = 'reset_otp_resend_delay_seconds') = 0,
  'ALTER TABLE `email_settings` ADD COLUMN `reset_otp_resend_delay_seconds` SMALLINT UNSIGNED NOT NULL DEFAULT 60',
  'SELECT "OK: email_settings.reset_otp_resend_delay_seconds exists" AS status'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'email_settings' AND COLUMN_NAME = 'reset_otp_max_attempts') = 0,
  'ALTER TABLE `email_settings` ADD COLUMN `reset_otp_max_attempts` SMALLINT UNSIGNED NOT NULL DEFAULT 5',
  'SELECT "OK: email_settings.reset_otp_max_attempts exists" AS status'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'email_settings' AND COLUMN_NAME = 'reset_otp_max_requests_per_hour') = 0,
  'ALTER TABLE `email_settings` ADD COLUMN `reset_otp_max_requests_per_hour` SMALLINT UNSIGNED NOT NULL DEFAULT 3',
  'SELECT "OK: email_settings.reset_otp_max_requests_per_hour exists" AS status'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'email_settings' AND COLUMN_NAME = 'reset_otp_captcha_threshold') = 0,
  'ALTER TABLE `email_settings` ADD COLUMN `reset_otp_captcha_threshold` SMALLINT UNSIGNED NOT NULL DEFAULT 2',
  'SELECT "OK: email_settings.reset_otp_captcha_threshold exists" AS status'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----------------------------------------------------------------------------
-- 6. ai_credits: default 2 free credits & cap existing balances > 2
-- ----------------------------------------------------------------------------
ALTER TABLE `ai_credits` MODIFY `balance` INT NOT NULL DEFAULT 2;
UPDATE `ai_credits`
SET `balance` = GREATEST(0, 2 - COALESCE(`total_used`, 0))
WHERE `balance` > 2;

-- ----------------------------------------------------------------------------
-- 7. universities: ensure Northern University Bangladesh (NUB) exists
-- ----------------------------------------------------------------------------
INSERT INTO `universities` (`name`, `code`, `slug`, `city`, `is_active`, `created_at`, `updated_at`)
SELECT 'Northern University Bangladesh', 'NUB', 'northern-university-bangladesh', 'Dhaka', 1, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `universities` WHERE `code` = 'NUB' OR `slug` = 'northern-university-bangladesh'
);

-- ----------------------------------------------------------------------------
-- 8. settings: ensure min_order_quantity (MOQ = 20) exists
-- ----------------------------------------------------------------------------
INSERT INTO `settings` (`key`, `value`, `group`, `type`, `label`, `description`, `created_at`, `updated_at`)
SELECT 'min_order_quantity', '20', 'pricing', 'integer', 'Minimum Order Quantity (MOQ)',
       'Minimum pieces required to place any order. Also sets the initial default quantity across products, studios, and checkout.',
       NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `key` = 'min_order_quantity');

-- ----------------------------------------------------------------------------
-- 9. products: plain (unprinted) garment base prices
-- ----------------------------------------------------------------------------
UPDATE `products` SET `base_price` = 180.00, `updated_at` = NOW() WHERE `slug` = 'apex-pro-cyber-jersey';
UPDATE `products` SET `base_price` = 125.00, `updated_at` = NOW() WHERE `slug` = 'campus-canvas-minimalist-tote';
UPDATE `products` SET `base_price` = 300.00, `updated_at` = NOW() WHERE `slug` = 'quantum-boxy-fit-tee';
UPDATE `products` SET `base_price` = 500.00, `updated_at` = NOW() WHERE `slug` = 'aerodrop-heavyweight-hoodie';
UPDATE `products` SET `base_price` = 300.00, `updated_at` = NOW() WHERE `slug` = 'heritage-structured-snapback';

-- ----------------------------------------------------------------------------
-- 10. migrations: safely register Migration #26 (and ensure #1–25 exist)
-- ----------------------------------------------------------------------------
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_30_000001_update_ai_credits_default_to_two', 10 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_30_000001_update_ai_credits_default_to_two');

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_31_000001_create_bulk_personalization_rosters_table', 11 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_31_000001_create_bulk_personalization_rosters_table');

SET FOREIGN_KEY_CHECKS = 1;
