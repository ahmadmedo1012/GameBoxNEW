<?php
if (!defined('BASE_PATH')) {
    require_once dirname(dirname(__DIR__)) . '/config/config.php';
}
require_once __DIR__ . '/logger.php';

class Database {
    private static $connection = null;
    private static $connectionAttempts = 0;
    private static $lastConnectionTime = 0;

    public static function connect() {
        // Reconnect if connection is stale (older than 5 minutes)
        if (self::$connection !== null &&
            (time() - self::$lastConnectionTime) > 300 &&
            !self::isConnectionAlive()) {
            self::disconnect();
        }

        if (self::$connection === null) {
            self::$connectionAttempts = 0;
            self::establishConnection();
        }

        return self::$connection;
    }

    private static function establishConnection() {
        $maxAttempts = defined('DB_RETRY_ATTEMPTS') ? DB_RETRY_ATTEMPTS : 3;
        $retryDelay = defined('DB_RETRY_DELAY') ? DB_RETRY_DELAY : 1000000; // 1 second

        while (self::$connectionAttempts < $maxAttempts) {
            try {
                self::$connectionAttempts++;

                // الاتصال بقاعدة البيانات MySQL مع timeout
                self::$connection = new mysqli(
                    DB_HOST,
                    DB_USER,
                    DB_PASS,
                    DB_NAME,
                    DB_PORT
                );

                // تعيين timeout
                if (defined('DB_TIMEOUT')) {
                    self::$connection->options(MYSQLI_OPT_CONNECT_TIMEOUT, DB_TIMEOUT);
                }

                if (self::$connection->connect_error) {
                    $errorDetails = [
                        'error' => self::$connection->connect_error,
                        'host' => DB_HOST,
                        'database' => DB_NAME,
                        'user' => DB_USER,
                        'attempt' => self::$connectionAttempts,
                        'max_attempts' => $maxAttempts
                    ];

                    Logger::error('فشل في الاتصال بقاعدة البيانات', $errorDetails);

                    if (self::$connectionAttempts >= $maxAttempts) {
                        throw new Exception('فشل في الاتصال بقاعدة البيانات بعد ' . $maxAttempts . ' محاولات: ' . self::$connection->connect_error);
                    }

                    // انتظار قبل المحاولة التالية
                    usleep($retryDelay);
                    continue;
                }

                // تعيين charset
                if (defined('DB_CHARSET')) {
                    self::$connection->set_charset(DB_CHARSET);
                } else {
                    self::$connection->set_charset('utf8mb4');
                }

                self::$lastConnectionTime = time();

                // إنشاء الجداول الأساسية إذا لم تكن موجودة
                self::createBasicTables();

                // تسجيل النجاح
                Logger::info('تم الاتصال بقاعدة البيانات بنجاح', [
                    'host' => DB_HOST,
                    'database' => DB_NAME,
                    'attempt' => self::$connectionAttempts
                ]);

                break;

            } catch (Exception $e) {
                if (self::$connectionAttempts >= $maxAttempts) {
                    Logger::error('فشل الاتصال النهائي بقاعدة البيانات', [
                        'error' => $e->getMessage(),
                        'host' => DB_HOST,
                        'database' => DB_NAME,
                        'user' => DB_USER,
                        'attempts' => self::$connectionAttempts
                    ]);
                    throw $e;
                }

                // انتظار قبل المحاولة التالية
                usleep($retryDelay);
            }
        }
    }

    private static function isConnectionAlive() {
        if (self::$connection === null) return false;

        try {
            // اختبار الاتصال
            return self::$connection->ping();
        } catch (Exception $e) {
            return false;
        }
    }

    private static function disconnect() {
        if (self::$connection !== null) {
            self::$connection->close();
            self::$connection = null;
        }
    }

    /**
     * اختبار الاتصال بقاعدة البيانات
     */
    public static function testConnection() {
        try {
            $conn = self::connect();

            if ($conn instanceof mysqli) {
                // اختبار ping
                if ($conn->ping()) {
                    // اختبار استعلام بسيط
                    $result = $conn->query("SELECT 1");
                    if ($result) {
                        $result->free();
                        return ['success' => true, 'message' => 'الاتصال ناجح وقاعدة البيانات متاحة'];
                    } else {
                        return ['success' => false, 'error' => 'فشل في تنفيذ الاستعلام البسيط'];
                    }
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
        $startTime = microtime(true);

        try {
            if (empty($params)) {
                $result = $conn->query($sql);
                if (!$result) {
                    $error = 'خطأ في الاستعلام: ' . $conn->error;
                    Logger::error('Database query failed', [
                        'sql' => substr($sql, 0, 500),
                        'error' => $conn->error,
                        'errno' => $conn->errno
                    ]);
                    throw new Exception($error);
                }
                return $result;
            }

            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                $error = 'خطأ في تحضير الاستعلام: ' . $conn->error;
                Logger::error('Database prepare failed', [
                    'sql' => substr($sql, 0, 500),
                    'error' => $conn->error,
                    'errno' => $conn->errno
                ]);
                throw new Exception($error);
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
                $error = 'خطأ في تنفيذ الاستعلام: ' . $stmt->error;
                Logger::error('Database execute failed', [
                    'sql' => substr($sql, 0, 500),
                    'error' => $stmt->error,
                    'errno' => $stmt->errno,
                    'params' => $params
                ]);
                throw new Exception($error);
            }

            $result = $stmt->get_result();
            $stmt->close();

            // Log slow queries (over 1 second)
            $executionTime = microtime(true) - $startTime;
            if ($executionTime > 1.0) {
                Logger::warning('Slow database query detected', [
                    'execution_time' => round($executionTime, 3),
                    'sql' => substr($sql, 0, 200),
                    'params' => $params
                ]);
            }

            return $result;

        } catch (Exception $e) {
            // Log the full query for debugging
            Logger::error('Database operation failed', [
                'sql' => substr($sql, 0, 500),
                'params' => $params,
                'execution_time' => round(microtime(true) - $startTime, 3),
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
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
