<?php
/**
 * Cache Helper Class
 * نظام تخزين مؤقت بسيط وفعال
 */

class Cache {
    private static $cacheDir = null;
    private static $defaultTTL = 3600; // 1 hour
    
    /**
     * تهيئة مجلد الـ Cache
     */
    private static function init() {
        if (self::$cacheDir === null) {
            self::$cacheDir = BASE_PATH . '/cache';
            
            if (!is_dir(self::$cacheDir)) {
                mkdir(self::$cacheDir, 0755, true);
            }
        }
    }
    
    /**
     * الحصول على مسار ملف الـ Cache
     */
    private static function getFilePath($key) {
        self::init();
        $hash = md5($key);
        return self::$cacheDir . '/' . $hash . '.cache';
    }
    
    /**
     * حفظ البيانات في الـ Cache
     */
    public static function set($key, $value, $ttl = null) {
        if ($ttl === null) {
            $ttl = self::$defaultTTL;
        }
        
        $filePath = self::getFilePath($key);
        $data = [
            'expires' => time() + $ttl,
            'value' => $value
        ];
        
        return file_put_contents($filePath, serialize($data)) !== false;
    }
    
    /**
     * الحصول على البيانات من الـ Cache
     */
    public static function get($key, $default = null) {
        $filePath = self::getFilePath($key);
        
        if (!file_exists($filePath)) {
            return $default;
        }
        
        $data = unserialize(file_get_contents($filePath));
        
        // التحقق من انتهاء الصلاحية
        if ($data['expires'] < time()) {
            self::delete($key);
            return $default;
        }
        
        return $data['value'];
    }
    
    /**
     * التحقق من وجود البيانات في الـ Cache
     */
    public static function has($key) {
        $filePath = self::getFilePath($key);
        
        if (!file_exists($filePath)) {
            return false;
        }
        
        $data = unserialize(file_get_contents($filePath));
        
        if ($data['expires'] < time()) {
            self::delete($key);
            return false;
        }
        
        return true;
    }
    
    /**
     * حذف البيانات من الـ Cache
     */
    public static function delete($key) {
        $filePath = self::getFilePath($key);
        
        if (file_exists($filePath)) {
            return unlink($filePath);
        }
        
        return false;
    }
    
    /**
     * مسح جميع الـ Cache
     */
    public static function clear() {
        self::init();
        
        $files = glob(self::$cacheDir . '/*.cache');
        $count = 0;
        
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
                $count++;
            }
        }
        
        return $count;
    }
    
    /**
     * مسح الـ Cache المنتهية الصلاحية
     */
    public static function clearExpired() {
        self::init();
        
        $files = glob(self::$cacheDir . '/*.cache');
        $count = 0;
        
        foreach ($files as $file) {
            if (is_file($file)) {
                $data = unserialize(file_get_contents($file));
                
                if ($data['expires'] < time()) {
                    unlink($file);
                    $count++;
                }
            }
        }
        
        return $count;
    }
    
    /**
     * الحصول على البيانات أو تنفيذ callback
     */
    public static function remember($key, $callback, $ttl = null) {
        if (self::has($key)) {
            return self::get($key);
        }
        
        $value = $callback();
        self::set($key, $value, $ttl);
        
        return $value;
    }
    
    /**
     * حفظ نتيجة استعلام قاعدة البيانات
     */
    public static function query($sql, $params = [], $ttl = 300) {
        $key = 'query_' . md5($sql . serialize($params));
        
        return self::remember($key, function() use ($sql, $params) {
            return Database::fetchAll($sql, $params);
        }, $ttl);
    }
    
    /**
     * الحصول على حجم الـ Cache
     */
    public static function getSize() {
        self::init();
        
        $files = glob(self::$cacheDir . '/*.cache');
        $size = 0;
        
        foreach ($files as $file) {
            if (is_file($file)) {
                $size += filesize($file);
            }
        }
        
        return $size;
    }
    
    /**
     * الحصول على عدد ملفات الـ Cache
     */
    public static function getCount() {
        self::init();
        
        $files = glob(self::$cacheDir . '/*.cache');
        return count($files);
    }
    
    /**
     * حذف عدة مفاتيح بناءً على نمط
     */
    public static function deletePattern($pattern) {
        self::init();

        $files = glob(self::$cacheDir . '/*.cache');
        $count = 0;

        foreach ($files as $file) {
            if (is_file($file)) {
                $key = basename($file, '.cache');

                // Check if key matches pattern (simple wildcard support)
                if (self::patternMatch($key, $pattern)) {
                    if (unlink($file)) {
                        $count++;
                    }
                }
            }
        }

        return $count;
    }

    /**
     * مطابقة نمط بسيط (يدعم * كـ wildcard)
     */
    private static function patternMatch($string, $pattern) {
        $pattern = preg_quote($pattern, '/');
        $pattern = str_replace('\*', '.*', $pattern);
        return preg_match('/^' . $pattern . '$/', $string);
    }

    /**
     * تنسيق حجم الملف
     */
    public static function formatSize($bytes) {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;

        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 2) . ' ' . $units[$i];
    }
}

