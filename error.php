<?php
// Centralized error handler
require_once __DIR__ . '/config/config.php';

// Get error details from query params or defaults
$errorCode = isset($_GET['code']) ? intval($_GET['code']) : 500;
$errorMessage = isset($_GET['message']) ? htmlspecialchars($_GET['message']) : '';

// Default messages for common error codes
$defaultMessages = [
    404 => 'الصفحة المطلوبة غير موجودة',
    500 => 'حدث خطأ في الخادم',
    403 => 'غير مسموح لك بالوصول لهذه الصفحة',
    400 => 'طلب غير صحيح'
];

$pageTitle = 'خطأ ' . $errorCode;

// Set appropriate HTTP status
http_response_code($errorCode);

require_once BASE_PATH . '/templates/partials/header.php';
?>

<div class="container">
    <div class="error-page">
        <div class="error-content" style="background: var(--card-bg); border-radius: 20px; padding: 3rem 2rem; box-shadow: 0 8px 32px rgba(26, 60, 140, 0.15);">
            <!-- Error Icon Section -->
            <div style="background: linear-gradient(135deg, #0f2557 0%, #1a3c8c 50%, #2a4d9d 100%); padding: 3rem; border-radius: 16px; margin: -3rem -2rem 2rem -2rem; position: relative; overflow: hidden;">
                <!-- Pattern Background -->
                <div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: url(&quot;data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E&quot;); opacity: 0.5; z-index: 0;"></div>
                <div style="position: relative; z-index: 1;">
                    <div class="error-icon" style="margin-bottom: 1rem;">
                        <?php if ($errorCode == 404): ?>
                            <span style="font-size: 5rem;">🔍</span>
                        <?php elseif ($errorCode == 500): ?>
                            <span style="font-size: 5rem;">⚠️</span>
                        <?php else: ?>
                            <span style="font-size: 5rem;">❌</span>
                        <?php endif; ?>
                    </div>
                    
                    <h1 class="error-title" style="color: white; font-size: 2.5rem; font-weight: 800; margin: 0;">خطأ <?php echo $errorCode; ?></h1>
                </div>
            </div>
            
            <p class="error-message" style="font-size: 1.2rem; color: var(--text-secondary); margin-bottom: 2.5rem; line-height: 1.6; padding: 0 1rem;">
                <?php 
                if ($errorMessage) {
                    echo $errorMessage;
                } else {
                    echo $defaultMessages[$errorCode] ?? 'حدث خطأ غير متوقع';
                }
                ?>
            </p>
            
            <div class="error-actions" style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap; margin-bottom: 2rem;">
                <a href="/" class="btn" style="background: linear-gradient(135deg, #d4a745, #e4b755); color: #1a1a1a; font-weight: 700; padding: 0.875rem 2rem; border-radius: 12px; text-decoration: none; box-shadow: 0 4px 15px rgba(212, 167, 69, 0.3);">
                    🏠 العودة للرئيسية
                </a>
                <button onclick="history.back()" class="btn" style="background: rgba(26, 60, 140, 0.1); color: var(--text-primary); border: 1px solid rgba(26, 60, 140, 0.3); padding: 0.875rem 2rem; border-radius: 12px; font-weight: 600;">
                    ← الصفحة السابقة
                </button>
                <?php if ($errorCode == 404): ?>
                    <a href="/catalog.php" class="btn" style="background: rgba(212, 167, 69, 0.1); color: var(--text-primary); border: 1px solid rgba(212, 167, 69, 0.3); padding: 0.875rem 2rem; border-radius: 12px; text-decoration: none; font-weight: 600;">
                        🛍️ تصفح الخدمات
                    </a>
                <?php endif; ?>
            </div>
            
            <?php if ($errorCode == 404): ?>
                <div class="error-suggestions" style="background: rgba(26, 60, 140, 0.05); padding: 2rem; border-radius: 16px; margin-top: 2rem; border: 1px solid rgba(26, 60, 140, 0.2);">
                    <h3 style="color: #d4a745; margin-bottom: 1.5rem; font-size: 1.25rem; font-weight: 700;">🔗 ربما تبحث عن:</h3>
                    <ul style="list-style: none; padding: 0; display: grid; gap: 0.75rem;">
                        <li><a href="/catalog.php" style="color: var(--text-primary); text-decoration: none; padding: 0.75rem 1rem; display: block; background: rgba(26, 60, 140, 0.05); border-radius: 8px; transition: all 0.2s; font-weight: 600;">📚 جميع الخدمات</a></li>
                        <li><a href="/account/orders.php" style="color: var(--text-primary); text-decoration: none; padding: 0.75rem 1rem; display: block; background: rgba(26, 60, 140, 0.05); border-radius: 8px; transition: all 0.2s; font-weight: 600;">📋 طلباتي</a></li>
                        <li><a href="/account/" style="color: var(--text-primary); text-decoration: none; padding: 0.75rem 1rem; display: block; background: rgba(26, 60, 140, 0.05); border-radius: 8px; transition: all 0.2s; font-weight: 600;">👤 حسابي</a></li>
                        <li><a href="/wallet/" style="color: var(--text-primary); text-decoration: none; padding: 0.75rem 1rem; display: block; background: rgba(26, 60, 140, 0.05); border-radius: 8px; transition: all 0.2s; font-weight: 600;">💰 المحفظة</a></li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.error-page {
    min-height: 60vh;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 2rem 0;
}

.error-content {
    max-width: 500px;
    margin: 0 auto;
}

.error-icon {
    margin-bottom: 1.5rem;
}

.error-title {
    font-size: 2.5rem;
    color: var(--primary-color);
    margin-bottom: 1rem;
}

.error-message {
    font-size: 1.1rem;
    color: var(--text-secondary);
    margin-bottom: 2rem;
    line-height: 1.6;
}

.error-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
    flex-wrap: wrap;
    margin-bottom: 2rem;
}

.error-suggestions {
    background: var(--background-secondary);
    padding: 1.5rem;
    border-radius: 8px;
    margin-top: 2rem;
}

.error-suggestions h3 {
    margin-bottom: 1rem;
    color: var(--text-primary);
}

.error-suggestions ul {
    list-style: none;
    padding: 0;
}

.error-suggestions li {
    margin-bottom: 0.5rem;
}

.error-suggestions a {
    color: var(--accent-color);
    text-decoration: none;
}

.error-suggestions a:hover {
    text-decoration: underline;
}

@media (max-width: 480px) {
    .error-title {
        font-size: 2rem;
    }
    
    .error-actions {
        flex-direction: column;
        align-items: center;
    }
    
    .error-actions .btn {
        width: 100%;
        max-width: 200px;
    }
}
</style>

<?php require_once BASE_PATH . '/templates/partials/footer.php'; ?>
