<?php
if (!defined('BASE_PATH')) {
    require_once dirname(dirname(__DIR__)) . '/config/config.php';
}
require_once __DIR__ . '/logger.php';

class Database {
    private static $connection = null;
    
    public static function connect() {
        if (self::$connection === null) {
            try {
                // الاتصال بقاعدة البيانات MySQL مباشرة
                self::$connection = new mysqli(
                    DB_HOST,
                    DB_USER,
                    DB_PASS,
                    DB_NAME,
                    DB_PORT
                );

                if (self::$connection->connect_error) {
                    Logger::error('فشل في الاتصال بقاعدة البيانات', [
                        'error' => self::$connection->connect_error,
                        'host' => DB_HOST,
                        'database' => DB_NAME
                    ]);
                    throw new Exception('فشل في الاتصال بقاعدة البيانات: ' . self::$connection->connect_error);
                }

                self::$connection->set_charset('utf8mb4');

                // إنشاء الجداول الأساسية إذا لم تكن موجودة
                self::createBasicTables();

            } catch (Exception $e) {
                // Log the error for debugging
                Logger::error('فشل الاتصال بقاعدة البيانات', [
                    'error' => $e->getMessage(),
                    'host' => DB_HOST,
                    'database' => DB_NAME,
                    'user' => DB_USER
                ]);

                // Re-throw the exception instead of showing HTML error
                throw $e;
            }
        }

        return self::$connection;
    }

    /**
     * اختبار الاتصال بقاعدة البيانات
     */
    public static function testConnection() {
        try {
            $conn = self::connect();
            
            if ($conn instanceof mysqli) {
                if ($conn->ping()) {
                    return ['success' => true, 'message' => 'الاتصال ناجح'];
                } else {
                    return ['success' => false, 'error' => 'فشل في ping قاعدة البيانات'];
                }
            }
            
            return ['success' => false, 'error' => 'نوع اتصال غير معروف'];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private static function createBasicTables() {
        $conn = self::$connection;

        // إنشاء جدول المستخدمين إذا لم يكن موجود
        $conn->query("CREATE TABLE IF NOT EXISTS users (
            id INT(11) NOT NULL AUTO_INCREMENT,
            phone VARCHAR(30) NOT NULL,
            name VARCHAR(120) DEFAULT NULL,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY phone (phone)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // إنشاء جدول الجلسات
        $conn->query("CREATE TABLE IF NOT EXISTS sessions (
            id INT(11) NOT NULL AUTO_INCREMENT,
            user_id INT(11) NOT NULL,
            session_token VARCHAR(64) NOT NULL,
            ip_address VARCHAR(45) DEFAULT NULL,
            user_agent TEXT DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            expires_at TIMESTAMP NULL DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY session_token (session_token),
            KEY idx_sessions_user (user_id),
            KEY idx_sessions_expires (expires_at),
            CONSTRAINT fk_sessions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // إنشاء جدول المحافظ
        $conn->query("CREATE TABLE IF NOT EXISTS wallets (
            user_id INT(11) NOT NULL,
            balance DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id),
            CONSTRAINT fk_wallets_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // إنشاء جدول معاملات المحافظ
        $conn->query("CREATE TABLE IF NOT EXISTS wallet_transactions (
            id INT(11) NOT NULL AUTO_INCREMENT,
            user_id INT(11) NOT NULL,
            type ENUM('topup','deduct') NOT NULL,
            amount DECIMAL(12,2) NOT NULL,
            operator ENUM('libyana','madar') DEFAULT NULL,
            reference VARCHAR(160) DEFAULT NULL,
            description TEXT DEFAULT NULL,
            status ENUM('pending','approved','rejected') DEFAULT 'pending',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_wallet_user (user_id),
            KEY idx_wallet_type (type),
            KEY idx_wallet_status (status),
            CONSTRAINT fk_wallet_transactions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // إنشاء جدول المزودين
        $conn->query("CREATE TABLE IF NOT EXISTS providers (
            id INT(11) NOT NULL AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            slug VARCHAR(50) NOT NULL,
            api_url VARCHAR(255) DEFAULT NULL,
            api_key VARCHAR(255) DEFAULT NULL,
            is_active TINYINT(1) DEFAULT 1,
            is_primary TINYINT(1) DEFAULT 0,
            balance DECIMAL(12,2) DEFAULT 0.00,
            currency VARCHAR(10) DEFAULT 'USD',
            settings JSON DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY slug (slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // إنشاء جدول أسعار الصرف
        $conn->query("CREATE TABLE IF NOT EXISTS exchange_rates (
            id INT(11) NOT NULL AUTO_INCREMENT,
            from_currency VARCHAR(10) NOT NULL,
            to_currency VARCHAR(10) NOT NULL,
            rate DECIMAL(10,4) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY currency_pair (from_currency, to_currency)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // إنشاء جدول إحصائيات النظام
        $conn->query("CREATE TABLE IF NOT EXISTS system_stats (
            id INT(11) NOT NULL AUTO_INCREMENT,
            stat_key VARCHAR(100) NOT NULL,
            stat_value TEXT NOT NULL,
            stat_type ENUM('number','text','json') DEFAULT 'text',
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY stat_key (stat_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // إدراج البيانات الأولية
        try {
            $conn->query("INSERT IGNORE INTO providers (name, slug, api_url, api_key, is_active, is_primary)
                         VALUES ('Peakerr', 'peakerr', 'https://peakerr.com/api/v2', '', 1, 1)");

            $conn->query("INSERT IGNORE INTO exchange_rates (from_currency, to_currency, rate)
                         VALUES ('USD', 'LYD', 12.0000)");

            $conn->query("INSERT IGNORE INTO system_stats (stat_key, stat_value, stat_type)
                         VALUES ('total_users', '0', 'number')");

            $conn->query("INSERT IGNORE INTO system_stats (stat_key, stat_value, stat_type)
                         VALUES ('total_orders', '0', 'number')");

            $conn->query("INSERT IGNORE INTO system_stats (stat_key, stat_value, stat_type)
                         VALUES ('total_revenue', '0', 'number')");
        } catch (Exception $e) {
            // قد تكون البيانات موجودة بالفعل
        }
    }
    
    public static function query($sql, $params = []) {
        $conn = self::connect();

        if (empty($params)) {
            $result = $conn->query($sql);
            if (!$result) {
                throw new Exception('خطأ في الاستعلام: ' . $conn->error);
            }
            return $result;
        }

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception('خطأ في تحضير الاستعلام: ' . $conn->error);
        }

        if (!empty($params)) {
            $types = '';
            $values = [];

            foreach ($params as $param) {
                if (is_int($param)) {
                    $types .= 'i';
                } elseif (is_double($param)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }
                $values[] = $param;
            }

            $stmt->bind_param($types, ...$values);
        }

        if (!$stmt->execute()) {
            throw new Exception('خطأ في تنفيذ الاستعلام: ' . $stmt->error);
        }

        $result = $stmt->get_result();
        $stmt->close();

        return $result;
    }
    
    public static function fetchAll($sql, $params = []) {
        $result = self::query($sql, $params);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function fetchOne($sql, $params = []) {
        $result = self::query($sql, $params);
        return $result->fetch_assoc();
    }

    public static function fetchColumn($sql, $params = []) {
        $result = self::query($sql, $params);
        $row = $result->fetch_array(MYSQLI_NUM);
        return $row ? $row[0] : null;
    }

    public static function lastInsertId() {
        return self::connect()->insert_id;
    }

    public static function escape($string) {
        return self::connect()->real_escape_string($string);
    }
}
?>
