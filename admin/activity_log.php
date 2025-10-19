<?php
/**
 * سجل النشاطات - تتبع جميع الأنشطة في لوحة التحكم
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

$pageTitle = 'سجل النشاطات';

// الفلاتر
$action = $_GET['action'] ?? '';
$userId = $_GET['user_id'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;
$offset = ($page - 1) * $perPage;

// بناء WHERE clause
$whereConditions = ["1=1"];
$params = [];

if (!empty($action)) {
    $whereConditions[] = "action = ?";
    $params[] = $action;
}

if (!empty($userId)) {
    $whereConditions[] = "user_id = ?";
    $params[] = $userId;
}

if (!empty($dateFrom)) {
    $whereConditions[] = "DATE(created_at) >= ?";
    $params[] = $dateFrom;
}

if (!empty($dateTo)) {
    $whereConditions[] = "DATE(created_at) <= ?";
    $params[] = $dateTo;
}

$whereClause = implode(' AND ', $whereConditions);

try {
    // إحصائيات
    $totalLogs = (int)Database::fetchColumn(
        "SELECT COUNT(*) FROM activity_log WHERE {$whereClause}",
        $params
    ) ?: 0;
    
    $todayLogs = (int)Database::fetchColumn(
        "SELECT COUNT(*) FROM activity_log WHERE DATE(created_at) = CURDATE()",
        []
    ) ?: 0;
    
    // أنواع الأنشطة
    $actionTypes = Database::fetchAll(
        "SELECT DISTINCT action FROM activity_log ORDER BY action",
        []
    ) ?: [];
    
    // جلب السجلات
    $logs = Database::fetchAll(
        "SELECT al.*, u.name as user_name, u.phone
         FROM activity_log al
         LEFT JOIN users u ON al.user_id = u.id
         WHERE {$whereClause}
         ORDER BY al.created_at DESC
         LIMIT {$perPage} OFFSET {$offset}",
        $params
    ) ?: [];
    
    $totalPages = max(1, ceil($totalLogs / $perPage));
    
} catch (Exception $e) {
    error_log("Error in activity_log.php: " . $e->getMessage());
    $totalLogs = 0;
    $todayLogs = 0;
    $actionTypes = [];
    $logs = [];
    $totalPages = 1;
}

require_once __DIR__ . '/_layout_header.php';
?>

<!-- إحصائيات -->
<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon blue">
            <i class="fas fa-list"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">إجمالي السجلات</div>
            <div class="stat-value"><?php echo number_format($totalLogs); ?></div>
        </div>
    </div>

    <div class="stat-card green">
        <div class="stat-icon green">
            <i class="fas fa-calendar-day"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">نشاطات اليوم</div>
            <div class="stat-value"><?php echo number_format($todayLogs); ?></div>
        </div>
    </div>

    <div class="stat-card purple">
        <div class="stat-icon purple">
            <i class="fas fa-filter"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">نتائج الفلترة</div>
            <div class="stat-value"><?php echo number_format($totalLogs); ?></div>
        </div>
    </div>
</div>

<!-- الفلاتر -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <i class="fas fa-filter"></i>
            فلترة السجلات
        </h2>
    </div>
    <div style="padding: 1.5rem;">
        <form method="GET" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
            <div>
                <label style="display: block; font-weight: 600; margin-bottom: 0.5rem;">نوع النشاط</label>
                <select name="action" class="form-control">
                    <option value="">الكل</option>
                    <?php foreach ($actionTypes as $type): ?>
                        <option value="<?php echo htmlspecialchars($type['action']); ?>" 
                                <?php echo $action === $type['action'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($type['action']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label style="display: block; font-weight: 600; margin-bottom: 0.5rem;">من تاريخ</label>
                <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($dateFrom); ?>">
            </div>

            <div>
                <label style="display: block; font-weight: 600; margin-bottom: 0.5rem;">إلى تاريخ</label>
                <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($dateTo); ?>">
            </div>

            <div style="display: flex; align-items: flex-end; gap: 0.5rem;">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> بحث
                </button>
                <?php if ($action || $dateFrom || $dateTo): ?>
                    <a href="/admin/activity_log.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> إلغاء
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- السجلات -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <i class="fas fa-history"></i>
            سجل النشاطات
        </h2>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>التاريخ والوقت</th>
                    <th>المستخدم</th>
                    <th>النشاط</th>
                    <th>التفاصيل</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="5" class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>لا توجد سجلات</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td>
                                <strong><?php echo date('Y-m-d', strtotime($log['created_at'])); ?></strong>
                                <br>
                                <small style="color: var(--text-muted);">
                                    <?php echo date('H:i:s', strtotime($log['created_at'])); ?>
                                </small>
                            </td>
                            <td>
                                <?php if ($log['user_name']): ?>
                                    <strong><?php echo htmlspecialchars($log['user_name']); ?></strong>
                                    <br>
                                    <small style="color: var(--text-muted);">
                                        <?php echo htmlspecialchars($log['phone']); ?>
                                    </small>
                                <?php else: ?>
                                    <span style="color: var(--text-muted);">مستخدم محذوف</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge info">
                                    <?php echo htmlspecialchars($log['action']); ?>
                                </span>
                            </td>
                            <td>
                                <small><?php echo htmlspecialchars($log['details'] ?? '-'); ?></small>
                            </td>
                            <td>
                                <small style="color: var(--text-muted);">
                                    <?php echo htmlspecialchars($log['ip_address'] ?? '-'); ?>
                                </small>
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
                <a href="?page=<?php echo $page - 1; ?><?php echo $action ? '&action=' . urlencode($action) : ''; ?><?php echo $dateFrom ? '&date_from=' . urlencode($dateFrom) : ''; ?><?php echo $dateTo ? '&date_to=' . urlencode($dateTo) : ''; ?>">
                    <i class="fas fa-chevron-right"></i>
                </a>
            <?php endif; ?>

            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                <?php if ($i === $page): ?>
                    <span class="active"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?page=<?php echo $i; ?><?php echo $action ? '&action=' . urlencode($action) : ''; ?><?php echo $dateFrom ? '&date_from=' . urlencode($dateFrom) : ''; ?><?php echo $dateTo ? '&date_to=' . urlencode($dateTo) : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page + 1; ?><?php echo $action ? '&action=' . urlencode($action) : ''; ?><?php echo $dateFrom ? '&date_from=' . urlencode($dateFrom) : ''; ?><?php echo $dateTo ? '&date_to=' . urlencode($dateTo) : ''; ?>">
                    <i class="fas fa-chevron-left"></i>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<style>
.form-control {
    width: 100%;
    padding: 0.5rem;
    border: 1px solid var(--border);
    border-radius: 0.5rem;
    font-size: 0.875rem;
}

.form-control:focus {
    outline: none;
    border-color: var(--primary);
}
</style>

<?php require_once __DIR__ . '/_layout_footer.php'; ?>
