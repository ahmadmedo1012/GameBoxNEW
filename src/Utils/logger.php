<?php
if (!defined('BASE_PATH')) {
    require_once dirname(dirname(__DIR__)) . '/config/config.php';
}

class Logger
{
    private static $logDir = __DIR__ . '/../../logs';

    // أنواع ملفات السجلات المختلفة
    private static $logTypes = [
        'app' => 'app.log',
        'api' => 'api.log',
        'system' => 'system.log',
        'wallet' => 'wallet-audit.log',
        'order' => 'order-audit.log',
        'admin' => 'admin-activity.log',
        'rewards' => 'monthly_rewards_cron.log'
    ];

    public static function init()
    {
        // إنشاء مجلد logs إذا لم يكن موجوداً
        if (!is_dir(self::$logDir)) {
            mkdir(self::$logDir, 0755, true);
        }

        // إنشاء ملف .htaccess لحماية المجلد
        $htaccessFile = self::$logDir . '/.htaccess';
        if (!file_exists($htaccessFile)) {
            $htaccessContent = "# Protect logs directory from web access
Order Deny,Allow
Deny from all

# Prevent execution of PHP files
<Files \"*.php\">
    Deny from all
</Files>

# Prevent access to log files
<Files \"*.log\">
    Deny from all
</Files>";
            file_put_contents($htaccessFile, $htaccessContent);
        }

        // إنشاء ملف index.php لمنع عرض محتويات المجلد
        $indexFile = self::$logDir . '/index.php';
        if (!file_exists($indexFile)) {
            $indexContent = "<?php
// Prevent directory listing
http_response_code(403);
exit('Access Denied');
?>";
            file_put_contents($indexFile, $indexContent);
        }
    }

    public static function log($message, $level = 'INFO', $context = [], $type = 'app')
    {
        self::init();

        $logFile = self::$logDir . '/' . (self::$logTypes[$type] ?? 'app.log');
        $timestamp = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';
        $logEntry = "[{$timestamp}] [{$level}] {$message}{$contextStr}" . PHP_EOL;

        file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }

    // دوال السجلات العامة
    public static function info($message, $context = [], $type = 'app')
    {
        self::log($message, 'INFO', $context, $type);
    }

    public static function warning($message, $context = [], $type = 'app')
    {
        self::log($message, 'WARNING', $context, $type);
    }

    public static function error($message, $context = [], $type = 'app')
    {
        self::log($message, 'ERROR', $context, $type);
    }

    public static function debug($message, $context = [], $type = 'app')
    {
        if (defined('DEV_MODE') && constant('DEV_MODE')) {
            self::log($message, 'DEBUG', $context, $type);
        }
    }

    // دوال السجلات المتخصصة
    public static function api($message, $context = [])
    {
        self::log($message, 'API', $context, 'api');
    }

    public static function system($message, $context = [])
    {
        self::log($message, 'SYSTEM', $context, 'system');
    }

    public static function wallet($action, $details = '', $context = [])
    {
        $message = $action . ': ' . $details;
        self::log($message, 'WALLET', $context, 'wallet');
    }

    public static function order($action, $details = '', $context = [])
    {
        $message = $action . ': ' . $details;
        self::log($message, 'ORDER', $context, 'order');
    }

    public static function admin($action, $details = '', $context = [])
    {
        $message = $action . ': ' . $details;
        self::log($message, 'ADMIN', $context, 'admin');
    }

    public static function rewards($message, $context = [])
    {
        self::log($message, 'REWARDS', $context, 'rewards');
    }

    // دالة لتنظيف السجلات القديمة
    public static function cleanup($daysToKeep = 30)
    {
        self::init();

        $cutoffTime = time() - ($daysToKeep * 24 * 60 * 60);

        foreach (self::$logTypes as $type => $filename) {
            $logFile = self::$logDir . '/' . $filename;

            if (file_exists($logFile) && filemtime($logFile) < $cutoffTime) {
                // إنشاء نسخة احتياطية قبل الحذف
                $backupFile = self::$logDir . '/' . $type . '_backup_' . date('Y-m-d') . '.log';
                copy($logFile, $backupFile);

                // مسح الملف الحالي
                file_put_contents($logFile, '');

                self::system("Log cleanup: Archived and cleared {$filename}");
            }
        }
    }

    // دالة للحصول على إحصائيات السجلات
    public static function getStats()
    {
        self::init();

        $stats = [];

        foreach (self::$logTypes as $type => $filename) {
            $logFile = self::$logDir . '/' . $filename;

            if (file_exists($logFile)) {
                $stats[$type] = [
                    'file' => $filename,
                    'size' => filesize($logFile),
                    'modified' => filemtime($logFile),
                    'lines' => self::countLines($logFile)
                ];
            }
        }

        return $stats;
    }

    private static function countLines($file)
    {
        $count = 0;
        $handle = fopen($file, 'r');

        if ($handle) {
            while (($line = fgets($handle)) !== false) {
                $count++;
            }
            fclose($handle);
        }

        return $count;
    }
}
