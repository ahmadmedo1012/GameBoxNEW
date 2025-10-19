<?php
require_once __DIR__ . '/config/config.php';
require_once BASE_PATH . '/src/Utils/db.php';
require_once BASE_PATH . '/src/Utils/auth.php';

$pageTitle = 'طلب خدمة';
$pageDescription = 'تفاصيل الخدمة وطلب خدمات وسائل التواصل الاجتماعي والألعاب';
$ogType = 'product';

// التحقق من وجود معرف الخدمة
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: /catalog.php');
    exit;
}

$serviceId = intval($_GET['id']);

// جلب بيانات الخدمة
try {
    $service = Database::fetchOne(
        "SELECT * FROM services_cache WHERE id = ?",
        [$serviceId]
    );

    if (!$service) {
        header('Location: /catalog.php');
        exit;
    }

    // SEO Optimization - تحديث عنوان الصفحة بناءً على الخدمة
    $pageTitle = $service['name'];
    $pageDescription = 'اطلب خدمة ' . $service['name'] . ' من ' . $service['category'] . ' | السعر: ' . number_format($service['rate'], 2) . ' LYD لكل 1000';
    $pageCanonical = APP_URL . '/service.php?id=' . $service['id'];
    $ogType = 'product';
} catch (Exception $e) {
    $errorMessage = "خطأ في جلب بيانات الخدمة: " . $e->getMessage();
}

require_once BASE_PATH . '/templates/partials/header.php';
?>

<div class="container">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="breadcrumb-nav" style="margin-bottom: 1rem;">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/">الرئيسية</a></li>
            <li class="breadcrumb-item"><a href="/catalog.php">الخدمات</a></li>
            <li class="breadcrumb-item"><span class="breadcrumb-ellipsis">...</span></li>
            <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($service['name_ar'] ?: $service['name']); ?></li>
        </ol>
    </nav>

    <div class="card" style="border-radius: 20px; overflow: hidden; box-shadow: 0 8px 32px rgba(26, 60, 140, 0.15);">
        <!-- Header Section with Unified Theme -->
        <div style="background: linear-gradient(135deg, #0f2557 0%, #1a3c8c 50%, #2a4d9d 100%); padding: 2.5rem 2rem; text-align: center; color: white; position: relative; overflow: hidden;">
            <!-- Pattern Background -->
            <div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: url(&quot;data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E&quot;); opacity: 0.5; z-index: 0;"></div>
            <div style="position: relative; z-index: 1;">
                <div style="font-size: 2.5rem; margin-bottom: 1rem;">🎯</div>
                <h1 style="font-size: 1.75rem; font-weight: 800; margin-bottom: 0.5rem;"><?php echo htmlspecialchars($service['name_ar'] ?: $service['name']); ?></h1>
                <p style="font-size: 1rem; opacity: 0.95;">أدخل تفاصيل طلبك</p>
            </div>
        </div>
        
        <div class="card-body" style="padding: 2rem;">

        <?php if (isset($errorMessage)): ?>
            <div class="alert alert-error">
                <strong>⚠️ خطأ:</strong> <?php echo htmlspecialchars($errorMessage); ?>
                <br><a href="/catalog.php" class="btn btn-secondary" style="margin-top: 1rem;">← العودة للخدمات</a>
            </div>
        <?php endif; ?>

        <!-- معلومات الخدمة -->
        <div class="alert alert-info" style="background: rgba(26, 60, 140, 0.1); border: 1px solid rgba(26, 60, 140, 0.3); border-radius: 16px; padding: 1.5rem; margin-bottom: 2rem;">
            <h4 style="color: #d4a745; margin-bottom: 1.5rem; font-size: 1.25rem; font-weight: 700; display: flex; align-items: center; gap: 0.5rem;">
                <span>ℹ️</span> معلومات الخدمة
            </h4>
            <div class="grid grid-2">
                <div>
                    <p><strong>الفئة:</strong> <?php echo htmlspecialchars($service['category']); ?></p>
                    <p><strong>السعر لكل 1000:</strong> <span style="color: var(--accent-color);">
                            <?php
                            $basePrice = (float)$service['rate'];
                            $lyd = Settings::calculateFinalPrice($basePrice);
                            echo Formatters::formatMoney($lyd);
                            ?>
                        </span></p>
                </div>
                <div>
                    <p><strong>الحد الأدنى:</strong> <?php echo Formatters::formatQuantity($service['min_quantity']); ?></p>
                    <p><strong>الحد الأقصى:</strong> <?php echo Formatters::formatQuantity($service['max_quantity']); ?></p>
                </div>
            </div>
            <?php if (!empty($service['description'])): ?>
                <p style="margin-top: 1rem;"><strong>الوصف:</strong> <?php echo htmlspecialchars($service['description']); ?></p>
            <?php endif; ?>
        </div>

        <!-- نموذج الطلب -->
        <form method="POST" action="/order.php">
            <input type="hidden" name="service_id" value="<?php echo $service['id']; ?>">
            <?php echo Auth::csrfField(); ?>

            <div class="form-group">
                <label for="quantity" class="form-label">الكمية المطلوبة</label>
                <input type="number"
                    id="quantity"
                    name="quantity"
                    class="form-control"
                    min="<?php echo $service['min']; ?>"
                    max="<?php echo $service['max']; ?>"
                    value="<?php echo $service['min']; ?>"
                    required>
                <small style="color: var(--text-secondary);">
                    الحد الأدنى: <?php echo number_format($service['min']); ?> | الحد الأقصى: <?php echo number_format($service['max']); ?>
                </small>
            </div>

            <div class="form-group">
                <label for="target" class="form-label">الرابط أو اسم المستخدم</label>
                <input type="text"
                    id="target"
                    name="target"
                    class="form-control"
                    placeholder="https://example.com أو @username"
                    required>
                <small style="color: var(--text-secondary);">
                    أدخل الرابط الكامل أو اسم المستخدم حسب نوع الخدمة
                </small>
            </div>

            <!-- حساب السعر -->
            <div class="alert" style="background: linear-gradient(135deg, rgba(212, 167, 69, 0.15), rgba(212, 167, 69, 0.05)); border: 2px solid rgba(212, 167, 69, 0.3); border-radius: 16px; padding: 1.5rem; margin-bottom: 2rem;">
                <h4 style="color: #d4a745; margin-bottom: 1.5rem; font-size: 1.25rem; font-weight: 700; display: flex; align-items: center; gap: 0.5rem;">
                    <span>💰</span> حساب السعر
                </h4>
                <div id="price-calculation">
                    <p>السعر لكل 1000: <span id="rate-display"><?php echo Formatters::formatMoney($lyd); ?></span></p>
                    <p>الكمية: <span id="quantity-display"><?php echo Formatters::formatQuantity($service['min']); ?></span></p>
                    <p><strong>إجمالي السعر: <span id="total-price" style="color: var(--accent-color); font-size: 1.2rem;"><?php echo Formatters::formatMoneyCompact($lyd * $service['min'] / 1000); ?></span> LYD</strong></p>
                </div>
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-block" style="background: linear-gradient(135deg, #d4a745, #e4b755); color: #1a1a1a; font-weight: 700; padding: 1rem 1.5rem; border-radius: 12px; border: none; font-size: 1.05rem; box-shadow: 0 4px 15px rgba(212, 167, 69, 0.3); transition: all 0.3s ease;">
                    ✅ تأكيد الطلب
                </button>
            </div>
        </form>

        <!-- ملاحظات مهمة -->
        <div class="alert alert-warning" style="background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.3); border-radius: 16px; padding: 1.5rem; margin-top: 2rem;">
            <h4 style="color: #f59e0b; margin-bottom: 1.5rem; font-size: 1.25rem; font-weight: 700; display: flex; align-items: center; gap: 0.5rem;">
                <span>⚠️</span> ملاحظات مهمة
            </h4>
            <ul style="padding-right: 1.5rem;">
                <li>تأكد من صحة الرابط أو اسم المستخدم قبل تأكيد الطلب</li>
                <li>الأسعار محسوبة بالدينار الليبي (LYD)</li>
                <li>سيتم بدء تنفيذ الطلب فور تأكيد الدفع</li>
                <li>يمكنك تتبع حالة طلبك من صفحة تتبع الطلبات</li>
            </ul>
        </div>
        </div>
    </div>
</div>

<script>
    // حساب السعر التلقائي
    document.getElementById('quantity').addEventListener('input', function() {
        const quantity = parseInt(this.value) || 0;
        const rate = parseFloat(<?php echo json_encode($lyd); ?>) || 0;
        const totalPrice = (rate * quantity / 1000);

        if (isNaN(totalPrice)) {
            console.error('Invalid price calculation:', {
                quantity,
                rate,
                totalPrice
            });
            return;
        }

        document.getElementById('quantity-display').textContent = quantity.toLocaleString('en-US');
        document.getElementById('total-price').textContent = totalPrice.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',') + ' LYD';
    });

    // التحقق من صحة الكمية
    document.getElementById('quantity').addEventListener('change', function() {
        const quantity = parseInt(this.value);
        const min = parseInt(<?php echo json_encode($service['min']); ?>) || 1;
        const max = parseInt(<?php echo json_encode($service['max']); ?>) || 1000000;

        if (quantity < min) {
            this.value = min;
            this.dispatchEvent(new Event('input'));
        } else if (quantity > max) {
            this.value = max;
            this.dispatchEvent(new Event('input'));
        }
    });
</script>

<?php require_once BASE_PATH . '/templates/partials/footer.php'; ?>