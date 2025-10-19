<?php
/**
 * Orders Page - Enhanced with Charts & Compact Layout
 * صفحة الطلبات - محسّنة مع رسوم بيانية وتصميم مضغوط
 */

require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/src/Utils/db.php';
require_once BASE_PATH . '/src/Utils/auth.php';

// Require login
$user = Auth::requireLogin();
$userId = $user['id'];

// Pagination - increased per page
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 25; // Increased from 15
$offset = ($page - 1) * $perPage;

// Filters
$statusFilter = $_GET['status'] ?? 'all';
$searchQuery = $_GET['search'] ?? '';

// Build query
$whereConditions = ['user_id = ?'];
$params = [$userId];

if ($statusFilter !== 'all') {
    $whereConditions[] = 'status = ?';
    $params[] = $statusFilter;
}

if (!empty($searchQuery)) {
    $whereConditions[] = '(external_order_id LIKE ? OR link LIKE ?)';
    $params[] = '%' . $searchQuery . '%';
    $params[] = '%' . $searchQuery . '%';
}

$whereClause = implode(' AND ', $whereConditions);

try {
    // Get total count
    $totalOrders = (int)Database::fetchColumn(
        "SELECT COUNT(*) FROM orders WHERE $whereClause",
        $params
    );
    
    // Get orders
    $orderParams = $params;
    $orderParams[] = $perPage;
    $orderParams[] = $offset;
    
    $orders = Database::fetchAll(
        "SELECT o.*, s.name as service_name, s.name_ar, s.category, s.category_ar, s.type
         FROM orders o
         LEFT JOIN services_cache s ON o.service_id = s.id
         WHERE $whereClause
         ORDER BY o.created_at DESC
         LIMIT ? OFFSET ?",
        $orderParams
    );
    
    // Get statistics
    $stats = [
        'total' => (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE user_id = ?", [$userId]),
        'pending' => (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'pending'", [$userId]),
        'processing' => (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'processing'", [$userId]),
        'completed' => (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'completed'", [$userId]),
        'partial' => (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'partial'", [$userId]),
        'cancelled' => (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'cancelled'", [$userId]),
    ];
    
    $totalPages = ceil($totalOrders / $perPage);
    
    // Calculate total spent
    $totalSpent = (float)Database::fetchColumn(
        "SELECT SUM(price_lyd) FROM orders WHERE user_id = ? AND status IN ('completed', 'processing', 'partial')",
        [$userId]
    ) ?? 0;
    
    // Process orders
    foreach ($orders as &$order) {
        $quantity = (int)$order['quantity'];
        $remains = (int)($order['remains'] ?? $quantity);
        $completed = max(0, $quantity - $remains);
        
        $order['completed'] = $completed;
        $order['percentage'] = $quantity > 0 ? min(100, round(($completed / $quantity) * 100, 1)) : 0;
    }
    unset($order);
    
} catch (Exception $e) {
    error_log("Orders page error: " . $e->getMessage());
    $orders = [];
    $totalOrders = 0;
    $totalPages = 0;
    $stats = ['total' => 0, 'pending' => 0, 'processing' => 0, 'completed' => 0, 'partial' => 0, 'cancelled' => 0];
    $totalSpent = 0;
}

// Status config
$statusConfig = [
    'pending' => ['label' => 'قيد الانتظار', 'color' => '#f59e0b', 'icon' => '⏳'],
    'processing' => ['label' => 'جاري التنفيذ', 'color' => '#3b82f6', 'icon' => '⚡'],
    'completed' => ['label' => 'مكتمل', 'color' => '#10b981', 'icon' => '✅'],
    'partial' => ['label' => 'مكتمل جزئياً', 'color' => '#8b5cf6', 'icon' => '📊'],
    'cancelled' => ['label' => 'ملغي', 'color' => '#ef4444', 'icon' => '❌'],
    'failed' => ['label' => 'فشل', 'color' => '#dc2626', 'icon' => '⚠️']
];

$pageTitle = 'طلباتي';
$pageDescription = 'إدارة ومتابعة جميع طلباتك من خدمات التواصل الاجتماعي';

// Check for success message in session
$successMessage = '';
if (isset($_SESSION['order_success_message'])) {
    $successMessage = $_SESSION['order_success_message'];
    unset($_SESSION['order_success_message']);
    unset($_SESSION['orders_created']);
}

require_once __DIR__ . '/../templates/partials/header.php';
?>
<div class="orders-page">
    <div class="orders-container">
        
        <!-- Success Message -->
        <?php if (!empty($successMessage)): ?>
        <div class="success-notification" style="background: linear-gradient(135deg, #10b981, #059669); color: white; padding: 1rem 1.5rem; border-radius: 12px; margin-bottom: 1.5rem; box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3); animation: slideInDown 0.5s ease, fadeOut 0.5s ease 4.5s forwards;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <span style="font-size: 2rem;">✅</span>
                <div>
                    <strong style="font-size: 1.1rem; display: block; margin-bottom: 0.25rem;">نجح!</strong>
                    <span><?php echo htmlspecialchars($successMessage); ?></span>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Page Header -->
        <div class="page-header">
            <h1>📋 طلباتي</h1>
            <p style="color: var(--text-muted);">تتبع وإدارة جميع طلباتك بسهولة</p>
        </div>
        
        <!-- Statistics Cards -->
        <div class="stats-section">
            <div class="stats-grid">
                <div class="stat-card total">
                    <div class="stat-value"><?php echo number_format($stats['total']); ?></div>
                    <div class="stat-label">📦 إجمالي الطلبات</div>
                </div>
                <div class="stat-card pending">
                    <div class="stat-value"><?php echo number_format($stats['pending']); ?></div>
                    <div class="stat-label">⏳ قيد الانتظار</div>
                </div>
                <div class="stat-card processing">
                    <div class="stat-value"><?php echo number_format($stats['processing']); ?></div>
                    <div class="stat-label">⚡ جاري التنفيذ</div>
                </div>
                <div class="stat-card completed">
                    <div class="stat-value"><?php echo number_format($stats['completed']); ?></div>
                    <div class="stat-label">✅ مكتمل</div>
                </div>
            </div>
            
            <!-- Progress Charts -->
            <div class="progress-charts">
                <!-- Orders Status Chart -->
                <div class="chart-card">
                    <div class="chart-title">📊 حالة الطلبات</div>
                    
                    <?php
                    $chartData = [
                        ['label' => 'مكتملة', 'value' => $stats['completed'], 'class' => 'completed'],
                        ['label' => 'جاري التنفيذ', 'value' => $stats['processing'], 'class' => 'processing'],
                        ['label' => 'قيد الانتظار', 'value' => $stats['pending'], 'class' => 'pending'],
                        ['label' => 'جزئي', 'value' => $stats['partial'], 'class' => 'partial'],
                    ];
                    
                    $totalForChart = array_sum(array_column($chartData, 'value'));
                    
                    foreach ($chartData as $data):
                        if ($data['value'] > 0):
                            $percentage = $totalForChart > 0 ? ($data['value'] / $totalForChart) * 100 : 0;
                    ?>
                    <div class="progress-item">
                        <div class="progress-header">
                            <span class="progress-label"><?php echo $data['label']; ?></span>
                            <span class="progress-value"><?php echo $data['value']; ?> (<?php echo round($percentage, 1); ?>%)</span>
                        </div>
                        <div class="progress-bar-container">
                            <div class="progress-bar <?php echo $data['class']; ?>" style="width: 0%; animation: fillBar 1s ease forwards <?php echo ($data['value'] / max($totalForChart, 1)) * 2; ?>s;"></div>
                        </div>
                    </div>
                    <?php
                        endif;
                    endforeach;
                    ?>
                </div>
                
                <!-- Spending Overview -->
                <div class="chart-card">
                    <div class="chart-title">💰 نظرة عامة على الإنفاق</div>
                    
                    <div class="progress-item">
                        <div class="progress-header">
                            <span class="progress-label">إجمالي الإنفاق</span>
                            <span class="progress-value" style="color: var(--gold); font-size: 1.25rem;"><?php echo number_format($totalSpent, 2); ?> د.ل</span>
                        </div>
                    </div>
                    
                    <div class="progress-item">
                        <div class="progress-header">
                            <span class="progress-label">متوسط سعر الطلب</span>
                            <span class="progress-value"><?php echo $stats['total'] > 0 ? number_format($totalSpent / $stats['total'], 2) : '0.00'; ?> د.ل</span>
                        </div>
                    </div>
                    
                    <div class="progress-item">
                        <div class="progress-header">
                            <span class="progress-label">معدل الإكمال</span>
                            <span class="progress-value"><?php echo $stats['total'] > 0 ? round(($stats['completed'] / $stats['total']) * 100, 1) : 0; ?>%</span>
                        </div>
                        <div class="progress-bar-container">
                            <div class="progress-bar completed" style="width: 0%; animation: fillBar 1s ease forwards 0.5s;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Filters -->
        <form method="GET" class="filters-bar">
            <input 
                type="text" 
                name="search" 
                class="filter-input"
                placeholder="🔍 بحث برقم الطلب أو الرابط..." 
                value="<?php echo htmlspecialchars($searchQuery); ?>"
            >
            <select name="status" class="filter-select">
                <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>جميع الحالات</option>
                <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>⏳ قيد الانتظار</option>
                <option value="processing" <?php echo $statusFilter === 'processing' ? 'selected' : ''; ?>>⚡ جاري التنفيذ</option>
                <option value="completed" <?php echo $statusFilter === 'completed' ? 'selected' : ''; ?>>✅ مكتمل</option>
                <option value="partial" <?php echo $statusFilter === 'partial' ? 'selected' : ''; ?>>📊 جزئي</option>
                <option value="cancelled" <?php echo $statusFilter === 'cancelled' ? 'selected' : ''; ?>>❌ ملغي</option>
            </select>
            <button type="submit" class="filter-btn">
                🔍 بحث
            </button>
        </form>
        
        <!-- Orders Grid -->
        <?php if (empty($orders)): ?>
            <div class="empty-state">
                <div class="empty-icon">📦</div>
                <h3>لا توجد طلبات</h3>
                <p style="color: var(--text-muted); margin-bottom: 1.5rem;">لم تقم بإنشاء أي طلبات بعد</p>
                <a href="/catalog.php" class="filter-btn" style="display: inline-block; text-decoration: none;">
                    🛒 تصفح الخدمات
                </a>
            </div>
        <?php else: ?>
            <div class="orders-grid">
                <?php foreach ($orders as $order): 
                    $status = $order['status'] ?? 'pending';
                    $config = $statusConfig[$status] ?? $statusConfig['pending'];
                    $serviceName = $order['name_ar'] ?: $order['service_name'];
                ?>
                    <div class="order-card <?php echo $status; ?>" data-order-id="<?php echo $order['id']; ?>">
                        
                        <!-- Compact Header -->
                        <div class="order-header">
                            <div class="order-info">
                                <div class="order-id-small">
                                    <strong>#<?php echo $order['external_order_id']; ?></strong>
                                </div>
                                <div class="service-name-compact" title="<?php echo htmlspecialchars($serviceName); ?>">
                                    <?php echo htmlspecialchars($serviceName); ?>
                                </div>
                                <div class="order-date-small">
                                    📅 <?php echo date('Y-m-d H:i', strtotime($order['created_at'])); ?>
                                </div>
                            </div>
                            <span class="status-badge-compact <?php echo $status; ?>">
                                <?php echo $config['icon']; ?>
                                <?php echo $config['label']; ?>
                            </span>
                        </div>
                        
                        <!-- Compact Details -->
                        <div class="order-details-compact">
                            <div class="detail-item-small">
                                <div class="detail-label-small">الكمية</div>
                                <div class="detail-value-small"><?php echo number_format($order['quantity']); ?></div>
                            </div>
                            <div class="detail-item-small">
                                <div class="detail-label-small">المكتمل</div>
                                <div class="detail-value-small" style="color: var(--success);"><?php echo number_format($order['completed']); ?></div>
                            </div>
                            <div class="detail-item-small">
                                <div class="detail-label-small">السعر</div>
                                <div class="detail-value-small" style="color: var(--gold);"><?php echo number_format($order['price_lyd'], 2); ?> د.ل</div>
                            </div>
                        </div>
                        
                        <!-- Inline Progress -->
                        <div class="progress-inline">
                            <div class="progress-inline-header">
                                <span class="progress-inline-label">التقدم</span>
                                <span class="progress-inline-percentage"><?php echo $order['percentage']; ?>%</span>
                            </div>
                            <div class="progress-inline-bar">
                                <div class="progress-inline-fill" style="width: <?php echo $order['percentage']; ?>%;"></div>
                            </div>
                        </div>
                        
                        <!-- Actions -->
                        <div class="order-actions-compact">
                            <button class="btn-action-small btn-refresh-small" onclick="refreshOrderStatus(<?php echo $order['id']; ?>)" title="تحديث الحالة">
                                🔄 تحديث
                            </button>
                            <?php if ($status === 'pending' || $status === 'processing'): ?>
                            <button class="btn-action-small btn-cancel-small" onclick="cancelOrder(<?php echo $order['id']; ?>)" title="إلغاء الطلب">
                                ❌ إلغاء
                            </button>
                            <?php endif; ?>
                        </div>
                        
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&status=<?php echo urlencode($statusFilter); ?>&search=<?php echo urlencode($searchQuery); ?>" class="pagination-btn">
                            ← السابق
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <a href="?page=<?php echo $i; ?>&status=<?php echo urlencode($statusFilter); ?>&search=<?php echo urlencode($searchQuery); ?>" 
                           class="pagination-btn <?php echo $i === $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&status=<?php echo urlencode($statusFilter); ?>&search=<?php echo urlencode($searchQuery); ?>" class="pagination-btn">
                            التالي →
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        
    </div>
</div>

<style>
@keyframes fillBar {
    from { width: 0%; }
    to { width: 100%; }
}
</style>

<script>
// Refresh order status
async function refreshOrderStatus(orderId) {
    const btn = event.target;
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '⏳ جاري التحديث...';
    
    try {
        const response = await fetch(`/api/order_status.php?order_id=${orderId}`);
        const data = await response.json();
        
        if (data.success) {
            alert('✅ تم تحديث حالة الطلب بنجاح!');
            location.reload();
        } else {
            alert('❌ ' + (data.message || 'فشل التحديث'));
        }
    } catch (error) {
        console.error('Error:', error);
        alert('❌ حدث خطأ أثناء التحديث');
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}

// Cancel order
function cancelOrder(orderId) {
    if (confirm('هل أنت متأكد من إلغاء هذا الطلب؟')) {
        // Implement cancel order logic
        alert('ميزة الإلغاء قيد التطوير');
    }
}

// Auto-refresh processing orders every 30 seconds
function startAutoRefresh() {
    setInterval(async () => {
        const processingOrders = document.querySelectorAll('.order-card.processing');
        if (processingOrders.length > 0) {
            console.log(`Auto-refreshing ${processingOrders.length} processing orders...`);

            // Refresh all processing orders
            for (const orderCard of processingOrders) {
                const orderId = orderCard.dataset.orderId;
                if (orderId) {
                    try {
                        const response = await fetch(`/api/order_status.php?order_id=${orderId}`);
                        const data = await response.json();

                        if (data.success) {
                            // Update the order card with new data
                            updateOrderCard(orderCard, data);
                        }
                    } catch (error) {
                        console.error('Auto-refresh error for order', orderId, error);
                    }
                }
            }
        }
    }, 30000); // Refresh every 30 seconds
}

// Update order card with new data
function updateOrderCard(orderCard, data) {
    const statusBadge = orderCard.querySelector('.order-status');
    const progressBar = orderCard.querySelector('.progress-fill');
    const progressText = orderCard.querySelector('.progress-text');

    if (statusBadge) {
        statusBadge.textContent = data.status_text || data.status;
        statusBadge.className = `order-status status-${data.status}`;
    }

    if (progressBar && data.percentage !== undefined) {
        progressBar.style.width = `${data.percentage}%`;
    }

    if (progressText && data.percentage !== undefined) {
        progressText.textContent = `${data.percentage}%`;
    }

    // If order is completed or failed, remove from processing list
    if (['completed', 'failed', 'cancelled'].includes(data.status)) {
        orderCard.classList.remove('processing');
        console.log(`Order ${data.order_id} finished processing`);
    }
}

// Start auto-refresh when page loads
document.addEventListener('DOMContentLoaded', startAutoRefresh);
</script>

<?php require_once __DIR__ . '/../templates/partials/footer.php'; ?>
