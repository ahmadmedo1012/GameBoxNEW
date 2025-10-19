-- ===================================================
-- GameBox - نظام إدارة خدمات التواصل الاجتماعي
-- ملف SQL شامل ونهائي - بدون تكرارات
-- تم الإنشاء: 2025-10-18
-- الإصدار: 3.0 - Optimized & Enhanced
-- ===================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- ===================================================
-- قاعدة البيانات: gamebox_db
-- ===================================================

-- حذف الجداول القديمة إذا كانت موجودة
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `activity_log`;
DROP TABLE IF EXISTS `admin_sessions`;
DROP TABLE IF EXISTS `daily_statistics`;
DROP TABLE IF EXISTS `exchange_rates`;
DROP TABLE IF EXISTS `migrations`;
DROP TABLE IF EXISTS `monthly_rewards`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `notification_stats`;
DROP TABLE IF EXISTS `notification_views`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `providers`;
DROP TABLE IF EXISTS `services_cache`;
DROP TABLE IF EXISTS `service_favorites`;
DROP TABLE IF EXISTS `sessions`;
DROP TABLE IF EXISTS `system_settings`;
DROP TABLE IF EXISTS `system_stats`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `wallets`;
DROP TABLE IF EXISTS `wallet_transactions`;
SET FOREIGN_KEY_CHECKS = 1;

-- ===================================================
-- جدول المستخدمين - users
-- ===================================================
CREATE TABLE `users` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `email` VARCHAR(255) DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('user', 'admin') DEFAULT 'user',
  `is_active` TINYINT(1) DEFAULT 1,
  `is_verified` TINYINT(1) DEFAULT 0,
  `verification_code` VARCHAR(10) DEFAULT NULL,
  `last_login` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_phone` (`phone`),
  UNIQUE KEY `unique_email` (`email`),
  KEY `idx_phone` (`phone`),
  KEY `idx_role` (`role`),
  KEY `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- جدول الجلسات - sessions
-- ===================================================
CREATE TABLE `sessions` (
  `id` VARCHAR(128) NOT NULL,
  `user_id` INT(11) NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` TEXT DEFAULT NULL,
  `data` LONGTEXT DEFAULT NULL,
  `last_activity` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `expires_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_expires` (`expires_at`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- جدول جلسات المديرين - admin_sessions
-- ===================================================
CREATE TABLE `admin_sessions` (
  `id` VARCHAR(128) NOT NULL,
  `admin_id` INT(11) DEFAULT NULL,
  `admin_name` VARCHAR(255) DEFAULT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `user_agent` TEXT DEFAULT NULL,
  `last_activity` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `expires_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_admin_id` (`admin_id`),
  KEY `idx_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- جدول المحافظ - wallets
-- ===================================================
CREATE TABLE `wallets` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `balance` DECIMAL(12,2) DEFAULT 0.00,
  `locked_balance` DECIMAL(12,2) DEFAULT 0.00,
  `total_earned` DECIMAL(12,2) DEFAULT 0.00,
  `total_spent` DECIMAL(12,2) DEFAULT 0.00,
  `currency` VARCHAR(3) DEFAULT 'LYD',
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_wallet` (`user_id`),
  KEY `idx_balance` (`balance`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- جدول معاملات المحافظ - wallet_transactions
-- ===================================================
CREATE TABLE `wallet_transactions` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `type` ENUM('topup', 'deduct', 'refund', 'reward') NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `balance_before` DECIMAL(12,2) DEFAULT 0.00,
  `balance_after` DECIMAL(12,2) DEFAULT 0.00,
  `status` ENUM('pending', 'approved', 'rejected', 'completed') DEFAULT 'pending',
  `operator` VARCHAR(50) DEFAULT NULL,
  `reference` VARCHAR(100) DEFAULT NULL,
  `receipt_image` VARCHAR(255) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `processed_by` INT(11) DEFAULT NULL,
  `processed_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_type` (`type`),
  KEY `idx_status` (`status`),
  KEY `idx_created` (`created_at`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- جدول مزودي الخدمات - providers
-- ===================================================
CREATE TABLE `providers` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(50) NOT NULL,
  `api_url` VARCHAR(255) DEFAULT NULL,
  `api_key` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `is_primary` TINYINT(1) DEFAULT 0,
  `balance` DECIMAL(12,2) DEFAULT 0.00,
  `currency` VARCHAR(10) DEFAULT 'USD',
  `settings` LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`settings`)),
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_slug` (`slug`),
  KEY `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- جدول الخدمات المخزنة - services_cache
-- ===================================================
CREATE TABLE `services_cache` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `external_id` VARCHAR(100) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `name_ar` VARCHAR(255) DEFAULT NULL,
  `category` VARCHAR(100) DEFAULT NULL,
  `category_ar` VARCHAR(100) DEFAULT NULL,
  `provider` VARCHAR(50) DEFAULT NULL,
  `rate` DECIMAL(10,4) DEFAULT 0.0000,
  `min_quantity` INT(11) DEFAULT 0,
  `max_quantity` INT(11) DEFAULT 0,
  `type` VARCHAR(100) DEFAULT NULL,
  `subcategory` VARCHAR(100) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `description_ar` TEXT DEFAULT NULL,
  `orders_count` INT(11) DEFAULT 0,
  `sort_order` INT(11) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `visible` TINYINT(1) DEFAULT 1,
  `last_updated` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_external_id` (`external_id`),
  KEY `idx_category` (`category`),
  KEY `idx_type` (`type`),
  KEY `idx_provider` (`provider`),
  KEY `idx_active` (`is_active`),
  KEY `idx_rate` (`rate`),
  KEY `idx_orders` (`orders_count`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- جدول الطلبات - orders
-- ===================================================
CREATE TABLE `orders` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) DEFAULT NULL,
  `service_id` INT(11) NOT NULL,
  `external_order_id` VARCHAR(100) DEFAULT NULL,
  `quantity` INT(11) NOT NULL,
  `link` VARCHAR(500) DEFAULT NULL,
  `username` VARCHAR(255) DEFAULT NULL,
  `status` VARCHAR(50) DEFAULT 'pending',
  `price_lyd` DECIMAL(12,2) DEFAULT 0.00,
  `notes` TEXT DEFAULT NULL,
  `provider` VARCHAR(50) DEFAULT NULL,
  `start_count` INT(11) DEFAULT 0,
  `remains` INT(11) DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_service_id` (`service_id`),
  KEY `idx_status` (`status`),
  KEY `idx_external` (`external_order_id`),
  KEY `idx_created` (`created_at`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`service_id`) REFERENCES `services_cache`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- جدول المفضلة - service_favorites
-- ===================================================
CREATE TABLE `service_favorites` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `service_id` INT(11) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_favorite` (`user_id`, `service_id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_service` (`service_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`service_id`) REFERENCES `services_cache`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- جدول الإشعارات - notifications
-- ===================================================
CREATE TABLE `notifications` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `title_ar` VARCHAR(255) DEFAULT NULL,
  `content` TEXT NOT NULL,
  `content_ar` TEXT DEFAULT NULL,
  `type` VARCHAR(20) DEFAULT 'info',
  `priority` VARCHAR(20) DEFAULT 'medium',
  `is_active` TINYINT(1) DEFAULT 1,
  `show_on_homepage` TINYINT(1) DEFAULT 0,
  `show_in_header` TINYINT(1) DEFAULT 0,
  `start_date` TIMESTAMP NULL DEFAULT NULL,
  `end_date` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_active` (`is_active`),
  KEY `idx_dates` (`start_date`, `end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- جدول إحصائيات الإشعارات - notification_stats
-- ===================================================
CREATE TABLE `notification_stats` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `notification_id` INT(11) NOT NULL,
  `total_views` INT(11) DEFAULT 0,
  `unique_views` INT(11) DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_notification` (`notification_id`),
  FOREIGN KEY (`notification_id`) REFERENCES `notifications`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- جدول مشاهدات الإشعارات - notification_views
-- ===================================================
CREATE TABLE `notification_views` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `notification_id` INT(11) NOT NULL,
  `user_id` INT(11) DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` TEXT DEFAULT NULL,
  `viewed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notification` (`notification_id`),
  KEY `idx_user` (`user_id`),
  FOREIGN KEY (`notification_id`) REFERENCES `notifications`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- جدول الجوائز الشهرية - monthly_rewards
-- ===================================================
CREATE TABLE `monthly_rewards` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `month` VARCHAR(7) NOT NULL,
  `rank` INT(11) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `reference` VARCHAR(100) NOT NULL,
  `status` ENUM('pending', 'processed', 'failed') DEFAULT 'pending',
  `processed_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_month` (`user_id`, `month`),
  KEY `idx_month` (`month`),
  KEY `idx_status` (`status`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- جدول سجل النشاط - activity_log
-- ===================================================
CREATE TABLE `activity_log` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` TEXT DEFAULT NULL,
  `metadata` LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_action` (`action`),
  KEY `idx_created` (`created_at`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- جدول الإحصائيات اليومية - daily_statistics
-- ===================================================
CREATE TABLE `daily_statistics` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `date` DATE NOT NULL,
  `total_orders` INT(11) DEFAULT 0,
  `completed_orders` INT(11) DEFAULT 0,
  `total_revenue` DECIMAL(10,2) DEFAULT 0.00,
  `new_users` INT(11) DEFAULT 0,
  `active_users` INT(11) DEFAULT 0,
  `wallet_topups` INT(11) DEFAULT 0,
  `topup_amount` DECIMAL(10,2) DEFAULT 0.00,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_date` (`date`),
  KEY `idx_date` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- جدول أسعار الصرف - exchange_rates
-- ===================================================
CREATE TABLE `exchange_rates` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `from_currency` VARCHAR(10) NOT NULL,
  `to_currency` VARCHAR(10) NOT NULL,
  `rate` DECIMAL(10,4) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_currency_pair` (`from_currency`, `to_currency`),
  KEY `idx_currencies` (`from_currency`, `to_currency`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- جدول إعدادات النظام - system_settings
-- ===================================================
CREATE TABLE `system_settings` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  `setting_type` ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
  `category` VARCHAR(50) DEFAULT 'general',
  `description` TEXT DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_setting_key` (`setting_key`),
  KEY `idx_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- جدول إحصائيات النظام - system_stats
-- ===================================================
CREATE TABLE `system_stats` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `stat_key` VARCHAR(100) NOT NULL,
  `stat_value` TEXT NOT NULL,
  `stat_type` ENUM('number', 'text', 'json') DEFAULT 'text',
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_stat_key` (`stat_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- جدول الترحيلات - migrations
-- ===================================================
CREATE TABLE `migrations` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `migration` VARCHAR(255) NOT NULL,
  `batch` INT(11) NOT NULL,
  `executed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- إضافة البيانات الافتراضية
-- ===================================================

-- إعدادات النظام الافتراضية
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_type`, `category`, `description`) VALUES
('site_name', 'GameBox — مركز أحمد للهاتف المحمول', 'string', 'general', 'اسم الموقع'),
('whatsapp_number', '218912345678', 'string', 'contact', 'رقم الواتساب'),
('telegram_username', 'yourusername', 'string', 'contact', 'اسم المستخدم تيليجرام (بدون @)'),
('profit_percentage', '20', 'number', 'pricing', 'نسبة الربح (%)'),
('provider_price_increase', '0', 'number', 'pricing', 'زيادة السعر لكل مزود (LYD)'),
('min_deposit', '10', 'number', 'wallet', 'الحد الأدنى للإيداع (LYD)'),
('max_deposit', '1000', 'number', 'wallet', 'الحد الأقصى للإيداع (LYD)'),
('maintenance_mode', '0', 'boolean', 'general', 'وضع الصيانة');

-- سعر الصرف الافتراضي
INSERT INTO `exchange_rates` (`from_currency`, `to_currency`, `rate`) VALUES
('USD', 'LYD', 4.8500);

-- إحصائيات النظام الافتراضية
INSERT INTO `system_stats` (`stat_key`, `stat_value`, `stat_type`) VALUES
('total_users', '0', 'number'),
('total_orders', '0', 'number'),
('total_revenue', '0', 'number');

-- مزود الخدمة الافتراضي
INSERT INTO `providers` (`name`, `slug`, `api_url`, `is_active`, `is_primary`, `currency`) VALUES
('Peakerr', 'peakerr', 'https://peakerr.com/api/v2', 1, 1, 'USD');

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- ===================================================
-- ملاحظات مهمة:
-- ===================================================
-- 1. هذا الملف يحتوي على بنية قاعدة البيانات الكاملة
-- 2. جميع الجداول تستخدم InnoDB للدعم الكامل للـ FOREIGN KEYS
-- 3. تم إضافة INDEXES لتحسين الأداء
-- 4. تم إزالة جميع التكرارات
-- 5. استخدم هذا الملف لإنشاء قاعدة بيانات جديدة
-- 6. تأكد من تحديث بيانات API KEY في جدول providers
-- 7. تأكد من تحديث الإعدادات في system_settings حسب الحاجة
-- ===================================================



