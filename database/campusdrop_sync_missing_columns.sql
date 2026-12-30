-- ============================================================================
-- CampusDrop Missing Columns Sync Patch (MySQL 8+ & MariaDB 10.x compatible)
-- Fixes:
--   1. Unknown column 'google_id' in 'users' (HTTP 500 on Google OAuth callback)
--   2. Unknown column 'category' / 'level' / 'meta' in 'activity_logs'
--   3. Missing columns on 'orders' and 'email_settings' from newer migrations
--   4. Ensures 'users.password' is NULL-able and 'ai_credits.balance' DEFAULT 2
--
-- SAFE TO RE-RUN MULTIPLE TIMES (checks information_schema before altering).
-- ============================================================================

SET @db := DATABASE();

-- 1. users.google_id (nullable + unique)
SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'users' AND COLUMN_NAME = 'google_id') = 0,
  'ALTER TABLE `users` ADD COLUMN `google_id` VARCHAR(255) NULL DEFAULT NULL AFTER `email`, ADD UNIQUE KEY `users_google_id_unique` (`google_id`)',
  'SELECT "OK: users.google_id exists" AS status'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2. users.password nullable (required for Google-only accounts)
ALTER TABLE `users` MODIFY `password` VARCHAR(255) NULL DEFAULT NULL;

-- 3. activity_logs.category
SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'activity_logs' AND COLUMN_NAME = 'category') = 0,
  'ALTER TABLE `activity_logs` ADD COLUMN `category` VARCHAR(32) NOT NULL DEFAULT ''system'' AFTER `user_id`, ADD INDEX `activity_logs_category_index` (`category`)',
  'SELECT "OK: activity_logs.category exists" AS status'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 4. activity_logs.level
SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'activity_logs' AND COLUMN_NAME = 'level') = 0,
  'ALTER TABLE `activity_logs` ADD COLUMN `level` VARCHAR(16) NOT NULL DEFAULT ''info'' AFTER `action`, ADD INDEX `activity_logs_level_index` (`level`)',
  'SELECT "OK: activity_logs.level exists" AS status'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 5. activity_logs.meta
SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'activity_logs' AND COLUMN_NAME = 'meta') = 0,
  'ALTER TABLE `activity_logs` ADD COLUMN `meta` JSON NULL DEFAULT NULL AFTER `description`',
  'SELECT "OK: activity_logs.meta exists" AS status'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 6. orders commercial columns & tracking_token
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

-- 7. email_settings OTP reset columns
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

-- 8. Ensure ai_credits.balance default is 2 & cap existing balances > 2
ALTER TABLE `ai_credits` MODIFY `balance` INT NOT NULL DEFAULT 2;
UPDATE `ai_credits` SET `balance` = GREATEST(0, 2 - COALESCE(`total_used`, 0)) WHERE `balance` > 2;
