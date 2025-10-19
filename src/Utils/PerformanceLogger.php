<?php
/**
 * Performance and Error Logger
 * Comprehensive logging system for catalog and site-wide monitoring
 * 
 * @version 1.0
 * @author GameBox Development Team
 */

class PerformanceLogger {
    private static $logDir = null;
    private static $enabled = true;
    
    /**
     * Initialize logger
     */
    public static function init() {
        self::$logDir = BASE_PATH . '/logs';
        
        // Create logs directory if it doesn't exist
        if (!is_dir(self::$logDir)) {
            mkdir(self::$logDir, 0755, true);
        }
        
        // Check if logging is enabled
        self::$enabled = defined('DEV_MODE') && DEV_MODE;
    }
    
    /**
     * Log performance metrics
     * 
     * @param string $context Context/page name
     * @param array $metrics Performance metrics
     */
    public static function logPerformance($context, array $metrics) {
        if (!self::$enabled) return;
        
        self::init();
        
        $logFile = self::$logDir . '/performance.log';
        $timestamp = date('Y-m-d H:i:s');
        
        $logEntry = sprintf(
            "[%s] [%s] %s\n",
            $timestamp,
            $context,
            json_encode($metrics, JSON_UNESCAPED_UNICODE)
        );
        
        error_log($logEntry, 3, $logFile);
        
        // Rotate log if too large (> 10MB)
        self::rotateLog($logFile, 10 * 1024 * 1024);
    }
    
    /**
     * Log catalog-specific events
     * 
     * @param string $event Event type
     * @param array $data Event data
     */
    public static function logCatalogEvent($event, array $data) {
        self::init();
        
        $logFile = self::$logDir . '/catalog.log';
        $timestamp = date('Y-m-d H:i:s');
        
        $logEntry = sprintf(
            "[%s] [%s] %s\n",
            $timestamp,
            $event,
            json_encode($data, JSON_UNESCAPED_UNICODE)
        );
        
        error_log($logEntry, 3, $logFile);
        self::rotateLog($logFile, 5 * 1024 * 1024);
    }
    
    /**
     * Log errors with full context
     * 
     * @param Exception $e Exception object
     * @param array $context Additional context
     */
    public static function logError(Exception $e, array $context = []) {
        self::init();
        
        $logFile = self::$logDir . '/errors.log';
        $timestamp = date('Y-m-d H:i:s');
        
        $errorData = [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'context' => $context,
            'server' => [
                'REQUEST_URI' => $_SERVER['REQUEST_URI'] ?? '',
                'REQUEST_METHOD' => $_SERVER['REQUEST_METHOD'] ?? '',
                'HTTP_USER_AGENT' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'REMOTE_ADDR' => $_SERVER['REMOTE_ADDR'] ?? ''
            ]
        ];
        
        $logEntry = sprintf(
            "[%s] [ERROR] %s\n",
            $timestamp,
            json_encode($errorData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        );
        
        error_log($logEntry, 3, $logFile);
        self::rotateLog($logFile, 10 * 1024 * 1024);
        
        // Also log to system error log
        error_log("Critical error in {$e->getFile()}:{$e->getLine()} - {$e->getMessage()}");
    }
    
    /**
     * Log slow queries
     * 
     * @param string $query SQL query
     * @param float $executionTime Execution time in seconds
     * @param array $params Query parameters
     */
    public static function logSlowQuery($query, $executionTime, array $params = []) {
        // Only log queries slower than 1 second
        if ($executionTime < 1.0) return;
        
        self::init();
        
        $logFile = self::$logDir . '/slow-queries.log';
        $timestamp = date('Y-m-d H:i:s');
        
        $logEntry = sprintf(
            "[%s] [%.3fs] Query: %s | Params: %s\n",
            $timestamp,
            $executionTime,
            $query,
            json_encode($params, JSON_UNESCAPED_UNICODE)
        );
        
        error_log($logEntry, 3, $logFile);
        self::rotateLog($logFile, 5 * 1024 * 1024);
    }
    
    /**
     * Rotate log file if it exceeds size limit
     * 
     * @param string $logFile Log file path
     * @param int $maxSize Maximum size in bytes
     */
    private static function rotateLog($logFile, $maxSize) {
        if (!file_exists($logFile)) return;
        
        if (filesize($logFile) > $maxSize) {
            $rotatedFile = $logFile . '.' . date('Y-m-d-His') . '.old';
            rename($logFile, $rotatedFile);
            
            // Keep only last 5 rotated files
            $pattern = dirname($logFile) . '/' . basename($logFile) . '.*.old';
            $oldFiles = glob($pattern);
            
            if (count($oldFiles) > 5) {
                usort($oldFiles, function($a, $b) {
                    return filemtime($a) - filemtime($b);
                });
                
                // Delete oldest files
                for ($i = 0; $i < count($oldFiles) - 5; $i++) {
                    unlink($oldFiles[$i]);
                }
            }
        }
    }
    
    /**
     * Get performance summary
     * 
     * @param int $hours Number of hours to analyze
     * @return array Performance summary
     */
    public static function getPerformanceSummary($hours = 24) {
        self::init();
        
        $logFile = self::$logDir . '/performance.log';
        
        if (!file_exists($logFile)) {
            return ['error' => 'No performance data available'];
        }
        
        $cutoffTime = time() - ($hours * 3600);
        $metrics = [];
        
        $handle = fopen($logFile, 'r');
        if ($handle) {
            while (($line = fgets($handle)) !== false) {
                // Parse log entry
                if (preg_match('/\[([\d\-: ]+)\]/', $line, $matches)) {
                    $timestamp = strtotime($matches[1]);
                    
                    if ($timestamp >= $cutoffTime) {
                        // Extract JSON data
                        if (preg_match('/\{.*\}/', $line, $jsonMatch)) {
                            $data = json_decode($jsonMatch[0], true);
                            if ($data) {
                                $metrics[] = $data;
                            }
                        }
                    }
                }
            }
            fclose($handle);
        }
        
        // Calculate summary
        if (empty($metrics)) {
            return ['error' => 'No recent performance data'];
        }
        
        $totalTime = array_sum(array_column($metrics, 'total_time'));
        $avgTime = $totalTime / count($metrics);
        
        return [
            'total_requests' => count($metrics),
            'avg_load_time' => round($avgTime, 2),
            'min_load_time' => round(min(array_column($metrics, 'total_time')), 2),
            'max_load_time' => round(max(array_column($metrics, 'total_time')), 2),
            'total_cache_hits' => array_sum(array_column($metrics, 'cache_hits')),
            'total_cache_misses' => array_sum(array_column($metrics, 'cache_misses'))
        ];
    }
}



