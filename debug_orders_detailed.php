<?php
/**
 * Debug Orders - فحص شامل لمشكلة الطلبات
 */

require_once __DIR__ . '/config/config.php';
require_once BASE_PATH . '/src/Utils/db.php';
require_once BASE_PATH . '/src/Utils/auth.php';

Auth::startSession();
$user = Auth::currentUser();

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>فحص شامل - الطلبات</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; padding: 20px; background: #f5f7fa; line-height: 1.6; }
        .container { max-width: 1400px; margin: 0 auto; }
        h1 { color: #2c3e50; margin-bottom: 30px; font-size: 2rem; }
        h2 { color: #34495e; margin: 30px 0 15px; padding: 10px; background: #ecf0f1; border-left: 4px solid #3498db; }
        .section { background: white; padding: 25px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .info { background: #e3f2fd; padding: 15px; border-radius: 6px; margin: 15px 0; border-left: 4px solid #2196f3; }
        .success { background: #e8f5e9; padding: 15px; border-radius: 6px; margin: 15px 0; border-left: 4px solid #4caf50; }
        .error { background: #ffebee; padding: 15px; border-radius: 6px; margin: 15px 0; border-left: 4px solid #f44336; }
        .warning { background: #fff3e0; padding: 15px; border-radius: 6px; margin: 15px 0; border-left: 4px solid #ff9800; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th { background: #3498db; color: white; padding: 12px; text-align: right; font-weight: 600; }
        td { padding: 10px; border-bottom: 1px solid #ecf0f1; }
        tr:hover { background: #f8f9fa; }
        code { background: #263238; color: #aed581; padding: 2px 6px; border-radius: 3px; font-family: 'Courier New', monospace; }
        pre { background: #263238; color: #aed581; padding: 15px; border-radius: 6px; overflow-x: auto; margin: 10px 0; }
        .query-box { background: #1e1e1e; color: #d4d4d4; padding: 20px; border-radius: 8px; margin: 15px 0; font-family: 'Courier New', monospace; font-size: 14px; overflow-x: auto; }
        .btn { display: inline-block; padding: 10px 20px; background: #3498db; color: white; text-decoration: none; border-radius: 6px; margin: 5px; transition: all 0.3s; }
        .btn:hover { background: #2980b9; transform: translateY(-2px); }
        .label { display: inline-block; padding: 4px 8px; border-radius: 4px; font-size: 0.85rem; font-weight: 600; }
        .label-primary { background: #e3f2fd; color: #1976d2; }
        .label-success { background: #e8f5e9; color: #388e3c; }
        .label-danger { background: #ffebee; color: #d32f2f; }
        .label-warning { background: #fff3e0; color: #f57c00; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 فحص شامل لمشكلة الطلبات</h1>
        
        <?php
        // ============================================
        // 1. Session & Authentication Check
        // ============================================
        echo '<div class="section">';
        echo '<h2>1️⃣ فحص الجلسة والمصادقة</h2>';
        
        if (!$user) {
            echo '<div class="error"><strong>⚠️ خطأ:</strong> المستخدم غير مسجل دخول!</div>';
            echo '<p><a href="/auth/login.php" class="btn">تسجيل الدخول</a></p>';
            echo '</div></body></html>';
            exit;
        }
        
        echo '<div class="success">';
        echo '<strong>✅ المستخدم مسجل دخول</strong><br>';
        echo '<span class="label label-primary">User ID: ' . $user['id'] . '</span> ';
        echo '<span class="label label-success">Name: ' . htmlspecialchars($user['name']) . '</span> ';
        echo '<span class="label label-primary">Email: ' . htmlspecialchars($user['email']) . '</span>';
        echo '</div>';
        
        echo '<pre>';
        echo 'Session Data:' . "\n";
        echo 'user_id: ' . ($_SESSION['user_id'] ?? 'NOT SET') . "\n";
        echo 'user_logged_in: ' . (($_SESSION['user_logged_in'] ?? false) ? 'true' : 'false') . "\n";
        echo '</pre>';
        
        echo '</div>';
        
        $userId = $user['id'];
        
        // ============================================
        // 2. Database Connection Check
        // ============================================
        echo '<div class="section">';
        echo '<h2>2️⃣ فحص اتصال قاعدة البيانات</h2>';
        
        try {
            $testQuery = Database::fetchOne("SELECT 1 as test");
            echo '<div class="success">✅ الاتصال بقاعدة البيانات يعمل بشكل صحيح</div>';
        } catch (Exception $e) {
            echo '<div class="error">❌ خطأ في الاتصال: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
        
        echo '</div>';
        
        // ============================================
        // 3. Orders Table Structure
        // ============================================
        echo '<div class="section">';
        echo '<h2>3️⃣ بنية جدول الطلبات</h2>';
        
        try {
            $columns = Database::query("DESCRIBE orders");
            echo '<table>';
            echo '<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>';
            foreach ($columns as $col) {
                echo '<tr>';
                echo '<td><code>' . $col['Field'] . '</code></td>';
                echo '<td>' . $col['Type'] . '</td>';
                echo '<td>' . $col['Null'] . '</td>';
                echo '<td>' . $col['Key'] . '</td>';
                echo '<td>' . ($col['Default'] ?? 'NULL') . '</td>';
                echo '</tr>';
            }
            echo '</table>';
        } catch (Exception $e) {
            echo '<div class="error">❌ خطأ: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
        
        echo '</div>';
        
        // ============================================
        // 4. Total Orders in Database
        // ============================================
        echo '<div class="section">';
        echo '<h2>4️⃣ إحصائيات الطلبات في قاعدة البيانات</h2>';
        
        try {
            $totalOrders = (int)Database::fetchColumn("SELECT COUNT(*) FROM orders");
            $ordersWithUser = (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE user_id IS NOT NULL");
            $ordersWithoutUser = (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE user_id IS NULL");
            
            echo '<div class="info">';
            echo '<h3>📊 الإحصائيات العامة:</h3>';
            echo '<p><strong>إجمالي الطلبات:</strong> <span class="label label-primary">' . $totalOrders . '</span></p>';
            echo '<p><strong>طلبات مع user_id:</strong> <span class="label label-success">' . $ordersWithUser . '</span></p>';
            echo '<p><strong>طلبات بدون user_id (NULL):</strong> <span class="label label-warning">' . $ordersWithoutUser . '</span></p>';
            echo '</div>';
            
            // Orders by status
            $statuses = ['pending', 'processing', 'completed', 'partial', 'cancelled', 'failed'];
            echo '<h3>📈 حسب الحالة:</h3>';
            echo '<table>';
            echo '<tr><th>الحالة</th><th>العدد</th></tr>';
            foreach ($statuses as $status) {
                $count = (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE status = ?", [$status]);
                echo '<tr><td>' . $status . '</td><td>' . $count . '</td></tr>';
            }
            echo '</table>';
            
        } catch (Exception $e) {
            echo '<div class="error">❌ خطأ: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
        
        echo '</div>';
        
        // ============================================
        // 5. Orders for CURRENT USER
        // ============================================
        echo '<div class="section">';
        echo '<h2>5️⃣ طلبات المستخدم الحالي (User ID: ' . $userId . ')</h2>';
        
        try {
            // Test 1: Exact match
            $exactMatch = (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE user_id = ?", [$userId]);
            echo '<div class="info">';
            echo '<strong>🔍 البحث عن: user_id = ' . $userId . '</strong><br>';
            echo '<span class="label label-primary">النتيجة: ' . $exactMatch . ' طلب</span>';
            echo '</div>';
            
            // Test 2: NULL check
            $nullOrders = (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE user_id IS NULL");
            echo '<div class="warning">';
            echo '<strong>🔍 الطلبات بدون user_id (NULL):</strong><br>';
            echo '<span class="label label-warning">النتيجة: ' . $nullOrders . ' طلب</span>';
            echo '</div>';
            
            // Test 3: Combined (as in orders.php)
            $combined = (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE user_id = ? OR user_id IS NULL", [$userId]);
            echo '<div class="info">';
            echo '<strong>🔍 البحث المُدمج: user_id = ' . $userId . ' OR user_id IS NULL</strong><br>';
            echo '<span class="label label-primary">النتيجة: ' . $combined . ' طلب</span>';
            echo '</div>';
            
            echo '<div class="query-box">';
            echo '-- الاستعلام المستخدم في orders.php<br>';
            echo 'SELECT COUNT(*) FROM orders<br>';
            echo 'WHERE (user_id = ' . $userId . ' OR user_id IS NULL)';
            echo '</div>';
            
            // Show sample orders
            if ($combined > 0) {
                echo '<h3>📋 عينة من الطلبات (أول 10):</h3>';
                $sampleOrders = Database::fetchAll("
                    SELECT id, external_order_id, user_id, service_id, quantity, status, price_lyd, created_at
                    FROM orders
                    WHERE user_id = ? OR user_id IS NULL
                    ORDER BY created_at DESC
                    LIMIT 10
                ", [$userId]);
                
                echo '<table>';
                echo '<tr><th>ID</th><th>External ID</th><th>User ID</th><th>Service</th><th>Qty</th><th>Status</th><th>Price</th><th>Date</th></tr>';
                foreach ($sampleOrders as $order) {
                    $userIdDisplay = $order['user_id'] ?? '<span class="label label-danger">NULL</span>';
                    echo '<tr>';
                    echo '<td>' . $order['id'] . '</td>';
                    echo '<td>' . htmlspecialchars($order['external_order_id']) . '</td>';
                    echo '<td>' . $userIdDisplay . '</td>';
                    echo '<td>' . $order['service_id'] . '</td>';
                    echo '<td>' . $order['quantity'] . '</td>';
                    echo '<td><span class="label label-' . ($order['status'] == 'completed' ? 'success' : 'warning') . '">' . $order['status'] . '</span></td>';
                    echo '<td>' . number_format($order['price_lyd'], 2) . '</td>';
                    echo '<td>' . date('Y-m-d H:i', strtotime($order['created_at'])) . '</td>';
                    echo '</tr>';
                }
                echo '</table>';
            } else {
                echo '<div class="error">❌ لا توجد طلبات للمستخدم الحالي!</div>';
            }
            
        } catch (Exception $e) {
            echo '<div class="error">❌ خطأ: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
        
        echo '</div>';
        
        // ============================================
        // 6. Test orders.php Query EXACTLY
        // ============================================
        echo '<div class="section">';
        echo '<h2>6️⃣ اختبار استعلام orders.php بالضبط</h2>';
        
        try {
            // Simulate orders.php filters
            $statusFilter = 'all';
            $searchQuery = '';
            $page = 1;
            $perPage = 10;
            $offset = 0;
            
            $whereConditions = ['(user_id = :user_id OR user_id IS NULL)'];
            $params = ['user_id' => $userId];
            
            if ($statusFilter !== 'all') {
                $whereConditions[] = 'status = :status';
                $params['status'] = $statusFilter;
            }
            
            if (!empty($searchQuery)) {
                $whereConditions[] = '(external_order_id LIKE :search OR link LIKE :search)';
                $params['search'] = '%' . $searchQuery . '%';
            }
            
            $whereClause = implode(' AND ', $whereConditions);
            
            echo '<div class="query-box">';
            echo '-- WHERE Clause:<br>';
            echo htmlspecialchars($whereClause) . '<br><br>';
            echo '-- Parameters:<br>';
            foreach ($params as $key => $value) {
                echo ':' . $key . ' => ' . var_export($value, true) . '<br>';
            }
            echo '</div>';
            
            // Execute count query
            $totalOrders = (int)Database::fetchColumn(
                "SELECT COUNT(*) FROM orders WHERE $whereClause",
                $params
            );
            
            echo '<div class="' . ($totalOrders > 0 ? 'success' : 'error') . '">';
            echo '<strong>' . ($totalOrders > 0 ? '✅' : '❌') . ' نتيجة الاستعلام:</strong> ';
            echo '<span class="label label-' . ($totalOrders > 0 ? 'success' : 'danger') . '">' . $totalOrders . ' طلب</span>';
            echo '</div>';
            
            if ($totalOrders > 0) {
                // Execute fetch query
                $orderParams = $params;
                $orderParams['limit'] = $perPage;
                $orderParams['offset'] = $offset;
                
                $orders = Database::fetchAll(
                    "SELECT o.*, s.name as service_name, s.category, s.category_ar, s.type
                     FROM orders o
                     LEFT JOIN services_cache s ON o.service_id = s.id
                     WHERE $whereClause
                     ORDER BY o.created_at DESC
                     LIMIT :limit OFFSET :offset",
                    $orderParams
                );
                
                echo '<div class="success">';
                echo '<strong>✅ تم جلب الطلبات بنجاح: ' . count($orders) . ' طلب</strong>';
                echo '</div>';
                
                echo '<h3>📦 الطلبات المجلوبة:</h3>';
                echo '<table>';
                echo '<tr><th>ID</th><th>External</th><th>Service</th><th>Status</th><th>Date</th></tr>';
                foreach ($orders as $order) {
                    echo '<tr>';
                    echo '<td>' . $order['id'] . '</td>';
                    echo '<td>' . htmlspecialchars($order['external_order_id']) . '</td>';
                    echo '<td>' . htmlspecialchars($order['service_name'] ?? 'N/A') . '</td>';
                    echo '<td>' . $order['status'] . '</td>';
                    echo '<td>' . date('Y-m-d H:i', strtotime($order['created_at'])) . '</td>';
                    echo '</tr>';
                }
                echo '</table>';
            }
            
        } catch (Exception $e) {
            echo '<div class="error">❌ خطأ في الاستعلام: ' . htmlspecialchars($e->getMessage()) . '</div>';
            echo '<pre>' . $e->getTraceAsString() . '</pre>';
        }
        
        echo '</div>';
        
        // ============================================
        // 7. Diagnosis & Recommendation
        // ============================================
        echo '<div class="section">';
        echo '<h2>7️⃣ التشخيص والتوصيات</h2>';
        
        if ($totalOrders > 0) {
            echo '<div class="success">';
            echo '<h3>✅ الخلاصة: الاستعلام يعمل بشكل صحيح!</h3>';
            echo '<p>الطلبات موجودة في قاعدة البيانات (' . $totalOrders . ' طلب) ويتم جلبها بنجاح.</p>';
            echo '<p><strong>💡 التوصية:</strong></p>';
            echo '<ul>';
            echo '<li>تأكد من مسح cache المتصفح (Ctrl+Shift+Delete)</li>';
            echo '<li>افتح صفحة الطلبات في وضع التصفح الخاص/المتخفي</li>';
            echo '<li>تحقق من وجود JavaScript errors في Console (F12)</li>';
            echo '<li>قد تكون المشكلة في CSS (الطلبات موجودة لكن مخفية)</li>';
            echo '</ul>';
            echo '</div>';
        } else {
            echo '<div class="error">';
            echo '<h3>❌ المشكلة: لا توجد طلبات!</h3>';
            echo '<p><strong>السبب المحتمل:</strong></p>';
            echo '<ul>';
            if ($exactMatch == 0 && $nullOrders == 0) {
                echo '<li>لا توجد طلبات في قاعدة البيانات على الإطلاق</li>';
                echo '<li><strong>الحل:</strong> اصنع طلب تجريبي من صفحة الخدمات</li>';
            } elseif ($exactMatch == 0 && $nullOrders > 0) {
                echo '<li>جميع الطلبات بدون user_id (NULL)</li>';
                echo '<li>الطلبات القديمة لم يتم ربطها بالمستخدم</li>';
                echo '<li><strong>الحل:</strong> تحديث user_id في الطلبات القديمة</li>';
            } else {
                echo '<li>مشكلة غير متوقعة</li>';
            }
            echo '</ul>';
            echo '</div>';
        }
        
        echo '</div>';
        ?>
        
        <div class="section">
            <h2>🔗 روابط سريعة</h2>
            <a href="/account/orders.php" class="btn">📋 صفحة الطلبات</a>
            <a href="/catalog.php" class="btn">🛒 اطلب الآن</a>
            <a href="/test_orders.php" class="btn">🧪 اختبار سريع</a>
            <a href="javascript:location.reload()" class="btn">🔄 إعادة التحميل</a>
        </div>
    </div>
</body>
</html>





