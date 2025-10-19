<?php
/**
 * صفحة الطلبات المحسّنة - تصميم احترافي مع Charts
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Utils/auth.php';
require_once __DIR__ . '/../src/Utils/db.php';
require_once __DIR__ . '/../src/Services/ProviderManager.php';

Auth::startSession();

// Use Auth::requireLogin() for proper authentication check
$user = Auth::requireLogin();
$userId = $user['id'];

// Debug: Log user info
error_log("Orders Page - User ID: $userId, User: " . json_encode($user));

$pageTitle = 'طلباتي';

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Filters
$statusFilter = $_GET['status'] ?? 'all';
$searchQuery = $_GET['search'] ?? '';

// Build query - FIX: Use positional parameters (?) instead of named parameters
$whereConditions = [];
$params = [];

// For user's orders only (not guest orders)
$whereConditions[] = 'user_id = ?';
$params[] = $userId;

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
    // Debug: Log query
    error_log("Orders Query - User ID: $userId, User Info: " . json_encode($user));
    error_log("Orders Query - WHERE: $whereClause, Params: " . json_encode($params));
    
    // IMPORTANT FIX: Ensure user_id is an integer
    $userId = (int)$userId;
    
    // Get total count
    $totalOrders = (int)Database::fetchColumn(
        "SELECT COUNT(*) FROM orders WHERE $whereClause",
        $params
    );
    
    error_log("Orders Count: $totalOrders for user_id: $userId");
    
    // Debug: Check if orders exist at all
    $allOrders = (int)Database::fetchColumn("SELECT COUNT(*) FROM orders");
    error_log("Total orders in database: $allOrders");
    
    // Get orders with proper parameter binding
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
    
    error_log("Orders Fetched: " . count($orders) . " orders");
    
    // Get statistics - FIX: Use positional parameters
    $stats = [
        'total' => (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE user_id = ?", [$userId]),
        'pending' => (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'pending'", [$userId]),
        'processing' => (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'processing'", [$userId]),
        'completed' => (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'completed'", [$userId]),
        'partial' => (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'partial'", [$userId]),
        'cancelled' => (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'cancelled'", [$userId]),
    ];
    
    $totalPages = ceil($totalOrders / $perPage);
    
} catch (Exception $e) {
    error_log("Orders page error: " . $e->getMessage());
    $orders = [];
    $stats = ['total' => 0, 'pending' => 0, 'processing' => 0, 'completed' => 0, 'partial' => 0, 'cancelled' => 0];
    $totalPages = 1;
}

// Status configurations
$statusConfig = [
    'pending' => [
        'label' => 'معلق',
        'color' => '#f59e0b',
        'bg' => '#fef3c7',
        'icon' => '⏳'
    ],
    'processing' => [
        'label' => 'قيد التنفيذ',
        'color' => '#3b82f6',
        'bg' => '#dbeafe',
        'icon' => '⚙️'
    ],
    'completed' => [
        'label' => 'مكتمل',
        'color' => '#10b981',
        'bg' => '#d1fae5',
        'icon' => '✅'
    ],
    'partial' => [
        'label' => 'مكتمل جزئياً',
        'color' => '#8b5cf6',
        'bg' => '#ede9fe',
        'icon' => '📊'
    ],
    'cancelled' => [
        'label' => 'ملغي',
        'color' => '#ef4444',
        'bg' => '#fee2e2',
        'icon' => '❌'
    ],
    'failed' => [
        'label' => 'فشل',
        'color' => '#dc2626',
        'bg' => '#fecaca',
        'icon' => '⚠️'
    ]
];

require_once __DIR__ . '/../templates/partials/header.php';
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<style>
:root {
    --orders-primary: #1a2332;
    --orders-gold: #D4A745;
    --orders-bg: #f8f9fa;
    --orders-card: #ffffff;
    --orders-text: #0a0a0a;
    --orders-text-secondary: #4a4a4a;
    --orders-border: #e5e7eb;
    --orders-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    --orders-shadow-hover: 0 8px 24px rgba(0, 0, 0, 0.12);
}

.orders-page {
    background: var(--orders-bg);
    min-height: 100vh;
    padding: 2rem 0;
}

.orders-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 1rem;
}

/* Page Header */
.orders-header {
    background: linear-gradient(135deg, var(--orders-primary) 0%, #2a3f5f 100%);
    border-radius: 16px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: var(--orders-shadow);
}

.orders-header h1 {
    color: #fff;
    font-size: 2rem;
    font-weight: 800;
    margin: 0 0 0.5rem 0;
}

.orders-header p {
    color: rgba(255, 255, 255, 0.9);
    margin: 0;
    font-size: 1rem;
}

/* Statistics Cards */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: var(--orders-card);
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: var(--orders-shadow);
    transition: all 0.3s ease;
    border-right: 4px solid;
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--orders-shadow-hover);
}

.stat-card.total { border-color: #6366f1; }
.stat-card.pending { border-color: #f59e0b; }
.stat-card.processing { border-color: #3b82f6; }
.stat-card.completed { border-color: #10b981; }
.stat-card.partial { border-color: #8b5cf6; }
.stat-card.cancelled { border-color: #ef4444; }

.stat-label {
    font-size: 0.875rem;
    color: var(--orders-text-secondary);
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 0.5rem;
}

.stat-value {
    font-size: 2rem;
    font-weight: 800;
    color: var(--orders-text);
}

/* Filters */
.filters-section {
    background: var(--orders-card);
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 2rem;
    box-shadow: var(--orders-shadow);
}

.filters-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1rem;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.filter-label {
    font-weight: 600;
    color: var(--orders-text);
    font-size: 0.875rem;
}

.filter-input,
.filter-select {
    padding: 0.75rem 1rem;
    border: 2px solid var(--orders-border);
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.2s;
    background: #fff;
    color: var(--orders-text);
    font-weight: 500;
}

.filter-input:focus,
.filter-select:focus {
    outline: none;
    border-color: var(--orders-gold);
    box-shadow: 0 0 0 3px rgba(212, 167, 69, 0.1);
}

.filter-actions {
    display: flex;
    gap: 0.75rem;
    align-items: flex-end;
}

.btn-filter,
.btn-reset {
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-weight: 600;
    font-size: 0.875rem;
    cursor: pointer;
    transition: all 0.3s;
    border: none;
}

.btn-filter {
    background: linear-gradient(135deg, var(--orders-gold), #F5D768);
    color: #000;
}

.btn-filter:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(212, 167, 69, 0.4);
}

.btn-reset {
    background: #fff;
    color: var(--orders-text);
    border: 2px solid var(--orders-border);
}

.btn-reset:hover {
    background: #f3f4f6;
}

/* Orders List */
.orders-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.order-card {
    background: var(--orders-card);
    border-radius: 12px;
    box-shadow: var(--orders-shadow);
    transition: all 0.3s ease;
    overflow: hidden;
    border: 2px solid transparent;
}

.order-card:hover {
    border-color: var(--orders-gold);
    box-shadow: var(--orders-shadow-hover);
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.25rem 1.5rem;
    background: linear-gradient(135deg, #f9fafb 0%, #ffffff 100%);
    border-bottom: 2px solid var(--orders-border);
}

.order-id {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.order-id-label {
    font-size: 0.875rem;
    color: var(--orders-text-secondary);
    font-weight: 600;
}

.order-id-value {
    font-size: 1.125rem;
    font-weight: 800;
    color: var(--orders-primary);
    font-family: 'Courier New', monospace;
}

.order-status {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    border-radius: 8px;
    font-weight: 700;
    font-size: 0.875rem;
}

.order-body {
    padding: 1.5rem;
}

.order-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.25rem;
    margin-bottom: 1.5rem;
}

.info-item {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.info-label {
    font-size: 0.75rem;
    color: var(--orders-text-secondary);
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.info-value {
    font-size: 1rem;
    font-weight: 700;
    color: var(--orders-text);
}

.info-value.link {
    color: #3b82f6;
    text-decoration: none;
    word-break: break-all;
}

.info-value.link:hover {
    text-decoration: underline;
}

/* Progress Section */
.order-progress {
    background: #f9fafb;
    border-radius: 8px;
    padding: 1.25rem;
    margin-bottom: 1rem;
}

.progress-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.progress-label {
    font-weight: 700;
    color: var(--orders-text);
    font-size: 0.875rem;
}

.progress-percentage {
    font-weight: 800;
    font-size: 1.125rem;
    color: var(--orders-gold);
}

.progress-bar-container {
    height: 12px;
    background: #e5e7eb;
    border-radius: 6px;
    overflow: hidden;
    position: relative;
}

.progress-bar {
    height: 100%;
    background: linear-gradient(90deg, var(--orders-gold), #F5D768);
    border-radius: 6px;
    transition: width 0.5s ease;
    position: relative;
}

.progress-bar::after {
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

.progress-details {
    display: flex;
    justify-content: space-between;
    margin-top: 0.75rem;
    font-size: 0.875rem;
}

.progress-details span {
    color: var(--orders-text-secondary);
    font-weight: 600;
}

.progress-details strong {
    color: var(--orders-text);
}

/* Order Actions */
.order-actions {
    display: flex;
    gap: 0.75rem;
    padding-top: 1rem;
    border-top: 2px solid var(--orders-border);
}

.btn-action {
    padding: 0.625rem 1.25rem;
    border-radius: 8px;
    font-weight: 600;
    font-size: 0.875rem;
    cursor: pointer;
    transition: all 0.3s;
    border: 2px solid;
    background: #fff;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-refresh {
    border-color: #3b82f6;
    color: #3b82f6;
}

.btn-refresh:hover {
    background: #3b82f6;
    color: #fff;
}

.btn-view {
    border-color: var(--orders-gold);
    color: var(--orders-gold);
}

.btn-view:hover {
    background: var(--orders-gold);
    color: #000;
}

/* Pagination */
.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 0.5rem;
    margin-top: 2rem;
    padding: 1.5rem;
    background: var(--orders-card);
    border-radius: 12px;
    box-shadow: var(--orders-shadow);
}

.page-link {
    padding: 0.625rem 1rem;
    border-radius: 8px;
    background: #fff;
    border: 2px solid var(--orders-border);
    color: var(--orders-text);
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s;
}

.page-link:hover {
    background: var(--orders-gold);
    border-color: var(--orders-gold);
    color: #000;
}

.page-link.active {
    background: var(--orders-primary);
    border-color: var(--orders-primary);
    color: #fff;
}

.page-link.disabled {
    opacity: 0.5;
    cursor: not-allowed;
    pointer-events: none;
}

/* Empty State */
.empty-state {
    background: var(--orders-card);
    border-radius: 12px;
    padding: 4rem 2rem;
    text-align: center;
    box-shadow: var(--orders-shadow);
}

.empty-icon {
    font-size: 4rem;
    margin-bottom: 1rem;
}

.empty-state h3 {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--orders-text);
    margin-bottom: 0.75rem;
}

.empty-state p {
    color: var(--orders-text-secondary);
    margin-bottom: 1.5rem;
}

.btn-primary {
    padding: 0.875rem 2rem;
    background: linear-gradient(135deg, var(--orders-gold), #F5D768);
    color: #000;
    border-radius: 8px;
    font-weight: 700;
    text-decoration: none;
    display: inline-block;
    transition: all 0.3s;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(212, 167, 69, 0.4);
}

/* Responsive */
@media (max-width: 768px) {
    .orders-container {
        padding: 0 0.75rem;
    }
    
    .orders-header {
        padding: 1.5rem;
    }
    
    .orders-header h1 {
        font-size: 1.5rem;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 0.75rem;
    }
    
    .stat-card {
        padding: 1rem;
    }
    
    .stat-value {
        font-size: 1.5rem;
    }
    
    .filters-grid {
        grid-template-columns: 1fr;
    }
    
    .filter-actions {
        flex-direction: column;
    }
    
    .btn-filter,
    .btn-reset {
        width: 100%;
    }
    
    .order-header {
        flex-direction: column;
        gap: 1rem;
        align-items: flex-start;
    }
    
    .order-info-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .order-actions {
        flex-direction: column;
    }
    
    .btn-action {
        width: 100%;
        justify-content: center;
    }
}

/* Loading Animation */
@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}

.loading {
    animation: pulse 1.5s ease-in-out infinite;
}
</style>

<div class="orders-page">
    <div class="orders-container">
        <!-- Page Header -->
        <div class="orders-header">
            <h1>📦 طلباتي</h1>
            <p>تتبع حالة طلباتك وشاهد التقدم في الوقت الفعلي</p>
        </div>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card total">
                <div class="stat-label">إجمالي الطلبات</div>
                <div class="stat-value"><?php echo number_format($stats['total']); ?></div>
            </div>
            <div class="stat-card pending">
                <div class="stat-label">⏳ معلق</div>
                <div class="stat-value"><?php echo number_format($stats['pending']); ?></div>
            </div>
            <div class="stat-card processing">
                <div class="stat-label">⚙️ قيد التنفيذ</div>
                <div class="stat-value"><?php echo number_format($stats['processing']); ?></div>
            </div>
            <div class="stat-card completed">
                <div class="stat-label">✅ مكتمل</div>
                <div class="stat-value"><?php echo number_format($stats['completed']); ?></div>
            </div>
            <div class="stat-card partial">
                <div class="stat-label">📊 جزئي</div>
                <div class="stat-value"><?php echo number_format($stats['partial']); ?></div>
            </div>
            <div class="stat-card cancelled">
                <div class="stat-label">❌ ملغي</div>
                <div class="stat-value"><?php echo number_format($stats['cancelled']); ?></div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters-section">
            <form method="GET" action="/account/orders.php">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label class="filter-label">البحث برقم الطلب أو الرابط</label>
                        <input type="text" name="search" class="filter-input" placeholder="ابحث..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label class="filter-label">حالة الطلب</label>
                        <select name="status" class="filter-select">
                            <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>جميع الحالات</option>
                            <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>معلق</option>
                            <option value="processing" <?php echo $statusFilter === 'processing' ? 'selected' : ''; ?>>قيد التنفيذ</option>
                            <option value="completed" <?php echo $statusFilter === 'completed' ? 'selected' : ''; ?>>مكتمل</option>
                            <option value="partial" <?php echo $statusFilter === 'partial' ? 'selected' : ''; ?>>مكتمل جزئياً</option>
                            <option value="cancelled" <?php echo $statusFilter === 'cancelled' ? 'selected' : ''; ?>>ملغي</option>
                        </select>
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn-filter">🔍 بحث</button>
                        <a href="/account/orders.php" class="btn-reset">🔄 إعادة تعيين</a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Orders List -->
        <?php if (empty($orders)): ?>
            <div class="empty-state">
                <div class="empty-icon">📭</div>
                <h3>لا توجد طلبات</h3>
                <p>لم تقم بإنشاء أي طلبات بعد. ابدأ باستعراض خدماتنا!</p>
                <a href="/catalog.php" class="btn-primary">تصفح الخدمات</a>
            </div>
        <?php else: ?>
            <div class="orders-list">
                <?php foreach ($orders as $order): 
                    $status = $order['status'] ?? 'pending';
                    $config = $statusConfig[$status] ?? $statusConfig['pending'];
                    
                    // Calculate progress
                    $startCount = (int)($order['start_count'] ?? 0);
                    $quantity = (int)($order['quantity'] ?? 0);
                    $remains = (int)($order['remains'] ?? $quantity);
                    
                    $completed = $quantity - $remains;
                    $percentage = $quantity > 0 ? min(100, round(($completed / $quantity) * 100, 1)) : 0;
                    
                    // Format date
                    $createdAt = date('Y-m-d H:i', strtotime($order['created_at']));
                ?>
                <div class="order-card" data-order-id="<?php echo htmlspecialchars($order['id']); ?>">
                    <!-- Order Header -->
                    <div class="order-header">
                        <div class="order-id">
                            <span class="order-id-label">رقم الطلب:</span>
                            <span class="order-id-value">#<?php echo htmlspecialchars($order['order_id'] ?? $order['id']); ?></span>
                        </div>
                        <div class="order-status" style="background: <?php echo $config['bg']; ?>; color: <?php echo $config['color']; ?>;">
                            <?php echo $config['icon']; ?> <?php echo $config['label']; ?>
                        </div>
                    </div>

                    <!-- Order Body -->
                    <div class="order-body">
                        <!-- Order Info -->
                        <div class="order-info-grid">
                            <div class="info-item">
                                <span class="info-label">الخدمة</span>
                                <span class="info-value"><?php echo htmlspecialchars($order['service_name'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">المنصة</span>
                                <span class="info-value"><?php echo htmlspecialchars($order['category_ar'] ?? $order['category'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">الكمية</span>
                                <span class="info-value"><?php echo number_format($quantity); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">السعر</span>
                                <span class="info-value"><?php echo number_format($order['price_lyd'], 2); ?> LYD</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">الرابط</span>
                                <a href="<?php echo htmlspecialchars($order['link']); ?>" target="_blank" class="info-value link">
                                    <?php echo substr(htmlspecialchars($order['link']), 0, 40); ?>...
                                </a>
                            </div>
                            <div class="info-item">
                                <span class="info-label">تاريخ الإنشاء</span>
                                <span class="info-value"><?php echo $createdAt; ?></span>
                            </div>
                        </div>

                        <!-- Progress Bar -->
                        <?php if ($status === 'processing' || $status === 'partial' || $status === 'completed'): ?>
                        <div class="order-progress">
                            <div class="progress-header">
                                <span class="progress-label">📈 نسبة الإنجاز</span>
                                <span class="progress-percentage"><?php echo $percentage; ?>%</span>
                            </div>
                            <div class="progress-bar-container">
                                <div class="progress-bar" style="width: <?php echo $percentage; ?>%;"></div>
                            </div>
                            <div class="progress-details">
                                <span>تم: <strong><?php echo number_format($completed); ?></strong></span>
                                <span>الباقي: <strong><?php echo number_format($remains); ?></strong></span>
                                <span>الإجمالي: <strong><?php echo number_format($quantity); ?></strong></span>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Actions -->
                        <div class="order-actions">
                            <button class="btn-action btn-refresh" onclick="refreshOrderStatus(<?php echo $order['id']; ?>)">
                                🔄 تحديث الحالة
                            </button>
                            <button class="btn-action btn-view" onclick="viewOrderDetails(<?php echo $order['id']; ?>)">
                                👁️ عرض التفاصيل
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>&status=<?php echo urlencode($statusFilter); ?>&search=<?php echo urlencode($searchQuery); ?>" class="page-link">السابق</a>
                <?php else: ?>
                    <span class="page-link disabled">السابق</span>
                <?php endif; ?>

                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <a href="?page=<?php echo $i; ?>&status=<?php echo urlencode($statusFilter); ?>&search=<?php echo urlencode($searchQuery); ?>" 
                       class="page-link <?php echo $i === $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?php echo $page + 1; ?>&status=<?php echo urlencode($statusFilter); ?>&search=<?php echo urlencode($searchQuery); ?>" class="page-link">التالي</a>
                <?php else: ?>
                    <span class="page-link disabled">التالي</span>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<script>
// Refresh order status from API
async function refreshOrderStatus(orderId) {
    const card = document.querySelector(`[data-order-id="${orderId}"]`);
    const btn = card.querySelector('.btn-refresh');
    const originalText = btn.innerHTML;
    
    btn.innerHTML = '⏳ جاري التحديث...';
    btn.disabled = true;
    
    try {
        const response = await fetch(`/api/order_status.php?order_id=${orderId}`);
        const data = await response.json();
        
        if (data.success) {
            // Show success message
            showToast('تم تحديث حالة الطلب بنجاح!', 'success');
            
            // Reload page after 1 second
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        } else {
            showToast(data.message || 'فشل تحديث الحالة', 'error');
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    } catch (error) {
        console.error('Error refreshing status:', error);
        showToast('حدث خطأ في الاتصال', 'error');
        btn.innerHTML = originalText;
        btn.disabled = false;
    }
}

// View order details
function viewOrderDetails(orderId) {
    window.location.href = `/order.php?id=${orderId}`;
}

// Toast notification
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.style.cssText = `
        position: fixed;
        bottom: 2rem;
        left: 50%;
        transform: translateX(-50%);
        background: ${type === 'success' ? '#10b981' : type === 'error' ? '#ef4444' : '#3b82f6'};
        color: white;
        padding: 1rem 2rem;
        border-radius: 8px;
        font-weight: 600;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        z-index: 10000;
        animation: slideUp 0.3s ease;
    `;
    toast.textContent = message;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideDown 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Auto-refresh status for processing orders every 30 seconds
document.addEventListener('DOMContentLoaded', () => {
    const processingOrders = document.querySelectorAll('[data-order-id]');
    if (processingOrders.length > 0) {
        // Optional: Auto-refresh every 60 seconds
        // setInterval(() => {
        //     processingOrders.forEach(card => {
        //         const orderId = card.dataset.orderId;
        //         const status = card.querySelector('.order-status').textContent;
        //         if (status.includes('قيد التنفيذ')) {
        //             refreshOrderStatus(orderId);
        //         }
        //     });
        // }, 60000);
    }
});
</script>

<?php require_once __DIR__ . '/../templates/partials/footer.php'; ?>
