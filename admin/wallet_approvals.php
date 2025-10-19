<?php
/**
 * إدارة طلبات الإيداع - تصميم موحد
 */
require_once '../config/config.php';
require_once '../src/Utils/db.php';
require_once '../src/Utils/auth.php';

Auth::startSession();
// Ensure admin session
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: /admin/login.php');
    exit;
}

$currentPage = 'wallet_approvals';

$pageTitle = 'طلبات الإيداع';
$message = '';
$messageType = '';

// معالجة الطلبات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $transactionId = intval($_POST['transaction_id'] ?? 0);
    
    if ($transactionId && in_array($action, ['approve', 'reject'])) {
        try {
            Database::query("START TRANSACTION");
            $transaction = Database::fetchOne(
                "SELECT * FROM wallet_transactions WHERE id = ? FOR UPDATE",
                [$transactionId]
            );
            
            if (!$transaction) {
                throw new Exception('المعاملة غير موجودة');
            }
            if ($transaction['status'] !== 'pending') {
                throw new Exception('لا يمكن معالجة عملية غير معلقة');
            }
            
            if ($action === 'approve') {
                // Mark transaction approved
                Database::query(
                    "UPDATE wallet_transactions SET status = 'approved' WHERE id = ? AND status = 'pending'",
                    [$transactionId]
                );
                if (Database::connect()->affected_rows === 0) {
                    throw new Exception('تعذر اعتماد العملية');
                }

                // Safe wallet update - check if wallet exists first
                $walletExists = Database::fetchOne(
                    "SELECT id FROM wallets WHERE user_id = ? LIMIT 1",
                    [$transaction['user_id']]
                );
                
                if ($walletExists) {
                    // Update existing wallet
                    Database::query(
                        "UPDATE wallets SET 
                            balance = balance + ?,
                            total_earned = total_earned + ?
                         WHERE user_id = ?",
                        [$transaction['amount'], $transaction['amount'], $transaction['user_id']]
                    );
                } else {
                    // Create new wallet
                    Database::query(
                        "INSERT INTO wallets (user_id, balance, total_earned, created_at) 
                         VALUES (?, ?, ?, NOW())",
                        [$transaction['user_id'], $transaction['amount'], $transaction['amount']]
                    );
                }

                Database::query("COMMIT");
                $message = "تم الموافقة على طلب الإيداع بقيمة " . number_format($transaction['amount'], 2) . " LYD";
                $messageType = 'success';
            } else {
                Database::query(
                    "UPDATE wallet_transactions SET status = 'rejected' WHERE id = ? AND status = 'pending'",
                    [$transactionId]
                );
                if (Database::connect()->affected_rows === 0) {
                    throw new Exception('تعذر رفض العملية');
                }
                Database::query("COMMIT");
                $message = "تم رفض طلب الإيداع";
                $messageType = 'success';
            }
        } catch (Exception $e) {
            Database::query("ROLLBACK");
            $message = 'حدث خطأ: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// جلب البيانات
$status = $_GET['status'] ?? 'pending';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$whereClause = "wt.type = 'topup'";
$params = [];

if ($status === 'pending') {
    $whereClause .= " AND wt.status = 'pending'";
} elseif ($status === 'approved') {
    $whereClause .= " AND wt.status = 'approved'";
} elseif ($status === 'rejected') {
    $whereClause .= " AND wt.status = 'rejected'";
}

// إحصائيات
$totalPending = (int)Database::fetchColumn(
    "SELECT COUNT(*) FROM wallet_transactions WHERE type = 'topup' AND status = 'pending'",
    []
);

$totalApproved = (int)Database::fetchColumn(
    "SELECT COUNT(*) FROM wallet_transactions WHERE type = 'topup' AND status = 'approved'",
    []
);

$totalRejected = (int)Database::fetchColumn(
    "SELECT COUNT(*) FROM wallet_transactions WHERE type = 'topup' AND status = 'rejected'",
    []
);

$totalAmount = (float)Database::fetchColumn(
    "SELECT COALESCE(SUM(amount), 0) FROM wallet_transactions 
     WHERE type = 'topup' AND status = 'approved'",
    []
);

// جلب الطلبات
$totalCount = (int)Database::fetchColumn(
    "SELECT COUNT(*) FROM wallet_transactions wt WHERE {$whereClause}",
    $params
);

$requests = Database::fetchAll(
    "SELECT wt.*, u.name as user_name, u.phone as user_phone
     FROM wallet_transactions wt
     LEFT JOIN users u ON wt.user_id = u.id
     WHERE {$whereClause}
     ORDER BY wt.created_at DESC
     LIMIT {$perPage} OFFSET {$offset}",
    $params
);

$totalPages = max(1, ceil($totalCount / $perPage));

require_once '_layout_header.php';
?>

<!-- إحصائيات -->
<div class="stats-grid">
    <div class="stat-card orange">
        <div class="stat-icon orange">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">طلبات معلقة</div>
            <div class="stat-value"><?php echo number_format($totalPending); ?></div>
        </div>
    </div>

    <div class="stat-card green">
        <div class="stat-icon green">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">طلبات موافق عليها</div>
            <div class="stat-value"><?php echo number_format($totalApproved); ?></div>
        </div>
    </div>

    <div class="stat-card red">
        <div class="stat-icon red">
            <i class="fas fa-times-circle"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">طلبات مرفوضة</div>
            <div class="stat-value"><?php echo number_format($totalRejected); ?></div>
        </div>
    </div>

    <div class="stat-card purple">
        <div class="stat-icon purple">
            <i class="fas fa-dollar-sign"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">إجمالي المبالغ المودعة</div>
            <div class="stat-value"><?php echo number_format($totalAmount, 2); ?> LYD</div>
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

<!-- الفلاتر -->
<div class="filter-bar">
    <div style="display: flex; gap: 1rem; align-items: center;">
        <a href="?status=pending" class="btn <?php echo $status === 'pending' ? 'btn-primary' : 'btn-secondary'; ?>">
            <i class="fas fa-clock"></i> معلقة (<?php echo $totalPending; ?>)
        </a>
        <a href="?status=approved" class="btn <?php echo $status === 'approved' ? 'btn-success' : 'btn-secondary'; ?>">
            <i class="fas fa-check"></i> موافق عليها (<?php echo $totalApproved; ?>)
        </a>
        <a href="?status=rejected" class="btn <?php echo $status === 'rejected' ? 'btn-danger' : 'btn-secondary'; ?>">
            <i class="fas fa-times"></i> مرفوضة (<?php echo $totalRejected; ?>)
        </a>
        <a href="?status=all" class="btn <?php echo $status === 'all' ? 'btn-primary' : 'btn-secondary'; ?>">
            <i class="fas fa-list"></i> الكل
        </a>
    </div>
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
                    <th>المبلغ</th>
                    <th>المشغل</th>
                    <th>رقم المرجع</th>
                    <th>الحالة</th>
                    <th>التاريخ</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($requests)): ?>
                    <tr>
                        <td colspan="8" class="empty-state">
                            <i class="fas fa-wallet"></i>
                            <p>لا توجد طلبات</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($requests as $request): ?>
                        <tr>
                            <td><strong>#<?php echo $request['id']; ?></strong></td>
                            <td>
                                <?php echo htmlspecialchars($request['user_name'] ?? 'غير معروف'); ?>
                                <br>
                                <small style="color: var(--text-muted);">
                                    <?php echo htmlspecialchars($request['user_phone'] ?? ''); ?>
                                </small>
                            </td>
                            <td><strong><?php echo number_format($request['amount'], 2); ?> LYD</strong></td>
                            <td><?php echo htmlspecialchars($request['operator'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($request['reference'] ?? '-'); ?></td>
                            <td>
                                <?php
                                $statusClass = 'info';
                                $statusText = $request['status'];
                                
                                switch ($request['status']) {
                                    case 'approved':
                                        $statusClass = 'success';
                                        $statusText = 'موافق عليه';
                                        break;
                                    case 'pending':
                                        $statusClass = 'warning';
                                        $statusText = 'معلق';
                                        break;
                                    case 'rejected':
                                        $statusClass = 'danger';
                                        $statusText = 'مرفوض';
                                        break;
                                }
                                ?>
                                <span class="badge <?php echo $statusClass; ?>">
                                    <?php echo $statusText; ?>
                                </span>
                            </td>
                            <td><?php echo date('Y-m-d H:i', strtotime($request['created_at'])); ?></td>
                            <td>
                                <?php if ($request['status'] === 'pending'): ?>
                                    <form method="POST" style="display: inline-block; margin-left: 0.5rem;">
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="transaction_id" value="<?php echo $request['id']; ?>">
                                        <button type="submit" class="btn btn-success btn-sm" 
                                                onclick="return confirm('هل أنت متأكد من الموافقة على هذا الطلب؟')">
                                            <i class="fas fa-check"></i> موافقة
                                        </button>
                                    </form>
                                    <form method="POST" style="display: inline-block;">
                                        <input type="hidden" name="action" value="reject">
                                        <input type="hidden" name="transaction_id" value="<?php echo $request['id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm"
                                                onclick="return confirm('هل أنت متأكد من رفض هذا الطلب؟')">
                                            <i class="fas fa-times"></i> رفض
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span style="color: var(--text-muted); font-size: 0.875rem;">
                                        تمت المعالجة
                                    </span>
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
                <a href="?status=<?php echo $status; ?>&page=<?php echo $page - 1; ?>">
                    <i class="fas fa-chevron-right"></i>
                </a>
            <?php endif; ?>

            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                <?php if ($i === $page): ?>
                    <span class="active"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?status=<?php echo $status; ?>&page=<?php echo $i; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="?status=<?php echo $status; ?>&page=<?php echo $page + 1; ?>">
                    <i class="fas fa-chevron-left"></i>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once '_layout_footer.php'; ?>
