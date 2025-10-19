<?php
/**
 * Clear Cache Utility
 * مسح الكاش للصيانة والتطوير
 */

require_once __DIR__ . '/config/config.php';
require_once BASE_PATH . '/src/Utils/Cache.php';

// Security: Only allow from localhost or with special key
$allowedIPs = ['127.0.0.1', '::1'];
$securityKey = 'clear_cache_2024'; // Change this!

$isAllowed = in_array($_SERVER['REMOTE_ADDR'] ?? '', $allowedIPs) || 
             ($_GET['key'] ?? '') === $securityKey;

if (!$isAllowed) {
    http_response_code(403);
    die('Access Denied');
}

$action = $_GET['action'] ?? 'view';

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الكاش - Cache Management</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 40px;
            max-width: 600px;
            width: 100%;
        }
        
        h1 {
            color: #667eea;
            margin-bottom: 10px;
            font-size: 2rem;
        }
        
        .subtitle {
            color: #666;
            margin-bottom: 30px;
        }
        
        .info-box {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            margin: 10px 0;
            padding: 10px;
            background: white;
            border-radius: 6px;
        }
        
        .info-label {
            font-weight: 600;
            color: #333;
        }
        
        .info-value {
            color: #667eea;
            font-weight: 700;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 30px;
            margin: 10px 5px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .btn-danger {
            background: #ef4444;
            color: white;
        }
        
        .btn-danger:hover {
            background: #dc2626;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(239, 68, 68, 0.3);
        }
        
        .btn-warning {
            background: #f59e0b;
            color: white;
        }
        
        .btn-warning:hover {
            background: #d97706;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(245, 158, 11, 0.3);
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        
        .success {
            background: #10b981;
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            text-align: center;
            font-weight: 600;
        }
        
        .actions {
            text-align: center;
            margin-top: 30px;
        }
        
        .warning {
            background: #fef3c7;
            border: 2px solid #f59e0b;
            color: #92400e;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🗂️ إدارة الكاش</h1>
        <p class="subtitle">Cache Management System</p>
        
        <?php
        if ($action === 'clear') {
            $count = Cache::clear();
            echo '<div class="success">✅ تم مسح الكاش بنجاح!<br>تم حذف ' . $count . ' ملف</div>';
            $action = 'view'; // Show stats after clearing
        }
        
        if ($action === 'clear_expired') {
            $count = Cache::clearExpired();
            echo '<div class="success">✅ تم مسح الكاش المنتهي!<br>تم حذف ' . $count . ' ملف</div>';
            $action = 'view';
        }
        
        if ($action === 'view') {
            $cacheCount = Cache::getCount();
            $cacheSize = Cache::getSize();
            $cacheSizeFormatted = Cache::formatSize($cacheSize);
            ?>
            
            <div class="info-box">
                <div class="info-item">
                    <span class="info-label">📦 عدد ملفات الكاش:</span>
                    <span class="info-value"><?php echo $cacheCount; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">💾 حجم الكاش:</span>
                    <span class="info-value"><?php echo $cacheSizeFormatted; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">📁 مسار الكاش:</span>
                    <span class="info-value"><?php echo BASE_PATH . '/cache'; ?></span>
                </div>
            </div>
            
            <?php if ($cacheCount > 0): ?>
            <div class="warning">
                ⚠️ <strong>تحذير:</strong> مسح الكاش سيؤدي إلى بطء مؤقت في تحميل الصفحات حتى يتم إعادة بناء الكاش.
            </div>
            <?php endif; ?>
            
            <div class="actions">
                <a href="?action=clear_expired&key=<?php echo $securityKey; ?>" class="btn btn-warning">
                    🧹 مسح الكاش المنتهي
                </a>
                <a href="?action=clear&key=<?php echo $securityKey; ?>" class="btn btn-danger" 
                   onclick="return confirm('هل أنت متأكد من مسح الكاش بالكامل؟')">
                    🗑️ مسح الكاش بالكامل
                </a>
                <br><br>
                <a href="/" class="btn btn-primary">
                    🏠 العودة للرئيسية
                </a>
                <a href="/catalog.php" class="btn btn-primary">
                    📋 الكتالوج
                </a>
            </div>
            
            <?php
        }
        ?>
    </div>
</body>
</html>





