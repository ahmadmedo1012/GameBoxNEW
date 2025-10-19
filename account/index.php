<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once BASE_PATH . '/src/Utils/db.php';
require_once BASE_PATH . '/src/Utils/auth.php';

Auth::startSession();
$user = Auth::requireLogin();

$pageTitle = 'حسابي';

// Check for welcome message after registration
$welcomeMessage = '';
if (isset($_SESSION['welcome_message'])) {
    $welcomeMessage = $_SESSION['welcome_message'];
    unset($_SESSION['welcome_message']);
    unset($_SESSION['account_created']);
}

// جلب إحصائيات المستخدم
try {
    // عدد الطلبات
    $ordersCount = Database::fetchOne(
        "SELECT COUNT(*) as count FROM orders WHERE user_id = ?",
        [$user['id']]
    )['count'];
    
    // الرصيد الحالي
    $wallet = Database::fetchOne(
        "SELECT balance FROM wallets WHERE user_id = ?",
        [$user['id']]
    );
    $balance = $wallet ? $wallet['balance'] : 0;
    
    // آخر الطلبات
    $recentOrders = Database::fetchAll(
        "SELECT o.*, s.name as service_name 
         FROM orders o 
         LEFT JOIN services_cache s ON o.service_id = s.id 
         WHERE o.user_id = ? 
         ORDER BY o.created_at DESC 
         LIMIT 5",
        [$user['id']]
    );
    
} catch (Exception $e) {
    $ordersCount = 0;
    $balance = 0;
    $recentOrders = [];
    $errorMessage = "خطأ في جلب البيانات: " . $e->getMessage();
}

require_once BASE_PATH . '/templates/partials/header.php';
?>

<!-- Modern User Dashboard Layout -->
<div class="user-dashboard">
    <div class="dashboard-container">

    <?php if (!empty($welcomeMessage)): ?>
        <!-- Welcome Message -->
        <div class="welcome-banner">
            <div class="welcome-content">
                <div class="welcome-icon">🎉</div>
                <div class="welcome-text">
                    <h2 class="welcome-title"><?php echo $welcomeMessage; ?></h2>
                    <p class="welcome-subtitle">يمكنك الآن البدء في استخدام خدماتنا والاستمتاع بأفضل العروض</p>
                </div>
            </div>
    </div>
    <?php endif; ?>
    
        <!-- User Header -->
        <div class="user-header">
            <div class="user-welcome">
                <div class="user-avatar">👤</div>
                <div class="user-info">
                    <h1 class="user-name">مرحباً، <?php echo htmlspecialchars($user['name']); ?>!</h1>
                    <p class="user-email"><?php echo htmlspecialchars($user['email']); ?></p>
                </div>
            </div>
            <div class="user-actions">
                <a href="/catalog.php" class="btn btn-primary btn-lg">
                    <span class="btn-icon">🛒</span>
                    تصفح الخدمات
                </a>
                <a href="/wallet/" class="btn btn-secondary btn-lg">
                    <span class="btn-icon">💳</span>
                    المحفظة
                </a>
            </div>
        </div>

        <!-- User Stats -->
        <div class="user-stats-grid">
            <!-- Total Orders -->
            <div class="stat-card stat-card-primary">
                <div class="stat-icon">📦</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($ordersCount); ?></div>
                    <div class="stat-label">إجمالي الطلبات</div>
                </div>
            </div>

            <!-- Current Balance -->
            <div class="stat-card stat-card-success">
                <div class="stat-icon">💰</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($balance, 2); ?> د.ل</div>
                    <div class="stat-label">الرصيد الحالي</div>
                </div>
            </div>

            <!-- Member Since -->
            <div class="stat-card stat-card-info">
                <div class="stat-icon">📅</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo date('M Y', strtotime($user['created_at'] ?? date('Y-m-d'))); ?></div>
                    <div class="stat-label">عضو منذ</div>
                </div>
            </div>

            <!-- Account Status -->
            <div class="stat-card stat-card-gold">
                <div class="stat-icon">⭐</div>
                <div class="stat-content">
                    <div class="stat-number">نشط</div>
                    <div class="stat-label">حالة الحساب</div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="dashboard-content">

            <!-- Recent Orders -->
            <div class="content-card">
                <div class="card-header">
                    <h2 class="card-title">آخر الطلبات</h2>
                    <a href="/account/orders.php" class="card-action">عرض الكل</a>
                </div>
                <div class="card-content">
                    <?php if (!empty($recentOrders)): ?>
                    <div class="orders-list">
                        <?php foreach ($recentOrders as $order): ?>
                        <div class="order-item">
                            <div class="order-info">
                                <div class="order-service"><?php echo htmlspecialchars($order['service_name'] ?? 'خدمة غير محددة'); ?></div>
                                <div class="order-date"><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></div>
                            </div>
                            <div class="order-details">
                                <div class="order-quantity"><?php echo number_format($order['quantity']); ?> وحدة</div>
                                <div class="order-price"><?php echo number_format($order['price_lyd'], 2); ?> د.ل</div>
                            </div>
                            <div class="order-status status-<?php echo htmlspecialchars($order['status']); ?>">
                                <?php echo htmlspecialchars($statusTranslations[$order['status']] ?? $order['status']); ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">📦</div>
                        <p class="empty-text">لا توجد طلبات حديثة</p>
                        <a href="/catalog.php" class="btn btn-primary">تصفح الخدمات</a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="content-card">
                <div class="card-header">
                    <h2 class="card-title">إجراءات سريعة</h2>
                </div>
                <div class="card-content">
                    <div class="quick-actions-grid">
                        <a href="/catalog.php" class="quick-action-card">
                            <div class="quick-action-icon">🛒</div>
                            <div class="quick-action-title">تصفح الخدمات</div>
                            <div class="quick-action-desc">اكتشف خدماتنا المتاحة</div>
                        </a>

                        <a href="/account/orders.php" class="quick-action-card">
                            <div class="quick-action-icon">📋</div>
                            <div class="quick-action-title">طلباتي</div>
                            <div class="quick-action-desc">عرض وإدارة طلباتك</div>
                        </a>

                        <a href="/wallet/" class="quick-action-card">
                            <div class="quick-action-icon">💳</div>
                            <div class="quick-action-title">المحفظة</div>
                            <div class="quick-action-desc">إدارة رصيدك ومعاملاتك</div>
                        </a>

                        <a href="/account/profile.php" class="quick-action-card">
                            <div class="quick-action-icon">👤</div>
                            <div class="quick-action-title">الملف الشخصي</div>
                            <div class="quick-action-desc">تحديث بياناتك الشخصية</div>
                        </a>
                    </div>
                </div>
            </div>

        </div>

        </div>
    </div>
