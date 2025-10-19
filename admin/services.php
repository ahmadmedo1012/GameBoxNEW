<?php
/**
 * إدارة الخدمات - إصلاح نهائي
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

$pageTitle = 'إدارة الخدمات';

// الفلاتر
$platform = $_GET['platform'] ?? '';
$type = $_GET['type'] ?? '';
$search = $_GET['search'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

// بناء WHERE clause
$whereConditions = ["1=1"];
$params = [];

if (!empty($platform)) {
    $whereConditions[] = "s.category = ?";
    $params[] = $platform;
}

if (!empty($type)) {
    $whereConditions[] = "s.type = ?";
    $params[] = $type;
}

if (!empty($search)) {
    $whereConditions[] = "(s.name LIKE ? OR COALESCE(s.name_ar, '') LIKE ?)";
    $searchTerm = "%{$search}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$whereClause = implode(' AND ', $whereConditions);

try {
    // إحصائيات
    $totalServices = (int)Database::fetchColumn("SELECT COUNT(*) FROM services_cache", []) ?: 0;
    $activeServices = $totalServices; // جميع الخدمات نشطة افتراضياً
    $totalOrders = (int)Database::fetchColumn("SELECT COUNT(*) FROM orders", []) ?: 0;

    // جلب المنصات للفلتر
    $platforms = Database::fetchAll(
        "SELECT DISTINCT category FROM services_cache WHERE category IS NOT NULL ORDER BY category",
        []
    ) ?: [];

    // جلب الأنواع للفلتر
    $types = Database::fetchAll(
        "SELECT DISTINCT type FROM services_cache WHERE type IS NOT NULL ORDER BY type",
        []
    ) ?: [];

    // جلب الخدمات
    $totalCount = (int)Database::fetchColumn(
        "SELECT COUNT(*) FROM services_cache s WHERE {$whereClause}",
        $params
    ) ?: 0;

    $services = Database::fetchAll(
        "SELECT s.id, s.name, COALESCE(s.name_ar, s.name) as name_ar, s.category, s.type, 
                COALESCE(s.rate, 0) as rate, COALESCE(s.min_quantity, 0) as min_quantity, 
                COALESCE(s.max_quantity, 0) as max_quantity, 1 as visible, 
                s.provider, COALESCE(s.orders_count, 0) as orders_count
         FROM services_cache s
         WHERE {$whereClause}
         ORDER BY s.name ASC
         LIMIT {$perPage} OFFSET {$offset}",
        $params
    ) ?: [];

    $totalPages = max(1, ceil($totalCount / $perPage));
    
} catch (Exception $e) {
    error_log("Error in services.php: " . $e->getMessage());
    $totalServices = 0;
    $activeServices = 0;
    $totalOrders = 0;
    $platforms = [];
    $types = [];
    $services = [];
    $totalCount = 0;
    $totalPages = 1;
}

require_once __DIR__ . '/_layout_header.php';
?>

<!-- إحصائيات -->
<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon blue">
            <i class="fas fa-th-large"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">إجمالي الخدمات</div>
            <div class="stat-value"><?php echo number_format($totalServices); ?></div>
        </div>
    </div>

    <div class="stat-card green">
        <div class="stat-icon green">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">خدمات نشطة</div>
            <div class="stat-value"><?php echo number_format($activeServices); ?></div>
        </div>
    </div>

    <div class="stat-card purple">
        <div class="stat-icon purple">
            <i class="fas fa-shopping-cart"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">إجمالي الطلبات</div>
            <div class="stat-value"><?php echo number_format($totalOrders); ?></div>
        </div>
    </div>
</div>

<!-- الفلاتر -->
<div class="filter-bar">
    <form method="GET" style="display: flex; gap: 1rem; flex: 1; flex-wrap: wrap;">
        <input type="text" 
               name="search" 
               class="form-control" 
               placeholder="بحث بالاسم..."
               value="<?php echo htmlspecialchars($search); ?>"
               style="flex: 1; min-width: 200px;">
        
        <select name="platform" class="form-control" style="min-width: 150px;">
            <option value="">جميع المنصات</option>
            <?php foreach ($platforms as $p): ?>
                <option value="<?php echo htmlspecialchars($p['category']); ?>" 
                        <?php echo $platform === $p['category'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($p['category']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="type" class="form-control" style="min-width: 150px;">
            <option value="">جميع الأنواع</option>
            <?php foreach ($types as $t): ?>
                <option value="<?php echo htmlspecialchars($t['type']); ?>" 
                        <?php echo $type === $t['type'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($t['type']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-primary">
            <i class="fas fa-search"></i> بحث
        </button>
        
        <?php if ($search || $platform || $type): ?>
            <a href="/admin/services.php" class="btn btn-secondary">
                <i class="fas fa-times"></i> إلغاء
            </a>
        <?php endif; ?>
    </form>
</div>

<!-- جدول الخدمات -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">قائمة الخدمات (<?php echo number_format($totalCount); ?>)</h2>
        <a href="/admin/sync.php" class="btn btn-primary">
            <i class="fas fa-sync"></i> مزامنة الخدمات
        </a>
    </div>
    
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>اسم الخدمة</th>
                    <th>المنصة</th>
                    <th>النوع</th>
                    <th>السعر</th>
                    <th>الحد الأدنى</th>
                    <th>الحد الأقصى</th>
                    <th>المزود</th>
                    <th>الطلبات</th>
                    <th>الحالة</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($services)): ?>
                    <tr>
                        <td colspan="10" class="empty-state">
                            <i class="fas fa-th-large"></i>
                            <p>لا توجد خدمات</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($services as $service): ?>
                        <tr>
                            <td><?php echo $service['id']; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($service['name_ar']); ?></strong>
                                <br>
                                <small style="color: var(--text-muted);">
                                    <?php echo htmlspecialchars($service['name']); ?>
                                </small>
                            </td>
                            <td>
                                <span class="badge info">
                                    <?php echo htmlspecialchars($service['category'] ?? '-'); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($service['type'] ?? '-'); ?></td>
                            <td><strong><?php echo number_format($service['rate'], 2); ?> LYD</strong></td>
                            <td><?php echo number_format($service['min_quantity']); ?></td>
                            <td><?php echo number_format($service['max_quantity']); ?></td>
                            <td>
                                <span class="badge purple">
                                    <?php echo htmlspecialchars($service['provider'] ?? '-'); ?>
                                </span>
                            </td>
                            <td><?php echo number_format($service['orders_count']); ?></td>
                            <td>
                                <?php if ($service['visible']): ?>
                                    <span class="badge success">نشط</span>
                                <?php else: ?>
                                    <span class="badge danger">مخفي</span>
                                <?php endif; ?>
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
                <a href="?page=<?php echo $page - 1; ?><?php echo $platform ? '&platform=' . urlencode($platform) : ''; ?><?php echo $type ? '&type=' . urlencode($type) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">
                    <i class="fas fa-chevron-right"></i>
                </a>
            <?php endif; ?>

            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                <?php if ($i === $page): ?>
                    <span class="active"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?page=<?php echo $i; ?><?php echo $platform ? '&platform=' . urlencode($platform) : ''; ?><?php echo $type ? '&type=' . urlencode($type) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page + 1; ?><?php echo $platform ? '&platform=' . urlencode($platform) : ''; ?><?php echo $type ? '&type=' . urlencode($type) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">
                    <i class="fas fa-chevron-left"></i>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/_layout_footer.php'; ?>
