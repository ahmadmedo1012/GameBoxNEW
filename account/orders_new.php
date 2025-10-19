<?php
/**
 * Orders Page - Simplified & Professional
 * صفحة الطلبات - مبسطة واحترافية
 */

require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/src/Utils/db.php';
require_once BASE_PATH . '/src/Utils/auth.php';

// Require login
$user = Auth::requireLogin();
$userId = $user['id'];

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 15;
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
        "SELECT o.*, s.name as service_name, s.category, s.category_ar, s.type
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
require_once __DIR__ . '/../templates/partials/header.php';
?>

<style>
/* ===== Orders Page - Simplified & Professional ===== */

.orders-page {
    --primary: #4f46e5;
    --gold: #f59e0b;
    --success: #10b981;
    --danger: #ef4444;
    --warning: #f59e0b;
    --info: #3b82f6;
    --purple: #8b5cf6;
    --text: #1f2937;
    --text-light: #6b7280;
    --bg: #f9fafb;
    --card: #ffffff;
    --border: #e5e7eb;
    --shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    --shadow-lg: 0 10px 25px rgba(0, 0, 0, 0.1);
    min-height: 100vh;
    background: var(--bg);
    padding: 2rem 1rem;
}

[data-theme="dark"] .orders-page {
    --text: #f3f4f6;
    --text-light: #9ca3af;
    --bg: #111827;
    --card: #1f2937;
    --border: #374151;
    --shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
    --shadow-lg: 0 10px 25px rgba(0, 0, 0, 0.4);
}

.orders-container {
    max-width: 1400px;
    margin: 0 auto;
}

/* Header */
.orders-header {
    margin-bottom: 2rem;
    text-align: center;
}

.orders-header h1 {
    font-size: 2rem;
    font-weight: 800;
    color: var(--text);
    margin-bottom: 0.5rem;
}

.orders-header p {
    color: var(--text-light);
    font-size: 1rem;
}

/* Stats Cards - Compact */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: var(--card);
    border-radius: 12px;
    padding: 1rem;
    box-shadow: var(--shadow);
    border-right: 3px solid;
    text-align: center;
    transition: transform 0.2s;
}

.stat-card:hover {
    transform: translateY(-2px);
}

.stat-card.pending { border-color: var(--warning); }
.stat-card.processing { border-color: var(--info); }
.stat-card.completed { border-color: var(--success); }
.stat-card.spent { border-color: var(--primary); }

.stat-value {
    font-size: 1.75rem;
    font-weight: 800;
    color: var(--text);
    margin-bottom: 0.25rem;
}

.stat-label {
    font-size: 0.75rem;
    color: var(--text-light);
    text-transform: uppercase;
    font-weight: 600;
    letter-spacing: 0.5px;
}

/* Filters - Compact */
.filters {
    background: var(--card);
    border-radius: 12px;
    padding: 1rem;
    margin-bottom: 1.5rem;
    box-shadow: var(--shadow);
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    align-items: center;
}

.filter-item {
    flex: 1;
    min-width: 200px;
}

.filter-item input,
.filter-item select {
    width: 100%;
    padding: 0.625rem 0.875rem;
    border: 2px solid var(--border);
    border-radius: 8px;
    font-size: 0.875rem;
    background: var(--card);
    color: var(--text);
    transition: border-color 0.2s;
}

.filter-item input:focus,
.filter-item select:focus {
    outline: none;
    border-color: var(--primary);
}

/* Orders List - Compact */
.orders-list {
    display: grid;
    gap: 1rem;
}

.order-card {
    background: var(--card);
    border-radius: 12px;
    padding: 1.25rem;
    box-shadow: var(--shadow);
    border-right: 3px solid var(--border);
    transition: all 0.2s;
    position: relative;
}

.order-card:hover {
    box-shadow: var(--shadow-lg);
    transform: translateX(-3px);
}

.order-card.status-pending { border-color: var(--warning); }
.order-card.status-processing { border-color: var(--info); }
.order-card.status-completed { border-color: var(--success); }
.order-card.status-partial { border-color: var(--purple); }
.order-card.status-cancelled,
.order-card.status-failed { border-color: var(--danger); }

/* Order Header */
.order-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
    gap: 1rem;
}

.order-info {
    flex: 1;
}

.order-id {
    font-size: 0.75rem;
    color: var(--text-light);
    margin-bottom: 0.25rem;
}

.order-id strong {
    color: var(--primary);
    font-weight: 700;
}

.service-name {
    font-size: 1rem;
    font-weight: 700;
    color: var(--text);
    margin-bottom: 0.5rem;
}

.order-date {
    font-size: 0.75rem;
    color: var(--text-light);
}

/* Status Badge */
.status-badge {
    padding: 0.375rem 0.75rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    white-space: nowrap;
}

.status-badge.pending {
    background: rgba(245, 158, 11, 0.1);
    color: var(--warning);
}

.status-badge.processing {
    background: rgba(59, 130, 246, 0.1);
    color: var(--info);
}

.status-badge.completed {
    background: rgba(16, 185, 129, 0.1);
    color: var(--success);
}

.status-badge.partial {
    background: rgba(139, 92, 246, 0.1);
    color: var(--purple);
}

.status-badge.cancelled,
.status-badge.failed {
    background: rgba(239, 68, 68, 0.1);
    color: var(--danger);
}

/* Order Details - Grid */
.order-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 1rem;
    margin-bottom: 1rem;
}

.detail-item {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.detail-label {
    font-size: 0.75rem;
    color: var(--text-light);
    font-weight: 600;
}

.detail-value {
    font-size: 0.875rem;
    color: var(--text);
    font-weight: 600;
}

/* Progress Bar - Only for Processing */
.progress-section {
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid var(--border);
}

.progress-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.5rem;
}

.progress-label {
    font-size: 0.75rem;
    color: var(--text-light);
    font-weight: 600;
}

.progress-percentage {
    font-size: 0.875rem;
    font-weight: 700;
    color: var(--primary);
}

.progress-bar {
    height: 8px;
    background: var(--border);
    border-radius: 10px;
    overflow: hidden;
    position: relative;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, var(--info), var(--primary));
    border-radius: 10px;
    transition: width 0.3s ease;
    position: relative;
}

.progress-fill::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
    animation: shimmer 2s infinite;
}

@keyframes shimmer {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}

.progress-stats {
    display: flex;
    gap: 1.5rem;
    margin-top: 0.75rem;
    font-size: 0.75rem;
}

.progress-stat {
    display: flex;
    flex-direction: column;
    gap: 0.125rem;
}

.progress-stat-label {
    color: var(--text-light);
}

.progress-stat-value {
    font-weight: 700;
    color: var(--text);
}

/* Refresh Button */
.btn-refresh {
    background: linear-gradient(135deg, var(--primary), var(--info));
    color: white;
    border: none;
    padding: 0.5rem 1rem;
    border-radius: 8px;
    font-size: 0.75rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
}

.btn-refresh:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
}

.btn-refresh:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    background: var(--card);
    border-radius: 12px;
    box-shadow: var(--shadow);
}

.empty-state-icon {
    font-size: 4rem;
    margin-bottom: 1rem;
    opacity: 0.5;
}

.empty-state h3 {
    color: var(--text);
    font-size: 1.5rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.empty-state p {
    color: var(--text-light);
    margin-bottom: 1.5rem;
}

/* Pagination - Compact */
.pagination {
    display: flex;
    justify-content: center;
    gap: 0.5rem;
    margin-top: 2rem;
}

.pagination a,
.pagination span {
    padding: 0.5rem 0.875rem;
    border-radius: 8px;
    font-size: 0.875rem;
    font-weight: 600;
    text-decoration: none;
    color: var(--text);
    background: var(--card);
    border: 2px solid var(--border);
    transition: all 0.2s;
}

.pagination a:hover {
    background: var(--primary);
    color: white;
    border-color: var(--primary);
}

.pagination .current {
    background: var(--primary);
    color: white;
    border-color: var(--primary);
}

/* Responsive */
@media (max-width: 768px) {
    .orders-page {
        padding: 1rem 0.5rem;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .filters {
        flex-direction: column;
    }
    
    .filter-item {
        width: 100%;
    }
    
    .order-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .order-details {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>

<div class="orders-page">
    <div class="orders-container">
        
        <!-- Header -->
        <div class="orders-header">
            <h1>📋 طلباتي</h1>
            <p>تتبع جميع طلباتك بسهولة</p>
        </div>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card pending">
                <div class="stat-value"><?php echo $stats['pending']; ?></div>
                <div class="stat-label">⏳ قيد الانتظار</div>
            </div>
            <div class="stat-card processing">
                <div class="stat-value"><?php echo $stats['processing']; ?></div>
                <div class="stat-label">⚡ جاري التنفيذ</div>
            </div>
            <div class="stat-card completed">
                <div class="stat-value"><?php echo $stats['completed']; ?></div>
                <div class="stat-label">✅ مكتمل</div>
            </div>
            <div class="stat-card spent">
                <div class="stat-value"><?php echo number_format($totalSpent, 2); ?> د.ل</div>
                <div class="stat-label">💰 إجمالي الإنفاق</div>
            </div>
        </div>
        
        <!-- Filters -->
        <form method="GET" class="filters">
            <div class="filter-item">
                <input 
                    type="text" 
                    name="search" 
                    placeholder="🔍 بحث برقم الطلب أو الرابط..." 
                    value="<?php echo htmlspecialchars($searchQuery); ?>"
                >
            </div>
            <div class="filter-item">
                <select name="status">
                    <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>جميع الحالات</option>
                    <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>⏳ قيد الانتظار</option>
                    <option value="processing" <?php echo $statusFilter === 'processing' ? 'selected' : ''; ?>>⚡ جاري التنفيذ</option>
                    <option value="completed" <?php echo $statusFilter === 'completed' ? 'selected' : ''; ?>>✅ مكتمل</option>
                    <option value="partial" <?php echo $statusFilter === 'partial' ? 'selected' : ''; ?>>📊 جزئي</option>
                    <option value="cancelled" <?php echo $statusFilter === 'cancelled' ? 'selected' : ''; ?>>❌ ملغي</option>
                </select>
            </div>
            <button type="submit" class="btn-refresh">
                <span>🔍</span>
                فلترة
            </button>
        </form>
        
        <!-- Orders List -->
        <?php if (empty($orders)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">📦</div>
                <h3>لا توجد طلبات</h3>
                <p>لم تقم بإنشاء أي طلبات بعد</p>
                <a href="/catalog.php" class="btn-refresh">
                    <span>🛒</span>
                    تصفح الخدمات
                </a>
            </div>
        <?php else: ?>
            <div class="orders-list">
                <?php foreach ($orders as $order): 
                    $status = $order['status'] ?? 'pending';
                    $config = $statusConfig[$status] ?? $statusConfig['pending'];
                ?>
                    <div class="order-card status-<?php echo $status; ?>" data-order-id="<?php echo $order['id']; ?>">
                        
                        <!-- Header -->
                        <div class="order-header">
                            <div class="order-info">
                                <div class="order-id">
                                    <strong>#<?php echo $order['id']; ?></strong>
                                    <?php if (!empty($order['external_order_id'])): ?>
                                        | الرقم الخارجي: <?php echo htmlspecialchars($order['external_order_id']); ?>
                                    <?php endif; ?>
                                </div>
                                <div class="service-name">
                                    <?php echo htmlspecialchars($order['service_name'] ?? 'خدمة غير معروفة'); ?>
                                </div>
                                <div class="order-date">
                                    📅 <?php echo date('Y-m-d H:i', strtotime($order['created_at'])); ?>
                                </div>
                            </div>
                            <div>
                                <span class="status-badge <?php echo $status; ?>">
                                    <span><?php echo $config['icon']; ?></span>
                                    <span><?php echo $config['label']; ?></span>
                                </span>
                            </div>
                        </div>
                        
                        <!-- Details -->
                        <div class="order-details">
                            <div class="detail-item">
                                <div class="detail-label">الكمية</div>
                                <div class="detail-value"><?php echo number_format($order['quantity']); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">السعر</div>
                                <div class="detail-value"><?php echo number_format($order['price_lyd'], 2); ?> د.ل</div>
                            </div>
                            <?php if (!empty($order['link'])): ?>
                            <div class="detail-item">
                                <div class="detail-label">الرابط</div>
                                <div class="detail-value" style="font-size: 0.75rem; word-break: break-all;">
                                    <?php echo htmlspecialchars(substr($order['link'], 0, 30)) . '...'; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Progress (Only for Processing) -->
                        <?php if ($status === 'processing' || $status === 'partial'): ?>
                            <div class="progress-section">
                                <div class="progress-header">
                                    <span class="progress-label">نسبة الإنجاز</span>
                                    <span class="progress-percentage"><?php echo $order['percentage']; ?>%</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $order['percentage']; ?>%"></div>
                                </div>
                                <div class="progress-stats">
                                    <div class="progress-stat">
                                        <span class="progress-stat-label">المطلوب</span>
                                        <span class="progress-stat-value"><?php echo number_format($order['quantity']); ?></span>
                                    </div>
                                    <div class="progress-stat">
                                        <span class="progress-stat-label">المكتمل</span>
                                        <span class="progress-stat-value"><?php echo number_format($order['completed']); ?></span>
                                    </div>
                                    <div class="progress-stat">
                                        <span class="progress-stat-label">المتبقي</span>
                                        <span class="progress-stat-value"><?php echo number_format($order['remains'] ?? 0); ?></span>
                                    </div>
                                </div>
                                <button class="btn-refresh" onclick="refreshOrderStatus(<?php echo $order['id']; ?>)">
                                    <span>🔄</span>
                                    تحديث الحالة
                                </button>
                            </div>
                        <?php endif; ?>
                        
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i === $page): ?>
                            <span class="current"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>&status=<?php echo $statusFilter; ?>&search=<?php echo urlencode($searchQuery); ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        
    </div>
</div>

<script>
// Refresh Order Status from Provider
async function refreshOrderStatus(orderId) {
    const btn = event.target.closest('.btn-refresh');
    const card = document.querySelector(`[data-order-id="${orderId}"]`);
    
    // Disable button
    btn.disabled = true;
    btn.innerHTML = '<span>⏳</span> جاري التحديث...';
    
    try {
        const response = await fetch(`/api/order_status.php?order_id=${orderId}`);
        const result = await response.json();
        
        if (result.success) {
            // Update progress
            const percentage = result.data.percentage;
            const completed = result.data.completed;
            const remains = result.data.remains;
            
            // Update UI
            card.querySelector('.progress-percentage').textContent = percentage + '%';
            card.querySelector('.progress-fill').style.width = percentage + '%';
            
            const stats = card.querySelectorAll('.progress-stat-value');
            if (stats[1]) stats[1].textContent = completed.toLocaleString();
            if (stats[2]) stats[2].textContent = remains.toLocaleString();
            
            // Show success message
            showToast('✅ تم تحديث الحالة بنجاح!', 'success');
            
            // Reload if status changed significantly
            if (percentage >= 100) {
                setTimeout(() => location.reload(), 1500);
            }
        } else {
            showToast('❌ ' + (result.message || 'فشل في تحديث الحالة'), 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showToast('❌ حدث خطأ في الاتصال', 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<span>🔄</span> تحديث الحالة';
    }
}

// Toast notification
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.style.cssText = `
        position: fixed;
        bottom: 2rem;
        left: 50%;
        transform: translateX(-50%);
        background: ${type === 'success' ? '#10b981' : '#ef4444'};
        color: white;
        padding: 1rem 2rem;
        border-radius: 12px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        z-index: 10000;
        font-weight: 600;
        animation: slideUp 0.3s ease;
    `;
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideDown 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// CSS Animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideUp {
        from { transform: translate(-50%, 100px); opacity: 0; }
        to { transform: translate(-50%, 0); opacity: 1; }
    }
    @keyframes slideDown {
        from { transform: translate(-50%, 0); opacity: 1; }
        to { transform: translate(-50%, 100px); opacity: 0; }
    }
`;
document.head.appendChild(style);
</script>

<?php require_once __DIR__ . '/../templates/partials/footer.php'; ?>





