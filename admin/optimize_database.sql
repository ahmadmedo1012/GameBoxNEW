-- ========================================
-- Database Optimization Script - SAFE VERSION
-- تحسين أداء قاعدة البيانات - نسخة آمنة
-- ========================================

-- Add indexes for better query performance
-- Only add if column exists

-- Orders Table
ALTER TABLE `orders` 
    ADD INDEX IF NOT EXISTS `idx_status` (`status`),
    ADD INDEX IF NOT EXISTS `idx_user_id` (`user_id`),
    ADD INDEX IF NOT EXISTS `idx_created_at` (`created_at`),
    ADD INDEX IF NOT EXISTS `idx_status_created` (`status`, `created_at`);

-- Users Table
ALTER TABLE `users` 
    ADD INDEX IF NOT EXISTS `idx_phone` (`phone`),
    ADD INDEX IF NOT EXISTS `idx_created_at` (`created_at`);

-- Wallets Table
ALTER TABLE `wallets` 
    ADD INDEX IF NOT EXISTS `idx_user_id` (`user_id`);

-- Add unique constraint only if it doesn't exist
-- Check first: SELECT COUNT(*) FROM wallets GROUP BY user_id HAVING COUNT(*) > 1;
-- ALTER TABLE `wallets` ADD UNIQUE INDEX `idx_unique_user` (`user_id`);

-- Wallet Transactions Table
ALTER TABLE `wallet_transactions` 
    ADD INDEX IF NOT EXISTS `idx_user_id` (`user_id`),
    ADD INDEX IF NOT EXISTS `idx_status` (`status`),
    ADD INDEX IF NOT EXISTS `idx_type` (`type`),
    ADD INDEX IF NOT EXISTS `idx_created_at` (`created_at`);

-- Services Cache Table
ALTER TABLE `services_cache` 
    ADD INDEX IF NOT EXISTS `idx_provider` (`provider`),
    ADD INDEX IF NOT EXISTS `idx_category` (`category`),
    ADD INDEX IF NOT EXISTS `idx_type` (`type`),
    ADD INDEX IF NOT EXISTS `idx_is_active` (`is_active`),
    ADD INDEX IF NOT EXISTS `idx_category_type` (`category`, `type`);

-- Activity Log Table (if exists)
-- ALTER TABLE `activity_log` 
--     ADD INDEX IF NOT EXISTS `idx_user_id` (`user_id`),
--     ADD INDEX IF NOT EXISTS `idx_action` (`action`),
--     ADD INDEX IF NOT EXISTS `idx_created_at` (`created_at`);

-- Providers Table
ALTER TABLE `providers` 
    ADD INDEX IF NOT EXISTS `idx_is_active` (`is_active`);

-- System Settings Table
ALTER TABLE `system_settings` 
    ADD INDEX IF NOT EXISTS `idx_setting_key` (`setting_key`);

-- Optimize tables
OPTIMIZE TABLE `orders`;
OPTIMIZE TABLE `users`;
OPTIMIZE TABLE `wallets`;
OPTIMIZE TABLE `wallet_transactions`;
OPTIMIZE TABLE `services_cache`;
OPTIMIZE TABLE `providers`;
OPTIMIZE TABLE `system_settings`;

-- Add comments for documentation
ALTER TABLE `orders` COMMENT = 'Orders table - optimized with indexes';
ALTER TABLE `users` COMMENT = 'Users table - optimized with indexes';
ALTER TABLE `wallets` COMMENT = 'Wallets table - optimized with indexes';
ALTER TABLE `services_cache` COMMENT = 'Services cache - optimized with indexes';

SELECT 'Database optimization completed successfully! ✅' AS status;

