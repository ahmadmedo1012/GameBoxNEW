<?php
/**
 * Security Helper Class
 * حماية شاملة من XSS, SQL Injection, CSRF, وغيرها
 */

class Security {
    
    /**
     * تنظيف المدخلات من XSS
     */
    public static function cleanInput($data) {
        if (is_array($data)) {
            return array_map([self::class, 'cleanInput'], $data);
        }
        
        // إزالة المسافات الزائدة
        $data = trim($data);
        
        // إزالة backslashes
        $data = stripslashes($data);
        
        // تحويل الأحرف الخاصة إلى HTML entities
        $data = htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        
        return $data;
    }
    
    /**
     * تنظيف HTML (للمحتوى الذي يحتاج HTML)
     */
    public static function cleanHTML($html) {
        // قائمة بالتاجات المسموحة
        $allowedTags = '<p><br><strong><em><u><a><ul><ol><li><h1><h2><h3><h4><h5><h6>';
        
        // إزالة التاجات غير المسموحة
        $html = strip_tags($html, $allowedTags);
        
        // تنظيف الـ attributes الخطرة
        $html = preg_replace('/<([^>]+?)(?:on\w+|style|class)=(["\']).*?\2/i', '<$1', $html);
        
        return $html;
    }
    
    /**
     * التحقق من صحة البريد الإلكتروني
     */
    public static function validateEmail($email) {
        $email = filter_var($email, FILTER_SANITIZE_EMAIL);
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * التحقق من صحة رقم الهاتف
     */
    public static function validatePhone($phone) {
        // إزالة جميع الأحرف غير الرقمية
        $phone = preg_replace('/[^0-9+]/', '', $phone);
        
        // التحقق من الطول (8-15 رقم)
        return strlen($phone) >= 8 && strlen($phone) <= 15;
    }
    
    /**
     * التحقق من صحة URL
     */
    public static function validateURL($url) {
        $url = filter_var($url, FILTER_SANITIZE_URL);
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
    
    /**
     * التحقق من قوة كلمة المرور
     */
    public static function validatePasswordStrength($password) {
        $errors = [];
        
        if (strlen($password) < 8) {
            $errors[] = 'كلمة المرور يجب أن تكون 8 أحرف على الأقل';
        }
        
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'كلمة المرور يجب أن تحتوي على حرف صغير واحد على الأقل';
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'كلمة المرور يجب أن تحتوي على حرف كبير واحد على الأقل';
        }
        
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'كلمة المرور يجب أن تحتوي على رقم واحد على الأقل';
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
    
    /**
     * توليد token عشوائي آمن
     */
    public static function generateToken($length = 32) {
        return bin2hex(random_bytes($length));
    }
    
    /**
     * تشفير البيانات
     */
    public static function encrypt($data, $key = null) {
        if ($key === null) {
            $key = defined('ENCRYPTION_KEY') ? ENCRYPTION_KEY : 'default_key_change_me';
        }
        
        $iv = random_bytes(16);
        $encrypted = openssl_encrypt($data, 'AES-256-CBC', $key, 0, $iv);
        
        return base64_encode($iv . $encrypted);
    }
    
    /**
     * فك تشفير البيانات
     */
    public static function decrypt($data, $key = null) {
        if ($key === null) {
            $key = defined('ENCRYPTION_KEY') ? ENCRYPTION_KEY : 'default_key_change_me';
        }
        
        $data = base64_decode($data);
        $iv = substr($data, 0, 16);
        $encrypted = substr($data, 16);
        
        return openssl_decrypt($encrypted, 'AES-256-CBC', $key, 0, $iv);
    }
    
    /**
     * Rate Limiting - التحقق من عدد المحاولات
     */
    public static function checkRateLimit($key, $maxAttempts = 5, $timeWindow = 300) {
        if (!isset($_SESSION['rate_limits'])) {
            $_SESSION['rate_limits'] = [];
        }
        
        $currentTime = time();
        
        // تنظيف المحاولات القديمة
        if (isset($_SESSION['rate_limits'][$key])) {
            $_SESSION['rate_limits'][$key] = array_filter(
                $_SESSION['rate_limits'][$key],
                function($timestamp) use ($currentTime, $timeWindow) {
                    return ($currentTime - $timestamp) < $timeWindow;
                }
            );
        } else {
            $_SESSION['rate_limits'][$key] = [];
        }
        
        // التحقق من عدد المحاولات
        $attempts = count($_SESSION['rate_limits'][$key]);
        
        if ($attempts >= $maxAttempts) {
            $oldestAttempt = min($_SESSION['rate_limits'][$key]);
            $timeRemaining = $timeWindow - ($currentTime - $oldestAttempt);
            
            return [
                'allowed' => false,
                'attempts' => $attempts,
                'max_attempts' => $maxAttempts,
                'time_remaining' => $timeRemaining
            ];
        }
        
        // إضافة المحاولة الحالية
        $_SESSION['rate_limits'][$key][] = $currentTime;
        
        return [
            'allowed' => true,
            'attempts' => $attempts + 1,
            'max_attempts' => $maxAttempts,
            'time_remaining' => 0
        ];
    }
    
    /**
     * إعادة تعيين Rate Limit
     */
    public static function resetRateLimit($key) {
        if (isset($_SESSION['rate_limits'][$key])) {
            unset($_SESSION['rate_limits'][$key]);
        }
    }
    
    /**
     * التحقق من IP المحظورة
     */
    public static function isIPBlocked($ip = null) {
        if ($ip === null) {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        }
        
        // قائمة الـ IPs المحظورة (يمكن تخزينها في قاعدة البيانات)
        $blockedIPs = [];
        
        return in_array($ip, $blockedIPs);
    }
    
    /**
     * تسجيل محاولة مشبوهة
     */
    public static function logSuspiciousActivity($type, $details = []) {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'type' => $type,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'request_uri' => $_SERVER['REQUEST_URI'] ?? 'unknown',
            'details' => $details
        ];
        
        $logFile = BASE_PATH . '/logs/security.log';
        $logDir = dirname($logFile);
        
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        file_put_contents(
            $logFile,
            json_encode($logData, JSON_UNESCAPED_UNICODE) . PHP_EOL,
            FILE_APPEND
        );
    }
    
    /**
     * التحقق من صحة رقم الطلب
     */
    public static function validateOrderId($orderId) {
        // يجب أن يكون رقم صحيح موجب
        return is_numeric($orderId) && $orderId > 0;
    }
    
    /**
     * التحقق من صحة الكمية
     */
    public static function validateQuantity($quantity, $min = 1, $max = 1000000) {
        return is_numeric($quantity) && $quantity >= $min && $quantity <= $max;
    }
    
    /**
     * تنظيف اسم الملف
     */
    public static function sanitizeFilename($filename) {
        // إزالة الأحرف الخطرة
        $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
        
        // منع directory traversal
        $filename = str_replace(['../', '..\\'], '', $filename);
        
        return $filename;
    }
    
    /**
     * التحقق من نوع الملف المسموح
     */
    public static function validateFileType($filename, $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'pdf']) {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        return in_array($extension, $allowedTypes);
    }
    
    /**
     * التحقق من حجم الملف
     */
    public static function validateFileSize($fileSize, $maxSize = 5242880) { // 5MB default
        return $fileSize > 0 && $fileSize <= $maxSize;
    }
    
    /**
     * إنشاء hash آمن لكلمة المرور
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 3
        ]);
    }
    
    /**
     * التحقق من كلمة المرور
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    /**
     * التحقق من الـ Referrer
     */
    public static function validateReferrer() {
        $referrer = $_SERVER['HTTP_REFERER'] ?? '';
        $host = $_SERVER['HTTP_HOST'] ?? '';
        
        if (empty($referrer)) {
            return false;
        }
        
        $referrerHost = parse_url($referrer, PHP_URL_HOST);
        return $referrerHost === $host;
    }
    
    /**
     * منع SQL Injection في الاستعلامات
     */
    public static function escapeSQLLike($string) {
        return str_replace(['%', '_', '\\'], ['\\%', '\\_', '\\\\'], $string);
    }
    
    /**
     * التحقق من صحة JSON
     */
    public static function validateJSON($string) {
        json_decode($string);
        return json_last_error() === JSON_ERROR_NONE;
    }
    
    /**
     * إنشاء fingerprint للجلسة
     */
    public static function getSessionFingerprint() {
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $acceptLanguage = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
        $acceptEncoding = $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '';
        
        return hash('sha256', $userAgent . $acceptLanguage . $acceptEncoding);
    }
    
    /**
     * التحقق من صحة الجلسة
     */
    public static function validateSession() {
        if (!isset($_SESSION['fingerprint'])) {
            $_SESSION['fingerprint'] = self::getSessionFingerprint();
            return true;
        }
        
        return $_SESSION['fingerprint'] === self::getSessionFingerprint();
    }
}

