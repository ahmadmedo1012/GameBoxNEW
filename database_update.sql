-- Database Schema Updates for Enhanced Order Management
-- تحديثات قاعدة البيانات لتحسين إدارة الطلبات والأداء
-- الإصدار: 3.0 - Enhanced Performance & Reliability

-- ===================================================
-- إضافة الأعمدة المطلوبة إذا لم تكن موجودة
-- ===================================================

-- Add charge column if it doesn't exist (for provider cost tracking)
ALTER TABLE `orders`
ADD COLUMN IF NOT EXISTS `charge` DECIMAL(10, 4) DEFAULT 0 COMMENT 'Provider charge in USD';

-- Add updated_at column if it doesn't exist
ALTER TABLE `orders`
ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Last update timestamp';

-- Add additional columns for enhanced order tracking
ALTER TABLE `orders`
ADD COLUMN IF NOT EXISTS `start_count` INT(11) DEFAULT 0 COMMENT 'Initial count before order',
ADD COLUMN IF NOT EXISTS `remains` INT(11) DEFAULT 0 COMMENT 'Remaining quantity to complete';

-- ===================================================
-- إضافة الفهارس لتحسين الأداء
-- ===================================================

-- Add index on status for faster filtering
ALTER TABLE `orders`
ADD INDEX IF NOT EXISTS `idx_status` (`status`);

-- Add index on user_id and status for faster user queries
ALTER TABLE `orders`
ADD INDEX IF NOT EXISTS `idx_user_status` (`user_id`, `status`);

-- Add index on created_at for sorting
ALTER TABLE `orders`
ADD INDEX IF NOT EXISTS `idx_created_at` (`created_at`);

-- Add index on external_order_id for provider lookups
ALTER TABLE `orders`
ADD INDEX IF NOT EXISTS `idx_external_order_id` (`external_order_id`);

-- Add composite indexes for common query patterns
ALTER TABLE `orders`
ADD INDEX IF NOT EXISTS `idx_user_created` (`user_id`, `created_at`),
ADD INDEX IF NOT EXISTS `idx_service_status` (`service_id`, `status`),
ADD INDEX IF NOT EXISTS `idx_status_created` (`status`, `created_at`);

-- ===================================================
-- تحديث البيانات الموجودة
-- ===================================================

-- Update existing orders to set updated_at if null
UPDATE `orders`
SET `updated_at` = `created_at`
WHERE `updated_at` IS NULL;

-- Update existing orders to set remains if null
UPDATE `orders`
SET `remains` = `quantity` - COALESCE((SELECT SUM(quantity) FROM orders o2 WHERE o2.external_order_id = orders.external_order_id AND o2.status = 'completed'), 0)
WHERE `remains` = 0;

-- ===================================================
-- تحسينات أخرى للأداء
-- ===================================================

-- Optimize table for better performance
OPTIMIZE TABLE `orders`;

-- Analyze table to update MySQL statistics
ANALYZE TABLE `orders`;

-- ===================================================
-- إضافة جدول إحصائيات النظام إذا لم يكن موجود
-- ===================================================

CREATE TABLE IF NOT EXISTS `system_stats` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `stat_key` varchar(100) NOT NULL,
  `stat_value` text NOT NULL,
  `stat_type` enum('number','text','json') DEFAULT 'text',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_stat_key` (`stat_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- إدراج الإحصائيات الأولية إذا لم تكن موجودة
INSERT IGNORE INTO `system_stats` (`stat_key`, `stat_value`, `stat_type`) VALUES
('total_users', '0', 'number'),
('total_orders', '0', 'number'),
('total_revenue', '0', 'number'),
('last_service_sync', '', 'text'),
('cache_performance', '{"hits":0,"misses":0}', 'json');

-- ===================================================
-- إضافة جدول النشاط إذا لم يكن موجود
-- ===================================================

CREATE TABLE IF NOT EXISTS `activity_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_action` (`action`),
  KEY `idx_created` (`created_at`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================
-- تحديث الجداول الموجودة
-- ===================================================

-- Ensure users table has proper indexes
ALTER TABLE `users`
ADD INDEX IF NOT EXISTS `idx_phone` (`phone`),
ADD INDEX IF NOT EXISTS `idx_created` (`created_at`);

-- Ensure wallets table has proper indexes
ALTER TABLE `wallets`
ADD INDEX IF NOT EXISTS `idx_balance` (`balance`);

-- Ensure wallet_transactions table has proper indexes
ALTER TABLE `wallet_transactions`
ADD INDEX IF NOT EXISTS `idx_type_status` (`type`, `status`),
ADD INDEX IF NOT EXISTS `idx_created` (`created_at`);

-- Ensure services_cache table has proper indexes
ALTER TABLE `services_cache`
ADD INDEX IF NOT EXISTS `idx_category` (`category`),
ADD INDEX IF NOT EXISTS `idx_type` (`type`),
ADD INDEX IF NOT EXISTS `idx_provider` (`provider`),
ADD INDEX IF NOT EXISTS `idx_active` (`is_active`);

-- ===================================================
-- تنظيف وتحسين
-- ===================================================

-- Remove any duplicate indexes that might exist
ALTER TABLE `orders` DROP INDEX IF EXISTS `user_id`;
ALTER TABLE `orders` DROP INDEX IF EXISTS `service_id`;
ALTER TABLE `orders` DROP INDEX IF EXISTS `status_2`;

-- Clean up old data (optional - remove if you want to keep old data)
-- DELETE FROM `activity_log` WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY);

-- ===================================================
-- إحصائيات نهائية
-- ===================================================

-- Final statistics
SELECT
    'Database update completed successfully! ✅' as status,
    COUNT(*) as total_tables,
    (SELECT COUNT(*) FROM `orders`) as total_orders,
    (SELECT COUNT(*) FROM `users`) as total_users,
    (SELECT COUNT(*) FROM `services_cache` WHERE is_active = 1) as active_services
FROM information_schema.tables
WHERE table_schema = DATABASE();
