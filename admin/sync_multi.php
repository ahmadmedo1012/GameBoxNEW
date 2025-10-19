<?php
/**
 * مزامنة الخدمات من عدة مزودين - مع حذف الخدمات القديمة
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

$pageTitle = 'مزامنة متعددة المزودين';
$message = '';
$messageType = '';
$syncResults = [];
$debugInfo = [];

// قائمة المزودين المتاحين
$availableProviders = [];

try {
    $providers = Database::fetchAll("SELECT * FROM providers WHERE COALESCE(is_active, 1) = 1 ORDER BY name", []);
    foreach ($providers as $provider) {
        $availableProviders[] = [
            'id' => $provider['id'],
            'name' => $provider['name'],
            'slug' => $provider['slug'],
            'api_url' => $provider['api_url'],
            'api_key' => $provider['api_key']
        ];
    }
} catch (Exception $e) {
    error_log("Error fetching providers: " . $e->getMessage());
}

// معالجة المزامنة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sync'])) {
    $selectedProviders = $_POST['providers'] ?? [];
    
    if (empty($selectedProviders)) {
        $message = 'يرجى اختيار مزود واحد على الأقل';
        $messageType = 'error';
    } else {
        foreach ($selectedProviders as $providerId) {
            try {
                $provider = Database::fetchOne("SELECT * FROM providers WHERE id = ?", [$providerId]);
                
                if (!$provider) {
                    $debugInfo[] = "المزود #{$providerId} غير موجود";
                    continue;
                }
                
                $debugInfo[] = "بدء المزامنة من: " . $provider['name'];
                
                // 🔥 حذف جميع الخدمات القديمة من هذا المزود
                $deletedCount = 0;
                try {
                    $result = Database::query(
                        "DELETE FROM services_cache WHERE provider = ?",
                        [$provider['slug']]
                    );
                    
                    // الحصول على عدد الصفوف المحذوفة
                    $conn = Database::connect();
                    if ($conn instanceof mysqli) {
                        $deletedCount = $conn->affected_rows;
                    }
                    
                    $debugInfo[] = "تم حذف {$deletedCount} خدمة قديمة من: " . $provider['name'];
                } catch (Exception $e) {
                    $debugInfo[] = "خطأ في حذف الخدمات القديمة: " . $e->getMessage();
                }
                
                // جلب الخدمات من API
                $apiUrl = $provider['api_url'];
                $apiKey = $provider['api_key'];
                
                $url = $apiUrl . '?key=' . $apiKey . '&action=services';
                
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 30);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                
                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                
                if (curl_errno($ch)) {
                    throw new Exception('cURL Error: ' . curl_error($ch));
                }
                
                curl_close($ch);
                
                if ($httpCode !== 200) {
                    throw new Exception('API returned HTTP ' . $httpCode);
                }
                
                $services = json_decode($response, true);
                
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new Exception('Invalid JSON response');
                }
                
                if (empty($services)) {
                    $debugInfo[] = "لا توجد خدمات من: " . $provider['name'];
                    
                    $syncResults[] = [
                        'provider' => $provider['name'],
                        'deleted' => $deletedCount,
                        'total' => 0,
                        'inserted' => 0,
                        'errors' => 0
                    ];
                    continue;
                }
                
                $inserted = 0;
                $errors = 0;
                
                foreach ($services as $service) {
                    try {
                        if (!isset($service['service']) || !isset($service['name'])) {
                            $errors++;
                            continue;
                        }
                        
                        // استخدام معرف فريد يجمع بين provider_id و service_id
                        $uniqueId = $provider['slug'] . '_' . $service['service'];
                        
                        // إضافة خدمة جديدة (لا نحتاج للتحقق من الوجود لأننا حذفنا الكل)
                        Database::query(
                            "INSERT INTO services_cache 
                             (external_id, name, name_ar, category, type, rate, min_quantity, max_quantity, provider, created_at)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
                            [
                                $service['service'],  // هذا هو external_id الحقيقي من API
                                $service['name'],
                                $service['name'] ?? null,
                                $service['category'] ?? null,
                                $service['type'] ?? null,
                                $service['rate'] ?? 0,
                                $service['min'] ?? 0,
                                $service['max'] ?? 0,
                                $provider['slug']
                            ]
                        );
                        $inserted++;
                        
                    } catch (Exception $e) {
                        $errors++;
                        error_log("Error syncing service from {$provider['name']}: " . $e->getMessage());
                    }
                }
                
                $syncResults[] = [
                    'provider' => $provider['name'],
                    'deleted' => $deletedCount,
                    'total' => count($services),
                    'inserted' => $inserted,
                    'errors' => $errors
                ];
                
                $debugInfo[] = "انتهت المزامنة من: " . $provider['name'] . " (حذف: {$deletedCount}, إضافة: {$inserted}, أخطاء: {$errors})";
                
            } catch (Exception $e) {
                $debugInfo[] = "خطأ في المزود #{$providerId}: " . $e->getMessage();
                error_log("Provider sync error: " . $e->getMessage());
            }
        }
        
        if (!empty($syncResults)) {
            $totalDeleted = array_sum(array_column($syncResults, 'deleted'));
            $totalInserted = array_sum(array_column($syncResults, 'inserted'));
            $message = "تمت المزامنة من " . count($syncResults) . " مزود! حذف: {$totalDeleted}, إضافة: {$totalInserted}";
            $messageType = 'success';
        } else {
            $message = "لم يتم مزامنة أي خدمات";
            $messageType = 'error';
        }
    }
}

try {
    // إحصائيات
    $totalServices = (int)Database::fetchColumn("SELECT COUNT(*) FROM services_cache", []) ?: 0;
    $providerStats = Database::fetchAll(
        "SELECT provider, COUNT(*) as count FROM services_cache WHERE provider IS NOT NULL GROUP BY provider",
        []
    ) ?: [];
} catch (Exception $e) {
    error_log("Error fetching stats: " . $e->getMessage());
    $totalServices = 0;
    $providerStats = [];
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
            <i class="fas fa-server"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">عدد المزودين النشطين</div>
            <div class="stat-value"><?php echo count($availableProviders); ?></div>
        </div>
    </div>

    <div class="stat-card purple">
        <div class="stat-icon purple">
            <i class="fas fa-sync"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">آخر مزامنة</div>
            <div class="stat-value" style="font-size: 1rem;">الآن</div>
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

<!-- تحذير مهم -->
<div class="alert alert-warning">
    <i class="fas fa-exclamation-triangle"></i>
    <strong>تحذير:</strong> المزامنة ستحذف جميع الخدمات القديمة من المزود المحدد وتستبدلها بالخدمات الجديدة من API.
</div>

<!-- معلومات التصحيح -->
<?php if (!empty($debugInfo)): ?>
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">سجل المزامنة</h2>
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
<?php if (!empty($syncResults)): ?>
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">نتائج المزامنة</h2>
        </div>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>المزود</th>
                        <th>خدمات محذوفة</th>
                        <th>إجمالي الخدمات الجديدة</th>
                        <th>خدمات مضافة</th>
                        <th>أخطاء</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($syncResults as $result): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($result['provider']); ?></strong></td>
                            <td><span class="badge danger"><?php echo number_format($result['deleted']); ?></span></td>
                            <td><?php echo number_format($result['total']); ?></td>
                            <td><span class="badge success"><?php echo number_format($result['inserted']); ?></span></td>
                            <td>
                                <?php if ($result['errors'] > 0): ?>
                                    <span class="badge danger"><?php echo number_format($result['errors']); ?></span>
                                <?php else: ?>
                                    <span class="badge success">0</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- اختيار المزودين -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">مزامنة الخدمات</h2>
    </div>
    <div style="padding: 1.5rem;">
        <?php if (empty($availableProviders)): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                لا توجد مزودين نشطين. يرجى إضافة مزود من <a href="/admin/providers.php">صفحة المزودين</a>.
            </div>
        <?php else: ?>
            <form method="POST" onsubmit="return confirm('هل أنت متأكد؟ سيتم حذف جميع الخدمات القديمة من المزودين المحددين واستبدالها بالجديدة.');">
                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; font-weight: 600; margin-bottom: 0.5rem;">
                        اختر المزودين للمزامنة:
                    </label>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 1rem;">
                        <?php foreach ($availableProviders as $provider): ?>
                            <label style="display: flex; align-items: center; padding: 1rem; border: 2px solid var(--border); border-radius: var(--radius); cursor: pointer; transition: all 0.3s;">
                                <input type="checkbox" 
                                       name="providers[]" 
                                       value="<?php echo $provider['id']; ?>" 
                                       style="margin-left: 0.5rem; width: 18px; height: 18px;"
                                       checked>
                                <div>
                                    <div style="font-weight: 600;"><?php echo htmlspecialchars($provider['name']); ?></div>
                                    <div style="font-size: 0.875rem; color: var(--text-muted);">
                                        <?php echo htmlspecialchars($provider['slug']); ?>
                                    </div>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <button type="submit" name="sync" class="btn btn-primary" style="padding: 0.75rem 2rem; font-size: 1rem;">
                    <i class="fas fa-sync"></i> بدء المزامنة (حذف القديم + إضافة الجديد)
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- إحصائيات المزودين -->
<?php if (!empty($providerStats)): ?>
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
                    <?php foreach ($providerStats as $stat): ?>
                        <tr>
                            <td>
                                <span class="badge purple">
                                    <?php echo htmlspecialchars($stat['provider'] ?? 'غير محدد'); ?>
                                </span>
                            </td>
                            <td><strong><?php echo number_format($stat['count']); ?></strong></td>
                            <td>
                                <?php 
                                $percentage = $totalServices > 0 ? ($stat['count'] / $totalServices) * 100 : 0;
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

<style>
label:has(input[type="checkbox"]):hover {
    border-color: var(--primary);
    background: var(--bg);
}

label:has(input[type="checkbox"]:checked) {
    border-color: var(--primary);
    background: rgba(37, 99, 235, 0.1);
}
</style>

<?php require_once __DIR__ . '/_layout_footer.php'; ?>
