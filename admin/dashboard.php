<?php
/**
 * لوحة التحكم الرئيسية
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Utils/auth.php';
require_once __DIR__ . '/../src/Utils/db.php';

Auth::startSession();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: /admin/login.php');
    exit;
}

$pageTitle = 'لوحة التحكم الرئيسية';
$adminUser = $_SESSION['admin_user'] ?? 'admin';

// جلب الإحصائيات
try {
    // طلبات اليوم
    $ordersToday = (int)Database::fetchColumn(
        "SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()",
        []
    ) ?? 0;
    
    // إيرادات اليوم
    $revenueToday = (float)Database::fetchColumn(
        "SELECT COALESCE(SUM(price_lyd), 0) FROM orders 
         WHERE DATE(created_at) = CURDATE() 
         AND status IN ('processing', 'completed', 'partial')",
        []
    ) ?? 0;
    
    // إجمالي المستخدمين
    $totalUsers = (int)Database::fetchColumn(
        "SELECT COUNT(*) FROM users",
        []
    ) ?? 0;
    
    // طلبات معلقة
    $pendingOrders = (int)Database::fetchColumn(
        "SELECT COUNT(*) FROM orders WHERE status = 'pending'",
        []
    ) ?? 0;
    
    // طلبات الإيداع المعلقة
    $pendingTopups = (int)Database::fetchColumn(
        "SELECT COUNT(*) FROM wallet_transactions 
         WHERE type = 'topup' AND status = 'pending'",
        []
    ) ?? 0;
    
    // إجمالي الأرصدة
    $totalBalance = (float)Database::fetchColumn(
        "SELECT COALESCE(SUM(balance), 0) FROM wallets",
        []
    ) ?? 0;
    
    // إحصائيات آخر 7 أيام للرسم البياني
    $last7Days = Database::fetchAll(
        "SELECT 
            DATE(created_at) as date,
            COUNT(*) as orders_count,
            SUM(CASE WHEN status IN ('completed', 'partial') THEN price_lyd ELSE 0 END) as revenue
         FROM orders 
         WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
         GROUP BY DATE(created_at)
         ORDER BY date ASC",
        []
    ) ?? [];
    
    // إحصائيات حسب الحالة (للرسم الدائري)
    $ordersByStatus = Database::fetchAll(
        "SELECT status, COUNT(*) as count
         FROM orders
         WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
         GROUP BY status",
        []
    ) ?? [];
    
    // أكثر الخدمات طلباً
    $topServices = Database::fetchAll(
        "SELECT s.name, COUNT(o.id) as order_count
         FROM orders o
         JOIN services_cache s ON o.service_id = s.id
         WHERE o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
         GROUP BY o.service_id
         ORDER BY order_count DESC
         LIMIT 5",
        []
    ) ?? [];
    
    // آخر 10 طلبات
    $recentOrders = Database::fetchAll(
        "SELECT o.id, o.service_id, o.quantity, o.status, o.price_lyd, o.created_at,
                u.name as user_name, u.phone as user_phone
         FROM orders o
         LEFT JOIN users u ON o.user_id = u.id
         ORDER BY o.created_at DESC
         LIMIT 10",
        []
    ) ?? [];
    
    // تسجيلات المستخدمين الجدد (آخر 7 أيام)
    $userRegistrations = Database::fetchAll(
        "SELECT DATE(created_at) as date, COUNT(*) as count
         FROM users
         WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
         GROUP BY DATE(created_at)
         ORDER BY date ASC",
        []
    ) ?? [];
    
    // الطلبات الناجحة vs الفاشلة (آخر 7 أيام)
    $successRateDaily = Database::fetchAll(
        "SELECT 
            DATE(created_at) as date,
            SUM(CASE WHEN status IN ('completed', 'partial') THEN 1 ELSE 0 END) as successful,
            SUM(CASE WHEN status IN ('cancelled', 'refunded', 'failed') THEN 1 ELSE 0 END) as failed
         FROM orders
         WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
         GROUP BY DATE(created_at)
         ORDER BY date ASC",
        []
    ) ?? [];
    
} catch (Exception $e) {
    $ordersToday = 0;
    $revenueToday = 0;
    $totalUsers = 0;
    $pendingOrders = 0;
    $pendingTopups = 0;
    $totalBalance = 0;
    $last7Days = [];
    $ordersByStatus = [];
    $topServices = [];
    $recentOrders = [];
    $userRegistrations = [];
    $successRateDaily = [];
}

// تحويل البيانات لـ Chart.js
$chartDates = [];
$chartOrders = [];
$chartRevenue = [];
$chartUsers = [];
$chartSuccessful = [];
$chartFailed = [];

// ضمان 7 أيام كاملة
$datesLast7Days = [];
for ($i = 6; $i >= 0; $i--) {
    $datesLast7Days[] = date('Y-m-d', strtotime("-$i days"));
}

foreach ($datesLast7Days as $date) {
    $chartDates[] = date('d/m', strtotime($date));
    
    // Orders
    $dayOrders = array_filter($last7Days, fn($d) => $d['date'] === $date);
    $dayOrders = reset($dayOrders);
    $chartOrders[] = $dayOrders ? (int)$dayOrders['orders_count'] : 0;
    $chartRevenue[] = $dayOrders ? round((float)$dayOrders['revenue'], 2) : 0;
    
    // Users
    $dayUsers = array_filter($userRegistrations, fn($d) => $d['date'] === $date);
    $dayUsers = reset($dayUsers);
    $chartUsers[] = $dayUsers ? (int)$dayUsers['count'] : 0;
    
    // Success Rate
    $daySuccess = array_filter($successRateDaily, fn($d) => $d['date'] === $date);
    $daySuccess = reset($daySuccess);
    $chartSuccessful[] = $daySuccess ? (int)$daySuccess['successful'] : 0;
    $chartFailed[] = $daySuccess ? (int)$daySuccess['failed'] : 0;
}

// بيانات الرسم الدائري
$statusLabels = [];
$statusData = [];
$statusColors = [];

$statusTranslations = [
    'pending' => 'معلق',
    'processing' => 'قيد المعالجة',
    'completed' => 'مكتمل',
    'partial' => 'جزئي',
    'cancelled' => 'ملغي'
];

$statusColorMap = [
    'pending' => '#f59e0b',
    'processing' => '#3b82f6',
    'completed' => '#10b981',
    'partial' => '#8b5cf6',
    'cancelled' => '#ef4444'
];

foreach ($ordersByStatus as $status) {
    $statusLabels[] = $statusTranslations[$status['status']] ?? $status['status'];
    $statusData[] = $status['count'];
    $statusColors[] = $statusColorMap[$status['status']] ?? '#64748b';
}

require_once __DIR__ . '/_layout_header.php';
?>

<!-- Modern Admin Dashboard Layout -->
<div class="admin-dashboard">
    <div class="dashboard-container">

        <!-- Welcome Header -->
        <div class="dashboard-header">
            <div class="dashboard-welcome">
                <div class="welcome-icon">👋</div>
                <div class="welcome-content">
                    <h1 class="welcome-title">مرحباً، <?php echo htmlspecialchars($adminUser); ?>!</h1>
                    <p class="welcome-subtitle">نظرة عامة على نظام GameBox</p>
                </div>
            </div>
            <div class="dashboard-actions">
                <a href="/admin/orders.php" class="btn btn-primary btn-lg">
                    <span class="btn-icon">📋</span>
                    إدارة الطلبات
                </a>
                <a href="/admin/services.php" class="btn btn-secondary btn-lg">
                    <span class="btn-icon">⚙️</span>
                    إدارة الخدمات
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <!-- Today's Orders -->
            <div class="stat-card stat-card-primary">
                <div class="stat-icon">📦</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($ordersToday); ?></div>
                    <div class="stat-label">طلبات اليوم</div>
                </div>
            </div>

            <!-- Today's Revenue -->
            <div class="stat-card stat-card-success">
                <div class="stat-icon">💰</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($revenueToday, 2); ?> د.ل</div>
                    <div class="stat-label">إيرادات اليوم</div>
                </div>
            </div>

            <!-- Total Users -->
            <div class="stat-card stat-card-info">
                <div class="stat-icon">👥</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($totalUsers); ?></div>
                    <div class="stat-label">إجمالي المستخدمين</div>
                </div>
            </div>

            <!-- Pending Orders -->
            <div class="stat-card stat-card-warning">
                <div class="stat-icon">⏳</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($pendingOrders); ?></div>
                    <div class="stat-label">طلبات معلقة</div>
                </div>
            </div>

            <!-- Pending Topups -->
            <div class="stat-card stat-card-secondary">
                <div class="stat-icon">💳</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($pendingTopups); ?></div>
                    <div class="stat-label">إيداعات معلقة</div>
                </div>
            </div>

            <!-- Total Balance -->
            <div class="stat-card stat-card-gold">
                <div class="stat-icon">🏦</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($totalBalance, 2); ?> د.ل</div>
                    <div class="stat-label">إجمالي الأرصدة</div>
                </div>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="dashboard-content">

            <!-- Recent Orders -->
            <div class="content-card">
                <div class="card-header">
                    <h2 class="card-title">آخر الطلبات</h2>
                    <a href="/admin/orders.php" class="card-action">عرض الكل</a>
                </div>
                <div class="card-content">
                    <?php if (!empty($recentOrders)): ?>
                    <div class="orders-table">
                        <?php foreach ($recentOrders as $order): ?>
                        <div class="order-row">
                            <div class="order-info">
                                <div class="order-id">#<?php echo htmlspecialchars($order['id']); ?></div>
                                <div class="order-user"><?php echo htmlspecialchars($order['user_name']); ?></div>
                            </div>
                            <div class="order-details">
                                <div class="order-service"><?php echo htmlspecialchars($order['service_name'] ?? 'خدمة غير محددة'); ?></div>
                                <div class="order-quantity"><?php echo number_format($order['quantity']); ?> وحدة</div>
                            </div>
                            <div class="order-meta">
                                <div class="order-price"><?php echo number_format($order['price_lyd'], 2); ?> د.ل</div>
                                <div class="order-status status-<?php echo htmlspecialchars($order['status']); ?>">
                                    <?php echo htmlspecialchars($statusTranslations[$order['status']] ?? $order['status']); ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">📦</div>
                        <p class="empty-text">لا توجد طلبات حديثة</p>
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
                        <a href="/admin/services.php" class="quick-action-card">
                            <div class="quick-action-icon">⚙️</div>
                            <div class="quick-action-title">إدارة الخدمات</div>
                            <div class="quick-action-desc">إضافة وتعديل الخدمات المتاحة</div>
                        </a>

                        <a href="/admin/orders.php" class="quick-action-card">
                            <div class="quick-action-icon">📋</div>
                            <div class="quick-action-title">إدارة الطلبات</div>
                            <div class="quick-action-desc">مراجعة ومعالجة الطلبات</div>
                        </a>

                        <a href="/admin/users.php" class="quick-action-card">
                            <div class="quick-action-icon">👥</div>
                            <div class="quick-action-title">إدارة المستخدمين</div>
                            <div class="quick-action-desc">عرض وإدارة حسابات المستخدمين</div>
                        </a>

                        <a href="/admin/reports.php" class="quick-action-card">
                            <div class="quick-action-icon">📊</div>
                            <div class="quick-action-title">التقارير والإحصائيات</div>
                            <div class="quick-action-desc">عرض التقارير المفصلة</div>
                        </a>

                        <a href="/admin/settings.php" class="quick-action-card">
                            <div class="quick-action-icon">⚙️</div>
                            <div class="quick-action-title">إعدادات النظام</div>
                            <div class="quick-action-desc">تكوين إعدادات النظام</div>
                        </a>

                        <a href="/admin/backup.php" class="quick-action-card">
                            <div class="quick-action-icon">💾</div>
                            <div class="quick-action-title">النسخ الاحتياطي</div>
                            <div class="quick-action-desc">إدارة النسخ الاحتياطية</div>
                        </a>
                    </div>
                </div>
            </div>

        </div>

    </div>
</div>

<?php require_once __DIR__ . '/_layout_footer.php'; ?>
