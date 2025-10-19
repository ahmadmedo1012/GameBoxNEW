<?php
/**
 * إدارة الطلبات - تصميم موحد
 */
require_once '../config/config.php';
require_once '../src/Utils/auth.php';
require_once '../src/Utils/db.php';

Auth::startSession();

$pageTitle = 'إدارة الطلبات';

// الفلاتر
$status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

// بناء WHERE clause
$whereConditions = ["1=1"];
$params = [];

if (!empty($status)) {
    $whereConditions[] = "o.status = ?";
    $params[] = $status;
}

if (!empty($search)) {
    $whereConditions[] = "(o.id = ? OR u.name LIKE ? OR u.phone LIKE ?)";
    $params[] = (int)$search;
    $searchTerm = "%{$search}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$whereClause = implode(' AND ', $whereConditions);

// إحصائيات
$totalOrders = (int)Database::fetchColumn("SELECT COUNT(*) FROM orders", []);
$pendingOrders = (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE status = 'pending'", []);
$completedOrders = (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE status = 'completed'", []);
$todayRevenue = (float)Database::fetchColumn(
    "SELECT COALESCE(SUM(price_lyd), 0) FROM orders 
     WHERE DATE(created_at) = CURDATE() AND status IN ('completed', 'partial')",
    []
);

// جلب الطلبات
$totalCount = (int)Database::fetchColumn(
    "SELECT COUNT(*) FROM orders o 
     LEFT JOIN users u ON o.user_id = u.id 
     WHERE {$whereClause}",
    $params
);

$orders = Database::fetchAll(
    "SELECT o.*, u.name as user_name, u.phone as user_phone,
            s.name as service_name
     FROM orders o
     LEFT JOIN users u ON o.user_id = u.id
     LEFT JOIN services_cache s ON o.service_id = s.id
     WHERE {$whereClause}
     ORDER BY o.created_at DESC
     LIMIT {$perPage} OFFSET {$offset}",
    $params
);

$totalPages = max(1, ceil($totalCount / $perPage));

require_once '_layout_header.php';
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

    <div class="stat-card orange">
        <div class="stat-icon orange">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">طلبات معلقة</div>
            <div class="stat-value"><?php echo number_format($pendingOrders); ?></div>
        </div>
    </div>

    <div class="stat-card green">
        <div class="stat-icon green">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">طلبات مكتملة</div>
            <div class="stat-value"><?php echo number_format($completedOrders); ?></div>
        </div>
    </div>

    <div class="stat-card purple">
        <div class="stat-icon purple">
            <i class="fas fa-dollar-sign"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">إيرادات اليوم</div>
            <div class="stat-value"><?php echo number_format($todayRevenue, 2); ?> LYD</div>
        </div>
    </div>
</div>

<!-- الفلاتر -->
<div class="filter-bar">
    <form method="GET" style="display: flex; gap: 1rem; flex: 1; flex-wrap: wrap;">
        <input type="text" 
               name="search" 
               class="form-control" 
               placeholder="بحث برقم الطلب أو اسم العميل..."
               value="<?php echo htmlspecialchars($search); ?>"
               style="flex: 1; min-width: 200px;">
        
        <select name="status" class="form-control" style="min-width: 150px;">
            <option value="">جميع الحالات</option>
            <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>معلق</option>
            <option value="processing" <?php echo $status === 'processing' ? 'selected' : ''; ?>>قيد المعالجة</option>
            <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>مكتمل</option>
            <option value="partial" <?php echo $status === 'partial' ? 'selected' : ''; ?>>جزئي</option>
            <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>ملغي</option>
        </select>

        <button type="submit" class="btn btn-primary">
            <i class="fas fa-search"></i> بحث
        </button>
        
        <?php if ($search || $status): ?>
            <a href="/admin/orders.php" class="btn btn-secondary">
                <i class="fas fa-times"></i> إلغاء
            </a>
        <?php endif; ?>
    </form>
</div>

<!-- جدول الطلبات -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">قائمة الطلبات (<?php echo number_format($totalCount); ?>)</h2>
    </div>
    
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>رقم الطلب</th>
                    <th>العميل</th>
                    <th>الخدمة</th>
                    <th>الكمية</th>
                    <th>المبلغ</th>
                    <th>الحالة</th>
                    <th>التاريخ</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="8" class="empty-state">
                            <i class="fas fa-shopping-cart"></i>
                            <p>لا توجد طلبات</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><strong>#<?php echo $order['id']; ?></strong></td>
                            <td>
                                <?php echo htmlspecialchars($order['user_name'] ?? 'غير معروف'); ?>
                                <br>
                                <small style="color: var(--text-muted);">
                                    <?php echo htmlspecialchars($order['user_phone'] ?? ''); ?>
                                </small>
                            </td>
                            <td><?php echo htmlspecialchars($order['service_name'] ?? 'خدمة #' . $order['service_id']); ?></td>
                            <td><?php echo number_format($order['quantity']); ?></td>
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
                            <td><?php echo date('Y-m-d H:i', strtotime($order['created_at'])); ?></td>
                            <td>
                                <?php if ($order['status'] !== 'cancelled'): ?>
                                    <button onclick="cancelOrder(<?php echo $order['id']; ?>)" 
                                            class="btn btn-danger btn-sm">
                                        <i class="fas fa-times"></i> إلغاء
                                    </button>
                                <?php endif; ?>
                                <button onclick="duplicateOrder(<?php echo $order['id']; ?>)" 
                                        class="btn btn-primary btn-sm">
                                    <i class="fas fa-copy"></i> تكرار
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">
                    <i class="fas fa-chevron-right"></i>
                </a>
            <?php endif; ?>

            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                <?php if ($i === $page): ?>
                    <span class="active"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?page=<?php echo $i; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page + 1; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">
                    <i class="fas fa-chevron-left"></i>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script>
async function cancelOrder(orderId) {
    if (!confirm('هل أنت متأكد من إلغاء هذا الطلب؟ سيتم استرجاع المبلغ للعميل.')) {
        return;
    }

    try {
        const response = await fetch('/admin/order_actions.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=cancel&order_id=${orderId}`
        });

        const data = await response.json();

        if (data.success) {
            alert(data.message);
            location.reload();
        } else {
            alert('خطأ: ' + data.message);
        }
    } catch (error) {
        alert('حدث خطأ في الاتصال');
    }
}

async function duplicateOrder(orderId) {
    if (!confirm('هل أنت متأكد من تكرار هذا الطلب؟ سيتم خصم المبلغ من رصيد العميل.')) {
        return;
    }

    try {
        const response = await fetch('/admin/order_actions.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=duplicate&order_id=${orderId}`
        });

        const data = await response.json();

        if (data.success) {
            alert(data.message);
            location.reload();
        } else {
            alert('خطأ: ' + data.message);
        }
    } catch (error) {
        alert('حدث خطأ في الاتصال');
    }
}
</script>

<?php require_once '_layout_footer.php'; ?>
