<?php
/**
 * URL Rewrite Testing Script
 * Tests if SEO-friendly URLs are working correctly
 */

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>اختبار URL Rewriting</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Cairo', 'Segoe UI', Tahoma, sans-serif;
            background: linear-gradient(135deg, #2C3E50, #34495E);
            color: #fff;
            padding: 2rem;
            line-height: 1.6;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: rgba(255,255,255,0.1);
            padding: 2rem;
            border-radius: 16px;
            backdrop-filter: blur(10px);
        }
        h1 {
            color: #D4A745;
            margin-bottom: 2rem;
            text-align: center;
            font-size: 2.5rem;
        }
        .test-section {
            background: rgba(0,0,0,0.2);
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            border: 1px solid rgba(212,167,69,0.3);
        }
        .test-section h2 {
            color: #D4A745;
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }
        .url-test {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem;
            background: rgba(255,255,255,0.05);
            border-radius: 8px;
            margin-bottom: 0.5rem;
        }
        .url-test:hover {
            background: rgba(212,167,69,0.1);
        }
        .url-link {
            color: #D4A745;
            text-decoration: none;
            font-weight: 600;
        }
        .url-link:hover {
            text-decoration: underline;
        }
        .status {
            padding: 0.25rem 0.75rem;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 700;
        }
        .status-pending {
            background: #ffc107;
            color: #000;
        }
        .info {
            background: rgba(212,167,69,0.1);
            border: 1px solid rgba(212,167,69,0.3);
            padding: 1rem;
            border-radius: 8px;
            margin-top: 1rem;
        }
        .info strong {
            color: #D4A745;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 اختبار URL Rewriting</h1>
        
        <div class="info">
            <strong>📋 ملاحظة:</strong> انقر على أي رابط لاختبار إذا كان يعمل بشكل صحيح. إذا فتح الصفحة المطلوبة، فإن URL Rewriting يعمل! ✅
        </div>
        
        <!-- Catalog URLs -->
        <div class="test-section">
            <h2>📦 روابط الكتالوج</h2>
            <div class="url-test">
                <a href="/catalog/instagram" class="url-link" target="_blank">/catalog/instagram</a>
                <span class="status status-pending">اختبر</span>
            </div>
            <div class="url-test">
                <a href="/catalog/tiktok" class="url-link" target="_blank">/catalog/tiktok</a>
                <span class="status status-pending">اختبر</span>
            </div>
            <div class="url-test">
                <a href="/catalog/facebook" class="url-link" target="_blank">/catalog/facebook</a>
                <span class="status status-pending">اختبر</span>
            </div>
            <div class="url-test">
                <a href="/catalog/youtube" class="url-link" target="_blank">/catalog/youtube</a>
                <span class="status status-pending">اختبر</span>
            </div>
        </div>
        
        <!-- Combined URLs -->
        <div class="test-section">
            <h2>🎯 روابط مركبة (منصة + نوع)</h2>
            <div class="url-test">
                <a href="/catalog/instagram/followers" class="url-link" target="_blank">/catalog/instagram/followers</a>
                <span class="status status-pending">اختبر</span>
            </div>
            <div class="url-test">
                <a href="/catalog/tiktok/views" class="url-link" target="_blank">/catalog/tiktok/views</a>
                <span class="status status-pending">اختبر</span>
            </div>
            <div class="url-test">
                <a href="/catalog/youtube/views" class="url-link" target="_blank">/catalog/youtube/views</a>
                <span class="status status-pending">اختبر</span>
            </div>
        </div>
        
        <!-- Account URLs -->
        <div class="test-section">
            <h2>👤 روابط الحساب</h2>
            <div class="url-test">
                <a href="/my-orders" class="url-link" target="_blank">/my-orders</a>
                <span class="status status-pending">اختبر</span>
            </div>
            <div class="url-test">
                <a href="/my-profile" class="url-link" target="_blank">/my-profile</a>
                <span class="status status-pending">اختبر</span>
            </div>
            <div class="url-test">
                <a href="/my-wallet" class="url-link" target="_blank">/my-wallet</a>
                <span class="status status-pending">اختبر</span>
            </div>
        </div>
        
        <!-- Auth URLs -->
        <div class="test-section">
            <h2>🔐 روابط المصادقة</h2>
            <div class="url-test">
                <a href="/login" class="url-link" target="_blank">/login</a>
                <span class="status status-pending">اختبر</span>
            </div>
            <div class="url-test">
                <a href="/register" class="url-link" target="_blank">/register</a>
                <span class="status status-pending">اختبر</span>
            </div>
        </div>
        
        <!-- Static Pages -->
        <div class="test-section">
            <h2>📄 صفحات ثابتة</h2>
            <div class="url-test">
                <a href="/leaderboard" class="url-link" target="_blank">/leaderboard</a>
                <span class="status status-pending">اختبر</span>
            </div>
        </div>
        
        <div class="info" style="margin-top: 2rem;">
            <strong>✅ كيفية التحقق:</strong><br>
            1. انقر على أي رابط أعلاه<br>
            2. إذا فتحت الصفحة الصحيحة، فإن URL Rewriting يعمل!<br>
            3. إذا ظهر خطأ 404، تحقق من ملف .htaccess<br>
            4. تأكد من تفعيل mod_rewrite في Apache
        </div>
    </div>
</body>
</html>



