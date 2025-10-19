-- Database Schema Updates for Enhanced Order Management
-- تحديثات قاعدة البيانات لتحسين إدارة الطلبات

-- Add charge column if it doesn't exist (for provider cost tracking)
ALTER TABLE `orders` 
ADD COLUMN IF NOT EXISTS `charge` DECIMAL(10, 4) DEFAULT 0 COMMENT 'Provider charge in USD';

-- Add updated_at column if it doesn't exist
ALTER TABLE `orders` 
ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Last update timestamp';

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

-- Update existing orders to set updated_at if null
UPDATE `orders` 
SET `updated_at` = `created_at` 
WHERE `updated_at` IS NULL;

-- Note: CREATE VIEW removed because free hosting doesn't support it
-- إشعار: تم حذف CREATE VIEW لأن الاستضافة المجانية لا تدعمها
