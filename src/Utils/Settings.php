<?php
/**
 * Settings Manager
 * Manages system settings from database with caching
 */

class Settings {
    private static $cache = [];
    private static $cacheLoaded = false;
    
    /**
     * Load all settings into cache
     */
    private static function loadCache() {
        if (self::$cacheLoaded) return;
        
        try {
            $settings = Database::fetchAll("SELECT setting_key, setting_value, setting_type FROM system_settings");
            
            foreach ($settings as $setting) {
                $value = $setting['setting_value'];
                
                // Convert based on type
                switch ($setting['setting_type']) {
                    case 'number':
                        $value = is_numeric($value) ? floatval($value) : 0;
                        break;
                    case 'boolean':
                        $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
                        break;
                    case 'json':
                        $value = json_decode($value, true);
                        break;
                }
                
                self::$cache[$setting['setting_key']] = $value;
            }
            
            self::$cacheLoaded = true;
        } catch (Exception $e) {
            error_log("Settings::loadCache error: " . $e->getMessage());
            self::$cacheLoaded = true; // Prevent retry loops
        }
    }
    
    /**
     * Get a setting value
     * 
     * @param string $key Setting key
     * @param mixed $default Default value if setting not found
     * @return mixed Setting value
     */
    public static function get($key, $default = null) {
        self::loadCache();
        return self::$cache[$key] ?? $default;
    }
    
    /**
     * Get all settings
     * 
     * @return array All settings
     */
    public static function all() {
        self::loadCache();
        return self::$cache;
    }
    
    /**
     * Set a setting value
     * 
     * @param string $key Setting key
     * @param mixed $value Setting value
     * @param string $type Setting type (string, number, boolean, json)
     * @return bool Success status
     */
    public static function set($key, $value, $type = 'string') {
        try {
            // Convert value based on type
            $stringValue = $value;
            if ($type === 'json') {
                $stringValue = json_encode($value);
            } elseif ($type === 'boolean') {
                $stringValue = $value ? '1' : '0';
            }
            
            Database::query(
                "INSERT INTO system_settings (setting_key, setting_value, setting_type) 
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = ?, setting_type = ?",
                [$key, $stringValue, $type, $stringValue, $type]
            );
            
            // Update cache
            self::$cache[$key] = $value;
            
            return true;
        } catch (Exception $e) {
            error_log("Settings::set error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete a setting
     * 
     * @param string $key Setting key
     * @return bool Success status
     */
    public static function delete($key) {
        try {
            Database::query("DELETE FROM system_settings WHERE setting_key = ?", [$key]);
            unset(self::$cache[$key]);
            return true;
        } catch (Exception $e) {
            error_log("Settings::delete error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Clear cache
     */
    public static function clearCache() {
        self::$cache = [];
        self::$cacheLoaded = false;
    }
    
    /**
     * Get WhatsApp number
     */
    public static function getWhatsAppNumber() {
        return self::get('whatsapp_number', '218912345678');
    }
    
    /**
     * Get Telegram username
     */
    public static function getTelegramUsername() {
        return self::get('telegram_username', 'yourusername');
    }
    
    /**
     * Get profit percentage
     */
    public static function getProfitPercentage() {
        return floatval(self::get('profit_percentage', 20));
    }
    
    /**
     * Get provider price increase
     */
    public static function getProviderPriceIncrease() {
        return floatval(self::get('provider_price_increase', 0));
    }
    
    /**
     * Calculate final price with profit and increase
     * 
     * @param float $basePrice Base price from provider
     * @return float Final price for customer
     */
    public static function calculateFinalPrice($basePrice) {
        $profitPercent = self::getProfitPercentage();
        $priceIncrease = self::getProviderPriceIncrease();
        
        // Apply percentage markup
        $priceWithProfit = $basePrice * (1 + ($profitPercent / 100));
        
        // Add fixed increase
        $finalPrice = $priceWithProfit + $priceIncrease;
        
        return round($finalPrice, 2);
    }
}



