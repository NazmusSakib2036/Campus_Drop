-- ============================================================================
-- CampusDrop Full Idempotent Database Schema (MySQL / MariaDB)
-- Generated: 2026-12-30 18:48:24
-- Total Tables: 55
--
-- SAFE TO IMPORT ON BOTH EMPTY & EXISTING DATABASES:
--   * Every table uses `CREATE TABLE IF NOT EXISTS`.
--   * Existing tables and their data will NOT be dropped, replaced, or duplicated.
--   * Only missing tables will be created automatically.
--   * Includes NO user data, passwords, orders, or API secrets.
--   * Enforces ai_credits.balance DEFAULT 2 (and caps existing balance > 2).
--   * Registers all 25 migrations safely (WHERE NOT EXISTS).
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- 1. Table: `migrations`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Table: `users`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `google_id` varchar(255) DEFAULT NULL,
  `role` varchar(255) NOT NULL DEFAULT 'customer',
  `phone` varchar(255) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `university_id` bigint(20) unsigned DEFAULT NULL,
  `department_id` bigint(20) unsigned DEFAULT NULL,
  `student_id` varchar(255) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'active',
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_google_id_unique` (`google_id`),
  KEY `users_university_id_foreign` (`university_id`),
  KEY `users_department_id_foreign` (`department_id`),
  KEY `users_role_index` (`role`),
  CONSTRAINT `users_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `users_university_id_foreign` FOREIGN KEY (`university_id`) REFERENCES `universities` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Table: `password_reset_tokens`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Table: `sessions`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Table: `cache`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Table: `cache_locks`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Table: `jobs`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Table: `job_batches`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Table: `failed_jobs`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. Table: `universities`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `universities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `code` varchar(20) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `city` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `universities_code_unique` (`code`),
  UNIQUE KEY `universities_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. Table: `departments`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `departments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `university_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(20) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `departments_university_id_foreign` (`university_id`),
  CONSTRAINT `departments_university_id_foreign` FOREIGN KEY (`university_id`) REFERENCES `universities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. Table: `clubs`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `clubs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `university_id` bigint(20) unsigned NOT NULL,
  `leader_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(255) NOT NULL DEFAULT 'General',
  `logo` varchar(255) DEFAULT NULL,
  `banner` varchar(255) DEFAULT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clubs_slug_unique` (`slug`),
  KEY `clubs_university_id_foreign` (`university_id`),
  KEY `clubs_leader_id_foreign` (`leader_id`),
  CONSTRAINT `clubs_leader_id_foreign` FOREIGN KEY (`leader_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `clubs_university_id_foreign` FOREIGN KEY (`university_id`) REFERENCES `universities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13. Table: `club_members`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `club_members` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `club_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `role` varchar(255) NOT NULL DEFAULT 'member',
  `status` varchar(255) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `club_members_club_id_user_id_unique` (`club_id`,`user_id`),
  KEY `club_members_user_id_foreign` (`user_id`),
  CONSTRAINT `club_members_club_id_foreign` FOREIGN KEY (`club_id`) REFERENCES `clubs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `club_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 14. Table: `categories`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `icon` varchar(255) DEFAULT NULL,
  `display_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 15. Table: `products`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `products` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `base_price` decimal(10,2) NOT NULL,
  `default_model_type` varchar(255) NOT NULL DEFAULT 'tshirt',
  `is_customizable` tinyint(1) NOT NULL DEFAULT 1,
  `min_bulk_quantity` int(11) NOT NULL DEFAULT 10,
  `featured_image` varchar(255) DEFAULT NULL,
  `gallery_images` json DEFAULT NULL,
  `specifications` json DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `products_slug_unique` (`slug`),
  KEY `products_category_id_foreign` (`category_id`),
  CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 16. Table: `product_variants`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `product_variants` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint(20) unsigned NOT NULL,
  `size` varchar(255) NOT NULL,
  `color_name` varchar(255) NOT NULL,
  `color_hex` varchar(10) NOT NULL DEFAULT '#000000',
  `stock_quantity` int(11) NOT NULL DEFAULT 100,
  `additional_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `sku` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_variants_product_id_foreign` (`product_id`),
  CONSTRAINT `product_variants_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 17. Table: `product_materials`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `product_materials` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `gsm` int(11) DEFAULT NULL,
  `eco_certified` tinyint(1) NOT NULL DEFAULT 0,
  `additional_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_materials_product_id_foreign` (`product_id`),
  CONSTRAINT `product_materials_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 18. Table: `suppliers`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `suppliers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `company_name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `registration_no` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `city` varchar(255) NOT NULL DEFAULT 'Dhaka',
  `address` text DEFAULT NULL,
  `min_order_qty` int(11) NOT NULL DEFAULT 20,
  `avg_lead_days` int(11) NOT NULL DEFAULT 7,
  `capacity_per_week` int(11) NOT NULL DEFAULT 1000,
  `rating` decimal(3,2) NOT NULL DEFAULT 5.00,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `bio` text DEFAULT NULL,
  `certifications` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `suppliers_slug_unique` (`slug`),
  KEY `suppliers_user_id_foreign` (`user_id`),
  CONSTRAINT `suppliers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 19. Table: `supplier_portfolios`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `supplier_portfolios` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `supplier_id` bigint(20) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `image_url` varchar(255) NOT NULL,
  `category` varchar(255) NOT NULL DEFAULT 'Apparel',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `supplier_portfolios_supplier_id_foreign` (`supplier_id`),
  CONSTRAINT `supplier_portfolios_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 20. Table: `designs`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `designs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `club_id` bigint(20) unsigned DEFAULT NULL,
  `product_id` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `preview_image` varchar(255) DEFAULT NULL,
  `print_file_url` varchar(255) DEFAULT NULL,
  `placement_data` json DEFAULT NULL,
  `is_public` tinyint(1) NOT NULL DEFAULT 1,
  `is_approved_for_sale` tinyint(1) NOT NULL DEFAULT 1,
  `views_count` int(11) NOT NULL DEFAULT 0,
  `likes_count` int(11) NOT NULL DEFAULT 0,
  `sales_count` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `designs_slug_unique` (`slug`),
  KEY `designs_user_id_foreign` (`user_id`),
  KEY `designs_club_id_foreign` (`club_id`),
  KEY `designs_product_id_foreign` (`product_id`),
  CONSTRAINT `designs_club_id_foreign` FOREIGN KEY (`club_id`) REFERENCES `clubs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `designs_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  CONSTRAINT `designs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 21. Table: `design_layers`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `design_layers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `design_id` bigint(20) unsigned NOT NULL,
  `layer_type` varchar(255) NOT NULL DEFAULT 'image',
  `layer_order` int(11) NOT NULL DEFAULT 0,
  `content` text DEFAULT NULL,
  `properties` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `design_layers_design_id_foreign` (`design_id`),
  CONSTRAINT `design_layers_design_id_foreign` FOREIGN KEY (`design_id`) REFERENCES `designs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 22. Table: `design_versions`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `design_versions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `design_id` bigint(20) unsigned NOT NULL,
  `version_number` int(11) NOT NULL DEFAULT 1,
  `configuration` json NOT NULL,
  `preview_image` varchar(255) DEFAULT NULL,
  `change_notes` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `design_versions_design_id_foreign` (`design_id`),
  KEY `design_versions_created_by_foreign` (`created_by`),
  CONSTRAINT `design_versions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `design_versions_design_id_foreign` FOREIGN KEY (`design_id`) REFERENCES `designs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 23. Table: `customizations`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `customizations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `design_id` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL DEFAULT 'My Custom Merch',
  `config_json` json NOT NULL,
  `preview_front` longtext DEFAULT NULL,
  `preview_back` longtext DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customizations_user_id_foreign` (`user_id`),
  KEY `customizations_product_id_foreign` (`product_id`),
  KEY `customizations_design_id_foreign` (`design_id`),
  CONSTRAINT `customizations_design_id_foreign` FOREIGN KEY (`design_id`) REFERENCES `designs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `customizations_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customizations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 24. Table: `ai_credits`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ai_credits` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `balance` int(11) NOT NULL DEFAULT 2,
  `total_used` int(11) NOT NULL DEFAULT 0,
  `tier` varchar(255) NOT NULL DEFAULT 'standard',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ai_credits_user_id_foreign` (`user_id`),
  CONSTRAINT `ai_credits_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 25. Table: `ai_generations`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ai_generations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `prompt` text NOT NULL,
  `enhanced_prompt` text DEFAULT NULL,
  `category` varchar(255) NOT NULL DEFAULT 'hoodie',
  `style` varchar(255) NOT NULL DEFAULT 'Cyberpunk / Futuristic',
  `primary_color` varchar(255) DEFAULT NULL,
  `secondary_color` varchar(255) DEFAULT NULL,
  `complexity` varchar(255) NOT NULL DEFAULT 'Medium',
  `theme` varchar(255) DEFAULT NULL,
  `generated_images` json DEFAULT NULL,
  `selected_index` int(11) DEFAULT NULL,
  `credits_consumed` int(11) NOT NULL DEFAULT 1,
  `provider` varchar(255) NOT NULL DEFAULT 'openai',
  `status` varchar(255) NOT NULL DEFAULT 'completed',
  `error_message` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ai_generations_user_id_foreign` (`user_id`),
  CONSTRAINT `ai_generations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 26. Table: `ai_generation_logs`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ai_generation_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `ai_generation_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `metadata` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ai_generation_logs_user_id_foreign` (`user_id`),
  KEY `ai_generation_logs_ai_generation_id_foreign` (`ai_generation_id`),
  CONSTRAINT `ai_generation_logs_ai_generation_id_foreign` FOREIGN KEY (`ai_generation_id`) REFERENCES `ai_generations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ai_generation_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 27. Table: `group_campaigns`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `group_campaigns` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `club_id` bigint(20) unsigned DEFAULT NULL,
  `creator_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `design_id` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `target_quantity` int(11) NOT NULL DEFAULT 50,
  `current_quantity` int(11) NOT NULL DEFAULT 0,
  `min_order_qty` int(11) NOT NULL DEFAULT 20,
  `base_price` decimal(10,2) NOT NULL,
  `tier_1_qty` int(11) NOT NULL DEFAULT 10,
  `tier_1_price` decimal(10,2) NOT NULL,
  `tier_2_qty` int(11) NOT NULL DEFAULT 30,
  `tier_2_price` decimal(10,2) NOT NULL,
  `tier_3_qty` int(11) NOT NULL DEFAULT 50,
  `tier_3_price` decimal(10,2) NOT NULL,
  `deadline` datetime NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'active',
  `cover_image` varchar(255) DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `group_campaigns_slug_unique` (`slug`),
  KEY `group_campaigns_club_id_foreign` (`club_id`),
  KEY `group_campaigns_creator_id_foreign` (`creator_id`),
  KEY `group_campaigns_product_id_foreign` (`product_id`),
  KEY `group_campaigns_design_id_foreign` (`design_id`),
  CONSTRAINT `group_campaigns_club_id_foreign` FOREIGN KEY (`club_id`) REFERENCES `clubs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `group_campaigns_creator_id_foreign` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `group_campaigns_design_id_foreign` FOREIGN KEY (`design_id`) REFERENCES `designs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `group_campaigns_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 28. Table: `group_campaign_members`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `group_campaign_members` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `group_campaign_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `size` varchar(255) NOT NULL DEFAULT 'L',
  `color` varchar(255) NOT NULL DEFAULT 'Jet Black',
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price` decimal(10,2) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_status` varchar(255) NOT NULL DEFAULT 'paid',
  `trx_id` varchar(255) DEFAULT NULL,
  `payment_method` varchar(255) NOT NULL DEFAULT 'bkash',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `group_campaign_members_group_campaign_id_foreign` (`group_campaign_id`),
  KEY `group_campaign_members_user_id_foreign` (`user_id`),
  CONSTRAINT `group_campaign_members_group_campaign_id_foreign` FOREIGN KEY (`group_campaign_id`) REFERENCES `group_campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `group_campaign_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 29. Table: `campaign_candidates`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `campaign_candidates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `group_campaign_id` bigint(20) unsigned NOT NULL,
  `design_id` bigint(20) unsigned NOT NULL,
  `score` int(11) NOT NULL DEFAULT 0,
  `vote_count` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `campaign_candidates_group_campaign_id_design_id_unique` (`group_campaign_id`,`design_id`),
  KEY `campaign_candidates_design_id_foreign` (`design_id`),
  CONSTRAINT `campaign_candidates_design_id_foreign` FOREIGN KEY (`design_id`) REFERENCES `designs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `campaign_candidates_group_campaign_id_foreign` FOREIGN KEY (`group_campaign_id`) REFERENCES `group_campaigns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 30. Table: `campaign_votes`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `campaign_votes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `group_campaign_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `rank_1_design_id` bigint(20) unsigned NOT NULL,
  `rank_2_design_id` bigint(20) unsigned DEFAULT NULL,
  `rank_3_design_id` bigint(20) unsigned DEFAULT NULL,
  `feedback` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `campaign_votes_group_campaign_id_user_id_unique` (`group_campaign_id`,`user_id`),
  KEY `campaign_votes_user_id_foreign` (`user_id`),
  KEY `campaign_votes_rank_1_design_id_foreign` (`rank_1_design_id`),
  KEY `campaign_votes_rank_2_design_id_foreign` (`rank_2_design_id`),
  KEY `campaign_votes_rank_3_design_id_foreign` (`rank_3_design_id`),
  CONSTRAINT `campaign_votes_group_campaign_id_foreign` FOREIGN KEY (`group_campaign_id`) REFERENCES `group_campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `campaign_votes_rank_1_design_id_foreign` FOREIGN KEY (`rank_1_design_id`) REFERENCES `designs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `campaign_votes_rank_2_design_id_foreign` FOREIGN KEY (`rank_2_design_id`) REFERENCES `designs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `campaign_votes_rank_3_design_id_foreign` FOREIGN KEY (`rank_3_design_id`) REFERENCES `designs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `campaign_votes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 31. Table: `design_votes`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `design_votes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `design_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `vote_type` varchar(255) NOT NULL DEFAULT 'up',
  `comment` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `design_votes_design_id_user_id_unique` (`design_id`,`user_id`),
  KEY `design_votes_user_id_foreign` (`user_id`),
  CONSTRAINT `design_votes_design_id_foreign` FOREIGN KEY (`design_id`) REFERENCES `designs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `design_votes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 32. Table: `orders`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `orders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_number` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `supplier_id` bigint(20) unsigned DEFAULT NULL,
  `group_campaign_id` bigint(20) unsigned DEFAULT NULL,
  `order_type` varchar(255) NOT NULL DEFAULT 'direct',
  `status` varchar(255) NOT NULL DEFAULT 'pending_confirmation',
  `subtotal` decimal(10,2) NOT NULL,
  `discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `shipping_fee` decimal(10,2) NOT NULL DEFAULT 60.00,
  `tax` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL,
  `platform_commission` decimal(10,2) NOT NULL DEFAULT 0.00,
  `creator_royalty` decimal(10,2) NOT NULL DEFAULT 0.00,
  `supplier_payout` decimal(10,2) NOT NULL DEFAULT 0.00,
  `royalty_recipient_id` bigint(20) unsigned DEFAULT NULL,
  `payment_status` varchar(255) NOT NULL DEFAULT 'unpaid',
  `payment_method` varchar(255) DEFAULT NULL,
  `trx_id` varchar(255) DEFAULT NULL,
  `shipping_address` json DEFAULT NULL,
  `billing_address` json DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `qr_code_url` varchar(255) DEFAULT NULL,
  `tracking_token` varchar(64) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `orders_order_number_unique` (`order_number`),
  UNIQUE KEY `orders_tracking_token_unique` (`tracking_token`),
  KEY `orders_user_id_foreign` (`user_id`),
  KEY `orders_supplier_id_foreign` (`supplier_id`),
  KEY `orders_group_campaign_id_foreign` (`group_campaign_id`),
  KEY `orders_royalty_recipient_id_foreign` (`royalty_recipient_id`),
  CONSTRAINT `orders_group_campaign_id_foreign` FOREIGN KEY (`group_campaign_id`) REFERENCES `group_campaigns` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_royalty_recipient_id_foreign` FOREIGN KEY (`royalty_recipient_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 33. Table: `order_items`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `product_variant_id` bigint(20) unsigned DEFAULT NULL,
  `design_id` bigint(20) unsigned DEFAULT NULL,
  `size` varchar(255) NOT NULL DEFAULT 'L',
  `color` varchar(255) NOT NULL DEFAULT 'Black',
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `customization_data` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_items_order_id_foreign` (`order_id`),
  KEY `order_items_product_id_foreign` (`product_id`),
  KEY `order_items_product_variant_id_foreign` (`product_variant_id`),
  KEY `order_items_design_id_foreign` (`design_id`),
  CONSTRAINT `order_items_design_id_foreign` FOREIGN KEY (`design_id`) REFERENCES `designs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_product_variant_id_foreign` FOREIGN KEY (`product_variant_id`) REFERENCES `product_variants` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 34. Table: `order_status_histories`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `order_status_histories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `status` varchar(255) NOT NULL,
  `comment` text DEFAULT NULL,
  `changed_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_status_histories_order_id_foreign` (`order_id`),
  KEY `order_status_histories_changed_by_foreign` (`changed_by`),
  CONSTRAINT `order_status_histories_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `order_status_histories_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 35. Table: `shipments`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `shipments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `tracking_number` varchar(255) DEFAULT NULL,
  `courier_name` varchar(255) NOT NULL DEFAULT 'Steadfast / RedX',
  `tracking_url` varchar(255) DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'in_transit',
  `dispatched_at` timestamp NULL DEFAULT NULL,
  `estimated_delivery` timestamp NULL DEFAULT NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `shipments_order_id_foreign` (`order_id`),
  CONSTRAINT `shipments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 36. Table: `supplier_quotations`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `supplier_quotations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `supplier_id` bigint(20) unsigned NOT NULL,
  `order_id` bigint(20) unsigned DEFAULT NULL,
  `group_campaign_id` bigint(20) unsigned DEFAULT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `estimated_days` int(11) NOT NULL DEFAULT 7,
  `sample_notes` text DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `supplier_quotations_supplier_id_foreign` (`supplier_id`),
  KEY `supplier_quotations_order_id_foreign` (`order_id`),
  KEY `supplier_quotations_group_campaign_id_foreign` (`group_campaign_id`),
  CONSTRAINT `supplier_quotations_group_campaign_id_foreign` FOREIGN KEY (`group_campaign_id`) REFERENCES `group_campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `supplier_quotations_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `supplier_quotations_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 37. Table: `supplier_payouts`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `supplier_payouts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payout_reference` varchar(255) NOT NULL,
  `supplier_id` bigint(20) unsigned NOT NULL,
  `order_id` bigint(20) unsigned DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(255) NOT NULL DEFAULT 'bank_transfer',
  `account_details` varchar(255) DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'completed',
  `notes` text DEFAULT NULL,
  `processed_by` bigint(20) unsigned DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `supplier_payouts_payout_reference_unique` (`payout_reference`),
  KEY `supplier_payouts_supplier_id_foreign` (`supplier_id`),
  KEY `supplier_payouts_order_id_foreign` (`order_id`),
  KEY `supplier_payouts_processed_by_foreign` (`processed_by`),
  CONSTRAINT `supplier_payouts_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `supplier_payouts_processed_by_foreign` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `supplier_payouts_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 38. Table: `coupons`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `coupons` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) NOT NULL,
  `type` varchar(255) NOT NULL DEFAULT 'percentage',
  `value` decimal(10,2) NOT NULL,
  `min_order_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `max_discount` decimal(10,2) DEFAULT NULL,
  `usage_limit` int(11) NOT NULL DEFAULT 100,
  `times_used` int(11) NOT NULL DEFAULT 0,
  `starts_at` datetime DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `coupons_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 39. Table: `coupon_redemptions`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `coupon_redemptions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `coupon_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `order_id` bigint(20) unsigned NOT NULL,
  `discount_amount` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `coupon_redemptions_coupon_id_foreign` (`coupon_id`),
  KEY `coupon_redemptions_user_id_foreign` (`user_id`),
  KEY `coupon_redemptions_order_id_foreign` (`order_id`),
  CONSTRAINT `coupon_redemptions_coupon_id_foreign` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE CASCADE,
  CONSTRAINT `coupon_redemptions_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `coupon_redemptions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 40. Table: `payments`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned DEFAULT NULL,
  `group_campaign_id` bigint(20) unsigned DEFAULT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `provider` varchar(255) NOT NULL DEFAULT 'bkash',
  `transaction_id` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(10) NOT NULL DEFAULT 'BDT',
  `status` varchar(255) NOT NULL DEFAULT 'success',
  `payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payments_transaction_id_unique` (`transaction_id`),
  KEY `payments_order_id_foreign` (`order_id`),
  KEY `payments_group_campaign_id_foreign` (`group_campaign_id`),
  KEY `payments_user_id_foreign` (`user_id`),
  CONSTRAINT `payments_group_campaign_id_foreign` FOREIGN KEY (`group_campaign_id`) REFERENCES `group_campaigns` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 41. Table: `refunds`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `refunds` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `reason` text NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `refunds_order_id_foreign` (`order_id`),
  KEY `refunds_user_id_foreign` (`user_id`),
  KEY `refunds_approved_by_foreign` (`approved_by`),
  CONSTRAINT `refunds_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `refunds_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `refunds_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 42. Table: `reviews`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned DEFAULT NULL,
  `supplier_id` bigint(20) unsigned DEFAULT NULL,
  `rating` tinyint(4) NOT NULL DEFAULT 5,
  `comment` text NOT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reviews_user_id_foreign` (`user_id`),
  KEY `reviews_product_id_foreign` (`product_id`),
  KEY `reviews_supplier_id_foreign` (`supplier_id`),
  CONSTRAINT `reviews_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 43. Table: `comments`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `comments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `design_id` bigint(20) unsigned DEFAULT NULL,
  `product_id` bigint(20) unsigned DEFAULT NULL,
  `content` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `comments_user_id_foreign` (`user_id`),
  KEY `comments_design_id_foreign` (`design_id`),
  KEY `comments_product_id_foreign` (`product_id`),
  CONSTRAINT `comments_design_id_foreign` FOREIGN KEY (`design_id`) REFERENCES `designs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `comments_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `comments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 44. Table: `settings`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(255) NOT NULL,
  `value` text DEFAULT NULL,
  `group` varchar(255) NOT NULL DEFAULT 'general',
  `type` varchar(255) NOT NULL DEFAULT 'string',
  `label` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 45. Table: `bulk_quotes`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bulk_quotes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `quote_number` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `contact_name` varchar(255) NOT NULL,
  `phone` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `university` varchar(255) NOT NULL,
  `organization_name` varchar(255) NOT NULL,
  `product_type` varchar(255) NOT NULL DEFAULT 'hoodie',
  `fabric_preference` varchar(255) DEFAULT NULL,
  `quantity` int(11) NOT NULL DEFAULT 50,
  `estimated_unit_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `quoted_unit_price` decimal(10,2) DEFAULT NULL,
  `event_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `admin_response` text DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bulk_quotes_quote_number_unique` (`quote_number`),
  KEY `bulk_quotes_user_id_foreign` (`user_id`),
  CONSTRAINT `bulk_quotes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 46. Table: `support_tickets`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `support_tickets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `ticket_number` varchar(255) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `category` varchar(255) NOT NULL DEFAULT 'General',
  `priority` varchar(255) NOT NULL DEFAULT 'medium',
  `status` varchar(255) NOT NULL DEFAULT 'open',
  `messages` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `support_tickets_ticket_number_unique` (`ticket_number`),
  KEY `support_tickets_user_id_foreign` (`user_id`),
  CONSTRAINT `support_tickets_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 47. Table: `activity_logs`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `category` varchar(32) NOT NULL DEFAULT 'system',
  `action` varchar(255) NOT NULL,
  `level` varchar(16) NOT NULL DEFAULT 'info',
  `description` text DEFAULT NULL,
  `meta` json DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `activity_logs_user_id_foreign` (`user_id`),
  KEY `activity_logs_category_index` (`category`),
  KEY `activity_logs_level_index` (`level`),
  CONSTRAINT `activity_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 48. Table: `email_verification_codes`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `email_verification_codes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `code_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `last_sent_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email_verification_codes_user_id_unique` (`user_id`),
  CONSTRAINT `email_verification_codes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 49. Table: `user_login_devices`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `user_login_devices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `fingerprint` varchar(64) NOT NULL,
  `ip_address` varchar(64) DEFAULT NULL,
  `device_summary` varchar(255) DEFAULT NULL,
  `location` varchar(190) DEFAULT NULL,
  `first_seen_at` timestamp NULL DEFAULT NULL,
  `last_seen_at` timestamp NULL DEFAULT NULL,
  `included_in_daily_summary` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_login_devices_user_id_fingerprint_unique` (`user_id`,`fingerprint`),
  KEY `user_login_devices_fingerprint_index` (`fingerprint`),
  KEY `user_login_devices_included_in_daily_summary_index` (`included_in_daily_summary`),
  CONSTRAINT `user_login_devices_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 50. Table: `email_settings`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `email_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `global_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `default_locale` varchar(5) NOT NULL DEFAULT 'en',
  `login_alert_mode` varchar(30) NOT NULL DEFAULT 'new_device_ip',
  `attach_invoice_pdf` tinyint(1) NOT NULL DEFAULT 1,
  `rate_limit_login_per_hour` int(10) unsigned NOT NULL DEFAULT 10,
  `rate_limit_register_per_hour` int(10) unsigned NOT NULL DEFAULT 20,
  `reset_otp_expiry_minutes` smallint(5) unsigned NOT NULL DEFAULT 5,
  `reset_otp_resend_delay_seconds` smallint(5) unsigned NOT NULL DEFAULT 60,
  `reset_otp_max_attempts` smallint(5) unsigned NOT NULL DEFAULT 5,
  `reset_otp_max_requests_per_hour` smallint(5) unsigned NOT NULL DEFAULT 3,
  `reset_otp_captcha_threshold` smallint(5) unsigned NOT NULL DEFAULT 2,
  `brand_name` varchar(120) NOT NULL DEFAULT 'CampusDrop',
  `brand_logo_url` varchar(500) DEFAULT NULL,
  `brand_primary_color` varchar(20) NOT NULL DEFAULT '#7C3AED',
  `brand_accent_color` varchar(20) NOT NULL DEFAULT '#06B6D4',
  `sender_name` varchar(120) NOT NULL DEFAULT 'CampusDrop',
  `sender_email` varchar(190) DEFAULT NULL,
  `reply_to_email` varchar(190) DEFAULT NULL,
  `footer_text_en` varchar(500) NOT NULL DEFAULT 'CampusDrop — Custom Campus Streetwear & Merch Production.',
  `footer_text_bn` varchar(500) NOT NULL DEFAULT 'CampusDrop — কাস্টম ক্যাম্পাস স্ট্রিটওয়্যার ও মার্চেন্ডাইজ প্রোডাকশন।',
  `mail_driver` varchar(30) NOT NULL DEFAULT 'smtp',
  `smtp_host` varchar(190) DEFAULT NULL,
  `smtp_port` int(10) unsigned NOT NULL DEFAULT 587,
  `smtp_encryption` varchar(20) NOT NULL DEFAULT 'tls',
  `smtp_username_encrypted` text DEFAULT NULL,
  `smtp_password_encrypted` text DEFAULT NULL,
  `api_key_encrypted` text DEFAULT NULL,
  `ses_region` varchar(60) DEFAULT NULL,
  `use_db_mailer_override` tinyint(1) NOT NULL DEFAULT 0,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `email_settings_updated_by_foreign` (`updated_by`),
  CONSTRAINT `email_settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 51. Table: `email_templates`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `email_templates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `event_key` varchar(80) NOT NULL,
  `locale` varchar(5) NOT NULL DEFAULT 'en',
  `subject` varchar(255) NOT NULL,
  `heading` varchar(255) NOT NULL,
  `body` longtext NOT NULL,
  `button_text` varchar(120) DEFAULT NULL,
  `footer` varchar(500) DEFAULT NULL,
  `allowed_variables` json NOT NULL,
  `default_subject` varchar(255) NOT NULL,
  `default_heading` varchar(255) NOT NULL,
  `default_body` longtext NOT NULL,
  `default_button_text` varchar(120) DEFAULT NULL,
  `default_footer` varchar(500) DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email_templates_event_key_locale_unique` (`event_key`,`locale`),
  KEY `email_templates_updated_by_foreign` (`updated_by`),
  CONSTRAINT `email_templates_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 52. Table: `email_template_versions`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `email_template_versions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `email_template_id` bigint(20) unsigned NOT NULL,
  `version_number` int(10) unsigned NOT NULL,
  `subject` varchar(255) NOT NULL,
  `heading` varchar(255) NOT NULL,
  `body` longtext NOT NULL,
  `button_text` varchar(120) DEFAULT NULL,
  `footer` varchar(500) DEFAULT NULL,
  `change_note` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `email_template_versions_email_template_id_foreign` (`email_template_id`),
  KEY `email_template_versions_created_by_foreign` (`created_by`),
  CONSTRAINT `email_template_versions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `email_template_versions_email_template_id_foreign` FOREIGN KEY (`email_template_id`) REFERENCES `email_templates` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 53. Table: `email_event_rules`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `email_event_rules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `event_key` varchar(80) NOT NULL,
  `recipient_type` varchar(20) NOT NULL,
  `label` varchar(160) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `attach_invoice_pdf` tinyint(1) NOT NULL DEFAULT 0,
  `admin_recipient_ids` json DEFAULT NULL,
  `extra_recipient_emails` json DEFAULT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email_event_rules_event_key_unique` (`event_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 54. Table: `email_logs`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `email_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `event_key` varchar(80) NOT NULL,
  `recipient_type` varchar(20) NOT NULL,
  `recipient_email` varchar(190) NOT NULL,
  `recipient_name` varchar(160) DEFAULT NULL,
  `locale` varchar(5) NOT NULL DEFAULT 'en',
  `subject` varchar(255) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `dedupe_key` varchar(190) DEFAULT NULL,
  `attempts` smallint(5) unsigned NOT NULL DEFAULT 0,
  `error_message` text DEFAULT NULL,
  `related_type` varchar(120) DEFAULT NULL,
  `related_id` bigint(20) unsigned DEFAULT NULL,
  `payload_variables` json DEFAULT NULL,
  `action_url` varchar(500) DEFAULT NULL,
  `has_invoice_pdf` tinyint(1) NOT NULL DEFAULT 0,
  `sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email_logs_dedupe_key_unique` (`dedupe_key`),
  KEY `email_logs_related_type_related_id_index` (`related_type`,`related_id`),
  KEY `email_logs_status_created_at_index` (`status`,`created_at`),
  KEY `email_logs_event_key_index` (`event_key`),
  KEY `email_logs_recipient_type_index` (`recipient_type`),
  KEY `email_logs_recipient_email_index` (`recipient_email`),
  KEY `email_logs_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 55. Table: `password_reset_otps`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `password_reset_otps` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `email` varchar(190) NOT NULL,
  `otp_hash` varchar(255) NOT NULL,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `attempts` smallint(5) unsigned NOT NULL DEFAULT 0,
  `used_at` timestamp NULL DEFAULT NULL,
  `last_sent_at` timestamp NULL DEFAULT NULL,
  `request_ip` varchar(64) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `password_reset_otps_user_id_foreign` (`user_id`),
  KEY `password_reset_otps_email_used_at_expires_at_index` (`email`,`used_at`,`expires_at`),
  KEY `password_reset_otps_email_index` (`email`),
  KEY `password_reset_otps_expires_at_index` (`expires_at`),
  KEY `password_reset_otps_used_at_index` (`used_at`),
  CONSTRAINT `password_reset_otps_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Post-Schema Safeguards (Safe to Re-run)
-- ============================================================================

-- Ensure ai_credits.balance defaults to 2 (max 2 free starter generations)
ALTER TABLE `ai_credits` MODIFY `balance` INT NOT NULL DEFAULT 2;

-- Cap any existing account with balance > 2 down to GREATEST(0, 2 - total_used)
UPDATE `ai_credits`
SET `balance` = GREATEST(0, 2 - COALESCE(`total_used`, 0))
WHERE `balance` > 2;

-- Ensure Northern University Bangladesh (NUB) exists without duplicating
INSERT INTO `universities` (`name`, `code`, `slug`, `city`, `is_active`, `created_at`, `updated_at`)
SELECT 'Northern University Bangladesh', 'NUB', 'northern-university-bangladesh', 'Dhaka', 1, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `universities` WHERE `code` = 'NUB' OR `slug` = 'northern-university-bangladesh');

-- Ensure min_order_quantity setting exists (default: 20 pcs) without overwriting admin value
INSERT INTO `settings` (`key`, `value`, `group`, `type`, `label`, `description`, `created_at`, `updated_at`)
SELECT 'min_order_quantity', '20', 'pricing', 'integer', 'Minimum Order Quantity (pcs)', 'Minimum number of pieces required to place any order.', NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `key` = 'min_order_quantity');

-- Register all 26 migration records safely (prevents duplicate migrate errors)
INSERT INTO `migrations` (`migration`, `batch`) SELECT '0001_01_01_000000_create_users_table', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '0001_01_01_000000_create_users_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '0001_01_01_000001_create_cache_table', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '0001_01_01_000001_create_cache_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '0001_01_01_000002_create_jobs_table', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '0001_01_01_000002_create_jobs_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_02_000001_create_universities_and_departments_tables', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_02_000001_create_universities_and_departments_tables');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_02_000002_add_campusdrop_fields_to_users_table', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_02_000002_add_campusdrop_fields_to_users_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_02_000003_create_clubs_and_members_tables', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_02_000003_create_clubs_and_members_tables');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_02_000004_create_catalog_tables', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_02_000004_create_catalog_tables');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_02_000005_create_suppliers_tables', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_02_000005_create_suppliers_tables');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_02_000006_create_designs_and_versions_tables', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_02_000006_create_designs_and_versions_tables');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_02_000007_create_ai_studio_tables', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_02_000007_create_ai_studio_tables');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_02_000008_create_group_campaigns_tables', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_02_000008_create_group_campaigns_tables');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_02_000009_create_orders_and_production_tables', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_02_000009_create_orders_and_production_tables');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_02_000010_create_payments_refunds_coupons_reviews_tables', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_02_000010_create_payments_refunds_coupons_reviews_tables');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_03_000001_create_campaign_voting_tables', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_03_000001_create_campaign_voting_tables');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_03_155932_alter_customizations_preview_columns_to_longtext', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_03_155932_alter_customizations_preview_columns_to_longtext');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_03_183540_create_settings_table', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_03_183540_create_settings_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_12_000001_add_commercial_monetization_tables', 2 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_12_000001_add_commercial_monetization_tables');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_27_193200_add_auth_security_features', 3 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_27_193200_add_auth_security_features');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_27_221000_enhance_activity_logs_table', 4 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_27_221000_enhance_activity_logs_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_28_201800_add_nub_university', 5 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_28_201800_add_nub_university');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_28_224700_add_min_order_quantity_setting', 6 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_28_224700_add_min_order_quantity_setting');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_29_024000_update_product_plain_base_prices', 7 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_29_024000_update_product_plain_base_prices');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_29_030000_create_email_notification_system_tables', 8 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_29_030000_create_email_notification_system_tables');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_29_161500_create_password_reset_otps_and_settings', 9 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_29_161500_create_password_reset_otps_and_settings');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_30_000001_update_ai_credits_default_to_two', 10 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_30_000001_update_ai_credits_default_to_two');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_31_000001_create_bulk_personalization_rosters_table', 11 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_31_000001_create_bulk_personalization_rosters_table');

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
  CONSTRAINT `bulk_personalization_rosters_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bulk_personalization_rosters_order_item_id_foreign` FOREIGN KEY (`order_item_id`) REFERENCES `order_items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bulk_personalization_rosters_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bulk_personalization_rosters_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
