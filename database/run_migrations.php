<?php

/**
 * GameBox Database Migration Runner
 * 
 * هذا الملف يقوم بتشغيل التحديثات اللازمة لقاعدة البيانات
 * يتم تشغيله تلقائياً عند زيارة أي صفحة في الموقع
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once BASE_PATH . '/src/Utils/db.php';

class Migrations
{
    private static $migrations = [
        '001_initial_schema' => 'create_initial_tables',
        '002_add_notifications' => 'add_notifications_system',
        '003_add_providers' => 'add_providers_table',
        '004_add_exchange_rates' => 'add_exchange_rates_table',
        '005_add_system_stats' => 'add_system_stats_table',
        '006_add_activity_log' => 'add_activity_log_table',
        '007_add_indexes' => 'add_performance_indexes',
        '008_fix_providers_schema' => 'fix_providers_schema'
    ];

    public static function run()
    {
        try {
            // التحقق من وجود جدول migrations
            self::createMigrationsTable();

            // تشغيل التحديثات المعلقة
            $pendingMigrations = self::getPendingMigrations();

            foreach ($pendingMigrations as $migration) {
                self::runMigration($migration);
            }
        } catch (Exception $e) {
            error_log("Migration error: " . $e->getMessage());
        }
    }

    private static function createMigrationsTable()
    {
        $sql = "CREATE TABLE IF NOT EXISTS `migrations` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `migration` varchar(255) NOT NULL,
            `batch` int(11) NOT NULL,
            `executed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `migration` (`migration`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        Database::query($sql);
    }

    private static function getPendingMigrations()
    {
        $executedMigrations = Database::fetchAll("SELECT migration FROM migrations");
        $executed = array_column($executedMigrations, 'migration');

        return array_diff_key(self::$migrations, array_flip($executed));
    }

    private static function runMigration($migration)
    {
        $method = self::$migrations[$migration];

        if (method_exists(__CLASS__, $method)) {
            try {
                self::$method();

                // تسجيل التحديث كمنفذ
                Database::query(
                    "INSERT INTO migrations (migration, batch) VALUES (?, ?)",
                    [$migration, self::getNextBatch()]
                );

                error_log("Migration executed successfully: " . $migration);
            } catch (Exception $e) {
                error_log("Migration failed: " . $migration . " - " . $e->getMessage());
                throw $e;
            }
        }
    }

    private static function getNextBatch()
    {
        $result = Database::fetchOne("SELECT MAX(batch) as max_batch FROM migrations");
        return ($result['max_batch'] ?? 0) + 1;
    }

    // Migration Methods

    private static function create_initial_tables()
    {
        // إنشاء الجداول الأساسية
        $sql = "
        CREATE TABLE IF NOT EXISTS `users` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `phone` varchar(30) NOT NULL,
            `name` varchar(120) DEFAULT NULL,
            `password_hash` varchar(255) NOT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `phone` (`phone`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        
        CREATE TABLE IF NOT EXISTS `sessions` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `session_token` varchar(64) NOT NULL,
            `ip_address` varchar(45) DEFAULT NULL,
            `user_agent` text DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `expires_at` timestamp NULL DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `session_token` (`session_token`),
            KEY `idx_sessions_user` (`user_id`),
            KEY `idx_sessions_expires` (`expires_at`),
            CONSTRAINT `fk_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        
        CREATE TABLE IF NOT EXISTS `services_cache` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `external_id` varchar(100) NOT NULL,
            `name` varchar(255) NOT NULL,
            `name_ar` varchar(255) DEFAULT NULL,
            `category` varchar(100) DEFAULT NULL,
            `category_ar` varchar(100) DEFAULT NULL,
            `group_slug` varchar(100) DEFAULT NULL,
            `rate_per_1k` decimal(10,4) DEFAULT 0.0000,
            `rate_per_1k_lyd` decimal(10,4) DEFAULT NULL,
            `rate_per_1k_usd` decimal(10,4) DEFAULT NULL,
            `min` int(11) DEFAULT 0,
            `max` int(11) DEFAULT 0,
            `type` varchar(100) DEFAULT NULL,
            `subcategory` varchar(100) DEFAULT NULL,
            `description` text DEFAULT NULL,
            `description_ar` text DEFAULT NULL,
            `orders_count` int(11) DEFAULT 0,
            `sort_order` int(11) DEFAULT 0,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `external_id` (`external_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        
        CREATE TABLE IF NOT EXISTS `orders` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `external_order_id` varchar(64) DEFAULT NULL,
            `service_id` int(11) NOT NULL,
            `user_id` int(11) DEFAULT NULL,
            `quantity` int(11) NOT NULL,
            `link` varchar(500) DEFAULT NULL,
            `username` varchar(160) DEFAULT NULL,
            `status` varchar(50) DEFAULT 'pending',
            `price_lyd` decimal(12,2) DEFAULT 0.00,
            `notes` text DEFAULT NULL,
            `provider` varchar(50) DEFAULT 'peakerr',
            `external_id` varchar(255) DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `external_order_id` (`external_order_id`),
            KEY `idx_orders_service` (`service_id`),
            KEY `idx_orders_user` (`user_id`),
            KEY `idx_orders_status` (`status`),
            CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        
        CREATE TABLE IF NOT EXISTS `wallets` (
            `user_id` int(11) NOT NULL,
            `balance` decimal(12,2) NOT NULL DEFAULT 0.00,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`user_id`),
            CONSTRAINT `fk_wallets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        
        CREATE TABLE IF NOT EXISTS `wallet_transactions` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `type` enum('topup','deduct') NOT NULL,
            `amount` decimal(12,2) NOT NULL,
            `operator` enum('libyana','madar') DEFAULT NULL,
            `reference` varchar(160) DEFAULT NULL,
            `description` text DEFAULT NULL,
            `status` enum('pending','approved','rejected') DEFAULT 'pending',
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_wallet_user` (`user_id`),
            KEY `idx_wallet_type` (`type`),
            KEY `idx_wallet_status` (`status`),
            KEY `idx_wallet_created` (`created_at`),
            CONSTRAINT `fk_wallet_transactions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";

        Database::query($sql);
    }

    private static function add_notifications_system()
    {
        $sql = "
        CREATE TABLE IF NOT EXISTS `notifications` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `title` varchar(255) NOT NULL,
            `title_ar` varchar(255) DEFAULT NULL,
            `content` text NOT NULL,
            `content_ar` text DEFAULT NULL,
            `type` enum('info','success','warning','error') DEFAULT 'info',
            `priority` enum('low','medium','high') DEFAULT 'medium',
            `is_active` tinyint(1) DEFAULT 1,
            `show_on_homepage` tinyint(1) DEFAULT 0,
            `show_in_header` tinyint(1) DEFAULT 0,
            `start_date` datetime DEFAULT NULL,
            `end_date` datetime DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        
        CREATE TABLE IF NOT EXISTS `notification_views` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `notification_id` int(11) NOT NULL,
            `user_id` int(11) DEFAULT NULL,
            `ip_address` varchar(45) DEFAULT NULL,
            `user_agent` text DEFAULT NULL,
            `viewed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_notification_views_notification` (`notification_id`),
            KEY `idx_notification_views_user` (`user_id`),
            CONSTRAINT `fk_notification_views_notification` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_notification_views_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";

        Database::query($sql);
    }

    private static function add_providers_table()
    {
        $sql = "
        CREATE TABLE IF NOT EXISTS `providers` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `name` varchar(100) NOT NULL,
            `slug` varchar(50) NOT NULL,
            `api_url` varchar(255) DEFAULT NULL,
            `api_key` varchar(255) DEFAULT NULL,
            `is_active` tinyint(1) DEFAULT 1,
            `is_primary` tinyint(1) DEFAULT 0,
            `balance` decimal(12,2) DEFAULT 0.00,
            `currency` varchar(10) DEFAULT 'USD',
            `settings` json DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `slug` (`slug`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";

        Database::query($sql);

        // إدراج مزود افتراضي مع حماية من التكرار عبر فهرس slug الفريد
        try {
            Database::query(
                "INSERT INTO providers (name, slug, api_url, api_key, is_active, is_primary) VALUES (?, ?, ?, ?, ?, ?) 
                 ON DUPLICATE KEY UPDATE name = VALUES(name), api_url = VALUES(api_url), api_key = VALUES(api_key), is_active = VALUES(is_active), is_primary = VALUES(is_primary)",
                ['Peakerr', 'peakerr', 'https://mohammedstore.com/api/v2', '', 1, 1]
            );
        } catch (Exception $e) {
            // تجاهل إذا لم يكن المفتاح الفريد متاحاً بعد؛ ستصلحه fix_providers_schema
        }
    }

    private static function add_exchange_rates_table()
    {
        $sql = "
        CREATE TABLE IF NOT EXISTS `exchange_rates` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `from_currency` varchar(10) NOT NULL,
            `to_currency` varchar(10) NOT NULL,
            `rate` decimal(10,4) NOT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `currency_pair` (`from_currency`, `to_currency`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";

        Database::query($sql);

        // إدراج سعر الصرف الافتراضي (سيتم تحديثه لاحقاً من خلال لوحة الإدارة)
        $existing = Database::fetchOne("SELECT COUNT(*) as count FROM exchange_rates WHERE from_currency = 'USD' AND to_currency = 'LYD'");
        if ($existing['count'] == 0) {
            Database::query(
                "INSERT INTO exchange_rates (from_currency, to_currency, rate) VALUES (?, ?, ?)",
                ['USD', 'LYD', 12.0000]
            );
        }
    }

    private static function add_system_stats_table()
    {
        $sql = "
        CREATE TABLE IF NOT EXISTS `system_stats` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `stat_key` varchar(100) NOT NULL,
            `stat_value` text NOT NULL,
            `stat_type` enum('number','text','json') DEFAULT 'text',
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `stat_key` (`stat_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";

        Database::query($sql);

        // إدراج الإحصائيات الأولية
        $stats = [
            ['total_users', '0', 'number'],
            ['total_orders', '0', 'number'],
            ['total_revenue', '0', 'number'],
            ['last_service_sync', '', 'text']
        ];

        foreach ($stats as $stat) {
            $existing = Database::fetchOne("SELECT COUNT(*) as count FROM system_stats WHERE stat_key = ?", [$stat[0]]);
            if ($existing['count'] == 0) {
                Database::query(
                    "INSERT INTO system_stats (stat_key, stat_value, stat_type) VALUES (?, ?, ?)",
                    $stat
                );
            }
        }
    }

    private static function add_activity_log_table()
    {
        $sql = "
        CREATE TABLE IF NOT EXISTS `activity_log` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) DEFAULT NULL,
            `action` varchar(100) NOT NULL,
            `description` text DEFAULT NULL,
            `ip_address` varchar(45) DEFAULT NULL,
            `user_agent` text DEFAULT NULL,
            `metadata` json DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_activity_user` (`user_id`),
            KEY `idx_activity_action` (`action`),
            KEY `idx_activity_created` (`created_at`),
            CONSTRAINT `fk_activity_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";

        Database::query($sql);
    }

    private static function add_performance_indexes()
    {
        $indexes = [
            "CREATE INDEX IF NOT EXISTS `idx_orders_user_status` ON `orders` (`user_id`, `status`)",
            "CREATE INDEX IF NOT EXISTS `idx_orders_service_status` ON `orders` (`service_id`, `status`)",
            "CREATE INDEX IF NOT EXISTS `idx_orders_created_status` ON `orders` (`created_at`, `status`)",
            "CREATE INDEX IF NOT EXISTS `idx_services_name_search` ON `services_cache` (`name`)",
            "CREATE INDEX IF NOT EXISTS `idx_services_name_ar_search` ON `services_cache` (`name_ar`)",
            "CREATE INDEX IF NOT EXISTS `idx_wallet_transactions_user_type` ON `wallet_transactions` (`user_id`, `type`)",
            "CREATE INDEX IF NOT EXISTS `idx_wallet_transactions_status_created` ON `wallet_transactions` (`status`, `created_at`)",
            "CREATE INDEX IF NOT EXISTS `idx_notifications_active` ON `notifications` (`is_active`)",
            "CREATE INDEX IF NOT EXISTS `idx_notifications_type` ON `notifications` (`type`)",
            "CREATE INDEX IF NOT EXISTS `idx_notifications_priority` ON `notifications` (`priority`)",
            "CREATE INDEX IF NOT EXISTS `idx_providers_active` ON `providers` (`is_active`)",
            "CREATE INDEX IF NOT EXISTS `idx_providers_primary` ON `providers` (`is_primary`)"
        ];

        foreach ($indexes as $index) {
            try {
                Database::query($index);
            } catch (Exception $e) {
                // تجاهل الأخطاء في إنشاء الفهارس (قد تكون موجودة بالفعل)
                error_log("Index creation warning: " . $e->getMessage());
            }
        }
    }

    /**
     * إصلاح بنية جدول المزودين ومنع التكرارات
     */
    private static function fix_providers_schema()
    {
        // إذا لم يكن الجدول موجوداً، دع create_initial_tables يتكفل
        $exists = Database::fetchOne("SHOW TABLES LIKE 'providers'");
        if (!$exists) {
            self::add_providers_table();
            return;
        }

        try {
            // إضافة مفتاح أساسي مؤقت إن لم يوجد لتسهيل إزالة التكرارات
            $hasPrimary = Database::fetchOne("SHOW KEYS FROM providers WHERE Key_name = 'PRIMARY'");
            if (!$hasPrimary) {
                try {
                    Database::query("ALTER TABLE providers ADD COLUMN tmp_pk INT NOT NULL AUTO_INCREMENT PRIMARY KEY");
                } catch (Exception $e) {
                    // قد يكون tmp_pk مضاف مسبقاً
                }
            }

            // إزالة التكرارات بناءً على slug (الإبقاء على أول صف)
            try {
                Database::query("DELETE p1 FROM providers p1 INNER JOIN providers p2 ON p1.slug = p2.slug AND p1.tmp_pk > p2.tmp_pk");
            } catch (Exception $e) {
                // إذا لم يوجد tmp_pk، نتجاهل (قد لا توجد تكرارات)
            }

            // إضافة فهرس فريد على slug لمنع التكرار مستقبلاً
            try {
                Database::query("ALTER TABLE providers ADD UNIQUE KEY `slug_unique` (`slug`)");
            } catch (Exception $e) {
                // قد يكون موجوداً
            }

            // إضافة أعمدة الطوابع الزمنية إذا لم تكن موجودة
            try { Database::query("ALTER TABLE providers ADD COLUMN created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP"); } catch (Exception $e) {}
            try { Database::query("ALTER TABLE providers ADD COLUMN updated_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"); } catch (Exception $e) {}

            // نقل المحرك إلى InnoDB
            try { Database::query("ALTER TABLE providers ENGINE=InnoDB"); } catch (Exception $e) {}

            // تعيين id كمفتاح أساسي AUTO_INCREMENT
            try {
                // تأكد أن العمود id موجود ومحدد بشكل صحيح
                Database::query("ALTER TABLE providers MODIFY COLUMN id INT(11) NOT NULL");
            } catch (Exception $e) {}

            // إزالة المفتاح الأساسي المؤقت إن وجد، وتعيين id كمفتاح أساسي مع AUTO_INCREMENT
            try { Database::query("ALTER TABLE providers DROP PRIMARY KEY"); } catch (Exception $e) {}
            try { Database::query("ALTER TABLE providers MODIFY COLUMN id INT(11) NOT NULL AUTO_INCREMENT, ADD PRIMARY KEY (id)"); } catch (Exception $e) {}
            try { Database::query("ALTER TABLE providers DROP COLUMN tmp_pk"); } catch (Exception $e) {}

        } catch (Exception $e) {
            error_log('fix_providers_schema error: ' . $e->getMessage());
            throw $e;
        }
    }
}

