<?php
/**
 * Debug Services - فحص الخدمات
 */

require_once __DIR__ . '/config/config.php';
require_once BASE_PATH . '/src/Utils/db.php';

header('Content-Type: text/html; charset=utf-8');

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>فحص الخدمات</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
        }
        .stat {
            background: #667eea;
            color: white;
            padding: 20px;
            margin: 10px 0;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .stat-label {
            font-size: 18px;
            font-weight: 600;
        }
        .stat-value {
            font-size: 32px;
            font-weight: 800;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        .table th {
            background: #667eea;
            color: white;
            padding: 12px;
            text-align: right;
        }
        .table td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }
        .table tr:hover {
            background: #f8f9fa;
        }
        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-success {
            background: #10b981;
            color: white;
        }
        .badge-danger {
            background: #ef4444;
            color: white;
        }
        .error {
            background: #fee2e2;
            border: 2px solid #ef4444;
            color: #dc2626;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 فحص قاعدة البيانات - Services Debug</h1>
        
        <?php
        try {
            // 1. Total services
            $total = Database::fetchColumn("SELECT COUNT(*) FROM services_cache");
            echo '<div class="stat">';
            echo '<span class="stat-label">📦 إجمالي الخدمات:</span>';
            echo '<span class="stat-value">' . $total . '</span>';
            echo '</div>';
            
            // 2. Active services
            $active = Database::fetchColumn("SELECT COUNT(*) FROM services_cache WHERE is_active = 1");
            echo '<div class="stat">';
            echo '<span class="stat-label">✅ الخدمات النشطة:</span>';
            echo '<span class="stat-value">' . $active . '</span>';
            echo '</div>';
            
            // 3. Inactive services
            $inactive = Database::fetchColumn("SELECT COUNT(*) FROM services_cache WHERE is_active = 0");
            echo '<div class="stat">';
            echo '<span class="stat-label">❌ الخدمات غير النشطة:</span>';
            echo '<span class="stat-value">' . $inactive . '</span>';
            echo '</div>';
            
            // 4. Services by category
            echo '<h2>📊 توزيع الخدمات حسب الفئة:</h2>';
            $categories = Database::fetchAll("
                SELECT 
                    category,
                    category_ar,
                    COUNT(*) as count,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_count
                FROM services_cache
                WHERE category IS NOT NULL
                GROUP BY category, category_ar
                ORDER BY count DESC
            ");
            
            if (!empty($categories)) {
                echo '<table class="table">';
                echo '<tr><th>الفئة</th><th>الاسم العربي</th><th>العدد</th><th>النشطة</th></tr>';
                foreach ($categories as $cat) {
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($cat['category']) . '</td>';
                    echo '<td>' . htmlspecialchars($cat['category_ar'] ?? '-') . '</td>';
                    echo '<td>' . $cat['count'] . '</td>';
                    echo '<td>' . $cat['active_count'] . '</td>';
                    echo '</tr>';
                }
                echo '</table>';
            }
            
            // 5. Sample services
            echo '<h2>📋 عينة من الخدمات (أول 10):</h2>';
            $samples = Database::fetchAll("
                SELECT id, name, category, type, rate, is_active
                FROM services_cache
                ORDER BY id DESC
                LIMIT 10
            ");
            
            if (!empty($samples)) {
                echo '<table class="table">';
                echo '<tr><th>ID</th><th>الاسم</th><th>الفئة</th><th>النوع</th><th>السعر</th><th>الحالة</th></tr>';
                foreach ($samples as $service) {
                    echo '<tr>';
                    echo '<td>' . $service['id'] . '</td>';
                    echo '<td>' . htmlspecialchars(substr($service['name'], 0, 50)) . '...</td>';
                    echo '<td>' . htmlspecialchars($service['category'] ?? '-') . '</td>';
                    echo '<td>' . htmlspecialchars($service['type'] ?? '-') . '</td>';
                    echo '<td>' . number_format($service['rate'], 2) . '</td>';
                    echo '<td>';
                    if ($service['is_active']) {
                        echo '<span class="badge badge-success">نشط</span>';
                    } else {
                        echo '<span class="badge badge-danger">غير نشط</span>';
                    }
                    echo '</td>';
                    echo '</tr>';
                }
                echo '</table>';
            }
            
            // 6. Check for NULL categories
            $nullCats = Database::fetchColumn("SELECT COUNT(*) FROM services_cache WHERE category IS NULL OR category = ''");
            if ($nullCats > 0) {
                echo '<div class="error">';
                echo '⚠️ <strong>تحذير:</strong> يوجد ' . $nullCats . ' خدمة بدون فئة!';
                echo '<br>قم بتشغيل fix_services_display.sql لإصلاحها.';
                echo '</div>';
            }
            
        } catch (Exception $e) {
            echo '<div class="error">';
            echo '❌ <strong>خطأ:</strong> ' . htmlspecialchars($e->getMessage());
            echo '</div>';
        }
        ?>
        
        <br>
        <a href="/" style="display: inline-block; padding: 12px 24px; background: #667eea; color: white; text-decoration: none; border-radius: 8px; font-weight: 600;">
            🏠 العودة للرئيسية
        </a>
        <a href="/catalog.php" style="display: inline-block; padding: 12px 24px; background: #10b981; color: white; text-decoration: none; border-radius: 8px; font-weight: 600;">
            📋 الكتالوج
        </a>
        <a href="/clear_cache.php?key=clear_cache_2024" style="display: inline-block; padding: 12px 24px; background: #f59e0b; color: white; text-decoration: none; border-radius: 8px; font-weight: 600;">
            🗑️ مسح الكاش
        </a>
    </div>
</body>
</html>





