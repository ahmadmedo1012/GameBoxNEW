<?php
/**
 * إدارة المستخدمين - تصميم موحد
 */
require_once '../config/config.php';
require_once '../src/Utils/auth.php';
require_once '../src/Utils/db.php';

Auth::startSession();

$pageTitle = 'إدارة المستخدمين';
$message = '';
$messageType = '';

// معالجة الإجراءات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = (int)($_POST['user_id'] ?? 0);
    
    try {
        if ($action === 'update_balance') {
            $amount = (float)($_POST['amount'] ?? 0);
            $type = $_POST['type'] ?? 'add';
            
            if ($userId > 0 && $amount > 0) {
                $currentBalance = Database::fetchColumn(
                    "SELECT balance FROM wallets WHERE user_id = ?",
                    [$userId]
                );
                
                if ($currentBalance === null) {
                    Database::query(
                        "INSERT INTO wallets (user_id, balance) VALUES (?, ?)",
                        [$userId, 0]
                    );
                    $currentBalance = 0;
                }
                
                $newBalance = $type === 'add' ? 
                    $currentBalance + $amount : 
                    $currentBalance - $amount;
                
                Database::query(
                    "UPDATE wallets SET balance = ? WHERE user_id = ?",
                    [$newBalance, $userId]
                );
                
                Database::query(
                    "INSERT INTO wallet_transactions (user_id, type, amount, status) 
                     VALUES (?, ?, ?, 'approved')",
                    [
                        $userId,
                        $type === 'add' ? 'topup' : 'deduct',
                        $amount
                    ]
                );
                
                $message = 'تم تحديث الرصيد بنجاح';
                $messageType = 'success';
            }
        }
    } catch (Exception $e) {
        $message = 'حدث خطأ: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// جلب البيانات
$search = $_GET['search'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$whereClause = "1=1";
$params = [];

if (!empty($search)) {
    $whereClause .= " AND (u.name LIKE ? OR u.phone LIKE ?)";
    $searchTerm = "%{$search}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

// إحصائيات
$totalUsers = (int)Database::fetchColumn("SELECT COUNT(*) FROM users", []);
$totalBalance = (float)Database::fetchColumn("SELECT COALESCE(SUM(balance), 0) FROM wallets", []);
$activeToday = (int)Database::fetchColumn(
    "SELECT COUNT(DISTINCT user_id) FROM orders WHERE DATE(created_at) = CURDATE()",
    []
);

// جلب المستخدمين
$totalCount = (int)Database::fetchColumn(
    "SELECT COUNT(*) FROM users u WHERE {$whereClause}",
    $params
);

$users = Database::fetchAll(
    "SELECT u.id, u.name, u.phone, u.created_at,
            COALESCE(w.balance, 0) as balance,
            COUNT(DISTINCT o.id) as total_orders,
            COALESCE(SUM(o.price_lyd), 0) as total_spent
     FROM users u
     LEFT JOIN wallets w ON u.id = w.user_id
     LEFT JOIN orders o ON u.id = o.user_id
     WHERE {$whereClause}
     GROUP BY u.id
     ORDER BY u.created_at DESC
     LIMIT {$perPage} OFFSET {$offset}",
    $params
);

$totalPages = max(1, ceil($totalCount / $perPage));

// تضمين Header
require_once '_layout_header.php';
?>

<!-- إحصائيات -->
<div class="stats-grid">
    <div class="stat-card purple">
        <div class="stat-icon purple">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">إجمالي المستخدمين</div>
            <div class="stat-value"><?php echo number_format($totalUsers); ?></div>
        </div>
    </div>

    <div class="stat-card green">
        <div class="stat-icon green">
            <i class="fas fa-coins"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">إجمالي الأرصدة</div>
            <div class="stat-value"><?php echo number_format($totalBalance, 2); ?> LYD</div>
        </div>
    </div>

    <div class="stat-card blue">
        <div class="stat-icon blue">
            <i class="fas fa-user-check"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">نشط اليوم</div>
            <div class="stat-value"><?php echo number_format($activeToday); ?></div>
        </div>
    </div>
</div>

<!-- رسالة -->
<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?>">
        <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<!-- شريط البحث -->
<div class="filter-bar">
    <form method="GET" style="display: flex; gap: 1rem; flex: 1;">
        <input type="text" 
               name="search" 
               class="form-control" 
               placeholder="بحث بالاسم أو رقم الهاتف..."
               value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-search"></i> بحث
        </button>
        <?php if ($search): ?>
            <a href="/admin/users.php" class="btn btn-secondary">
                <i class="fas fa-times"></i> إلغاء
            </a>
        <?php endif; ?>
    </form>
</div>

<!-- جدول المستخدمين -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">قائمة المستخدمين (<?php echo number_format($totalCount); ?>)</h2>
    </div>
    
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>الاسم</th>
                    <th>الهاتف</th>
                    <th>الرصيد</th>
                    <th>الطلبات</th>
                    <th>الإنفاق</th>
                    <th>تاريخ التسجيل</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="8" class="empty-state">
                            <i class="fas fa-users"></i>
                            <p>لا توجد مستخدمين</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo htmlspecialchars($user['name']); ?></td>
                            <td><?php echo htmlspecialchars($user['phone']); ?></td>
                            <td>
                                <strong><?php echo number_format($user['balance'], 2); ?> LYD</strong>
                            </td>
                            <td><?php echo number_format($user['total_orders']); ?></td>
                            <td><?php echo number_format($user['total_spent'], 2); ?> LYD</td>
                            <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                            <td>
                                <button onclick="openBalanceModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['name']); ?>', <?php echo $user['balance']; ?>)" 
                                        class="btn btn-primary btn-sm">
                                    <i class="fas fa-wallet"></i> تعديل الرصيد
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
                <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">
                    <i class="fas fa-chevron-right"></i>
                </a>
            <?php endif; ?>

            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                <?php if ($i === $page): ?>
                    <span class="active"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">
                    <i class="fas fa-chevron-left"></i>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Modal تعديل الرصيد -->
<div id="balanceModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">تعديل رصيد المستخدم</h3>
            <button class="modal-close" onclick="closeBalanceModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form method="POST" id="balanceForm">
            <input type="hidden" name="action" value="update_balance">
            <input type="hidden" name="user_id" id="modalUserId">
            
            <div class="form-group">
                <label class="form-label">المستخدم:</label>
                <div style="padding: 0.625rem; background: var(--bg); border-radius: 8px;">
                    <strong id="modalUserName"></strong>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">الرصيد الحالي:</label>
                <div style="padding: 0.625rem; background: var(--bg); border-radius: 8px;">
                    <strong id="modalCurrentBalance"></strong> LYD
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">نوع العملية:</label>
                <select name="type" class="form-control" required>
                    <option value="add">إضافة رصيد</option>
                    <option value="deduct">خصم رصيد</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">المبلغ (LYD):</label>
                <input type="number" 
                       name="amount" 
                       class="form-control" 
                       step="0.01" 
                       min="0.01" 
                       required>
            </div>

            <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                <button type="submit" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-check"></i> تأكيد
                </button>
                <button type="button" class="btn btn-secondary" style="flex: 1;" onclick="closeBalanceModal()">
                    <i class="fas fa-times"></i> إلغاء
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openBalanceModal(userId, userName, currentBalance) {
    document.getElementById('modalUserId').value = userId;
    document.getElementById('modalUserName').textContent = userName;
    document.getElementById('modalCurrentBalance').textContent = currentBalance.toFixed(2);
    document.getElementById('balanceModal').classList.add('show');
}

function closeBalanceModal() {
    document.getElementById('balanceModal').classList.remove('show');
    document.getElementById('balanceForm').reset();
}

// إغلاق عند الضغط خارج Modal
document.getElementById('balanceModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeBalanceModal();
    }
});
</script>

<?php require_once '_layout_footer.php'; ?>
