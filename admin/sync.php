<?php
/**
 * مزامنة الخدمات - نسخة محسّنة بدون updated_at و unique_external_id
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Utils/auth.php';
require_once __DIR__ . '/../src/Utils/db.php';
require_once __DIR__ . '/../src/Services/SmartServiceParser.php';

Auth::startSession();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: /admin/login.php');
    exit;
}

$pageTitle = 'مزامنة الخدمات';
$message = '';
$messageType = '';
$syncResults = null;
$debugInfo = [];

// معالجة المزامنة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sync'])) {
    try {
        // التحقق من إعدادات API
        $apiUrl = defined('PEAKERR_API_URL') ? PEAKERR_API_URL : null;
        $apiKey = defined('PEAKERR_API_KEY') ? PEAKERR_API_KEY : null;
        
        $debugInfo[] = "API URL: " . ($apiUrl ? 'موجود' : 'غير موجود');
        $debugInfo[] = "API Key: " . ($apiKey ? 'موجود' : 'غير موجود');
        
        if (!$apiUrl || !$apiKey) {
            throw new Exception('إعدادات API غير موجودة في config.php');
        }
        
        // التحقق من وجود PeakerrClient
        $clientPath = __DIR__ . '/../src/API/PeakerrClient.php';
        $debugInfo[] = "مسار PeakerrClient: " . $clientPath;
        $debugInfo[] = "PeakerrClient موجود: " . (file_exists($clientPath) ? 'نعم' : 'لا');
        
        if (!file_exists($clientPath)) {
            throw new Exception('ملف PeakerrClient.php غير موجود في: ' . $clientPath);
        }
        
        require_once $clientPath;
        
        if (!class_exists('PeakerrClient')) {
            throw new Exception('كلاس PeakerrClient غير موجود في الملف');
        }
        
        $debugInfo[] = "تم تحميل PeakerrClient بنجاح";
        
        // إنشاء كائن API
        $peakerr = new PeakerrClient();
        $debugInfo[] = "تم إنشاء كائن PeakerrClient";
        
        // جلب الخدمات
        $services = $peakerr->getServices();
        $debugInfo[] = "عدد الخدمات المستلمة: " . count($services);
        
        if (empty($services)) {
            throw new Exception('لم يتم الحصول على أي خدمات من API');
        }
        
        $inserted = 0;
        $updated = 0;
        $errors = 0;
        $errorDetails = [];
        
        foreach ($services as $service) {
            try {
                // التحقق من البيانات المطلوبة
                if (!isset($service['service']) || !isset($service['name'])) {
                    $errors++;
                    $errorDetails[] = "خدمة بدون ID أو اسم";
                    continue;
                }
                
            // ✨ تحليل ذكي متقدم للخدمة (يستخدم الاسم + الوصف)
            $description = $service['description'] ?? '';
            $parsed = SmartServiceParser::parseService($service['name'], $description);
                
                $existing = Database::fetchOne(
                    "SELECT id FROM services_cache WHERE external_id = ?",
                    [$service['service']]
                );
                
                if ($existing) {
                    // تحديث الخدمة الموجودة
                    Database::query(
                        "UPDATE services_cache SET 
                            name = ?, 
                            name_ar = ?,
                            category = ?, 
                            category_ar = ?,
                            type = ?,
                            subcategory = ?,
                            rate = ?,
                            min_quantity = ?, 
                            max_quantity = ?, 
                            provider = ?,
                            description = ?
                         WHERE external_id = ?",
                        [
                            $service['name'],
                            $service['name'],
                            $parsed['platform'],
                            $parsed['platform_ar'],
                            $parsed['type'],
                            $parsed['type_ar'],
                            $service['rate'] ?? 0,
                            $service['min'] ?? 0,
                            $service['max'] ?? 0,
                            'peakerr',
                            $service['description'] ?? null,
                            $service['service']
                        ]
                    );
                    $updated++;
                } else {
                    // إضافة خدمة جديدة
                    Database::query(
                        "INSERT INTO services_cache 
                         (external_id, name, name_ar, category, category_ar, type, subcategory, rate, min_quantity, max_quantity, provider, description, created_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
                        [
                            $service['service'],
                            $service['name'],
                            $service['name'],
                            $parsed['platform'],
                            $parsed['platform_ar'],
                            $parsed['type'],
                            $parsed['type_ar'],
                            $service['rate'] ?? 0,
                            $service['min'] ?? 0,
                            $service['max'] ?? 0,
                            'peakerr',
                            $service['description'] ?? null
                        ]
                    );
                    $inserted++;
                }
            } catch (Exception $e) {
                $errors++;
                $errorMsg = $e->getMessage();
                $errorDetails[] = "خطأ في خدمة #{$service['service']}: " . $errorMsg;
                error_log("Error syncing service #{$service['service']}: " . $errorMsg);
            }
        }
        
        $syncResults = [
            'total' => count($services),
            'inserted' => $inserted,
            'updated' => $updated,
            'errors' => $errors,
            'errorDetails' => array_slice($errorDetails, 0, 10) // أول 10 أخطاء فقط
        ];
        
        $message = "تمت المزامنة بنجاح! تم إضافة {$inserted} خدمة جديدة وتحديث {$updated} خدمة";
        if ($errors > 0) {
            $message .= " (مع {$errors} خطأ)";
        }
        $messageType = 'success';
        
    } catch (Exception $e) {
        $message = 'حدث خطأ: ' . $e->getMessage();
        $messageType = 'error';
        $debugInfo[] = "خطأ: " . $e->getMessage();
        error_log("Sync error: " . $e->getMessage());
    }
}

try {
    // إحصائيات
    $totalServices = (int)Database::fetchColumn("SELECT COUNT(*) FROM services_cache", []) ?: 0;
    
    // محاولة جلب updated_at إذا كان موجوداً
    try {
        $lastSync = Database::fetchColumn("SELECT MAX(updated_at) FROM services_cache", []);
    } catch (Exception $e) {
        // إذا لم يكن updated_at موجوداً، استخدم created_at
        $lastSync = Database::fetchColumn("SELECT MAX(created_at) FROM services_cache", []);
    }
    
    $providers = Database::fetchAll(
        "SELECT provider, COUNT(*) as count FROM services_cache WHERE provider IS NOT NULL GROUP BY provider",
        []
    ) ?: [];
} catch (Exception $e) {
    error_log("Error fetching stats: " . $e->getMessage());
    $totalServices = 0;
    $lastSync = null;
    $providers = [];
}

require_once __DIR__ . '/_layout_header.php';
?>

<!-- إحصائيات -->
<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon blue">
            <i class="fas fa-database"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">إجمالي الخدمات</div>
            <div class="stat-value"><?php echo number_format($totalServices); ?></div>
        </div>
    </div>

    <div class="stat-card green">
        <div class="stat-icon green">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">آخر مزامنة</div>
            <div class="stat-value" style="font-size: 1rem;">
                <?php echo $lastSync ? date('Y-m-d H:i', strtotime($lastSync)) : 'لم تتم بعد'; ?>
            </div>
        </div>
    </div>

    <div class="stat-card purple">
        <div class="stat-icon purple">
            <i class="fas fa-server"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">عدد المزودين</div>
            <div class="stat-value"><?php echo count($providers); ?></div>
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

<!-- تنبيه لإصلاح الجدول -->
<div class="alert alert-info">
    <i class="fas fa-tools"></i>
    <strong>ملاحظة:</strong> إذا واجهت أخطاء في المزامنة، قم بتشغيل 
    <a href="/fix_services_table_final.php" style="color: #2563eb; font-weight: bold;">إصلاح الجدول</a> أولاً.
</div>

<!-- معلومات التصحيح -->
<?php if (!empty($debugInfo)): ?>
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">معلومات التصحيح</h2>
        </div>
        <div style="padding: 1.5rem;">
            <ul style="list-style: none; padding: 0;">
                <?php foreach ($debugInfo as $info): ?>
                    <li style="padding: 0.5rem 0; border-bottom: 1px solid var(--border);">
                        <i class="fas fa-info-circle" style="color: var(--info);"></i>
                        <?php echo htmlspecialchars($info); ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<!-- نتائج المزامنة -->
<?php if ($syncResults): ?>
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">نتائج المزامنة</h2>
        </div>
        <div style="padding: 1.5rem;">
            <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                <div class="stat-card blue">
                    <div class="stat-icon blue">
                        <i class="fas fa-list"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-label">إجمالي الخدمات</div>
                        <div class="stat-value"><?php echo number_format($syncResults['total']); ?></div>
                    </div>
                </div>

                <div class="stat-card green">
                    <div class="stat-icon green">
                        <i class="fas fa-plus"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-label">خدمات جديدة</div>
                        <div class="stat-value"><?php echo number_format($syncResults['inserted']); ?></div>
                    </div>
                </div>

                <div class="stat-card orange">
                    <div class="stat-icon orange">
                        <i class="fas fa-sync"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-label">خدمات محدثة</div>
                        <div class="stat-value"><?php echo number_format($syncResults['updated']); ?></div>
                    </div>
                </div>

                <?php if ($syncResults['errors'] > 0): ?>
                    <div class="stat-card red">
                        <div class="stat-icon red">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="stat-info">
                            <div class="stat-label">أخطاء</div>
                            <div class="stat-value"><?php echo number_format($syncResults['errors']); ?></div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if (!empty($syncResults['errorDetails'])): ?>
                <div style="margin-top: 1.5rem;">
                    <h3 style="margin-bottom: 1rem;">تفاصيل الأخطاء (أول 10):</h3>
                    <ul style="list-style: none; padding: 0;">
                        <?php foreach ($syncResults['errorDetails'] as $detail): ?>
                            <li style="padding: 0.5rem; background: #fee; border-left: 3px solid #f00; margin-bottom: 0.5rem;">
                                <?php echo htmlspecialchars($detail); ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<!-- زر المزامنة -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">مزامنة الخدمات من API</h2>
    </div>
    <div style="padding: 1.5rem;">
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            سيتم جلب جميع الخدمات من مزود API وتحديث قاعدة البيانات. قد تستغرق هذه العملية بضع دقائق.
        </div>
        
        <form method="POST" style="margin-top: 1.5rem;">
            <button type="submit" name="sync" class="btn btn-primary" style="padding: 0.75rem 2rem; font-size: 1rem;">
                <i class="fas fa-sync"></i> بدء المزامنة الآن
            </button>
        </form>
    </div>
</div>

<!-- المزودون -->
<?php if (!empty($providers)): ?>
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">الخدمات حسب المزود</h2>
        </div>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>المزود</th>
                        <th>عدد الخدمات</th>
                        <th>النسبة</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($providers as $provider): ?>
                        <tr>
                            <td>
                                <span class="badge purple">
                                    <?php echo htmlspecialchars($provider['provider'] ?? 'غير محدد'); ?>
                                </span>
                            </td>
                            <td><strong><?php echo number_format($provider['count']); ?></strong></td>
                            <td>
                                <?php 
                                $percentage = $totalServices > 0 ? ($provider['count'] / $totalServices) * 100 : 0;
                                ?>
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    <div style="flex: 1; height: 8px; background: var(--bg); border-radius: 4px; overflow: hidden;">
                                        <div style="width: <?php echo $percentage; ?>%; height: 100%; background: var(--purple);"></div>
                                    </div>
                                    <span style="font-weight: 600; min-width: 50px;">
                                        <?php echo number_format($percentage, 1); ?>%
                                    </span>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/_layout_footer.php'; ?>
