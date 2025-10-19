<?php
/**
 * إدارة المزودين - تحكم كامل
 */
require_once '../config/config.php';
require_once '../src/Utils/auth.php';
require_once '../src/Utils/db.php';

Auth::startSession();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: /admin/login.php');
    exit;
}

$currentPage = 'providers';
$pageTitle = 'إدارة المزودين';
$message = '';
$messageType = '';

// إصلاح جذري للبنية لمنع توقف الصفحة حتى مع جدول معطوب
try {
    // فرض وجود أعمدة أساسية وحد أدنى من القيود
    Database::query("CREATE TABLE IF NOT EXISTS providers (
        id INT(11) NOT NULL AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL,
        slug VARCHAR(50) NOT NULL,
        api_url VARCHAR(255) DEFAULT NULL,
        api_key VARCHAR(255) DEFAULT NULL,
        is_active TINYINT(1) DEFAULT 1,
        is_primary TINYINT(1) DEFAULT 0,
        balance DECIMAL(12,2) DEFAULT 0.00,
        currency VARCHAR(10) DEFAULT 'USD',
        settings TEXT DEFAULT NULL,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // إزالة التكرارات بناء على slug ثم فرض قيد فريد
    try { Database::query("ALTER TABLE providers ADD COLUMN tmp_pk INT NOT NULL AUTO_INCREMENT, ADD PRIMARY KEY (tmp_pk)"); } catch (Exception $e) {}
    try { Database::query("DELETE p1 FROM providers p1 INNER JOIN providers p2 ON p1.slug = p2.slug AND p1.tmp_pk > p2.tmp_pk"); } catch (Exception $e) {}
    try { Database::query("ALTER TABLE providers DROP PRIMARY KEY, DROP COLUMN tmp_pk"); } catch (Exception $e) {}
    try { Database::query("ALTER TABLE providers ADD PRIMARY KEY (id)"); } catch (Exception $e) {}
    try { Database::query("ALTER TABLE providers ADD UNIQUE KEY slug_unique (slug)"); } catch (Exception $e) {}
} catch (Exception $e) {
    // سجل فقط دون إيقاف الصفحة
    error_log('providers.php bootstrap fix failed: ' . $e->getMessage());
}

// معالجة الإجراءات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'add') {
            $name = trim($_POST['name'] ?? '');
            $slug = trim($_POST['slug'] ?? '');
            $apiUrl = trim($_POST['api_url'] ?? '');
            $apiKey = trim($_POST['api_key'] ?? '');
            $isActive = isset($_POST['is_active']) ? 1 : 0;
            
            if (empty($name) || empty($slug)) {
                throw new Exception('الاسم والرمز مطلوبان');
            }
            
            Database::query(
                "INSERT INTO providers (name, slug, api_url, api_key, is_active, created_at) 
                 VALUES (?, ?, ?, ?, ?, NOW())",
                [$name, $slug, $apiUrl, $apiKey, $isActive]
            );
            
            $message = 'تمت إضافة المزود بنجاح';
            $messageType = 'success';
            
        } elseif ($action === 'edit') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $slug = trim($_POST['slug'] ?? '');
            $apiUrl = trim($_POST['api_url'] ?? '');
            $apiKey = trim($_POST['api_key'] ?? '');
            $isActive = isset($_POST['is_active']) ? 1 : 0;

            if ($id <= 0) {
                throw new Exception('معرّف المزود غير صالح');
            }

            if (empty($name) || empty($slug)) {
                throw new Exception('الاسم والرمز مطلوبان');
            }

            Database::query(
                "UPDATE providers SET 
                    name = ?, slug = ?, api_url = ?, api_key = ?, is_active = ?
                 WHERE id = ?",
                [$name, $slug, $apiUrl, $apiKey, $isActive, $id]
            );

            $message = 'تم تحديث المزود بنجاح';
            $messageType = 'success';
            
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            
            if ($id > 0) {
                Database::query("DELETE FROM providers WHERE id = ?", [$id]);
                $message = 'تم حذف المزود بنجاح';
                $messageType = 'success';
            }
            
        } elseif ($action === 'toggle') {
            $id = (int)($_POST['id'] ?? 0);
            
            if ($id > 0) {
                Database::query(
                    "UPDATE providers SET is_active = NOT is_active WHERE id = ?",
                    [$id]
                );
                $message = 'تم تحديث حالة المزود بنجاح';
                $messageType = 'success';
            }
        }
    } catch (Exception $e) {
        $message = 'حدث خطأ: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// جلب البيانات
// استعلام متوافق مع ONLY_FULL_GROUP_BY
$providers = Database::fetchAll(
    "SELECT 
        p.id, p.name, p.slug, p.api_url, p.api_key, p.is_active, p.is_primary, p.balance, p.currency,
        COALESCE(s.services_count, 0) as services_count,
        COALESCE(o.orders_count, 0) as orders_count,
        COALESCE(o.total_revenue, 0) as total_revenue
     FROM providers p
     LEFT JOIN (
        SELECT provider, COUNT(*) as services_count
        FROM services_cache
        GROUP BY provider
     ) s ON p.slug = s.provider
     LEFT JOIN (
        SELECT s.provider, COUNT(o.id) as orders_count, COALESCE(SUM(o.price_lyd), 0) as total_revenue
        FROM services_cache s
        LEFT JOIN orders o ON s.id = o.service_id
        GROUP BY s.provider
     ) o ON p.slug = o.provider
     ORDER BY p.id DESC",
    []
);

// إحصائيات
$totalProviders = count($providers);
$activeProviders = count(array_filter($providers, fn($p) => $p['is_active']));
$totalServices = (int)Database::fetchColumn("SELECT COUNT(*) FROM services_cache", []);

require_once '_layout_header.php';
?>

<style>
.action-btns {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.action-btns .btn {
    padding: 0.375rem 0.75rem;
    font-size: 0.8125rem;
}

.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 2000;
    align-items: center;
    justify-content: center;
}

.modal.show {
    display: flex;
}

.modal-content {
    background: var(--card);
    padding: 2rem;
    border-radius: 12px;
    max-width: 600px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--border);
}

.modal-title {
    font-size: 1.25rem;
    font-weight: 600;
}

.modal-close {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: var(--text-muted);
}

.modal-close:hover {
    color: var(--danger);
}

.switch {
    position: relative;
    display: inline-block;
    width: 50px;
    height: 24px;
}

.switch input {
    opacity: 0;
    width: 0;
    height: 0;
}

.slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #ccc;
    transition: .4s;
    border-radius: 24px;
}

.slider:before {
    position: absolute;
    content: "";
    height: 18px;
    width: 18px;
    left: 3px;
    bottom: 3px;
    background-color: white;
    transition: .4s;
    border-radius: 50%;
}

input:checked + .slider {
    background-color: var(--secondary);
}

input:checked + .slider:before {
    transform: translateX(26px);
}
</style>

<!-- إحصائيات -->
<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon blue">
            <i class="fas fa-server"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">إجمالي المزودين</div>
            <div class="stat-value"><?php echo number_format($totalProviders); ?></div>
        </div>
    </div>

    <div class="stat-card green">
        <div class="stat-icon green">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">مزودين نشطين</div>
            <div class="stat-value"><?php echo number_format($activeProviders); ?></div>
        </div>
    </div>

    <div class="stat-card purple">
        <div class="stat-icon purple">
            <i class="fas fa-th-large"></i>
        </div>
        <div class="stat-info">
            <div class="stat-label">إجمالي الخدمات</div>
            <div class="stat-value"><?php echo number_format($totalServices); ?></div>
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

<!-- زر إضافة مزود -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">قائمة المزودين</h2>
        <button onclick="openAddModal()" class="btn btn-primary">
            <i class="fas fa-plus"></i> إضافة مزود جديد
        </button>
    </div>
    
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>الاسم</th>
                    <th>الرمز</th>
                    <th>عدد الخدمات</th>
                    <th>عدد الطلبات</th>
                    <th>الإيرادات</th>
                    <th>الحالة</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($providers)): ?>
                    <tr>
                        <td colspan="8" class="empty-state">
                            <i class="fas fa-server"></i>
                            <p>لا توجد مزودين</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($providers as $provider): ?>
                        <tr>
                            <td><?php echo $provider['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($provider['name']); ?></strong></td>
                            <td>
                                <span class="badge purple">
                                    <?php echo htmlspecialchars($provider['slug']); ?>
                                </span>
                            </td>
                            <td><?php echo number_format($provider['services_count']); ?></td>
                            <td><?php echo number_format($provider['orders_count']); ?></td>
                            <td><strong><?php echo number_format($provider['total_revenue'], 2); ?> LYD</strong></td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?php echo $provider['id']; ?>">
                                    <label class="switch">
                                        <input type="checkbox" 
                                               <?php echo $provider['is_active'] ? 'checked' : ''; ?>
                                               onchange="this.form.submit()">
                                        <span class="slider"></span>
                                    </label>
                                </form>
                            </td>
                            <td>
                                <div class="action-btns">
                                    <button onclick='openEditModal(<?php echo json_encode($provider); ?>)' 
                                            class="btn btn-primary btn-sm">
                                        <i class="fas fa-edit"></i> تعديل
                                    </button>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $provider['id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm"
                                                onclick="return confirm('هل أنت متأكد من حذف هذا المزود؟')">
                                            <i class="fas fa-trash"></i> حذف
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal إضافة/تعديل مزود -->
<div id="providerModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title" id="modalTitle">إضافة مزود جديد</h3>
            <button class="modal-close" onclick="closeModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form method="POST" id="providerForm">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="id" id="providerId">
            
            <div class="form-group">
                <label class="form-label">اسم المزود *</label>
                <input type="text" name="name" id="providerName" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label">الرمز (Slug) *</label>
                <input type="text" name="slug" id="providerSlug" class="form-control" required>
                <small style="color: var(--text-muted);">مثال: peakerr, smm-world</small>
            </div>

            <div class="form-group">
                <label class="form-label">رابط API</label>
                <input type="url" name="api_url" id="providerApiUrl" class="form-control">
            </div>

            <div class="form-group">
                <label class="form-label">API Key</label>
                <input type="text" name="api_key" id="providerApiKey" class="form-control">
            </div>

            <div class="form-group">
                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                    <input type="checkbox" name="is_active" id="providerIsActive" value="1" checked>
                    <span>مزود نشط</span>
                </label>
            </div>

            <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                <button type="submit" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-check"></i> حفظ
                </button>
                <button type="button" class="btn btn-secondary" style="flex: 1;" onclick="closeModal()">
                    <i class="fas fa-times"></i> إلغاء
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddModal() {
    document.getElementById('modalTitle').textContent = 'إضافة مزود جديد';
    document.getElementById('formAction').value = 'add';
    document.getElementById('providerForm').reset();
    document.getElementById('providerId').value = '';
    document.getElementById('providerIsActive').checked = true;
    document.getElementById('providerModal').classList.add('show');
}

function openEditModal(provider) {
    document.getElementById('modalTitle').textContent = 'تعديل المزود';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('providerId').value = provider.id;
    document.getElementById('providerName').value = provider.name;
    document.getElementById('providerSlug').value = provider.slug;
    document.getElementById('providerApiUrl').value = provider.api_url || '';
    document.getElementById('providerApiKey').value = provider.api_key || '';
    document.getElementById('providerIsActive').checked = provider.is_active == 1;
    document.getElementById('providerModal').classList.add('show');
}

function closeModal() {
    document.getElementById('providerModal').classList.remove('show');
    document.getElementById('providerForm').reset();
}

// إغلاق عند الضغط خارج Modal
document.getElementById('providerModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});
</script>

<?php require_once '_layout_footer.php'; ?>
