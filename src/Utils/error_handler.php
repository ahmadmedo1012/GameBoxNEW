<?php
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__, 2));
}

class ErrorHandler {
    
    /**
     * Display user-friendly error without exposing technical details
     */
    public static function showUserError($message, $code = 500, $logDetails = null) {
        // Log technical details for developers
        if ($logDetails) {
            error_log("Error [$code]: $logDetails");
        }
        
        // Show friendly message to user
        $errorUrl = '/error.php?code=' . $code . '&message=' . urlencode($message);
        header("Location: $errorUrl");
        exit;
    }
    
    /**
     * Handle database errors gracefully
     */
    public static function handleDatabaseError($exception, $userMessage = null) {
        $userMessage = $userMessage ?: 'حدث خطأ في قاعدة البيانات. يرجى المحاولة لاحقاً.';
        
        // Log full exception for debugging
        error_log("Database Error: " . $exception->getMessage() . " in " . $exception->getFile() . ":" . $exception->getLine());
        
        self::showUserError($userMessage, 500, $exception->getMessage());
    }
    
    /**
     * Handle API errors gracefully
     */
    public static function handleApiError($exception, $userMessage = null) {
        $userMessage = $userMessage ?: 'حدث خطأ في الاتصال بالخدمة. يرجى المحاولة لاحقاً.';
        
        // Log API error details
        error_log("API Error: " . $exception->getMessage());
        
        self::showUserError($userMessage, 503, $exception->getMessage());
    }
    
    /**
     * Handle validation errors
     */
    public static function handleValidationError($message) {
        self::showUserError($message, 400);
    }
    
    /**
     * Handle authentication errors
     */
    public static function handleAuthError($message = null) {
        $message = $message ?: 'يجب تسجيل الدخول للوصول لهذه الصفحة';
        self::showUserError($message, 403);
    }
    
    /**
     * Handle not found errors
     */
    public static function handleNotFound($message = null) {
        $message = $message ?: 'الصفحة أو المورد المطلوب غير موجود';
        self::showUserError($message, 404);
    }
    
    /**
     * Safe error display for production
     */
    public static function displaySafeError($message, $type = 'error') {
        require_once BASE_PATH . '/templates/partials/header.php';
        echo '<div class="container">';
        echo '<div class="alert alert-' . htmlspecialchars($type) . '">';
        echo htmlspecialchars($message);
        echo '</div>';
        echo '</div>';
        require_once BASE_PATH . '/templates/partials/footer.php';
        exit;
    }
    
    /**
     * Set up global error handlers
     */
    public static function setupGlobalHandlers() {
        // Don't display errors to users in production
        if (!defined('DEV_MODE') || !DEV_MODE) {
            ini_set('display_errors', 0);
            ini_set('display_startup_errors', 0);
        }
        
        // Log errors
        ini_set('log_errors', 1);
        
        // Set custom error handler
        set_error_handler([self::class, 'handlePhpError']);
        set_exception_handler([self::class, 'handleUncaughtException']);
    }
    
    /**
     * Handle PHP errors
     */
    public static function handlePhpError($severity, $message, $file, $line) {
        // Don't handle suppressed errors (@)
        if (!(error_reporting() & $severity)) {
            return false;
        }
        
        // Log the error
        error_log("PHP Error [$severity]: $message in $file:$line");
        
        // For fatal errors, show user-friendly message
        if ($severity === E_ERROR || $severity === E_CORE_ERROR || $severity === E_COMPILE_ERROR) {
            self::showUserError('حدث خطأ في النظام. يرجى المحاولة لاحقاً.', 500, "$message in $file:$line");
        }
        
        return true;
    }
    
    /**
     * Handle uncaught exceptions
     */
    public static function handleUncaughtException($exception) {
        // Log the exception
        error_log("Uncaught Exception: " . $exception->getMessage() . " in " . $exception->getFile() . ":" . $exception->getLine());
        
        // Show user-friendly error
        self::showUserError('حدث خطأ غير متوقع. يرجى المحاولة لاحقاً.', 500, $exception->getMessage());
    }
}
