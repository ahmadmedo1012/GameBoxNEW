<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once BASE_PATH . '/src/Utils/db.php';
require_once BASE_PATH . '/src/Utils/auth.php';

Auth::startSession();
$user = Auth::requireLogin();

$pageTitle = 'المحفظة';
$pageDescription = 'إدارة محفظتك الإلكترونية - عرض الرصيد، تاريخ المعاملات، وشحن المحفظة بسهولة';
$ogType = 'website';

// جلب بيانات المحفظة والمعاملات
try {
    // الرصيد الحالي
    $wallet = Database::fetchOne(
        "SELECT balance FROM wallets WHERE user_id = ?",
        [$user['id']]
    );
    $balance = $wallet ? $wallet['balance'] : 0;
    
    // آخر المعاملات
    $transactions = Database::fetchAll(
        "SELECT * FROM wallet_transactions 
         WHERE user_id = ? 
         ORDER BY created_at DESC 
         LIMIT 10",
        [$user['id']]
    );
    
    // إحصائيات سريعة
    $stats = Database::fetchAll(
        "SELECT type, status, COUNT(*) as count, SUM(amount) as total 
         FROM wallet_transactions 
         WHERE user_id = ? 
         GROUP BY type, status",
        [$user['id']]
    );
    
    $statsData = [];
    foreach ($stats as $stat) {
        $key = $stat['type'] . '_' . $stat['status'];
        $statsData[$key] = $stat;
    }
    
} catch (Exception $e) {
    $balance = 0;
    $transactions = [];
    $statsData = [];
    $errorMessage = "خطأ في جلب بيانات المحفظة: " . $e->getMessage();
}

require_once BASE_PATH . '/templates/partials/header.php';
?>

<!-- Modern Wallet Dashboard Layout -->
<div class="user-dashboard">
    <div class="dashboard-container">

        <!-- Wallet Header -->
        <div class="user-header">
            <div class="user-welcome">
                <div class="user-avatar">💳</div>
                <div class="user-info">
                    <h1 class="user-name">المحفظة الإلكترونية</h1>
                    <p class="user-email">إدارة رصيدك والمعاملات المالية بكل سهولة</p>
                </div>
            </div>
            <div class="user-actions">
                <a href="/wallet/topup.php" class="btn btn-primary btn-lg">
                    <span class="btn-icon">💰</span>
                    شحن المحفظة
                </a>
                <a href="/account/" class="btn btn-secondary btn-lg">
                    <span class="btn-icon">👤</span>
                    حسابي
                </a>
            </div>
        </div>

        <!-- Wallet Stats -->
        <div class="user-stats-grid">
            <!-- Current Balance -->
            <div class="stat-card stat-card-success">
                <div class="stat-icon">💰</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($balance, 2); ?> د.ل</div>
                    <div class="stat-label">الرصيد الحالي</div>
                </div>
            </div>

            <!-- Total Transactions -->
            <div class="stat-card stat-card-info">
                <div class="stat-icon">📊</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo count($transactions); ?></div>
                    <div class="stat-label">إجمالي المعاملات</div>
                </div>
            </div>

            <!-- Pending Topups -->
            <div class="stat-card stat-card-warning">
                <div class="stat-icon">⏳</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo isset($statsData['topup_pending']) ? $statsData['topup_pending']['count'] : 0; ?></div>
                    <div class="stat-label">إيداعات معلقة</div>
                </div>
            </div>

            <!-- Total Spent -->
            <div class="stat-card stat-card-gold">
                <div class="stat-icon">💸</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo isset($statsData['topup_completed']) ? number_format($statsData['topup_completed']['total'], 2) : '0.00'; ?> د.ل</div>
                    <div class="stat-label">إجمالي الشحنات</div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="dashboard-content">

            <!-- Recent Transactions -->
            <div class="content-card">
                <div class="card-header">
                    <h2 class="card-title">آخر المعاملات</h2>
                    <a href="/wallet/topup.php" class="card-action">شحن المحفظة</a>
                </div>
                <div class="card-content">
                    <?php if (!empty($transactions)): ?>
                    <div class="orders-list">
                        <?php foreach ($transactions as $transaction): ?>
                        <div class="order-item">
                            <div class="order-info">
                                <div class="order-service"><?php echo htmlspecialchars($transaction['type'] === 'topup' ? 'شحن المحفظة' : 'سحب من المحفظة'); ?></div>
                                <div class="order-date"><?php echo date('d/m/Y H:i', strtotime($transaction['created_at'])); ?></div>
                            </div>
                            <div class="order-details">
                                <div class="order-quantity"><?php echo number_format($transaction['amount'], 2); ?> د.ل</div>
                            </div>
                            <div class="order-status status-<?php echo htmlspecialchars($transaction['status']); ?>">
                                <?php
                                if ($transaction['status'] === 'completed') echo 'مكتمل';
                                elseif ($transaction['status'] === 'pending') echo 'معلق';
                                elseif ($transaction['status'] === 'cancelled') echo 'ملغي';
                                else echo htmlspecialchars($transaction['status']);
                                ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">💳</div>
                        <p class="empty-text">لا توجد معاملات بعد</p>
                        <a href="/wallet/topup.php" class="btn btn-primary">شحن المحفظة</a>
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
                        <a href="/wallet/topup.php" class="quick-action-card">
                            <div class="quick-action-icon">💰</div>
                            <div class="quick-action-title">شحن المحفظة</div>
                            <div class="quick-action-desc">أضف رصيد إلى محفظتك بسهولة</div>
                        </a>

                        <a href="/account/orders.php" class="quick-action-card">
                            <div class="quick-action-icon">📋</div>
                            <div class="quick-action-title">طلباتي</div>
                            <div class="quick-action-desc">عرض وإدارة طلباتك</div>
                        </a>

                        <a href="/catalog.php" class="quick-action-card">
                            <div class="quick-action-icon">🛒</div>
                            <div class="quick-action-title">تصفح الخدمات</div>
                            <div class="quick-action-desc">اكتشف خدماتنا المتاحة</div>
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
