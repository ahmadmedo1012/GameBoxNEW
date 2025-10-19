<?php
/**
 * لوحة التحكم المحسّنة - تصميم احترافي مع رسوم بيانية
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Utils/auth.php';
require_once __DIR__ . '/../src/Utils/db.php';

Auth::startSession();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: /admin/login.php');
    exit;
}

$pageTitle = 'لوحة التحكم';
$adminUser = $_SESSION['admin_user'] ?? 'admin';

// جلب الإحصائيات
try {
    // طلبات اليوم
    $ordersToday = (int)Database::fetchColumn(
        "SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()",
        []
    ) ?? 0;
    
    // إيرادات اليوم
    $revenueToday = (float)Database::fetchColumn(
        "SELECT COALESCE(SUM(price_lyd), 0) FROM orders 
         WHERE DATE(created_at) = CURDATE() 
         AND status IN ('processing', 'completed', 'partial')",
        []
    ) ?? 0;
    
    // إجمالي المستخدمين
    $totalUsers = (int)Database::fetchColumn(
        "SELECT COUNT(*) FROM users",
        []
    ) ?? 0;
    
    // طلبات معلقة
    $pendingOrders = (int)Database::fetchColumn(
        "SELECT COUNT(*) FROM orders WHERE status = 'pending'",
        []
    ) ?? 0;
    
    // طلبات الإيداع المعلقة
    $pendingTopups = (int)Database::fetchColumn(
        "SELECT COUNT(*) FROM wallet_transactions 
         WHERE type = 'topup' AND status = 'pending'",
        []
    ) ?? 0;
    
    // إجمالي الأرصدة
    $totalBalance = (float)Database::fetchColumn(
        "SELECT COALESCE(SUM(balance), 0) FROM wallets",
        []
    ) ?? 0;
    
    // إحصائيات آخر 7 أيام للرسم البياني
    $last7Days = Database::fetchAll(
        "SELECT 
            DATE(created_at) as date,
            COUNT(*) as orders_count,
            SUM(CASE WHEN status IN ('completed', 'partial') THEN price_lyd ELSE 0 END) as revenue
         FROM orders 
         WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
         GROUP BY DATE(created_at)
         ORDER BY date ASC",
        []
    ) ?? [];
    
    // إحصائيات حسب الحالة (للرسم الدائري)
    $ordersByStatus = Database::fetchAll(
        "SELECT status, COUNT(*) as count
         FROM orders
         WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
         GROUP BY status",
        []
    ) ?? [];
    
    // أكثر الخدمات طلباً
    $topServices = Database::fetchAll(
        "SELECT s.name, COUNT(o.id) as order_count
         FROM orders o
         JOIN services_cache s ON o.service_id = s.id
         WHERE o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
         GROUP BY o.service_id
         ORDER BY order_count DESC
         LIMIT 5",
        []
    ) ?? [];
    
    // آخر 10 طلبات
    $recentOrders = Database::fetchAll(
        "SELECT o.id, o.service_id, o.quantity, o.status, o.price_lyd, o.created_at,
                u.name as user_name, u.phone as user_phone
         FROM orders o
         LEFT JOIN users u ON o.user_id = u.id
         ORDER BY o.created_at DESC
         LIMIT 10",
        []
    ) ?? [];
    
    // تسجيلات المستخدمين الجدد (آخر 7 أيام)
    $userRegistrations = Database::fetchAll(
        "SELECT DATE(created_at) as date, COUNT(*) as count
         FROM users
         WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
         GROUP BY DATE(created_at)
         ORDER BY date ASC",
        []
    ) ?? [];
    
    // الطلبات الناجحة vs الفاشلة (آخر 7 أيام)
    $successRateDaily = Database::fetchAll(
        "SELECT 
            DATE(created_at) as date,
            SUM(CASE WHEN status IN ('completed', 'partial') THEN 1 ELSE 0 END) as successful,
            SUM(CASE WHEN status IN ('cancelled', 'refunded', 'failed') THEN 1 ELSE 0 END) as failed
         FROM orders
         WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
         GROUP BY DATE(created_at)
         ORDER BY date ASC",
        []
    ) ?? [];
    
} catch (Exception $e) {
    $ordersToday = 0;
    $revenueToday = 0;
    $totalUsers = 0;
    $pendingOrders = 0;
    $pendingTopups = 0;
    $totalBalance = 0;
    $last7Days = [];
    $ordersByStatus = [];
    $topServices = [];
    $recentOrders = [];
    $userRegistrations = [];
    $successRateDaily = [];
}

// تحويل البيانات لـ Chart.js
$chartDates = [];
$chartOrders = [];
$chartRevenue = [];
$chartUsers = [];
$chartSuccessful = [];
$chartFailed = [];

// ضمان 7 أيام كاملة
$datesLast7Days = [];
for ($i = 6; $i >= 0; $i--) {
    $datesLast7Days[] = date('Y-m-d', strtotime("-$i days"));
}

foreach ($datesLast7Days as $date) {
    $chartDates[] = date('d/m', strtotime($date));
    
    // Orders
    $dayOrders = array_filter($last7Days, fn($d) => $d['date'] === $date);
    $dayOrders = reset($dayOrders);
    $chartOrders[] = $dayOrders ? (int)$dayOrders['orders_count'] : 0;
    $chartRevenue[] = $dayOrders ? round((float)$dayOrders['revenue'], 2) : 0;
    
    // Users
    $dayUsers = array_filter($userRegistrations, fn($d) => $d['date'] === $date);
    $dayUsers = reset($dayUsers);
    $chartUsers[] = $dayUsers ? (int)$dayUsers['count'] : 0;
    
    // Success Rate
    $daySuccess = array_filter($successRateDaily, fn($d) => $d['date'] === $date);
    $daySuccess = reset($daySuccess);
    $chartSuccessful[] = $daySuccess ? (int)$daySuccess['successful'] : 0;
    $chartFailed[] = $daySuccess ? (int)$daySuccess['failed'] : 0;
}

// بيانات الرسم الدائري
$statusLabels = [];
$statusData = [];
$statusColors = [];

$statusTranslations = [
    'pending' => 'معلق',
    'processing' => 'قيد المعالجة',
    'completed' => 'مكتمل',
    'partial' => 'جزئي',
    'cancelled' => 'ملغي'
];

$statusColorMap = [
    'pending' => '#f59e0b',
    'processing' => '#3b82f6',
    'completed' => '#10b981',
    'partial' => '#8b5cf6',
    'cancelled' => '#ef4444'
];

foreach ($ordersByStatus as $status) {
    $statusLabels[] = $statusTranslations[$status['status']] ?? $status['status'];
    $statusData[] = $status['count'];
    $statusColors[] = $statusColorMap[$status['status']] ?? '#64748b';
}

require_once __DIR__ . '/_layout_header.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<style>
    .charts-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .chart-container {
        position: relative;
        height: 300px;
        padding: 1rem;
    }
    
    .quick-actions {
        display: grid;
        gap: 1rem;
    }
    
    .quick-action-btn {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1rem;
        background: var(--card);
        border: 1px solid var(--border);
        border-radius: 12px;
        text-decoration: none;
        color: var(--text);
        transition: all 0.2s;
    }
    
    .quick-action-btn:hover {
        box-shadow: var(--shadow-lg);
        transform: translateY(-2px);
        border-color: var(--primary);
    }
    
    .quick-action-icon {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
    }
    
    .page-header {
        margin-bottom: 2rem;
    }
    
    .page-header h1 {
        font-size: 2rem;
        font-weight: 700;
        color: var(--text);
        margin-bottom: 0.5rem;
    }
    
    .subtitle {
        color: var(--text-muted);
        font-size: 1rem;
    }
    
    @media (max-width: 768px) {
        .charts-grid {
            grid-template-columns: 1fr;
        }
        
        .chart-container {
            height: 250px;
        }
    }
</style>

    <main class="admin-content">
        <div class="page-header">
            <h1>لوحة التحكم</h1>
            <p class="subtitle">نظرة عامة شاملة على إحصائيات النظام</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="stat-icon blue">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">طلبات اليوم</div>
                    <div class="stat-value"><?php echo number_format($ordersToday); ?></div>
                </div>
            </div>

            <div class="stat-card green">
                <div class="stat-icon green">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">إيرادات اليوم</div>
                    <div class="stat-value"><?php echo number_format($revenueToday, 2); ?> LYD</div>
                </div>
            </div>

            <div class="stat-card purple">
                <div class="stat-icon purple">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">إجمالي المستخدمين</div>
                    <div class="stat-value"><?php echo number_format($totalUsers); ?></div>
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

            <div class="stat-card red">
                <div class="stat-icon red">
                    <i class="fas fa-wallet"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">إيداعات معلقة</div>
                    <div class="stat-value"><?php echo number_format($pendingTopups); ?></div>
                </div>
            </div>

            <div class="stat-card info">
                <div class="stat-icon info">
                    <i class="fas fa-coins"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">إجمالي الأرصدة</div>
                    <div class="stat-value"><?php echo number_format($totalBalance, 2); ?> LYD</div>
                </div>
            </div>
        </div>

        <!-- Charts -->
        <div class="charts-grid">
            <!-- Line Chart -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">إحصائيات آخر 7 أيام</h2>
                </div>
                <div class="chart-container">
                    <canvas id="lineChart"></canvas>
                </div>
            </div>

            <!-- Pie Chart -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">الطلبات حسب الحالة</h2>
                </div>
                <div class="chart-container">
                    <canvas id="pieChart"></canvas>
                </div>
            </div>
        </div>

        <!-- New Charts Row -->
        <div class="charts-grid">
            <!-- User Registrations Chart -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">المستخدمين الجدد (آخر 7 أيام)</h2>
                </div>
                <div class="chart-container">
                    <canvas id="usersChart"></canvas>
                </div>
            </div>

            <!-- Success Rate Chart -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">معدل النجاح vs الفشل</h2>
                </div>
                <div class="chart-container">
                    <canvas id="successRateChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Recent Orders & Quick Actions -->
        <div class="charts-grid">
            <!-- Recent Orders -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">آخر الطلبات</h2>
                    <a href="/admin/orders.php" class="btn btn-primary">عرض الكل</a>
                </div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>رقم الطلب</th>
                                <th>العميل</th>
                                <th>الكمية</th>
                                <th>المبلغ</th>
                                <th>الحالة</th>
                                <th>التاريخ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentOrders)): ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                        لا توجد طلبات حالياً
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentOrders as $order): ?>
                                    <tr>
                                        <td>#<?php echo $order['id']; ?></td>
                                        <td><?php echo htmlspecialchars($order['user_name'] ?? 'غير معروف'); ?></td>
                                        <td><?php echo number_format($order['quantity']); ?></td>
                                        <td><?php echo number_format($order['price_lyd'], 2); ?> LYD</td>
                                        <td>
                                            <?php
                                            $statusClass = 'info';
                                            $statusText = $order['status'];
                                            
                                            if ($order['status'] === 'completed') {
                                                $statusClass = 'success';
                                                $statusText = 'مكتمل';
                                            } elseif ($order['status'] === 'pending') {
                                                $statusClass = 'warning';
                                                $statusText = 'معلق';
                                            } elseif ($order['status'] === 'processing') {
                                                $statusClass = 'info';
                                                $statusText = 'قيد المعالجة';
                                            } elseif ($order['status'] === 'cancelled') {
                                                $statusClass = 'danger';
                                                $statusText = 'ملغي';
                                            } elseif ($order['status'] === 'partial') {
                                                $statusClass = 'purple';
                                                $statusText = 'جزئي';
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

            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">إجراءات سريعة</h2>
                </div>
                <div class="quick-actions">
                    <a href="/admin/wallet_approvals.php" class="quick-action-btn">
                        <div class="quick-action-icon green" style="background: #d1fae5; color: #10b981;">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div>
                            <div style="font-weight: 600;">الموافقة على الإيداعات</div>
                            <div style="font-size: 0.875rem; color: var(--text-muted);"><?php echo $pendingTopups; ?> معلق</div>
                        </div>
                    </a>

                    <a href="/admin/orders.php?status=pending" class="quick-action-btn">
                        <div class="quick-action-icon orange" style="background: #fed7aa; color: #f59e0b;">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div>
                            <div style="font-weight: 600;">الطلبات المعلقة</div>
                            <div style="font-size: 0.875rem; color: var(--text-muted);"><?php echo $pendingOrders; ?> طلب</div>
                        </div>
                    </a>

                    <a href="/admin/sync.php" class="quick-action-btn">
                        <div class="quick-action-icon blue" style="background: #dbeafe; color: #2563eb;">
                            <i class="fas fa-sync"></i>
                        </div>
                        <div>
                            <div style="font-weight: 600;">مزامنة الخدمات</div>
                            <div style="font-size: 0.875rem; color: var(--text-muted);">تحديث</div>
                        </div>
                    </a>

                    <a href="/admin/users.php" class="quick-action-btn">
                        <div class="quick-action-icon purple" style="background: #ede9fe; color: #8b5cf6;">
                            <i class="fas fa-users"></i>
                        </div>
                        <div>
                            <div style="font-weight: 600;">إدارة المستخدمين</div>
                            <div style="font-size: 0.875rem; color: var(--text-muted);"><?php echo $totalUsers; ?> مستخدم</div>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Line Chart - آخر 7 أيام
        const lineCtx = document.getElementById('lineChart').getContext('2d');
        new Chart(lineCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chartDates); ?>,
                datasets: [{
                    label: 'الطلبات',
                    data: <?php echo json_encode($chartOrders); ?>,
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37, 99, 235, 0.1)',
                    tension: 0.4,
                    fill: true
                }, {
                    label: 'الإيرادات (LYD)',
                    data: <?php echo json_encode($chartRevenue); ?>,
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Pie Chart - الطلبات حسب الحالة
        const pieCtx = document.getElementById('pieChart').getContext('2d');
        new Chart(pieCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($statusLabels); ?>,
                datasets: [{
                    data: <?php echo json_encode($statusData); ?>,
                    backgroundColor: <?php echo json_encode($statusColors); ?>,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom'
                    }
                }
            }
        });

        // Users Chart - المستخدمين الجدد
        const usersCtx = document.getElementById('usersChart').getContext('2d');
        new Chart(usersCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($chartDates); ?>,
                datasets: [{
                    label: 'مستخدمين جدد',
                    data: <?php echo json_encode($chartUsers); ?>,
                    backgroundColor: 'rgba(139, 92, 246, 0.7)',
                    borderColor: '#8b5cf6',
                    borderWidth: 2,
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });

        // Success Rate Chart - معدل النجاح vs الفشل
        const successCtx = document.getElementById('successRateChart').getContext('2d');
        new Chart(successCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chartDates); ?>,
                datasets: [{
                    label: 'طلبات ناجحة',
                    data: <?php echo json_encode($chartSuccessful); ?>,
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.2)',
                    tension: 0.4,
                    fill: true,
                    borderWidth: 3
                }, {
                    label: 'طلبات فاشلة',
                    data: <?php echo json_encode($chartFailed); ?>,
                    borderColor: '#ef4444',
                    backgroundColor: 'rgba(239, 68, 68, 0.2)',
                    tension: 0.4,
                    fill: true,
                    borderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    </script>

<?php require_once __DIR__ . '/_layout_footer.php'; ?>
