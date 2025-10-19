<?php

/**
 * GameBox Database Installation Script
 * 
 * هذا الملف يقوم بتثبيت قاعدة البيانات الجديدة للنظام
 * يجب تشغيله مرة واحدة فقط بعد رفع الملفات
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once BASE_PATH . '/src/Utils/db.php';

// التحقق من أن الملف يعمل من المتصفح
if (!isset($_GET['install']) || $_GET['install'] !== 'confirm') {
?>
    <!DOCTYPE html>
    <html lang="ar" dir="rtl">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>تثبيت قاعدة البيانات - GameBox</title>
        <style>
            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                margin: 0;
                padding: 20px;
                background: #f5f5f5;
            }

            .container {
                max-width: 800px;
                margin: 0 auto;
                background: white;
                border-radius: 10px;
                padding: 30px;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            }

            .header {
                text-align: center;
                margin-bottom: 30px;
            }

            .header h1 {
                color: #1A3C8C;
                margin-bottom: 10px;
            }

            .warning {
                background: #fff3cd;
                border: 1px solid #ffeaa7;
                border-radius: 8px;
                padding: 15px;
                margin-bottom: 20px;
            }

            .info {
                background: #d1ecf1;
                border: 1px solid #bee5eb;
                border-radius: 8px;
                padding: 15px;
                margin-bottom: 20px;
            }

            .btn {
                background: #28a745;
                color: white;
                padding: 12px 24px;
                border: none;
                border-radius: 6px;
                cursor: pointer;
                font-size: 16px;
                text-decoration: none;
                display: inline-block;
            }

            .btn-danger {
                background: #dc3545;
            }

            .btn:hover {
                opacity: 0.9;
            }
        </style>
    </head>

    <body>
        <div class="container">
            <div class="header">
                <h1>🏗️ تثبيت قاعدة البيانات</h1>
                <p>GameBox - مركز أحمد للهاتف المحمول</p>
            </div>

            <div class="warning">
                <h3>⚠️ تحذير مهم</h3>
                <p>هذا السكريبت سيقوم بحذف جميع الجداول الموجودة حالياً وإنشاء قاعدة بيانات جديدة تماماً.</p>
                <p><strong>جميع البيانات الحالية ستُحذف نهائياً!</strong></p>
            </div>

            <div class="info">
                <h3>ℹ️ معلومات التثبيت</h3>
                <ul>
                    <li>سيتم إنشاء جميع الجداول المطلوبة للنظام</li>
                    <li>سيتم إدراج البيانات الأولية</li>
                    <li>سيتم إنشاء الفهارس لتحسين الأداء</li>
                    <li>النظام سيكون جاهزاً للاستخدام فوراً</li>
                </ul>
            </div>

            <div style="text-align: center;">
                <a href="?install=confirm" class="btn btn-danger" onclick="return confirm('هل أنت متأكد من حذف جميع البيانات الحالية؟')">
                    🚀 بدء التثبيت
                </a>
                <a href="/" class="btn" style="background: #6c757d; margin-right: 10px;">
                    ← العودة للرئيسية
                </a>
            </div>
        </div>
    </body>

    </html>
<?php
    exit;
}

// بدء التثبيت
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تثبيت قاعدة البيانات - GameBox</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f5f5f5;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            color: #1A3C8C;
            margin-bottom: 10px;
        }

        .step {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 4px solid #28a745;
        }

        .step.error {
            border-left-color: #dc3545;
            background: #f8d7da;
        }

        .step.warning {
            border-left-color: #ffc107;
            background: #fff3cd;
        }

        .step.success {
            border-left-color: #28a745;
            background: #d4edda;
        }

        .step h3 {
            margin-top: 0;
            color: #495057;
        }

        .btn {
            background: #28a745;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            text-decoration: none;
            display: inline-block;
        }

        .btn:hover {
            opacity: 0.9;
        }

        .progress {
            background: #e9ecef;
            border-radius: 10px;
            height: 20px;
            margin: 20px 0;
            overflow: hidden;
        }

        .progress-bar {
            background: #28a745;
            height: 100%;
            transition: width 0.3s ease;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>🏗️ تثبيت قاعدة البيانات</h1>
            <p>GameBox - مركز أحمد للهاتف المحمول</p>
        </div>

        <div class="progress">
            <div class="progress-bar" id="progress" style="width: 0%;"></div>
        </div>

        <div id="steps">
            <!-- سيتم إضافة الخطوات هنا -->
        </div>
    </div>

    <script>
        function updateProgress(percent) {
            document.getElementById('progress').style.width = percent + '%';
        }

        function addStep(message, type = 'info') {
            const steps = document.getElementById('steps');
            const step = document.createElement('div');
            step.className = `step ${type}`;
            step.innerHTML = `<h3>${message}</h3>`;
            steps.appendChild(step);
            steps.scrollTop = steps.scrollHeight;
        }
    </script>

    <?php

    echo '<script>addStep("بدء عملية التثبيت...", "info");</script>';
    flush();

    try {
        // الخطوة 1: قراءة ملف SQL
        echo '<script>addStep("قراءة ملف قاعدة البيانات...", "info"); updateProgress(10);</script>';
        flush();

        $sqlFile = BASE_PATH . '/database_complete.sql';
        if (!file_exists($sqlFile)) {
            throw new Exception('ملف قاعدة البيانات غير موجود: ' . $sqlFile);
        }

        $sql = file_get_contents($sqlFile);
        if (empty($sql)) {
            throw new Exception('ملف قاعدة البيانات فارغ');
        }

        echo '<script>addStep("تم قراءة ملف قاعدة البيانات بنجاح", "success"); updateProgress(20);</script>';
        flush();

        // الخطوة 2: تقسيم SQL إلى استعلامات منفصلة
        echo '<script>addStep("تحليل استعلامات قاعدة البيانات...", "info"); updateProgress(30);</script>';
        flush();

        // تقسيم SQL إلى استعلامات منفصلة
        $queries = [];
        $sql = preg_replace('/--.*$/m', '', $sql); // إزالة التعليقات
        $sql = preg_replace('/\/\*.*?\*\//s', '', $sql); // إزالة التعليقات متعددة الأسطر

        // تقسيم على الفاصلة المنقوطة
        $parts = explode(';', $sql);
        foreach ($parts as $part) {
            $part = trim($part);
            if (!empty($part)) {
                $queries[] = $part;
            }
        }

        echo '<script>addStep("تم تحليل ' . count($queries) . ' استعلام", "success"); updateProgress(40);</script>';
        flush();

        // الخطوة 3: تنفيذ الاستعلامات
        echo '<script>addStep("تنفيذ استعلامات قاعدة البيانات...", "info");</script>';
        flush();

        $successCount = 0;
        $errorCount = 0;

        foreach ($queries as $index => $query) {
            try {
                if (!empty(trim($query))) {
                    Database::query($query);
                    $successCount++;

                    // تحديث التقدم
                    $progress = 40 + (($index + 1) / count($queries)) * 50;
                    echo '<script>updateProgress(' . $progress . ');</script>';
                    flush();
                }
            } catch (Exception $e) {
                $errorCount++;
                echo '<script>addStep("خطأ في الاستعلام: ' . addslashes($e->getMessage()) . '", "error");</script>';
                flush();
            }
        }

        if ($errorCount > 0) {
            echo '<script>addStep("تم تنفيذ ' . $successCount . ' استعلام بنجاح مع ' . $errorCount . ' أخطاء", "warning");</script>';
        } else {
            echo '<script>addStep("تم تنفيذ جميع الاستعلامات بنجاح (' . $successCount . ' استعلام)", "success");</script>';
        }

        echo '<script>updateProgress(90);</script>';
        flush();

        // الخطوة 4: التحقق من الجداول
        echo '<script>addStep("التحقق من الجداول المنشأة...", "info");</script>';
        flush();

        $tables = [
            'users',
            'sessions',
            'services_cache',
            'orders',
            'wallets',
            'wallet_transactions',
            'notifications',
            'notification_views',
            'providers',
            'exchange_rates',
            'system_stats',
            'activity_log'
        ];

        $createdTables = [];
        foreach ($tables as $table) {
            try {
                $result = Database::fetchOne("SHOW TABLES LIKE ?", [$table]);
                if ($result) {
                    $createdTables[] = $table;
                }
            } catch (Exception $e) {
                echo '<script>addStep("خطأ في التحقق من جدول ' . $table . ': ' . addslashes($e->getMessage()) . '", "error");</script>';
            }
        }

        echo '<script>addStep("تم إنشاء ' . count($createdTables) . ' جدول من أصل ' . count($tables) . '", "success");</script>';
        flush();

        // الخطوة 5: التحقق من البيانات الأولية
        echo '<script>addStep("التحقق من البيانات الأولية...", "info");</script>';
        flush();

        try {
            $providerCount = Database::fetchOne("SELECT COUNT(*) as count FROM providers")['count'];
            $exchangeRateCount = Database::fetchOne("SELECT COUNT(*) as count FROM exchange_rates")['count'];
            $notificationCount = Database::fetchOne("SELECT COUNT(*) as count FROM notifications")['count'];

            echo '<script>addStep("البيانات الأولية: ' . $providerCount . ' مزود، ' . $exchangeRateCount . ' سعر صرف، ' . $notificationCount . ' إشعار", "success");</script>';
        } catch (Exception $e) {
            echo '<script>addStep("خطأ في التحقق من البيانات الأولية: ' . addslashes($e->getMessage()) . '", "error");</script>';
        }

        echo '<script>updateProgress(100);</script>';
        flush();

        // النجاح
        echo '<script>addStep("🎉 تم تثبيت قاعدة البيانات بنجاح!", "success");</script>';

    ?>
        <div class="step success">
            <h3>✅ التثبيت مكتمل بنجاح!</h3>
            <p>تم تثبيت قاعدة البيانات الجديدة بنجاح. النظام جاهز للاستخدام.</p>
            <p><strong>الخطوات التالية:</strong></p>
            <ul>
                <li>انتقل إلى <a href="/admin/login.php">لوحة الإدارة</a> لبدء إدارة النظام</li>
                <li>قم بمزامنة الخدمات من <a href="/catalog.php?sync=1">صفحة الخدمات</a></li>
                <li>ابدأ في إنشاء المستخدمين والطلبات</li>
            </ul>

            <div style="text-align: center; margin-top: 20px;">
                <a href="/" class="btn">🏠 العودة للرئيسية</a>
                <a href="/admin/login.php" class="btn" style="background: #007bff; margin-right: 10px;">⚙️ لوحة الإدارة</a>
            </div>
        </div>
    <?php

    } catch (Exception $e) {
        echo '<script>addStep("❌ فشل التثبيت: ' . addslashes($e->getMessage()) . '", "error");</script>';
    ?>
        <div class="step error">
            <h3>❌ فشل التثبيت</h3>
            <p><strong>الخطأ:</strong> <?php echo htmlspecialchars($e->getMessage()); ?></p>
            <p>يرجى التحقق من إعدادات قاعدة البيانات في ملف <code>config/config.php</code></p>

            <div style="text-align: center; margin-top: 20px;">
                <a href="?install=confirm" class="btn" style="background: #dc3545;">🔄 إعادة المحاولة</a>
                <a href="/" class="btn" style="background: #6c757d; margin-right: 10px;">🏠 العودة للرئيسية</a>
            </div>
        </div>
    <?php
    }

    ?>

</body>

</html>

