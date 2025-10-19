<?php
/**
 * لوحة الإشعارات - عرض الطلبات والأنشطة الجديدة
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

$pageTitle = 'الإشعارات والأنشطة';

// معالجة تحديث حالة الإشعار
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'])) {
    $notificationId = $_POST['notification_id'] ?? 0;
    try {
        Database::query("UPDATE notifications SET is_read = 1 WHERE id = ?", [$notificationId]);
        header('Location: /admin/notifications.php');
        exit;
    } catch (Exception $e) {
        error_log("Error marking notification as read: " . $e->getMessage());
    }
}

try {
    // إحصائيات الإشعارات
    $unreadCount = (int)Database::fetchColumn(
        "SELECT COUNT(*) FROM notifications WHERE is_read = 0",
        []
    ) ?: 0;
    
    $todayCount = (int)Database::fetchColumn(
        "SELECT COUNT(*) FROM notifications WHERE DATE(created_at) = CURDATE()",
        []
    ) ?: 0;
    
    // الطلبات الجديدة (آخر 24 ساعة)
    $newOrders = Database::fetchAll(
        "SELECT o.*, u.name as user_name, u.phone, s.name as service_name
         FROM orders o
         LEFT JOIN users u ON o.user_id = u.id
         LEFT JOIN services_cache s ON o.service_id = s.id
         WHERE o.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
         ORDER BY o.created_at DESC
         LIMIT 20",
        []
    ) ?: [];
    
    // طلبات الإيداع المعلقة
    $pendingDeposits = Database::fetchAll(
        "SELECT wt.*, u.name as user_name, u.phone
         FROM wallet_transactions wt
         LEFT JOIN users u ON wt.user_id = u.id
         WHERE wt.type = 'deposit' AND wt.status = 'pending'
         ORDER BY wt.created_at DESC
         LIMIT 10",
        []
    ) ?: [];
    
    // المستخدمون الجدد (آخر 7 أيام)
    $newUsers = Database::fetchAll(
        "SELECT id, name, phone, created_at
         FROM users
         WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
         ORDER BY created_at DESC
         LIMIT 10",
        []
    ) ?: [];
    
    // الإشعارات
    $notifications = Database::fetchAll(
        "SELECT * FROM notifications 
         ORDER BY created_at DESC 
         LIMIT 50",
        []
    ) ?: [];
    
} catch (Exception $e) {
    error_log("Error in notifications.php: " . $e->getMessage());
    $unreadCount = 0;
    $todayCount = 0;
    $newOrders = [];
    $pendingDeposits = [];
    $newUsers = [];
    $notifications = [];
}

require_once __DIR__ . '/_layout_header.php';
?>

<!-- إحصائيات -->
<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon blue">
            <i class="fas fa-bell"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">إشعارات غير مقروءة</div>
            <div class="stat-value"><?php echo number_format($unreadCount); ?></div>
        </div>
    </div>

    <div class="stat-card green">
        <div class="stat-icon green">
            <i class="fas fa-calendar-day"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">إشعارات اليوم</div>
            <div class="stat-value"><?php echo number_format($todayCount); ?></div>
        </div>
    </div>

    <div class="stat-card orange">
        <div class="stat-icon orange">
            <i class="fas fa-shopping-cart"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">طلبات جديدة (24 ساعة)</div>
            <div class="stat-value"><?php echo number_format(count($newOrders)); ?></div>
        </div>
    </div>

    <div class="stat-card purple">
        <div class="stat-icon purple">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">طلبات إيداع معلقة</div>
            <div class="stat-value"><?php echo number_format(count($pendingDeposits)); ?></div>
        </div>
    </div>
</div>

<!-- طلبات الإيداع المعلقة -->
<?php if (!empty($pendingDeposits)): ?>
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-exclamation-circle" style="color: var(--warning);"></i>
                طلبات إيداع تحتاج موافقة
            </h2>
            <a href="/admin/wallet_approvals.php" class="btn btn-primary btn-sm">
                عرض الكل
            </a>
        </div>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>المستخدم</th>
                        <th>المبلغ</th>
                        <th>التاريخ</th>
                        <th>إجراء</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendingDeposits as $deposit): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($deposit['user_name']); ?></strong>
                                <br>
                                <small style="color: var(--text-muted);">
                                    <?php echo htmlspecialchars($deposit['phone']); ?>
                                </small>
                            </td>
                            <td><strong><?php echo number_format($deposit['amount'], 2); ?> LYD</strong></td>
                            <td><?php echo date('Y-m-d H:i', strtotime($deposit['created_at'])); ?></td>
                            <td>
                                <a href="/admin/wallet_approvals.php" class="btn btn-primary btn-sm">
                                    مراجعة
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- الطلبات الجديدة -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <i class="fas fa-shopping-cart"></i>
            الطلبات الجديدة (آخر 24 ساعة)
        </h2>
        <a href="/admin/orders.php" class="btn btn-secondary btn-sm">
            عرض الكل
        </a>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>رقم الطلب</th>
                    <th>المستخدم</th>
                    <th>الخدمة</th>
                    <th>المبلغ</th>
                    <th>الحالة</th>
                    <th>التاريخ</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($newOrders)): ?>
                    <tr>
                        <td colspan="6" class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>لا توجد طلبات جديدة</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($newOrders as $order): ?>
                        <tr>
                            <td><strong>#<?php echo $order['id']; ?></strong></td>
                            <td>
                                <?php echo htmlspecialchars($order['user_name'] ?? 'غير معروف'); ?>
                                <br>
                                <small style="color: var(--text-muted);">
                                    <?php echo htmlspecialchars($order['phone'] ?? ''); ?>
                                </small>
                            </td>
                            <td><?php echo htmlspecialchars($order['service_name'] ?? 'خدمة محذوفة'); ?></td>
                            <td><strong><?php echo number_format($order['price_lyd'], 2); ?> LYD</strong></td>
                            <td>
                                <?php
                                $statusClass = 'info';
                                $statusText = $order['status'];
                                switch ($order['status']) {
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
                                }
                                ?>
                                <span class="badge <?php echo $statusClass; ?>">
                                    <?php echo $statusText; ?>
                                </span>
                            </td>
                            <td><?php echo date('Y-m-d H:i', strtotime($order['created_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- المستخدمون الجدد -->
<?php if (!empty($newUsers)): ?>
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-user-plus"></i>
                مستخدمون جدد (آخر 7 أيام)
            </h2>
            <a href="/admin/users.php" class="btn btn-secondary btn-sm">
                عرض الكل
            </a>
        </div>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>الاسم</th>
                        <th>رقم الهاتف</th>
                        <th>تاريخ التسجيل</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($newUsers as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($user['name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($user['phone']); ?></td>
                            <td><?php echo date('Y-m-d H:i', strtotime($user['created_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- تحديث تلقائي -->
<script>
// تحديث الصفحة كل 60 ثانية
setTimeout(function() {
    location.reload();
}, 60000);
</script>

<?php require_once __DIR__ . '/_layout_footer.php'; ?>
