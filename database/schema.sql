-- Coupon Website Database Schema
-- MySQL/MariaDB Compatible
-- Version: 1.0

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- ============================================
-- USERS & AUTHENTICATION
-- ============================================

CREATE TABLE `roles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(50) NOT NULL UNIQUE,
  `description` VARCHAR(255),
  `permissions` JSON,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` INT UNSIGNED DEFAULT 2,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `username` VARCHAR(100) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `first_name` VARCHAR(100),
  `last_name` VARCHAR(100),
  `avatar` VARCHAR(255),
  `email_verified_at` TIMESTAMP NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `is_banned` TINYINT(1) DEFAULT 0,
  `ban_reason` VARCHAR(255),
  `last_login_at` TIMESTAMP NULL,
  `last_login_ip` VARCHAR(45),
  `failed_login_attempts` INT DEFAULT 0,
  `locked_until` TIMESTAMP NULL,
  `remember_token` VARCHAR(100),
  `newsletter_subscribed` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_users_email` (`email`),
  KEY `idx_users_username` (`username`),
  KEY `idx_users_role` (`role_id`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_resets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `token` VARCHAR(100) NOT NULL UNIQUE,
  `expires_at` TIMESTAMP NOT NULL,
  `used` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_password_resets_token` (`token`),
  KEY `idx_password_resets_user` (`user_id`),
  CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `email_verifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `token` VARCHAR(100) NOT NULL UNIQUE,
  `expires_at` TIMESTAMP NOT NULL,
  `verified` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_email_verifications_token` (`token`),
  KEY `idx_email_verifications_user` (`user_id`),
  CONSTRAINT `fk_email_verifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `login_attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip_address` VARCHAR(45) NOT NULL,
  `email` VARCHAR(255),
  `user_agent` VARCHAR(255),
  `success` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_attempts_ip` (`ip_address`),
  KEY `idx_login_attempts_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- STORES & CATEGORIES
-- ============================================

CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id` INT UNSIGNED NULL,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL UNIQUE,
  `description` TEXT,
  `meta_title` VARCHAR(255),
  `meta_description` VARCHAR(500),
  `meta_keywords` VARCHAR(500),
  `icon` VARCHAR(255),
  `image` VARCHAR(255),
  `sort_order` INT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `featured` TINYINT(1) DEFAULT 0,
  `coupon_count` INT UNSIGNED DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_categories_slug` (`slug`),
  KEY `idx_categories_parent` (`parent_id`),
  KEY `idx_categories_active` (`is_active`),
  CONSTRAINT `fk_categories_parent` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `stores` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(160) NOT NULL UNIQUE,
  `description` TEXT,
  `logo` VARCHAR(255),
  `banner` VARCHAR(255),
  `website_url` VARCHAR(500),
  `affiliate_url` VARCHAR(500),
  `meta_title` VARCHAR(255),
  `meta_description` VARCHAR(500),
  `meta_keywords` VARCHAR(500),
  `is_verified` TINYINT(1) DEFAULT 0,
  `is_featured` TINYINT(1) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `coupon_count` INT UNSIGNED DEFAULT 0,
  `deal_count` INT UNSIGNED DEFAULT 0,
  `popularity_score` INT DEFAULT 0,
  `social_facebook` VARCHAR(255),
  `social_twitter` VARCHAR(255),
  `social_instagram` VARCHAR(255),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_stores_slug` (`slug`),
  KEY `idx_stores_active` (`is_active`),
  KEY `idx_stores_featured` (`is_featured`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `store_category` (
  `store_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`store_id`, `category_id`),
  KEY `idx_store_category_category` (`category_id`),
  CONSTRAINT `fk_store_category_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_store_category_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- COUPONS & DEALS
-- ============================================

CREATE TABLE `coupons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(270) NOT NULL UNIQUE,
  `description` TEXT,
  `code` VARCHAR(100),
  `code_type` ENUM('code', 'link', 'auto') DEFAULT 'code',
  `discount_type` ENUM('percentage', 'fixed', 'free_shipping', 'deal') DEFAULT 'percentage',
  `discount_value` DECIMAL(10,2),
  `minimum_purchase` DECIMAL(10,2),
  `maximum_discount` DECIMAL(10,2),
  `terms_conditions` TEXT,
  `affiliate_url` VARCHAR(500),
  `direct_link` VARCHAR(500),
  `image` VARCHAR(255),
  `is_verified` TINYINT(1) DEFAULT 0,
  `verified_at` TIMESTAMP NULL,
  `is_featured` TINYINT(1) DEFAULT 0,
  `is_exclusive` TINYINT(1) DEFAULT 0,
  `is_popular` TINYINT(1) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `status` ENUM('draft', 'pending', 'approved', 'rejected', 'expired') DEFAULT 'pending',
  `rejection_reason` VARCHAR(255),
  `starts_at` TIMESTAMP NULL,
  `expires_at` TIMESTAMP NULL,
  `view_count` INT UNSIGNED DEFAULT 0,
  `click_count` INT UNSIGNED DEFAULT 0,
  `use_count` INT UNSIGNED DEFAULT 0,
  `success_rate` DECIMAL(5,2) DEFAULT 0,
  `popularity_score` INT DEFAULT 0,
  `meta_title` VARCHAR(255),
  `meta_description` VARCHAR(500),
  `meta_keywords` VARCHAR(500),
  `schema_markup` JSON,
  `created_by` INT UNSIGNED,
  `approved_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_coupons_slug` (`slug`),
  KEY `idx_coupons_store` (`store_id`),
  KEY `idx_coupons_active` (`is_active`),
  KEY `idx_coupons_status` (`status`),
  KEY `idx_coupons_verified` (`is_verified`),
  KEY `idx_coupons_featured` (`is_featured`),
  KEY `idx_coupons_expires` (`expires_at`),
  KEY `idx_coupons_created` (`created_at`),
  CONSTRAINT `fk_coupons_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_coupons_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_coupons_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `coupon_category` (
  `coupon_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`coupon_id`, `category_id`),
  KEY `idx_coupon_category_category` (`category_id`),
  CONSTRAINT `fk_coupon_category_coupon` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_coupon_category_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `deals` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(270) NOT NULL UNIQUE,
  `description` TEXT,
  `original_price` DECIMAL(10,2),
  `deal_price` DECIMAL(10,2),
  `discount_percentage` DECIMAL(5,2),
  `affiliate_url` VARCHAR(500),
  `direct_link` VARCHAR(500),
  `image` VARCHAR(255),
  `gallery` JSON,
  `is_featured` TINYINT(1) DEFAULT 0,
  `is_hot` TINYINT(1) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `status` ENUM('draft', 'pending', 'approved', 'rejected', 'expired') DEFAULT 'pending',
  `starts_at` TIMESTAMP NULL,
  `expires_at` TIMESTAMP NULL,
  `view_count` INT UNSIGNED DEFAULT 0,
  `click_count` INT UNSIGNED DEFAULT 0,
  `popularity_score` INT DEFAULT 0,
  `meta_title` VARCHAR(255),
  `meta_description` VARCHAR(500),
  `meta_keywords` VARCHAR(500),
  `schema_markup` JSON,
  `created_by` INT UNSIGNED,
  `approved_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_deals_slug` (`slug`),
  KEY `idx_deals_store` (`store_id`),
  KEY `idx_deals_active` (`is_active`),
  KEY `idx_deals_status` (`status`),
  KEY `idx_deals_expires` (`expires_at`),
  CONSTRAINT `fk_deals_store` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_deals_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_deals_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- USER INTERACTIONS
-- ============================================

CREATE TABLE `favorites` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `coupon_id` INT UNSIGNED NULL,
  `deal_id` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_favorite` (`user_id`, `coupon_id`, `deal_id`),
  KEY `idx_favorites_user` (`user_id`),
  KEY `idx_favorites_coupon` (`coupon_id`),
  KEY `idx_favorites_deal` (`deal_id`),
  CONSTRAINT `fk_favorites_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_favorites_coupon` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_favorites_deal` FOREIGN KEY (`deal_id`) REFERENCES `deals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `clicks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `coupon_id` INT UNSIGNED NULL,
  `deal_id` INT UNSIGNED NULL,
  `user_id` INT UNSIGNED NULL,
  `ip_address` VARCHAR(45),
  `user_agent` VARCHAR(255),
  `referer` VARCHAR(500),
  `country` VARCHAR(50),
  `city` VARCHAR(100),
  `device_type` ENUM('desktop', 'mobile', 'tablet') DEFAULT 'desktop',
  `browser` VARCHAR(50),
  `os` VARCHAR(50),
  `converted` TINYINT(1) DEFAULT 0,
  `conversion_value` DECIMAL(10,2),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_clicks_coupon` (`coupon_id`),
  KEY `idx_clicks_deal` (`deal_id`),
  KEY `idx_clicks_user` (`user_id`),
  KEY `idx_clicks_created` (`created_at`),
  CONSTRAINT `fk_clicks_coupon` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_clicks_deal` FOREIGN KEY (`deal_id`) REFERENCES `deals` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_clicks_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `coupon_usage` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `coupon_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NULL,
  `ip_address` VARCHAR(45),
  `success` TINYINT(1) DEFAULT 0,
  `order_value` DECIMAL(10,2),
  `savings` DECIMAL(10,2),
  `user_agent` VARCHAR(255),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_coupon_usage_coupon` (`coupon_id`),
  KEY `idx_coupon_usage_user` (`user_id`),
  KEY `idx_coupon_usage_created` (`created_at`),
  CONSTRAINT `fk_coupon_usage_coupon` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_coupon_usage_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- CONTENT MANAGEMENT
-- ============================================

CREATE TABLE `blog_posts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `author_id` INT UNSIGNED,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(270) NOT NULL UNIQUE,
  `excerpt` VARCHAR(500),
  `content` LONGTEXT,
  `featured_image` VARCHAR(255),
  `meta_title` VARCHAR(255),
  `meta_description` VARCHAR(500),
  `meta_keywords` VARCHAR(500),
  `is_published` TINYINT(1) DEFAULT 0,
  `is_featured` TINYINT(1) DEFAULT 0,
  `view_count` INT UNSIGNED DEFAULT 0,
  `published_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_blog_posts_slug` (`slug`),
  KEY `idx_blog_posts_published` (`is_published`),
  KEY `idx_blog_posts_author` (`author_id`),
  CONSTRAINT `fk_blog_posts_author` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `blog_category` (
  `post_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`post_id`, `category_id`),
  KEY `idx_blog_category_category` (`category_id`),
  CONSTRAINT `fk_blog_category_post` FOREIGN KEY (`post_id`) REFERENCES `blog_posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_blog_category_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(270) NOT NULL UNIQUE,
  `content` LONGTEXT,
  `meta_title` VARCHAR(255),
  `meta_description` VARCHAR(500),
  `meta_keywords` VARCHAR(500),
  `is_active` TINYINT(1) DEFAULT 1,
  `is_system` TINYINT(1) DEFAULT 0,
  `template` VARCHAR(100) DEFAULT 'default',
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pages_slug` (`slug`),
  KEY `idx_pages_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- NEWSLETTER & SUBSCRIPTIONS
-- ============================================

CREATE TABLE `newsletter_subscribers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `user_id` INT UNSIGNED NULL,
  `is_confirmed` TINYINT(1) DEFAULT 0,
  `confirmation_token` VARCHAR(100),
  `unsubscribed_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_newsletter_email` (`email`),
  KEY `idx_newsletter_user` (`user_id`),
  CONSTRAINT `fk_newsletter_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- SYSTEM & SETTINGS
-- ============================================

CREATE TABLE `settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT,
  `setting_type` ENUM('string', 'number', 'boolean', 'json', 'file') DEFAULT 'string',
  `group_name` VARCHAR(50) DEFAULT 'general',
  `description` VARCHAR(255),
  `is_public` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_settings_key` (`setting_key`),
  KEY `idx_settings_group` (`group_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `action` VARCHAR(100) NOT NULL,
  `entity_type` VARCHAR(50),
  `entity_id` INT UNSIGNED,
  `old_values` JSON,
  `new_values` JSON,
  `ip_address` VARCHAR(45),
  `user_agent` VARCHAR(255),
  `severity` ENUM('info', 'warning', 'error', 'critical') DEFAULT 'info',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_logs_user` (`user_id`),
  KEY `idx_logs_action` (`action`),
  KEY `idx_logs_entity` (`entity_type`, `entity_id`),
  KEY `idx_logs_created` (`created_at`),
  CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sessions` (
  `id` VARCHAR(128) NOT NULL,
  `user_id` INT UNSIGNED NULL,
  `ip_address` VARCHAR(45),
  `user_agent` VARCHAR(255),
  `payload` TEXT NOT NULL,
  `last_activity` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sessions_user` (`user_id`),
  KEY `idx_sessions_last_activity` (`last_activity`),
  CONSTRAINT `fk_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache` (
  `key` VARCHAR(255) NOT NULL,
  `value` MEDIUMTEXT NOT NULL,
  `expiration` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`key`),
  KEY `idx_cache_expiration` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- ADS & BANNERS
-- ============================================

CREATE TABLE `ad_placements` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `position` VARCHAR(50) NOT NULL,
  `code` TEXT,
  `is_active` TINYINT(1) DEFAULT 1,
  `impressions` INT UNSIGNED DEFAULT 0,
  `clicks` INT UNSIGNED DEFAULT 0,
  `start_date` DATE,
  `end_date` DATE,
  `priority` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ad_placements_position` (`position`),
  KEY `idx_ad_placements_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- INITIAL DATA
-- ============================================

INSERT INTO `roles` (`name`, `description`, `permissions`) VALUES
('admin', 'Administrator with full access', '{"all": true}'),
('user', 'Regular user', '{"coupons:view": true, "deals:view": true, "comments:create": true, "favorites:manage": true}'),
('editor', 'Content editor', '{"coupons:manage": true, "deals:manage": true, "stores:manage": true, "posts:manage": true}');

INSERT INTO `settings` (`setting_key`, `setting_value`, `setting_type`, `group_name`, `description`, `is_public`) VALUES
('site_name', 'CouponHub', 'string', 'general', 'Website name', 1),
('site_tagline', 'Save Money with Verified Coupons', 'string', 'general', 'Website tagline', 1),
('site_url', 'https://example.com', 'string', 'general', 'Base URL of the website', 0),
('admin_email', 'admin@example.com', 'string', 'general', 'Admin contact email', 0),
('meta_title', 'CouponHub - Save Money with Verified Coupons & Deals', 'string', 'seo', 'Default meta title', 1),
('meta_description', 'Find verified coupon codes, promo codes, and deals to save money on your favorite stores. Updated daily!', 'string', 'seo', 'Default meta description', 1),
('meta_keywords', 'coupons, promo codes, deals, discounts, savings', 'string', 'seo', 'Default meta keywords', 1),
('logo', '', 'file', 'branding', 'Site logo', 1),
('favicon', '', 'file', 'branding', 'Site favicon', 1),
('google_analytics', '', 'string', 'analytics', 'Google Analytics ID', 0),
('facebook_pixel', '', 'string', 'analytics', 'Facebook Pixel ID', 0),
('recaptcha_site_key', '', 'string', 'security', 'security', 'reCAPTCHA Site Key', 0),
('recaptcha_secret_key', '', 'string', 'security', 'reCAPTCHA Secret Key', 0),
('maintenance_mode', '0', 'boolean', 'system', 'Enable maintenance mode', 0),
('registration_enabled', '1', 'boolean', 'system', 'Allow user registration', 1),
('coupons_per_page', '20', 'number', 'display', 'Coupons per page', 0),
('deals_per_page', '20', 'number', 'display', 'Deals per page', 0),
('show_expired_coupons', '0', 'boolean', 'display', 'Show expired coupons', 1);

INSERT INTO `pages` (`title`, `slug`, `content`, `meta_title`, `meta_description`, `is_system`) VALUES
('About Us', 'about-us', '<h1>About CouponHub</h1><p>Welcome to CouponHub, your trusted source for verified coupon codes and deals.</p>', 'About Us - CouponHub', 'Learn more about CouponHub and our mission to help you save money.', 1),
('Contact Us', 'contact-us', '<h1>Contact Us</h1><p>Have questions? Reach out to us!</p>', 'Contact Us - CouponHub', 'Get in touch with the CouponHub team.', 1),
('Privacy Policy', 'privacy-policy', '<h1>Privacy Policy</h1><p>Your privacy is important to us.</p>', 'Privacy Policy - CouponHub', 'Read our privacy policy.', 1),
('Terms of Service', 'terms-of-service', '<h1>Terms of Service</h1><p>Please read our terms carefully.</p>', 'Terms of Service - CouponHub', 'Our terms and conditions.', 1),
('Cookie Policy', 'cookie-policy', '<h1>Cookie Policy</h1><p>We use cookies to enhance your experience.</p>', 'Cookie Policy - CouponHub', 'Learn about our cookie usage.', 1),
('FAQ', 'faq', '<h1>Frequently Asked Questions</h1><p>Find answers to common questions.</p>', 'FAQ - CouponHub', 'Frequently asked questions about coupons and deals.', 1);

COMMIT;
