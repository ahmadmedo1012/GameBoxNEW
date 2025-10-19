<?php
/**
 * التقارير - إصلاح استيراد البيانات
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Utils/auth.php';
require_once __DIR__ . '/../src/Utils/db.php';

Auth::startSession();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: /admin/login.php');
    exit;
}

$pageTitle = 'التقارير والإحصائيات';

// الفترة الزمنية
$period = $_GET['period'] ?? '7days';

$dateCondition = "1=1";
switch ($period) {
    case 'today':
        $dateCondition = "DATE(o.created_at) = CURDATE()";
        break;
    case '7days':
        $dateCondition = "o.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        break;
    case '30days':
        $dateCondition = "o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        break;
    case 'year':
        $dateCondition = "YEAR(o.created_at) = YEAR(NOW())";
        break;
    case 'all':
        $dateCondition = "1=1";
        break;
}

try {
    // إحصائيات عامة
    $totalOrders = (int)Database::fetchColumn(
        "SELECT COUNT(*) FROM orders o WHERE {$dateCondition}",
        []
    ) ?: 0;

    $totalRevenue = (float)Database::fetchColumn(
        "SELECT COALESCE(SUM(o.price_lyd), 0) FROM orders o
         WHERE {$dateCondition} AND o.status IN ('completed', 'partial')",
        []
    ) ?: 0;

    $totalUsers = (int)Database::fetchColumn(
        "SELECT COUNT(DISTINCT o.user_id) FROM orders o WHERE {$dateCondition} AND o.user_id IS NOT NULL",
        []
    ) ?: 0;

    $avgOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

    // الطلبات حسب الحالة
    $ordersByStatus = Database::fetchAll(
        "SELECT o.status, COUNT(*) as count, COALESCE(SUM(o.price_lyd), 0) as total
         FROM orders o
         WHERE {$dateCondition}
         GROUP BY o.status
         ORDER BY count DESC",
        []
    ) ?: [];

    // أكثر الخدمات طلباً
    $topServices = Database::fetchAll(
        "SELECT s.name, COALESCE(s.name_ar, s.name) as name_ar, 
                COUNT(o.id) as order_count, 
                COALESCE(SUM(o.price_lyd), 0) as revenue
         FROM orders o
         JOIN services_cache s ON o.service_id = s.id
         WHERE {$dateCondition}
         GROUP BY o.service_id, s.name, s.name_ar
         ORDER BY order_count DESC
         LIMIT 10",
        []
    ) ?: [];

    // أكثر العملاء إنفاقاً
    $topCustomers = Database::fetchAll(
        "SELECT u.name, u.phone, 
                COUNT(o.id) as order_count, 
                COALESCE(SUM(o.price_lyd), 0) as total_spent
         FROM orders o
         JOIN users u ON o.user_id = u.id
         WHERE {$dateCondition}
         GROUP BY o.user_id, u.name, u.phone
         ORDER BY total_spent DESC
         LIMIT 10",
        []
    ) ?: [];

    // الإيرادات اليومية
    $dailyRevenue = Database::fetchAll(
        "SELECT DATE(o.created_at) as date, 
                COUNT(*) as orders, 
                COALESCE(SUM(o.price_lyd), 0) as revenue
         FROM orders o
         WHERE {$dateCondition} AND o.status IN ('completed', 'partial')
         GROUP BY DATE(o.created_at)
         ORDER BY date DESC
         LIMIT 30",
        []
    ) ?: [];
    
} catch (Exception $e) {
    error_log("Error in reports.php: " . $e->getMessage());
    $totalOrders = 0;
    $totalRevenue = 0;
    $totalUsers = 0;
    $avgOrderValue = 0;
    $ordersByStatus = [];
    $topServices = [];
    $topCustomers = [];
    $dailyRevenue = [];
}

require_once __DIR__ . '/_layout_header.php';
?>

<!-- إحصائيات -->
<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon blue">
            <i class="fas fa-shopping-cart"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">إجمالي الطلبات</div>
            <div class="stat-value"><?php echo number_format($totalOrders); ?></div>
        </div>
    </div>

    <div class="stat-card green">
        <div class="stat-icon green">
            <i class="fas fa-dollar-sign"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">إجمالي الإيرادات</div>
            <div class="stat-value"><?php echo number_format($totalRevenue, 2); ?> LYD</div>
        </div>
    </div>

    <div class="stat-card purple">
        <div class="stat-icon purple">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">عدد العملاء</div>
            <div class="stat-value"><?php echo number_format($totalUsers); ?></div>
        </div>
    </div>

    <div class="stat-card orange">
        <div class="stat-icon orange">
            <i class="fas fa-chart-line"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">متوسط قيمة الطلب</div>
            <div class="stat-value"><?php echo number_format($avgOrderValue, 2); ?> LYD</div>
        </div>
    </div>
</div>

<!-- الفلاتر -->
<div class="filter-bar">
    <div style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
        <span style="font-weight: 600;">الفترة الزمنية:</span>
        <a href="?period=today" class="btn <?php echo $period === 'today' ? 'btn-primary' : 'btn-secondary'; ?> btn-sm">
            اليوم
        </a>
        <a href="?period=7days" class="btn <?php echo $period === '7days' ? 'btn-primary' : 'btn-secondary'; ?> btn-sm">
            آخر 7 أيام
        </a>
        <a href="?period=30days" class="btn <?php echo $period === '30days' ? 'btn-primary' : 'btn-secondary'; ?> btn-sm">
            آخر 30 يوم
        </a>
        <a href="?period=year" class="btn <?php echo $period === 'year' ? 'btn-primary' : 'btn-secondary'; ?> btn-sm">
            هذا العام
        </a>
        <a href="?period=all" class="btn <?php echo $period === 'all' ? 'btn-primary' : 'btn-secondary'; ?> btn-sm">
            الكل
        </a>
    </div>
</div>

<!-- معلومات التصحيح -->
<?php if ($totalOrders === 0): ?>
    <div class="alert alert-info">
        <i class="fas fa-info-circle"></i>
        <strong>ملاحظة:</strong> لا توجد طلبات في الفترة المحددة. جرب اختيار "الكل" لعرض جميع البيانات.
    </div>
<?php endif; ?>

<!-- الطلبات حسب الحالة -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">الطلبات حسب الحالة</h2>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>الحالة</th>
                    <th>عدد الطلبات</th>
                    <th>الإيرادات</th>
                    <th>النسبة</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($ordersByStatus)): ?>
                    <tr>
                        <td colspan="4" class="empty-state">
                            <i class="fas fa-chart-bar"></i>
                            <p>لا توجد بيانات في الفترة المحددة</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($ordersByStatus as $status): ?>
                        <tr>
                            <td>
                                <?php
                                $statusClass = 'info';
                                $statusText = $status['status'];
                                
                                switch ($status['status']) {
                                    case 'completed':
                                        $statusClass = 'success';
                                        $statusText = 'مكتمل';
                                        break;
                                    case 'pending':
                                        $statusClass = 'warning';
                                        $statusText = 'معلق';
                                        break;
                                    case 'processing':
                                        $statusClass = 'info';
                                        $statusText = 'قيد المعالجة';
                                        break;
                                    case 'cancelled':
                                        $statusClass = 'danger';
                                        $statusText = 'ملغي';
                                        break;
                                    case 'partial':
                                        $statusClass = 'purple';
                                        $statusText = 'جزئي';
                                        break;
                                }
                                ?>
                                <span class="badge <?php echo $statusClass; ?>">
                                    <?php echo $statusText; ?>
                                </span>
                            </td>
                            <td><strong><?php echo number_format($status['count']); ?></strong></td>
                            <td><strong><?php echo number_format($status['total'], 2); ?> LYD</strong></td>
                            <td>
                                <?php 
                                $percentage = $totalOrders > 0 ? ($status['count'] / $totalOrders) * 100 : 0;
                                ?>
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    <div style="flex: 1; height: 8px; background: var(--bg); border-radius: 4px; overflow: hidden;">
                                        <div style="width: <?php echo $percentage; ?>%; height: 100%; background: var(--primary);"></div>
                                    </div>
                                    <span style="font-weight: 600; min-width: 50px;">
                                        <?php echo number_format($percentage, 1); ?>%
                                    </span>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- أكثر الخدمات طلباً -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">أكثر الخدمات طلباً</h2>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>الخدمة</th>
                    <th>عدد الطلبات</th>
                    <th>الإيرادات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($topServices)): ?>
                    <tr>
                        <td colspan="3" class="empty-state">
                            <i class="fas fa-chart-bar"></i>
                            <p>لا توجد بيانات في الفترة المحددة</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($topServices as $service): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($service['name_ar']); ?></strong>
                                <br>
                                <small style="color: var(--text-muted);">
                                    <?php echo htmlspecialchars($service['name']); ?>
                                </small>
                            </td>
                            <td><strong><?php echo number_format($service['order_count']); ?></strong></td>
                            <td><strong><?php echo number_format($service['revenue'], 2); ?> LYD</strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- أكثر العملاء إنفاقاً -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">أكثر العملاء إنفاقاً</h2>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>العميل</th>
                    <th>عدد الطلبات</th>
                    <th>إجمالي الإنفاق</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($topCustomers)): ?>
                    <tr>
                        <td colspan="3" class="empty-state">
                            <i class="fas fa-chart-bar"></i>
                            <p>لا توجد بيانات في الفترة المحددة</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($topCustomers as $customer): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($customer['name']); ?></strong>
                                <br>
                                <small style="color: var(--text-muted);">
                                    <?php echo htmlspecialchars($customer['phone']); ?>
                                </small>
                            </td>
                            <td><strong><?php echo number_format($customer['order_count']); ?></strong></td>
                            <td><strong><?php echo number_format($customer['total_spent'], 2); ?> LYD</strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- الإيرادات اليومية -->
<?php if (!empty($dailyRevenue)): ?>
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">الإيرادات اليومية</h2>
        </div>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>التاريخ</th>
                        <th>عدد الطلبات</th>
                        <th>الإيرادات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dailyRevenue as $day): ?>
                        <tr>
                            <td><?php echo date('Y-m-d', strtotime($day['date'])); ?></td>
                            <td><strong><?php echo number_format($day['orders']); ?></strong></td>
                            <td><strong><?php echo number_format($day['revenue'], 2); ?> LYD</strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/_layout_footer.php'; ?>

